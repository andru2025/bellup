<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();

// Check shift
$shift = $pdo->query("SELECT id FROM shift_reports WHERE closed_at IS NULL LIMIT 1")->fetch();

// Fetch products grouped by category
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

// Extras: products from 'Adicionales' category (same source as waiter module)
$extras = $pdo->query("SELECT id, name, price FROM products WHERE category = 'Adicionales' AND is_available = 1 ORDER BY name")->fetchAll();

// Fetch areas/tables
$tables = $pdo->query("SELECT t.*, a.name as area_name FROM `tables` t JOIN areas a ON t.area_id = a.id WHERE t.status = 'FREE' ORDER BY a.name, t.number + 0")->fetchAll();
?>
<div class="animate-fade-in flex flex-col h-full" id="pos-module">
    
    <?php if (!$shift): ?>
    <div class="p-6 text-center">
        <div class="bg-yellow-50 border border-yellow-200 rounded-2xl p-8">
            <svg class="w-16 h-16 mx-auto mb-4 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <h3 class="text-lg font-bold text-yellow-800 mb-2">Caja no aperturada</h3>
            <p class="text-sm text-yellow-600 mb-4">Debe abrir caja antes de crear órdenes.</p>
            <button hx-get="actions/cashier/home.php" hx-target="#dashboard-content" class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold px-6 py-2 rounded-xl">Ir a Caja</button>
        </div>
    </div>
    <?php else: ?>

    <div class="flex flex-col lg:flex-row h-full overflow-hidden">
        
        <!-- LEFT: Product Catalog -->
        <div class="flex-grow overflow-y-auto p-4 lg:p-6 border-r border-gray-100">
            <div class="mb-4 flex items-center gap-3">
                <button hx-get="actions/cashier/home.php" hx-target="#dashboard-content" class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </button>
                <h2 class="text-xl font-bold text-gray-800">Nueva Orden</h2>
            </div>

            <!-- Order Type Selector -->
            <div class="flex gap-2 mb-4" id="order-type-selector">
                <button onclick="setOrderType('DIRECT')" class="order-type-btn active-type flex-1 py-2 rounded-xl text-sm font-bold border transition-colors" data-type="DIRECT">Venta Directa</button>
                <button onclick="setOrderType('DINE_IN')" class="order-type-btn flex-1 py-2 rounded-xl text-sm font-bold border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors" data-type="DINE_IN">Mesa</button>
                <button onclick="setOrderType('DELIVERY')" class="order-type-btn flex-1 py-2 rounded-xl text-sm font-bold border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors" data-type="DELIVERY">Delivery</button>
            </div>

            <!-- Table Selector (hidden by default) -->
            <div id="table-selector" class="mb-4 hidden">
                <label class="block text-xs font-bold text-gray-700 mb-1">Seleccionar Mesa</label>
                <select id="table_id" class="w-full bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm">
                    <option value="">Seleccione...</option>
                    <?php foreach ($tables as $t): ?>
                        <option value="<?= htmlspecialchars($t['id']) ?>" data-name="<?= htmlspecialchars($t['number']) ?>" data-area="<?= htmlspecialchars($t['area_name']) ?>">
                            <?= htmlspecialchars($t['area_name']) ?> - Mesa <?= htmlspecialchars($t['number']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Customer Fields (hidden by default, shown for delivery) -->
            <div id="customer-fields" class="mb-4 hidden grid grid-cols-2 gap-3">
                <input type="text" id="customer_name" placeholder="Nombre del Cliente" class="col-span-2 bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm">
                <input type="text" id="customer_phone" placeholder="Teléfono" class="bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm">
                <input type="text" id="customer_doc" placeholder="Documento/CI" class="bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm">
                <input type="text" id="delivery_address" placeholder="Dirección de Entrega" class="col-span-2 bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl text-sm hidden">
            </div>

            <!-- Product Search -->
            <div class="relative mb-4">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" id="product-search" placeholder="Buscar producto..."
                       oninput="filterProducts(this.value)"
                       class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl bg-white text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary shadow-sm">
            </div>

            <!-- Product Grid -->
            <div id="product-grid">
                <?php foreach ($categories as $catName => $items): ?>
                <div class="mb-4 product-category" data-category="<?= htmlspecialchars($catName) ?>">
                    <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2"><?= htmlspecialchars($catName) ?></div>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                        <?php foreach ($items as $p): ?>
                        <button onclick='addToCart(<?= json_encode(["id"=>$p["id"],"name"=>$p["name"],"price"=>(float)$p["price"],"allow_extras"=>(bool)$p["allow_extras"],"stock"=>(int)($p["stock"]??999)]) ?>)'
                                class="product-btn bg-white border border-gray-100 rounded-xl p-3 text-left hover:shadow-md hover:border-primary/30 transition-all active:scale-95 <?= $p['is_favorite'] ? 'ring-1 ring-amber-200' : '' ?>"
                                data-name="<?= htmlspecialchars(strtolower($p['name'])) ?>">
                            <?php if ($p['is_favorite']): ?><div class="text-[9px] text-amber-500 font-bold mb-0.5">⭐ Favorito</div><?php endif; ?>
                            <div class="font-bold text-sm text-gray-800 truncate"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="font-mono font-bold text-primary text-sm mt-1">$<?= number_format($p['price'], 2) ?></div>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- RIGHT: Cart -->
        <div class="w-full lg:w-96 bg-white flex flex-col border-t lg:border-t-0 flex-shrink-0 shadow-lg lg:shadow-none max-h-[30vh] lg:max-h-none">
            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-800">Orden Actual</h3>
            </div>
            
            <div class="flex-grow overflow-y-auto p-4" id="cart-items">
                <div class="text-center text-gray-400 text-sm py-8" id="cart-empty">Agregue productos tocando el catálogo.</div>
            </div>
            
            <div class="border-t border-gray-100 p-4 bg-gray-50/50 space-y-3">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-gray-600">Total</span>
                    <span class="font-black text-2xl text-gray-800" id="cart-total">$0.00</span>
                </div>
                <button onclick="submitOrder()" id="submit-order-btn" disabled
                        class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-3 px-6 rounded-xl shadow-sm transition-all text-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Enviar Orden
                </button>
                <button onclick="submitOrderAndPay()" id="submit-pay-btn" disabled
                        class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 px-6 rounded-xl shadow-sm transition-all text-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Enviar y Pagar
                </button>
            </div>
        </div>
    </div>

    <script>
        var cart = [];
        var orderType = 'DIRECT';
        var EXTRAS_DATA = <?= json_encode($extras) ?>;
        var pendingItem = null;

        function setOrderType(type) {
            orderType = type;
            document.querySelectorAll('.order-type-btn').forEach(b => {
                b.classList.remove('active-type','bg-primary','text-white','border-primary');
                b.classList.add('border-gray-200','text-gray-600');
            });
            const active = document.querySelector('[data-type="'+type+'"]');
            active.classList.add('active-type','bg-primary','text-white','border-primary');
            active.classList.remove('border-gray-200','text-gray-600');

            document.getElementById('table-selector').classList.toggle('hidden', type !== 'DINE_IN');
            document.getElementById('customer-fields').classList.remove('hidden');
            document.getElementById('delivery_address').classList.toggle('hidden', type !== 'DELIVERY');
        }
        setOrderType('DIRECT');

        function filterProducts(q) {
            q = q.toLowerCase();
            document.querySelectorAll('.product-btn').forEach(btn => {
                btn.style.display = btn.dataset.name.includes(q) ? '' : 'none';
            });
        }

        function addToCart(product) {
            // If product has extras enabled and there are extras available, prompt selection
            if (product.allow_extras && EXTRAS_DATA.length > 0) {
                pendingItem = {...product, qty: 1, notes: '', extras: []};
                showExtrasModal(product);
                return;
            }
            // Each addition is a separate line so notes can differ
            cart.push({...product, qty: 1, notes: '', extras: []});
            renderCart();
        }

        function showExtrasModal(product) {
            document.getElementById('extras-title').textContent = product.name;
            let html = '';
            EXTRAS_DATA.forEach((e) => {
                html += '<label class="flex items-center gap-3 p-2 rounded-lg border border-gray-100 hover:bg-orange-50 cursor-pointer">' +
                    '<input type="checkbox" class="extra-check w-4 h-4 accent-primary rounded" data-id="'+e.id+'" data-name="'+e.name.replace(/"/g,'&quot;')+'" data-price="'+e.price+'">' +
                    '<span class="flex-grow text-sm text-gray-700">'+e.name+'</span>' +
                    '<span class="text-xs font-mono font-bold text-primary">+$'+parseFloat(e.price).toFixed(2)+'</span></label>';
            });
            document.getElementById('extras-list').innerHTML = html;
            document.getElementById('extras-modal').classList.remove('hidden');
        }

        function closeExtras() {
            document.getElementById('extras-modal').classList.add('hidden');
            pendingItem = null;
        }

        function confirmExtras() {
            if (!pendingItem) return;
            pendingItem.extras = [];
            document.querySelectorAll('#extras-list .extra-check:checked').forEach(ch => {
                pendingItem.extras.push({id: ch.dataset.id, name: ch.dataset.name, price: parseFloat(ch.dataset.price)});
            });
            cart.push(pendingItem);
            pendingItem = null;
            document.getElementById('extras-modal').classList.add('hidden');
            renderCart();
        }

        function removeFromCart(idx) {
            cart.splice(idx, 1);
            renderCart();
        }

        function changeQty(idx, delta) {
            cart[idx].qty += delta;
            if (cart[idx].qty <= 0) cart.splice(idx, 1);
            renderCart();
        }

        function updateNote(idx, val) {
            cart[idx].notes = val;
        }

        function renderCart() {
            const container = document.getElementById('cart-items');
            const btn = document.getElementById('submit-order-btn');
            const btnPay = document.getElementById('submit-pay-btn');

            if (cart.length === 0) {
                container.innerHTML = '<div class="text-center text-gray-400 text-sm py-8">Agregue productos tocando el catálogo.</div>';
                document.getElementById('cart-total').textContent = '$0.00';
                btn.disabled = true;
                btnPay.disabled = true;
                return;
            }
            btn.disabled = false;
            btnPay.disabled = false;

            let total = 0;
            let html = '';
            cart.forEach((item, idx) => {
                const extrasTotal = (item.extras || []).reduce((s, e) => s + parseFloat(e.price), 0);
                const subtotal = (item.price + extrasTotal) * item.qty;
                total += subtotal;
                html += `
                <div class="py-2 border-b border-gray-100 last:border-0">
                    <div class="flex items-center justify-between">
                        <div class="flex-grow min-w-0">
                            <div class="font-bold text-sm text-gray-800 truncate">${item.name}</div>
                            <div class="text-xs text-gray-400">$${item.price.toFixed(2)} c/u</div>
                            ${item.extras && item.extras.length ? `<div class="text-[10px] text-orange-500">+ ${item.extras.map(e => e.name).join(', ')}</div>` : ''}
                        </div>
                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            <button onclick="changeQty(${idx},-1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">−</button>
                            <span class="w-6 text-center font-bold text-sm">${item.qty}</span>
                            <button onclick="changeQty(${idx},1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">+</button>
                            <span class="w-16 text-right font-mono font-bold text-sm">$${subtotal.toFixed(2)}</span>
                            <button onclick="removeFromCart(${idx})" class="text-red-400 hover:text-red-600 p-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                        </div>
                    </div>
                    <input type="text" placeholder="✏️ Nota: sin cebolla, extra queso..." 
                           value="${item.notes || ''}"
                           onchange="updateNote(${idx}, this.value)"
                           class="w-full mt-1 bg-gray-50 border border-gray-100 py-1 px-2 rounded-lg text-[11px] text-gray-500 placeholder-gray-300 focus:border-primary/30 focus:ring-0">
                </div>`;
            });
            container.innerHTML = html;
            document.getElementById('cart-total').textContent = '$' + total.toFixed(2);
        }

        function submitOrder() {
            const tableSelect = document.getElementById('table_id');
            const tableOpt = tableSelect?.selectedOptions[0];

            const data = {
                type: orderType,
                table_id: orderType === 'DINE_IN' ? tableSelect.value : '',
                table_name: orderType === 'DINE_IN' ? (tableOpt?.dataset.name || '') : '',
                area_name: orderType === 'DINE_IN' ? (tableOpt?.dataset.area || '') : '',
                customer_name: document.getElementById('customer_name')?.value || '',
                customer_phone: document.getElementById('customer_phone')?.value || '',
                customer_doc: document.getElementById('customer_doc')?.value || '',
                delivery_address: document.getElementById('delivery_address')?.value || '',
                items: cart.map(i => ({id: i.id, name: i.name, price: i.price, qty: i.qty, notes: i.notes || '', extras: i.extras || []}))
            };

            if (orderType === 'DINE_IN' && !data.table_id) {
                alert('Seleccione una mesa.');
                return;
            }

            fetch('actions/cashier/order_save.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'HX-Request': 'true', 'X-CSRF-Token': window._csrfToken},
                body: JSON.stringify(data)
            }).then(r => r.text()).then(() => {
                cart = [];
                renderCart();
                htmx.ajax('GET', 'actions/cashier/home.php', '#dashboard-content');
            });
        }

        async function submitOrderAndPay() {
            const tableSelect = document.getElementById('table_id');
            const tableOpt = tableSelect?.selectedOptions[0];

            const data = {
                type: orderType,
                table_id: orderType === 'DINE_IN' ? tableSelect.value : '',
                table_name: orderType === 'DINE_IN' ? (tableOpt?.dataset.name || '') : '',
                area_name: orderType === 'DINE_IN' ? (tableOpt?.dataset.area || '') : '',
                customer_name: document.getElementById('customer_name')?.value || '',
                customer_phone: document.getElementById('customer_phone')?.value || '',
                customer_doc: document.getElementById('customer_doc')?.value || '',
                delivery_address: document.getElementById('delivery_address')?.value || '',
                items: cart.map(i => ({id: i.id, name: i.name, price: i.price, qty: i.qty, notes: i.notes || '', extras: i.extras || []}))
            };

            if (orderType === 'DINE_IN' && !data.table_id) {
                alert('Seleccione una mesa.');
                return;
            }

            const btn = document.getElementById('submit-pay-btn');
            btn.disabled = true;

            const r = await fetch('actions/cashier/order_save.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'HX-Request': 'true', 'X-CSRF-Token': window._csrfToken},
                body: JSON.stringify(data)
            });

            if (!r.ok) {
                alert('Error al guardar la orden.');
                btn.disabled = false;
                return;
            }

            const { order_id } = await r.json();

            cart = [];
            renderCart();

            htmx.ajax('GET', 'actions/cashier/home.php', '#dashboard-content');
            htmx.ajax('GET', 'actions/cashier/payment_modal.php?id=' + encodeURIComponent(order_id), '#modal-container');
        }
    </script>

    <style>
        .active-type { background: var(--color-primary); color: white; border-color: var(--color-primary); }
    </style>

    <!-- Extras Sub-Modal -->
    <div id="extras-modal" class="hidden fixed inset-0 bg-gray-900/60 z-[80] flex items-center justify-center p-4" onclick="if(event.target === this) closeExtras()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 bg-orange-50 flex items-center justify-between">
                <div>
                    <h4 class="font-bold text-gray-800" id="extras-title">Extras</h4>
                    <p class="text-xs text-gray-500">Seleccione adicionales para este ítem</p>
                </div>
                <button onclick="closeExtras()" class="text-gray-400 hover:text-gray-600 p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-4 space-y-2 max-h-60 overflow-y-auto" id="extras-list"></div>
            <div class="p-4 border-t border-gray-100">
                <button onclick="confirmExtras()" class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-2.5 rounded-xl text-sm">Agregar al Carrito</button>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

