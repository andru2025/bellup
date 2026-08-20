<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();
$input = json_decode(file_get_contents('php://input'), true);
$orderId = $input['order_id'] ?? '';

header('Content-Type: application/json');

if (!$orderId) {
    echo json_encode(['success' => false, 'error' => 'Missing order_id']);
    exit;
}

$stmt = $pdo->prepare("UPDATE order_items SET status = 'SERVED' WHERE order_id = ? AND status = 'READY'");
$stmt->execute([$orderId]);

echo json_encode(['success' => true, 'served' => $stmt->rowCount()]);
