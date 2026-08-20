<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id) die();

$order = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'OPEN'");
$order->execute([$id]);
$o = $order->fetch();
if (!$o) die();

// Recalculate total in base currency
$totalStmt = $pdo->prepare("SELECT COALESCE(SUM(oi.unit_price * oi.quantity),0) + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie JOIN order_items oi2 ON oie.order_item_id = oi2.id WHERE oi2.order_id = ?),0) FROM order_items oi WHERE oi.order_id = ?");
$totalStmt->execute([$id, $id]);
$grandTotal = $totalStmt->fetchColumn();

// Get existing payments for this order
$paymentsStmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY created_at ASC");
$paymentsStmt->execute([$id]);
$payments = $paymentsStmt->fetchAll();

$totalPaid = 0;
foreach ($payments as $p) {
    $totalPaid += $p['amount']; // amount is always in base currency
}

$remaining = max(0, $grandTotal - $totalPaid);
$change = max(0, $totalPaid - $grandTotal);

// Get active currencies
$currencies = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC, code ASC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) {
    if ($c['is_system_base']) { $baseCurrency = $c; break; }
}

// Distinct colors per currency slot
$currencyColors = [
    ['bg'=>'bg-emerald-600','ring'=>'ring-emerald-400','text'=>'text-emerald-100','val'=>'text-white','label'=>'text-emerald-200'],
    ['bg'=>'bg-amber-500','ring'=>'ring-amber-300','text'=>'text-amber-100','val'=>'text-white','label'=>'text-amber-200'],
    ['bg'=>'bg-violet-600','ring'=>'ring-violet-400','text'=>'text-violet-100','val'=>'text-white','label'=>'text-violet-200'],
    ['bg'=>'bg-sky-600','ring'=>'ring-sky-400','text'=>'text-sky-100','val'=>'text-white','label'=>'text-sky-200'],
    ['bg'=>'bg-rose-600','ring'=>'ring-rose-400','text'=>'text-rose-100','val'=>'text-white','label'=>'text-rose-200'],
];
$remainColors = [
    ['bg'=>'bg-emerald-50','border'=>'border-emerald-200','lbl'=>'text-emerald-500','val'=>'text-emerald-700'],
    ['bg'=>'bg-amber-50','border'=>'border-amber-200','lbl'=>'text-amber-500','val'=>'text-amber-700'],
    ['bg'=>'bg-violet-50','border'=>'border-violet-200','lbl'=>'text-violet-500','val'=>'text-violet-700'],
    ['bg'=>'bg-sky-50','border'=>'border-sky-200','lbl'=>'text-sky-500','val'=>'text-sky-700'],
    ['bg'=>'bg-rose-50','border'=>'border-rose-200','lbl'=>'text-rose-500','val'=>'text-rose-700'],
];

