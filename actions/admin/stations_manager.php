<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['station_name'] ?? '');
        if ($name !== '') {
            try {
                $stmt = $pdo->prepare("INSERT INTO preparation_stations (id, name) VALUES (?, ?)");
                $stmt->execute([uniqid('st_'), $name]);
            } catch (PDOException $e) {
                // Duplicate or error, ignore
            }
        }
    } elseif ($action === 'delete') {
        $stId = $_POST['station_id'] ?? '';
        if ($stId) {
            // Check if any products use this station
            $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE station_id = ?");
            $check->execute([$stId]);
            $inUse = $check->fetchColumn();
            
            if ($inUse > 0) {
                // Don't delete, will show warning inline
                $deleteError = "Esta estación tiene $inUse producto(s) asignado(s). Reasígnelos antes de eliminar.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM preparation_stations WHERE id = ?");
                $stmt->execute([$stId]);
            }
        }
    }
}

// Listar estaciones
$stmt = $pdo->query("SELECT * FROM preparation_stations ORDER BY name");
$stations = $stmt->fetchAll();
?>
<div id="modal-backdrop-stations" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md max-h-[85vh] flex flex-col overflow-hidden animate-slide-up">
        
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-emerald-50">
            <div>
                <h3 class="text-lg font-bold text-emerald-800">Áreas de Preparación</h3>
                <p class="text-xs text-emerald-500 font-medium"><?= count($stations) ?> estación(es) registrada(s)</p>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-emerald-400 hover:text-emerald-700 bg-white/60 rounded-xl transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <!-- Warning -->
        <?php if (!empty($deleteError)): ?>
        <div class="mx-5 mt-4 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl px-4 py-2.5 flex items-center gap-2">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <?= htmlspecialchars($deleteError) ?>
        </div>
        <?php endif; ?>
        
        <!-- Lista -->
        <div class="p-5 overflow-y-auto flex-grow space-y-2">
            <?php if (empty($stations)): ?>
                <div class="text-center text-gray-400 text-sm py-6">
                    <svg class="w-12 h-12 mx-auto text-gray-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    No hay estaciones. Cree la primera abajo.
                </div>
            <?php else: ?>
                <?php foreach ($stations as $st): ?>
                <div class="bg-gray-50 border border-gray-100 rounded-xl p-3 flex items-center justify-between group hover:bg-white hover:shadow-sm transition-all">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        </div>
                        <div>
                            <span class="font-bold text-gray-700 text-sm"><?= htmlspecialchars($st['name']) ?></span>
                            <?php if (!$st['active']): ?>
                                <span class="ml-2 text-[10px] bg-yellow-100 text-yellow-600 px-1.5 py-0.5 rounded font-bold">Inactiva</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button hx-post="actions/admin/stations_manager.php"
                            hx-vals='{"action":"delete","station_id":"<?= htmlspecialchars($st['id']) ?>"}'
                            hx-target="#modal-container"
                            class="p-1.5 text-gray-300 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors opacity-0 group-hover:opacity-100"
                            title="Eliminar estación">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Formulario Agregar -->
        <div class="px-5 pb-5 pt-3 border-t border-gray-100 bg-gray-50/50">
            <form hx-post="actions/admin/stations_manager.php" hx-target="#modal-container" class="flex gap-2">
                <input type="hidden" name="action" value="add">
                <input type="text" name="station_name" required placeholder="Nueva estación..." 
                       class="flex-grow bg-white border border-gray-200 py-2.5 px-4 rounded-xl text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 font-medium">
                <button type="submit" class="bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl px-4 flex items-center justify-center transition-colors shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                </button>
            </form>
        </div>
    </div>
    
    <style>
        .animate-slide-up { animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>

