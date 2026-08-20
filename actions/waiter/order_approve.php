<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();

$orderId    = trim($_POST['order_id']     ?? '');
$tableId    = trim($_POST['table_id']     ?? '');
$tableNum   = trim($_POST['table_number'] ?? '');
$areaName   = trim($_POST['area_name']    ?? '');
$waiterId   = $_SESSION['user_id'];
$waiterName = $_SESSION['user_name'];

if (empty($orderId) || empty($tableId)) {
    http_response_code(400);
    echo '<div class="text-red-600 text-sm font-bold p-3 bg-red-50 rounded-2xl border border-red-200">Datos inválidos. Selecciona una mesa.</div>';
    exit;
}

try {
    $pdo->beginTransaction();

    $pdo->prepare("
        UPDATE orders
        SET status='OPEN', table_id=?, table_name=?, area_name=?, waiter_id=?, waiter_name=?
        WHERE id=? AND status='PENDING' AND source='CUSTOMER' AND type='DINE_IN'
    ")->execute([$tableId, $tableNum, $areaName, $waiterId, $waiterName, $orderId]);

    $pdo->prepare("UPDATE `tables` SET status='OCCUPIED' WHERE id=?")->execute([$tableId]);

    $pdo->commit();

    $msg = 'Mesa ' . htmlspecialchars($tableNum) . ' — ' . htmlspecialchars($areaName);
    echo '<div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3 text-sm text-emerald-700 font-bold flex items-center gap-2">'
       . '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>'
       . 'Pedido asignado a ' . $msg . '.</div>';

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo '<div class="text-red-600 text-sm font-bold p-3 bg-red-50 rounded-2xl border border-red-200">Error interno. Intenta de nuevo.</div>';
}
