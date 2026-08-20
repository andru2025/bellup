<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();

$orders = $pdo->query("
    SELECT o.id, o.customer_name, o.customer_phone, o.created_at, o.total,
           (SELECT SUM(oi.unit_price * oi.quantity)
              + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie
                           JOIN order_items oi2 ON oie.order_item_id = oi2.id
                          WHERE oi2.order_id = o.id), 0)
            FROM order_items oi WHERE oi.order_id = o.id) as calc_total
    FROM orders o
    WHERE o.status = 'PENDING' AND o.source = 'CUSTOMER' AND o.type = 'DINE_IN'
    ORDER BY o.created_at ASC
")->fetchAll();

$orderItems = [];
foreach ($orders as $order) {
    $stmt = $pdo->prepare("
        SELECT oi.product_name, oi.quantity, oi.unit_price, oi.notes,
               GROUP_CONCAT(CONCAT(oie.name, ' (+\$', FORMAT(oie.price, 2), ')') SEPARATOR ', ') as extras_text
        FROM order_items oi
        LEFT JOIN order_item_extras oie ON oie.order_item_id = oi.id
        WHERE oi.order_id = ?
        GROUP BY oi.id
        ORDER BY oi.product_name
    ");
    $stmt->execute([$order['id']]);
    $orderItems[$order['id']] = $stmt->fetchAll();
}

$tables = $pdo->query("
    SELECT t.id, t.number, a.name as area_name
    FROM `tables` t
    JOIN areas a ON t.area_id = a.id
    WHERE t.status = 'FREE'
    ORDER BY a.name, t.number + 0
")->fetchAll();
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target===this) document.getElementById('modal-container').innerHTML=''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden animate-slide-up">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50 flex-shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center text-lg">🪑</div>
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Mesas Digitales</h3>
                    <p class="text-xs text-gray-400"><?= count($orders) ?> pedido<?= count($orders) !== 1 ? 's' : '' ?> de mesa pendiente<?= count($orders) !== 1 ? 's' : '' ?></p>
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
                <p class="font-bold">No hay pedidos de mesa pendientes</p>
            </div>
            <?php endif; ?>

            <?php if (!empty($orders) && empty($tables)): ?>
            <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-700 font-bold flex items-center gap-2">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                No hay mesas libres disponibles para asignar.
            </div>
            <?php endif; ?>

            <?php foreach ($orders as $o):
                $calcTotal = floatval($o['calc_total'] ?? $o['total']);
                $safeId = htmlspecialchars($o['id']);
            ?>
            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm" id="pending-dinin-<?= $safeId ?>">

                <!-- Order header -->
                <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-gray-800"><?= htmlspecialchars($o['customer_name'] ?? 'Cliente') ?></span>
                            <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded text-[10px] font-bold">A Mesa</span>
                        </div>
                        <div class="text-xs text-gray-400 mt-0.5 flex gap-2 flex-wrap">
                            <span><?= date('d/m H:i', strtotime($o['created_at'])) ?></span>
                            <?php if ($o['customer_phone']): ?>
                                <span>· <?= htmlspecialchars($o['customer_phone']) ?></span>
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

                <!-- Table selector + actions -->
                <div class="px-4 py-3 border-t border-gray-100 space-y-2">
                    <select id="table-select-<?= $safeId ?>"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        <option value="">— Seleccionar mesa libre —</option>
                        <?php foreach ($tables as $t): ?>
                        <option value="<?= htmlspecialchars($t['id']) ?>"
                                data-number="<?= htmlspecialchars($t['number']) ?>"
                                data-area="<?= htmlspecialchars($t['area_name']) ?>">
                            Mesa <?= htmlspecialchars($t['number']) ?> — <?= htmlspecialchars($t['area_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="flex gap-2">
                        <button onclick="rejectDineIn('<?= $safeId ?>')"
                                class="flex-1 py-2 border border-gray-200 text-gray-500 hover:bg-red-50 hover:text-red-600 hover:border-red-200 rounded-xl text-sm font-bold transition-colors">
                            Descartar
                        </button>
                        <button onclick="approveDineIn('<?= $safeId ?>')"
                                class="flex-1 py-2 bg-primary hover:bg-primary/90 text-white rounded-xl text-sm font-bold transition-colors">
                            🪑 Asignar y Aprobar
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>

    <script>
        async function approveDineIn(orderId) {
            const sel = document.getElementById('table-select-' + orderId);
            const opt = sel && sel.options[sel.selectedIndex];
            if (!opt || !opt.value) {
                alert('Selecciona una mesa libre primero.');
                return;
            }
            const fd = new FormData();
            fd.append('order_id', orderId);
            fd.append('table_id', opt.value);
            fd.append('table_number', opt.dataset.number);
            fd.append('area_name', opt.dataset.area);

            try {
                const res = await fetch('actions/waiter/order_approve.php', {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-CSRF-Token': window._csrfToken}});
                const html = await res.text();
                const card = document.getElementById('pending-dinin-' + orderId);
                if (card) card.outerHTML = html;
            } catch(e) {
                alert('Error de conexión. Intenta de nuevo.');
            }
        }

        async function rejectDineIn(orderId) {
            if (!confirm('¿Descartar este pedido de mesa?')) return;
            const fd = new FormData();
            fd.append('order_id', orderId);
            try {
                const res = await fetch('actions/waiter/order_reject.php', {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-CSRF-Token': window._csrfToken}});
                const html = await res.text();
                const card = document.getElementById('pending-dinin-' + orderId);
                if (card) card.outerHTML = html;
            } catch(e) {
                alert('Error de conexión. Intenta de nuevo.');
            }
        }
    </script>
</div>
