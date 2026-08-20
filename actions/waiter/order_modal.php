<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();

$tableId = $_GET['table_id'] ?? '';
$tableNumber = $_GET['table_number'] ?? '';
$areaName = $_GET['area_name'] ?? '';
$orderId = $_GET['order_id'] ?? '';
$orderType = $_GET['order_type'] ?? ($tableId ? 'DINE_IN' : 'DIRECT');

// Determine labels based on type
$typeLabels = [
    'DINE_IN'  => ['title' => 'Mesa ' . htmlspecialchars($tableNumber), 'subtitle' => htmlspecialchars($areaName), 'gradient' => 'linear-gradient(135deg, var(--color-primary), #e85d04)'],
    'DIRECT'   => ['title' => 'Venta Directa', 'subtitle' => 'Sin mesa', 'gradient' => 'linear-gradient(135deg, #0984e3, #6c5ce7)'],
    'DELIVERY' => ['title' => 'Delivery', 'subtitle' => 'Envío a domicilio', 'gradient' => 'linear-gradient(135deg, #00b894, #00cec9)'],
];
$label = $typeLabels[$orderType] ?? $typeLabels['DIRECT'];

// Get existing order items (read-only, already emitted)
$existingItems = [];
$orderInfo = null;
if ($orderId) {
    $orderInfo = $pdo->prepare("SELECT customer_name, customer_phone, waiter_name, created_at FROM orders WHERE id = ?");
    $orderInfo->execute([$orderId]);
    $orderInfo = $orderInfo->fetch();

    $stmt = $pdo->prepare("SELECT oi.*, (SELECT GROUP_CONCAT(CONCAT(oie.name, ' (+\$', FORMAT(oie.price, 2), ')')) FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_text, (SELECT COALESCE(SUM(oie.price),0) FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_total FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.product_name");
    $stmt->execute([$orderId]);
    $existingItems = $stmt->fetchAll();
}

