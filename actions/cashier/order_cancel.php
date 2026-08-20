<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$id = $_REQUEST['id'] ?? null;
if (!$id) die();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();

    // Restore stock for all items before cancelling
    $itemsStmt = $pdo->prepare(
        "SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL"
    );
    $itemsStmt->execute([$id]);
    foreach ($itemsStmt->fetchAll() as $item) {
        $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")
            ->execute([$item['quantity'], $item['product_id']]);
    }

    // Cancel order
    $pdo->prepare("UPDATE orders SET status = 'CANCELLED' WHERE id = ? AND status = 'OPEN'")->execute([$id]);
    // Free table
    $order = $pdo->prepare("SELECT table_id FROM orders WHERE id = ?");
    $order->execute([$id]);
    $tableId = $order->fetchColumn();
    if ($tableId) {
        $pdo->prepare("UPDATE `tables` SET status = 'FREE', waiter_id = NULL WHERE id = ?")->execute([$tableId]);
    }
    $pdo->commit();
    echo '';
    header('HX-Trigger: ordersChanged');
    exit;
}

$stmt = $pdo->prepare("SELECT customer_name, type, table_name FROM orders WHERE id = ? AND status = 'OPEN'");
$stmt->execute([$id]);
$o = $stmt->fetch();
if (!$o) die();
$label = $o['customer_name'] ?: ($o['type'] === 'DINE_IN' ? 'Mesa ' . $o['table_name'] : 'Venta Directa');
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up text-center p-6 pb-8">
        <div class="w-20 h-20 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
        </div>
        <h3 class="text-2xl font-bold text-gray-800 mb-2">¿Anular Orden?</h3>
        <p class="text-gray-500 mb-2">Se anulará la orden de <strong><?= htmlspecialchars($label) ?></strong>.</p>
        <p class="text-xs text-gray-400 mb-6">La orden quedará registrada pero no sumará en el cierre de caja.</p>
        <div class="flex gap-3">
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="flex-1 px-5 py-3 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-50">Cancelar</button>
            <button hx-post="actions/cashier/order_cancel.php?id=<?= urlencode($id) ?>" hx-target="#modal-container"
                    class="flex-1 bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-5 rounded-xl shadow-sm shadow-red-500/20">
                Anular
            </button>
        </div>
    </div>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

