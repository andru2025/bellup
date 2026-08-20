<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Process actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $symbol = trim($_POST['symbol'] ?? '$');
        $rate = floatval($_POST['rate'] ?? 1);
        if ($code) {
            try {
                $stmt = $pdo->prepare("INSERT INTO currencies (id, code, symbol, rate) VALUES (?, ?, ?, ?)");
                $stmt->execute([uniqid('cur_'), $code, $symbol, $rate]);
            } catch (PDOException $e) { /* duplicate */ }
        }
    } elseif ($action === 'update_rate') {
        $curId = $_POST['cur_id'] ?? '';
        $rate = floatval($_POST['rate'] ?? 1);
        $pdo->prepare("UPDATE currencies SET rate = ? WHERE id = ?")->execute([$rate, $curId]);
    } elseif ($action === 'set_base') {
        $curId = $_POST['cur_id'] ?? '';
        $pdo->exec("UPDATE currencies SET is_system_base = 0");
        $pdo->prepare("UPDATE currencies SET is_system_base = 1, rate = 1.000000 WHERE id = ?")->execute([$curId]);
    } elseif ($action === 'toggle_favorite') {
        $curId = $_POST['cur_id'] ?? '';
        $pdo->prepare("UPDATE currencies SET is_favorite = CASE WHEN is_favorite = 1 THEN 0 ELSE 1 END WHERE id = ?")->execute([$curId]);
    } elseif ($action === 'delete') {
        $curId = $_POST['cur_id'] ?? '';
        // Don't delete base currency
        $check = $pdo->prepare("SELECT is_system_base FROM currencies WHERE id = ?");
        $check->execute([$curId]);
        if (!$check->fetchColumn()) {
            $pdo->prepare("DELETE FROM currencies WHERE id = ?")->execute([$curId]);
        }
    }
}

