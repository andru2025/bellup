<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER', 'WAITER']);

$pdo = getDB();
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    http_response_code(400);
    die('No items');
}

$orderId = uniqid('ord_');
$type = $input['type'] ?? 'DIRECT';
$tableId = $input['table_id'] ?: null;
$tableName = $input['table_name'] ?? '';
$areaName = $input['area_name'] ?? '';
$customerName = $input['customer_name'] ?? '';
$customerPhone = $input['customer_phone'] ?? '';
$customerDoc = $input['customer_doc'] ?? '';
$deliveryAddress = $input['delivery_address'] ?? '';
$waiterName = $_SESSION['user_name'];
$waiterId = $_SESSION['user_id'];

// Calculate total (including extras priced per unit, scaled by qty — same logic as order_update.php and waiter)
$total = 0;
foreach ($input['items'] as $item) {
    $qty = intval($item['qty']);
    $itemPrice = floatval($item['price']) * $qty;
    $extrasPrice = 0;
    if (!empty($item['extras'])) {
        foreach ($item['extras'] as $e) {
            $extrasPrice += floatval($e['price']) * $qty;
        }
    }
    $total += $itemPrice + $extrasPrice;
}

try {
    $pdo->beginTransaction();

    // Insert order
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("INSERT INTO orders (id, table_id, table_name, area_name, waiter_id, waiter_name, customer_name, customer_doc, customer_phone, delivery_address, status, type, total, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'OPEN', ?, ?, ?)");
    $stmt->execute([$orderId, $tableId, $tableName, $areaName, $waiterId, $waiterName, $customerName, $customerDoc, $customerPhone, $deliveryAddress, $type, $total, $now]);

    // Insert items
    $stockDeltas = [];
    foreach ($input['items'] as $item) {
        $itemId = uniqid('oi_');
        $notes = trim($item['notes'] ?? '');
        $qty   = intval($item['qty']);
        $stmt = $pdo->prepare("INSERT INTO order_items (id, order_id, product_id, product_name, quantity, unit_price, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING')");
        $stmt->execute([$itemId, $orderId, $item['id'] ?: null, $item['name'], $qty, floatval($item['price']), $notes]);

        // Insert extras if present
        if (!empty($item['extras'])) {
            foreach ($item['extras'] as $extra) {
                $pdo->prepare("INSERT INTO order_item_extras (id, order_item_id, name, price) VALUES (?, ?, ?, ?)")
                    ->execute([uniqid('oie_'), $itemId, $extra['name'], floatval($extra['price'])]);
            }
        }

        // Accumulate stock delta per product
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
    echo json_encode(['status' => 'ok', 'order_id' => $orderId]);
} catch (PDOException $e) {
    handleDbError($e, $pdo, true);
}
