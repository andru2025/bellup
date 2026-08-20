<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Date filter
$filter   = $_GET['filter']    ?? 'month';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to']   ?? '';
$now      = date('Y-m-d');

// Pagination & package search
$page      = max(1, (int)($_GET['page']     ?? 1));
$pkgPage   = max(1, (int)($_GET['pkg_page'] ?? 1));
$pkgSearch = trim($_GET['pkg_search'] ?? '');
$limit     = 10;

switch ($filter) {
    case 'today':
        $whereSP = "DATE(sp.created_at) = '$now'";
        $whereO  = "DATE(o.created_at) = '$now'";
        break;
    case 'week':
        $whereSP = "sp.created_at >= '" . date('Y-m-d', strtotime('-7 days')) . "'";
        $whereO  = "o.created_at >= '" . date('Y-m-d', strtotime('-7 days')) . "'";
        break;
    case 'year':
        $whereSP = "sp.created_at >= '" . date('Y-01-01') . "'";
        $whereO  = "o.created_at >= '" . date('Y-01-01') . "'";
        break;
    case 'custom':
        $from    = $dateFrom ?: $now;
        $to      = $dateTo   ?: $now;
        $whereSP = "DATE(sp.created_at) BETWEEN '$from' AND '$to'";
        $whereO  = "DATE(o.created_at) BETWEEN '$from' AND '$to'";
        break;
    default:
        $filter  = 'month';
        $whereSP = "sp.created_at >= '" . date('Y-m-01') . "'";
        $whereO  = "o.created_at >= '" . date('Y-m-01') . "'";
}

// Optional product filter
$productId     = trim($_GET['product_id'] ?? '');
$spProdWhere   = $productId ? "AND sp.product_id = ?" : '';
$oiProdWhere   = $productId ? "AND oi.product_id = ?" : '';
$productParams = $productId ? [$productId, $productId] : [];

// Products list for filter <select>
$allProducts = $pdo->query("SELECT id, name FROM products ORDER BY name ASC")->fetchAll();

// URL helper — preserves all current state, merges with $ov
function rUrl(array $ov = []): string {
    global $filter, $dateFrom, $dateTo, $productId, $page, $pkgPage, $pkgSearch;
    $p = array_merge([
        'filter'     => $filter,
        'date_from'  => $dateFrom,
        'date_to'    => $dateTo,
        'product_id' => $productId,
        'page'       => $page,
        'pkg_page'   => $pkgPage,
        'pkg_search' => $pkgSearch,
    ], $ov);
    return 'actions/admin/stock_report.php?' . http_build_query(
        array_filter($p, fn($v) => $v !== '' && $v !== null)
    );
}

