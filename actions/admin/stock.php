<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Resumen estadístico del mes en curso
$monthStart = date('Y-m-01');
$summaryStmt = $pdo->prepare("
    SELECT COALESCE(SUM(total_cost),0) as total_invested,
           COALESCE(SUM(quantity),0)   as total_units,
           COUNT(*)                    as total_purchases
    FROM stock_purchases sp
    WHERE sp.created_at >= ?
");
$summaryStmt->execute([$monthStart]);
$summary = $summaryStmt->fetch();

$lowStockCount = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5 AND is_package = 0")->fetchColumn();

// Low stock products (exclude package products from alert — they show in their own panel)
$lowStock = $pdo->query("
    SELECT id, name, category, stock, is_package FROM products WHERE stock <= 5 ORDER BY stock ASC
")->fetchAll();

// Package ↔ unit pairs with combined stock view
$packagePairs = $pdo->query("
    SELECT
        p_unit.id         AS unit_id,
        p_unit.name       AS unit_name,
        p_unit.category   AS unit_category,
        p_unit.stock      AS unit_stock,
        p_pkg.id          AS pkg_id,
        p_pkg.name        AS pkg_name,
        p_pkg.stock       AS pkg_stock,
        p_pkg.units_per_package AS uds_por_caja,
        (p_unit.stock + p_pkg.stock * p_pkg.units_per_package) AS total_units
    FROM products p_pkg
    JOIN products p_unit ON p_pkg.sub_product_id = p_unit.id
    WHERE p_pkg.is_package = 1
    ORDER BY p_unit.category, p_unit.name
")->fetchAll();

$packagesWithStock = $pdo->query("SELECT COUNT(*) FROM products WHERE is_package = 1 AND stock > 0")->fetchColumn();
?>
<div class="animate-fade-in p-4 md:p-6" id="stock-module"
     hx-get="actions/admin/stock.php"
     hx-trigger="stockChanged from:body"
     hx-target="#dashboard-content"
     hx-swap="innerHTML">

    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-3">
            <button hx-get="actions/admin/products.php" hx-target="#dashboard-content" hx-swap="innerHTML"
                    class="p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-xl transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </button>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Inventario</h2>
                <p class="text-sm text-gray-500">Este mes · <?= $summary['total_purchases'] ?> compra(s)</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            <button hx-get="actions/admin/stock_report.php?filter=month"
                    hx-target="#dashboard-content" hx-swap="innerHTML"
                    class="bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 px-4 py-2 rounded-xl text-sm font-bold shadow-sm flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                Reportes
            </button>
            <button hx-get="actions/admin/stock_history.php"
                    hx-target="#modal-container"
                    class="bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 px-4 py-2 rounded-xl text-sm font-bold shadow-sm flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Historial
            </button>
            <button hx-get="actions/admin/stock_form.php" hx-target="#modal-container"
                    class="bg-primary hover:bg-primary/90 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-sm flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Registrar Compra
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Total Invertido</div>
            <div class="text-xl font-mono font-bold text-emerald-600 mt-1">$<?= number_format($summary['total_invested'], 2) ?></div>
            <div class="text-[10px] text-gray-400 mt-0.5">este mes</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Unidades Ingresadas</div>
            <div class="text-xl font-mono font-bold text-blue-600 mt-1"><?= number_format($summary['total_units']) ?></div>
            <div class="text-[10px] text-gray-400 mt-0.5">este mes</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Compras Registradas</div>
            <div class="text-xl font-mono font-bold text-gray-700 mt-1"><?= $summary['total_purchases'] ?></div>
            <div class="text-[10px] text-gray-400 mt-0.5">este mes</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase">Stock Bajo (≤5)</div>
            <div class="text-xl font-mono font-bold <?= $lowStockCount > 0 ? 'text-red-600' : 'text-gray-400' ?> mt-1"><?= $lowStockCount ?></div>
            <div class="text-[10px] text-gray-400 mt-0.5">unidades</div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <?php if (!empty($lowStock)): ?>
    <div class="bg-white rounded-2xl border border-red-100 shadow-sm overflow-hidden mb-5">
        <div class="px-5 py-3 border-b border-red-100 bg-red-50 flex items-center gap-2">
            <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <h3 class="font-bold text-red-700 text-sm">Productos con Stock Bajo (≤ 5)</h3>
        </div>
        <div class="divide-y divide-gray-100">
            <?php foreach ($lowStock as $p): ?>
            <div class="px-5 py-3 flex items-center justify-between gap-3">
                <div>
                    <div class="font-bold text-gray-800 text-sm flex items-center gap-1.5">
                        <?= htmlspecialchars($p['name']) ?>
                        <?php if ($p['is_package']): ?>
                            <span class="text-[10px] bg-violet-100 text-violet-600 font-bold px-1.5 py-0.5 rounded">CAJA</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($p['category']): ?>
                        <div class="text-[10px] text-gray-400"><?= htmlspecialchars($p['category']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-3 flex-shrink-0">
                    <span class="px-2 py-0.5 <?= (int)$p['stock'] <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' ?> rounded text-xs font-bold">
                        <?= (int)$p['stock'] < 0 ? (int)$p['stock'] . ' uds' : ((int)$p['stock'] === 0 ? 'Agotado' : (int)$p['stock'] . ' uds') ?>
                    </span>
                    <button hx-get="actions/admin/stock_form.php?product_id=<?= urlencode($p['id']) ?>" hx-target="#modal-container"
                            class="bg-primary/10 hover:bg-primary/20 text-primary text-xs font-bold px-3 py-1.5 rounded-lg transition-colors">
                        Reabastecer
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Panel de Control de Cajas y Paquetes -->
    <?php if (!empty($packagePairs)): ?>
    <div class="bg-white rounded-2xl border border-violet-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-violet-100 bg-violet-50/60 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                <h3 class="font-bold text-violet-700 text-sm">Control de Cajas y Unidades</h3>
            </div>
            <span class="text-[10px] text-violet-500 font-bold"><?= count($packagePairs) ?> par(es) vinculados</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50">
                        <th class="px-5 py-2 text-left text-[10px] font-bold text-gray-400 uppercase">Producto (unidad)</th>
                        <th class="px-3 py-2 text-center text-[10px] font-bold text-gray-400 uppercase">Uds. Sueltas</th>
                        <th class="px-3 py-2 text-center text-[10px] font-bold text-gray-400 uppercase hidden md:table-cell">Cajas Disponibles</th>
                        <th class="px-3 py-2 text-center text-[10px] font-bold text-gray-400 uppercase hidden md:table-cell">Uds. en Cajas</th>
                        <th class="px-3 py-2 text-center text-[10px] font-bold text-gray-400 uppercase">Total Equiv.</th>
                        <th class="px-3 py-2 text-right text-[10px] font-bold text-gray-400 uppercase">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($packagePairs as $pair): ?>
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-5 py-3">
                            <div class="font-bold text-gray-800"><?= htmlspecialchars($pair['unit_name']) ?></div>
                            <div class="text-[10px] text-violet-500 font-medium mt-0.5">Caja: <?= htmlspecialchars($pair['pkg_name']) ?> (×<?= (int)$pair['uds_por_caja'] ?>)</div>
                        </td>
                        <td class="px-3 py-3 text-center">
                            <span class="font-mono font-bold <?= (int)$pair['unit_stock'] < 0 ? 'text-red-600' : 'text-gray-700' ?>">
                                <?= (int)$pair['unit_stock'] ?>
                            </span>
                        </td>
                        <td class="px-3 py-3 text-center hidden md:table-cell">
                            <span class="font-mono font-bold <?= (int)$pair['pkg_stock'] <= 0 ? 'text-gray-400' : 'text-violet-600' ?>">
                                <?= (int)$pair['pkg_stock'] ?>
                            </span>
                        </td>
                        <td class="px-3 py-3 text-center hidden md:table-cell">
                            <span class="font-mono text-gray-500 text-xs">
                                <?= (int)($pair['pkg_stock'] * $pair['uds_por_caja']) ?>
                            </span>
                        </td>
                        <td class="px-3 py-3 text-center">
                            <?php $total = (int)$pair['total_units']; ?>
                            <span class="font-mono font-bold text-sm <?= $total < 0 ? 'text-red-600' : ($total === 0 ? 'text-gray-400' : 'text-emerald-600') ?>">
                                <?= $total ?>
                            </span>
                        </td>
                        <td class="px-3 py-3 text-right">
                            <button hx-get="actions/admin/stock_form.php?product_id=<?= urlencode($pair['pkg_id']) ?>" hx-target="#modal-container"
                                    class="bg-violet-50 hover:bg-violet-100 text-violet-600 text-xs font-bold px-3 py-1.5 rounded-lg transition-colors">
                                + Caja
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>
