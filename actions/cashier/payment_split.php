<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id) die();

// Dismiss: order already closed in DB, just fire UI refresh
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'dismiss') {
    echo '';
    header('HX-Trigger: ordersChanged');
    exit;
}

// POST: process split payment
$splitChange = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemIds = array_filter(explode(',', $_POST['item_ids'] ?? ''));
    $currencyCode = $_POST['currency_code'] ?? 'USD';
    $method = $_POST['method'] ?? 'CASH';
    $originalAmount = floatval($_POST['original_amount'] ?? 0);

    if (!empty($itemIds) && $originalAmount > 0) {
        $cur = $pdo->prepare("SELECT rate FROM currencies WHERE code = ?");
        $cur->execute([$currencyCode]);
        $rate = $cur->fetchColumn() ?: 1;
        $baseAmount = $originalAmount / $rate;

        // Calculate subtotal of selected items to determine change
        $phCheck = implode(',', array_fill(0, count($itemIds), '?'));
        $selTotal = $pdo->prepare("SELECT COALESCE(SUM(unit_price * quantity),0) FROM order_items WHERE id IN ($phCheck)");
        $selTotal->execute($itemIds);
        $selectedSubtotal = $selTotal->fetchColumn();
        $splitChange = max(0, $baseAmount - $selectedSubtotal);

        $now = date('Y-m-d H:i:s');
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO payments (id, order_id, amount, method, currency_code, exchange_rate, original_amount, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([uniqid('pay_'), $id, $baseAmount, $method, $currencyCode, $rate, $originalAmount, $now]);

        $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
        $pdo->prepare("UPDATE order_items SET is_paid = 1 WHERE id IN ($placeholders) AND order_id = ?")->execute(array_merge($itemIds, [$id]));

        // Check if ALL items are now paid
        $unpaid = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = ? AND is_paid = 0");
        $unpaid->execute([$id]);
        if ($unpaid->fetchColumn() == 0) {
            $tp = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id = ?");
            $tp->execute([$id]);
            $paid = $tp->fetchColumn();
            $tt = $pdo->prepare("SELECT COALESCE(SUM(unit_price * quantity),0) FROM order_items WHERE order_id = ?");
            $tt->execute([$id]);
            $total = $tt->fetchColumn();
            $pdo->prepare("UPDATE orders SET status = 'CLOSED', paid_amount = ?, total = ?, closed_at = ? WHERE id = ?")->execute([$paid, $total, $now, $id]);
            $o2 = $pdo->prepare("SELECT table_id FROM orders WHERE id = ?");
            $o2->execute([$id]);
            $tid = $o2->fetchColumn();
            if ($tid) $pdo->prepare("UPDATE `tables` SET status = 'FREE', waiter_id = NULL WHERE id = ?")->execute([$tid]);
        }
        $pdo->commit();

        // Check if order is now closed
        $st = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $st->execute([$id]);
        if ($st->fetchColumn() === 'CLOSED') {
            $closedId = $id;
            ?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm p-8 text-center animate-slide-up">
        <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h3 class="text-xl font-bold text-gray-800 mb-1">¡Orden Completada!</h3>
        <p class="text-sm text-gray-400 mb-6">Todos los ítems han sido cobrados.</p>
        <label class="flex items-center justify-center gap-2 cursor-pointer mb-5 select-none">
            <input type="checkbox" id="cb-print-split" class="w-4 h-4 rounded accent-emerald-500">
            <span class="text-sm font-medium text-gray-700">Imprimir ticket</span>
        </label>
        <button onclick="finalizarSplit()" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-3 px-6 rounded-xl shadow-sm text-sm flex items-center justify-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Finalizar Orden
        </button>
    </div>
</div>
<script>
function finalizarSplit() {
    const orderId = <?= json_encode($closedId) ?>;
    if (document.getElementById('cb-print-split').checked) {
        window.open('actions/cashier/ticket.php?id=' + encodeURIComponent(orderId), '_blank', 'width=320,height=600');
    }
    htmx.ajax('POST', 'actions/cashier/payment_split.php?id=' + encodeURIComponent(orderId) + '&action=dismiss', {
        target: '#modal-container', swap: 'innerHTML'
    });
}
</script>
<style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
            <?php
            exit;
        }
    }
    // Fall through to re-render modal with updated state
}

