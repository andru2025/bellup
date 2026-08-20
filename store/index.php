<?php
session_start();
require_once '../database.php';

$pdo     = getDB();
$company = $pdo->query("SELECT * FROM company_info LIMIT 1")->fetch();
$cfg     = $pdo->query("SELECT visual_theme FROM system_config LIMIT 1")->fetch();

$themeColors = [
    'restaurant' => ['primary' => '#ea580c', 'gradient' => 'linear-gradient(135deg,#ea580c,#c2410c)'],
    'fastfood'   => ['primary' => '#f59e0b', 'gradient' => 'linear-gradient(135deg,#f59e0b,#d97706)'],
    'pizzeria'   => ['primary' => '#dc2626', 'gradient' => 'linear-gradient(135deg,#dc2626,#b91c1c)'],
    'liquor'     => ['primary' => '#7c3aed', 'gradient' => 'linear-gradient(135deg,#7c3aed,#5b21b6)'],
    'dark'       => ['primary' => '#374151', 'gradient' => 'linear-gradient(135deg,#374151,#111827)'],
];
$theme    = $themeColors[$cfg['visual_theme'] ?? 'restaurant'] ?? $themeColors['restaurant'];
$primary  = $theme['primary'];
$gradient = $theme['gradient'];

$tableId     = htmlspecialchars($_GET['table_id']     ?? '');
$tableNumber = htmlspecialchars($_GET['table_number'] ?? '');
$areaName    = htmlspecialchars($_GET['area']         ?? '');
$preType     = in_array($_GET['type'] ?? '', ['DINE_IN','DIRECT','DELIVERY']) ? $_GET['type'] : '';