$currencies = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC, code ASC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) {
    if ($c['is_system_base']) { $baseCurrency = $c; break; }
}
?>
<div class="animate-fade-in p-6" id="currencies-module">
    <div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Divisas y Tasas de Cambio</h2>
            <p class="text-sm text-gray-500">
                <?php if ($baseCurrency): ?>
                    Moneda base: <strong><?= htmlspecialchars($baseCurrency['code']) ?> (<?= htmlspecialchars($baseCurrency['symbol']) ?>)</strong> — Todas las tasas se calculan respecto a esta moneda.
                <?php else: ?>
                    Sin moneda base configurada. Establezca una.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Currency Cards -->
    <div class="space-y-3 mb-8">
        <?php if (empty($currencies)): ?>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8 text-center text-gray-400">
                No hay divisas configuradas. Agregue las monedas necesarias abajo.
            </div>
        <?php endif; ?>

        <?php foreach ($currencies as $cur): ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 <?= $cur['is_system_base'] ? 'ring-2 ring-primary/30' : '' ?>">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl <?= $cur['is_system_base'] ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600' ?> flex items-center justify-center font-black text-lg flex-shrink-0">
                    <?= htmlspecialchars($cur['symbol']) ?>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($cur['code']) ?></span>
                        <?php if ($cur['is_system_base']): ?>
                            <span class="px-2 py-0.5 bg-primary text-white text-[10px] font-bold rounded">BASE</span>
                        <?php endif; ?>
                        <?php if ($cur['is_favorite']): ?>
                            <span class="text-yellow-500 text-sm">★</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!$cur['is_system_base'] && $baseCurrency): ?>
                        <div class="text-xs text-gray-400 mt-0.5">
                            1 <?= htmlspecialchars($baseCurrency['code']) ?> = <?= number_format($cur['rate'], 4) ?> <?= htmlspecialchars($cur['code']) ?>
                        </div>
                    <?php elseif ($cur['is_system_base']): ?>
                        <div class="text-xs text-primary font-medium mt-0.5">Moneda de referencia (tasa = 1.0000)</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="flex items-center gap-2 flex-shrink-0">
                <?php if (!$cur['is_system_base']): ?>
                <!-- Update Rate -->
                <form hx-post="actions/admin/currencies.php" hx-target="#dashboard-content" class="flex items-center gap-1">
                    <input type="hidden" name="action" value="update_rate">
                    <input type="hidden" name="cur_id" value="<?= $cur['id'] ?>">
                    <input type="number" step="0.0001" min="0" name="rate" value="<?= $cur['rate'] ?>" 
                           class="w-28 bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-sm font-mono font-bold text-center focus:border-primary focus:ring-1 focus:ring-primary">
                    <button type="submit" class="p-1.5 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Guardar tasa">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </button>
                </form>
                <?php endif; ?>

                <!-- Set as Base -->
                <?php if (!$cur['is_system_base']): ?>
                <form hx-post="actions/admin/currencies.php" hx-target="#dashboard-content" hx-confirm="¿Establecer <?= htmlspecialchars($cur['code']) ?> como moneda base?">
                    <input type="hidden" name="action" value="set_base">
                    <input type="hidden" name="cur_id" value="<?= $cur['id'] ?>">
                    <button type="submit" class="p-1.5 text-gray-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Establecer como Base">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                    </button>
                </form>
                <?php endif; ?>

                <!-- Favorite toggle -->
                <form hx-post="actions/admin/currencies.php" hx-target="#dashboard-content">
                    <input type="hidden" name="action" value="toggle_favorite">
                    <input type="hidden" name="cur_id" value="<?= $cur['id'] ?>">
                    <button type="submit" class="p-1.5 <?= $cur['is_favorite'] ? 'text-yellow-500' : 'text-gray-300 hover:text-yellow-500' ?> hover:bg-yellow-50 rounded-lg transition-colors" title="Favorita">
                        <svg class="w-4 h-4" fill="<?= $cur['is_favorite'] ? 'currentColor' : 'none' ?>" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    </button>
                </form>

                <!-- Delete -->
                <?php if (!$cur['is_system_base']): ?>
                <form hx-post="actions/admin/currencies.php" hx-target="#dashboard-content" hx-confirm="¿Eliminar <?= htmlspecialchars($cur['code']) ?>?">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="cur_id" value="<?= $cur['id'] ?>">
                    <button type="submit" class="p-1.5 text-gray-300 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Eliminar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Add New Currency -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 mb-4">Agregar Nueva Divisa</h3>
        <form hx-post="actions/admin/currencies.php" hx-target="#dashboard-content" class="flex flex-col sm:flex-row gap-3 items-end">
            <input type="hidden" name="action" value="add">
            <div class="flex-grow">
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Código</label>
                <input type="text" name="code" required placeholder="USD" maxlength="5" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl text-sm font-bold uppercase">
            </div>
            <div class="w-full sm:w-24">
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Símbolo</label>
                <input type="text" name="symbol" required placeholder="$" maxlength="5" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl text-sm text-center font-bold">
            </div>
            <div class="w-full sm:w-32">
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Tasa</label>
                <input type="number" step="0.0001" min="0" name="rate" value="1.0000" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl text-sm font-mono font-bold text-center">
            </div>
            <button type="submit" class="bg-primary hover:bg-primary/90 text-white font-bold py-2.5 px-6 rounded-xl shadow-sm transition-colors text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Agregar
            </button>
        </form>
    </div>

    <?php if ($baseCurrency && count($currencies) > 1): ?>
    <!-- Conversion Calculator -->
    <div class="mt-6 bg-gray-800 rounded-2xl p-5 text-white">
        <h3 class="font-bold mb-3">Tabla de Equivalencias Rápida</h3>
        <p class="text-xs text-gray-400 mb-3">Referencia: 1 <?= htmlspecialchars($baseCurrency['code']) ?> (<?= htmlspecialchars($baseCurrency['symbol']) ?>)</p>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            <?php foreach ($currencies as $c): ?>
                <?php if ($c['is_system_base']) continue; ?>
                <div class="bg-white/10 rounded-xl p-3 text-center">
                    <div class="text-xs text-gray-300 uppercase font-bold"><?= htmlspecialchars($c['code']) ?></div>
                    <div class="text-xl font-mono font-black mt-1"><?= htmlspecialchars($c['symbol']) ?> <?= number_format($c['rate'], 2) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

