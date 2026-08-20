<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();

// Migration: add column if missing (handles DBs created before column was added)
try {
    $pdo->exec("ALTER TABLE shift_reports ADD COLUMN starting_amount REAL NOT NULL DEFAULT 0.00");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['starting_amount'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO shift_reports (id, opened_at, starting_amount, opened_by) VALUES (?, ?, ?, ?)")
        ->execute([uniqid('shift_'), $now, $amount, $_SESSION['user_id']]);
    header('HX-Trigger: ordersChanged');
    echo '';
    exit;
}
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up">
        <div class="px-6 py-4 border-b border-gray-100 bg-emerald-50">
            <h3 class="text-lg font-bold text-emerald-800">Apertura de Caja</h3>
            <p class="text-xs text-emerald-600">Indique el monto con el que inicia operaciones.</p>
        </div>
        <div class="p-6">
            <form id="shiftForm" hx-post="actions/cashier/shift_open.php" hx-target="#modal-container">
                <label class="block text-xs font-bold text-gray-700 mb-1">Monto Inicial ($)</label>
                <input type="number" step="0.01" min="0" name="starting_amount" value="0.00"
                       class="w-full bg-gray-50 border border-gray-200 py-3 px-4 rounded-xl focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-2xl font-mono font-bold text-center">
                <p class="text-[10px] text-gray-400 mt-2 text-center">Puede ser 0.00 si no hay fondo de caja.</p>
            </form>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="px-5 py-2 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-100 text-sm">Cancelar</button>
            <button onclick="htmx.trigger('#shiftForm', 'submit')" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2 px-6 rounded-xl shadow-sm text-sm">Abrir Caja</button>
        </div>
    </div>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

