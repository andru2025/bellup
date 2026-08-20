<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Setup pagination & Search
$page = isset($_GET['page']) ? filter_var($_GET['page'], FILTER_VALIDATE_INT) : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$whereClause = "";
$params = [];

if ($search !== '') {
    $whereClause = "WHERE p.name LIKE ? OR p.category LIKE ? OR p.description LIKE ?";
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get total for pagination
$countSql = "SELECT COUNT(*) FROM products p " . $whereClause;
$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($params);
$totalRows = $stmtCount->fetchColumn();
$totalPages = ceil($totalRows / $limit);

// Fetch paginated products
$sql = "
    SELECT p.*, s.name as station_name 
    FROM products p 
    LEFT JOIN preparation_stations s ON p.station_id = s.id 
    $whereClause
    ORDER BY p.name ASC
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Si es una petición de HTMX para refrescar SOLO la tabla (ej. por búsqueda)
$isPartial = isset($_SERVER['HTTP_HX_REQUEST']) && isset($_GET['search']);
if ($isPartial) {
    ob_start();
}
?>

<?php if (!$isPartial): ?>
<div class="animate-fade-in p-6" id="products-module" hx-get="actions/admin/products.php" hx-trigger="productsChanged from:body">
    <div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Productos</h2>
            <p class="text-sm text-gray-500">Gestione el catálogo (<?= $totalRows ?> en total).</p>
        </div>
        
        <div class="flex items-center gap-3">
            <!-- Buscador -->
            <div class="relative w-full md:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <!-- El input hace un GET a esta misma página pero reemplaza sólo #products-table-container -->
                <input type="text" name="search" placeholder="Buscar producto..." 
                       hx-get="actions/admin/products.php"
                       hx-target="#products-table-container"
                       hx-trigger="keyup changed delay:500ms"
                       class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl bg-white text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary shadow-sm">
            </div>

            <button
                hx-get="actions/admin/stock.php"
                hx-target="#dashboard-content"
                hx-swap="innerHTML"
                class="bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 px-4 py-2 rounded-xl text-sm font-bold shadow-sm flex-shrink-0 flex items-center gap-2 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                <span class="hidden md:inline">Inventario</span>
            </button>
            <button
                hx-get="actions/admin/products_import_form.php"
                hx-target="#modal-container"
                class="bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 px-4 py-2 rounded-xl text-sm font-bold shadow-sm flex-shrink-0 flex items-center gap-2 transition-colors"
                title="Importar productos desde Excel"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"></path></svg>
                <span class="hidden md:inline">Importar</span>
            </button>
            <button
                hx-get="actions/admin/products_form.php"
                hx-target="#modal-container"
                class="bg-primary text-white px-4 py-2 rounded-xl text-sm font-bold shadow-sm hover:bg-primary/90 flex-shrink-0 flex items-center gap-2 transition-transform active:scale-95"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span class="hidden md:inline">Nuevo</span>
            </button>
        </div>
    </div>
    
    <div id="products-table-container">
<?php endif; ?>

        <!-- Contenedor del listado a refrescar -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-xs">
                        <tr>
                            <th class="px-6 py-4">Producto</th>
                            <th class="px-6 py-4">Precio</th>
                            <th class="px-6 py-4 hidden lg:table-cell">Preparación</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-400">
                                    No se encontraron productos.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($products as $item): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <?php if ($item['image_url']): ?>
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" class="w-10 h-10 rounded-lg object-cover bg-gray-100">
                                    <?php else: ?>
                                        <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="font-bold text-gray-800"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            <span class="inline-flex px-1.5 py-0.5 bg-gray-100 text-gray-600 text-[10px] font-bold rounded uppercase tracking-wider">
                                                <?= htmlspecialchars($item['category'] ?? 'Sin categoría') ?>
                                            </span>
                                            <?php if (!$item['is_available'] || $item['stock'] <= 0): ?>
                                                <span class="inline-flex px-1.5 py-0.5 bg-red-100 text-red-600 text-[10px] font-bold rounded">Agotado</span>
                                            <?php endif; ?>
                                            <span class="inline-flex px-1.5 py-0.5 bg-blue-50 border border-blue-100 text-blue-600 text-[10px] font-bold rounded">
                                                Stock: <?= (int)$item['stock'] ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3 font-mono font-bold text-gray-800">
                                $<?= number_format($item['price'], 2) ?>
                            </td>
                            <td class="px-6 py-3 hidden lg:table-cell text-xs font-medium text-gray-500">
                                <?= htmlspecialchars($item['station_name'] ?? 'General') ?>
                            </td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-center gap-1">
                                    <!-- Ojo: Ver Detalles -->
                                    <button 
                                        hx-get="actions/admin/products_view.php?id=<?= urlencode($item['id']) ?>"
                                        hx-target="#modal-container"
                                        class="p-2 text-gray-400 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors"
                                        title="Ver detalles"
                                    >
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </button>
                                    
                                    <!-- Lápiz: Editar -->
                                    <button 
                                        hx-get="actions/admin/products_form.php?id=<?= urlencode($item['id']) ?>"
                                        hx-target="#modal-container"
                                        class="p-2 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors"
                                        title="Editar"
                                    >
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    
                                    <!-- Basurero: Eliminar -->
                                    <button 
                                        hx-get="actions/admin/products_delete.php?id=<?= urlencode($item['id']) ?>"
                                        hx-target="#modal-container"
                                        class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors"
                                        title="Eliminar"
                                    >
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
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
            <div class="bg-gray-50 border-t border-gray-100 px-6 py-3 flex items-center justify-between">
                <span class="text-xs text-gray-500">Página <?= $page ?> de <?= $totalPages ?></span>
                <div class="flex items-center gap-1">
                    <?php if ($page > 1): ?>
                        <button hx-get="actions/admin/products.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" hx-target="#products-table-container" class="px-3 py-1 bg-white border border-gray-200 rounded text-sm hover:bg-gray-50">Anterior</button>
                    <?php endif; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <button hx-get="actions/admin/products.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" hx-target="#products-table-container" class="px-3 py-1 bg-white border border-gray-200 rounded text-sm hover:bg-gray-50">Siguiente</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
        </div>

<?php if (!$isPartial): ?>
    </div>
</div>
<?php endif; ?>

<?php
if ($isPartial) {
    echo ob_get_clean();
    exit;
}
?>

