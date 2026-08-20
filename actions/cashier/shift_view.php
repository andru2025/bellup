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
$isOpen   = !$s['closed_at'];

// Currency info
$currencies   = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) { if ($c['is_system_base']) { $baseCurrency = $c; break; } }
$sym = $baseCurrency['symbol'] ?? '$';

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

// Sold items grouped by product + unit_price
$itemsStmt = $pdo->prepare("
    SELECT
        oi.product_name,
        oi.unit_price,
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

function dur($a, $b) {
    if (!$b) return 'En curso';
    $d = strtotime($b) - strtotime($a);
    $h = floor($d / 3600); $m = floor(($d % 3600) / 60);
    return $h > 0 ? "{$h}h {$m}m" : "{$m}m";
}
$methodLabels = ['CASH'=>'Efectivo','CARD'=>'Tarjeta','TRANSFER'=>'Transferencia','OTHER'=>'Otro'];
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target===this)document.getElementById('modal-container').innerHTML=''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl max-h-[92vh] flex flex-col overflow-hidden animate-slide-up">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between <?= $isOpen ? 'bg-emerald-50' : 'bg-gray-50' ?>">
            <div>
                <h3 class="text-lg font-bold <?= $isOpen ? 'text-emerald-800' : 'text-gray-800' ?>">
                    Detalle de Turno
                    <?php if ($isOpen): ?>
                        <span class="ml-2 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-lg text-[10px] font-black align-middle">
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>Activo
                        </span>
                    <?php endif; ?>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    <?= date('d/m/Y h:i A', strtotime($s['opened_at'])) ?>
                    <?= $s['closed_at'] ? ' → ' . date('d/m/Y h:i A', strtotime($s['closed_at'])) : '' ?>
                    · <?= dur($s['opened_at'], $s['closed_at']) ?>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="window.open('actions/cashier/shift_print.php?id=<?= urlencode($id) ?>','_blank','width=420,height=700')"
                        class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100" title="Imprimir">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                </button>
                <button onclick="document.getElementById('modal-container').innerHTML=''"
                        class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="p-5 overflow-y-auto flex-grow space-y-5">

            <!-- Summary cards -->
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div class="bg-gray-50 rounded-xl p-3 text-center border border-gray-100">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Fondo</div>
                    <div class="text-sm font-mono font-bold text-gray-700 mt-0.5"><?= $sym ?><?= number_format($s['starting_amount'],2) ?></div>
                </div>
                <div class="bg-emerald-50 rounded-xl p-3 text-center border border-emerald-100">
                    <div class="text-[10px] font-bold text-emerald-500 uppercase">Ventas</div>
                    <div class="text-sm font-mono font-bold text-emerald-700 mt-0.5"><?= $sym ?><?= number_format($s['total_sales'],2) ?></div>
                </div>
                <div class="bg-blue-50 rounded-xl p-3 text-center border border-blue-100">
                    <div class="text-[10px] font-bold text-blue-500 uppercase">Órdenes</div>
                    <div class="text-sm font-mono font-bold text-blue-700 mt-0.5"><?= (int)$s['order_count'] ?></div>
                </div>
                <div class="bg-gray-50 rounded-xl p-3 text-center border border-gray-100">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Ítems</div>
                    <div class="text-sm font-mono font-bold text-gray-700 mt-0.5"><?= $totalItems ?></div>
                </div>
            </div>

            <!-- Users -->
            <div class="grid grid-cols-2 gap-2">
                <div class="bg-gray-50 rounded-xl px-4 py-2.5 border border-gray-100">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Abierto por</div>
                    <div class="text-sm font-bold text-gray-700 mt-0.5"><?= htmlspecialchars($s['opened_by_name'] ?? '—') ?></div>
                </div>
                <div class="bg-gray-50 rounded-xl px-4 py-2.5 border border-gray-100">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Cerrado por</div>
                    <div class="text-sm font-bold text-gray-700 mt-0.5"><?= htmlspecialchars($s['closed_by_name'] ?? '—') ?></div>
                </div>
            </div>

            <!-- Arqueo por divisa -->
            <?php if (!empty($currencyTotals)): ?>
            <div>
                <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Arqueo por Divisa</div>
                <div class="space-y-1.5">
                    <?php foreach ($currencyTotals as $ct): ?>
                    <?php
                        $isBase     = (bool)$ct['is_base'];
                        $displayAmt = $isBase
                            ? (float)$s['starting_amount'] + (float)$ct['total_base']
                            : (float)$ct['total_original'];
                    ?>
                    <div class="border rounded-xl px-4 py-2.5 flex items-center justify-between <?= $isBase ? 'bg-emerald-50 border-emerald-200' : 'bg-gray-50 border-gray-100' ?>">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-lg <?= $isBase ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' ?>">
                                <?= htmlspecialchars($ct['currency_code'] ?? '') ?>
                            </span>
                            <?php if ($isBase): ?>
                                <span class="text-[10px] text-emerald-500">Fondo <?= htmlspecialchars($ct['symbol']) ?><?= number_format($s['starting_amount'],2) ?> + ventas <?= htmlspecialchars($ct['symbol']) ?><?= number_format($ct['total_base'],2) ?></span>
                            <?php else: ?>
                                <span class="text-[10px] text-gray-400">≈ <?= $sym ?><?= number_format($ct['total_base'],2) ?> base</span>
                            <?php endif; ?>
                        </div>
                        <span class="font-mono font-black text-base <?= $isBase ? 'text-emerald-700' : 'text-gray-800' ?>">
                            <?= htmlspecialchars($ct['symbol']) ?><?= number_format($displayAmt,2) ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Por método -->
            <?php if (!empty($methodTotals)): ?>
            <div>
                <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Por Método de Pago</div>
                <div class="space-y-1.5">
                    <?php foreach ($methodTotals as $mt): ?>
                    <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-2 flex items-center justify-between">
                        <span class="text-sm font-bold text-gray-700"><?= $methodLabels[$mt['method']] ?? $mt['method'] ?></span>
                        <span class="font-mono font-bold text-gray-800 text-sm"><?= $sym ?><?= number_format($mt['total_base'],2) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Items vendidos -->
            <div>
                <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">
                    Ítems Vendidos
                    <span class="normal-case font-normal text-gray-400 ml-1">(<?= count($items) ?> producto<?= count($items) !== 1 ? 's' : '' ?>)</span>
                </div>
                <?php if (empty($items)): ?>
                <div class="bg-gray-50 rounded-xl p-4 text-center text-xs text-gray-400">Sin ítems en este turno.</div>
                <?php else: ?>
                <div class="bg-white border border-gray-100 rounded-xl overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-400 text-xs font-bold uppercase">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Producto</th>
                                <th class="px-3 py-2.5 text-center">Cant.</th>
                                <th class="px-3 py-2.5 text-right">P. Unit.</th>
                                <th class="px-4 py-2.5 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($items as $item): ?>
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-4 py-2.5 font-medium text-gray-800 text-xs"><?= htmlspecialchars($item['product_name']) ?></td>
                                <td class="px-3 py-2.5 text-center font-bold text-blue-600 text-xs"><?= (int)$item['total_qty'] ?></td>
                                <td class="px-3 py-2.5 text-right font-mono text-gray-500 text-xs"><?= $sym ?><?= number_format($item['unit_price'],2) ?></td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-gray-800 text-xs"><?= $sym ?><?= number_format($item['subtotal'],2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                            <tr>
                                <td class="px-4 py-2.5 text-xs font-bold text-gray-500 uppercase">Total</td>
                                <td class="px-3 py-2.5 text-center text-xs font-black text-blue-600"><?= $totalItems ?></td>
                                <td></td>
                                <td class="px-4 py-2.5 text-right font-mono font-black text-sm text-gray-800"><?= $sym ?><?= number_format($s['total_sales'],2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- Grand total -->
            <div class="bg-gray-800 rounded-2xl p-4 text-center">
                <div class="text-[10px] font-bold text-gray-400 uppercase">Total en Caja</div>
                <div class="text-3xl font-mono font-black text-white mt-1"><?= $sym ?><?= number_format($grandTotal,2) ?></div>
                <div class="text-[10px] text-gray-400 mt-1"><?= $baseCurrency['code'] ?? 'BASE' ?> · equivalente base</div>
            </div>

        </div>
    </div>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