$order = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'OPEN'");
$order->execute([$id]);
$o = $order->fetch();
if (!$o) die();

// Get unpaid items
$items = $pdo->prepare("SELECT oi.*, (SELECT COALESCE(SUM(oie.price),0) FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_total FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.is_paid ASC, oi.product_name");
$items->execute([$id]);
$orderItems = $items->fetchAll();

$currencies = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC, code ASC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) { if ($c['is_system_base']) { $baseCurrency = $c; break; } }

$currencyColors = [
    ['bg'=>'bg-emerald-600','label'=>'text-emerald-200','val'=>'text-white'],
    ['bg'=>'bg-amber-500','label'=>'text-amber-200','val'=>'text-white'],
    ['bg'=>'bg-violet-600','label'=>'text-violet-200','val'=>'text-white'],
];
$remainColors = [
    ['bg'=>'bg-emerald-50','border'=>'border-emerald-200','lbl'=>'text-emerald-500','val'=>'text-emerald-700'],
    ['bg'=>'bg-amber-50','border'=>'border-amber-200','lbl'=>'text-amber-500','val'=>'text-amber-700'],
    ['bg'=>'bg-violet-50','border'=>'border-violet-200','lbl'=>'text-violet-500','val'=>'text-violet-700'],
];

$methodLabels = ['CASH'=>'Efectivo','CARD'=>'Tarjeta','TRANSFER'=>'Transferencia','OTHER'=>'Otro'];

