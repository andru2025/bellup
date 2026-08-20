<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$filter   = $_GET['filter']    ?? 'month';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to']   ?? '';
$now      = date('Y-m-d');

switch ($filter) {
    case 'today':  $whereDate = "DATE(sp.created_at) = '$now'"; break;
    case 'week':   $whereDate = "sp.created_at >= '" . date('Y-m-d', strtotime('-7 days')) . "'"; break;
    case 'year':   $whereDate = "sp.created_at >= '" . date('Y-01-01') . "'"; break;
    case 'custom':
        $from = $dateFrom ?: $now;
        $to   = $dateTo   ?: $now;
        $whereDate = "DATE(sp.created_at) BETWEEN '$from' AND '$to'";
        break;
    default:
        $filter    = 'month';
        $whereDate = "sp.created_at >= '" . date('Y-m-01') . "'";
}

$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');

$extraWhere   = '';
$filterParams = [];
if ($search !== '') {
    $extraWhere    .= " AND (p.name LIKE ? OR p.category LIKE ?)";
    $filterParams[] = "%$search%";
    $filterParams[] = "%$search%";
}
if ($category !== '') {
    $extraWhere    .= " AND p.category = ?";
    $filterParams[] = $category;
}

$stmt = $pdo->prepare("
    SELECT sp.created_at, p.name AS product_name, p.category,
           sp.quantity, sp.unit_cost, sp.total_cost, sp.notes
    FROM stock_purchases sp
    LEFT JOIN products p ON sp.product_id = p.id
    WHERE $whereDate $extraWhere
    ORDER BY sp.created_at DESC
");
$stmt->execute($filterParams);
$rows = $stmt->fetchAll();

$totalCost  = array_sum(array_column($rows, 'total_cost'));
$totalUnits = array_sum(array_column($rows, 'quantity'));

$filterLabels = ['today'=>'Hoy','week'=>'Semana','month'=>'Mes','year'=>'Año','custom'=>'Personalizado'];
$periodLabel  = $filterLabels[$filter] ?? $filter;
if ($filter === 'custom') {
    $periodLabel = ($dateFrom ?: $now) . ' al ' . ($dateTo ?: $now);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Compras — <?= date('d/m/Y') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: landscape; margin: 1.2cm; }
            .no-print { display: none !important; }
            body { background: white !important; }
            th, td { border: 1px solid #e5e7eb; }
        }
        body { font-family: system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="bg-gray-50 p-6 print:bg-white print:p-0">

    <!-- Screen-only action bar -->
    <div class="no-print max-w-6xl mx-auto mb-4 flex items-center justify-between">
        <h1 class="text-lg font-bold text-gray-800">Vista previa — Historial de Compras</h1>
        <button onclick="window.print()"
                class="flex items-center gap-2 bg-red-600 text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-red-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            Imprimir / Guardar PDF
        </button>
    </div>

    <div class="max-w-6xl mx-auto bg-white rounded-2xl shadow-sm print:shadow-none print:rounded-none p-6 print:p-0">

        <!-- Report header -->
        <div class="mb-5 pb-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Historial de Compras</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Período: <strong><?= htmlspecialchars($periodLabel) ?></strong>
                    <?= $category ? ' · Categoría: <strong>' . htmlspecialchars($category) . '</strong>' : '' ?>
                    <?= $search   ? ' · Búsqueda: <strong>' . htmlspecialchars($search) . '</strong>'   : '' ?>
                    · Generado: <?= date('d/m/Y H:i') ?>
                </p>
            </div>
            <div class="flex gap-6 text-sm">
                <div class="text-right">
                    <div class="text-xs text-gray-400 uppercase font-bold">Total invertido</div>
                    <div class="text-lg font-mono font-bold text-emerald-600">$<?= number_format($totalCost, 2) ?></div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-gray-400 uppercase font-bold">Unidades</div>
                    <div class="text-lg font-bold text-blue-600"><?= number_format($totalUnits) ?></div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-gray-400 uppercase font-bold">Registros</div>
                    <div class="text-lg font-bold text-gray-700"><?= count($rows) ?></div>
                </div>
            </div>
        </div>

        <?php if (empty($rows)): ?>
            <p class="text-gray-400 text-center py-12">No hay compras registradas para los filtros aplicados.</p>
        <?php else: ?>
        <table class="w-full text-sm border-collapse">
            <thead>
                <tr class="bg-gray-100 border-b-2 border-gray-300">
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">#</th>
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">Fecha</th>
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">Producto</th>
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">Categoría</th>
                    <th class="text-center px-3 py-2.5 font-bold text-gray-700">Cantidad</th>
                    <th class="text-right px-3 py-2.5 font-bold text-gray-700">Costo Unit. ($)</th>
                    <th class="text-right px-3 py-2.5 font-bold text-gray-700">Total ($)</th>
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">Notas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $idx => $r): ?>
                <tr class="border-b border-gray-100 <?= $idx % 2 === 0 ? 'bg-white' : 'bg-gray-50' ?>">
                    <td class="px-3 py-2 text-gray-400 text-xs"><?= $idx + 1 ?></td>
                    <td class="px-3 py-2 text-xs whitespace-nowrap text-gray-500"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                    <td class="px-3 py-2 font-semibold text-gray-800"><?= htmlspecialchars($r['product_name'] ?? '[Eliminado]') ?></td>
                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($r['category'] ?? '') ?></td>
                    <td class="px-3 py-2 text-center font-bold text-gray-700"><?= (int)$r['quantity'] ?></td>
                    <td class="px-3 py-2 text-right font-mono text-gray-700">$<?= number_format($r['unit_cost'], 2) ?></td>
                    <td class="px-3 py-2 text-right font-mono font-bold text-gray-800">$<?= number_format($r['total_cost'], 2) ?></td>
                    <td class="px-3 py-2 text-gray-400 text-xs italic"><?= htmlspecialchars($r['notes'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="bg-gray-100 border-t-2 border-gray-300 font-bold">
                    <td colspan="4" class="px-3 py-2.5 text-xs font-bold text-gray-500 uppercase">Totales</td>
                    <td class="px-3 py-2.5 text-center font-bold text-gray-800"><?= number_format($totalUnits) ?></td>
                    <td class="px-3 py-2.5"></td>
                    <td class="px-3 py-2.5 text-right font-mono font-bold text-emerald-600">$<?= number_format($totalCost, 2) ?></td>
                    <td class="px-3 py-2.5"></td>
                </tr>
            </tfoot>
        </table>
        <?php endif; ?>
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
