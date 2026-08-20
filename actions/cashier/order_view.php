<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER', 'WAITER']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id)
    die();

$order = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$order->execute([$id]);
$o = $order->fetch();
if (!$o)
    die();

$items = $pdo->prepare("SELECT oi.*, (SELECT GROUP_CONCAT(CONCAT(oie.name, ' (+\$', FORMAT(oie.price, 2), ')') SEPARATOR ', ') FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_text, (SELECT COALESCE(SUM(oie.price),0) FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_total FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.product_name");
$items->execute([$id]);
$orderItems = $items->fetchAll();

$grandTotal = 0;
foreach ($orderItems as $i) {
    $grandTotal += ($i['unit_price'] * $i['quantity']) + $i['extras_total'];
}

$typeLabels = ['DINE_IN' => 'Mesa', 'DIRECT' => 'Venta Directa', 'DELIVERY' => 'Delivery'];
$statusLabels = ['OPEN' => 'Abierta', 'CLOSED' => 'Cerrada', 'CANCELLED' => 'Anulada'];
$statusColors = ['OPEN' => 'bg-blue-100 text-blue-700', 'CLOSED' => 'bg-emerald-100 text-emerald-700', 'CANCELLED' => 'bg-red-100 text-red-700'];
?>
<div id="modal-backdrop"
    class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
    onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div
        class="bg-white rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden animate-slide-up">

        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-lg font-bold text-gray-800">Orden</h3>
                    <span
                        class="px-2 py-0.5 <?= $statusColors[$o['status']] ?? '' ?> rounded text-[10px] font-bold"><?= $statusLabels[$o['status']] ?? $o['status'] ?></span>
                </div>
                <h3 class="text-lg font-bold text-gray-800">
                    <?= $typeLabels[$o['type']] ?? $o['type'] ?>
                    <?= ($o['type'] === 'DINE_IN' ? htmlspecialchars($o['table_name'] ?? '') : '') ?>
                </h3>
                <p class="text-xs text-gray-500">· <?= date('d/m/Y h:i A', strtotime($o['created_at'])) ?>
                </p>

            </div>
            <div class="flex gap-2">
                <button
                    onclick="window.open('actions/cashier/ticket.php?id=<?= urlencode($o['id']) ?>','_blank','width=320,height=600')"
                    class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100"
                    title="Imprimir Ticket">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                        </path>
                    </svg>
                </button>
                <button onclick="document.getElementById('modal-container').innerHTML = ''"
                    class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>
        </div>

        <div class="p-5 overflow-y-auto flex-grow space-y-4">
            <!-- Customer / Employee Info -->
            <div class="grid grid-cols-2 gap-3 text-xs">
                <?php if ($o['customer_name']): ?>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Cliente</div>
                        <div class="font-semibold text-gray-700 mt-0.5"><?= htmlspecialchars($o['customer_name']) ?></div>
                        <?php if ($o['customer_phone']): ?>
                            <div class="text-gray-400"><?= htmlspecialchars($o['customer_phone']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Empleado</div>
                    <div class="font-semibold text-gray-700 mt-0.5"><?= htmlspecialchars($o['waiter_name'] ?: '—') ?></div>
                </div>
                <?php if ($o['delivery_address']): ?>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100 col-span-2">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Dirección</div>
                        <div class="font-semibold text-gray-700 mt-0.5"><?= htmlspecialchars($o['delivery_address']) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Items -->
            <div class="divide-y divide-gray-100">
                <?php foreach ($orderItems as $i): ?>
                    <div class="py-2 flex justify-between items-start">
                        <div>
                            <div class="font-bold text-sm text-gray-800"><?= htmlspecialchars($i['product_name']) ?> <span
                                    class="text-gray-400 font-normal">x<?= $i['quantity'] ?></span></div>
                            <?php if ($i['extras_text']): ?>
                                <div class="text-[10px] text-orange-500 mt-0.5"><?= htmlspecialchars($i['extras_text']) ?></div>
                            <?php endif; ?>
                            <?php if ($i['notes']): ?>
                                <div class="text-[10px] text-gray-400 mt-0.5 italic"><?= htmlspecialchars($i['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="font-mono font-bold text-sm text-gray-700">
                            $<?= number_format(($i['unit_price'] * $i['quantity']) + $i['extras_total'], 2) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div
            class="px-6 py-4 border-t border-gray-100 bg-gray-800 text-white flex items-center justify-between rounded-b-3xl">
            <span class="font-bold uppercase text-sm text-gray-300">Total</span>
            <span class="font-black text-2xl font-mono">$<?= number_format($grandTotal, 2) ?></span>
        </div>
    </div>
    <style>
        .animate-slide-up {
            animation: modalSlideUp .3s cubic-bezier(.16, 1, .3, 1) forwards
        }

        @keyframes modalSlideUp {
            from {
                transform: translateY(20px) scale(.95);
                opacity: 0
            }

            to {
                transform: translateY(0) scale(1);
                opacity: 1
            }
        }
    </style>
</div>
