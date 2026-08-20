<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$product_id = $_GET['id'] ?? null;
if (!$product_id) die();

// Action handling via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['extra_name'] ?? '');
        $price = floatval($_POST['extra_price'] ?? 0);
        if ($name !== '') {
            $stmt = $pdo->prepare("INSERT INTO product_extras (id, product_id, name, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([uniqid('ext_'), $product_id, $name, $price]);
        }
    } elseif ($action === 'delete') {
        $extra_id = $_POST['extra_id'] ?? '';
        if ($extra_id) {
            $stmt = $pdo->prepare("DELETE FROM product_extras WHERE id = ? AND product_id = ?");
            $stmt->execute([$extra_id, $product_id]);
        }
    }
}

$stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$productName = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM product_extras WHERE product_id = ? ORDER BY name");
$stmt->execute([$product_id]);
$extras = $stmt->fetchAll();
?>
<div id="modal-backdrop-extras" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden animate-slide-up transform transition-all relative">
        
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-orange-50">
            <div>
                <h3 class="text-xl font-bold text-orange-800">Adicionales y Extras</h3>
                <p class="text-xs text-orange-600 font-medium">Configurando para: <?= htmlspecialchars($productName) ?></p>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-orange-400 hover:text-orange-700 bg-white/50 rounded-xl transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="p-6 overflow-y-auto flex-grow bg-gray-50/30">
            
            <!-- Lista Actual -->
            <div class="space-y-2 mb-6">
                <?php if (empty($extras)): ?>
                    <div class="text-center text-gray-400 text-sm py-4">No hay ingredientes extras configurados.</div>
                <?php else: ?>
                    <?php foreach ($extras as $ex): ?>
                    <div class="bg-white border border-gray-100 rounded-xl p-3 flex items-center justify-between shadow-sm">
                        <div class="font-bold text-gray-700"><?= htmlspecialchars($ex['name']) ?></div>
                        <div class="flex items-center gap-4">
                            <div class="font-mono text-primary font-bold">+$<?= number_format($ex['price'], 2) ?></div>
                            <button hx-post="actions/admin/products_extras.php?id=<?= urlencode($product_id) ?>" 
                                    hx-vals='{"action": "delete", "extra_id": "<?= $ex['id'] ?>"}'
                                    hx-target="#modal-container"
                                    class="text-gray-400 hover:text-red-500 transition-colors p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Formulario Agregar Nuevo -->
            <form hx-post="actions/admin/products_extras.php?id=<?= urlencode($product_id) ?>" 
                  hx-target="#modal-container" 
                  class="bg-white p-4 rounded-2xl border border-gray-200 shadow-sm flex flex-col sm:flex-row gap-3">
                
                <input type="hidden" name="action" value="add">
                
                <div class="flex-grow">
                    <label class="text-[10px] uppercase font-bold text-gray-400 ml-1">Nuevo Extra</label>
                    <input type="text" name="extra_name" required placeholder="Ej. Doble Queso" class="w-full bg-gray-50 border-transparent py-2.5 px-3 rounded-lg text-sm focus:border-orange-500 focus:bg-white focus:ring-1 focus:ring-orange-500">
                </div>
                
                <div class="w-full sm:w-28">
                    <label class="text-[10px] uppercase font-bold text-gray-400 ml-1">Precio (+)</label>
                    <input type="number" step="0.01" min="0" name="extra_price" required placeholder="0.00" class="w-full bg-gray-50 border-transparent py-2.5 px-3 rounded-lg text-sm font-mono focus:border-orange-500 focus:bg-white focus:ring-1 focus:ring-orange-500">
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full sm:w-auto h-10 bg-orange-500 hover:bg-orange-600 text-white rounded-lg px-4 flex items-center justify-center transition-colors shadow-sm focus:ring-2 focus:ring-orange-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </button>
                </div>
            </form>
            
        </div>
    </div>
    
    <style>
        .animate-slide-up { animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>

