<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['cat_name'] ?? '');
        if ($name !== '') {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (id, name) VALUES (?, ?)");
                $stmt->execute([uniqid('cat_'), $name]);
            } catch (PDOException $e) {
                // Duplicate, ignore
            }
        }
    } elseif ($action === 'delete') {
        $catId = $_POST['cat_id'] ?? '';
        if ($catId) {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$catId]);
        }
    }
}

// Listar categorías
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();
?>
<div id="modal-backdrop-cats" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md max-h-[85vh] flex flex-col overflow-hidden animate-slide-up">
        
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-indigo-50">
            <div>
                <h3 class="text-lg font-bold text-indigo-800">Gestionar Categorías</h3>
                <p class="text-xs text-indigo-500 font-medium"><?= count($categories) ?> categoría(s) registrada(s)</p>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-indigo-400 hover:text-indigo-700 bg-white/60 rounded-xl transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <!-- Lista -->
        <div class="p-5 overflow-y-auto flex-grow space-y-2">
            <?php if (empty($categories)): ?>
                <div class="text-center text-gray-400 text-sm py-6">
                    <svg class="w-12 h-12 mx-auto text-gray-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    No hay categorías. Cree la primera abajo.
                </div>
            <?php else: ?>
                <?php foreach ($categories as $cat): ?>
                <div class="bg-gray-50 border border-gray-100 rounded-xl p-3 flex items-center justify-between group hover:bg-white hover:shadow-sm transition-all">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-indigo-100 text-indigo-500 rounded-lg flex items-center justify-center font-bold text-xs">
                            <?= strtoupper(mb_substr($cat['name'], 0, 2)) ?>
                        </div>
                        <span class="font-bold text-gray-700 text-sm"><?= htmlspecialchars($cat['name']) ?></span>
                    </div>
                    <button hx-post="actions/admin/categories_manager.php"
                            hx-vals='{"action":"delete","cat_id":"<?= htmlspecialchars($cat['id']) ?>"}'
                            hx-target="#modal-container"
                            class="p-1.5 text-gray-300 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors opacity-0 group-hover:opacity-100"
                            title="Eliminar categoría">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Formulario Agregar -->
        <div class="px-5 pb-5 pt-3 border-t border-gray-100 bg-gray-50/50">
            <form hx-post="actions/admin/categories_manager.php" hx-target="#modal-container" class="flex gap-2">
                <input type="hidden" name="action" value="add">
                <input type="text" name="cat_name" required placeholder="Nueva categoría..." 
                       class="flex-grow bg-white border border-gray-200 py-2.5 px-4 rounded-xl text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 font-medium">
                <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white rounded-xl px-4 flex items-center justify-center transition-colors shadow-sm">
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

