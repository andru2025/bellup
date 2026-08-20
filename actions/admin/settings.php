<?php
require_once '../middleware.php';
require_once '../../database.php';
require_once '../../config.php';
require_once '../../license.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$company = $pdo->query("SELECT * FROM company_info LIMIT 1")->fetch();
$licenseInfo = getLicenseInfo();

// DB info (driver-aware)
$currentDriver = dbDriver();
$dbPath    = __DIR__ . '/../../comanda.db';
$dbSize    = ($currentDriver === 'sqlite' && file_exists($dbPath)) ? round(filesize($dbPath) / 1024, 1) : 0;
$dbModified = ($currentDriver === 'sqlite' && file_exists($dbPath)) ? date('d/m/Y H:i', filemtime($dbPath)) : '—';

// Read current MySQL settings from db_config.php
$cfgFile = __DIR__ . '/../../db_config.php';
$cfgDbHost = defined('DB_HOST') ? DB_HOST : 'localhost';
$cfgDbPort = defined('DB_PORT') ? DB_PORT : 3306;
$cfgDbName = defined('DB_NAME') ? DB_NAME : 'bellup';
$cfgDbUser = defined('DB_USER') ? DB_USER : 'root';

$flash = $_GET['flash'] ?? '';

$sysConfig = $pdo->query("SELECT visual_theme, license_email FROM system_config LIMIT 1")->fetch();
$currentTheme   = $sysConfig['visual_theme']  ?? 'restaurant';
$licenseEmailDB = $sysConfig['license_email'] ?? null;

