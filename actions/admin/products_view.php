<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_GET['id'] ?? null;

if (!$id) die();

$stmt = $pdo->prepare("
    SELECT p.*, s.name as station_name 
    FROM products p 
    LEFT JOIN preparation_stations s ON p.station_id = s.id 
    WHERE p.id = ?
");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) die();
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden animate-slide-up transform transition-all relative">
        
        <!-- Cerrar -->
        <button onclick="document.getElementById('modal-container').innerHTML = ''" class="absolute top-4 right-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full backdrop-blur-md transition-colors z-10 w-8 h-8 flex items-center justify-center cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>

        <!-- Cabecera e Imagen -->
        <div class="h-48 relative bg-gray-100 flex items-center justify-center">
            <?php if ($product['image_url']): ?>
                <img src="<?= htmlspecialchars($product['image_url']) ?>" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
            <?php else: ?>
                <svg class="w-16 h-16 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <div class="absolute bottom-0 inset-x-0 h-1/2 bg-gradient-to-t from-black/80 to-transparent"></div>
            <?php endif; ?>
            
            <div class="absolute bottom-4 left-6 right-6 text-white">
                <div class="text-xs font-bold uppercase tracking-wider text-white/80 mb-1"><?= htmlspecialchars($product['category'] ?? 'Sin categoría') ?></div>
                <h3 class="text-2xl font-bold leading-tight"><?= htmlspecialchars($product['name']) ?></h3>
            </div>
            
            <div class="absolute bottom-4 right-6 bg-primary text-white font-bold px-3 py-1 rounded-lg shadow-lg">
                $<?= number_format($product['price'], 2) ?>
            </div>
        </div>
        
        <!-- Detalles -->
        <div class="p-6">
            <?php if ($product['description']): ?>
            <div class="mb-6">
                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2">Descripción</h4>
                <p class="text-gray-700 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-2 gap-4">
                <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 flex flex-col items-center justify-center text-center">
                    <svg class="w-5 h-5 text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Preparación</div>
                    <div class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($product['station_name'] ?? 'General') ?></div>
                </div>
                
                <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 flex flex-col items-center justify-center text-center">
                    <?php if ($product['is_available']): ?>
                        <div class="w-5 h-5 rounded-full bg-green-100 text-green-500 mb-2 flex items-center justify-center"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg></div>
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Estado</div>
                        <div class="text-sm font-semibold text-green-600">Disponible</div>
                    <?php else: ?>
                        <div class="w-5 h-5 rounded-full bg-red-100 text-red-500 mb-2 flex items-center justify-center"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></div>
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Estado</div>
                        <div class="text-sm font-semibold text-red-600">Agotado</div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($product['allow_extras']): ?>
            <div class="mt-4 flex items-center justify-center gap-2 text-xs font-medium text-gray-500 bg-orange-50 text-orange-600 py-2 rounded-xl">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                Permite ingredientes extras o notas.
            </div>
            <?php endif; ?>
        </div>
        
    </div>
    
    <style>
        .animate-slide-up { animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>
