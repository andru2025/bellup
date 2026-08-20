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

$page     = max(1, intval($_GET['page']     ?? 1));
$limit    = 10;
$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');

// Combined WHERE extras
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

// Summary (respects category filter)
$summaryJoin     = $category !== '' ? "LEFT JOIN products p ON sp.product_id = p.id" : '';
$summaryCatWhere = $category !== '' ? "AND p.category = ?" : '';
$summaryParams   = $category !== '' ? [$category] : [];
$summaryStmt = $pdo->prepare("
    SELECT COALESCE(SUM(sp.total_cost),0) as total_invested,
           COALESCE(SUM(sp.quantity),0)   as total_units,
           COUNT(*)                       as total_purchases
    FROM stock_purchases sp $summaryJoin
    WHERE $whereDate $summaryCatWhere
");
$summaryStmt->execute($summaryParams);
$summary = $summaryStmt->fetch();

// Total count for pagination
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM stock_purchases sp
     LEFT JOIN products p ON sp.product_id = p.id
     WHERE $whereDate $extraWhere"
);
$countStmt->execute($filterParams);
$totalPurchases = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalPurchases / $limit));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

// Category list for dropdown
$categories = $pdo->query(
    "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category"
)->fetchAll(PDO::FETCH_COLUMN);

// Main purchase query
$purchasesStmt = $pdo->prepare("
    SELECT sp.*, p.name AS product_name, p.category, p.stock AS current_stock
    FROM stock_purchases sp
    LEFT JOIN products p ON sp.product_id = p.id
    WHERE $whereDate $extraWhere
    ORDER BY sp.created_at DESC
    LIMIT $limit OFFSET $offset
");
$purchasesStmt->execute($filterParams);
$purchases = $purchasesStmt->fetchAll();

$filterLabels = ['today'=>'Hoy','week'=>'Semana','month'=>'Mes','year'=>'Año','custom'=>'Personalizado'];

$baseUrl = 'actions/admin/stock_history.php?filter=' . urlencode($filter)
    . '&date_from=' . urlencode($dateFrom)
    . '&date_to='   . urlencode($dateTo)
    . '&search='    . urlencode($search)
    . '&category='  . urlencode($category);

$exportBase = '?filter=' . urlencode($filter)
    . '&date_from=' . urlencode($dateFrom)
    . '&date_to='   . urlencode($dateTo)
    . '&search='    . urlencode($search)
    . '&category='  . urlencode($category);

$xlsUrl = 'actions/admin/stock_history_xls.php' . $exportBase;
$pdfUrl = 'actions/admin/stock_history_pdf.php'  . $exportBase;
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-start justify-center p-4 pt-8 animate-fade-in overflow-y-auto"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-4xl flex flex-col overflow-hidden animate-slide-up mb-8">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50 flex-shrink-0">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                <h3 class="text-lg font-bold text-gray-800">Historial de Compras</h3>
                <span class="text-xs text-gray-400 font-medium"><?= $filterLabels[$filter] ?> · <?= $totalPurchases ?> registro<?= $totalPurchases !== 1 ? 's' : '' ?></span>
            </div>
            <div class="flex items-center gap-2">
                <!-- Export buttons -->
                <a href="<?= $xlsUrl ?>" target="_blank"
                   class="flex items-center gap-1 px-2.5 py-1.5 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold rounded-lg hover:bg-emerald-100 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    XLS
                </a>
                <a href="<?= $pdfUrl ?>" target="_blank"
                   class="flex items-center gap-1 px-2.5 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-lg hover:bg-red-100 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    PDF
                </a>
                <button onclick="document.getElementById('modal-container').innerHTML = ''"
                        class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100 ml-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>

        <!-- Resumen rápido del período -->
        <div class="px-6 py-3 bg-gray-50 border-b border-gray-100 flex flex-wrap gap-4 text-sm flex-shrink-0">
            <span class="text-gray-500">Total invertido: <strong class="text-emerald-600 font-mono">$<?= number_format($summary['total_invested'], 2) ?></strong></span>
            <span class="text-gray-300">·</span>
            <span class="text-gray-500">Unidades: <strong class="text-blue-600"><?= number_format($summary['total_units']) ?></strong></span>
            <span class="text-gray-300">·</span>
            <span class="text-gray-500">Compras: <strong class="text-gray-700"><?= $summary['total_purchases'] ?></strong></span>
            <?php if ($category !== ''): ?>
            <span class="text-gray-300">·</span>
            <span class="text-gray-500">Categoría: <strong class="text-primary"><?= htmlspecialchars($category) ?></strong></span>
            <?php endif; ?>
        </div>

        <!-- Filtros de período -->
        <div class="px-6 py-3 border-b border-gray-100 flex-shrink-0">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <?php foreach (['today'=>'Hoy','week'=>'Semana','month'=>'Mes','year'=>'Año'] as $k => $v): ?>
                <button hx-get="actions/admin/stock_history.php?filter=<?= $k ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>"
                        hx-target="#modal-container"
                        hx-swap="innerHTML"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors <?= $filter === $k ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                    <?= $v ?>
                </button>
                <?php endforeach; ?>
            </div>
            <form hx-get="actions/admin/stock_history.php" hx-target="#modal-container" hx-swap="innerHTML" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="filter" value="custom">
                <input type="hidden" name="search"   value="<?= htmlspecialchars($search) ?>">
                <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Desde</label>
                    <input type="date" name="date_from" value="<?= $dateFrom ?: $now ?>" class="bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Hasta</label>
                    <input type="date" name="date_to" value="<?= $dateTo ?: $now ?>" class="bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-xs">
                </div>
                <button type="submit" class="bg-gray-800 text-white font-bold py-1.5 px-3 rounded-lg text-xs hover:bg-gray-700">Filtrar</button>
            </form>
        </div>

        <!-- Búsqueda + Categoría -->
        <div class="px-6 py-3 border-b border-gray-100 flex-shrink-0 flex flex-wrap items-center gap-3">
            <!-- Búsqueda por nombre -->
            <div class="relative flex-1 min-w-[160px]">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text"
                       value="<?= htmlspecialchars($search) ?>"
                       placeholder="Buscar por producto..."
                       hx-get="actions/admin/stock_history.php?filter=<?= urlencode($filter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&category=<?= urlencode($category) ?>&page=1"
                       hx-target="#modal-container"
                       hx-swap="innerHTML"
                       hx-trigger="keyup changed delay:500ms"
                       name="search"
                       class="pl-8 pr-3 py-1.5 text-sm border border-gray-200 rounded-lg bg-gray-50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary w-full">
            </div>

            <!-- Filtro por categoría -->
            <?php if (!empty($categories)): ?>
            <form hx-get="actions/admin/stock_history.php" hx-target="#modal-container" hx-swap="innerHTML" class="flex items-center gap-1.5">
                <input type="hidden" name="filter"    value="<?= htmlspecialchars($filter) ?>">
                <input type="hidden" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                <input type="hidden" name="date_to"   value="<?= htmlspecialchars($dateTo) ?>">
                <input type="hidden" name="search"    value="<?= htmlspecialchars($search) ?>">
                <select name="category"
                        hx-get="actions/admin/stock_history.php"
                        hx-target="#modal-container"
                        hx-swap="innerHTML"
                        hx-trigger="change"
                        hx-include="closest form"
                        class="bg-gray-50 border border-gray-200 rounded-lg py-1.5 px-2 text-sm text-gray-700 focus:outline-none focus:border-primary">
                    <option value="">— Todas las categorías —</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $cat === $category ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php endif; ?>

            <!-- Limpiar filtros (si hay algo activo) -->
            <?php if ($search !== '' || $category !== ''): ?>
            <button hx-get="actions/admin/stock_history.php?filter=<?= urlencode($filter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>"
                    hx-target="#modal-container" hx-swap="innerHTML"
                    class="text-xs text-gray-400 hover:text-gray-600 underline whitespace-nowrap">
                Limpiar
            </button>
            <?php endif; ?>
        </div>

        <!-- Tabla -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Producto</th>
                        <th class="px-4 py-3 text-center">Cantidad</th>
                        <th class="px-4 py-3">Costo Unit.</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3 text-center hidden md:table-cell">Stock Actual</th>
                        <th class="px-4 py-3 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($purchases)): ?>
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">
                            <?php if ($search || $category): ?>
                                No hay compras para los filtros aplicados<?= $search ? ' ("' . htmlspecialchars($search) . '")' : '' ?><?= $category ? ' en categoría "' . htmlspecialchars($category) . '"' : '' ?>.
                            <?php else: ?>
                                No hay compras registradas en este período.
                            <?php endif; ?>
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($purchases as $p): ?>
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-4 py-3 text-xs whitespace-nowrap text-gray-500"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                        <td class="px-4 py-3">
                            <?php if ($p['product_name']): ?>
                                <div class="font-bold text-gray-800 text-xs"><?= htmlspecialchars($p['product_name']) ?></div>
                                <?php if ($p['category']): ?>
                                    <div class="text-[10px] text-gray-400"><?= htmlspecialchars($p['category']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-xs text-red-400 font-bold">[Producto eliminado]</span>
                            <?php endif; ?>
                            <?php if ($p['notes']): ?>
                                <div class="text-[10px] text-gray-400 italic"><?= htmlspecialchars($p['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center font-bold text-gray-700"><?= (int)$p['quantity'] ?></td>
                        <td class="px-4 py-3 font-mono text-gray-700">$<?= number_format($p['unit_cost'], 2) ?></td>
                        <td class="px-4 py-3 font-mono font-bold text-gray-800">$<?= number_format($p['total_cost'], 2) ?></td>
                        <td class="px-4 py-3 text-center hidden md:table-cell">
                            <?php if ($p['product_name']): ?>
                                <span class="px-2 py-0.5 <?= (int)$p['current_stock'] <= 5 ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-700' ?> rounded text-[10px] font-bold"><?= (int)$p['current_stock'] ?> uds</span>
                            <?php else: ?>
                                <span class="text-gray-300">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button hx-get="actions/admin/stock_view.php?id=<?= urlencode($p['id']) ?>"
                                        hx-target="#modal-container"
                                        class="p-1.5 text-gray-300 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors" title="Ver detalle">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </button>
                                <button hx-get="actions/admin/stock_delete.php?id=<?= urlencode($p['id']) ?>"
                                        hx-target="#modal-container"
                                        class="p-1.5 text-gray-300 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Eliminar y revertir">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-between px-4 py-3 border-t border-gray-100 flex-shrink-0">
            <span class="text-xs text-gray-400">
                Mostrando <?= $offset + 1 ?>–<?= min($offset + $limit, $totalPurchases) ?> de <?= $totalPurchases ?>
            </span>
            <div class="flex gap-1">
                <?php if ($page > 1): ?>
                    <button hx-get="<?= $baseUrl ?>&page=<?= $page - 1 ?>" hx-target="#modal-container" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-xs bg-white border border-gray-200 rounded-lg hover:bg-gray-50 text-gray-600 font-bold transition-colors">‹</button>
                <?php endif; ?>
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <button hx-get="<?= $baseUrl ?>&page=<?= $i ?>" hx-target="#modal-container" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-xs rounded-lg font-bold transition-colors <?= $i === $page ? 'bg-primary text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </button>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <button hx-get="<?= $baseUrl ?>&page=<?= $page + 1 ?>" hx-target="#modal-container" hx-swap="innerHTML"
                            class="px-3 py-1.5 text-xs bg-white border border-gray-200 rounded-lg hover:bg-gray-50 text-gray-600 font-bold transition-colors">›</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>
