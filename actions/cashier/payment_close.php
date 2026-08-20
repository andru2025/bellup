<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$orderId = $_GET['id'] ?? null;
if (!$orderId) die();

// Calculate total and paid
$totalStmt = $pdo->prepare("SELECT COALESCE(SUM(oi.unit_price * oi.quantity),0) + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie JOIN order_items oi2 ON oie.order_item_id = oi2.id WHERE oi2.order_id = ?),0) FROM order_items oi WHERE oi.order_id = ?");
$totalStmt->execute([$orderId, $orderId]);
$grandTotal = $totalStmt->fetchColumn();

$paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id = ?");
$paidStmt->execute([$orderId]);
$totalPaid = $paidStmt->fetchColumn();

if ($totalPaid < $grandTotal) {
    echo '<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: El monto pagado es insuficiente.</div>';
    exit;
}

try {
    $pdo->beginTransaction();

    // Close order
    $now = date('Y-m-d H:i:s');
    $pdo->prepare("UPDATE orders SET status = 'CLOSED', paid_amount = ?, total = ?, closed_at = ? WHERE id = ?")->execute([$totalPaid, $grandTotal, $now, $orderId]);

    // Free table
    $order = $pdo->prepare("SELECT table_id FROM orders WHERE id = ?");
    $order->execute([$orderId]);
    $tableId = $order->fetchColumn();
    if ($tableId) {
        $pdo->prepare("UPDATE `tables` SET status = 'FREE', waiter_id = NULL WHERE id = ?")->execute([$tableId]);
    }

    $pdo->commit();
    echo '';
    header('HX-Trigger: ordersChanged');
} catch (PDOException $e) {
    handleDbError($e, $pdo);
}