// Package/unit inventory with optional search
$pkgSearchWhere  = '';
$pkgSearchParams = [];
if ($pkgSearch !== '') {
    $pkgSearchWhere  = "AND (p_unit.name LIKE ? OR p_pkg.name LIKE ?)";
    $pkgSearchParams = ["%$pkgSearch%", "%$pkgSearch%"];
}
$pkgStmt = $pdo->prepare("
    SELECT
        p_unit.id              AS unit_id,
        p_unit.name            AS producto,
        p_unit.category        AS categoria,
        p_unit.stock           AS unidades_sueltas,
        p_pkg.name             AS nombre_caja,
        p_pkg.stock            AS cajas_disponibles,
        p_pkg.units_per_package AS uds_por_caja,
        (p_pkg.stock * p_pkg.units_per_package)                              AS unidades_en_cajas,
        (p_unit.stock + p_pkg.stock * p_pkg.units_per_package)              AS total_unidades,
        (p_unit.stock + p_pkg.stock * p_pkg.units_per_package) / p_pkg.units_per_package AS cajas_completas,
        (p_unit.stock + p_pkg.stock * p_pkg.units_per_package) % p_pkg.units_per_package AS sueltas_residuales
    FROM products p_pkg
    JOIN products p_unit ON p_pkg.sub_product_id = p_unit.id
    WHERE p_pkg.is_package = 1 $pkgSearchWhere
    ORDER BY p_unit.category, p_unit.name
");
$pkgStmt->execute($pkgSearchParams);
$allPkgs       = $pkgStmt->fetchAll();
$pkgTotal      = count($allPkgs);
$pkgTotalPages = max(1, (int)ceil($pkgTotal / $limit));
$pkgPage       = min($pkgPage, $pkgTotalPages);
$packageReport = array_slice($allPkgs, ($pkgPage - 1) * $limit, $limit);

// Main UNION ALL query (fetch all, paginate in PHP so totals stay global)
$sql = "
SELECT product_id,
       MAX(product_name) AS product_name,
       MAX(category)     AS category,
       MAX(sale_price)   AS sale_price,
       SUM(in_units)     AS in_units,
       SUM(in_cost)      AS in_cost,
       SUM(out_units)    AS out_units,
       SUM(out_revenue)  AS out_revenue
FROM (
    SELECT sp.product_id,
           COALESCE(p.name,'[Eliminado]') AS product_name,
           COALESCE(p.category,'')        AS category,
           COALESCE(p.price, 0)           AS sale_price,
           SUM(sp.quantity)               AS in_units,
           SUM(sp.total_cost)             AS in_cost,
           0 AS out_units, 0 AS out_revenue
    FROM stock_purchases sp
    LEFT JOIN products p ON sp.product_id = p.id
    WHERE $whereSP $spProdWhere
    GROUP BY sp.product_id

    UNION ALL

    SELECT oi.product_id,
           COALESCE(p.name, oi.product_name, '[Eliminado]') AS product_name,
           COALESCE(p.category,'')                          AS category,
           COALESCE(p.price, 0)                             AS sale_price,
           0 AS in_units, 0 AS in_cost,
           SUM(oi.quantity)                                 AS out_units,
           SUM(oi.quantity * oi.unit_price)                 AS out_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE o.status = 'CLOSED'
      AND oi.product_id IS NOT NULL
      AND $whereO $oiProdWhere
    GROUP BY oi.product_id
) AS t
GROUP BY product_id
ORDER BY out_revenue DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($productParams);
$allRows = $stmt->fetchAll();

// Totals from ALL rows (not just the current page)
$totalInCost   = 0;
$totalOutRev   = 0;
$totalInUnits  = 0;
$totalOutUnits = 0;
foreach ($allRows as $r) {
    $totalInCost   += $r['in_cost'];
    $totalOutRev   += $r['out_revenue'];
    $totalInUnits  += $r['in_units'];
    $totalOutUnits += $r['out_units'];
}
$totalBalance = 0;
foreach ($allRows as $r) {
    $ac = (float)$r['in_units'] > 0 ? (float)$r['in_cost'] / (float)$r['in_units'] : 0;
    $totalBalance += (float)$r['out_revenue'] - (float)$r['out_units'] * $ac;
}

// Pagination for main table
$totalCount = count($allRows);
$totalPages = max(1, (int)ceil($totalCount / $limit));
$page = min($page, $totalPages);
$rows = array_slice($allRows, ($page - 1) * $limit, $limit);

$filterLabels = ['today'=>'Hoy','week'=>'Semana','month'=>'Mes','year'=>'Año','custom'=>'Personalizado'];

// Export URLs (carry current filter state)
$xlsUrl = 'actions/admin/stock_report_xls.php?filter=' . urlencode($filter)
    . '&date_from=' . urlencode($dateFrom)
    . '&date_to='   . urlencode($dateTo)
    . '&product_id=' . urlencode($productId);

$pdfUrl = 'actions/admin/stock_report_pdf.php?pkg_search=' . urlencode($pkgSearch);
?>
<div class="animate-fade-in p-4 md:p-6" id="stock-report-module">

    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-3">
            <button hx-get="actions/admin/stock.php?filter=<?= urlencode($filter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>"
                    hx-target="#dashboard-content" hx-swap="innerHTML"
                    class="p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-xl transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </button>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Reporte de Inventario</h2>
                <p class="text-sm text-gray-500"><?= $filterLabels[$filter] ?> · <?= $totalCount ?> producto(s)</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <?php foreach (['today'=>'Hoy','week'=>'Semana','month'=>'Mes','year'=>'Año'] as $k => $v): ?>
            <button hx-get="<?= rUrl(['filter' => $k, 'page' => 1, 'pkg_page' => 1]) ?>"
                    hx-target="#dashboard-content" hx-swap="innerHTML"
                    class="px-4 py-1.5 rounded-lg text-sm font-bold transition-colors <?= $filter === $k ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                <?= $v ?>
            </button>
            <?php endforeach; ?>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <!-- Custom date range -->
            <form hx-get="actions/admin/stock_report.php" hx-target="#dashboard-content" hx-swap="innerHTML" class="flex items-end gap-2">
                <input type="hidden" name="filter" value="custom">
                <input type="hidden" name="product_id" value="<?= htmlspecialchars($productId) ?>">
                <input type="hidden" name="pkg_search" value="<?= htmlspecialchars($pkgSearch) ?>">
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

            <!-- Product filter -->
            <form hx-get="actions/admin/stock_report.php" hx-target="#dashboard-content" hx-swap="innerHTML" class="flex items-end gap-2 sm:ml-auto">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <input type="hidden" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                <input type="hidden" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                <input type="hidden" name="pkg_search" value="<?= htmlspecialchars($pkgSearch) ?>">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Producto</label>
                    <select name="product_id" class="bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-sm">
                        <option value="">— Todos —</option>
                        <?php foreach ($allProducts as $p): ?>
                            <option value="<?= htmlspecialchars($p['id']) ?>" <?= $p['id'] === $productId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="bg-gray-800 text-white font-bold py-1.5 px-4 rounded-lg text-sm hover:bg-gray-700">Ver</button>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Total Comprado</div>
            <div class="text-xl font-mono font-bold text-blue-600">$<?= number_format($totalInCost, 2) ?></div>
            <div class="text-[10px] text-gray-400 mt-1"><?= number_format($totalInUnits) ?> uds ingresadas</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Total Vendido</div>
            <div class="text-xl font-mono font-bold text-emerald-600">$<?= number_format($totalOutRev, 2) ?></div>
            <div class="text-[10px] text-gray-400 mt-1"><?= number_format($totalOutUnits) ?> uds vendidas</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Balance / Ganancia</div>
            <div class="text-xl font-mono font-bold <?= $totalBalance >= 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                <?= $totalBalance >= 0 ? '+' : '' ?>$<?= number_format(abs($totalBalance), 2) ?>
            </div>
            <?php if ($totalOutRev > 0): ?>
                <?php $totalMargin = ($totalBalance / $totalOutRev) * 100; ?>
                <div class="text-[10px] <?= $totalMargin >= 0 ? 'text-emerald-500' : 'text-red-400' ?> mt-1 font-bold"><?= number_format($totalMargin, 1) ?>% margen</div>
            <?php endif; ?>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Productos</div>
            <div class="text-xl font-mono font-bold text-gray-700"><?= $totalCount ?></div>
            <div class="text-[10px] text-gray-400 mt-1">con actividad</div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                <h3 class="font-bold text-gray-800 text-sm">Entradas vs Salidas por Producto</h3>
                <?php if ($totalPages > 1): ?>
                    <span class="text-[10px] text-gray-400 font-normal">· Pág. <?= $page ?>/<?= $totalPages ?></span>
                <?php endif; ?>
            </div>
            <a href="<?= $xlsUrl ?>" target="_blank"
               class="flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold rounded-lg hover:bg-emerald-100 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Exportar XLS
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Producto</th>
                        <th class="px-4 py-3 text-center">Entradas</th>
                        <th class="px-4 py-3 text-center hidden md:table-cell">P. Compra</th>
                        <th class="px-4 py-3 text-center">Salidas</th>
                        <th class="px-4 py-3 text-right hidden md:table-cell">Precio Venta</th>
                        <th class="px-4 py-3 text-right">Balance</th>
                        <th class="px-4 py-3 text-right hidden sm:table-cell">Margen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-400">No hay datos de actividad para este período<?= $productId ? ' y producto' : '' ?>.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r):
                        $avgCost = (float)$r['in_units'] > 0 ? (float)$r['in_cost'] / (float)$r['in_units'] : 0;
                        $cogs    = (float)$r['out_units'] * $avgCost;
                        $balance = (float)$r['out_revenue'] - $cogs;
                        $margin  = (float)$r['out_revenue'] > 0 ? ($balance / (float)$r['out_revenue']) * 100 : null;
                        $rowBg   = $balance < 0 ? 'bg-red-50/60' : '';
                    ?>
                    <tr class="hover:bg-gray-50/50 transition-colors <?= $rowBg ?>">
                        <td class="px-4 py-3">
                            <div class="font-bold text-gray-800 text-xs <?= $r['product_name'] === '[Eliminado]' ? 'text-red-400' : '' ?>">
                                <?= htmlspecialchars($r['product_name']) ?>
                            </div>
                            <?php if ($r['category']): ?>
                                <div class="text-[10px] text-gray-400"><?= htmlspecialchars($r['category']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ((int)$r['in_units'] > 0): ?>
                                <div class="font-bold text-blue-700 text-xs"><?= number_format((int)$r['in_units']) ?> uds</div>
                                <div class="text-[10px] text-blue-500 font-mono">$<?= number_format((float)$r['in_cost'], 2) ?></div>
                            <?php else: ?>
                                <span class="text-gray-300 text-xs">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center hidden md:table-cell">
                            <?php if ((float)$r['in_units'] > 0): ?>
                                <span class="font-mono text-xs text-gray-600">$<?= number_format((float)$r['in_cost'] / (float)$r['in_units'], 2) ?></span>
                                <div class="text-[10px] text-gray-400">por ud.</div>
                            <?php else: ?>
                                <span class="text-gray-300 text-xs">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ((int)$r['out_units'] > 0): ?>
                                <div class="font-bold text-emerald-700 text-xs"><?= number_format((int)$r['out_units']) ?> uds</div>
                                <div class="text-[10px] text-emerald-500 font-mono">$<?= number_format((float)$r['out_revenue'], 2) ?></div>
                            <?php else: ?>
                                <span class="text-gray-300 text-xs">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-gray-500 text-xs hidden md:table-cell">
                            $<?= number_format((float)$r['sale_price'], 2) ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <span class="font-bold font-mono text-xs <?= $balance >= 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                                <?= $balance >= 0 ? '+' : '' ?>$<?= number_format(abs($balance), 2) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right hidden sm:table-cell">
                            <?php if ($margin !== null): ?>
                                <span class="text-xs font-bold <?= $margin >= 0 ? 'text-emerald-600' : 'text-red-500' ?>">
                                    <?= number_format($margin, 1) ?>%
                                </span>
                            <?php else: ?>
                                <span class="text-gray-300 text-xs">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if (!empty($allRows)): ?>
                <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                    <tr>
                        <td class="px-4 py-3 text-xs font-bold text-gray-500 uppercase">Totales</td>
                        <td class="px-4 py-3 text-center">
                            <div class="font-bold text-blue-700 text-xs"><?= number_format($totalInUnits) ?> uds</div>
                            <div class="text-[10px] text-blue-500 font-mono">$<?= number_format($totalInCost, 2) ?></div>
                        </td>
                        <td class="px-4 py-3 text-center hidden md:table-cell">
                            <?php if ($totalInUnits > 0): ?>
                                <span class="font-mono text-xs text-gray-600">$<?= number_format($totalInCost / $totalInUnits, 2) ?></span>
                                <div class="text-[10px] text-gray-400">prom. ud.</div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="font-bold text-emerald-700 text-xs"><?= number_format($totalOutUnits) ?> uds</div>
                            <div class="text-[10px] text-emerald-500 font-mono">$<?= number_format($totalOutRev, 2) ?></div>
                        </td>
                        <td class="hidden md:table-cell"></td>
                        <td class="px-4 py-3 text-right">
                            <span class="font-bold font-mono text-sm <?= $totalBalance >= 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                                <?= $totalBalance >= 0 ? '+' : '' ?>$<?= number_format(abs($totalBalance), 2) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right hidden sm:table-cell">
                            <?php if ($totalOutRev > 0): ?>
                                <?php $gm = ($totalBalance / $totalOutRev) * 100; ?>
                                <span class="text-sm font-bold <?= $gm >= 0 ? 'text-emerald-600' : 'text-red-500' ?>">
                                    <?= number_format($gm, 1) ?>%
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <!-- Main table pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-4 py-3 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="text-xs text-gray-400">
                Mostrando <?= ($page - 1) * $limit + 1 ?>–<?= min($page * $limit, $totalCount) ?> de <?= $totalCount ?> productos
            </div>
            <div class="flex items-center gap-1">
                <?php if ($page > 1): ?>
                    <button hx-get="<?= rUrl(['page' => $page - 1]) ?>" hx-target="#dashboard-content" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-sm text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">‹</button>
                <?php endif; ?>
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <button hx-get="<?= rUrl(['page' => $i]) ?>" hx-target="#dashboard-content" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-sm font-bold rounded-lg transition-colors <?= $i === $page ? 'bg-primary text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </button>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <button hx-get="<?= rUrl(['page' => $page + 1]) ?>" hx-target="#dashboard-content" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-sm text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">›</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Reporte Inteligente de Cajas y Unidades -->
    <?php if ($pkgTotal > 0 || $pkgSearch !== ''): ?>
    <div class="bg-white rounded-2xl border border-violet-100 shadow-sm overflow-hidden mt-6">
        <div class="px-5 py-4 border-b border-violet-100 bg-violet-50/40">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-violet-800 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        Inventario por Cajas y Unidades
                    </h3>
                    <p class="text-xs text-violet-500 mt-0.5">Stock actual · calculado al momento de generar el reporte<?php if ($pkgTotalPages > 1): ?> · Pág. <?= $pkgPage ?>/<?= $pkgTotalPages ?><?php endif; ?></p>
                </div>
                <div class="flex items-center gap-2">
                    <!-- Package search -->
                    <form hx-get="actions/admin/stock_report.php" hx-target="#dashboard-content" hx-swap="innerHTML" class="flex items-center gap-1">
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                        <input type="hidden" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                        <input type="hidden" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                        <input type="hidden" name="product_id" value="<?= htmlspecialchars($productId) ?>">
                        <input type="hidden" name="page" value="<?= $page ?>">
                        <input type="text" name="pkg_search" value="<?= htmlspecialchars($pkgSearch) ?>"
                               hx-get="actions/admin/stock_report.php"
                               hx-target="#dashboard-content"
                               hx-swap="innerHTML"
                               hx-trigger="keyup changed delay:500ms"
                               hx-include="closest form"
                               placeholder="Buscar producto..."
                               class="bg-white border border-violet-200 rounded-lg px-3 py-1.5 text-sm text-gray-700 focus:outline-none focus:border-violet-400 w-40 placeholder-gray-300">
                    </form>
                    <!-- PDF export -->
                    <a href="<?= $pdfUrl ?>" target="_blank"
                       class="flex items-center gap-1.5 px-3 py-1.5 bg-violet-600 text-white text-xs font-bold rounded-lg hover:bg-violet-700 transition-colors whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        Exportar PDF
                    </a>
                </div>
            </div>
        </div>

        <?php if (empty($packageReport)): ?>
            <div class="px-5 py-8 text-center text-gray-400 text-sm">
                <?= $pkgSearch ? 'No se encontraron productos que coincidan con "' . htmlspecialchars($pkgSearch) . '".' : 'No hay productos con configuración de cajas.' ?>
            </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50">
                        <th class="px-5 py-2.5 text-left text-[10px] font-bold text-gray-400 uppercase">Producto</th>
                        <th class="px-3 py-2.5 text-center text-[10px] font-bold text-gray-400 uppercase">Uds. Sueltas</th>
                        <th class="px-3 py-2.5 text-center text-[10px] font-bold text-gray-400 uppercase hidden md:table-cell">Cajas Físicas</th>
                        <th class="px-3 py-2.5 text-center text-[10px] font-bold text-gray-400 uppercase hidden md:table-cell">Uds. en Cajas</th>
                        <th class="px-3 py-2.5 text-center text-[10px] font-bold text-gray-400 uppercase">Total Equiv.</th>
                        <th class="px-3 py-2.5 text-center text-[10px] font-bold text-violet-500 uppercase">Cajas Completas</th>
                        <th class="px-3 py-2.5 text-center text-[10px] font-bold text-violet-500 uppercase">Sueltas Residuales</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($packageReport as $r): ?>
                    <?php
                        $total   = (int)$r['total_unidades'];
                        $sueltas = (int)$r['unidades_sueltas'];
                    ?>
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-5 py-3">
                            <div class="font-bold text-gray-800"><?= htmlspecialchars($r['producto']) ?></div>
                            <div class="text-[10px] text-violet-500 mt-0.5">Caja: <?= htmlspecialchars($r['nombre_caja']) ?> (×<?= (int)$r['uds_por_caja'] ?>)</div>
                        </td>
                        <td class="px-3 py-3 text-center font-mono font-bold <?= $sueltas < 0 ? 'text-red-600' : 'text-gray-700' ?>">
                            <?= $sueltas ?>
                        </td>
                        <td class="px-3 py-3 text-center font-mono text-violet-600 font-bold hidden md:table-cell">
                            <?= (int)$r['cajas_disponibles'] ?>
                        </td>
                        <td class="px-3 py-3 text-center font-mono text-gray-500 text-xs hidden md:table-cell">
                            <?= (int)$r['unidades_en_cajas'] ?>
                        </td>
                        <td class="px-3 py-3 text-center">
                            <span class="font-mono font-bold text-sm <?= $total < 0 ? 'text-red-600' : ($total === 0 ? 'text-gray-400' : 'text-emerald-600') ?>">
                                <?= $total ?>
                            </span>
                        </td>
                        <td class="px-3 py-3 text-center">
                            <?php if ($total >= 0): ?>
                                <span class="inline-flex items-center gap-1 bg-violet-100 text-violet-700 text-xs font-bold px-2.5 py-1 rounded-full">
                                    <?= (int)$r['cajas_completas'] ?> caj.
                                </span>
                            <?php else: ?>
                                <span class="text-red-500 text-xs font-bold">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-3 text-center">
                            <?php if ($total >= 0): ?>
                                <span class="inline-flex items-center gap-1 bg-gray-100 text-gray-700 text-xs font-bold px-2.5 py-1 rounded-full">
                                    <?= (int)$r['sueltas_residuales'] ?> uds
                                </span>
                            <?php else: ?>
                                <span class="text-red-500 text-xs font-bold">deficit</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Package pagination -->
        <?php if ($pkgTotalPages > 1): ?>
        <div class="px-4 py-3 border-t border-violet-100 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="text-xs text-violet-400">
                Mostrando <?= ($pkgPage - 1) * $limit + 1 ?>–<?= min($pkgPage * $limit, $pkgTotal) ?> de <?= $pkgTotal ?> productos
            </div>
            <div class="flex items-center gap-1">
                <?php if ($pkgPage > 1): ?>
                    <button hx-get="<?= rUrl(['pkg_page' => $pkgPage - 1]) ?>" hx-target="#dashboard-content" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-sm text-violet-600 bg-white border border-violet-200 rounded-lg hover:bg-violet-50 transition-colors">‹</button>
                <?php endif; ?>
                <?php for ($i = max(1, $pkgPage - 2); $i <= min($pkgTotalPages, $pkgPage + 2); $i++): ?>
                    <button hx-get="<?= rUrl(['pkg_page' => $i]) ?>" hx-target="#dashboard-content" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-sm font-bold rounded-lg transition-colors <?= $i === $pkgPage ? 'bg-violet-600 text-white' : 'bg-white border border-violet-200 text-violet-600 hover:bg-violet-50' ?>">
                        <?= $i ?>
                    </button>
                <?php endfor; ?>
                <?php if ($pkgPage < $pkgTotalPages): ?>
                    <button hx-get="<?= rUrl(['pkg_page' => $pkgPage + 1]) ?>" hx-target="#dashboard-content" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-sm text-violet-600 bg-white border border-violet-200 rounded-lg hover:bg-violet-50 transition-colors">›</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="px-5 py-3 bg-gray-50/50 border-t border-gray-100">
            <p class="text-[10px] text-gray-400">
                <strong>Cajas Completas</strong> = (Unidades sueltas + Cajas físicas × Uds/caja) ÷ Uds/caja &nbsp;|&nbsp;
                <strong>Sueltas Residuales</strong> = Total ÷ Uds/caja (módulo)
            </p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>
