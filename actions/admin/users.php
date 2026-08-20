<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;
$search = trim($_GET['search'] ?? '');

$where = "";
$params = [];
if ($search !== '') {
    $where = "WHERE u.name LIKE ? OR u.role LIKE ?";
    $term = "%{$search}%";
    $params = [$term, $term];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u $where");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

$sql = "SELECT u.*, s.name as station_name FROM users u LEFT JOIN preparation_stations s ON u.station_id = s.id $where ORDER BY u.name ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$roleColors = [
    'ADMIN'   => 'bg-purple-100 text-purple-700',
    'WAITER'  => 'bg-blue-100 text-blue-700',
    'CASHIER' => 'bg-emerald-100 text-emerald-700',
    'KITCHEN' => 'bg-orange-100 text-orange-700',
];
$roleLabels = [
    'ADMIN'   => 'Administrador',
    'WAITER'  => 'Mesero',
    'CASHIER' => 'Cajero',
    'KITCHEN' => 'Cocina',
];

$isPartial = isset($_SERVER['HTTP_HX_REQUEST']) && isset($_GET['search']);
if ($isPartial) ob_start();
?>

<?php if (!$isPartial): ?>
<div class="animate-fade-in p-6" id="users-module" hx-get="actions/admin/users.php" hx-trigger="usersChanged from:body">
    <div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Personal</h2>
            <p class="text-sm text-gray-500">Gestione accesos, PINs y roles (<?= $total ?> en total).</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="relative w-full md:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" name="search" placeholder="Buscar usuario o rol..."
                       hx-get="actions/admin/users.php"
                       hx-target="#users-table-container"
                       hx-trigger="keyup changed delay:500ms"
                       class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl bg-white text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary shadow-sm">
            </div>
            <button hx-get="actions/admin/users_form.php" hx-target="#modal-container"
                    class="bg-primary text-white px-4 py-2 rounded-xl text-sm font-bold shadow-sm hover:bg-primary/90 flex-shrink-0 flex items-center gap-2 transition-transform active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span class="hidden md:inline">Nuevo</span>
            </button>
        </div>
    </div>
    <div id="users-table-container">
<?php endif; ?>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col">
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-xs">
                        <tr>
                            <th class="px-6 py-4">Usuario</th>
                            <th class="px-6 py-4">Rol</th>
                            <th class="px-6 py-4 hidden md:table-cell">Estación</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($users)): ?>
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-400">No se encontraron usuarios.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full <?= $roleColors[$u['role']] ?? 'bg-gray-100 text-gray-500' ?> flex items-center justify-center font-bold text-xs">
                                        <?= strtoupper(mb_substr($u['name'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-800"><?= htmlspecialchars($u['name']) ?></div>
                                        <div class="flex gap-1 mt-0.5">
                                            <?php if (!$u['active']): ?>
                                                <span class="px-1.5 py-0.5 bg-red-100 text-red-600 text-[10px] font-bold rounded">Inactivo</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-1 <?= $roleColors[$u['role']] ?? 'bg-gray-100 text-gray-600' ?> rounded-lg text-xs font-bold">
                                    <?= $roleLabels[$u['role']] ?? $u['role'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-3 hidden md:table-cell text-xs text-gray-500 font-medium">
                                <?= htmlspecialchars($u['station_name'] ?? '—') ?>
                            </td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button hx-get="actions/admin/users_view.php?id=<?= urlencode($u['id']) ?>" hx-target="#modal-container"
                                            class="p-2 text-gray-400 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors" title="Ver">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </button>
                                    <button hx-get="actions/admin/users_form.php?id=<?= urlencode($u['id']) ?>" hx-target="#modal-container"
                                            class="p-2 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Editar">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    <button hx-get="actions/admin/users_delete.php?id=<?= urlencode($u['id']) ?>" hx-target="#modal-container"
                                            class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Eliminar">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPages > 1): ?>
            <div class="bg-gray-50 border-t border-gray-100 px-6 py-3 flex items-center justify-between">
                <span class="text-xs text-gray-500">Página <?= $page ?> de <?= $totalPages ?></span>
                <div class="flex items-center gap-1">
                    <?php if ($page > 1): ?>
                        <button hx-get="actions/admin/users.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" hx-target="#users-table-container" class="px-3 py-1 bg-white border border-gray-200 rounded text-sm hover:bg-gray-50">Anterior</button>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <button hx-get="actions/admin/users.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" hx-target="#users-table-container" class="px-3 py-1 bg-white border border-gray-200 rounded text-sm hover:bg-gray-50">Siguiente</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

<?php if (!$isPartial): ?>
    </div>
</div>
<?php endif; ?>
<?php if ($isPartial) { echo ob_get_clean(); exit; } ?>

