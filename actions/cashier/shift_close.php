<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shift = $pdo->query("SELECT * FROM shift_reports WHERE closed_at IS NULL ORDER BY opened_at DESC LIMIT 1")->fetch();
    if ($shift) {
        try {
            $sales = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'CLOSED' AND created_at >= ?");
            $sales->execute([$shift['opened_at']]);
            $totalSales = $sales->fetchColumn();

            $countOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'CLOSED' AND created_at >= ?");
            $countOrders->execute([$shift['opened_at']]);
            $orderCount = $countOrders->fetchColumn();

            $now = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE shift_reports SET closed_at = ?, total_sales = ?, order_count = ?, closed_by = ? WHERE id = ?")
                ->execute([$now, $totalSales, $orderCount, $_SESSION['user_id'], $shift['id']]);
        } catch (PDOException $e) {
            handleDbError($e);
        }
    }
    header('HX-Trigger: ordersChanged');
    echo '';
    exit;
}

// GET: show close modal
$shift = $pdo->query("SELECT * FROM shift_reports WHERE closed_at IS NULL ORDER BY opened_at DESC LIMIT 1")->fetch();
if (!$shift) die();

$sales = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'CLOSED' AND created_at >= ?");
$sales->execute([$shift['opened_at']]);
$totalSales = $sales->fetchColumn();

$countOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'CLOSED' AND created_at >= ?");
$countOrders->execute([$shift['opened_at']]);
$orderCount = $countOrders->fetchColumn();

$cancelled = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'CANCELLED' AND created_at >= ?");
$cancelled->execute([$shift['opened_at']]);
$cancelledCount = $cancelled->fetchColumn();

