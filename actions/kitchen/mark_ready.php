<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'KITCHEN']);

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId = $_POST['item_id'] ?? '';
    if (!$itemId) {
        http_response_code(400);
        exit('Item ID is required');
    }

    try {
        $stmt = $pdo->prepare("UPDATE order_items SET status = 'READY' WHERE id = ?");
        $stmt->execute([$itemId]);
        
        // Return success
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        
        // Also trigger an event so other users update immediately (future proofing)
        // file_get_contents("http://127.0.0.1:YOUR_PORT/trigger_event"); // not doing now, using polling
    } catch (Exception $e) {
        handleDbError(new \PDOException($e->getMessage(), $e->getCode()), null, true);
    }
}
