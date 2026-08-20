<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);
session_write_close();

$pdo = getDB();

header('Content-Type: application/json');

$tables = $pdo->query("
    SELECT t.id, t.status,
        (SELECT o.id FROM orders o WHERE o.table_id = t.id AND o.status = 'OPEN' LIMIT 1) as active_order_id,
        (SELECT COALESCE(SUM(oi.unit_price * oi.quantity), 0) + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie JOIN order_items oi2 ON oie.order_item_id = oi2.id JOIN orders o2 ON oi2.order_id = o2.id WHERE o2.table_id = t.id AND o2.status = 'OPEN'), 0) FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.table_id = t.id AND o.status = 'OPEN') as order_total,
        (SELECT COUNT(*) FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.table_id = t.id AND o.status = 'OPEN' AND oi.status = 'READY') as ready_count
    FROM `tables` t
")->fetchAll();

$pendingDineIn = (int)$pdo->query("
    SELECT COUNT(*) FROM orders
    WHERE status = 'PENDING' AND source = 'CUSTOMER' AND type = 'DINE_IN'
")->fetchColumn();

echo json_encode(['tables' => $tables, 'pending_dinin_count' => $pendingDineIn]);
