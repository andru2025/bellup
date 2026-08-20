<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'KITCHEN']);
session_write_close();

$pdo = getDB();
$stationId = $_GET['station_id'] ?? '';

header('Content-Type: application/json');

$sql = "
    SELECT oi.id as item_id, oi.product_name, oi.quantity, oi.notes, oi.status as item_status,
           o.id as order_id, o.type, o.table_name, o.customer_name, o.created_at,
           (SELECT name FROM preparation_stations WHERE id = p.station_id) as station_name,
           (SELECT GROUP_CONCAT(oie.name, ', ') FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_text
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE o.status = 'OPEN'
      AND oi.status IN ('PENDING', 'PREPARING')
      AND p.station_id IS NOT NULL
";
$params = [];
if ($stationId !== '') {
    $sql .= " AND p.station_id = ?";
    $params[] = $stationId;
}

$sql .= " ORDER BY o.created_at ASC"; // FIFO
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Group items by order
$orders = [];
foreach ($items as $item) {
    $oid = $item['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'id' => $oid,
            'type' => $item['type'],
            'table_name' => $item['table_name'],
            'customer_name' => $item['customer_name'],
            'created_at' => $item['created_at'],
            'items' => []
        ];
    }
    $orders[$oid]['items'][] = [
        'id' => $item['item_id'],
        'name' => $item['product_name'],
        'qty' => $item['quantity'],
        'notes' => $item['notes'],
        'status' => $item['item_status'],
        'station_name' => $item['station_name'],
        'extras' => $item['extras_text'] ?: null
    ];
}

echo json_encode(['orders' => array_values($orders)]);