$themes = [
    'restaurant' => ['label' => 'Restaurante',    'primary' => '#ea580c', 'surface' => '#ffffff', 'bg' => '#f3f4f6', 'text' => '#111827', 'pattern' => ''],
    'fastfood'   => ['label' => 'Comida Rápida',  'primary' => '#dc2626', 'surface' => '#ffffff', 'bg' => '#fef3c7', 'text' => '#1c1917', 'pattern' => ''],
    'pizzeria'   => ['label' => 'Pizzería',        'primary' => '#b91c1c', 'surface' => '#fffbf0', 'bg' => '#fdf6e3', 'text' => '#2d1a0e', 'pattern' => ''],
    'liquor'     => ['label' => 'Licorería',       'primary' => '#7c3aed', 'surface' => '#1a1228', 'bg' => '#0d0a14', 'text' => '#f3f0ff', 'pattern' => ''],
    'dark'       => ['label' => 'Oscuro',          'primary' => '#3b82f6', 'surface' => '#1e2130', 'bg' => '#0f172a', 'text' => '#f1f5f9', 'pattern' => ''],
];
?>
<div class="animate-fade-in p-4 md:p-6" id="settings-module">

    <!-- Header -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Configuración</h2>
        <p class="text-sm text-gray-500">Información del negocio y herramientas del sistema.</p>
    </div>

    <?php if ($flash === 'saved'): ?>
    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl px-4 py-3 text-sm font-bold flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        Cambios guardados correctamente.
    </div>
    <?php elseif ($flash === 'restored'): ?>
    <div class="mb-4 bg-blue-50 border border-blue-200 text-blue-700 rounded-2xl px-4 py-3 text-sm font-bold flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        Base de datos restaurada correctamente.
    </div>
    <?php elseif ($flash === 'license_updated'): ?>
    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl px-4 py-3 text-sm font-bold flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        Email de licencia actualizado. Verificación en curso.
    </div>
    <?php elseif ($flash === 'license_invalid'): ?>
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl px-4 py-3 text-sm font-bold flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        Email inválido. Verifica el formato e intenta nuevamente.
    </div>
    <?php endif; ?>

    <!-- ── Apariencia ── -->
    <div class="mb-6 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-9 h-9 bg-primary/10 text-primary rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path></svg>
            </div>
            <div>
                <h3 class="font-bold text-gray-800">Apariencia</h3>
                <p class="text-xs text-gray-400">Elige el tema visual del sistema.</p>
            </div>
        </div>

        <div class="p-5">
            <div class="flex flex-wrap gap-3">
                <?php foreach ($themes as $key => $t): ?>
                <?php $isActive = ($currentTheme === $key); ?>
                <button
                    hx-post="actions/admin/settings_save.php"
                    hx-vals='{"visual_theme": "<?= $key ?>"}'
                    hx-target="#settings-module"
                    hx-swap="outerHTML"
                    class="group flex-shrink-0 rounded-2xl overflow-hidden transition-all duration-200 outline-none focus:outline-none
                           <?= $isActive ? 'ring-2 ring-offset-2 ring-primary shadow-lg scale-[1.03]' : 'opacity-80 hover:opacity-100 hover:scale-[1.02] hover:shadow-md' ?>"
                    style="width: 110px; cursor: pointer; border: none; padding: 0;"
                    title="Aplicar tema <?= htmlspecialchars($t['label']) ?>">

                    <!-- Preview superior -->
                    <div style="height: 64px; background-color: <?= $t['bg'] ?>; display: flex; overflow: hidden;">
                        <!-- Sidebar simulado -->
                        <div style="width: 30%; background-color: <?= $t['surface'] ?>; border-right: 1px solid rgba(0,0,0,0.08); display: flex; flex-direction: column; gap: 5px; padding: 7px 6px;">
                            <div style="height: 5px; background: <?= $t['primary'] ?>; border-radius: 3px; width: 80%;"></div>
                            <div style="height: 3px; background: rgba(128,128,128,0.25); border-radius: 2px;"></div>
                            <div style="height: 3px; background: rgba(128,128,128,0.2); border-radius: 2px; width: 70%;"></div>
                            <div style="height: 3px; background: rgba(128,128,128,0.15); border-radius: 2px; width: 60%;"></div>
                        </div>
                        <!-- Área de contenido simulada -->
                        <div style="flex: 1; padding: 7px 6px; display: flex; flex-direction: column; gap: 4px;">
                            <div style="display: flex; gap: 3px; margin-bottom: 2px;">
                                <div style="flex: 1; height: 14px; background-color: <?= $t['surface'] ?>; border-radius: 4px; opacity: 0.9;"></div>
                                <div style="flex: 1; height: 14px; background-color: <?= $t['surface'] ?>; border-radius: 4px; opacity: 0.6;"></div>
                            </div>
                            <div style="height: 4px; background: <?= $t['primary'] ?>; border-radius: 2px; width: 70%; opacity: 0.85;"></div>
                            <div style="height: 3px; background: rgba(128,128,128,0.2); border-radius: 2px; width: 55%;"></div>
                        </div>
                    </div>

                    <!-- Etiqueta inferior -->
                    <div style="background-color: <?= $t['surface'] ?>; padding: 7px 8px; text-align: left;">
                        <div style="font-size: 11px; font-weight: 700; color: <?= $t['text'] ?>; line-height: 1.3;"><?= htmlspecialchars($t['label']) ?></div>
                        <?php if ($isActive): ?>
                        <div style="font-size: 9px; font-weight: 700; color: <?= $t['primary'] ?>; margin-top: 1px;">&#9679; Activo</div>
                        <?php else: ?>
                        <div style="font-size: 9px; color: rgba(128,128,128,0.5); margin-top: 1px;">Aplicar</div>
                        <?php endif; ?>
                    </div>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- ── Información del Negocio ── -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                <div class="w-9 h-9 bg-primary/10 text-primary rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <h3 class="font-bold text-gray-800">Información del Negocio</h3>
            </div>

            <form id="company-form"
                  hx-post="actions/admin/settings_save.php"
                  hx-encoding="multipart/form-data"
                  hx-target="#company-feedback"
                  hx-swap="innerHTML"
                  hx-indicator="#save-indicator"
                  class="p-5 space-y-4">

                <!-- Logo -->
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-gray-50 border-2 border-dashed border-gray-200 flex items-center justify-center overflow-hidden flex-shrink-0" id="logo-wrapper">
                        <?php if ($company['logo_url']): ?>
                            <img src="./<?= htmlspecialchars($company['logo_url']) ?>" class="w-full h-full object-contain" id="logo-preview-img" alt="Logo">
                        <?php else: ?>
                            <svg class="w-8 h-8 text-gray-300" id="logo-placeholder" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <img src="" class="w-full h-full object-contain hidden" id="logo-preview-img" alt="Logo">
                        <?php endif; ?>
                    </div>
                    <div class="flex-grow">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Logo del Negocio</label>
                        <label class="cursor-pointer inline-flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-3 py-1.5 rounded-lg transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            Seleccionar imagen
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="previewLogo(this)">
                        </label>
                        <p class="text-[10px] text-gray-400 mt-1.5">PNG, JPG o WebP · Máx. 2 MB</p>
                        <?php if ($company['logo_url']): ?>
                            <label class="flex items-center gap-1.5 mt-1.5 text-[10px] text-red-400 cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded"> Eliminar logo actual
                            </label>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Nombre -->
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del Negocio</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($company['name'] ?? '') ?>" required
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </div>

                <!-- Dirección -->
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Dirección</label>
                    <input type="text" name="address" value="<?= htmlspecialchars($company['address'] ?? '') ?>"
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </div>

                <!-- Teléfono -->
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Teléfono</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($company['phone'] ?? '') ?>"
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </div>

                <!-- WhatsApp -->
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">WhatsApp (Menú Digital)</label>
                    <input type="text" name="whatsapp" value="<?= htmlspecialchars($company['whatsapp'] ?? '') ?>"
                           placeholder="+58 412 5551234"
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    <p class="text-[10px] text-gray-400 mt-1">Número internacional para el botón WhatsApp del menú digital. Ej: +584125551234</p>
                </div>

                <!-- Feedback -->
                <div id="company-feedback"></div>

                <button type="submit" id="save-btn"
                        class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 htmx-indicator" id="save-indicator" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Guardar Cambios
                </button>
            </form>
        </div>

        <!-- ── Respaldos ── -->
        <div class="space-y-4">

            <!-- Info de la BD -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-9 h-9 bg-blue-50 text-blue-500 rounded-xl flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 4-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800">Base de Datos</h3>
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full mt-0.5
                            <?= $currentDriver === 'mysql' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' ?>">
                            <?= $currentDriver === 'mysql' ? 'MySQL/MariaDB' : 'SQLite' ?>
                        </span>
                    </div>
                </div>

                <?php if ($currentDriver === 'sqlite'): ?>
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="bg-gray-50 rounded-xl p-3">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tamaño</div>
                        <div class="font-bold text-gray-700 mt-0.5"><?= $dbSize ?> KB</div>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-3">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Última Modificación</div>
                        <div class="font-bold text-gray-700 mt-0.5 text-xs"><?= $dbModified ?></div>
                    </div>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="bg-blue-50 rounded-xl p-3">
                        <div class="text-[10px] font-bold text-blue-400 uppercase">Servidor</div>
                        <div class="font-bold text-blue-700 mt-0.5 text-xs"><?= htmlspecialchars($cfgDbHost) ?>:<?= $cfgDbPort ?></div>
                    </div>
                    <div class="bg-blue-50 rounded-xl p-3">
                        <div class="text-[10px] font-bold text-blue-400 uppercase">Base de datos</div>
                        <div class="font-bold text-blue-700 mt-0.5 text-xs"><?= htmlspecialchars($cfgDbName) ?></div>
                    </div>
                </div>
                <?php endif; ?>

                <a href="actions/admin/backup_export.php" target="_blank"
                   class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    Descargar Respaldo (<?= $currentDriver === 'mysql' ? '.sql' : '.db' ?>)
                </a>
            </div>

            <!-- Restaurar Respaldo -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    </div>
                    <h3 class="font-bold text-gray-800">Restaurar Respaldo</h3>
                </div>

                <div class="p-5">
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 mb-4 flex gap-2">
                        <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <p class="text-xs text-amber-700 font-medium">Esta operación <strong>reemplazará</strong> toda la base de datos actual. Se creará un respaldo automático previo a la restauración.</p>
                    </div>

                    <form id="restore-form"
                          hx-post="actions/admin/backup_import.php"
                          hx-encoding="multipart/form-data"
                          hx-target="#restore-feedback"
                          hx-swap="innerHTML"
                          hx-confirm="¿Confirmas la restauración? La base de datos actual será reemplazada."
                          class="space-y-3">

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Archivo de Respaldo</label>
                            <div class="relative">
                                <label class="flex items-center gap-2 cursor-pointer bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl px-4 py-3 hover:border-primary/40 transition-colors">
                                    <svg class="w-5 h-5 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                    <span class="text-sm text-gray-400" id="restore-filename"><?= $currentDriver === 'mysql' ? 'Seleccionar archivo .sql' : 'Seleccionar archivo .db' ?></span>
                                    <input type="file" name="backup" accept="<?= $currentDriver === 'mysql' ? '.sql' : '.db,.sqlite' ?>" required class="hidden"
                                           onchange="document.getElementById('restore-filename').textContent = this.files[0]?.name || '<?= $currentDriver === 'mysql' ? 'Seleccionar archivo .sql' : 'Seleccionar archivo .db' ?>'">
                                </label>
                            </div>
                        </div>

                        <div id="restore-feedback"></div>

                        <button type="submit"
                                class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            Restaurar Base de Datos
                        </button>
                    </form>
                </div>
            </div>

            <!-- Licencia del Sistema -->
            <div id="license-section">
            <?php
                $licPlan    = $licenseInfo['plan']   ?? 'basic';
                $licStatus  = $licenseInfo['status'] ?? 'not_found';
                $licValid   = $licenseInfo['valid']  ?? false;
                $licDays    = $licenseInfo['days_remaining']  ?? 0;
                $licHours   = $licenseInfo['hours_remaining'] ?? null;
                $licExpires = $licenseInfo['expires_at']      ?? null;
                $licCompany = $licenseInfo['company']         ?? null;

                if (!$licValid || $licStatus === 'expired') {
                    $statusColor  = 'bg-red-50 border-red-200';
                    $dotColor     = 'bg-red-500';
                    $statusText   = 'Vencida / No Encontrada';
                    $statusTextColor = 'text-red-600';
                } elseif ($licStatus === 'trial') {
                    $statusColor  = 'bg-amber-50 border-amber-200';
                    $dotColor     = 'bg-amber-400';
                    $statusText   = 'Trial activo';
                    $statusTextColor = 'text-amber-700';
                } else {
                    $statusColor  = 'bg-emerald-50 border-emerald-200';
                    $dotColor     = 'bg-emerald-500';
                    $statusText   = 'Activa';
                    $statusTextColor = 'text-emerald-700';
                }

                $planLabels = ['trial' => 'Trial (72h)', 'basic' => 'Basic', 'full' => 'Full Comanda'];
                $planLabel  = $planLabels[$licPlan] ?? strtoupper($licPlan);

                $planBadgeColor = ['trial' => 'bg-amber-100 text-amber-700', 'basic' => 'bg-blue-100 text-blue-700', 'full' => 'bg-purple-100 text-purple-700'][$licPlan] ?? 'bg-gray-100 text-gray-600';
            ?>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 bg-purple-50 text-purple-500 rounded-xl flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    </div>
                    <h3 class="font-bold text-gray-800">Licencia del Sistema</h3>
                </div>

                <div class="p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-500 uppercase">Plan</span>
                        <span class="px-3 py-1 <?= $planBadgeColor ?> rounded-full text-xs font-bold"><?= $planLabel ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-500 uppercase">Estado</span>
                        <span class="flex items-center gap-1.5 text-xs font-bold <?= $statusTextColor ?>">
                            <span class="w-2 h-2 rounded-full <?= $dotColor ?>"></span>
                            <?= $statusText ?>
                        </span>
                    </div>
                    <?php if ($licCompany): ?>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-500 uppercase">Empresa</span>
                        <span class="text-sm text-gray-700 font-medium"><?= htmlspecialchars($licCompany) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-500 uppercase">Email</span>
                        <span class="text-xs text-gray-500 font-mono"><?= htmlspecialchars(LICENSE_EMAIL) ?></span>
                    </div>
                    <?php if ($licExpires): ?>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-500 uppercase">Vence</span>
                        <span class="text-xs text-gray-600 font-mono"><?= htmlspecialchars(substr($licExpires, 0, 10)) ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($licStatus === 'trial' && $licHours !== null): ?>
                    <div class="bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 text-xs text-amber-700 font-medium flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Período de prueba — caduca en <strong><?= $licHours ?>h</strong>
                    </div>
                    <?php elseif ($licValid && $licDays <= 30 && $licStatus !== 'trial'): ?>
                    <div class="bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 text-xs text-amber-700 font-medium flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        La licencia vence en <strong><?= $licDays ?> días</strong>. Contacte a su proveedor para renovar.
                    </div>
                    <?php elseif ($licValid): ?>
                    <div class="text-xs text-gray-400 text-right"><?= $licDays ?> días restantes</div>
                    <?php endif; ?>

                    <?php if (!$licValid): ?>
                    <div class="<?= $statusColor ?> border rounded-xl px-3 py-2 text-xs <?= $statusTextColor ?> font-medium">
                        <?= htmlspecialchars($licenseInfo['message'] ?? 'Estado de licencia desconocido.') ?>
                    </div>
                    <?php endif; ?>

                    <!-- Cambiar email de licencia -->
                    <div class="pt-3 border-t border-gray-100">
                        <p class="text-xs font-bold text-gray-500 uppercase mb-2">Cambiar email de licencia</p>
                        <form hx-post="actions/admin/license_save.php"
                              hx-target="#license-section"
                              hx-swap="outerHTML"
                              class="flex gap-2">
                            <input type="email" name="license_email" required
                                   value="<?= htmlspecialchars($licenseEmailDB ?? LICENSE_EMAIL) ?>"
                                   placeholder="email@dominio.com"
                                   class="flex-1 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                            <button type="submit"
                                    class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm font-bold rounded-xl whitespace-nowrap transition-colors">
                                Verificar
                            </button>
                        </form>
                    </div>

                </div>
            </div>
            </div><!-- /license-section -->

        </div>
    </div>

    <!-- ── Motor de Base de Datos ── -->
    <div class="mt-6 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-9 h-9 bg-indigo-50 text-indigo-500 rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path></svg>
            </div>
            <div>
                <h3 class="font-bold text-gray-800">Motor de Base de Datos</h3>
                <p class="text-xs text-gray-400">Alterna entre SQLite (embebido) y MySQL/MariaDB (servidor). Motor activo:
                    <strong class="<?= $currentDriver === 'mysql' ? 'text-blue-600' : 'text-gray-600' ?>">
                        <?= $currentDriver === 'mysql' ? 'MySQL/MariaDB' : 'SQLite' ?>
                    </strong>
                </p>
            </div>
        </div>

        <div class="p-5">
            <!-- Selector de driver -->
            <div class="grid grid-cols-2 gap-3 mb-6">
                <label class="relative flex flex-col items-center gap-2 border-2 rounded-2xl p-4 cursor-pointer transition-all
                    <?= $currentDriver === 'sqlite' ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300' ?>"
                    id="driver-sqlite-card" onclick="selectDriver('sqlite')">
                    <input type="radio" name="_driver_select" value="sqlite" <?= $currentDriver === 'sqlite' ? 'checked' : '' ?> class="sr-only">
                    <svg class="w-8 h-8 <?= $currentDriver === 'sqlite' ? 'text-primary' : 'text-gray-300' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V9l-6-6z M9 3v6h6"></path></svg>
                    <div class="text-center">
                        <div class="font-bold text-sm <?= $currentDriver === 'sqlite' ? 'text-primary' : 'text-gray-600' ?>">SQLite</div>
                        <div class="text-[10px] text-gray-400 mt-0.5">Archivo local · Sin configuración</div>
                    </div>
                    <?php if ($currentDriver === 'sqlite'): ?>
                    <span class="absolute top-2 right-2 w-2 h-2 bg-primary rounded-full"></span>
                    <?php endif; ?>
                </label>

                <label class="relative flex flex-col items-center gap-2 border-2 rounded-2xl p-4 cursor-pointer transition-all
                    <?= $currentDriver === 'mysql' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300' ?>"
                    id="driver-mysql-card" onclick="selectDriver('mysql')">
                    <input type="radio" name="_driver_select" value="mysql" <?= $currentDriver === 'mysql' ? 'checked' : '' ?> class="sr-only">
                    <svg class="w-8 h-8 <?= $currentDriver === 'mysql' ? 'text-blue-500' : 'text-gray-300' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 4-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                    <div class="text-center">
                        <div class="font-bold text-sm <?= $currentDriver === 'mysql' ? 'text-blue-600' : 'text-gray-600' ?>">MySQL / MariaDB</div>
                        <div class="text-[10px] text-gray-400 mt-0.5">Servidor · Multi-usuario</div>
                    </div>
                    <?php if ($currentDriver === 'mysql'): ?>
                    <span class="absolute top-2 right-2 w-2 h-2 bg-blue-500 rounded-full"></span>
                    <?php endif; ?>
                </label>
            </div>

            <!-- Formulario de conexión MySQL -->
            <div id="mysql-fields" class="<?= $currentDriver === 'sqlite' ? 'hidden' : '' ?> space-y-4">
                <div class="bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 flex items-start gap-2">
                    <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <p class="text-xs text-amber-700">Antes de activar MySQL asegúrate de ejecutar <code class="font-mono bg-amber-100 px-1 rounded">setup_mysql.php</code> para inicializar el esquema en tu servidor.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Host</label>
                        <input type="text" id="db_host" name="db_host" value="<?= htmlspecialchars($cfgDbHost) ?>"
                               placeholder="localhost"
                               class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Puerto</label>
                        <input type="number" id="db_port" name="db_port" value="<?= $cfgDbPort ?>"
                               min="1" max="65535"
                               class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-300">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre de la Base de Datos</label>
                    <input type="text" id="db_name" name="db_name" value="<?= htmlspecialchars($cfgDbName) ?>"
                           placeholder="bellup"
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-300">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Usuario</label>
                        <input type="text" id="db_user" name="db_user" value="<?= htmlspecialchars($cfgDbUser) ?>"
                               placeholder="root"
                               class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Contraseña</label>
                        <input type="password" id="db_pass" name="db_pass" value=""
                               placeholder="(dejar vacío si no tiene)"
                               autocomplete="new-password"
                               class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-300">
                    </div>
                </div>

                <!-- Test connection -->
                <div class="flex items-center gap-2">
                    <button type="button" onclick="testDbConnection()"
                            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-xl transition-colors flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Probar Conexión
                    </button>
                    <div id="db-test-result" class="flex-1 text-xs"></div>
                </div>
            </div>

            <!-- SQLite info -->
            <div id="sqlite-info" class="<?= $currentDriver === 'mysql' ? 'hidden' : '' ?>">
                <div class="bg-gray-50 rounded-xl px-4 py-3 text-sm text-gray-500">
                    SQLite no requiere configuración adicional. El archivo <code class="font-mono text-xs bg-gray-200 px-1 rounded">comanda.db</code> se usa automáticamente.
                </div>
            </div>

            <!-- Feedback del guardado -->
            <div id="db-config-feedback" class="mt-4"></div>

            <!-- Guardar -->
            <div class="mt-4 flex flex-col sm:flex-row gap-3">
                <button type="button" onclick="saveDbConfig()"
                        class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                    Guardar Configuración
                </button>
                <a href="../../setup_mysql.php" target="_blank"
                   class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-xl transition-colors flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 4-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"></path></svg>
                    Inicializar MySQL
                </a>
                <a href="../../migrate_sqlite_to_mysql.php" target="_blank"
                   class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-xl transition-colors flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path></svg>
                    Migrar SQLite→MySQL
                </a>
            </div>
        </div>
    </div>

