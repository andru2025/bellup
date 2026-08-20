<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Fetch areas with their table count
$areas = $pdo->query("
    SELECT a.*, COUNT(t.id) as table_count 
    FROM areas a 
    LEFT JOIN `tables` t ON t.area_id = a.id 
    GROUP BY a.id 
    ORDER BY a.name
")->fetchAll();

// Fetch all tables grouped by area
$allTables = $pdo->query("
    SELECT t.*, a.name as area_name 
    FROM `tables` t 
    JOIN areas a ON t.area_id = a.id 
    ORDER BY a.name, t.number + 0
")->fetchAll();

$tablesByArea = [];
foreach ($allTables as $t) {
    $tablesByArea[$t['area_id']][] = $t;
}
?>
<div class="animate-fade-in p-6" id="areas-module" hx-get="actions/admin/areas.php" hx-trigger="areasChanged from:body">
    <div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Zonas y Mesas</h2>
            <p class="text-sm text-gray-500"><?= count($areas) ?> zona(s), <?= count($allTables) ?> mesa(s) en total.</p>
        </div>
        <button hx-get="actions/admin/areas_form.php" hx-target="#modal-container"
                class="bg-primary text-white px-4 py-2 rounded-xl text-sm font-bold shadow-sm hover:bg-primary/90 flex items-center gap-2 transition-transform active:scale-95">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Nueva Zona
        </button>
    </div>

    <?php if (empty($areas)): ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8 text-center text-gray-400">
            <svg class="w-16 h-16 mx-auto mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
            <p>No hay zonas registradas. Cree la primera.</p>
        </div>
    <?php endif; ?>

    <div class="space-y-6">
        <?php foreach ($areas as $area): ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <!-- Header de Zona -->
            <div class="bg-gray-50 border-b border-gray-100 px-6 py-3 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-primary/10 text-primary rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800"><?= htmlspecialchars($area['name']) ?></h3>
                        <span class="text-xs text-gray-400"><?= $area['table_count'] ?> mesa(s)</span>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <button hx-get="actions/admin/tables_form.php?area_id=<?= urlencode($area['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors" title="Añadir Mesa">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </button>
                    <button hx-get="actions/admin/areas_form.php?id=<?= urlencode($area['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Editar Zona">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </button>
                    <button hx-get="actions/admin/areas_delete.php?id=<?= urlencode($area['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Eliminar Zona">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Lista de Mesas -->
            <?php $tables = $tablesByArea[$area['id']] ?? []; ?>
            <?php if (empty($tables)): ?>
                <div class="px-6 py-4 text-center text-gray-400 text-sm">Sin mesas asignadas a esta zona.</div>
            <?php else: ?>
                <div class="divide-y divide-gray-100">
                    <?php foreach ($tables as $table): ?>
                    <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50/50 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-gray-100 text-gray-500 rounded-lg flex items-center justify-center font-bold text-xs">
                                <?= htmlspecialchars($table['number']) ?>
                            </div>
                            <div>
                                <span class="font-bold text-gray-700 text-sm">Mesa <?= htmlspecialchars($table['number']) ?></span>
                                <?php
                                    $statusColors = ['FREE'=>'bg-green-100 text-green-600','OCCUPIED'=>'bg-red-100 text-red-600','RESERVED'=>'bg-yellow-100 text-yellow-700'];
                                    $statusLabels = ['FREE'=>'Libre','OCCUPIED'=>'Ocupada','RESERVED'=>'Reservada'];
                                ?>
                                <span class="ml-2 px-1.5 py-0.5 <?= $statusColors[$table['status']] ?? '' ?> text-[10px] font-bold rounded">
                                    <?= $statusLabels[$table['status']] ?? $table['status'] ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button hx-get="actions/admin/tables_form.php?id=<?= urlencode($table['id']) ?>" hx-target="#modal-container"
                                    class="p-1.5 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Editar Mesa">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </button>
                            <button hx-get="actions/admin/tables_delete.php?id=<?= urlencode($table['id']) ?>" hx-target="#modal-container"
                                    class="p-1.5 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Eliminar Mesa">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

