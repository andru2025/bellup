<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER', 'WAITER']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id) die();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$o = $stmt->fetch();
if (!$o || !$o['customer_phone']) die('Sin telefono registrado en esta orden.');

$stmt = $pdo->prepare("
    SELECT oi.*,
        (SELECT COALESCE(SUM(oie.price), 0) FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_total,
        (SELECT GROUP_CONCAT(CONCAT(oie.name, ' (+\$', FORMAT(oie.price, 2), ')') SEPARATOR ', ') FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_text
    FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.product_name
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$grandTotal = 0;
foreach ($items as $i) {
    $grandTotal += ($i['unit_price'] * $i['quantity']) + $i['extras_total'];
}

$name    = trim($o['customer_name'] ?: 'Cliente');
$shortId = strtoupper(substr($o['id'], -6));

$msg  = "Hola, {$name}!\n";
$msg .= "Aqui esta el resumen de tu pedido:\n";
$msg .= "Orden #{$shortId}\n\n";

foreach ($items as $i) {
    $subtotal = ($i['unit_price'] * $i['quantity']) + $i['extras_total'];
    $msg .= "- {$i['quantity']}x {$i['product_name']}: $" . number_format($subtotal, 2) . "\n";
    if ($i['extras_text']) {
        $msg .= "  + {$i['extras_text']}\n";
    }
    if ($i['notes']) {
        $msg .= "  Nota: {$i['notes']}\n";
    }
}

$msg .= "\nTOTAL: $" . number_format($grandTotal, 2) . "\n";

if ($o['type'] === 'DELIVERY' && $o['delivery_address']) {
    $msg .= "\nDireccion de entrega:\n" . $o['delivery_address'] . "\n";
}

$msg .= "\nGracias por preferirnos!";

$phone = preg_replace('/[^0-9]/', '', $o['customer_phone']);
header('Location: https://wa.me/' . $phone . '?text=' . rawurlencode($msg));
exit;