$methodLabels = ['CASH'=>'Efectivo','CARD'=>'Tarjeta','TRANSFER'=>'Transferencia','OTHER'=>'Otro'];
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl max-h-[95vh] flex flex-col overflow-hidden animate-slide-up">
        
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 bg-emerald-50 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-emerald-800">Cobrar Orden</h3>
                <p class="text-xs text-emerald-600"><?= htmlspecialchars($o['customer_name'] ?: 'Cliente General') ?> · <?= date('h:i A', strtotime($o['created_at'])) ?></p>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-emerald-400 hover:text-emerald-700 bg-white/60 rounded-xl transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="p-5 overflow-y-auto flex-grow space-y-4">

            <!-- Total en Multi-Divisa -->
            <div class="text-[10px] font-bold text-gray-400 uppercase text-center mb-1">Total de la Orden</div>
            <div class="grid grid-cols-<?= min(count($currencies), 3) ?> gap-2">
                <?php foreach ($currencies as $ci => $c): $cc = $currencyColors[$ci % count($currencyColors)]; ?>
                <div class="<?= $cc['bg'] ?> rounded-2xl p-3 text-center ring-1 <?= $cc['ring'] ?>/30">
                    <div class="text-[10px] font-bold <?= $cc['label'] ?> uppercase"><?= htmlspecialchars($c['code']) ?></div>
                    <div class="text-xl font-mono font-black <?= $cc['val'] ?> mt-0.5"><?= htmlspecialchars($c['symbol']) ?> <?= number_format($grandTotal * $c['rate'], 2) ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagos Registrados -->
            <?php if (!empty($payments)): ?>
            <div>
                <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Pagos Registrados (<?= count($payments) ?>)</div>
                <div class="space-y-2">
                    <?php foreach ($payments as $p): ?>
                    <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-3 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            </div>
                            <div>
                                <div class="font-bold text-sm text-gray-800">
                                    <?= htmlspecialchars($p['currency_code'] ?? ($baseCurrency['code'] ?? 'USD')) ?> 
                                    <?= number_format($p['original_amount'] ?? $p['amount'], 2) ?>
                                </div>
                                <div class="text-[10px] text-gray-400"><?= $methodLabels[$p['method']] ?? $p['method'] ?> · <?= date('h:i A', strtotime($p['created_at'])) ?></div>
                            </div>
                        </div>
                        <div class="text-xs text-emerald-600 font-mono font-bold">≈ <?= $baseCurrency['symbol'] ?? '$' ?> <?= number_format($p['amount'], 2) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Saldo Pendiente / Vuelto -->
            <?php if ($remaining > 0): ?>
            <div>
                <div class="text-[10px] font-bold text-yellow-600 uppercase text-center mb-1">⚠ Resta por Cobrar</div>
                <div class="grid grid-cols-<?= min(count($currencies), 3) ?> gap-2">
                    <?php foreach ($currencies as $ci => $c): $rc = $remainColors[$ci % count($remainColors)]; ?>
                    <div class="<?= $rc['bg'] ?> border <?= $rc['border'] ?> rounded-xl p-2.5 text-center">
                        <div class="text-[10px] font-bold <?= $rc['lbl'] ?> uppercase"><?= htmlspecialchars($c['code']) ?></div>
                        <div class="text-lg font-mono font-bold <?= $rc['val'] ?>"><?= htmlspecialchars($c['symbol']) ?> <?= number_format($remaining * $c['rate'], 2) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php elseif ($change > 0): ?>
            <div>
                <div class="text-[10px] font-bold text-blue-600 uppercase text-center mb-1">💰 Vuelto a Entregar</div>
                <div class="grid grid-cols-<?= min(count($currencies), 3) ?> gap-2">
                    <?php foreach ($currencies as $ci => $c): $rc = $remainColors[$ci % count($remainColors)]; ?>
                    <div class="<?= $rc['bg'] ?> border <?= $rc['border'] ?> rounded-xl p-2.5 text-center">
                        <div class="text-[10px] font-bold <?= $rc['lbl'] ?> uppercase"><?= htmlspecialchars($c['code']) ?></div>
                        <div class="text-lg font-mono font-bold <?= $rc['val'] ?>"><?= htmlspecialchars($c['symbol']) ?> <?= number_format($change * $c['rate'], 2) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Formulario Agregar Pago -->
            <?php if ($remaining > 0 || empty($payments)): ?>
            <div class="border-t border-gray-100 pt-4">
                <div class="text-xs font-bold text-gray-700 mb-3">Agregar Pago</div>
                <form hx-post="actions/cashier/payment_process.php?id=<?= urlencode($id) ?>" hx-target="#modal-container" class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Moneda</label>
                            <select name="currency_code" id="pay-currency" onchange="updatePayPreview()" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl text-sm font-bold">
                                <?php foreach ($currencies as $c): ?>
                                    <option value="<?= htmlspecialchars($c['code']) ?>" data-rate="<?= $c['rate'] ?>" data-symbol="<?= htmlspecialchars($c['symbol']) ?>" <?= $c['is_system_base'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['code']) ?> (<?= htmlspecialchars($c['symbol']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Método</label>
                            <select name="method" id="pay-method" onchange="updatePayPreview()" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl text-sm">
                                <option value="CASH">Efectivo</option>
                                <option value="CARD">Tarjeta</option>
                                <option value="TRANSFER">Transferencia</option>
                                <option value="OTHER">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Monto Recibido <span id="pay-currency-label"></span></label>
                        <input type="number" step="0.01" min="0.01" name="original_amount" id="pay-amount" required
                               oninput="updatePayPreview()"
                               class="w-full bg-gray-50 border border-gray-200 py-3 px-4 rounded-xl text-xl font-mono font-bold text-center focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                               placeholder="0.00">
                        <div id="pay-preview" class="text-xs text-gray-400 text-center mt-1"></div>
                    </div>
                    <!-- Live change preview (only for CASH) -->
                    <div id="live-change-box" class="hidden">
                        <div class="text-[10px] font-bold text-blue-600 uppercase text-center mb-1">💰 Vuelto Estimado</div>
                        <div class="grid grid-cols-<?= min(count($currencies), 3) ?> gap-2">
                            <?php foreach ($currencies as $ci => $c): $rc = $remainColors[$ci % count($remainColors)]; ?>
                            <div class="<?= $rc['bg'] ?> border <?= $rc['border'] ?> rounded-xl p-2 text-center">
                                <div class="text-[10px] font-bold <?= $rc['lbl'] ?> uppercase"><?= htmlspecialchars($c['code']) ?></div>
                                <div class="text-base font-mono font-bold <?= $rc['val'] ?> live-change-val" data-rate="<?= $c['rate'] ?>" data-symbol="<?= htmlspecialchars($c['symbol']) ?>">0.00</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2.5 px-6 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Agregar Pago
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer: Finalizar -->
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-between items-center">
            <div class="text-sm">
                <span class="text-gray-400">Pagado:</span> 
                <span class="font-bold text-emerald-600"><?= $baseCurrency['symbol'] ?? '$' ?> <?= number_format($totalPaid, 2) ?></span>
                <span class="text-gray-400">de</span>
                <span class="font-bold"><?= $baseCurrency['symbol'] ?? '$' ?> <?= number_format($grandTotal, 2) ?></span>
            </div>
            <?php if ($totalPaid >= $grandTotal && $totalPaid > 0): ?>
            <div class="flex items-center gap-3">
                <label class="flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="checkbox" id="cb-print-ticket" class="w-4 h-4 rounded accent-emerald-500">
                    <span class="text-xs font-medium text-gray-600 whitespace-nowrap">Imprimir ticket</span>
                </label>
                <button onclick="finalizarCobro()"
                        class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2 px-6 rounded-xl shadow-sm text-sm flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Finalizar Cobro
                </button>
            </div>
            <?php else: ?>
            <button disabled class="bg-gray-300 text-gray-500 font-bold py-2 px-6 rounded-xl text-sm cursor-not-allowed">
                Falta cobrar
            </button>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        var remainingBase = <?= $remaining ?>;

        function updatePayPreview() {
            const sel = document.getElementById('pay-currency');
            const opt = sel.selectedOptions[0];
            const rate = parseFloat(opt.dataset.rate) || 1;
            const symbol = opt.dataset.symbol || '$';
            const amount = parseFloat(document.getElementById('pay-amount').value) || 0;
            const baseAmount = amount / rate;
            const method = document.getElementById('pay-method').value;

            document.getElementById('pay-currency-label').textContent = '(' + opt.value + ')';
            document.getElementById('pay-preview').textContent = amount > 0 ? '\u2248 <?= $baseCurrency['symbol'] ?? '$' ?> ' + baseAmount.toFixed(2) + ' (base)' : '';

            // Live change calculation (only for CASH)
            const changeBox = document.getElementById('live-change-box');
            const changeBase = baseAmount - remainingBase;
            if (method === 'CASH' && amount > 0 && changeBase > 0) {
                changeBox.classList.remove('hidden');
                document.querySelectorAll('.live-change-val').forEach(el => {
                    const r = parseFloat(el.dataset.rate) || 1;
                    const s = el.dataset.symbol || '';
                    el.textContent = s + ' ' + (changeBase * r).toFixed(2);
                });
            } else {
                changeBox.classList.add('hidden');
            }
        }
        function finalizarCobro() {
            const orderId = <?= json_encode($id) ?>;
            if (document.getElementById('cb-print-ticket').checked) {
                window.open('actions/cashier/ticket.php?id=' + encodeURIComponent(orderId), '_blank', 'width=320,height=600');
            }
            htmx.ajax('POST', 'actions/cashier/payment_close.php?id=' + encodeURIComponent(orderId), {
                target: '#modal-container', swap: 'innerHTML'
            });
        }
        updatePayPreview();
    </script>
    <style>.animate-slide-up{animation:modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards}@keyframes modalSlideUp{from{transform:translateY(20px) scale(.95);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}</style>
</div>

