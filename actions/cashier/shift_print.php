<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$id  = $_GET['id'] ?? null;
if (!$id) die();

$shift = $pdo->prepare("
    SELECT sr.*, u1.name AS opened_by_name, u2.name AS closed_by_name
    FROM shift_reports sr
    LEFT JOIN users u1 ON sr.opened_by = u1.id
    LEFT JOIN users u2 ON sr.closed_by = u2.id
    WHERE sr.id = ?
");
$shift->execute([$id]);
$s = $shift->fetch();
if (!$s) die();

$closedAt = $s['closed_at'] ?: date('Y-m-d H:i:s');

$currencies   = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) { if ($c['is_system_base']) { $baseCurrency = $c; break; } }
$sym = $baseCurrency['symbol'] ?? '$';

$company = $pdo->query("SELECT name, logo_url FROM company_info LIMIT 1")->fetch()
        ?: ['name' => 'Bellugapp Pro', 'logo_url' => null];

// Currency breakdown
$byCurrency = $pdo->prepare("
    SELECT p.currency_code,
           COALESCE(c.symbol, p.currency_code) AS symbol,
           COALESCE(c.is_system_base, 0)        AS is_base,
           COALESCE(SUM(CASE WHEN p.original_amount IS NOT NULL THEN p.original_amount ELSE p.amount END), 0) AS total_original,
           COALESCE(SUM(p.amount), 0)            AS total_base
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    LEFT JOIN currencies c ON p.currency_code = c.code
    WHERE o.status = 'CLOSED' AND o.created_at >= ? AND o.created_at <= ?
    GROUP BY p.currency_code
    ORDER BY COALESCE(c.is_system_base, 0) DESC, p.currency_code ASC
");
$byCurrency->execute([$s['opened_at'], $closedAt]);
$currencyTotals = $byCurrency->fetchAll();

// Method breakdown
$byMethod = $pdo->prepare("
    SELECT p.method, COALESCE(SUM(p.amount), 0) AS total_base
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    WHERE o.status = 'CLOSED' AND o.created_at >= ? AND o.created_at <= ?
    GROUP BY p.method ORDER BY p.method
");
$byMethod->execute([$s['opened_at'], $closedAt]);
$methodTotals = $byMethod->fetchAll();

// Items
$itemsStmt = $pdo->prepare("
    SELECT oi.product_name, oi.unit_price,
           SUM(oi.quantity) AS total_qty,
           SUM(oi.quantity * oi.unit_price) AS subtotal
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'CLOSED'
      AND o.created_at >= ? AND o.created_at <= ?
      AND oi.product_name IS NOT NULL AND oi.product_name != ''
    GROUP BY oi.product_name, oi.unit_price
    ORDER BY subtotal DESC
");
$itemsStmt->execute([$s['opened_at'], $closedAt]);
$items = $itemsStmt->fetchAll();

$totalItems = array_sum(array_column($items, 'total_qty'));
$grandTotal = (float)$s['starting_amount'] + (float)$s['total_sales'];

function printDur($a, $b) {
    if (!$b) return 'En curso';
    $d = strtotime($b) - strtotime($a);
    $h = floor($d / 3600); $m = floor(($d % 3600) / 60);
    return $h > 0 ? "{$h}h {$m}m" : "{$m}m";
}
$methodLabels = ['CASH'=>'Efectivo','CARD'=>'Tarjeta','TRANSFER'=>'Transferencia','OTHER'=>'Otro'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Cierre de Turno</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Courier New', monospace; font-size: 12px; color: #111; background: #fff; padding: 16px; max-width: 380px; margin: 0 auto; }
.center { text-align: center; }
.bold   { font-weight: bold; }
.line   { border-top: 1px dashed #999; margin: 8px 0; }
.line2  { border-top: 2px solid #111; margin: 8px 0; }
h1 { font-size: 16px; font-weight: bold; margin-bottom: 2px; }
h2 { font-size: 13px; font-weight: bold; margin: 8px 0 4px; text-transform: uppercase; letter-spacing: 0.5px; }
.row { display: flex; justify-content: space-between; padding: 3px 0; }
.row .label { color: #555; }
.row .val   { font-weight: bold; }
table { width: 100%; border-collapse: collapse; font-size: 11px; }
thead th { border-bottom: 1px solid #333; padding: 3px 4px; text-align: left; font-weight: bold; text-transform: uppercase; font-size: 10px; }
thead th.r { text-align: right; }
thead th.c { text-align: center; }
tbody td { padding: 3px 4px; border-bottom: 1px dotted #ddd; }
tbody td.r { text-align: right; }
tbody td.c { text-align: center; font-weight: bold; }
tfoot td { padding: 4px; font-weight: bold; border-top: 1px solid #333; }
tfoot td.r { text-align: right; }
.total-box { background: #111; color: #fff; padding: 10px; text-align: center; margin-top: 10px; }
.total-box .lbl { font-size: 10px; letter-spacing: 1px; text-transform: uppercase; color: #aaa; }
.total-box .amt { font-size: 22px; font-weight: bold; letter-spacing: 1px; }
.no-print { display: block; margin: 16px auto 0; padding: 8px 24px; background: #111; color: #fff; border: none; cursor: pointer; font-size: 13px; font-family: inherit; border-radius: 4px; }
@media print {
    .no-print { display: none; }
    body { padding: 0; }
}
</style>
</head>
<body>

<!-- Company header -->
<div class="center">
    <?php if ($company['logo_url']): ?>
        <img src="./<?= htmlspecialchars($company['logo_url']) ?>" style="height:48px;margin-bottom:6px;object-fit:contain;" alt="">
    <?php endif; ?>
    <h1><?= htmlspecialchars($company['name']) ?></h1>
    <div style="font-size:11px;color:#555;margin-top:2px;">REPORTE DE TURNO</div>
</div>

<div class="line2"></div>

<!-- Shift info -->
<div class="row"><span class="label">Apertura:</span><span class="val"><?= date('d/m/Y h:i A', strtotime($s['opened_at'])) ?></span></div>
<div class="row"><span class="label">Cierre:</span><span class="val"><?= $s['closed_at'] ? date('d/m/Y h:i A', strtotime($s['closed_at'])) : 'En curso' ?></span></div>
<div class="row"><span class="label">Duración:</span><span class="val"><?= printDur($s['opened_at'], $s['closed_at']) ?></span></div>
<div class="row"><span class="label">Abierto por:</span><span class="val"><?= htmlspecialchars($s['opened_by_name'] ?? '—') ?></span></div>
<?php if ($s['closed_by_name']): ?>
<div class="row"><span class="label">Cerrado por:</span><span class="val"><?= htmlspecialchars($s['closed_by_name']) ?></span></div>
<?php endif; ?>

<div class="line"></div>

<!-- Summary -->
<h2>Resumen</h2>
<div class="row"><span class="label">Fondo inicial:</span><span class="val"><?= $sym ?><?= number_format($s['starting_amount'],2) ?></span></div>
<div class="row"><span class="label">Total ventas:</span><span class="val"><?= $sym ?><?= number_format($s['total_sales'],2) ?></span></div>
<div class="row"><span class="label">Órdenes cerradas:</span><span class="val"><?= (int)$s['order_count'] ?></span></div>
<div class="row"><span class="label">Ítems vendidos:</span><span class="val"><?= $totalItems ?></span></div>

<!-- Currency breakdown -->
<?php if (!empty($currencyTotals)): ?>
<div class="line"></div>
<h2>Arqueo por Divisa</h2>
<?php foreach ($currencyTotals as $ct): ?>
<?php
    $isBase     = (bool)$ct['is_base'];
    $displayAmt = $isBase
        ? (float)$s['starting_amount'] + (float)$ct['total_base']
        : (float)$ct['total_original'];
?>
<div class="row">
    <span class="label"><?= htmlspecialchars($ct['currency_code'] ?? '') ?><?= $isBase ? ' (base)' : '' ?>:</span>
    <span class="val"><?= htmlspecialchars($ct['symbol']) ?><?= number_format($displayAmt,2) ?><?= !$isBase ? ' ≈ ' . $sym . number_format($ct['total_base'],2) : '' ?></span>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- Method breakdown -->
<?php if (!empty($methodTotals)): ?>
<div class="line"></div>
<h2>Por Método de Pago</h2>
<?php foreach ($methodTotals as $mt): ?>
<div class="row">
    <span class="label"><?= $methodLabels[$mt['method']] ?? $mt['method'] ?>:</span>
    <span class="val"><?= $sym ?><?= number_format($mt['total_base'],2) ?></span>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- Items sold -->
<?php if (!empty($items)): ?>
<div class="line"></div>
<h2>Ítems Vendidos</h2>
<table>
    <thead>
        <tr>
            <th>Producto</th>
            <th class="c">Cant</th>
            <th class="r">P.Unit</th>
            <th class="r">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['product_name']) ?></td>
            <td class="c"><?= (int)$item['total_qty'] ?></td>
            <td class="r"><?= $sym ?><?= number_format($item['unit_price'],2) ?></td>
            <td class="r"><?= $sym ?><?= number_format($item['subtotal'],2) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <td class="bold">TOTAL</td>
            <td class="c bold"><?= $totalItems ?></td>
            <td></td>
            <td class="r bold"><?= $sym ?><?= number_format($s['total_sales'],2) ?></td>
        </tr>
    </tfoot>
</table>
<?php endif; ?>

<!-- Grand total -->
<div class="total-box">
    <div class="lbl">Total en Caja</div>
    <div class="amt"><?= $sym ?><?= number_format($grandTotal,2) ?></div>
    <div style="font-size:10px;color:#888;margin-top:2px;"><?= $baseCurrency['code'] ?? 'BASE' ?></div>
</div>

<div class="center" style="margin-top:10px;font-size:10px;color:#999;">
    Generado el <?= date('d/m/Y h:i A') ?>
</div>

<button class="no-print" onclick="window.print()">Imprimir</button>

<script>window.onload = () => window.print();</script>
</body>
</html>