</div>

<script>
function previewLogo(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (file.size > 2 * 1024 * 1024) {
        alert('El archivo supera el límite de 2 MB.');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById('logo-preview-img');
        const placeholder = document.getElementById('logo-placeholder');
        img.src = e.target.result;
        img.classList.remove('hidden');
        if (placeholder) placeholder.classList.add('hidden');
    };
    reader.readAsDataURL(file);
}

function selectDriver(driver) {
    const mysqlFields = document.getElementById('mysql-fields');
    const sqliteInfo  = document.getElementById('sqlite-info');
    const sqliteCard  = document.getElementById('driver-sqlite-card');
    const mysqlCard   = document.getElementById('driver-mysql-card');

    if (driver === 'mysql') {
        mysqlFields.classList.remove('hidden');
        sqliteInfo.classList.add('hidden');
        mysqlCard.classList.add('border-blue-500', 'bg-blue-50');
        mysqlCard.classList.remove('border-gray-200');
        sqliteCard.classList.remove('border-primary', 'bg-primary/5');
        sqliteCard.classList.add('border-gray-200');
    } else {
        mysqlFields.classList.add('hidden');
        sqliteInfo.classList.remove('hidden');
        sqliteCard.classList.add('border-primary', 'bg-primary/5');
        sqliteCard.classList.remove('border-gray-200');
        mysqlCard.classList.remove('border-blue-500', 'bg-blue-50');
        mysqlCard.classList.add('border-gray-200');
    }
    document.getElementById('db-config-feedback').innerHTML = '';
}

