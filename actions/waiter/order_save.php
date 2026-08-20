<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER', 'CASHIER']);

$pdo = getDB();
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    http_response_code(400);
    die('No items');
}

$existingOrderId = $input['order_id'] ?? '';
$type = $input['type'] ?? 'DINE_IN';
$tableId = $input['table_id'] ?: null;
$tableName = $input['table_name'] ?? '';
$areaName = $input['area_name'] ?? '';
$customerName = $input['customer_name'] ?? '';
$customerPhone = $input['customer_phone'] ?? '';
$customerDoc = $input['customer_doc'] ?? '';
$deliveryAddress = $input['delivery_address'] ?? '';
$waiterName = $_SESSION['user_name'];
$waiterId = $_SESSION['user_id'];

// Calculate total of NEW items (including extras)
$newTotal = 0;
foreach ($input['items'] as $item) {
    $itemPrice = floatval($item['price']) * intval($item['qty']);
    $extrasPrice = 0;
    if (!empty($item['extras'])) {
        foreach ($item['extras'] as $e) {
            $extrasPrice += floatval($e['price']) * intval($item['qty']);
        }
    }
    $newTotal += $itemPrice + $extrasPrice;
}

try {
    $pdo->beginTransaction();

    if ($existingOrderId) {
        // APPEND to existing order — DO NOT change waiter attribution
        $orderId = $existingOrderId;
        $pdo->prepare("UPDATE orders SET total = total + ?, customer_name = CASE WHEN ? != '' THEN ? ELSE customer_name END, customer_phone = CASE WHEN ? != '' THEN ? ELSE customer_phone END WHERE id = ?")
            ->execute([$newTotal, $customerName, $customerName, $customerPhone, $customerPhone, $orderId]);
    } else {
        // SAFETY: Check if this table already has an OPEN order (anti-duplicate)
        $orderId = null;
        if ($tableId) {
            $check = $pdo->prepare("SELECT id FROM orders WHERE table_id = ? AND status = 'OPEN' LIMIT 1");
            $check->execute([$tableId]);
            $existing = $check->fetch();
            if ($existing) {
                // Table already has an open order — append to it, preserve original waiter
                $orderId = $existing['id'];
                $pdo->prepare("UPDATE orders SET total = total + ? WHERE id = ?")->execute([$newTotal, $orderId]);
            }
        }

        if (!$orderId) {
            // Truly new order
            $orderId = uniqid('ord_');
            $now = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare("INSERT INTO orders (id, table_id, table_name, area_name, waiter_id, waiter_name, customer_name, customer_doc, customer_phone, delivery_address, status, type, total, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'OPEN', ?, ?, ?)");
            $stmt->execute([$orderId, $tableId, $tableName, $areaName, $waiterId, $waiterName, $customerName, $customerDoc, $customerPhone, $deliveryAddress, $type, $newTotal, $now]);
        }
    }

    // Insert new items and accumulate stock deltas
    $stockDeltas = [];
    foreach ($input['items'] as $item) {
        $itemId = uniqid('oi_');
        $notes  = trim($item['notes'] ?? '');
        $qty    = intval($item['qty']);
        $stmt   = $pdo->prepare("INSERT INTO order_items (id, order_id, product_id, product_name, quantity, unit_price, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING')");
        $stmt->execute([$itemId, $orderId, $item['id'] ?: null, $item['name'], $qty, floatval($item['price']), $notes]);

        // Insert extras for this item
        if (!empty($item['extras'])) {
            foreach ($item['extras'] as $extra) {
                $extraId = uniqid('oie_');
                $pdo->prepare("INSERT INTO order_item_extras (id, order_item_id, name, price) VALUES (?, ?, ?, ?)")
                    ->execute([$extraId, $itemId, $extra['name'], floatval($extra['price'])]);
            }
        }

        // Accumulate stock delta (only for catalog products with a real product_id)
        if (!empty($item['id'])) {
            $stockDeltas[$item['id']] = ($stockDeltas[$item['id']] ?? 0) + $qty;
        }
    }

    // Decrement stock and auto-decompose packages if needed
    foreach ($stockDeltas as $productId => $qty) {
        $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")
            ->execute([$qty, $productId]);
        decomposePackageIfNeeded($pdo, $productId);
    }

    // Mark table as occupied
    if ($tableId) {
        $pdo->prepare("UPDATE `tables` SET status = 'OCCUPIED', waiter_id = ? WHERE id = ?")->execute([$waiterId, $tableId]);
    }

    $pdo->commit();
    echo 'OK';
} catch (PDOException $e) {
    handleDbError($e, $pdo, true);
}