// Products grouped by category, favorites first
$products = $pdo->query("
    SELECT p.*, c.name as cat_name, 
        CASE WHEN pf.product_id IS NOT NULL THEN 1 ELSE 0 END as is_favorite,
        COALESCE(pf.position, 999) as fav_pos
    FROM products p 
    LEFT JOIN categories c ON p.category = c.name 
    LEFT JOIN product_favorites pf ON p.id = pf.product_id
    WHERE p.is_available = 1 AND p.category != 'Adicionales'
    ORDER BY is_favorite DESC, fav_pos ASC, p.category, p.name
")->fetchAll();

$categories = [];
$favItems = array_values(array_filter($products, fn($p) => $p['is_favorite']));
if (!empty($favItems)) {
    $categories['Favoritos'] = $favItems;
}
foreach ($products as $p) {
    if ($p['is_favorite']) continue;
    $cat = $p['category'] ?: 'General';
    $categories[$cat][] = $p;
}

// Extras: products from 'Adicionales' category
$extras = $pdo->query("SELECT id, name, price FROM products WHERE category = 'Adicionales' AND is_available = 1 ORDER BY name")->fetchAll();

// Currencies
$currencies = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC, code ASC")->fetchAll();

// Calculate existing order total and ready count
$existingTotal = 0;
$readyCount = 0;
foreach ($existingItems as $ei) {
    $existingTotal += ($ei['unit_price'] * $ei['quantity']) + $ei['extras_total'];
    if ($ei['status'] === 'READY') $readyCount++;
}
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex flex-col animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    <div class="bg-white w-full h-full flex flex-col overflow-hidden md:rounded-3xl md:shadow-2xl md:w-[95%] md:max-w-4xl md:h-[95vh] md:m-auto">
        
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between flex-shrink-0" style="background: <?= $label['gradient'] ?>;">
            <div>
                <h3 class="text-lg font-bold text-white"><?= $label['title'] ?></h3>
                <p class="text-xs text-white/70"><?= $label['subtitle'] ?> · <?= $orderId ? 'Agregar a Orden' : 'Nueva Orden' ?><?php if ($orderId && !empty($orderInfo['created_at'])): ?> · 🕐 <?= date('H:i', strtotime($orderInfo['created_at'])) ?><?php endif; ?></p>
                <?php if ($orderInfo): ?>
                    <?php if ($orderInfo['customer_name']): ?>
                    <p class="text-xs text-amber-200 font-bold mt-0.5">👤 <?= htmlspecialchars($orderInfo['customer_name']) ?><?= $orderInfo['customer_phone'] ? ' · Tel: '.htmlspecialchars($orderInfo['customer_phone']) : '' ?></p>
                    <?php endif; ?>
                    <p class="text-[10px] text-white/50">Atendido por: <?= htmlspecialchars($orderInfo['waiter_name']) ?></p>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($orderId): ?>
                <button onclick="openChangeTable()" class="p-2 text-white/80 hover:text-white bg-white/20 rounded-xl shadow-sm backdrop-blur-sm" title="Cambiar Mesa">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                </button>
                <?php endif; ?>
                <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-white/80 hover:text-white bg-white/20 rounded-xl shadow-sm backdrop-blur-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>

        <!-- Existing Items (read-only) -->
        <?php if (!empty($existingItems)): ?>
        <div class="px-4 py-2 bg-gray-50 border-b border-gray-100 max-h-32 overflow-y-auto flex-shrink-0">
            <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Ítems Emitidos (no editables)</div>
            <?php foreach ($existingItems as $ei): ?>
            <div class="flex justify-between items-center py-0.5 text-xs">
                <span class="text-gray-600"><?= htmlspecialchars($ei['product_name']) ?> x<?= $ei['quantity'] ?> <?= $ei['notes'] ? '<span class="text-gray-400 italic">('.$ei['notes'].')</span>' : '' ?> <?= $ei['extras_text'] ? '<span class="text-orange-400 text-[10px]">+'.$ei['extras_text'].'</span>' : '' ?></span>
                <span class="font-mono font-bold text-gray-500">$<?= number_format(($ei['unit_price'] * $ei['quantity']) + $ei['extras_total'], 2) ?></span>
            </div>
            <?php endforeach; ?>
            <div class="flex justify-between items-center pt-1 border-t border-gray-200 text-xs font-bold">
                <span class="text-gray-500">Subtotal emitido</span>
                <span class="font-mono text-gray-700">$<?= number_format($existingTotal, 2) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Ready to Serve Banner -->
        <?php if ($readyCount > 0): ?>
        <div id="ready-serve-banner" class="px-4 py-3 border-b border-emerald-200 flex items-center justify-between gap-3 flex-shrink-0" style="background: linear-gradient(135deg, #d1fae5, #a7f3d0);">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-2xl flex-shrink-0 animate-bounce">🔔</span>
                <div class="min-w-0">
                    <div class="font-black text-emerald-800 text-sm"><?= $readyCount ?> ítem<?= $readyCount > 1 ? 's' : '' ?> listo<?= $readyCount > 1 ? 's' : '' ?> para servir</div>
                    <div class="text-xs text-emerald-700">La cocina marcó estos ítems como preparados</div>
                </div>
            </div>
            <button onclick="markOrderServed('<?= htmlspecialchars($orderId) ?>')"
                    id="mark-served-btn"
                    class="flex-shrink-0 bg-emerald-500 hover:bg-emerald-600 active:scale-95 text-white font-bold py-2 px-4 rounded-xl text-sm transition-all flex items-center gap-1.5 shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                Servido
            </button>
        </div>
        <?php endif; ?>

        <!-- Category Tabs (Scrollable) -->
        <div class="flex gap-2 px-4 py-2.5 overflow-x-auto bg-white border-b border-gray-100 no-scrollbar flex-shrink-0">
            <button onclick="filterCat('ALL')" class="cat-tab active-cat whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold transition-colors" data-cat="ALL">⭐ Todos</button>
            <?php foreach (array_keys($categories) as $cat): ?>
            <button onclick="filterCat('<?= htmlspecialchars(addslashes($cat)) ?>')" class="cat-tab whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors" data-cat="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Search -->
        <div class="px-4 py-2 border-b border-gray-100 flex-shrink-0">
            <input type="text" placeholder="🔍 Buscar producto..." oninput="searchProduct(this.value)"
                   class="w-full bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm focus:outline-none focus:border-primary">
        </div>

        <!-- Product Grid -->
        <div class="flex-grow overflow-y-auto p-3" id="waiter-products" style="background: linear-gradient(180deg, #fefefe 0%, #fff5ee 100%);">
            <?php foreach ($categories as $catName => $items): ?>
            <div class="product-cat mb-3" data-cat="<?= htmlspecialchars($catName) ?>">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1.5 px-1"><?= htmlspecialchars($catName) ?></div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                    <?php foreach ($items as $p): ?>
                    <button class="product-item bg-white border border-gray-100 rounded-xl p-2.5 text-left hover:shadow-md hover:border-primary/30 transition-all active:scale-95 <?= $p['is_favorite'] ? 'ring-1 ring-amber-200' : '' ?>"
                            data-name="<?= htmlspecialchars(strtolower($p['name'])) ?>"
                            onclick='addItem(<?= json_encode(["id"=>$p["id"],"name"=>$p["name"],"price"=>floatval($p["price"]),"allow_extras"=>intval($p["allow_extras"])]) ?>)'>
                        <?php if ($p['is_favorite']): ?><div class="text-[9px] text-amber-500 font-bold mb-0.5">⭐ Favorito</div><?php endif; ?>
                        <div class="font-bold text-sm text-gray-800 truncate"><?= htmlspecialchars($p['name']) ?></div>
                        <div class="font-mono font-bold text-primary text-sm mt-0.5">$<?= number_format($p['price'], 2) ?></div>
                        <div class="flex gap-1 mt-0.5">
                            <?php foreach ($currencies as $c): if ($c['is_system_base']) continue; ?>
                            <span class="text-[9px] text-gray-400"><?= $c['symbol'] ?><?= number_format($p['price'] * $c['rate'], 0) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Persistent Footer: Grand Total in Currencies -->
        <div class="px-5 py-3 bg-white border-t border-gray-100 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] z-20 flex-shrink-0">
            <div class="text-[10px] font-bold text-gray-400 uppercase mb-1 flex items-center gap-2">
                <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                Total de la Cuenta (Emitido + Carrito)
            </div>
            <div class="flex justify-between gap-3">
                <?php foreach ($currencies as $c): ?>
                <div class="text-center flex-1 py-1.5 rounded-xl <?= $c['is_system_base'] ? 'bg-primary/5 ring-1 ring-primary/20' : 'bg-gray-50' ?>">
                    <div class="text-[9px] text-gray-400 font-bold uppercase mb-0.5"><?= htmlspecialchars($c['code']) ?></div>
                    <div class="text-[15px] font-mono font-black <?= $c['is_system_base'] ? 'text-primary' : 'text-gray-600' ?> cart-currency-total" 
                         data-rate="<?= $c['rate'] ?>" 
                         data-symbol="<?= htmlspecialchars($c['symbol']) ?>" 
                         data-existing="<?= $existingTotal ?>">
                        <?= htmlspecialchars($c['symbol']) ?> <?= number_format($existingTotal * $c['rate'], 2) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- FAB: Cart Button -->
        <button onclick="toggleCart()" id="fab-cart" class="hidden fixed bottom-24 right-6 md:bottom-28 md:right-8 w-16 h-16 bg-primary text-white rounded-full shadow-2xl flex items-center justify-center z-[60] active:scale-90 transition-transform">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"></path></svg>
            <span id="cart-count" class="absolute -top-1 -right-1 w-6 h-6 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center">0</span>
        </button>
    </div>

    <!-- Cart Modal (floating) -->
    <div id="cart-modal" class="hidden fixed inset-0 bg-gray-900/50 z-[70] flex items-end md:items-center justify-center" onclick="if(event.target === this) toggleCart()">
        <div class="bg-white w-full md:w-96 md:rounded-3xl rounded-t-3xl shadow-2xl max-h-[80vh] flex flex-col overflow-hidden">
            <div class="px-5 py-3 flex items-center justify-between" style="background: linear-gradient(135deg, #2d3436, #636e72);">
                <h4 class="font-bold text-white">🛒 Carrito</h4>
                <button onclick="toggleCart()" class="text-white/60 hover:text-white p-1"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>
            <!-- Customer Info Fields -->
            <div class="px-4 py-3 border-b border-gray-200 space-y-2 bg-white flex-shrink-0">
                <div class="flex gap-2">
                    <input type="text" id="cart-customer-name" placeholder="Nombre del cliente" value="<?= htmlspecialchars($orderInfo['customer_name'] ?? '') ?>" class="flex-1 bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm focus:outline-none focus:border-primary">
                    <input type="text" id="cart-customer-phone" placeholder="Tel. (opc.)" value="<?= htmlspecialchars($orderInfo['customer_phone'] ?? '') ?>" class="w-28 bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm focus:outline-none focus:border-primary">
                </div>
                <?php if ($orderType === 'DELIVERY'): ?>
                <input type="text" id="cart-delivery-address" placeholder="📍 Dirección de entrega" class="w-full bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm focus:outline-none focus:border-primary">
                <?php endif; ?>
            </div>
            <div class="flex-grow overflow-y-auto p-4" id="cart-body">
                <div class="text-center text-gray-400 text-sm py-6">Carrito vacío</div>
            </div>
            <div class="border-t border-gray-100 p-4 space-y-2" style="background: linear-gradient(180deg, #f8f9fa, #e9ecef);">
                <div class="flex justify-between font-bold text-lg">
                    <span>Total Nuevos</span>
                    <span id="cart-new-total" class="font-mono">$0.00</span>
                </div>
                <?php if ($existingTotal > 0): ?>
                <div class="flex justify-between text-sm text-gray-400">
                    <span>+ Emitidos</span>
                    <span class="font-mono">$<?= number_format($existingTotal, 2) ?></span>
                </div>
                <?php endif; ?>
                <button onclick="sendOrder()" id="send-order-btn" disabled class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-3 rounded-xl shadow-sm text-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                    Enviar Pedido
                </button>
            </div>
        </div>
    </div>

    <!-- Extras Sub-Modal -->
    <div id="extras-modal" class="hidden fixed inset-0 bg-gray-900/60 z-[80] flex items-center justify-center p-4" onclick="if(event.target === this) closeExtras()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 bg-orange-50">
                <h4 class="font-bold text-gray-800" id="extras-title">Extras</h4>
                <p class="text-xs text-gray-500">Seleccione adicionales para este ítem</p>
            </div>
            <div class="p-4 space-y-2 max-h-60 overflow-y-auto" id="extras-list">
            </div>
            <div class="p-4 border-t border-gray-100 space-y-2">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Nota / Observación</label>
                    <input type="text" id="extras-note" placeholder="Ej: sin cebolla, término medio..." class="w-full bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm">
                </div>
                <button onclick="confirmItem()" class="w-full bg-primary text-white font-bold py-2.5 rounded-xl text-sm">Agregar al Pedido</button>
            </div>
        </div>
    </div>

    <!-- Change Table Modal -->
    <div id="change-table-modal" class="hidden fixed inset-0 bg-gray-900/60 z-[80] flex items-center justify-center p-4" onclick="if(event.target === this) this.classList.add('hidden')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 bg-blue-50">
                <h4 class="font-bold text-blue-800">Cambiar Mesa</h4>
            </div>
            <div class="p-4" id="change-table-body">Cargando...</div>
        </div>
    </div>

    <script>
        var EXTRAS_DATA = <?= json_encode($extras) ?>;
        var TABLE_ID = '<?= htmlspecialchars($tableId) ?>';
        var TABLE_NUMBER = '<?= htmlspecialchars($tableNumber) ?>';
        var AREA_NAME = '<?= htmlspecialchars($areaName) ?>';
        var ORDER_ID = '<?= htmlspecialchars($orderId) ?>';
        var ORDER_TYPE = '<?= htmlspecialchars($orderType) ?>';
        var cart = [];
        var pendingItem = null;

        // Category filter
        function filterCat(cat) {
            document.querySelectorAll('.cat-tab').forEach(t => {
                t.classList.remove('active-cat','bg-primary','text-white');
                t.classList.add('bg-gray-100','text-gray-600');
            });
            const a = document.querySelector('.cat-tab[data-cat="'+CSS.escape(cat)+'"]');
            if (a) { a.classList.add('active-cat','bg-primary','text-white'); a.classList.remove('bg-gray-100','text-gray-600'); }
            document.querySelectorAll('.product-cat').forEach(c => {
                c.style.display = (cat === 'ALL' || c.dataset.cat === cat) ? '' : 'none';
            });
        }

        function searchProduct(q) {
            q = q.toLowerCase();
            document.querySelectorAll('.product-item').forEach(b => {
                b.style.display = b.dataset.name.includes(q) ? '' : 'none';
            });
            if (q) document.querySelectorAll('.product-cat').forEach(c => c.style.display = '');
        }

        // Add item: if allows extras, show sub-modal. Otherwise add directly.
        function addItem(product) {
            if (product.allow_extras && EXTRAS_DATA.length > 0) {
                pendingItem = {...product, qty: 1, notes: '', extras: []};
                showExtrasModal(product);
            } else {
                // Direct add with note prompt
                pendingItem = {...product, qty: 1, notes: '', extras: []};
                showExtrasModal(product); // Always show the notes/extras modal
            }
        }

        function showExtrasModal(product) {
            document.getElementById('extras-title').textContent = product.name;
            document.getElementById('extras-note').value = '';
            let html = '';
            if (product.allow_extras && EXTRAS_DATA.length > 0) {
                EXTRAS_DATA.forEach((e, i) => {
                    html += '<label class="flex items-center gap-3 p-2 rounded-lg border border-gray-100 hover:bg-orange-50 cursor-pointer">' +
                        '<input type="checkbox" class="extra-check w-4 h-4 accent-primary rounded" data-idx="'+i+'" data-id="'+e.id+'" data-name="'+e.name+'" data-price="'+e.price+'">' +
                        '<span class="flex-grow text-sm text-gray-700">'+e.name+'</span>' +
                        '<span class="text-xs font-mono font-bold text-primary">+$'+parseFloat(e.price).toFixed(2)+'</span></label>';
                });
            } else {
                html = '<p class="text-sm text-gray-400 text-center">No hay extras disponibles</p>';
            }
            document.getElementById('extras-list').innerHTML = html;
            document.getElementById('extras-modal').classList.remove('hidden');
        }

        function closeExtras() {
            document.getElementById('extras-modal').classList.add('hidden');
            pendingItem = null;
        }

        function confirmItem() {
            if (!pendingItem) return;
            pendingItem.notes = document.getElementById('extras-note').value.trim();
            pendingItem.extras = [];
            document.querySelectorAll('.extra-check:checked').forEach(ch => {
                pendingItem.extras.push({id: ch.dataset.id, name: ch.dataset.name, price: parseFloat(ch.dataset.price)});
            });
            cart.push(pendingItem);
            pendingItem = null;
            document.getElementById('extras-modal').classList.add('hidden');
            renderCart();
        }

        function removeFromCart(idx) { cart.splice(idx, 1); renderCart(); }
        function changeQty(idx, d) { cart[idx].qty += d; if (cart[idx].qty <= 0) cart.splice(idx, 1); renderCart(); }

        function renderCart() {
            const fab = document.getElementById('fab-cart');
            const badge = document.getElementById('cart-count');
            const body = document.getElementById('cart-body');
            const total = document.getElementById('cart-new-total');
            const btn = document.getElementById('send-order-btn');

            if (cart.length === 0) {
                fab.classList.add('hidden');
                body.innerHTML = '<div class="text-center text-gray-400 text-sm py-6">Carrito vacío</div>';
                total.textContent = '$0.00';
                btn.disabled = true;
                return;
            }

            fab.classList.remove('hidden');
            badge.textContent = cart.reduce((s, i) => s + i.qty, 0);
            btn.disabled = false;

            let sum = 0;
            let html = '';
            cart.forEach((item, idx) => {
                const extrasTotal = item.extras.reduce((s, e) => s + e.price, 0);
                const lineTotal = (item.price + extrasTotal) * item.qty;
                sum += lineTotal;
                html += '<div class="py-2 border-b border-gray-100 last:border-0">' +
                    '<div class="flex items-center justify-between">' +
                        '<div class="flex-grow min-w-0">' +
                            '<div class="font-bold text-sm text-gray-800 truncate">' + item.name + '</div>' +
                            '<div class="text-xs text-gray-400">$' + item.price.toFixed(2) + ' c/u</div>' +
                            (item.extras.length ? '<div class="text-[10px] text-orange-500">+ ' + item.extras.map(e => e.name).join(', ') + '</div>' : '') +
                            (item.notes ? '<div class="text-[10px] text-gray-400 italic">📝 ' + item.notes + '</div>' : '') +
                        '</div>' +
                        '<div class="flex items-center gap-1 flex-shrink-0">' +
                            '<button onclick="changeQty('+idx+',-1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">−</button>' +
                            '<span class="w-6 text-center font-bold text-sm">' + item.qty + '</span>' +
                            '<button onclick="changeQty('+idx+',1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">+</button>' +
                            '<span class="w-14 text-right font-mono font-bold text-sm">$' + lineTotal.toFixed(2) + '</span>' +
                            '<button onclick="removeFromCart('+idx+')" class="text-red-400 hover:text-red-600 p-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>' +
                        '</div>' +
                    '</div></div>';
            });
            body.innerHTML = html;
            total.textContent = '$' + sum.toFixed(2);

            // Update multi-currency totals in footer
            document.querySelectorAll('.cart-currency-total').forEach(el => {
                const rate = parseFloat(el.dataset.rate) || 1;
                const existing = parseFloat(el.dataset.existing) || 0;
                const grandTotal = (existing + sum) * rate;
                el.textContent = el.dataset.symbol + ' ' + grandTotal.toFixed(2);
            });
        }

        function toggleCart() {
            document.getElementById('cart-modal').classList.toggle('hidden');
        }

        function markOrderServed(orderId) {
            const btn = document.getElementById('mark-served-btn');
            if (btn) { btn.disabled = true; btn.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg> Marcando...'; }
            fetch('actions/waiter/mark_served.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': window._csrfToken},
                body: JSON.stringify({order_id: orderId})
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    const banner = document.getElementById('ready-serve-banner');
                    if (banner) {
                        banner.style.transition = 'opacity 0.3s';
                        banner.style.opacity = '0';
                        setTimeout(() => banner.remove(), 320);
                    }
                }
            })
            .catch(() => { if (btn) { btn.disabled = false; btn.textContent = 'Servido'; } });
        }

        function sendOrder() {
            if (cart.length === 0) return;

            const customerName = document.getElementById('cart-customer-name')?.value?.trim() || '';
            const customerPhone = document.getElementById('cart-customer-phone')?.value?.trim() || '';
            const deliveryAddress = document.getElementById('cart-delivery-address')?.value?.trim() || '';

            const data = {
                type: ORDER_TYPE,
                table_id: TABLE_ID || '',
                table_name: TABLE_NUMBER || '',
                area_name: AREA_NAME || '',
                order_id: ORDER_ID || '',
                customer_name: customerName,
                customer_phone: customerPhone,
                customer_doc: '',
                delivery_address: deliveryAddress,
                items: cart.map(i => ({
                    id: i.id, name: i.name, price: i.price, qty: i.qty, notes: i.notes || '',
                    extras: i.extras.map(e => ({id: e.id, name: e.name, price: e.price}))
                }))
            };

            document.getElementById('send-order-btn').disabled = true;
            document.getElementById('send-order-btn').innerHTML = '<div class="animate-spin rounded-full h-5 w-5 border-b-2 border-white"></div> Enviando...';

            fetch('actions/waiter/order_save.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': window._csrfToken},
                body: JSON.stringify(data)
            }).then(r => r.text()).then(resp => {
                cart = [];
                document.getElementById('modal-container').innerHTML = '';
                htmx.ajax('GET', 'actions/waiter/home.php', '#dashboard-content');
            }).catch(() => {
                document.getElementById('send-order-btn').disabled = false;
                document.getElementById('send-order-btn').innerHTML = 'Enviar Pedido';
                alert('Error al enviar la orden');
            });
        }

        // Change table
        function openChangeTable() {
            const modal = document.getElementById('change-table-modal');
            modal.classList.remove('hidden');
            fetch('actions/waiter/free_tables.php')
                .then(r => r.text())
                .then(html => document.getElementById('change-table-body').innerHTML = html);
        }

        function doChangeTable(newTableId, newNumber, newArea) {
            fetch('actions/waiter/table_change.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': window._csrfToken},
                body: JSON.stringify({order_id: ORDER_ID, old_table_id: TABLE_ID, new_table_id: newTableId, new_number: newNumber, new_area: newArea})
            }).then(r => r.text()).then(() => {
                document.getElementById('modal-container').innerHTML = '';
                htmx.ajax('GET', 'actions/waiter/home.php', '#dashboard-content');
            });
        }
    </script>
    <style>
        .active-cat { background: var(--color-primary); color: white; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</div>

