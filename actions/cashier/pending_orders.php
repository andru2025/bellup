<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();

$orders = $pdo->query("
    SELECT o.id, o.type, o.customer_name, o.customer_phone, o.delivery_address,
           o.created_at, o.total,
           (SELECT SUM(oi.unit_price * oi.quantity)
              + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie
                           JOIN order_items oi2 ON oie.order_item_id = oi2.id
                          WHERE oi2.order_id = o.id), 0)
            FROM order_items oi WHERE oi.order_id = o.id) as calc_total
    FROM orders o
    WHERE o.status = 'PENDING' AND o.source = 'CUSTOMER' AND o.type IN ('DIRECT', 'DELIVERY')
    ORDER BY o.created_at ASC
")->fetchAll();

$orderItems = [];
foreach ($orders as $order) {
    $stmt = $pdo->prepare("
        SELECT oi.product_name, oi.quantity, oi.unit_price, oi.notes,
               GROUP_CONCAT(CONCAT(oie.name, ' (+\$', FORMAT(oie.price, 2), ')') SEPARATOR ', ') as extras_text,
               COALESCE(SUM(oie.price), 0) as extras_total
        FROM order_items oi
        LEFT JOIN order_item_extras oie ON oie.order_item_id = oi.id
        WHERE oi.order_id = ?
        GROUP BY oi.id
        ORDER BY oi.product_name
    ");
    $stmt->execute([$order['id']]);
    $orderItems[$order['id']] = $stmt->fetchAll();
}

$typeLabels = ['DIRECT' => 'Venta Directa', 'DELIVERY' => 'Delivery'];
$typeColors = ['DIRECT' => 'bg-emerald-100 text-emerald-700', 'DELIVERY' => 'bg-purple-100 text-purple-700'];
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target===this) document.getElementById('modal-container').innerHTML=''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden animate-slide-up">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50 flex-shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-violet-50 text-violet-500 rounded-xl flex items-center justify-center text-lg">📱</div>
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Pedidos de Clientes</h3>
                    <p class="text-xs text-gray-400"><?= count($orders) ?> pedido<?= count($orders) !== 1 ? 's' : '' ?> pendiente<?= count($orders) !== 1 ? 's' : '' ?></p>
                </div>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML=''"
                    class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Body -->
        <div class="overflow-y-auto flex-1 p-4 space-y-4">
            <?php if (empty($orders)): ?>
            <div class="text-center py-10 text-gray-400">
                <div class="text-5xl mb-3">✅</div>
                <p class="font-bold">No hay pedidos pendientes</p>
            </div>
            <?php endif; ?>

            <?php foreach ($orders as $o):
                $calcTotal = floatval($o['calc_total'] ?? $o['total']);
            ?>
            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm" id="pending-order-<?= htmlspecialchars($o['id']) ?>">

                <!-- Order header -->
                <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-gray-800"><?= htmlspecialchars($o['customer_name'] ?? 'Cliente') ?></span>
                            <span class="px-2 py-0.5 <?= $typeColors[$o['type']] ?? 'bg-gray-100 text-gray-600' ?> rounded text-[10px] font-bold"><?= $typeLabels[$o['type']] ?? $o['type'] ?></span>
                        </div>
                        <div class="text-xs text-gray-400 mt-0.5 flex flex-wrap gap-x-2">
                            <span><?= date('d/m H:i', strtotime($o['created_at'])) ?></span>
                            <?php if ($o['customer_phone']): ?>
                                <span>· <?= htmlspecialchars($o['customer_phone']) ?></span>
                            <?php endif; ?>
                            <?php if ($o['delivery_address']): ?>
                                <span class="break-all">· 📍 <?= htmlspecialchars($o['delivery_address']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="font-black text-lg text-gray-800 flex-shrink-0">$<?= number_format($calcTotal, 2) ?></div>
                </div>

                <!-- Items -->
                <div class="divide-y divide-gray-50">
                    <?php foreach ($orderItems[$o['id']] as $item): ?>
                    <div class="px-4 py-2 text-sm">
                        <div class="flex justify-between gap-2">
                            <span class="font-medium text-gray-800"><?= $item['quantity'] ?>x <?= htmlspecialchars($item['product_name']) ?></span>
                            <span class="text-gray-500 flex-shrink-0">$<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></span>
                        </div>
                        <?php if ($item['extras_text']): ?>
                            <div class="text-xs text-orange-500 mt-0.5">+ <?= htmlspecialchars($item['extras_text']) ?></div>
                        <?php endif; ?>
                        <?php if ($item['notes']): ?>
                            <div class="text-xs text-amber-600 mt-0.5">📝 <?= htmlspecialchars($item['notes']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Actions -->
                <div class="px-4 py-3 border-t border-gray-100 flex gap-2">
                    <button hx-post="actions/cashier/order_reject.php"
                            hx-vals='{"order_id": "<?= htmlspecialchars($o['id']) ?>"}'
                            hx-target="#pending-order-<?= htmlspecialchars($o['id']) ?>"
                            hx-swap="outerHTML"
                            hx-confirm="¿Rechazar este pedido?"
                            class="flex-1 py-2 border border-gray-200 text-gray-500 hover:bg-red-50 hover:text-red-600 hover:border-red-200 rounded-xl text-sm font-bold transition-colors">
                        Rechazar
                    </button>
                    <button hx-post="actions/cashier/order_approve.php"
                            hx-vals='{"order_id": "<?= htmlspecialchars($o['id']) ?>"}'
                            hx-target="#pending-order-<?= htmlspecialchars($o['id']) ?>"
                            hx-swap="outerHTML"
                            class="flex-1 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-bold transition-colors">
                        ✓ Aprobar
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>
