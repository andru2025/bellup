<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();
$userId = $_SESSION['user_id'];

// Fetch areas with tables
$areas = $pdo->query("SELECT * FROM areas ORDER BY name")->fetchAll();
$tables = $pdo->query("
    SELECT t.*, a.name as area_name,
        (SELECT o.id FROM orders o WHERE o.table_id = t.id AND o.status = 'OPEN' LIMIT 1) as active_order_id,
        (SELECT COALESCE(SUM(oi.unit_price * oi.quantity), 0) + COALESCE((SELECT SUM(oie.price) FROM order_item_extras oie JOIN order_items oi2 ON oie.order_item_id = oi2.id JOIN orders o2 ON oi2.order_id = o2.id WHERE o2.table_id = t.id AND o2.status = 'OPEN'), 0) FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.table_id = t.id AND o.status = 'OPEN') as order_total,
        (SELECT COUNT(*) FROM order_items oi JOIN orders o3 ON oi.order_id = o3.id WHERE o3.table_id = t.id AND o3.status = 'OPEN' AND oi.status = 'READY') as ready_count
    FROM `tables` t 
    JOIN areas a ON t.area_id = a.id 
    ORDER BY a.name, t.number + 0
")->fetchAll();

// Group tables by area
$tablesByArea = [];
foreach ($tables as $t) {
    $tablesByArea[$t['area_name']][] = $t;
}

// Get currencies for price display
$currencies = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC, code ASC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) {
    if ($c['is_system_base']) {
        $baseCurrency = $c;
        break;
    }
}
?>
<div class="animate-fade-in flex flex-col h-full" id="waiter-module">

    <!-- Header -->
    <div
        class="px-4 py-3 bg-white border-b border-gray-100 flex items-center justify-between sticky top-0 z-10 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center">
                <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-800 leading-tight">Salón</h2>
                <p class="text-[10px] text-gray-400 font-medium"><?= htmlspecialchars($_SESSION['user_name']) ?> ·
                    Mesero</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <div id="pending-dinin-btn" class="hidden">
                <button hx-get="actions/waiter/pending_orders.php" hx-target="#modal-container"
                        class="flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-sm transition-colors animate-pulse">
                    🪑 Mesas
                    <span id="pending-dinin-badge" class="bg-white text-amber-600 rounded-full w-5 h-5 flex items-center justify-center text-[10px] font-black">0</span>
                </button>
            </div>
            <div id="waiter-notification-bell" class="hidden relative cursor-pointer" onclick="window.scrollTo({top:0, behavior:'smooth'})">
                <div class="w-10 h-10 rounded-full bg-emerald-50 flex items-center justify-center animate-pulse">
                    <svg class="w-6 h-6 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 3v6c0 3.31 2.69 6 6 6h0v6M9 15h0c3.31 0 6-2.69 6-6V3M21 3v18M21 3c-1.66 0-3 1.34-3 3s1.34 3 3 3"></path>
                    </svg>
                </div>
                <span id="ready-badge"
                    class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">0</span>
            </div>
        </div>
    </div>

    <!-- Quick Actions: Venta Directa + Delivery -->
    <div class="flex gap-2 px-4 py-2 bg-white border-b border-gray-100">
        <button onclick="openQuickOrder('DIRECT')"
            class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl font-bold text-sm text-white shadow-sm active:scale-95 transition-transform"
            style="background: linear-gradient(135deg, #0984e3, #6c5ce7);">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z">
                </path>
            </svg>
            Venta Directa
        </button>
        <button onclick="openQuickOrder('DELIVERY')"
            class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl font-bold text-sm text-white shadow-sm active:scale-95 transition-transform"
            style="background: linear-gradient(135deg, #00b894, #00cec9);">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
            Delivery
        </button>
    </div>

    <!-- Area Tabs -->
    <div class="flex gap-2 px-4 py-3 overflow-x-auto bg-white border-b border-gray-100 no-scrollbar" id="area-tabs">
        <button onclick="filterArea('ALL')"
            class="area-tab active-area-tab whitespace-nowrap px-4 py-2 rounded-full text-sm font-bold transition-colors"
            data-area="ALL">Todas</button>
        <?php foreach ($areas as $a): ?>
            <button onclick="filterArea('<?= htmlspecialchars($a['name']) ?>')"
                class="area-tab whitespace-nowrap px-4 py-2 rounded-full text-sm font-bold bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors"
                data-area="<?= htmlspecialchars($a['name']) ?>"><?= htmlspecialchars($a['name']) ?></button>
        <?php endforeach; ?>
    </div>

    <!-- Table Grid -->
    <div class="flex-grow overflow-y-auto p-4" id="tables-grid-container">
        <div class="flex flex-wrap justify-center gap-5 sm:gap-6" id="tables-grid">
            <?php foreach ($tables as $t):
                $isFree = $t['status'] === 'FREE';
                $hasReady = $t['ready_count'] > 0;
                $orderTotal = floatval($t['order_total'] ?? 0);
                ?>
                <div class="table-cell flex flex-col items-center gap-1 cursor-pointer group"
                    data-area="<?= htmlspecialchars($t['area_name']) ?>" data-table-id="<?= htmlspecialchars($t['id']) ?>"
                    data-table-number="<?= htmlspecialchars($t['number']) ?>"
                    data-area-name="<?= htmlspecialchars($t['area_name']) ?>" data-status="<?= $t['status'] ?>"
                    data-order-id="<?= htmlspecialchars($t['active_order_id'] ?? '') ?>"
                    data-order-total="<?= $orderTotal ?>" onclick="openTableFromCell(this)">

                    <!-- Table Circle with NUMBER inside -->
                    <div class="relative w-fit">
                        <div class="table-circle w-20 h-20 sm:w-24 sm:h-24 rounded-full flex flex-col items-center justify-center transition-all duration-300 shadow-lg group-active:scale-90
                        <?= $isFree ? 'bg-emerald-500 ring-4 ring-emerald-200' : 'bg-red-500 ring-4 ring-red-200' ?>">
                            <span class="text-white font-black text-xl sm:text-2xl leading-none"><?= htmlspecialchars($t['number']) ?></span>
                            <span class="text-white/70 text-[8px] font-bold uppercase mt-0.5">Mesa</span>
                        </div>
                        <!-- Ready notification badge -->
                        <?php if ($hasReady): ?>
                            <div class="ready-badge absolute top-0 right-0 translate-x-1/2 -translate-y-1/2 w-7 h-7 bg-amber-400 rounded-full flex items-center justify-center shadow-lg animate-bounce z-10">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                                    </path>
                                </svg>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
        <?php if (empty($tables)): ?>
            <div class="text-center py-16 text-gray-400">
                <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M3 10h18M3 14h18M5 18l-2 3m16-3l2 3M5 6l-2-3m16 3l2-3"></path>
                </svg>
                <p class="font-bold">No hay mesas configuradas</p>
                <p class="text-sm">Contacte al administrador.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Currency rates for JS rendering
        window._CURRENCIES = <?= json_encode($currencies) ?>;

        // Area filter
        function filterArea(area) {
            document.querySelectorAll('.area-tab').forEach(t => {
                t.classList.remove('active-area-tab', 'bg-primary', 'text-white');
                t.classList.add('bg-gray-100', 'text-gray-600');
            });
            const active = document.querySelector('[data-area="' + area + '"]');
            if (active) {
                active.classList.add('active-area-tab', 'bg-primary', 'text-white');
                active.classList.remove('bg-gray-100', 'text-gray-600');
            }
            document.querySelectorAll('.table-cell').forEach(c => {
                c.style.display = (area === 'ALL' || c.dataset.area === area) ? '' : 'none';
            });
        }
        filterArea('ALL');

        // Open table from cell data attributes
        function openTableFromCell(cell) {
            const tableId = cell.dataset.tableId;
            const tableNumber = cell.dataset.tableNumber;
            const areaName = cell.dataset.areaName;
            const status = cell.dataset.status;
            const orderId = cell.dataset.orderId;

            let url = 'actions/waiter/order_modal.php?table_id=' + tableId + '&table_number=' + encodeURIComponent(tableNumber) + '&area_name=' + encodeURIComponent(areaName);
            if (status !== 'FREE' && orderId) {
                url += '&order_id=' + orderId;
            }
            htmx.ajax('GET', url, '#modal-container');
        }

        // Quick order: Venta Directa or Delivery (no table)
        function openQuickOrder(type) {
            let url = 'actions/waiter/order_modal.php?order_type=' + type;
            htmx.ajax('GET', url, '#modal-container');
        }


    </script>
    <style>
        .w-18 {
            width: 4.5rem;
        }

        .h-18 {
            height: 4.5rem;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .active-area-tab {
            background: var(--color-primary);
            color: white;
        }
    </style>
</div>
