<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER', 'WAITER']);

$pdo = getDB();
$id  = $_GET['id'] ?? null;
if (!$id) die();

$order = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'OPEN'");
$order->execute([$id]);
$o = $order->fetch();
if (!$o) die();

// Items with extras total
$itemsStmt = $pdo->prepare("
    SELECT oi.*,
        (SELECT COALESCE(SUM(oie.price), 0) FROM order_item_extras oie WHERE oie.order_item_id = oi.id) as extras_total
    FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.product_name
");
$itemsStmt->execute([$id]);
$orderItems = $itemsStmt->fetchAll();

// Fetch extras grouped by item
$extrasStmt = $pdo->prepare("
    SELECT oie.* FROM order_item_extras oie
    JOIN order_items oi ON oie.order_item_id = oi.id
    WHERE oi.order_id = ?
");
$extrasStmt->execute([$id]);
$extrasByItem = [];
foreach ($extrasStmt->fetchAll() as $e) {
    $extrasByItem[$e['order_item_id']][] = ['name' => $e['name'], 'price' => (float)$e['price']];
}

// Build initial cart for JS
$cartInit = [];
foreach ($orderItems as $item) {
    $cartInit[] = [
        'id'     => $item['product_id'],
        'name'   => $item['product_name'],
        'price'  => (float)$item['unit_price'],
        'qty'    => (int)$item['quantity'],
        'notes'  => $item['notes'] ?? '',
        'extras' => $extrasByItem[$item['id']] ?? [],
    ];
}

// Products grouped by category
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
    $categories[$p['category'] ?: 'General'][] = $p;
}

// Extras: products from 'Adicionales' category (same source as waiter module)
$extrasList = $pdo->query("SELECT id, name, price FROM products WHERE category = 'Adicionales' AND is_available = 1 ORDER BY name")->fetchAll();

// Header info
$typeLabels = ['DINE_IN' => 'Mesa', 'DIRECT' => 'Directa', 'DELIVERY' => 'Delivery'];
$gradients  = [
    'DINE_IN'  => 'linear-gradient(135deg, var(--color-primary), #e85d04)',
    'DIRECT'   => 'linear-gradient(135deg, #0984e3, #6c5ce7)',
    'DELIVERY' => 'linear-gradient(135deg, #00b894, #00cec9)',
];
$typeLabel = $typeLabels[$o['type']] ?? $o['type'];
$gradient  = $gradients[$o['type']]  ?? $gradients['DIRECT'];

$subtitleParts = [];
if ($o['type'] === 'DINE_IN' && $o['table_name']) $subtitleParts[] = 'Mesa ' . $o['table_name'];
if ($o['area_name'])     $subtitleParts[] = $o['area_name'];
if ($o['customer_name']) $subtitleParts[] = $o['customer_name'];
if ($o['waiter_name'])   $subtitleParts[] = 'Cajero: ' . $o['waiter_name'];
?>
<div class="fixed inset-0 z-50 bg-white flex flex-col animate-fade-in" id="edit-order-overlay">

    <!-- Header -->
    <div class="px-4 py-3 flex items-center gap-3 flex-shrink-0" style="background: <?= $gradient ?>;">
        <button onclick="document.getElementById('modal-container').innerHTML = ''"
                class="p-2 text-white/70 hover:text-white bg-white/20 rounded-xl transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </button>
        <div class="flex-grow min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="font-black text-white text-base">Modificar Orden</span>
                <span class="px-2 py-0.5 bg-white/25 text-white text-[10px] font-bold rounded-full"><?= $typeLabel ?></span>
            </div>
            <?php if ($subtitleParts): ?>
            <div class="text-xs text-white/75 truncate"><?= htmlspecialchars(implode(' · ', $subtitleParts)) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Split body -->
    <div class="flex flex-col lg:flex-row flex-grow overflow-hidden">

        <!-- LEFT: Product Catalog -->
        <div class="flex-grow overflow-y-auto p-4 lg:p-6 border-r border-gray-100">

            <!-- Search -->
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
                        <button onclick='addToCart(<?= json_encode(["id"=>$p["id"],"name"=>$p["name"],"price"=>floatval($p["price"]),"allow_extras"=>intval($p["allow_extras"])]) ?>)'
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
                <h3 class="font-bold text-gray-800">Ítems de la Orden</h3>
            </div>

            <div class="flex-grow overflow-y-auto p-4" id="cart-items"></div>

            <div class="border-t border-gray-100 p-4 bg-gray-50/50 space-y-3">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-gray-600">Total</span>
                    <span class="font-black text-2xl text-gray-800" id="cart-total">$0.00</span>
                </div>
                <button onclick="saveChanges()" id="save-btn"
                        class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-3 px-6 rounded-xl shadow-sm transition-all text-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Guardar Cambios
                </button>
            </div>
        </div>
    </div>

    <script>
        var cart = <?= json_encode($cartInit, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var EXTRAS_DATA = <?= json_encode($extrasList) ?>;
        var pendingItem = null;

        function filterProducts(q) {
            q = q.toLowerCase();
            document.querySelectorAll('.product-btn').forEach(btn => {
                btn.style.display = btn.dataset.name.includes(q) ? '' : 'none';
            });
            document.querySelectorAll('.product-category').forEach(cat => {
                const visible = [...cat.querySelectorAll('.product-btn')].some(b => b.style.display !== 'none');
                cat.style.display = visible ? '' : 'none';
            });
        }

        function addToCart(product) {
            if (product.allow_extras && EXTRAS_DATA.length > 0) {
                pendingItem = {...product, qty: 1, notes: '', extras: []};
                showExtrasModal(product);
                return;
            }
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
            if (cart.length === 0) {
                container.innerHTML = '<div class="text-center text-gray-400 text-sm py-8">Agrega productos desde el catálogo.</div>';
                document.getElementById('cart-total').textContent = '$0.00';
                return;
            }
            let total = 0, html = '';
            cart.forEach((item, idx) => {
                const extrasTotal = (item.extras || []).reduce((s, e) => s + e.price, 0);
                const subtotal = (item.price + extrasTotal) * item.qty;
                total += subtotal;
                const notesVal = (item.notes || '').replace(/"/g, '&quot;');
                html += `
                <div class="py-2 border-b border-gray-100 last:border-0">
                    <div class="flex items-center justify-between gap-1">
                        <div class="flex-grow min-w-0">
                            <div class="font-bold text-sm text-gray-800 truncate">${item.name}</div>
                            <div class="text-xs text-gray-400">$${item.price.toFixed(2)} c/u</div>
                            ${item.extras && item.extras.length ? `<div class="text-[10px] text-orange-500">+ ${item.extras.map(e => e.name).join(', ')}</div>` : ''}
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <button onclick="changeQty(${idx},-1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">−</button>
                            <span class="w-6 text-center font-bold text-sm">${item.qty}</span>
                            <button onclick="changeQty(${idx},1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">+</button>
                            <span class="w-16 text-right font-mono font-bold text-sm">$${subtotal.toFixed(2)}</span>
                            <button onclick="removeFromCart(${idx})" class="text-red-400 hover:text-red-600 p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </div>
                    <input type="text" placeholder="✏️ Nota: sin cebolla, extra queso..."
                           value="${notesVal}"
                           onchange="updateNote(${idx}, this.value)"
                           class="w-full mt-1 bg-gray-50 border border-gray-100 py-1 px-2 rounded-lg text-[11px] text-gray-500 placeholder-gray-300 focus:border-primary/30 focus:ring-0">
                </div>`;
            });
            container.innerHTML = html;
            document.getElementById('cart-total').textContent = '$' + total.toFixed(2);
        }

        function saveChanges() {
            if (cart.length === 0) return;
            const btn = document.getElementById('save-btn');
            btn.disabled = true;
            btn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg> Guardando...';

            fetch('actions/cashier/order_update.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': window._csrfToken},
                body: JSON.stringify({
                    order_id: '<?= addslashes($id) ?>',
                    items: cart.map(i => ({
                        id:     i.id,
                        name:   i.name,
                        price:  i.price,
                        qty:    i.qty,
                        notes:  i.notes || '',
                        extras: i.extras || []
                    }))
                })
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    document.getElementById('modal-container').innerHTML = '';
                    if (typeof htmx !== 'undefined') {
                        htmx.ajax('GET', 'actions/cashier/home.php', '#dashboard-content');
                    }
                } else {
                    btn.disabled = false;
                    btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Guardar Cambios';
                    alert('Error: ' + (d.error || 'desconocido'));
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = 'Guardar Cambios';
            });
        }

        renderCart();
    </script>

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
</div>

