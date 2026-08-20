<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$orderId = trim($_POST['order_id'] ?? '');

if (empty($orderId)) {
    http_response_code(400);
    echo '<div class="hidden"></div>';
    exit;
}

$pdo->prepare("UPDATE orders SET status = 'OPEN' WHERE id = ? AND status = 'PENDING' AND source = 'CUSTOMER'")
    ->execute([$orderId]);

header('HX-Trigger: ordersChanged');
echo '<div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3 text-sm text-emerald-700 font-bold flex items-center gap-2">'
   . '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>'
   . 'Pedido aprobado y enviado a caja.</div>';
