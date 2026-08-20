<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);
session_write_close();

$pdo = getDB();

header('Content-Type: application/json');

$orders = $pdo->query("
    SELECT o.id, o.status, o.type, o.table_name, o.area_name,
           o.customer_name, o.customer_phone, o.customer_doc,
           o.waiter_name, o.created_at, o.total,
        (SELECT SUM(oi.unit_price * oi.quantity) + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie JOIN order_items oi2 ON oie.order_item_id = oi2.id WHERE oi2.order_id = o.id), 0) FROM order_items oi WHERE oi.order_id = o.id) as calc_total,
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id AND oi.status = 'READY') as ready_count
    FROM orders o
    WHERE o.status = 'OPEN'
    ORDER BY o.created_at DESC
")->fetchAll();

$pendingCustomer = $pdo->query("
    SELECT id, type, customer_name, customer_phone, delivery_address, created_at, total
    FROM orders
    WHERE status = 'PENDING' AND source = 'CUSTOMER' AND type IN ('DIRECT', 'DELIVERY')
    ORDER BY created_at ASC
")->fetchAll();

echo json_encode(['orders' => $orders, 'pending_customer' => $pendingCustomer]);
