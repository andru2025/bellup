<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_REQUEST['id'] ?? null;
if (!$id) die();

$purchase = $pdo->prepare("
    SELECT sp.*, p.name AS product_name, p.stock AS current_stock
    FROM stock_purchases sp
    LEFT JOIN products p ON sp.product_id = p.id
    WHERE sp.id = ?
");
$purchase->execute([$id]);
$sp = $purchase->fetch();
if (!$sp) die();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Revert stock only if product still exists
        $prod = $pdo->prepare("SELECT id, stock FROM products WHERE id = ?");
        $prod->execute([$sp['product_id']]);
        if ($prod->fetch()) {
            $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")
                ->execute([$sp['quantity'], $sp['product_id']]);
        }

        $pdo->prepare("DELETE FROM stock_purchases WHERE id = ?")->execute([$id]);

        $pdo->commit();
        header('HX-Trigger: stockChanged');
        echo '';
    } catch (PDOException $e) {
        handleDbError($e, $pdo);
    }
    exit;
}

// GET — show confirmation modal
$resultingStock = $sp['product_name'] ? ((int)$sp['current_stock'] - (int)$sp['quantity']) : null;
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up text-center p-6 pb-8">

        <div class="w-16 h-16 bg-red-50 text-red-400 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
        </div>

        <h3 class="text-xl font-bold text-gray-800 mb-2">¿Eliminar esta compra?</h3>

        <p class="text-gray-500 text-sm mb-3">
            Se eliminarán <strong><?= (int)$sp['quantity'] ?> uds</strong> de
            <?php if ($sp['product_name']): ?>
                <strong><?= htmlspecialchars($sp['product_name']) ?></strong>
            <?php else: ?>
                <span class="text-red-400">[Producto eliminado]</span>
            <?php endif; ?>
        </p>

        <?php if ($sp['product_name'] && $resultingStock !== null): ?>
            <div class="<?= $resultingStock < 0 ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-amber-50 border border-amber-200 text-amber-700' ?> rounded-xl px-4 py-2 text-sm mb-4 font-medium">
                El stock pasará de <strong><?= (int)$sp['current_stock'] ?></strong> a <strong><?= $resultingStock ?></strong> uds
                <?php if ($resultingStock < 0): ?>
                    <div class="text-xs mt-1 font-bold">⚠ El stock quedará en negativo.</div>
                <?php endif; ?>
            </div>
        <?php elseif (!$sp['product_name']): ?>
            <div class="bg-gray-50 border border-gray-200 text-gray-500 rounded-xl px-4 py-2 text-xs mb-4">
                El producto ya no existe. Solo se eliminará el registro.
            </div>
        <?php endif; ?>

        <p class="text-xs text-gray-400 mb-6">Esta acción revertirá el stock del producto.</p>

        <div class="flex gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''"
                    class="flex-1 px-4 py-3 border border-gray-200 text-gray-600 font-bold rounded-xl hover:bg-gray-50">
                Cancelar
            </button>
            <button hx-post="actions/admin/stock_delete.php?id=<?= urlencode($id) ?>"
                    hx-target="#modal-container"
                    class="flex-1 bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-4 rounded-xl shadow-sm">
                Eliminar
            </button>
        </div>
    </div>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>