$grandTotal = 0;
$unpaidTotal = 0;
foreach ($orderItems as $i) {
    $itemTotal = ($i['unit_price'] * $i['quantity']) + $i['extras_total'];
    $grandTotal += $itemTotal;
    if (!$i['is_paid']) $unpaidTotal += $itemTotal;
}
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl max-h-[95vh] flex flex-col overflow-hidden animate-slide-up">
        
        <div class="px-6 py-4 border-b border-gray-100 bg-violet-50 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-violet-800">Dividir Cuenta</h3>
                <p class="text-xs text-violet-600">Seleccione los ítems que desea cobrar</p>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-violet-400 hover:text-violet-700 bg-white/60 rounded-xl transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="p-5 overflow-y-auto flex-grow space-y-4">
            <!-- Items with checkboxes -->
            <div class="space-y-2">
                <?php foreach ($orderItems as $i): 
                    $itemTotal = ($i['unit_price'] * $i['quantity']) + $i['extras_total'];
                ?>
                <label class="flex items-center gap-3 p-3 rounded-xl border transition-colors cursor-pointer
                    <?= $i['is_paid'] ? 'bg-gray-50 border-gray-100 opacity-50' : 'bg-white border-gray-200 hover:border-violet-300 hover:bg-violet-50/30' ?>"
                    <?= $i['is_paid'] ? '' : '' ?>>
                    <input type="checkbox" class="split-item-check w-5 h-5 rounded accent-violet-600"
                           data-item-id="<?= $i['id'] ?>" 
                           data-amount="<?= $itemTotal ?>"
                           onchange="updateSplitTotal()"
                           <?= $i['is_paid'] ? 'disabled checked' : '' ?>>
                    <div class="flex-grow min-w-0">
                        <div class="font-bold text-sm text-gray-800"><?= htmlspecialchars($i['product_name']) ?> <span class="text-gray-400 font-normal">x<?= $i['quantity'] ?></span></div>
                        <?php if ($i['notes']): ?>
                            <div class="text-[10px] text-gray-400 italic"><?= htmlspecialchars($i['notes']) ?></div>
                        <?php endif; ?>
                        <?php if ($i['is_paid']): ?>
                            <div class="text-[10px] text-emerald-500 font-bold">✓ Ya pagado</div>
                        <?php endif; ?>
                    </div>
                    <div class="font-mono font-bold text-sm text-gray-700 flex-shrink-0"><?= ($baseCurrency['symbol'] ?? '$') ?> <?= number_format($itemTotal, 2) ?></div>
                </label>
                <?php endforeach; ?>
            </div>

            <!-- Change from last split payment -->
            <?php if ($splitChange > 0): ?>
            <div>
                <div class="text-[10px] font-bold text-blue-600 uppercase text-center mb-1">💰 Vuelto del Último Pago</div>
                <div class="grid grid-cols-<?= min(count($currencies), 3) ?> gap-2">
                    <?php foreach ($currencies as $ci => $c): $rc = $remainColors[$ci % count($remainColors)]; ?>
                    <div class="<?= $rc['bg'] ?> border <?= $rc['border'] ?> rounded-xl p-2.5 text-center">
                        <div class="text-[10px] font-bold <?= $rc['lbl'] ?> uppercase"><?= htmlspecialchars($c['code']) ?></div>
                        <div class="text-lg font-mono font-bold <?= $rc['val'] ?>"><?= htmlspecialchars($c['symbol']) ?> <?= number_format($splitChange * $c['rate'], 2) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Subtotal of selected -->
            <div id="split-subtotal-section" class="hidden">
                <div class="text-[10px] font-bold text-gray-400 uppercase text-center mb-1">Subtotal Seleccionado</div>
                <div class="grid grid-cols-<?= min(count($currencies), 3) ?> gap-2">
                    <?php foreach ($currencies as $ci => $c): $cc = $currencyColors[$ci % count($currencyColors)]; ?>
                    <div class="<?= $cc['bg'] ?> rounded-2xl p-2.5 text-center">
                        <div class="text-[10px] font-bold <?= $cc['label'] ?> uppercase"><?= htmlspecialchars($c['code']) ?></div>
                        <div class="text-lg font-mono font-black <?= $cc['val'] ?> split-cur-total" data-rate="<?= $c['rate'] ?>"><?= htmlspecialchars($c['symbol']) ?> 0.00</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Payment form for split -->
            <div id="split-pay-form" class="hidden border-t border-gray-100 pt-4 space-y-3">
                <div class="text-xs font-bold text-gray-700 mb-1">Pagar ítems seleccionados</div>
                <form id="splitPayForm" hx-post="actions/cashier/payment_split.php?id=<?= urlencode($id) ?>" hx-target="#modal-container">
                    <input type="hidden" name="item_ids" id="split-item-ids" value="">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Moneda</label>
                            <select name="currency_code" id="split-currency" onchange="updateSplitPreview()" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl text-sm font-bold">
                                <?php foreach ($currencies as $c): ?>
                                <option value="<?= htmlspecialchars($c['code']) ?>" data-rate="<?= $c['rate'] ?>" data-symbol="<?= htmlspecialchars($c['symbol']) ?>" <?= $c['is_system_base'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['code']) ?> (<?= htmlspecialchars($c['symbol']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Método</label>
                            <select name="method" id="split-method" onchange="updateSplitPreview()" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl text-sm">
                                <option value="CASH">Efectivo</option>
                                <option value="CARD">Tarjeta</option>
                                <option value="TRANSFER">Transferencia</option>
                                <option value="OTHER">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Monto Recibido <span id="split-cur-label"></span></label>
                        <input type="number" step="0.01" min="0.01" name="original_amount" id="split-amount" required
                               oninput="updateSplitPreview()"
                               class="w-full bg-gray-50 border border-gray-200 py-3 px-4 rounded-xl text-xl font-mono font-bold text-center focus:border-violet-500 focus:ring-1 focus:ring-violet-500"
                               placeholder="0.00">
                        <div id="split-preview" class="text-xs text-gray-400 text-center mt-1"></div>
                    </div>
                    <!-- Live change preview (CASH only) -->
                    <div id="split-live-change" class="hidden">
                        <div class="text-[10px] font-bold text-blue-600 uppercase text-center mb-1">💰 Vuelto Estimado</div>
                        <div class="grid grid-cols-<?= min(count($currencies), 3) ?> gap-2">
                            <?php foreach ($currencies as $ci => $c): $rc = $remainColors[$ci % count($remainColors)]; ?>
                            <div class="<?= $rc['bg'] ?> border <?= $rc['border'] ?> rounded-xl p-2 text-center">
                                <div class="text-[10px] font-bold <?= $rc['lbl'] ?> uppercase"><?= htmlspecialchars($c['code']) ?></div>
                                <div class="text-base font-mono font-bold <?= $rc['val'] ?> split-live-val" data-rate="<?= $c['rate'] ?>" data-symbol="<?= htmlspecialchars($c['symbol']) ?>">0.00</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" class="w-full mt-3 bg-violet-600 hover:bg-violet-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Pagar Selección
                    </button>
                </form>
            </div>
        </div>
        
        <div class="px-6 py-3 border-t border-gray-100 bg-gray-50/50 flex justify-between items-center text-sm">
            <span class="text-gray-400">Pendiente: <strong class="text-gray-700"><?= ($baseCurrency['symbol'] ?? '$') ?> <?= number_format($unpaidTotal, 2) ?></strong></span>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="px-4 py-1.5 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-100 text-sm">Cerrar</button>
        </div>
    </div>

    <script>
        var splitBaseTotal = 0;

        function updateSplitTotal() {
            const checks = document.querySelectorAll('.split-item-check:not(:disabled)');
            let selectedIds = [];
            splitBaseTotal = 0;
            checks.forEach(ch => {
                if (ch.checked) {
                    selectedIds.push(ch.dataset.itemId);
                    splitBaseTotal += parseFloat(ch.dataset.amount);
                }
            });
            document.getElementById('split-item-ids').value = selectedIds.join(',');
            
            // Update currency totals
            document.querySelectorAll('.split-cur-total').forEach(el => {
                const rate = parseFloat(el.dataset.rate) || 1;
                const symbol = el.textContent.split(' ')[0];
                el.textContent = symbol + ' ' + (splitBaseTotal * rate).toFixed(2);
            });

            const show = selectedIds.length > 0;
            document.getElementById('split-subtotal-section').classList.toggle('hidden', !show);
            document.getElementById('split-pay-form').classList.toggle('hidden', !show);
            updateSplitPreview();
        }

        function updateSplitPreview() {
            const sel = document.getElementById('split-currency');
            if (!sel) return;
            const opt = sel.selectedOptions[0];
            const rate = parseFloat(opt.dataset.rate) || 1;
            const amount = parseFloat(document.getElementById('split-amount').value) || 0;
            const baseAmount = amount / rate;
            const method = document.getElementById('split-method').value;

            document.getElementById('split-cur-label').textContent = '(' + opt.value + ')';
            document.getElementById('split-preview').textContent = amount > 0 ? '≈ <?= $baseCurrency['symbol'] ?? '$' ?> ' + baseAmount.toFixed(2) + ' (base)' : '';

            // Live change (CASH only)
            const changeBox = document.getElementById('split-live-change');
            const changeBase = baseAmount - splitBaseTotal;
            if (method === 'CASH' && amount > 0 && changeBase > 0 && splitBaseTotal > 0) {
                changeBox.classList.remove('hidden');
                document.querySelectorAll('.split-live-val').forEach(el => {
                    const r = parseFloat(el.dataset.rate) || 1;
                    const s = el.dataset.symbol || '';
                    el.textContent = s + ' ' + (changeBase * r).toFixed(2);
                });
            } else {
                changeBox.classList.add('hidden');
            }
        }
    </script>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