// Resolve logo URL relative to store/ directory
$logoSrc = null;
if (!empty($company['logo_url'])) {
    $lu = $company['logo_url'];
    $logoSrc = (strpos($lu, 'http') === 0 || strpos($lu, '//') === 0) ? $lu : '../' . $lu;
}
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title><?= htmlspecialchars($company['name'] ?? 'Menú Digital') ?></title>
    <link rel="icon" type="image/jpeg" href="../bellugapplogo.jpg">
    <link rel="manifest" href="manifest.php">
    <meta name="theme-color" content="<?= $primary ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($company['name'] ?? 'Menú') ?>">
    <link rel="apple-touch-icon" href="../bellugapplogo.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: '<?= $primary ?>' } } }
        };
    </script>
    <style>
        :root { --color-primary: <?= $primary ?>; }
        * { -webkit-tap-highlight-color: transparent; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .cat-active { background: var(--color-primary); color: white; }
        @keyframes fadeUp   { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
        @keyframes slideUp  { from { opacity:0; transform:translateY(28px); } to { opacity:1; transform:translateY(0); } }
        @keyframes toastIn  { from { opacity:0; transform:translateY(80px); } to { opacity:1; transform:translateY(0); } }
        @keyframes toastOut { from { opacity:1; transform:translateY(0); }   to { opacity:0; transform:translateY(80px); } }
        .anim-fadeup    { animation: fadeUp .35s ease both; }
        .anim-slideup   { animation: slideUp .45s cubic-bezier(.16,1,.3,1) both; }
        .anim-toast-in  { animation: toastIn .4s cubic-bezier(.16,1,.3,1) forwards; }
        .anim-toast-out { animation: toastOut .4s ease forwards; }
        .product-card { transition: transform .15s, box-shadow .15s; }
        .product-card:active { transform: scale(.97); }
        .product-card:hover  { box-shadow: 0 8px 24px rgba(0,0,0,.12); }
        .type-card { transition: transform .12s ease, box-shadow .15s ease; }
        .type-card:active { transform: scale(.97); }
        .type-card:hover  { box-shadow: 0 6px 20px rgba(0,0,0,.1); }
        @media print { body { display:none; } }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" style="font-family:'Segoe UI',system-ui,sans-serif;">

<!-- ═══ LANDING SCREEN ══════════════════════════════════════════════════════ -->
<div id="landing-screen">

    <!-- Gradient hero -->
    <div class="relative overflow-hidden" style="background:<?= $gradient ?>; min-height:230px;">
        <div class="absolute -top-14 -right-14 w-52 h-52 rounded-full bg-white/10 pointer-events-none"></div>
        <div class="absolute bottom-0 -left-10 w-40 h-40 rounded-full bg-black/10 pointer-events-none"></div>

        <div class="relative z-10 max-w-sm mx-auto px-6 pt-12 pb-20 flex flex-col items-center text-center gap-3">
            <?php if ($logoSrc): ?>
            <img src="<?= $logoSrc ?>" alt="logo"
                 class="w-20 h-20 rounded-full object-cover border-4 border-white/40 shadow-2xl flex-shrink-0">
            <?php else: ?>
            <div class="w-20 h-20 rounded-full bg-white/20 border-4 border-white/30 shadow-2xl flex items-center justify-center flex-shrink-0">
                <span class="text-white font-black text-3xl"><?= mb_substr($company['name'] ?? 'M', 0, 1) ?></span>
            </div>
            <?php endif; ?>
            <div>
                <h1 class="text-white font-black text-2xl leading-tight drop-shadow"><?= htmlspecialchars($company['name'] ?? 'Menú') ?></h1>
                <p class="text-white/70 text-sm mt-1">Haz tu pedido aquí</p>
            </div>
        </div>
    </div>

    <!-- Cards section — overlaps gradient with white rounded cap -->
    <div class="relative z-20 -mt-10 bg-gray-50 rounded-t-3xl max-w-lg mx-auto w-full px-4 pt-7 pb-8">
        <p class="text-center text-[11px] font-black text-gray-400 uppercase tracking-widest mb-6">
            ¿Cómo deseas tu pedido?
        </p>
        <div class="space-y-4">

            <!-- En Tienda -->
            <button onclick="enterCatalog('DIRECT')"
                    class="type-card w-full bg-white rounded-2xl shadow-sm border border-gray-100 px-5 py-6 flex items-center gap-5 anim-slideup"
                    style="animation-delay:.05s">
                <div class="w-20 h-20 rounded-3xl bg-emerald-100 flex items-center justify-center flex-shrink-0 text-5xl">🏪</div>
                <div class="flex-grow text-left">
                    <div class="font-black text-gray-800 text-xl leading-tight">En Tienda</div>
                    <div class="text-sm text-gray-400 mt-1">Recoge tu pedido en el local</div>
                </div>
                <svg class="w-6 h-6 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </button>

            <!-- Delivery -->
            <button onclick="enterCatalog('DELIVERY')"
                    class="type-card w-full bg-white rounded-2xl shadow-sm border border-gray-100 px-5 py-6 flex items-center gap-5 anim-slideup"
                    style="animation-delay:.15s">
                <div class="w-20 h-20 rounded-3xl bg-orange-100 flex items-center justify-center flex-shrink-0 text-5xl">🛵</div>
                <div class="flex-grow text-left">
                    <div class="font-black text-gray-800 text-xl leading-tight">Delivery</div>
                    <div class="text-sm text-gray-400 mt-1">Te lo llevamos a domicilio</div>
                </div>
                <svg class="w-6 h-6 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </button>

            <!-- En Mesa -->
            <button onclick="enterCatalog('DINE_IN')"
                    class="type-card w-full bg-white rounded-2xl shadow-sm border border-gray-100 px-5 py-6 flex items-center gap-5 anim-slideup"
                    style="animation-delay:.25s">
                <div class="w-20 h-20 rounded-3xl bg-blue-100 flex items-center justify-center flex-shrink-0">
                    <svg class="w-10 h-10 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="4" rx="1.5" fill="currentColor" opacity="0.18"/>
                        <line x1="5" y1="10" x2="5" y2="20"/>
                        <line x1="19" y1="10" x2="19" y2="20"/>
                        <line x1="5" y1="17" x2="19" y2="17"/>
                    </svg>
                </div>
                <div class="flex-grow text-left">
                    <div class="font-black text-gray-800 text-xl leading-tight">En Mesa</div>
                    <div class="text-sm text-gray-400 mt-1">Pide desde tu mesa en el local</div>
                </div>
                <svg class="w-6 h-6 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </button>

        </div>

        <!-- PWA install button (always visible) -->
        <div id="pwa-install-wrap" class="mt-5 text-center">
            <button onclick="installPWA()"
                    class="inline-flex items-center gap-2 bg-white border border-gray-200 rounded-2xl px-5 py-3 text-sm font-bold text-gray-600 shadow-sm active:scale-95 transition-transform">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Instalar App
            </button>
        </div>

        <!-- iOS install hint (shown only on iOS) -->
        <p id="ios-install-hint" class="hidden text-center text-xs text-gray-400 mt-3 leading-relaxed px-2">
            En Safari: toca <strong>Compartir</strong> <span class="text-base">⎋</span> y luego <strong>"Añadir a pantalla de inicio"</strong>
        </p>

        <!-- Footer -->
        <p class="text-center text-[10px] text-gray-300 font-medium mt-8">
            © Bellugapp · Todos los derechos reservados
        </p>
    </div>
</div><!-- /#landing-screen -->

<!-- ═══ CATALOG VIEW (hidden until type selected) ═══════════════════════════ -->
<div id="catalog-view" class="hidden">

    <!-- Header -->
    <header class="sticky top-0 z-40 shadow-lg" style="background:<?= $gradient ?>;">
        <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <?php if ($logoSrc): ?>
                <img src="<?= $logoSrc ?>" alt="logo"
                     class="w-10 h-10 rounded-full object-cover border-2 border-white/40 flex-shrink-0">
                <?php else: ?>
                <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center flex-shrink-0 text-white font-black text-lg">
                    <?= mb_substr($company['name'] ?? 'M', 0, 1) ?>
                </div>
                <?php endif; ?>
                <div>
                    <h1 class="text-white font-black text-base leading-tight"><?= htmlspecialchars($company['name'] ?? 'Menú') ?></h1>
                    <p class="text-white/60 text-[10px]" id="catalog-type-label">Menú Digital</p>
                </div>
            </div>
            <button onclick="openCart()" class="relative p-2 bg-white/20 hover:bg-white/30 rounded-xl transition-colors">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/>
                </svg>
                <span id="header-badge" class="hidden absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-black rounded-full flex items-center justify-center">0</span>
            </button>
        </div>
    </header>

    <!-- Search -->
    <div class="max-w-4xl mx-auto px-4 pt-3 pb-1">
        <div class="relative">
            <svg class="absolute left-3 top-2.5 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" id="search-input" placeholder="Buscar producto..."
                   oninput="searchProducts(this.value)"
                   class="w-full pl-9 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-primary shadow-sm">
        </div>
    </div>

    <!-- Category tabs -->
    <div id="cat-tabs" class="flex gap-2 px-4 py-2 overflow-x-auto no-scrollbar max-w-4xl mx-auto sticky top-[60px] z-30 bg-gray-50 border-b border-gray-100"></div>

    <!-- Loading state -->
    <div id="loading" class="flex flex-col items-center justify-center py-24 text-gray-400">
        <svg class="w-10 h-10 animate-spin mb-3 text-primary" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
        <span class="text-sm">Cargando menú...</span>
    </div>

    <!-- Product grid -->
    <main id="product-grid" class="hidden max-w-4xl mx-auto px-4 py-4"></main>

    <!-- Empty state -->
    <div id="empty-state" class="hidden text-center py-16 text-gray-400">
        <svg class="w-14 h-14 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-sm font-medium">No hay productos en esta categoría</p>
    </div>

    <!-- Footer -->
    <footer class="py-6 px-4 text-center text-[11px] text-gray-300 font-medium border-t border-gray-100 mt-4 mb-20">
        © Bellugapp · Todos los derechos reservados
    </footer>

    <!-- FAB cart -->
    <button id="fab-cart" onclick="openCart()"
            class="hidden fixed bottom-6 right-5 z-50 bg-primary text-white rounded-2xl shadow-2xl px-5 py-3 flex items-center gap-2 font-bold text-sm active:scale-95 transition-transform">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/>
        </svg>
        <span>Ver carrito</span>
        <span id="fab-count" class="bg-white text-primary text-xs font-black rounded-full w-5 h-5 flex items-center justify-center">0</span>
    </button>

</div><!-- /#catalog-view -->

<!-- ═══ EXTRAS MODAL ════════════════════════════════════════════════════════ -->
<div id="extras-modal" class="hidden fixed inset-0 bg-black/60 z-[80] flex items-end md:items-center justify-center p-0 md:p-4"
     onclick="if(event.target===this) closeExtras()">
    <div class="bg-white w-full md:max-w-sm md:rounded-2xl rounded-t-2xl shadow-2xl overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between" style="background:linear-gradient(135deg,#fff7ed,#ffedd5)">
            <div>
                <h4 class="font-bold text-gray-800 text-base" id="extras-product-name">Extras</h4>
                <p class="text-xs text-gray-500">Personaliza tu pedido</p>
            </div>
            <button onclick="closeExtras()" class="p-1.5 text-gray-400 hover:text-gray-700 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-4 space-y-2 max-h-52 overflow-y-auto" id="extras-list"></div>
        <div class="p-4 border-t border-gray-100 space-y-3">
            <div>
                <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Nota (opcional)</label>
                <input id="extras-note" type="text" placeholder="Ej: sin cebolla, extra salsa..."
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary">
            </div>
            <button onclick="confirmExtras()"
                    class="w-full text-white font-bold py-3 rounded-xl text-sm transition-colors"
                    style="background:<?= $primary ?>">Agregar al Carrito</button>
        </div>
    </div>
</div>

<!-- ═══ CART MODAL ══════════════════════════════════════════════════════════ -->
<div id="cart-modal" class="hidden fixed inset-0 bg-black/60 z-[70] flex flex-col md:items-center md:justify-center"
     onclick="if(event.target===this) closeCart()">
    <div class="bg-white w-full h-full md:h-auto md:max-w-lg md:rounded-3xl md:max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">

        <!-- Cart header -->
        <div class="px-5 py-4 flex items-center justify-between flex-shrink-0" style="background:<?= $gradient ?>;">
            <div>
                <h3 class="text-white font-black text-lg">Tu Pedido</h3>
                <p class="text-white/70 text-xs" id="cart-subtitle">Revisa tu selección</p>
            </div>
            <button onclick="closeCart()" class="p-2 bg-white/20 hover:bg-white/30 rounded-xl text-white transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Order type selector -->
        <div class="px-4 py-3 border-b border-gray-100 flex-shrink-0">
            <p class="text-[10px] font-bold text-gray-400 uppercase mb-2">¿Cómo quieres tu pedido?</p>
            <div class="grid grid-cols-3 gap-2" id="type-selector">
                <button onclick="setType('DIRECT')" data-type="DIRECT"
                        class="type-btn flex flex-col items-center gap-1 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 transition-all">
                    <span class="text-xl">🏪</span><span>En Local</span>
                </button>
                <button onclick="setType('DELIVERY')" data-type="DELIVERY"
                        class="type-btn flex flex-col items-center gap-1 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 transition-all">
                    <span class="text-xl">🛵</span><span>Delivery</span>
                </button>
                <button onclick="setType('DINE_IN')" data-type="DINE_IN"
                        class="type-btn flex flex-col items-center gap-1 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 transition-all">
                    <svg class="w-6 h-6 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="7" width="20" height="3" rx="1" fill="currentColor" opacity="0.2"/>
                        <line x1="5" y1="10" x2="5" y2="18"/>
                        <line x1="19" y1="10" x2="19" y2="18"/>
                        <line x1="5" y1="16" x2="19" y2="16"/>
                    </svg>
                    <span>A Mesa</span>
                </button>
            </div>
        </div>

        <!-- ⚠️ Price warning — shown for DIRECT and DELIVERY only -->
        <div id="cart-price-warning"
             class="hidden mx-4 mt-3 flex-shrink-0 bg-gradient-to-r from-amber-50 to-orange-50 border-l-4 border-amber-400 rounded-r-2xl p-3 flex items-start gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0 text-xl leading-none">⚠️</div>
            <div>
                <p class="font-black text-amber-800 text-xs uppercase tracking-wide leading-tight">Precio referencial</p>
                <p class="text-xs text-amber-700 mt-0.5 leading-relaxed">El monto final puede incluir cargos por <strong>envase</strong> y/o <strong>delivery</strong>. El negocio confirmará el precio real.</p>
            </div>
        </div>

        <!-- Customer fields -->
        <div class="px-4 py-3 border-b border-gray-100 space-y-2 flex-shrink-0 mt-3">
            <input id="f-name" type="text" placeholder="Tu nombre *" required
                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary">
            <input id="f-phone" type="tel" placeholder="Teléfono (opcional)"
                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary">
            <input id="f-address" type="text" placeholder="📍 Dirección de entrega *"
                   class="hidden w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary">
        </div>

        <!-- Cart items -->
        <div class="flex-grow overflow-y-auto px-4 py-3" id="cart-items">
            <p class="text-center text-gray-400 text-sm py-6">Tu carrito está vacío</p>
        </div>

        <!-- Cart footer -->
        <div class="px-4 py-4 border-t border-gray-100 space-y-3 flex-shrink-0 bg-gray-50">
            <div class="flex justify-between items-center">
                <span class="font-bold text-gray-700">Total</span>
                <span class="font-black text-xl text-gray-900" id="cart-total">$0.00</span>
            </div>
            <div id="cart-error" class="hidden text-xs text-red-600 bg-red-50 border border-red-200 rounded-xl px-3 py-2 font-medium"></div>
            <button onclick="submitOrder()" id="send-btn"
                    class="w-full text-white font-black py-3.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2 text-sm disabled:opacity-50"
                    style="background:<?= $primary ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
                Enviar Pedido
            </button>
            <p class="text-center text-[10px] text-gray-400">Al enviar se abrirá WhatsApp para confirmar tu pedido</p>
        </div>
    </div>
</div>

<!-- ═══ TOAST ═══════════════════════════════════════════════════════════════ -->
<div id="toast" class="hidden fixed bottom-8 left-1/2 -translate-x-1/2 z-[90] bg-gray-900 text-white text-sm font-bold px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-2 max-w-xs text-center"></div>

<script>
var MENU     = { products: [], categories: [], extras: [], company: {}, nonce: '' };
var cart     = [];
var activeCat = 'ALL';
var orderType = '';
var TABLE_ID     = '<?= $tableId ?>';
var TABLE_NUMBER = '<?= $tableNumber ?>';
var AREA_NAME    = '<?= $areaName ?>';
var pendingItem  = null;
var _menuLoaded  = false;

// ── Bootstrap: skip landing for QR table links or preType ─────────────────
<?php if ($tableId): ?>
enterCatalog('DINE_IN');
<?php elseif ($preType): ?>
enterCatalog('<?= $preType ?>');
<?php endif; ?>

function enterCatalog(type) {
    orderType = type;
    document.getElementById('landing-screen').classList.add('hidden');
    document.getElementById('catalog-view').classList.remove('hidden');
    var labels = { DIRECT: 'En Tienda · Venta Directa', DELIVERY: 'Delivery a domicilio', DINE_IN: 'En Mesa · El mesero te asignará' };
    var lbl = document.getElementById('catalog-type-label');
    if (lbl) lbl.textContent = labels[type] || 'Menú Digital';
    if (!_menuLoaded) loadMenu();
}

// ── Load menu ──────────────────────────────────────────────────────────────
function loadMenu() {
    _menuLoaded = true;
    fetch('../actions/customer/menu_products.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            MENU = data;
            cart = [];
            buildCategoryTabs();
            renderGrid();
            document.getElementById('loading').classList.add('hidden');
            document.getElementById('product-grid').classList.remove('hidden');
            setType(orderType);
            if (TABLE_ID) {
                document.getElementById('cart-subtitle').textContent =
                    'Mesa ' + TABLE_NUMBER + (AREA_NAME ? ' · ' + AREA_NAME : '');
            }
        })
        .catch(function() {
            document.getElementById('loading').innerHTML =
                '<p class="text-red-400 text-sm font-medium text-center px-4">Error al cargar el menú. Recarga la página.</p>';
        });
}

// ── URL helper for relative image paths ───────────────────────────────────
function resolveUrl(u) {
    if (!u) return null;
    return (u.indexOf('http') === 0 || u.indexOf('//') === 0) ? u : '../' + u;
}

// ── Category tabs ──────────────────────────────────────────────────────────
function buildCategoryTabs() {
    var nav = document.getElementById('cat-tabs');
    nav.innerHTML = '';
    nav.appendChild(makeTab('ALL', 'Todos'));
    MENU.categories.forEach(function(cat) { nav.appendChild(makeTab(cat, cat)); });
}

function makeTab(val, label) {
    var btn = document.createElement('button');
    btn.className = 'whitespace-nowrap px-4 py-1.5 rounded-full text-xs font-bold transition-colors ' +
        (val === activeCat ? 'cat-active shadow-sm' : 'bg-white text-gray-600 border border-gray-200');
    btn.dataset.cat = val;
    btn.textContent = label;
    btn.onclick = function() { activeCat = val; buildCategoryTabs(); renderGrid(); };
    return btn;
}

// ── Render product grid ────────────────────────────────────────────────────
function renderGrid(query) {
    var grid  = document.getElementById('product-grid');
    var empty = document.getElementById('empty-state');
    grid.innerHTML = '';

    var q = (query || '').toLowerCase().trim();
    var filtered = MENU.products.filter(function(p) {
        var matchCat = activeCat === 'ALL' || p.category === activeCat;
        var matchQ   = !q || p.name.toLowerCase().indexOf(q) !== -1 || (p.description || '').toLowerCase().indexOf(q) !== -1;
        return matchCat && matchQ;
    });

    if (!filtered.length) {
        empty.classList.remove('hidden');
        grid.classList.add('hidden');
        return;
    }
    empty.classList.add('hidden');
    grid.classList.remove('hidden');

    var groups = {};
    filtered.forEach(function(p) {
        var cat = p.category || 'General';
        if (!groups[cat]) groups[cat] = [];
        groups[cat].push(p);
    });

    var showHeaders = activeCat === 'ALL' && !q;
    var gi = 0;
    Object.keys(groups).forEach(function(cat) {
        if (showHeaders) {
            var h = document.createElement('div');
            h.className = 'text-xs font-black text-gray-400 uppercase tracking-wider mb-2 ' + (gi > 0 ? 'mt-6' : '');
            h.textContent = cat;
            grid.appendChild(h);
            gi++;
        }
        var row = document.createElement('div');
        row.className = 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 mb-1';
        groups[cat].forEach(function(p) { row.appendChild(buildCard(p)); });
        grid.appendChild(row);
    });
}

function searchProducts(q) { renderGrid(q); }

// ── Product card ───────────────────────────────────────────────────────────
function buildCard(p) {
    var card = document.createElement('div');
    card.className = 'product-card bg-white rounded-2xl overflow-hidden border border-gray-100 anim-fadeup cursor-pointer select-none';
    card.onclick = function() { addToCart(p); };

    var imgArea = document.createElement('div');
    imgArea.className = 'relative w-full aspect-square overflow-hidden bg-gradient-to-br from-orange-100 to-amber-50';

    var imgSrc = resolveUrl(p.image_url);
    if (imgSrc) {
        var img = document.createElement('img');
        img.src = imgSrc;
        img.alt = p.name;
        img.className = 'w-full h-full object-cover';
        img.onerror = function() { this.style.display = 'none'; };
        imgArea.appendChild(img);
    } else {
        var placeholder = document.createElement('div');
        placeholder.className = 'w-full h-full flex items-center justify-center text-4xl font-black text-orange-200 select-none';
        placeholder.textContent = (p.name || '?').charAt(0).toUpperCase();
        imgArea.appendChild(placeholder);
    }

    if (p.category) {
        var badge = document.createElement('div');
        badge.className = 'absolute top-2 left-2 text-[9px] font-black px-1.5 py-0.5 rounded-full bg-black/40 text-white backdrop-blur-sm';
        badge.textContent = p.category;
        imgArea.appendChild(badge);
    }

    var addBtn = document.createElement('div');
    addBtn.className = 'absolute bottom-2 right-2 w-8 h-8 rounded-full text-white flex items-center justify-center shadow-lg text-xl font-black';
    addBtn.style.background = '<?= $primary ?>';
    addBtn.innerHTML = '+';
    imgArea.appendChild(addBtn);
    card.appendChild(imgArea);

    var info = document.createElement('div');
    info.className = 'p-2.5';

    var name = document.createElement('div');
    name.className = 'font-bold text-sm text-gray-800 truncate';
    name.textContent = p.name;
    info.appendChild(name);

    if (p.description) {
        var desc = document.createElement('div');
        desc.className = 'text-xs text-gray-400 line-clamp-2 mt-0.5 leading-tight';
        desc.textContent = p.description;
        info.appendChild(desc);
    }

    var price = document.createElement('div');
    price.className = 'font-black text-sm mt-1.5';
    price.style.color = '<?= $primary ?>';
    price.textContent = '$' + parseFloat(p.price).toFixed(2);
    info.appendChild(price);

    card.appendChild(info);
    return card;
}

// ── Add to cart ────────────────────────────────────────────────────────────
function addToCart(p) {
    if (p.allow_extras && MENU.extras.length > 0) {
        pendingItem = Object.assign({}, p, { qty: 1, notes: '', extras: [] });
        showExtrasModal(p);
    } else {
        cart.push(Object.assign({}, p, { qty: 1, notes: '', extras: [] }));
        updateBadge();
        showMiniToast(p.name + ' agregado');
    }
}

function showExtrasModal(p) {
    document.getElementById('extras-product-name').textContent = p.name;
    document.getElementById('extras-note').value = '';
    var html = '';
    MENU.extras.forEach(function(e, i) {
        html += '<label class="flex items-center gap-3 p-2.5 rounded-xl border border-gray-100 hover:bg-orange-50 cursor-pointer transition-colors">' +
            '<input type="checkbox" class="extra-chk w-4 h-4 rounded accent-primary" data-i="' + i + '" data-id="' + e.id + '" data-name="' + escHtml(e.name) + '" data-price="' + e.price + '">' +
            '<span class="flex-grow text-sm text-gray-700">' + escHtml(e.name) + '</span>' +
            '<span class="text-xs font-mono font-bold" style="color:<?= $primary ?>">+$' + parseFloat(e.price).toFixed(2) + '</span>' +
            '</label>';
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
    pendingItem.notes  = document.getElementById('extras-note').value.trim();
    pendingItem.extras = [];
    document.querySelectorAll('.extra-chk:checked').forEach(function(ch) {
        pendingItem.extras.push({ id: ch.dataset.id, name: ch.dataset.name, price: parseFloat(ch.dataset.price) });
    });
    cart.push(pendingItem);
    pendingItem = null;
    closeExtras();
    updateBadge();
    showMiniToast('Producto agregado');
}

// ── Cart ───────────────────────────────────────────────────────────────────
function openCart() {
    renderCartItems();
    document.getElementById('cart-modal').classList.remove('hidden');
    setType(orderType);
}

function closeCart() {
    document.getElementById('cart-modal').classList.add('hidden');
}

function setType(t) {
    orderType = t;
    document.querySelectorAll('.type-btn').forEach(function(b) {
        var active = b.dataset.type === t;
        b.classList.toggle('border-primary', active);
        b.style.background = active ? '<?= $primary ?>22' : '';
        b.style.color      = active ? '<?= $primary ?>'   : '';
    });
    document.getElementById('f-address').classList.toggle('hidden', t !== 'DELIVERY');
    var sub = TABLE_NUMBER
        ? 'Mesa ' + TABLE_NUMBER + (AREA_NAME ? ' · ' + AREA_NAME : '')
        : ({ DIRECT: 'En Local · Sin mesa', DELIVERY: 'Delivery a domicilio', DINE_IN: 'A una mesa del restaurante' })[t];
    document.getElementById('cart-subtitle').textContent = sub;
    if (TABLE_ID) {
        document.getElementById('type-selector').style.opacity = '0.4';
        document.getElementById('type-selector').style.pointerEvents = 'none';
    }
    // Show warning for in-store and delivery; hide for dine-in
    var warning = document.getElementById('cart-price-warning');
    if (warning) warning.classList.toggle('hidden', t === 'DINE_IN');
}

function updateBadge() {
    var n = cart.reduce(function(s, i) { return s + i.qty; }, 0);
    var fab = document.getElementById('fab-cart');
    var hb  = document.getElementById('header-badge');
    var fc  = document.getElementById('fab-count');
    if (n > 0) { fab.classList.remove('hidden'); fab.style.display = 'flex'; } else { fab.classList.add('hidden'); }
    hb.textContent = n;
    hb.classList.toggle('hidden', n === 0);
    fc.textContent = n;
}

function changeQty(idx, d) {
    cart[idx].qty += d;
    if (cart[idx].qty <= 0) cart.splice(idx, 1);
    renderCartItems();
    updateBadge();
}

function renderCartItems() {
    var body  = document.getElementById('cart-items');
    var total = document.getElementById('cart-total');
    if (!cart.length) {
        body.innerHTML = '<p class="text-center text-gray-400 text-sm py-6">Tu carrito está vacío</p>';
        total.textContent = '$0.00';
        return;
    }
    var sum = 0, html = '';
    cart.forEach(function(item, idx) {
        var extT = (item.extras || []).reduce(function(s, e) { return s + e.price; }, 0);
        var line = (item.price + extT) * item.qty;
        sum += line;
        html += '<div class="py-2.5 border-b border-gray-100 last:border-0">' +
            '<div class="flex items-start justify-between gap-2">' +
            '<div class="flex-grow min-w-0">' +
            '<div class="font-bold text-sm text-gray-800 truncate">' + escHtml(item.name) + '</div>' +
            '<div class="text-xs text-gray-400">$' + item.price.toFixed(2) + ' c/u</div>' +
            (item.extras && item.extras.length ? '<div class="text-[10px] text-orange-500 mt-0.5">+ ' + item.extras.map(function(e) { return escHtml(e.name); }).join(', ') + '</div>' : '') +
            (item.notes ? '<div class="text-[10px] text-gray-400 italic">📝 ' + escHtml(item.notes) + '</div>' : '') +
            '</div>' +
            '<div class="flex items-center gap-1 flex-shrink-0 mt-0.5">' +
            '<button onclick="changeQty(' + idx + ',-1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">−</button>' +
            '<span class="w-6 text-center font-bold text-sm">' + item.qty + '</span>' +
            '<button onclick="changeQty(' + idx + ',1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-sm">+</button>' +
            '<span class="w-14 text-right font-mono font-bold text-sm">$' + line.toFixed(2) + '</span>' +
            '</div></div></div>';
    });
    body.innerHTML = html;
    total.textContent = '$' + sum.toFixed(2);
}

// ── Submit order ───────────────────────────────────────────────────────────
function submitOrder() {
    var name  = document.getElementById('f-name').value.trim();
    var phone = document.getElementById('f-phone').value.trim();
    var addr  = document.getElementById('f-address').value.trim();
    var errEl = document.getElementById('cart-error');

    if (!cart.length) { showCartError('Agrega al menos un producto.'); return; }
    if (!name)        { showCartError('Ingresa tu nombre.'); document.getElementById('f-name').focus(); return; }
    if (orderType === 'DELIVERY' && !addr) { showCartError('Ingresa la dirección de entrega.'); document.getElementById('f-address').focus(); return; }

    errEl.classList.add('hidden');
    var btn = document.getElementById('send-btn');
    btn.disabled = true;
    btn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg> Enviando...';

    var payload = {
        nonce: MENU.nonce,
        type: orderType,
        customer_name: name,
        customer_phone: phone,
        delivery_address: addr,
        table_id: TABLE_ID,
        table_number: TABLE_NUMBER,
        area_name: AREA_NAME,
        items: cart.map(function(i) {
            return {
                id: i.id, name: i.name, price: i.price, qty: i.qty,
                notes: i.notes || '',
                extras: (i.extras || []).map(function(e) { return { id: e.id, name: e.name, price: e.price }; })
            };
        })
    };

    fetch('../actions/customer/order_submit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.error) {
            showCartError(data.error);
            btn.disabled = false;
            btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg> Enviar Pedido';
            return;
        }

        MENU.nonce = data.new_nonce;

        if (data.whatsapp) {
            var msg   = buildWAMessage(name, phone, addr, data.order_id, data.total);
            var waUrl = 'https://wa.me/' + data.whatsapp + '?text=' + encodeURIComponent(msg);
            window.open(waUrl, '_blank');
        }

        cart = [];
        closeCart();
        updateBadge();
        document.getElementById('f-name').value    = '';
        document.getElementById('f-phone').value   = '';
        document.getElementById('f-address').value = '';
        btn.disabled = false;
        btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg> Enviar Pedido';

        showToast('✅ Pedido enviado. Te contactaremos para confirmar.');
    })
    .catch(function() {
        showCartError('Error de red. Verifica tu conexión.');
        btn.disabled = false;
        btn.innerHTML = 'Enviar Pedido';
    });
}

function buildWAMessage(name, phone, addr, orderId, total) {
    var typeLabels = { DIRECT: 'En Local', DELIVERY: 'Delivery', DINE_IN: 'A Mesa' };
    var msg = '*Nuevo Pedido - ' + (typeLabels[orderType] || orderType) + '*\n';
    msg += 'Cliente: ' + name + '\n';
    if (phone)        msg += 'Teléfono: ' + phone + '\n';
    if (addr)         msg += 'Dirección: ' + addr + '\n';
    if (TABLE_NUMBER) msg += 'Mesa: ' + TABLE_NUMBER + (AREA_NAME ? ' (' + AREA_NAME + ')' : '') + '\n';
    msg += '\n*Ítems:*\n';
    cart.forEach(function(i) {
        msg += i.qty + 'x ' + i.name + ' $' + i.price.toFixed(2);
        if (i.extras && i.extras.length) msg += '\n  + ' + i.extras.map(function(e) { return e.name + ' (+$' + e.price.toFixed(2) + ')'; }).join(', ');
        if (i.notes) msg += '\n  📝 ' + i.notes;
        msg += '\n';
    });
    msg += '\n*Total: $' + parseFloat(total).toFixed(2) + '*';
    msg += '\nPedido #' + String(orderId).slice(-6).toUpperCase();
    return msg;
}

// ── Utils ──────────────────────────────────────────────────────────────────
function showCartError(msg) {
    var el = document.getElementById('cart-error');
    el.textContent = msg;
    el.classList.remove('hidden');
}

function showMiniToast(msg) {
    var t = document.getElementById('toast');
    t.innerHTML = '✓ ' + escHtml(msg);
    t.classList.remove('hidden', 'anim-toast-out');
    t.classList.add('flex', 'anim-toast-in');
    setTimeout(function() {
        t.classList.add('anim-toast-out');
        setTimeout(function() { t.classList.add('hidden'); t.classList.remove('flex', 'anim-toast-in', 'anim-toast-out'); }, 400);
    }, 1800);
}

function showToast(msg) {
    var t = document.getElementById('toast');
    t.innerHTML = msg;
    t.classList.remove('hidden', 'anim-toast-out');
    t.classList.add('flex', 'anim-toast-in');
    setTimeout(function() {
        t.classList.add('anim-toast-out');
        setTimeout(function() { t.classList.add('hidden'); t.classList.remove('flex', 'anim-toast-in', 'anim-toast-out'); }, 400);
    }, 4000);
}

function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── PWA ────────────────────────────────────────────────────────────────────
var _pwaPrompt = null;
var _isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;

// Show iOS hint if on Safari/iOS
if (_isIOS) {
    var _iosHint = document.getElementById('ios-install-hint');
    if (_iosHint) _iosHint.classList.remove('hidden');
}

window.addEventListener('beforeinstallprompt', function(e) {
    e.preventDefault();
    _pwaPrompt = e;
});

// Hide install button after app is installed
window.addEventListener('appinstalled', function() {
    var w = document.getElementById('pwa-install-wrap');
    var h = document.getElementById('ios-install-hint');
    if (w) w.classList.add('hidden');
    if (h) h.classList.add('hidden');
});

function installPWA() {
    if (_pwaPrompt) {
        _pwaPrompt.prompt();
        _pwaPrompt.userChoice.then(function(r) {
            if (r.outcome === 'accepted') {
                var w = document.getElementById('pwa-install-wrap');
                if (w) w.classList.add('hidden');
            }
            _pwaPrompt = null;
        });
    } else if (_isIOS) {
        // Scroll hint into view on iOS
        var h = document.getElementById('ios-install-hint');
        if (h) { h.classList.remove('hidden'); h.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    } else {
        showMiniToast('Abre este menú en Chrome o Edge para instalar la app');
    }
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('./sw.js').catch(function() {});
}
</script>
</body>
</html>
