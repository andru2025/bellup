<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();

// Filter params
$filter = $_GET['filter'] ?? 'today';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$now = date('Y-m-d');
switch ($filter) {
    case 'today': $whereDate = "DATE(o.created_at) = '$now'"; break;
    case 'week': $whereDate = "o.created_at >= '" . date('Y-m-d', strtotime('-7 days')) . "'"; break;
    case 'month': $whereDate = "o.created_at >= '" . date('Y-m-01') . "'"; break;
    case 'year': $whereDate = "o.created_at >= '" . date('Y-01-01') . "'"; break;
    case 'custom':
        $from = $dateFrom ?: $now;
        $to = $dateTo ?: $now;
        $whereDate = "DATE(o.created_at) BETWEEN '$from' AND '$to'";
        break;
    default: $whereDate = "DATE(o.created_at) = '$now'";
}

// Fetch orders
$orders = $pdo->query("
    SELECT o.*,
        (SELECT COALESCE(SUM(oi.unit_price * oi.quantity),0) FROM order_items oi WHERE oi.order_id = o.id) as calc_total
    FROM orders o 
    WHERE $whereDate
    ORDER BY o.created_at DESC
")->fetchAll();

// Summary
$summary = $pdo->query("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN o.status = 'CLOSED' THEN 1 ELSE 0 END) as closed_orders,
        SUM(CASE WHEN o.status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled_orders,
        COALESCE(SUM(CASE WHEN o.status = 'CLOSED' THEN o.total ELSE 0 END),0) as total_sales
    FROM orders o WHERE $whereDate
")->fetch();

// Currency breakdown
$currencyBreakdown = $pdo->query("
    SELECT p.currency_code, 
        COALESCE(SUM(p.original_amount),0) as total_original,
        COALESCE(SUM(p.amount),0) as total_base,
        COUNT(*) as num_payments
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    WHERE o.status = 'CLOSED' AND $whereDate
    GROUP BY p.currency_code ORDER BY p.currency_code
")->fetchAll();

$currencies = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) { if ($c['is_system_base']) { $baseCurrency = $c; break; } }

$typeLabels = ['DINE_IN'=>'Mesa','DIRECT'=>'Directa','DELIVERY'=>'Delivery'];
$statusLabels = ['OPEN'=>'Abierta','CLOSED'=>'Cobrada','CANCELLED'=>'Anulada'];
$statusColors = ['OPEN'=>'bg-blue-100 text-blue-700','CLOSED'=>'bg-emerald-100 text-emerald-700','CANCELLED'=>'bg-red-100 text-red-700'];
$filterLabels = ['today'=>'Hoy','week'=>'Esta Semana','month'=>'Este Mes','year'=>'Este Año','custom'=>'Personalizado'];
?>
<div class="animate-fade-in p-4 md:p-6">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Historial de Transacciones</h2>
        <p class="text-sm text-gray-500"><?= $filterLabels[$filter] ?? 'Hoy' ?> · <?= $summary['total_orders'] ?> transacción(es)</p>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6" hx-target="#dashboard-content" hx-swap="innerHTML">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <?php foreach (['today'=>'Hoy','week'=>'Semana','month'=>'Mes','year'=>'Año'] as $k => $v): ?>
            <button hx-get="actions/cashier/history.php?filter=<?= $k ?>"
                    class="px-4 py-1.5 rounded-lg text-sm font-bold transition-colors <?= $filter === $k ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                <?= $v ?>
            </button>
            <?php endforeach; ?>
        </div>
        <form hx-get="actions/cashier/history.php" class="flex items-end gap-2">
            <input type="hidden" name="filter" value="custom">
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Desde</label>
                <input type="date" name="date_from" value="<?= $dateFrom ?: $now ?>" class="bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Hasta</label>
                <input type="date" name="date_to" value="<?= $dateTo ?: $now ?>" class="bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-sm">
            </div>
            <button type="submit" class="bg-gray-800 text-white font-bold py-1.5 px-4 rounded-lg text-sm hover:bg-gray-700">Filtrar</button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Ventas (Base)</div>
            <div class="text-xl font-mono font-bold text-emerald-600 mt-1"><?= ($baseCurrency['symbol'] ?? '$') ?> <?= number_format($summary['total_sales'], 2) ?></div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Cobradas</div>
            <div class="text-xl font-mono font-bold text-blue-600 mt-1"><?= $summary['closed_orders'] ?></div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Anuladas</div>
            <div class="text-xl font-mono font-bold text-red-600 mt-1"><?= $summary['cancelled_orders'] ?></div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Total Órdenes</div>
            <div class="text-xl font-mono font-bold text-gray-700 mt-1"><?= $summary['total_orders'] ?></div>
        </div>
    </div>

    <!-- Currency Breakdown -->
    <?php if (!empty($currencyBreakdown)): ?>
    <div class="bg-gray-800 rounded-2xl p-4 mb-6">
        <div class="text-xs font-bold text-gray-400 uppercase mb-3">Desglose por Divisa</div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <?php foreach ($currencyBreakdown as $cb): ?>
            <div class="bg-white/10 rounded-xl p-3 text-center">
                <div class="text-xs text-gray-300 uppercase font-bold"><?= htmlspecialchars($cb['currency_code'] ?? 'USD') ?></div>
                <div class="text-xl font-mono font-black text-white mt-1"><?= number_format($cb['total_original'], 2) ?></div>
                <div class="text-[10px] text-gray-400"><?= $cb['num_payments'] ?> pago(s) · ≈ <?= ($baseCurrency['symbol'] ?? '$') ?> <?= number_format($cb['total_base'], 2) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Orders Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Fecha/Hora</th>
                        <th class="px-4 py-3">Orden</th>
                        <th class="px-4 py-3 hidden md:table-cell">Tipo</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No hay transacciones en este período.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orders as $o): ?>
                    <tr class="hover:bg-gray-50/50 transition-colors <?= $o['status'] === 'CANCELLED' ? 'opacity-50' : '' ?>">
                        <td class="px-4 py-3 text-xs whitespace-nowrap"><?= date('d/m/Y h:i A', strtotime($o['created_at'])) ?></td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-gray-800 text-xs"><?= htmlspecialchars($o['customer_name'] ?: ($o['table_name'] ? 'Mesa '.$o['table_name'] : 'Cliente General')) ?></div>
                            <div class="text-[10px] text-gray-400">#<?= strtoupper(substr($o['id'], -6)) ?></div>
                        </td>
                        <td class="px-4 py-3 hidden md:table-cell">
                            <span class="text-xs font-medium"><?= $typeLabels[$o['type']] ?? $o['type'] ?></span>
                        </td>
                        <td class="px-4 py-3 font-mono font-bold text-gray-800"><?= ($baseCurrency['symbol'] ?? '$') ?> <?= number_format($o['calc_total'] ?? $o['total'], 2) ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 <?= $statusColors[$o['status']] ?? '' ?> rounded text-[10px] font-bold"><?= $statusLabels[$o['status']] ?? $o['status'] ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-1">
                                <button hx-get="actions/cashier/order_view.php?id=<?= urlencode($o['id']) ?>" hx-target="#modal-container"
                                        class="p-1.5 text-gray-400 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors" title="Ver orden">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </button>
                                <?php if ($o['status'] === 'CLOSED'): ?>
                                <button onclick="window.open('actions/cashier/ticket.php?id=<?= urlencode($o['id']) ?>','_blank','width=320,height=600')"
                                        class="p-1.5 text-gray-400 hover:text-emerald-500 hover:bg-emerald-50 rounded-lg transition-colors" title="Imprimir ticket">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

