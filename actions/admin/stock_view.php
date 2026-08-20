<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id) die();

$stmt = $pdo->prepare("
    SELECT sp.*, p.name AS product_name, p.category, p.stock AS current_stock
    FROM stock_purchases sp
    LEFT JOIN products p ON sp.product_id = p.id
    WHERE sp.id = ?
");
$stmt->execute([$id]);
$sp = $stmt->fetch();
if (!$sp) die();
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-blue-50 text-blue-400 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </div>
                <h3 class="text-base font-bold text-gray-800">Detalle de Compra</h3>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''"
                    class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Contenido -->
        <div class="p-6 space-y-4">

            <!-- Producto -->
            <div class="bg-gray-50 rounded-2xl p-4">
                <?php if ($sp['product_name']): ?>
                    <div class="text-xs font-bold text-gray-400 uppercase mb-1">Producto</div>
                    <div class="font-bold text-gray-800 text-base"><?= htmlspecialchars($sp['product_name']) ?></div>
                    <?php if ($sp['category']): ?>
                        <div class="text-xs text-gray-400 mt-0.5"><?= htmlspecialchars($sp['category']) ?></div>
                    <?php endif; ?>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="text-xs text-gray-400">Stock actual:</span>
                        <span class="px-2 py-0.5 <?= (int)$sp['current_stock'] <= 5 ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-700' ?> rounded text-xs font-bold"><?= (int)$sp['current_stock'] ?> uds</span>
                    </div>
                <?php else: ?>
                    <span class="text-sm text-red-400 font-bold">[Producto eliminado]</span>
                <?php endif; ?>
            </div>

            <!-- Datos de la compra -->
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-gray-50 rounded-xl p-3">
                    <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Cantidad</div>
                    <div class="text-xl font-bold text-gray-800"><?= (int)$sp['quantity'] ?> <span class="text-sm font-normal text-gray-400">uds</span></div>
                </div>
                <div class="bg-gray-50 rounded-xl p-3">
                    <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Costo Unit.</div>
                    <div class="text-xl font-bold font-mono text-gray-800">$<?= number_format($sp['unit_cost'], 2) ?></div>
                </div>
            </div>

            <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-3 flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-600 uppercase">Total pagado</span>
                <span class="text-xl font-bold font-mono text-emerald-700">$<?= number_format($sp['total_cost'], 2) ?></span>
            </div>

            <!-- Fecha -->
            <div class="flex items-center gap-2 text-sm text-gray-500">
                <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <?= date('d/m/Y H:i', strtotime($sp['created_at'])) ?>
            </div>

            <!-- Notas -->
            <?php if ($sp['notes']): ?>
            <div class="bg-amber-50 border border-amber-100 rounded-xl p-3">
                <div class="text-[10px] font-bold text-amber-500 uppercase mb-1">Notas</div>
                <div class="text-sm text-gray-700"><?= htmlspecialchars($sp['notes']) ?></div>
            </div>
            <?php endif; ?>

        </div>

        <!-- Footer -->
        <div class="px-6 pb-6 flex gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''"
                    class="flex-1 px-4 py-2.5 border border-gray-200 text-gray-600 font-bold rounded-xl hover:bg-gray-50 text-sm">
                Cerrar
            </button>
            <button hx-get="actions/admin/stock_delete.php?id=<?= urlencode($id) ?>"
                    hx-target="#modal-container"
                    class="px-4 py-2.5 border border-red-200 text-red-500 hover:bg-red-50 font-bold rounded-xl text-sm flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                Eliminar
            </button>
        </div>
    </div>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>