// Currency breakdown joined with currencies table for symbol + is_base flag
$byCurrency = $pdo->prepare("
    SELECT
        p.currency_code,
        COALESCE(c.symbol, p.currency_code)     AS symbol,
        COALESCE(c.is_system_base, 0)            AS is_base,
        COALESCE(SUM(CASE WHEN p.original_amount IS NOT NULL THEN p.original_amount ELSE p.amount END), 0) AS total_original,
        COALESCE(SUM(p.amount), 0)               AS total_base
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    LEFT JOIN currencies c ON p.currency_code = c.code
    WHERE o.status = 'CLOSED' AND o.created_at >= ?
    GROUP BY p.currency_code
    ORDER BY COALESCE(c.is_system_base, 0) DESC, p.currency_code ASC
");
$byCurrency->execute([$shift['opened_at']]);
$currencyTotals = $byCurrency->fetchAll();

// Payment method breakdown
$byMethod = $pdo->prepare("
    SELECT p.method, COALESCE(SUM(p.amount),0) AS total_base
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    WHERE o.status = 'CLOSED' AND o.created_at >= ?
    GROUP BY p.method
    ORDER BY p.method
");
$byMethod->execute([$shift['opened_at']]);
$methodTotals = $byMethod->fetchAll();

$currencies   = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) { if ($c['is_system_base']) { $baseCurrency = $c; break; } }

$methodLabels = ['CASH'=>'Efectivo','CARD'=>'Tarjeta','TRANSFER'=>'Transferencia','OTHER'=>'Otro'];
$grandTotal   = (float)$shift['starting_amount'] + (float)$totalSales;
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden animate-slide-up">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 bg-red-50">
            <h3 class="text-lg font-bold text-red-800">Cierre de Caja</h3>
            <p class="text-xs text-red-600">Turno desde <?= date('d/m/Y h:i A', strtotime($shift['opened_at'])) ?></p>
        </div>

        <div class="p-5 overflow-y-auto flex-grow space-y-4">

            <!-- Stats row -->
            <div class="grid grid-cols-4 gap-2">
                <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100 text-center col-span-2 sm:col-span-1">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Fondo Inicial</div>
                    <div class="text-base font-mono font-bold text-gray-700 mt-1"><?= ($baseCurrency['symbol'] ?? '$') ?><?= number_format($shift['starting_amount'], 2) ?></div>
                </div>
                <div class="bg-emerald-50 rounded-2xl p-3 border border-emerald-100 text-center col-span-2 sm:col-span-1">
                    <div class="text-[10px] font-bold text-emerald-500 uppercase">Ventas</div>
                    <div class="text-base font-mono font-bold text-emerald-700 mt-1"><?= ($baseCurrency['symbol'] ?? '$') ?><?= number_format($totalSales, 2) ?></div>
                </div>
                <div class="bg-blue-50 rounded-2xl p-3 border border-blue-100 text-center">
                    <div class="text-[10px] font-bold text-blue-500 uppercase">Cerradas</div>
                    <div class="text-base font-mono font-bold text-blue-700 mt-1"><?= $orderCount ?></div>
                </div>
                <div class="bg-red-50 rounded-2xl p-3 border border-red-100 text-center">
                    <div class="text-[10px] font-bold text-red-400 uppercase">Anuladas</div>
                    <div class="text-base font-mono font-bold text-red-600 mt-1"><?= $cancelledCount ?></div>
                </div>
            </div>

            <!-- Arqueo por Divisa -->
            <div>
                <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Arqueo por Divisa</div>
                <?php if (!empty($currencyTotals)): ?>
                <div class="space-y-2">
                    <?php foreach ($currencyTotals as $ct): ?>
                    <?php
                        $isBase      = (bool)$ct['is_base'];
                        $displayAmt  = $isBase
                            ? (float)$shift['starting_amount'] + (float)$ct['total_base']
                            : (float)$ct['total_original'];
                        $sym         = htmlspecialchars($ct['symbol']);
                        $code        = htmlspecialchars($ct['currency_code'] ?? '');
                    ?>
                    <div class="border border-gray-100 rounded-xl p-3 flex items-center justify-between <?= $isBase ? 'bg-emerald-50 border-emerald-200' : 'bg-gray-50' ?>">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black px-2 py-0.5 rounded-lg <?= $isBase ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' ?>">
                                <?= $code ?>
                            </span>
                            <?php if ($isBase): ?>
                                <span class="text-[10px] text-emerald-600">Fondo <?= $sym ?><?= number_format($shift['starting_amount'],2) ?> + ventas <?= $sym ?><?= number_format($ct['total_base'],2) ?></span>
                            <?php else: ?>
                                <span class="text-[10px] text-gray-400">≈ <?= ($baseCurrency['symbol'] ?? '$') ?><?= number_format($ct['total_base'],2) ?> base</span>
                            <?php endif; ?>
                        </div>
                        <div class="font-mono font-black text-lg <?= $isBase ? 'text-emerald-700' : 'text-gray-800' ?>">
                            <?= $sym ?><?= number_format($displayAmt, 2) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 text-center text-xs text-gray-400">
                    Sin ventas registradas en este turno.
                </div>
                <?php endif; ?>
            </div>

            <!-- Por Método de Pago -->
            <?php if (!empty($methodTotals)): ?>
            <div>
                <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Por Método de Pago</div>
                <div class="space-y-1.5">
                    <?php foreach ($methodTotals as $mt): ?>
                    <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-2.5 flex items-center justify-between">
                        <span class="text-sm font-bold text-gray-700"><?= $methodLabels[$mt['method']] ?? $mt['method'] ?></span>
                        <span class="font-mono font-bold text-gray-800"><?= ($baseCurrency['symbol'] ?? '$') ?><?= number_format($mt['total_base'], 2) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Grand Total -->
            <div class="bg-gray-800 rounded-2xl p-4">
                <div class="text-[10px] font-bold text-gray-400 uppercase text-center mb-2">Total en Caja</div>
                <div class="text-3xl font-mono font-black text-white text-center"><?= ($baseCurrency['symbol'] ?? '$') ?><?= number_format($grandTotal, 2) ?></div>
                <div class="text-[10px] text-gray-400 text-center mt-1">equivalente base · <?= $baseCurrency['code'] ?? 'BASE' ?></div>
            </div>

        </div>

        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''"
                    class="px-5 py-2 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-100 text-sm">Cancelar</button>
            <button hx-post="actions/cashier/shift_close.php" hx-target="#modal-container"
                    class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-6 rounded-xl shadow-sm text-sm">Cerrar Caja</button>
        </div>
    </div>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

