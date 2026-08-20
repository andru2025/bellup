<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
$area_id = $_GET['area_id'] ?? null;
$table = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM `tables` WHERE id = ?");
    $stmt->execute([$id]);
    $table = $stmt->fetch();
    $area_id = $table['area_id'] ?? $area_id;
}

$areas = $pdo->query("SELECT * FROM areas ORDER BY name")->fetchAll();
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="text-lg font-bold text-gray-800"><?= $table ? 'Editar Mesa' : 'Nueva Mesa' ?></h3>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <form id="tableForm" hx-post="actions/admin/tables_save.php" hx-target="#modal-container">
                <?php if ($table): ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($table['id']) ?>">
                <?php endif; ?>

                <div class="mb-4">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Número / Nombre de Mesa</label>
                    <input type="text" name="number" required value="<?= htmlspecialchars($table['number'] ?? '') ?>"
                           class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm font-bold"
                           placeholder="Ej. 1, 2, VIP-A">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Zona</label>
                    <select name="area_id" required class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm">
                        <?php foreach ($areas as $a): ?>
                            <option value="<?= htmlspecialchars($a['id']) ?>" <?= ($area_id === $a['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="px-5 py-2 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-100 text-sm">Cancelar</button>
            <button onclick="htmx.trigger('#tableForm', 'submit')" class="bg-primary hover:bg-primary/90 text-white font-bold py-2 px-6 rounded-xl shadow-sm text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                Guardar
            </button>
        </div>
    </div>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

