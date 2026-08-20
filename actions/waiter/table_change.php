<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();
$input = json_decode(file_get_contents('php://input'), true);

$orderId = $input['order_id'] ?? '';
$oldTableId = $input['old_table_id'] ?? '';
$newTableId = $input['new_table_id'] ?? '';
$newNumber = $input['new_number'] ?? '';
$newArea = $input['new_area'] ?? '';

if (!$orderId || !$oldTableId || !$newTableId) {
    http_response_code(400);
    die('Missing data');
}

try {
    $pdo->beginTransaction();

    // Free old table
    $pdo->prepare("UPDATE `tables` SET status = 'FREE', waiter_id = NULL WHERE id = ?")->execute([$oldTableId]);

    // Occupy new table
    $pdo->prepare("UPDATE `tables` SET status = 'OCCUPIED', waiter_id = ? WHERE id = ?")->execute([$_SESSION['user_id'], $newTableId]);

    // Update order
    $pdo->prepare("UPDATE orders SET table_id = ?, table_name = ?, area_name = ? WHERE id = ?")->execute([$newTableId, $newNumber, $newArea, $orderId]);

    $pdo->commit();
    echo 'OK';
} catch (PDOException $e) {
    handleDbError($e, $pdo, true);
}
