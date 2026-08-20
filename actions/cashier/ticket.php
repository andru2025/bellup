<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id) die();

$order = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$order->execute([$id]);
$o = $order->fetch();
if (!$o) die();

$items = $pdo->prepare("
    SELECT oi.*,
        (SELECT GROUP_CONCAT(CONCAT(oie.name, ' (+\$', FORMAT(oie.price, 2), ')') SEPARATOR ', ')
         FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_text,
        (SELECT COALESCE(SUM(oie.price),0) FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_total
    FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.product_name
");
$items->execute([$id]);
$orderItems = $items->fetchAll();

$payments = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY created_at");
$payments->execute([$id]);
$paymentList = $payments->fetchAll();

$company = $pdo->query("SELECT * FROM company_info LIMIT 1")->fetch();
$currencies = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) { if ($c['is_system_base']) { $baseCurrency = $c; break; } }

$grandTotal = 0;
foreach ($orderItems as $i) {
    $grandTotal += ($i['unit_price'] * $i['quantity']) + $i['extras_total'];
}

$totalPaid = 0;
foreach ($paymentList as $p) { $totalPaid += $p['amount']; }
$change = max(0, $totalPaid - $grandTotal);

$methodLabels = ['CASH'=>'Efectivo','CARD'=>'Tarjeta','TRANSFER'=>'Transfer.','OTHER'=>'Otro'];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?= substr($o['id'], -6) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; width: 80mm; padding: 4mm; font-size: 12px; color: #000; background: #fff; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .divider { border-top: 1px dashed #000; margin: 4px 0; }
        .row { display: flex; justify-content: space-between; }
        .total-row { font-size: 16px; font-weight: bold; }
        .small { font-size: 10px; color: #555; }
        @media print { body { width: 80mm; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="center bold" style="font-size: 16px; margin-bottom: 4px;">
        <?= htmlspecialchars($company['name'] ?? 'Bellugapp Pro') ?>
    </div>
    <div class="center small">
        <?= htmlspecialchars($company['address'] ?? '') ?><br>
        Tel: <?= htmlspecialchars($company['phone'] ?? '') ?>
    </div>
    
    <div class="divider"></div>
    
    <div class="small">
        Fecha: <?= date('d/m/Y h:i A', strtotime($o['created_at'])) ?><br>
        Ticket: #<?= strtoupper(substr($o['id'], -6)) ?><br>
        <?php if ($o['waiter_name']): ?>Atendió: <?= htmlspecialchars($o['waiter_name']) ?><br><?php endif; ?>
        <?php if ($o['customer_name']): ?>Cliente: <?= htmlspecialchars($o['customer_name']) ?><br><?php endif; ?>
        <?php if ($o['customer_phone']): ?>Tel: <?= htmlspecialchars($o['customer_phone']) ?><br><?php endif; ?>
        <?php if ($o['customer_doc']): ?>Doc: <?= htmlspecialchars($o['customer_doc']) ?><br><?php endif; ?>
        <?php if ($o['table_name']): ?>Mesa: <?= htmlspecialchars($o['table_name']) ?> (<?= htmlspecialchars($o['area_name']) ?>)<br><?php endif; ?>
        <?php if ($o['delivery_address']): ?>Dir: <?= htmlspecialchars($o['delivery_address']) ?><br><?php endif; ?>
    </div>
    
    <div class="divider"></div>
    
    <?php foreach ($orderItems as $i): ?>
    <div style="margin: 2px 0;">
        <div class="row">
            <span><?= $i['quantity'] ?>x <?= htmlspecialchars($i['product_name']) ?></span>
            <span>$<?= number_format($i['unit_price'] * $i['quantity'], 2) ?></span>
        </div>
        <?php if (!empty($i['extras_text'])): ?>
        <div class="row small" style="padding-left: 10px;">
            <span>+ <?= htmlspecialchars($i['extras_text']) ?></span>
            <span>$<?= number_format($i['extras_total'], 2) ?></span>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    
    <div class="divider"></div>
    
    <!-- Total en multi-divisa -->
    <div class="row total-row">
        <span>TOTAL</span>
        <span><?= ($baseCurrency['symbol'] ?? '$') ?> <?= number_format($grandTotal, 2) ?></span>
    </div>
    <?php foreach ($currencies as $c): ?>
        <?php if (!$c['is_system_base']): ?>
        <div class="row small">
            <span><?= htmlspecialchars($c['code']) ?> (Tasa: <?= number_format($c['rate'], 2) ?>)</span>
            <span><?= htmlspecialchars($c['symbol']) ?> <?= number_format($grandTotal * $c['rate'], 2) ?></span>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
    
    <?php if (!empty($paymentList)): ?>
    <div class="divider"></div>
    <div class="bold small">PAGOS RECIBIDOS:</div>
    <?php foreach ($paymentList as $p): ?>
    <div class="row small">
        <span><?= $methodLabels[$p['method']] ?? $p['method'] ?> (<?= htmlspecialchars($p['currency_code'] ?? 'USD') ?>)</span>
        <span><?= number_format($p['original_amount'] ?? $p['amount'], 2) ?></span>
    </div>
    <?php endforeach; ?>
    
    <?php if ($change > 0): ?>
    <div class="divider"></div>
    <div class="bold">VUELTO:</div>
    <?php foreach ($currencies as $c): ?>
    <div class="row small">
        <span><?= htmlspecialchars($c['code']) ?></span>
        <span><?= htmlspecialchars($c['symbol']) ?> <?= number_format($change * $c['rate'], 2) ?></span>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php endif; ?>
    
    <div class="divider"></div>
    
    <div class="center small" style="margin-top: 8px;">
        ¡Gracias por su visita!<br>Vuelva pronto.<br><br>
        <span style="font-size: 8px;">Powered by Bellugapp Pro</span>
    </div>

    <div class="center no-print" style="margin-top: 12px;">
        <button onclick="window.print()" style="padding: 8px 24px; background: #333; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px;">🖨️ Imprimir</button>
    </div>
    
    <script>window.onload = function() { window.print(); }</script>
</body>
</html>
