<?php
require_once 'middleware.php';
require_once '../database.php';
require_once '../config.php';
require_once '../license.php';
requireAuth(); // Must be logged in

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$role = $_SESSION['user_role'];
$name = $_SESSION['user_name'];

$licenseInfo = getLicenseInfo();
$hasActiveLicense = ($licenseInfo['valid'] === true);
$hasFullPlan      = $hasActiveLicense
                 && in_array($licenseInfo['plan'], ['full', 'trial']);

$pdo = getDB();
$company = $pdo->query("SELECT * FROM company_info LIMIT 1")->fetch() ?: ['name' => 'Bellugapp Pro', 'logo_url' => null];

// Helper for dynamic HTMX loading path
$initialModule = 'actions/admin/home.php';
if ($role === 'CASHIER') $initialModule = $hasActiveLicense ? 'actions/cashier/home.php'  : 'actions/license_required.php';
if ($role === 'WAITER')  $initialModule = $hasFullPlan      ? 'actions/waiter/home.php'   : 'actions/license_required.php';
if ($role === 'KITCHEN') $initialModule = $hasFullPlan      ? 'actions/kitchen/home.php'  : 'actions/license_required.php';
?>
<main id="app-content" class="flex-grow flex h-full w-full bg-bgMain animate-fade-in relative text-gray-800">
    
    <!-- DESKTOP SIDEBAR (Hidden on mobile) -->
    <aside class="w-64 bg-white shadow-xl flex flex-col z-20 border-r border-gray-100 hidden md:flex">
        <div class="h-16 flex items-center px-4 border-b border-gray-100 bg-primary text-white gap-3 overflow-hidden">
            <?php if ($company['logo_url']): ?>
                <img src="./<?= htmlspecialchars($company['logo_url']) ?>" class="h-9 w-9 object-contain rounded-xl flex-shrink-0 bg-white/10 p-0.5" alt="Logo">
            <?php endif; ?>
            <span class="font-bold tracking-tight truncate text-base leading-tight"><?= htmlspecialchars($company['name']) ?></span>
        </div>
        
        <nav class="flex-grow py-4 px-3 flex flex-col gap-1 overflow-y-auto" hx-target="#dashboard-content" hx-swap="innerHTML">
            
            <?php if ($role === 'ADMIN'): ?>
            <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 mt-2 px-3">Administración</div>
            
            <button hx-get="actions/admin/home.php" class="flex items-center px-3 py-2.5 bg-primary/10 text-primary rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Indicadores
            </button>
            <button hx-get="actions/admin/products.php" class="flex items-center px-3 py-2.5 text-gray-600 hover:bg-gray-50 rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                Productos
            </button>
            <?php if ($hasFullPlan): ?>
            <button hx-get="actions/admin/areas.php" class="flex items-center px-3 py-2.5 text-gray-600 hover:bg-gray-50 rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Zonas y Mesas
            </button>
            <?php endif; ?>
            <button hx-get="actions/admin/users.php" class="flex items-center px-3 py-2.5 text-gray-600 hover:bg-gray-50 rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 14l9-5-9-5-9 5 9 5z"></path><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6"></path></svg>
                Personal
            </button>
            <button hx-get="actions/admin/currencies.php" class="flex items-center px-3 py-2.5 text-gray-600 hover:bg-gray-50 rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Divisas
            </button>
            <button hx-get="actions/admin/settings.php" class="flex items-center px-3 py-2.5 text-gray-600 hover:bg-gray-50 rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Configuración
            </button>
            <?php endif; ?>

            <?php if (($role === 'CASHIER' || $role === 'ADMIN') && $hasActiveLicense): ?>
            <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 mt-4 px-3">Punto de Venta</div>
            
            <button hx-get="actions/cashier/home.php" class="flex items-center px-3 py-2.5 <?= $role === 'CASHIER' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50' ?> rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                Caja
            </button>
            <button hx-get="actions/cashier/pos.php" class="flex items-center px-3 py-2.5 text-gray-600 hover:bg-gray-50 rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Nueva Orden
            </button>
            <button hx-get="actions/cashier/history.php" class="flex items-center px-3 py-2.5 text-gray-600 hover:bg-gray-50 rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Historial
            </button>
            <?php endif; ?>

            <?php if ($role === 'WAITER' || ($role === 'ADMIN' && $hasFullPlan)): ?>
            <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 mt-4 px-3">Mesero</div>
            <button hx-get="actions/waiter/home.php" class="flex items-center px-3 py-2.5 <?= $role === 'WAITER' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50' ?> rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18M5 18l-2 3m16-3l2 3M5 6l-2-3m16 3l2-3"></path></svg>
                Salón
            </button>
            <?php endif; ?>

            <?php if ($role === 'KITCHEN' || ($role === 'ADMIN' && $hasFullPlan)): ?>
            <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 mt-4 px-3">Cocina</div>
            <button hx-get="actions/kitchen/home.php" class="flex items-center px-3 py-2.5 <?= $role === 'KITCHEN' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50' ?> rounded-xl font-medium w-full text-left transition-colors">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                Preparación
            </button>
            <?php endif; ?>
        </nav>
        
        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center font-bold text-gray-500">
                    <?= substr(htmlspecialchars($name), 0, 1) ?>
                </div>
                <div>
                    <div class="font-semibold text-sm leading-tight text-gray-800"><?= htmlspecialchars($name) ?></div>
                    <div class="text-xs text-gray-400 font-medium"><?= htmlspecialchars($role) ?></div>
                </div>
            </div>
            <a href="actions/login/logout.php" class="text-red-500 hover:text-red-700 p-2 rounded-lg hover:bg-red-50 transition-colors" title="Cerrar Sesión">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            </a>
        </div>
    </aside>
    
    <!-- MOBILE TOP BAR (hidden on desktop) -->
    <div class="md:hidden fixed top-0 left-0 right-0 h-12 bg-white border-b border-gray-100 shadow-sm flex items-center px-4 gap-2.5 z-40">
        <?php if ($company['logo_url']): ?>
            <img src="./<?= htmlspecialchars($company['logo_url']) ?>" class="h-7 w-7 object-contain rounded-lg flex-shrink-0" alt="Logo">
        <?php endif; ?>
        <div class="flex flex-col min-w-0">
            <span class="font-bold text-gray-800 text-sm leading-tight truncate"><?= htmlspecialchars($company['name']) ?></span>
            <span class="text-[10px] text-gray-400 font-medium leading-tight truncate"><?= htmlspecialchars($name) ?></span>
        </div>
    </div>

    <!-- MAIN CONTENT AREA (Dynamically replaced by HTMX) -->
    <div class="flex-grow flex flex-col overflow-hidden pb-16 md:pb-0 pt-12 md:pt-0 relative z-10 w-full" id="dashboard-wrapper">
        
        <!-- TARGET PARA EXTRACCIÓN HTMX -->
        <div id="dashboard-content" class="flex-grow flex flex-col w-full h-full overflow-y-auto bg-bgMain" hx-get="<?= $initialModule ?>" hx-trigger="load">
            <!-- Initial Spinner -->
            <div class="flex-grow flex items-center justify-center w-full h-full">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary"></div>
            </div>
        </div>
        
    </div>
    
    <!-- MOBILE BOTTOM NAVIGATION "INSTAGRAM STYLE" -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 h-16 bg-white shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] border-t border-gray-100 flex items-center justify-around z-50 px-2" hx-target="#dashboard-content" hx-swap="innerHTML">
        <?php if ($role === 'ADMIN'): ?>
        
        <button hx-get="actions/admin/home.php" class="flex flex-col items-center justify-center w-full h-full text-gray-400 hover:text-primary focus:text-primary active-tab-color transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Inicio</span>
        </button>

        <button hx-get="actions/admin/products.php" class="flex flex-col items-center justify-center w-full h-full text-gray-400 hover:text-primary focus:text-primary transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Menú</span>
        </button>

        <?php if ($hasFullPlan): ?>
        <button hx-get="actions/admin/areas.php" class="flex flex-col items-center justify-center w-full h-full text-gray-400 hover:text-primary focus:text-primary transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Zonas</span>
        </button>
        <?php endif; ?>

        <button hx-get="actions/admin/settings.php" class="flex flex-col items-center justify-center w-full h-full text-gray-400 hover:text-primary focus:text-primary transition-colors relative">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Config</span>
        </button>

        <a href="actions/login/logout.php" class="flex flex-col items-center justify-center w-full h-full text-red-400 hover:text-red-500 transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            <span class="text-[10px] font-medium tracking-wide text-red-500">Salir</span>
        </a>
        
        <?php endif; ?>

        <?php if ($role === 'CASHIER' && $hasActiveLicense): ?>
        <button hx-get="actions/cashier/home.php" class="flex flex-col items-center justify-center w-full h-full text-gray-400 hover:text-primary focus:text-primary active-tab-color transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 22V12h6v10"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Caja</span>
        </button>

        <button hx-get="actions/cashier/history.php" class="flex flex-col items-center justify-center w-full h-full text-gray-400 hover:text-primary focus:text-primary transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Historial</span>
        </button>

        <a href="actions/login/logout.php" class="flex flex-col items-center justify-center w-full h-full text-red-400 hover:text-red-500 transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            <span class="text-[10px] font-medium tracking-wide text-red-500">Salir</span>
        </a>
        <?php endif; ?>

        <?php if ($role === 'CASHIER' && !$hasActiveLicense): ?>
        <a href="actions/login/logout.php" class="flex flex-col items-center justify-center w-full h-full text-red-400 hover:text-red-500 transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            <span class="text-[10px] font-medium tracking-wide text-red-500">Salir</span>
        </a>
        <?php endif; ?>

        <?php if ($role === 'WAITER'): ?>
        <button hx-get="actions/waiter/home.php" class="flex flex-col items-center justify-center w-full h-full text-primary focus:text-primary transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M3 14h18M5 18l-2 3m16-3l2 3M5 6l-2-3m16 3l2-3"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Salón</span>
        </button>
        <a href="actions/login/logout.php" class="flex flex-col items-center justify-center w-full h-full text-red-400 hover:text-red-500 transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            <span class="text-[10px] font-medium tracking-wide text-red-500">Salir</span>
        </a>
        <?php endif; ?>

        <?php if ($role === 'KITCHEN'): ?>
        <button hx-get="actions/kitchen/home.php" class="flex flex-col items-center justify-center w-full h-full text-primary focus:text-primary transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            <span class="text-[10px] font-medium tracking-wide">Cocina</span>
        </button>
        <a href="actions/login/logout.php" class="flex flex-col items-center justify-center w-full h-full text-red-400 hover:text-red-500 transition-colors">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            <span class="text-[10px] font-medium tracking-wide text-red-500">Salir</span>
        </a>
        <?php endif; ?>
    </nav>
    
    <style>
        .animate-fade-in { animation: fadeIn 0.3s ease-out forwards; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        /* Add visual indicator for focused bottom tab */
        nav button:focus { color: var(--color-primary); }
    </style>
    <script>
        // GLOBAL BACKGROUND POLLING
        // Runs independently of HTMX module swaps to ensure timers are never destroyed.

        window._csrfToken = <?= json_encode($_SESSION['csrf_token']) ?>;

        document.body.addEventListener('htmx:configRequest', function(evt) {
            if (evt.detail.verb !== 'get') {
                evt.detail.headers['X-CSRF-Token'] = window._csrfToken;
            }
        });

        document.body.addEventListener('htmx:responseError', function(evt) {
            var target = evt.detail.target;
            var body   = evt.detail.xhr && evt.detail.xhr.responseText;
            if (target && body) target.innerHTML = body;
        });

        function escHtml(s) {
            if (!s) return '';
            return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
        }

        window._TYPE_LABELS = {DINE_IN:'Mesa', DIRECT:'Directa', DELIVERY:'Delivery'};
        window._TYPE_COLORS = {DINE_IN:'bg-blue-100 text-blue-700', DIRECT:'bg-emerald-100 text-emerald-700', DELIVERY:'bg-purple-100 text-purple-700'};

        // Web Audio bell — no file needed, unlocked on first user interaction
        window._audioCtx = null;
        document.addEventListener('click', function() {
            if (!window._audioCtx) {
                window._audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            } else if (window._audioCtx.state === 'suspended') {
                window._audioCtx.resume();
            }
        });

        function _playWaiterBell() {
            try {
                if (!window._audioCtx) window._audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const ctx = window._audioCtx;
                if (ctx.state === 'suspended') ctx.resume();
                // Double ding-dong: brighter and more urgent than kitchen
                [[1175, 0, 0.4], [880, 0.22, 0.35], [1175, 0.55, 0.3], [880, 0.77, 0.25]].forEach(([freq, delay, vol]) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(vol, ctx.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + delay + 0.5);
                    osc.start(ctx.currentTime + delay);
                    osc.stop(ctx.currentTime + delay + 0.5);
                });
            } catch(e) {}
        }

        function _playKitchenBell() {
            try {
                if (!window._audioCtx) window._audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const ctx = window._audioCtx;
                if (ctx.state === 'suspended') ctx.resume();
                // Three-tone chime: base + overtone + echo
                [[880, 0, 0.35], [1100, 0.06, 0.25], [880, 0.28, 0.2]].forEach(([freq, delay, vol]) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(vol, ctx.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + delay + 1.4);
                    osc.start(ctx.currentTime + delay);
                    osc.stop(ctx.currentTime + delay + 1.4);
                });
            } catch(e) {}
        }

        function _playCustomerBell() {
            try {
                if (!window._audioCtx) window._audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const ctx = window._audioCtx;
                if (ctx.state === 'suspended') ctx.resume();
                // Soft two-pulse tone — distinct from kitchen (880) and waiter (1175) bells
                [[660, 0, 0.28], [880, 0.18, 0.22], [660, 0.48, 0.18], [880, 0.66, 0.15]].forEach(([freq, delay, vol]) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(vol, ctx.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + delay + 0.7);
                    osc.start(ctx.currentTime + delay);
                    osc.stop(ctx.currentTime + delay + 0.7);
                });
            } catch(e) {}
        }

        function _updatePendingCustomerBadge(count) {
            const wrap = document.getElementById('pending-customer-btn');
            const badge = document.getElementById('pending-customer-badge');
            if (!wrap) return;
            if (count > 0) {
                wrap.classList.remove('hidden');
                if (badge) badge.textContent = count;
            } else {
                wrap.classList.add('hidden');
            }
        }

        function _updatePendingDineInBadge(count) {
            const wrap = document.getElementById('pending-dinin-btn');
            const badge = document.getElementById('pending-dinin-badge');
            if (!wrap) return;
            if (count > 0) {
                wrap.classList.remove('hidden');
                if (badge) badge.textContent = count;
            } else {
                wrap.classList.add('hidden');
            }
        }

        function globalPollCashierOrders() {
            const container = document.querySelector('#cashier-module .space-y-3');
            if (!container) return; // Only run if cashier module is active

            fetch('actions/cashier/check_orders.php?_t=' + Date.now(), {credentials: 'same-origin'})
                .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(data => {
                    const serverOrders = data.orders;
                    const existingIds = new Set();
                    container.querySelectorAll('.order-card').forEach(card => existingIds.add(card.dataset.orderId));
                    const serverIds = new Set(serverOrders.map(o => String(o.id)));

                    let totalReady = 0;

                    // 1. Update existing cards (total + status + ready badge)
                    serverOrders.forEach(o => {
                        const readyCount = parseInt(o.ready_count || 0);
                        totalReady += readyCount;

                        const card = container.querySelector('[data-order-id="' + o.id + '"]');
                        if (!card) return;
                        const totalEl = card.querySelector('.order-total');
                        const newTotal = parseFloat(o.calc_total || o.total || 0);
                        if (totalEl) {
                            const formatted = '$' + newTotal.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
                            if (totalEl.textContent !== formatted) {
                                totalEl.textContent = formatted;
                                totalEl.style.transition = 'color 0.4s';
                                totalEl.style.color = '#10b981';
                                setTimeout(() => { totalEl.style.color = ''; }, 800);
                            }
                        }
                        if (o.status === 'CANCELLED' && card.dataset.orderStatus !== 'CANCELLED') {
                            card.classList.add('opacity-50');
                            card.dataset.orderStatus = 'CANCELLED';
                        }

                        // Sync ready badge on existing card
                        card.dataset.readyCount = readyCount;
                        const badge = card.querySelector('.card-ready-badge');
                        if (badge) {
                            const num = badge.querySelector('.card-ready-num');
                            if (num) num.textContent = readyCount;
                            badge.classList.toggle('hidden', readyCount === 0);
                        }

                        // Detect table transfer (DINE_IN only)
                        if (o.type === 'DINE_IN') {
                            const prevTable = card.dataset.tableName ?? '';
                            const prevArea  = card.dataset.areaName  ?? '';
                            if (prevTable !== (o.table_name || '') || prevArea !== (o.area_name || '')) {
                                const titleEl = card.querySelector('.order-title');
                                if (titleEl) titleEl.textContent = 'Mesa ' + (o.table_name || '?') + ' — ' + (o.area_name || '');
                                const iconEl = card.querySelector('.w-12.h-12');
                                if (iconEl) iconEl.innerHTML = `<div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold">${escHtml(o.table_name) || '#'}</div>`;
                                card.dataset.tableName = o.table_name || '';
                                card.dataset.areaName  = o.area_name  || '';
                                const sp = [o.table_name||'', o.area_name||'', o.customer_name||'', o.customer_phone||'', o.customer_doc||'', o.waiter_name||''];
                                card.dataset.searchText = sp.filter(Boolean).join(' ').toLowerCase().trim();
                            }
                        }
                    });

                    // 2. Remove cards
                    container.querySelectorAll('.order-card').forEach(card => {
                        if (!serverIds.has(card.dataset.orderId)) {
                            card.style.transition = 'opacity 0.4s, max-height 0.4s, margin 0.4s, padding 0.4s';
                            card.style.opacity = '0';
                            card.style.maxHeight = '0';
                            card.style.overflow = 'hidden';
                            card.style.marginBottom = '0';
                            card.style.paddingTop = '0';
                            card.style.paddingBottom = '0';
                            setTimeout(() => card.remove(), 450);
                        }
                    });

                    // 3. Insert new cards
                    serverOrders.forEach((o, idx) => {
                        if (existingIds.has(String(o.id))) return;

                        const total = parseFloat(o.calc_total || o.total || 0);
                        const typeLabel = window._TYPE_LABELS[o.type] || o.type;
                        const typeColor = window._TYPE_COLORS[o.type] || 'bg-gray-100 text-gray-500';
                        const isCancelled = o.status === 'CANCELLED';

                        let iconHTML = '';
                        if (o.type === 'DINE_IN') iconHTML = `<div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold">${escHtml(o.table_name) || '#'}</div>`;
                        else if (o.type === 'DELIVERY') iconHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l2-1 2 1 2-1 2 1 2-1zm0 0l6-3v10l-6 3m0-13l6-3v10l-6 3"></path></svg>';
                        else iconHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>';

                        let title = 'Cliente General';
                        if (o.type === 'DINE_IN') title = 'Mesa ' + escHtml(o.table_name || '?') + ' — ' + escHtml(o.area_name || '');
                        else if (o.customer_name) title = escHtml(o.customer_name);

                        const date = new Date(o.created_at);
                        let details = date.toLocaleDateString('es-VE') + ' ' + date.toLocaleTimeString('es-VE', {hour:'2-digit', minute:'2-digit'});
                        if (o.waiter_name) details += ' · ' + escHtml(o.waiter_name);
                        if (o.customer_name && o.type === 'DINE_IN') details += ' · ' + escHtml(o.customer_name);
                        if (o.customer_phone) details += ' · Tel: ' + escHtml(o.customer_phone);
                        if (o.customer_doc) details += ' · Doc: ' + escHtml(o.customer_doc);

                        const cancelBadge = isCancelled ? '<span class="px-2 py-0.5 bg-red-100 text-red-600 rounded text-[10px] font-bold">ANULADA</span>' : '';
                        const readyCount = parseInt(o.ready_count || 0);
                        const readyBadge = `<span class="card-ready-badge px-2 py-0.5 bg-amber-100 text-amber-700 rounded text-[10px] font-bold flex items-center gap-1 animate-pulse ${readyCount > 0 ? '' : 'hidden'}"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg><span class="card-ready-num">${readyCount}</span> listo</span>`;
                        // Build search text matching server-side
                        const searchParts = [escHtml(o.table_name||''), escHtml(o.area_name||''), escHtml(o.customer_name||''), escHtml(o.customer_phone||''), escHtml(o.customer_doc||''), escHtml(o.waiter_name||''), typeLabel||''];
                        const searchText = searchParts.filter(Boolean).join(' ').toLowerCase().trim();

                        let actions = '';
                        if (!isCancelled) {
                            actions = `
                            <button hx-get="actions/cashier/order_edit.php?id=${o.id}" hx-target="#modal-container" class="p-2 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Modificar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>
                            <button hx-get="actions/cashier/payment_split.php?id=${o.id}" hx-target="#modal-container" class="p-2 text-gray-400 hover:text-violet-500 hover:bg-violet-50 rounded-lg transition-colors" title="Dividir Cuenta"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg></button>
                            <button hx-get="actions/cashier/payment_modal.php?id=${o.id}" hx-target="#modal-container" class="p-2 text-gray-400 hover:text-emerald-500 hover:bg-emerald-50 rounded-lg transition-colors" title="Cobrar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg></button>
                            <button hx-get="actions/cashier/order_cancel.php?id=${o.id}" hx-target="#modal-container" class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Anular"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg></button>`;
                        }

                        const html = `
                        <div class="order-card bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 hover:shadow-md transition-shadow ${isCancelled ? 'opacity-50' : ''}" data-order-id="${o.id}" data-order-status="${o.status}" data-type="${o.type}" data-search-text="${escHtml(searchText)}" data-ready-count="${readyCount}" data-table-name="${escHtml(o.table_name||'')}" data-area-name="${escHtml(o.area_name||'')}" style="opacity:0;transition:opacity 0.4s;">
                            <div class="flex items-center gap-4 flex-grow">
                                <div class="w-12 h-12 rounded-xl ${typeColor} flex items-center justify-center font-bold text-xs flex-shrink-0">${iconHTML}</div>
                                <div class="flex-grow min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="order-title font-bold text-gray-800">${title}</span>
                                        <span class="px-2 py-0.5 ${typeColor} rounded text-[10px] font-bold">${typeLabel}</span>
                                        ${cancelBadge}
                                        ${readyBadge}
                                    </div>
                                    <div class="text-xs text-gray-400 mt-0.5 flex items-center gap-3 flex-wrap">
                                        <span>${details}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 flex-shrink-0">
                                <div class="order-total font-black text-xl text-gray-800">$${total.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})}</div>
                                <div class="flex items-center gap-1">
                                    <button hx-get="actions/cashier/order_view.php?id=${o.id}" hx-target="#modal-container" class="p-2 text-gray-400 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors" title="Ver"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg></button>
                                    ${actions}
                                </div>
                            </div>
                        </div>`;

                        // Remove empty state if present
                        const emptyState = container.querySelector('.text-center.text-gray-400');
                        if (emptyState) emptyState.remove();

                        container.insertAdjacentHTML('afterbegin', html);
                        const newCard = container.querySelector('[data-order-id="' + o.id + '"]');
                        if (newCard && typeof htmx !== 'undefined') htmx.process(newCard);
                        setTimeout(() => { if (newCard) newCard.style.opacity = '1'; }, 50);
                    });

                    const counter = document.getElementById('cashier-order-count');
                    if (counter) counter.textContent = serverOrders.length + ' orden(es)';

                    // Global ready indicator + bell sound on increase
                    const indicator = document.getElementById('cashier-ready-indicator');
                    const indicatorText = document.getElementById('cashier-ready-text');
                    if (indicator && indicatorText) {
                        indicatorText.textContent = totalReady + ' listo' + (totalReady === 1 ? '' : 's');
                        indicator.classList.toggle('hidden', totalReady === 0);
                    }

                    if (window._lastCashierTotalReady === undefined) window._lastCashierTotalReady = totalReady;
                    if (totalReady > window._lastCashierTotalReady) {
                        try { _playWaiterBell(); } catch(e) {}
                    }
                    window._lastCashierTotalReady = totalReady;

                    // Reapply user-set filter so newly added/removed cards respect it
                    if (typeof window.applyCashierFilter === 'function') {
                        window.applyCashierFilter();
                    }

                    // Detect pending customer orders (DIRECT/DELIVERY)
                    const prevPendingCust = window._lastPendingCustomer || 0;
                    const newPendingCust = (data.pending_customer || []).length;
                    window._lastPendingCustomer = newPendingCust;
                    _updatePendingCustomerBadge(newPendingCust);
                    if (newPendingCust > prevPendingCust) _playCustomerBell();
                })
                .catch(() => {});
        }

        function globalPollTableStatus() {
            if (!document.getElementById('waiter-module')) return; // Only run if waiter module is active

            fetch('actions/waiter/check_status.php?_t=' + Date.now(), {credentials: 'same-origin'})
                .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(data => {
                    let totalReady = 0;
                    data.tables.forEach(t => {
                        const cell = document.querySelector('[data-table-id="' + t.id + '"]');
                        if (!cell) return;

                        cell.dataset.status = t.status;
                        cell.dataset.orderId = t.active_order_id || '';
                        cell.dataset.orderTotal = t.order_total || 0;

                        const circle = cell.querySelector('.table-circle');
                        if (circle) {
                            circle.classList.remove('bg-emerald-500', 'ring-emerald-200', 'bg-red-500', 'ring-red-200');
                            if (t.status === 'FREE') circle.classList.add('bg-emerald-500', 'ring-emerald-200');
                            else circle.classList.add('bg-red-500', 'ring-red-200');
                        }

                        let badge = cell.querySelector('.ready-badge');
                        if (t.ready_count > 0) {
                            totalReady += parseInt(t.ready_count);
                            if (!badge) {
                                const rel = cell.querySelector('.relative');
                                if (rel) rel.insertAdjacentHTML('beforeend', '<div class="ready-badge absolute top-0 right-0 translate-x-1/2 -translate-y-1/2 w-7 h-7 bg-amber-400 rounded-full flex items-center justify-center shadow-lg animate-bounce z-10"><svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg></div>');
                            }
                        } else if (badge) {
                            badge.remove();
                        }
                    });

                    if (window._lastTotalReady === undefined) window._lastTotalReady = 0;
                    if (totalReady > window._lastTotalReady) _playWaiterBell();
                    window._lastTotalReady = totalReady;

                    const bell = document.getElementById('waiter-notification-bell');
                    const rbadge = document.getElementById('ready-badge');
                    if (bell && rbadge) {
                        if (totalReady > 0) {
                            bell.classList.remove('hidden');
                            rbadge.textContent = totalReady;
                        } else {
                            bell.classList.add('hidden');
                        }
                    }

                    // Detect pending DINE_IN customer orders
                    const prevDineIn = window._lastPendingDineIn || 0;
                    const newDineIn = data.pending_dinin_count || 0;
                    window._lastPendingDineIn = newDineIn;
                    _updatePendingDineInBadge(newDineIn);
                    if (newDineIn > prevDineIn) _playCustomerBell();
                })
                .catch(() => {});
        }

        window.forceKitchenPoll = function() {
            if (window._kitchenPollController) window._kitchenPollController.abort();
            globalPollKitchen();
        };

        window._lastKitchenOrderCount = 0;

        function _buildKitchenItemHTML(item) {
            const isReady = item.status === 'READY';
            return `<div class="px-3 py-2 flex items-start gap-2 transition-opacity${isReady ? ' opacity-40 bg-gray-50' : ''}" id="k-item-${item.id}">
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-gray-800 text-sm leading-tight">${item.qty}x ${escHtml(item.name)}</div>
                    ${item.extras ? `<div class="text-[10px] text-orange-500 mt-0.5 leading-tight">+ ${escHtml(item.extras)}</div>` : ''}
                    ${item.notes ? `<div class="text-[10px] text-amber-700 mt-0.5 leading-tight">📝 ${escHtml(item.notes)}</div>` : ''}
                    ${item.station_name ? `<div class="text-[10px] text-gray-400">${escHtml(item.station_name)}</div>` : ''}
                </div>
                ${!isReady
                    ? `<button onclick="window.markItemReady('${item.id}')" class="flex-shrink-0 w-7 h-7 bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white rounded-lg transition-colors flex items-center justify-center mt-0.5"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg></button>`
                    : `<span class="flex-shrink-0 text-emerald-500 font-bold text-base mt-0.5">✓</span>`
                }
            </div>`;
        }

        function _kitchenTime(createdAt) {
            const d = new Date(createdAt.replace(' ', 'T'));
            return d.getHours().toString().padStart(2, '0') + ':' + d.getMinutes().toString().padStart(2, '0');
        }

        function _kitchenElapsed(createdAt) {
            const mins = Math.floor((Date.now() - new Date(createdAt.replace(' ', 'T')).getTime()) / 60000);
            if (mins < 60) return { text: mins + 'm', cls: mins >= 15 ? 'text-red-500' : mins >= 8 ? 'text-amber-500' : 'text-gray-400' };
            const h = Math.floor(mins / 60), m = mins % 60;
            return { text: h + 'h ' + m + 'm', cls: 'text-red-600' };
        }

        function _updateKitchenTimers() {
            document.querySelectorAll('.k-timer[data-ts]').forEach(el => {
                const e = _kitchenElapsed(el.dataset.ts);
                el.textContent = e.text;
                el.className = 'k-timer text-[10px] font-bold flex-shrink-0 ' + e.cls;
            });
        }

        function _buildKitchenCardHTML(o) {
            const title = o.type === 'DINE_IN' ? 'Mesa ' + escHtml(o.table_name || '?') : escHtml(o.customer_name || 'Cliente General');
            const customerName = o.type === 'DINE_IN' && o.customer_name ? escHtml(o.customer_name) : null;
            const typeColor = window._TYPE_COLORS[o.type] || 'bg-gray-100 text-gray-500';
            const typeLabel = window._TYPE_LABELS[o.type] || o.type;
            const elapsed = _kitchenElapsed(o.created_at);
            const timeStr = _kitchenTime(o.created_at);
            let itemsHTML = '';
            o.items.forEach(item => { itemsHTML += _buildKitchenItemHTML(item); });
            return `<div class="bg-gray-50 px-3 py-2 border-b border-gray-100">
                    <div class="flex justify-between items-center gap-1">
                        <div class="font-black text-gray-800 text-sm truncate flex-1">${title}</div>
                        <span class="k-timer text-[10px] font-bold flex-shrink-0 ${elapsed.cls}" data-ts="${o.created_at}">${elapsed.text}</span>
                    </div>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="px-1.5 py-0.5 ${typeColor} rounded text-[9px] font-bold">${typeLabel}</span>
                        <span class="text-[9px] text-gray-400 font-mono">${timeStr}</span>
                        ${customerName ? `<span class="text-[10px] text-gray-500 truncate">${customerName}</span>` : ''}
                    </div>
                </div>
                <div class="divide-y divide-gray-100 overflow-y-auto" style="max-height:11rem;">${itemsHTML}</div>`;
        }

        function globalPollKitchen() {
            const container = document.getElementById('kitchen-orders-container');
            if (!container) return;

            const select = document.getElementById('kitchen-station-select');
            const stationId = select ? select.value : '';

            window._kitchenPollController = new AbortController();

            fetch('actions/kitchen/check_orders.php?station_id=' + stationId + '&_t=' + Date.now(), {
                credentials: 'same-origin',
                signal: window._kitchenPollController.signal
            })
                .then(r => { if (!r.ok) throw new Error(); return r.json(); })
                .then(data => {
                    const orders = data.orders;
                    const serverIds = new Set(orders.map(o => String(o.id)));

                    // 1. Remove orders no longer pending
                    container.querySelectorAll('[data-kitchen-order]').forEach(card => {
                        if (!serverIds.has(card.dataset.kitchenOrder)) {
                            card.style.transition = 'opacity 0.35s, max-height 0.35s, margin 0.35s';
                            card.style.opacity = '0';
                            card.style.maxHeight = '0';
                            card.style.overflow = 'hidden';
                            card.style.marginBottom = '0';
                            setTimeout(() => card.remove(), 380);
                        }
                    });

                    // 2. Handle empty state
                    let emptyState = document.getElementById('kitchen-empty-state');
                    if (orders.length === 0) {
                        if (!emptyState) {
                            container.insertAdjacentHTML('afterbegin', `<div class="text-center text-gray-400 py-12 col-span-full" id="kitchen-empty-state"><svg class="w-16 h-16 mx-auto mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg><p>No hay pedidos pendientes en esta área.</p></div>`);
                        }
                    } else {
                        if (emptyState) emptyState.remove();
                    }

                    let totalItems = 0;

                    // 3. Update existing or insert new order cards
                    orders.forEach(o => {
                        totalItems += o.items.length;
                        let card = document.getElementById('k-order-' + o.id);

                        if (!card) {
                            // Insert new card
                            card = document.createElement('div');
                            card.id = 'k-order-' + o.id;
                            card.dataset.kitchenOrder = String(o.id);
                            card.className = 'bg-white rounded-xl border-t-4 border-amber-400 shadow-sm overflow-hidden';
                            card.style.opacity = '0';
                            card.style.transition = 'opacity 0.35s';
                            card.innerHTML = _buildKitchenCardHTML(o);
                            container.appendChild(card);
                            setTimeout(() => { card.style.opacity = '1'; }, 30);
                        } else {
                            // If item set changed (station filter switch), rebuild the card body
                            const domItemIds = new Set([...card.querySelectorAll('[id^="k-item-"]')].map(el => el.id.slice(7)));
                            const serverItemIds = new Set(o.items.map(item => String(item.id)));
                            const itemSetChanged = domItemIds.size !== serverItemIds.size ||
                                [...serverItemIds].some(id => !domItemIds.has(id));

                            if (itemSetChanged) {
                                card.innerHTML = _buildKitchenCardHTML(o);
                            } else {
                                // Surgically update item statuses only
                                o.items.forEach(item => {
                                    const itemEl = document.getElementById('k-item-' + item.id);
                                    if (!itemEl) return;
                                    const isReady = item.status === 'READY';
                                    const wasReady = itemEl.classList.contains('opacity-40');
                                    if (isReady === wasReady) return;
                                    itemEl.classList.toggle('opacity-40', isReady);
                                    itemEl.classList.toggle('bg-gray-50', isReady);
                                    const btn = itemEl.querySelector('button');
                                    const checkMark = itemEl.querySelector('.k-ready-check');
                                    if (isReady && btn) {
                                        btn.outerHTML = `<span class="k-ready-check flex-shrink-0 text-emerald-500 font-bold text-base mt-0.5">✓</span>`;
                                    } else if (!isReady && checkMark) {
                                        checkMark.outerHTML = `<button onclick="window.markItemReady('${item.id}')" class="flex-shrink-0 w-7 h-7 bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white rounded-lg transition-colors flex items-center justify-center mt-0.5"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg></button>`;
                                    }
                                });
                            }
                        }
                    });

                    // 4. Notifications
                    if (totalItems > window._lastKitchenOrderCount) {
                        const badge = document.getElementById('kitchen-new-badge');
                        if (badge) {
                            badge.classList.remove('hidden');
                            setTimeout(() => badge.classList.add('hidden'), 5000);
                        }
                        _playKitchenBell();
                    }
                    window._lastKitchenOrderCount = totalItems;
                })
                .catch(err => {
                    if (err.name === 'AbortError') return;
                });
        }

        window.markItemReady = function(itemId) {
            const btn = document.querySelector('#k-item-' + itemId + ' button');
            if (btn) btn.disabled = true;

            const formData = new FormData();
            formData.append('item_id', itemId);

            fetch('actions/kitchen/mark_ready.php', {
                method: 'POST',
                headers: { 'X-CSRF-Token': window._csrfToken },
                body: formData
            }).then(() => {
                globalPollKitchen();
            });
        };

        // Initialize global intervals
        if (!window._globalCashierPolling) window._globalCashierPolling = setInterval(globalPollCashierOrders, 3000);
        if (!window._globalWaiterPolling) window._globalWaiterPolling = setInterval(globalPollTableStatus, 3000);
        if (!window._globalKitchenPolling) window._globalKitchenPolling = setInterval(globalPollKitchen, 3000);
        if (!window._globalKitchenTimers) window._globalKitchenTimers = setInterval(_updateKitchenTimers, 30000);
    </script>


