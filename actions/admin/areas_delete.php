<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_REQUEST['id'] ?? null;
if (!$id) die();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if area has tables
    $check = $pdo->prepare("SELECT COUNT(*) FROM `tables` WHERE area_id = ?");
    $check->execute([$id]);
    if ($check->fetchColumn() > 0) {
        echo '<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: Esta zona tiene mesas asignadas. Elimínelas o muévalas primero.</div>';
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM areas WHERE id = ?");
    $stmt->execute([$id]);
    echo '';
    header('HX-Trigger: areasChanged');
    exit;
}

$stmt = $pdo->prepare("SELECT name FROM areas WHERE id = ?");
$stmt->execute([$id]);
$areaName = $stmt->fetchColumn();
if (!$areaName) die();

$check = $pdo->prepare("SELECT COUNT(*) FROM `tables` WHERE area_id = ?");
$check->execute([$id]);
$tableCount = $check->fetchColumn();
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up text-center p-6 pb-8">
        <div class="w-20 h-20 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </div>
        <h3 class="text-2xl font-bold text-gray-800 mb-2">¿Eliminar Zona?</h3>
        <p class="text-gray-500 mb-2">Estás a punto de eliminar <strong><?= htmlspecialchars($areaName) ?></strong>.</p>
        <?php if ($tableCount > 0): ?>
            <p class="text-red-500 text-sm font-bold mb-6">⚠ Esta zona tiene <?= $tableCount ?> mesa(s). Debe eliminarlas o moverlas primero.</p>
        <?php else: ?>
            <p class="text-gray-400 text-sm mb-6">Esta zona no tiene mesas asignadas.</p>
        <?php endif; ?>
        <div class="flex gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="flex-1 px-5 py-3 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-50">Cancelar</button>
            <button hx-post="actions/admin/areas_delete.php?id=<?= urlencode($id) ?>" hx-target="#modal-container"
                    class="flex-1 bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-5 rounded-xl shadow-sm shadow-red-500/20 <?= $tableCount > 0 ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= $tableCount > 0 ? 'disabled' : '' ?>>
                Eliminar
            </button>
        </div>
    </div>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

