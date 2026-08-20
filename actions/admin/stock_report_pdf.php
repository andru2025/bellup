<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$pkgSearch = trim($_GET['pkg_search'] ?? '');

$pkgSearchWhere  = '';
$pkgSearchParams = [];
if ($pkgSearch !== '') {
    $pkgSearchWhere  = "AND (p_unit.name LIKE ? OR p_pkg.name LIKE ?)";
    $pkgSearchParams = ["%$pkgSearch%", "%$pkgSearch%"];
}

$pkgStmt = $pdo->prepare("
    SELECT
        p_unit.name             AS producto,
        p_unit.category         AS categoria,
        p_unit.stock            AS unidades_sueltas,
        p_pkg.name              AS nombre_caja,
        p_pkg.stock             AS cajas_disponibles,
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
$rows = $pkgStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario Cajas y Unidades — <?= date('d/m/Y') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: landscape; margin: 1.2cm; }
            .no-print { display: none !important; }
            body { background: white !important; }
            table { border-collapse: collapse; }
            th, td { border: 1px solid #e5e7eb; }
        }
        body { font-family: system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="bg-gray-50 p-6 print:bg-white print:p-0">

    <!-- Screen-only action bar -->
    <div class="no-print max-w-6xl mx-auto mb-4 flex items-center justify-between">
        <h1 class="text-lg font-bold text-gray-800">Vista previa — Inventario por Cajas y Unidades</h1>
        <button onclick="window.print()"
                class="flex items-center gap-2 bg-violet-600 text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-violet-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            Imprimir / Guardar PDF
        </button>
    </div>

    <div class="max-w-6xl mx-auto bg-white rounded-2xl shadow-sm print:shadow-none print:rounded-none p-6 print:p-0">

        <!-- Report header (shown in print too) -->
        <div class="mb-5 pb-4 border-b border-gray-200">
            <h1 class="text-2xl font-bold text-gray-900">Inventario por Cajas y Unidades</h1>
            <p class="text-sm text-gray-500 mt-1">
                Generado: <?= date('d/m/Y H:i') ?>
                <?= $pkgSearch ? ' · Búsqueda: <strong>' . htmlspecialchars($pkgSearch) . '</strong>' : ' · Todos los productos' ?>
                · <?= count($rows) ?> producto(s)
            </p>
        </div>

        <?php if (empty($rows)): ?>
            <p class="text-gray-400 text-center py-12">
                No hay productos con configuración de cajas<?= $pkgSearch ? ' que coincidan con "' . htmlspecialchars($pkgSearch) . '"' : '' ?>.
            </p>
        <?php else: ?>
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-100 border-b-2 border-gray-300">
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">#</th>
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">Producto</th>
                    <th class="text-left px-3 py-2.5 font-bold text-gray-700">Categoría</th>
                    <th class="text-center px-3 py-2.5 font-bold text-gray-700">Uds/Caja</th>
                    <th class="text-center px-3 py-2.5 font-bold text-gray-700">Uds. Sueltas</th>
                    <th class="text-center px-3 py-2.5 font-bold text-gray-700">Cajas Físicas</th>
                    <th class="text-center px-3 py-2.5 font-bold text-gray-700">Uds. en Cajas</th>
                    <th class="text-center px-3 py-2.5 font-bold text-gray-700">Total Equiv.</th>
                    <th class="text-center px-3 py-2.5 font-bold text-violet-700">Cajas Completas</th>
                    <th class="text-center px-3 py-2.5 font-bold text-violet-700">Sueltas Residuales</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $idx => $r): ?>
                <?php $total = (int)$r['total_unidades']; ?>
                <tr class="border-b border-gray-100 <?= $idx % 2 === 0 ? 'bg-white' : 'bg-gray-50' ?>">
                    <td class="px-3 py-2 text-gray-400 text-xs"><?= $idx + 1 ?></td>
                    <td class="px-3 py-2">
                        <div class="font-semibold text-gray-800"><?= htmlspecialchars($r['producto']) ?></div>
                        <div class="text-xs text-violet-500">Caja: <?= htmlspecialchars($r['nombre_caja']) ?></div>
                    </td>
                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($r['categoria'] ?? '') ?></td>
                    <td class="px-3 py-2 text-center font-mono text-gray-600"><?= (int)$r['uds_por_caja'] ?></td>
                    <td class="px-3 py-2 text-center font-mono font-bold <?= (int)$r['unidades_sueltas'] < 0 ? 'text-red-600' : 'text-gray-700' ?>">
                        <?= (int)$r['unidades_sueltas'] ?>
                    </td>
                    <td class="px-3 py-2 text-center font-mono font-bold text-violet-600"><?= (int)$r['cajas_disponibles'] ?></td>
                    <td class="px-3 py-2 text-center font-mono text-gray-500"><?= (int)$r['unidades_en_cajas'] ?></td>
                    <td class="px-3 py-2 text-center font-mono font-bold <?= $total < 0 ? 'text-red-600' : ($total === 0 ? 'text-gray-400' : 'text-emerald-600') ?>">
                        <?= $total ?>
                    </td>
                    <td class="px-3 py-2 text-center font-bold text-violet-700">
                        <?= $total >= 0 ? (int)$r['cajas_completas'] . ' caj.' : '—' ?>
                    </td>
                    <td class="px-3 py-2 text-center font-bold text-gray-700">
                        <?= $total >= 0 ? (int)$r['sueltas_residuales'] . ' uds' : 'déficit' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="mt-4 pt-3 border-t border-gray-200 text-xs text-gray-400">
            <strong>Cajas Completas</strong> = (Uds. sueltas + Cajas físicas × Uds/caja) ÷ Uds/caja &nbsp;|&nbsp;
            <strong>Sueltas Residuales</strong> = Total módulo Uds/caja
        </div>
        <?php endif; ?>
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
