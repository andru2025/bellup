<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_REQUEST['id'] ?? null;
if (!$id) die();

// Procesar eliminación
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Delete image file if exists
    $stmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $img = $stmt->fetchColumn();
    if ($img && strpos($img, './uploads/') === 0) {
        $filepath = '../../' . str_replace('./', '', $img);
        if (file_exists($filepath)) {
            unlink($filepath);
        }
    }

    try {
        $pdo->beginTransaction();

        // product_id en order_items es nullable y product_name se guarda aparte,
        // así que podemos soltar la FK sin perder el historial de ventas.
        $pdo->prepare("UPDATE order_items SET product_id = NULL WHERE product_id = ?")
            ->execute([$id]);

        // Si algún paquete usaba este producto como sub-producto, desvincularlo.
        $pdo->prepare("UPDATE products SET sub_product_id = NULL WHERE sub_product_id = ?")
            ->execute([$id]);

        // Eliminar registros de compras de inventario asociados a este producto.
        $pdo->prepare("DELETE FROM stock_purchases WHERE product_id = ?")
            ->execute([$id]);

        // Eliminar extras y favoritos (ON DELETE CASCADE los cubre, pero explícito es más seguro).
        $pdo->prepare("DELETE FROM product_extras   WHERE product_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM product_favorites WHERE product_id = ?")->execute([$id]);

        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);

        $pdo->commit();
    } catch (PDOException $e) {
        handleDbError($e, $pdo);
    }

    echo '';
    header('HX-Trigger: productsChanged');
    exit;
}

// Mostrar modal de confirmación
$stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
$stmt->execute([$id]);
$productName = $stmt->fetchColumn();

if (!$productName) die();
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up transform transition-all text-center p-6 pb-8">
        
        <div class="w-20 h-20 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </div>
        
        <h3 class="text-2xl font-bold text-gray-800 mb-2">¿Eliminar Producto?</h3>
        <p class="text-gray-500 mb-8">Estás a punto de eliminar <strong><?= htmlspecialchars($productName) ?></strong>. Esta acción no se puede deshacer.</p>
        
        <div class="flex gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="flex-1 px-5 py-3 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-50 transition-colors">Cancelar</button>
            <button hx-post="actions/admin/products_delete.php?id=<?= urlencode($id) ?>" 
                    hx-target="#modal-container"
                    class="flex-1 bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-5 rounded-xl shadow-sm transition-colors shadow-red-500/20">
                Eliminar
            </button>
        </div>
        
    </div>
    
    <style>
        .animate-slide-up { animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>

