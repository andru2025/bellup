<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'KITCHEN']);

$pdo = getDB();

// Fetch items marked as READY from open orders
$sql = "
    SELECT oi.product_name, oi.quantity, o.table_name, o.customer_name, o.type, o.created_at
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'OPEN' AND oi.status = 'READY'
    ORDER BY o.created_at DESC
";
$items = $pdo->query($sql)->fetchAll();

$typeLabels = ['DINE_IN'=>'Mesa','DIRECT'=>'Directa','DELIVERY'=>'Delivery'];
?>
<div class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 animate-fade-in" id="kitchen-history-modal">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <div>
                <h3 class="text-xl font-black text-gray-800">Órdenes Listas</h3>
                <p class="text-sm text-gray-500 font-medium">Platos ya preparados de órdenes activas</p>
            </div>
            <button onclick="document.getElementById('kitchen-history-modal').remove()" class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-xl transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Content -->
        <div class="p-6 overflow-y-auto flex-grow">
            <?php if (empty($items)): ?>
                <div class="text-center text-gray-400 py-8">
                    <svg class="w-16 h-16 mx-auto mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    <p>No hay platos listos en este momento.</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($items as $item): ?>
                    <div class="flex items-center justify-between p-4 border border-gray-100 rounded-2xl bg-gray-50">
                        <div class="flex flex-col">
                            <span class="font-bold text-gray-800"><?= htmlspecialchars($item['quantity']) ?>x <?= htmlspecialchars($item['product_name']) ?></span>
                            <span class="text-xs text-gray-500">
                                <?php if ($item['type'] === 'DINE_IN'): ?>
                                    Mesa <?= htmlspecialchars($item['table_name'] ?? '?') ?><?= $item['customer_name'] ? ' · ' . htmlspecialchars($item['customer_name']) : '' ?>
                                <?php else: ?>
                                    <?= htmlspecialchars($typeLabels[$item['type']] ?? $item['type']) ?><?= $item['customer_name'] ? ' · ' . htmlspecialchars($item['customer_name']) : ' · Cliente General' ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="text-xs text-gray-400 font-medium">
                            <?= date('h:i A', strtotime($item['created_at'])) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>
