<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id) die();

$stmt = $pdo->prepare("SELECT u.*, s.name as station_name FROM users u LEFT JOIN preparation_stations s ON u.station_id = s.id WHERE u.id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) die();

$roleColors = ['ADMIN'=>'bg-purple-100 text-purple-700','WAITER'=>'bg-blue-100 text-blue-700','CASHIER'=>'bg-emerald-100 text-emerald-700','KITCHEN'=>'bg-orange-100 text-orange-700'];
$roleLabels = ['ADMIN'=>'Administrador','WAITER'=>'Mesero','CASHIER'=>'Cajero','KITCHEN'=>'Cocina'];
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up text-center">
        
        <button onclick="document.getElementById('modal-container').innerHTML = ''" class="absolute top-4 right-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full backdrop-blur-md transition-colors z-10 w-8 h-8 flex items-center justify-center">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>

        <div class="pt-8 pb-4 px-6">
            <div class="w-20 h-20 rounded-full <?= $roleColors[$user['role']] ?? 'bg-gray-100 text-gray-500' ?> flex items-center justify-center font-bold text-2xl mx-auto mb-4">
                <?= strtoupper(mb_substr($user['name'], 0, 2)) ?>
            </div>
            <h3 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($user['name']) ?></h3>
            <span class="inline-block mt-2 px-3 py-1 <?= $roleColors[$user['role']] ?? 'bg-gray-100' ?> rounded-full text-xs font-bold">
                <?= $roleLabels[$user['role']] ?? $user['role'] ?>
            </span>
        </div>
        
        <div class="px-6 pb-6 grid grid-cols-2 gap-4">
            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100">
                <div class="text-[10px] font-bold text-gray-400 uppercase">PIN</div>
                <div class="text-lg font-mono font-bold text-gray-800 tracking-widest mt-1"><?= htmlspecialchars($user['pin']) ?></div>
            </div>
            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100">
                <div class="text-[10px] font-bold text-gray-400 uppercase">Estado</div>
                <?php if ($user['active']): ?>
                    <div class="text-sm font-bold text-green-600 mt-1">✓ Activo</div>
                <?php else: ?>
                    <div class="text-sm font-bold text-red-500 mt-1">✕ Inactivo</div>
                <?php endif; ?>
            </div>
            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 col-span-2">
                <div class="text-[10px] font-bold text-gray-400 uppercase">Estación Asignada</div>
                <div class="text-sm font-semibold text-gray-700 mt-1"><?= htmlspecialchars($user['station_name'] ?? 'Sin asignar') ?></div>
            </div>
        </div>
    </div>
    
    <style>
        .animate-slide-up { animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>
