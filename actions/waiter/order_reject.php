<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();
$orderId = trim($_POST['order_id'] ?? '');

if (empty($orderId)) {
    http_response_code(400);
    echo '<div class="hidden"></div>';
    exit;
}

$pdo->prepare("UPDATE orders SET status = 'CLOSED' WHERE id = ? AND status = 'PENDING' AND type = 'DINE_IN'")
    ->execute([$orderId]);

echo '<div class="bg-red-50 border border-red-200 rounded-2xl px-4 py-3 text-sm text-red-600 font-bold flex items-center gap-2 opacity-60">'
   . '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>'
   . 'Pedido descartado.</div>';
