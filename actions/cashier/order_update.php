<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER', 'WAITER']);

$pdo   = getDB();
$input = json_decode(file_get_contents('php://input'), true);
$orderId = $input['order_id'] ?? '';
$items   = $input['items']    ?? [];

header('Content-Type: application/json');

if (!$orderId || empty($items)) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

$order = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND status = 'OPEN'");
$order->execute([$orderId]);
if (!$order->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Order not found or not open']);
    exit;
}

$pdo->beginTransaction();
try {
    // Restore stock for existing items before replacing them
    $oldItems = $pdo->prepare(
        "SELECT product_id, SUM(quantity) as qty FROM order_items
         WHERE order_id = ? AND product_id IS NOT NULL GROUP BY product_id"
    );
    $oldItems->execute([$orderId]);
    foreach ($oldItems->fetchAll() as $old) {
        $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")
            ->execute([$old['qty'], $old['product_id']]);
    }

    // Remove existing items (CASCADE deletes order_item_extras)
    $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);

    $total = 0;
    $stockDeltas = [];
    foreach ($items as $item) {
        $itemId    = uniqid('oi_');
        $qty       = max(1, intval($item['qty']));
        $price     = floatval($item['price']);
        $notes     = trim($item['notes'] ?? '');
        $productId = $item['id'] ?: null;

        $pdo->prepare("INSERT INTO order_items (id, order_id, product_id, product_name, quantity, unit_price, notes, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING')")
            ->execute([$itemId, $orderId, $productId, $item['name'], $qty, $price, $notes]);

        $extrasTotal = 0;
        foreach (($item['extras'] ?? []) as $extra) {
            $extraPrice = floatval($extra['price']);
            $pdo->prepare("INSERT INTO order_item_extras (id, order_item_id, name, price) VALUES (?, ?, ?, ?)")
                ->execute([uniqid('oie_'), $itemId, $extra['name'], $extraPrice]);
            $extrasTotal += $extraPrice;
        }

        $total += ($price * $qty) + $extrasTotal;

        if ($productId) {
            $stockDeltas[$productId] = ($stockDeltas[$productId] ?? 0) + $qty;
        }
    }

    // Decrement stock and auto-decompose packages if needed
    foreach ($stockDeltas as $productId => $qty) {
        $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")
            ->execute([$qty, $productId]);
        decomposePackageIfNeeded($pdo, $productId);
    }

    $pdo->prepare("UPDATE orders SET total = ? WHERE id = ?")->execute([$total, $orderId]);
    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    handleDbError(new \PDOException($e->getMessage(), $e->getCode()), $pdo, true);
}
