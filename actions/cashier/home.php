<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$userId = $_SESSION['user_id'];

// Check if there's an open shift
$shift = $pdo->query("SELECT * FROM shift_reports WHERE closed_at IS NULL ORDER BY opened_at DESC LIMIT 1")->fetch();

// Fetch open orders
$orders = $pdo->query("
    SELECT o.*,
        (SELECT SUM(oi.unit_price * oi.quantity) + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie JOIN order_items oi2 ON oie.order_item_id = oi2.id WHERE oi2.order_id = o.id), 0) FROM order_items oi WHERE oi.order_id = o.id) as calc_total,
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id AND oi.status = 'READY') as ready_count
    FROM orders o
    WHERE o.status = 'OPEN'
    ORDER BY o.created_at DESC
")->fetchAll();

$totalReady = 0;
foreach ($orders as $o) { $totalReady += (int)$o['ready_count']; }

$typeLabels = ['DINE_IN'=>'Mesa','DIRECT'=>'Directa','DELIVERY'=>'Delivery'];
$typeColors = ['DINE_IN'=>'bg-blue-100 text-blue-700','DIRECT'=>'bg-emerald-100 text-emerald-700','DELIVERY'=>'bg-purple-100 text-purple-700'];
?>
<div class="animate-fade-in p-4 md:p-6" id="cashier-module" hx-get="actions/cashier/home.php" hx-trigger="ordersChanged from:body">

    <!-- Shift Banner -->
    <?php if (!$shift): ?>
    <div class="mb-6 bg-yellow-50 border border-yellow-200 rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-yellow-100 text-yellow-600 rounded-xl flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <div class="font-bold text-yellow-800">Caja no aperturada</div>
                <div class="text-xs text-yellow-600">Debe abrir caja para comenzar a facturar.</div>
            </div>
        </div>
        <button hx-get="actions/cashier/shift_open.php" hx-target="#modal-container"
                class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold px-5 py-2 rounded-xl shadow-sm transition-colors text-sm">
            Abrir Caja
        </button>
    </div>
    <?php else: ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <div class="font-bold text-emerald-800">Caja Abierta</div>
                <div class="text-xs text-emerald-600">Desde <?= date('h:i A', strtotime($shift['opened_at'])) ?> · Monto Inicial: $<?= number_format($shift['starting_amount'], 2) ?></div>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <button hx-get="actions/cashier/pos.php" hx-target="#dashboard-content"
                    class="bg-primary hover:bg-primary/90 text-white font-bold px-4 py-2 rounded-xl shadow-sm transition-colors text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Nueva Orden
            </button>
            <button hx-get="actions/cashier/shift_history.php" hx-target="#dashboard-content" hx-swap="innerHTML"
                    class="bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 font-bold px-4 py-2 rounded-xl shadow-sm transition-colors text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Historial
            </button>
            <button hx-get="actions/cashier/shift_close.php" hx-target="#modal-container"
                    class="bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 font-bold px-4 py-2 rounded-xl shadow-sm transition-colors text-sm">
                Cerrar Caja
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Orders Header -->
    <div class="mb-4 flex items-center justify-between gap-2 flex-wrap">
        <div class="flex items-center gap-2 flex-wrap">
            <h2 class="text-xl font-bold text-gray-800">Órdenes del Día</h2>
            <span id="cashier-ready-indicator" class="<?= $totalReady > 0 ? '' : 'hidden' ?> px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-xs font-bold flex items-center gap-1.5 shadow-sm animate-pulse">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                <span id="cashier-ready-text"><?= $totalReady ?> listo<?= $totalReady === 1 ? '' : 's' ?></span>
            </span>
        </div>
        <div class="flex items-center gap-2">
            <div id="pending-customer-btn" class="hidden">
                <button hx-get="actions/cashier/pending_orders.php" hx-target="#modal-container"
                        class="flex items-center gap-1.5 bg-violet-500 hover:bg-violet-600 text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-sm transition-colors animate-pulse">
                    📱 Clientes
                    <span id="pending-customer-badge" class="bg-white text-violet-600 rounded-full w-5 h-5 flex items-center justify-center text-[10px] font-black">0</span>
                </button>
            </div>
            <span id="cashier-order-count" class="text-xs text-gray-400 font-medium"><?= count($orders) ?> orden(es)</span>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="mb-4 bg-white rounded-2xl border border-gray-100 shadow-sm p-3 space-y-2">
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input type="text" id="cashier-order-search" oninput="window.applyCashierFilter && window.applyCashierFilter()"
                   placeholder="Buscar mesa, cliente, teléfono o documento..."
                   class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl bg-gray-50 text-sm focus:outline-none focus:border-primary focus:bg-white">
        </div>
        <div class="flex gap-2 flex-wrap">
            <button type="button" onclick="window.setCashierTypeFilter('ALL')" data-type="ALL" class="cashier-type-filter flex-1 min-w-[70px] py-1.5 px-2 rounded-xl text-xs font-bold transition-colors bg-primary text-white border border-primary">Todas</button>
            <button type="button" onclick="window.setCashierTypeFilter('DINE_IN')" data-type="DINE_IN" class="cashier-type-filter flex-1 min-w-[70px] py-1.5 px-2 rounded-xl text-xs font-bold transition-colors border border-gray-200 text-gray-600 bg-white hover:bg-gray-50">Mesa</button>
            <button type="button" onclick="window.setCashierTypeFilter('DIRECT')" data-type="DIRECT" class="cashier-type-filter flex-1 min-w-[70px] py-1.5 px-2 rounded-xl text-xs font-bold transition-colors border border-gray-200 text-gray-600 bg-white hover:bg-gray-50">Directa</button>
            <button type="button" onclick="window.setCashierTypeFilter('DELIVERY')" data-type="DELIVERY" class="cashier-type-filter flex-1 min-w-[70px] py-1.5 px-2 rounded-xl text-xs font-bold transition-colors border border-gray-200 text-gray-600 bg-white hover:bg-gray-50">Delivery</button>
        </div>
    </div>

    <!-- Filter empty state -->
    <div id="cashier-filter-empty" class="hidden bg-white rounded-2xl border border-dashed border-gray-200 p-6 text-center text-gray-400 text-sm mb-3">
        Ninguna orden coincide con los filtros aplicados.
    </div>

    <!-- Orders List -->
    <div class="space-y-3">
        <?php if (empty($orders)): ?>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8 text-center text-gray-400">
                <svg class="w-16 h-16 mx-auto mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                <p>No hay órdenes registradas hoy.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($orders as $o):
            $searchParts = [
                $o['table_name'] ?? '', $o['area_name'] ?? '',
                $o['customer_name'] ?? '', $o['customer_phone'] ?? '', $o['customer_doc'] ?? '',
                $o['waiter_name'] ?? '', $typeLabels[$o['type']] ?? ''
            ];
            $searchText = strtolower(trim(implode(' ', array_filter($searchParts))));
        ?>
        <div class="order-card bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 hover:shadow-md transition-shadow <?= $o['status'] === 'CANCELLED' ? 'opacity-50' : '' ?>" data-order-id="<?= htmlspecialchars($o['id']) ?>" data-order-status="<?= htmlspecialchars($o['status']) ?>" data-type="<?= htmlspecialchars($o['type']) ?>" data-search-text="<?= htmlspecialchars($searchText) ?>" data-ready-count="<?= (int)$o['ready_count'] ?>" data-table-name="<?= htmlspecialchars($o['table_name'] ?? '') ?>" data-area-name="<?= htmlspecialchars($o['area_name'] ?? '') ?>">
            <div class="flex items-center gap-4 flex-grow">
                <div class="w-12 h-12 rounded-xl <?= $typeColors[$o['type']] ?? 'bg-gray-100 text-gray-500' ?> flex items-center justify-center font-bold text-xs flex-shrink-0">
                    <?php if ($o['type'] === 'DINE_IN'): ?>
                        <?= $o['table_name'] ?? '#' ?>
                    <?php elseif ($o['type'] === 'DELIVERY'): ?>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l2-1 2 1 2-1 2 1 2-1zm0 0l6-3v10l-6 3m0-13l6-3v10l-6 3"></path></svg>
                    <?php else: ?>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <?php endif; ?>
                </div>
                <div class="flex-grow min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="order-title font-bold text-gray-800">
                            <?php if ($o['type'] === 'DINE_IN'): ?>
                                Mesa <?= htmlspecialchars($o['table_name'] ?? '?') ?> — <?= htmlspecialchars($o['area_name'] ?? '') ?>
                            <?php elseif ($o['customer_name']): ?>
                                <?= htmlspecialchars($o['customer_name']) ?>
                            <?php else: ?>
                                Cliente General
                            <?php endif; ?>
                        </span>
                        <span class="px-2 py-0.5 <?= $typeColors[$o['type']] ?? '' ?> rounded text-[10px] font-bold"><?= $typeLabels[$o['type']] ?? $o['type'] ?></span>
                        <?php if ($o['status'] === 'CANCELLED'): ?>
                            <span class="px-2 py-0.5 bg-red-100 text-red-600 rounded text-[10px] font-bold">ANULADA</span>
                        <?php endif; ?>
                        <span class="card-ready-badge px-2 py-0.5 bg-amber-100 text-amber-700 rounded text-[10px] font-bold flex items-center gap-1 animate-pulse <?= ((int)$o['ready_count']) > 0 ? '' : 'hidden' ?>">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                            <span class="card-ready-num"><?= (int)$o['ready_count'] ?></span> listo
                        </span>
                    </div>
                    <div class="text-xs text-gray-400 mt-0.5 flex items-center gap-3 flex-wrap">
                        <span><?= date('d/m/Y h:i A', strtotime($o['created_at'])) ?></span>
                        <?php if ($o['waiter_name']): ?>
                            <span>· <?= htmlspecialchars($o['waiter_name']) ?></span>
                        <?php endif; ?>
                        <?php if ($o['customer_name'] && $o['type'] === 'DINE_IN'): ?>
                            <span>· <?= htmlspecialchars($o['customer_name']) ?></span>
                        <?php endif; ?>
                        <?php if ($o['customer_phone']): ?>
                            <span>· Tel: <?= htmlspecialchars($o['customer_phone']) ?></span>
                        <?php endif; ?>
                        <?php if ($o['customer_doc']): ?>
                            <span>· Doc: <?= htmlspecialchars($o['customer_doc']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-3 flex-shrink-0">
                <div class="order-total font-black text-xl text-gray-800">$<?= number_format($o['calc_total'] ?? $o['total'], 2) ?></div>
                <div class="flex items-center gap-1">
                    <button hx-get="actions/cashier/order_view.php?id=<?= urlencode($o['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors" title="Ver">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    </button>
                    <?php if ($o['customer_phone']): ?>
                    <a href="actions/cashier/whatsapp_order.php?id=<?= urlencode($o['id']) ?>" target="_blank"
                       class="p-2 text-gray-400 hover:text-green-500 hover:bg-green-50 rounded-lg transition-colors" title="Enviar por WhatsApp">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                            <path d="M12 2C6.477 2 2 6.477 2 12c0 1.89.525 3.66 1.438 5.168L2 22l4.878-1.426A9.956 9.956 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm0 18a7.946 7.946 0 01-4.071-1.115l-.291-.173-3.017.882.844-3.087-.19-.308A7.954 7.954 0 014 12c0-4.418 3.582-8 8-8s8 3.582 8 8-3.582 8-8 8z"/>
                        </svg>
                    </a>
                    <?php endif; ?>
                    <?php if ($o['status'] === 'OPEN'): ?>
                    <button hx-get="actions/cashier/order_edit.php?id=<?= urlencode($o['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Modificar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </button>
                    <button hx-get="actions/cashier/payment_split.php?id=<?= urlencode($o['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-violet-500 hover:bg-violet-50 rounded-lg transition-colors" title="Dividir Cuenta">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                    </button>
                    <button hx-get="actions/cashier/payment_modal.php?id=<?= urlencode($o['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-emerald-500 hover:bg-emerald-50 rounded-lg transition-colors" title="Cobrar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </button>
                    <button hx-get="actions/cashier/order_cancel.php?id=<?= urlencode($o['id']) ?>" hx-target="#modal-container"
                            class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Anular">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <script>
        (function() {
            // Persist current filter state across HTMX swaps and polling DOM updates
            window._cashierTypeFilter = window._cashierTypeFilter || 'ALL';

            window.setCashierTypeFilter = function(type) {
                window._cashierTypeFilter = type;
                document.querySelectorAll('.cashier-type-filter').forEach(b => {
                    if (b.dataset.type === type) {
                        b.classList.add('bg-primary', 'text-white', 'border-primary');
                        b.classList.remove('border-gray-200', 'text-gray-600', 'bg-white');
                    } else {
                        b.classList.remove('bg-primary', 'text-white', 'border-primary');
                        b.classList.add('border-gray-200', 'text-gray-600', 'bg-white');
                    }
                });
                window.applyCashierFilter();
            };

            window.applyCashierFilter = function() {
                const input = document.getElementById('cashier-order-search');
                const q = (input?.value || '').toLowerCase().trim();
                const type = window._cashierTypeFilter || 'ALL';
                const cards = document.querySelectorAll('#cashier-module .order-card');
                let visible = 0;
                cards.forEach(card => {
                    const matchType = type === 'ALL' || card.dataset.type === type;
                    const matchText = !q || (card.dataset.searchText || '').includes(q);
                    const show = matchType && matchText;
                    card.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                const empty = document.getElementById('cashier-filter-empty');
                if (empty) {
                    const filtersActive = q || type !== 'ALL';
                    empty.classList.toggle('hidden', !(filtersActive && visible === 0 && cards.length > 0));
                }
            };

            // Restore previously selected button on re-render
            const restoreType = window._cashierTypeFilter;
            if (restoreType && restoreType !== 'ALL') window.setCashierTypeFilter(restoreType);

            // Restore search input value
            const savedSearch = window._cashierSearchValue || '';
            const inp = document.getElementById('cashier-order-search');
            if (inp && savedSearch) { inp.value = savedSearch; }
            if (inp) inp.addEventListener('input', () => { window._cashierSearchValue = inp.value; });

            window.applyCashierFilter();
        })();
    </script>
</div>