function getDbFormData() {
    const cards = document.querySelectorAll('[name="_driver_select"]');
    let driver = 'sqlite';
    cards.forEach(r => { if (r.checked) driver = r.value; });
    // Determine from visible card state
    const mysqlCard = document.getElementById('driver-mysql-card');
    if (mysqlCard.classList.contains('border-blue-500')) driver = 'mysql';
    else driver = 'sqlite';

    return {
        db_driver: driver,
        db_host:   (document.getElementById('db_host')  || {value:'localhost'}).value,
        db_port:   (document.getElementById('db_port')  || {value:'3306'}).value,
        db_name:   (document.getElementById('db_name')  || {value:'bellup'}).value,
        db_user:   (document.getElementById('db_user')  || {value:'root'}).value,
        db_pass:   (document.getElementById('db_pass')  || {value:''}).value,
    };
}

function testDbConnection() {
    const data    = getDbFormData();
    const result  = document.getElementById('db-test-result');
    result.innerHTML = '<span class="text-gray-400">Probando...</span>';

    const csrf = window._csrfToken || '';

    const body = new URLSearchParams({...data});
    fetch('actions/admin/db_test_connection.php', {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
    .then(r => r.text())
    .then(html => { result.innerHTML = html; })
    .catch(() => { result.innerHTML = '<span class="text-red-500 text-xs">Error de red.</span>'; });
}

function saveDbConfig() {
    const data     = getDbFormData();
    const feedback = document.getElementById('db-config-feedback');
    feedback.innerHTML = '<span class="text-gray-400 text-xs">Guardando...</span>';

    const csrf = window._csrfToken || '';

    const body = new URLSearchParams({...data});
    fetch('actions/admin/db_config_save.php', {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
    .then(r => r.text())
    .then(html => { feedback.innerHTML = html; })
    .catch(() => { feedback.innerHTML = '<span class="text-red-500 text-xs">Error de red.</span>'; });
}
</script>

