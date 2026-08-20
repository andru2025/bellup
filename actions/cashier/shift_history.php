<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();

$dateFrom   = $_GET['date_from']   ?? '';
$dateTo     = $_GET['date_to']     ?? '';
$userSearch = trim($_GET['user']   ?? '');
$now        = date('Y-m-d');

// Dynamic WHERE
$conditions = [];
$params     = [];
if ($dateFrom) { $conditions[] = "DATE(sr.opened_at) >= ?"; $params[] = $dateFrom; }
if ($dateTo)   { $conditions[] = "DATE(sr.opened_at) <= ?"; $params[] = $dateTo; }
if ($userSearch) {
    $conditions[] = "(u1.name LIKE ? OR u2.name LIKE ?)";
    $params[] = "%$userSearch%";
    $params[] = "%$userSearch%";
}
$where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";

$stmt = $pdo->prepare("
    SELECT sr.*,
           u1.name AS opened_by_name,
           u2.name AS closed_by_name
    FROM shift_reports sr
    LEFT JOIN users u1 ON sr.opened_by = u1.id
    LEFT JOIN users u2 ON sr.closed_by = u2.id
    $where
    ORDER BY sr.opened_at DESC
");
$stmt->execute($params);
$shifts = $stmt->fetchAll();

$currencies   = $pdo->query("SELECT * FROM currencies ORDER BY is_system_base DESC")->fetchAll();
$baseCurrency = null;
foreach ($currencies as $c) { if ($c['is_system_base']) { $baseCurrency = $c; break; } }
$sym = $baseCurrency['symbol'] ?? '$';

function shiftDuration($opened, $closed) {
    if (!$closed) return null;
    $diff = strtotime($closed) - strtotime($opened);
    $h = floor($diff / 3600);
    $m = floor(($diff % 3600) / 60);
    return $h > 0 ? "{$h}h {$m}m" : "{$m}m";
}

$baseUrl = 'actions/cashier/shift_history.php?date_from=' . urlencode($dateFrom)
         . '&date_to=' . urlencode($dateTo)
         . '&user=' . urlencode($userSearch);
?>
<div class="animate-fade-in p-4 md:p-6" id="shift-history-module">

    <!-- Header -->
    <div class="mb-6 flex items-center gap-3">
        <button hx-get="actions/cashier/home.php" hx-target="#dashboard-content" hx-swap="innerHTML"
                class="p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-xl transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </button>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Historial de Turnos</h2>
            <p class="text-sm text-gray-500"><?= count($shifts) ?> turno(s) encontrado(s)</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6">
        <form hx-get="actions/cashier/shift_history.php" hx-target="#dashboard-content" hx-swap="innerHTML"
              class="flex flex-col sm:flex-row flex-wrap items-end gap-3">

            <!-- Date range -->
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Desde</label>
                <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"
                       class="bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Hasta</label>
                <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"
                       class="bg-gray-50 border border-gray-200 py-1.5 px-2 rounded-lg text-sm">
            </div>

            <!-- User search -->
            <div class="flex-1 min-w-40">
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Usuario</label>
                <div class="relative">
                    <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0M12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <input type="text" name="user" value="<?= htmlspecialchars($userSearch) ?>"
                           placeholder="Buscar por usuario..."
                           hx-get="actions/cashier/shift_history.php"
                           hx-target="#dashboard-content" hx-swap="innerHTML"
                           hx-trigger="keyup changed delay:400ms"
                           hx-include="[name='date_from'],[name='date_to'],[name='user']"
                           class="w-full pl-8 pr-3 py-1.5 text-sm border border-gray-200 rounded-lg bg-gray-50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="bg-gray-800 text-white font-bold py-1.5 px-4 rounded-lg text-sm hover:bg-gray-700">Filtrar</button>
                <?php if ($dateFrom || $dateTo || $userSearch): ?>
                <button type="button"
                        hx-get="actions/cashier/shift_history.php" hx-target="#dashboard-content" hx-swap="innerHTML"
                        class="bg-gray-100 text-gray-600 font-bold py-1.5 px-3 rounded-lg text-sm hover:bg-gray-200">✕</button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (empty($shifts)): ?>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-12 text-center text-gray-400">
        <svg class="w-14 h-14 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
        <p>No se encontraron turnos<?= ($dateFrom || $dateTo || $userSearch) ? ' con los filtros aplicados.' : ' aún.' ?></p>
    </div>
    <?php else: ?>

    <!-- Desktop table -->
    <div class="hidden md:block bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-gray-600">
            <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Apertura</th>
                    <th class="px-4 py-3">Cierre</th>
                    <th class="px-4 py-3">Duración</th>
                    <th class="px-4 py-3">Abierto por</th>
                    <th class="px-4 py-3">Cerrado por</th>
                    <th class="px-4 py-3 text-right">Fondo</th>
                    <th class="px-4 py-3 text-right">Ventas</th>
                    <th class="px-4 py-3 text-center">Órd.</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($shifts as $s): ?>
                <?php
                    $isOpen = !$s['closed_at'];
                    $dur    = shiftDuration($s['opened_at'], $s['closed_at']);
                    $total  = (float)$s['starting_amount'] + (float)$s['total_sales'];
                ?>
                <tr class="hover:bg-gray-50/50 transition-colors <?= $isOpen ? 'bg-emerald-50/40' : '' ?>">
                    <td class="px-4 py-3">
                        <?php if ($isOpen): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-lg text-[10px] font-black">
                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>Abierto
                            </span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 bg-gray-100 text-gray-500 rounded-lg text-[10px] font-bold">Cerrado</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-xs whitespace-nowrap">
                        <div class="font-bold text-gray-700"><?= date('d/m/Y', strtotime($s['opened_at'])) ?></div>
                        <div class="text-gray-400"><?= date('h:i A', strtotime($s['opened_at'])) ?></div>
                    </td>
                    <td class="px-4 py-3 text-xs whitespace-nowrap">
                        <?php if ($s['closed_at']): ?>
                            <div class="font-bold text-gray-700"><?= date('d/m/Y', strtotime($s['closed_at'])) ?></div>
                            <div class="text-gray-400"><?= date('h:i A', strtotime($s['closed_at'])) ?></div>
                        <?php else: ?>
                            <span class="text-gray-300">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap"><?= $dur ?? '<span class="text-gray-300">En curso</span>' ?></td>
                    <td class="px-4 py-3 text-xs font-medium text-gray-700"><?= htmlspecialchars($s['opened_by_name'] ?? '—') ?></td>
                    <td class="px-4 py-3 text-xs font-medium text-gray-700"><?= htmlspecialchars($s['closed_by_name'] ?? '—') ?></td>
                    <td class="px-4 py-3 text-right font-mono text-xs text-gray-600"><?= $sym ?><?= number_format($s['starting_amount'], 2) ?></td>
                    <td class="px-4 py-3 text-right font-mono text-xs font-bold text-emerald-600"><?= $sym ?><?= number_format($s['total_sales'], 2) ?></td>
                    <td class="px-4 py-3 text-center text-xs font-bold text-blue-600"><?= (int)$s['order_count'] ?></td>
                    <td class="px-4 py-3 text-right font-mono font-black text-sm text-gray-800"><?= $sym ?><?= number_format($total, 2) ?></td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-center gap-1">
                            <button hx-get="actions/cashier/shift_view.php?id=<?= urlencode($s['id']) ?>"
                                    hx-target="#modal-container"
                                    class="p-1.5 text-gray-300 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors" title="Ver detalle">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                            <button onclick="window.open('actions/cashier/shift_print.php?id=<?= urlencode($s['id']) ?>','_blank','width=420,height=700')"
                                    class="p-1.5 text-gray-300 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors" title="Imprimir">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        <?php foreach ($shifts as $s): ?>
        <?php
            $isOpen = !$s['closed_at'];
            $dur    = shiftDuration($s['opened_at'], $s['closed_at']);
            $total  = (float)$s['starting_amount'] + (float)$s['total_sales'];
        ?>
        <div class="bg-white rounded-2xl border <?= $isOpen ? 'border-emerald-200' : 'border-gray-100' ?> shadow-sm p-4">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <div class="text-sm font-bold text-gray-800"><?= date('d/m/Y', strtotime($s['opened_at'])) ?></div>
                    <div class="text-xs text-gray-400">
                        <?= date('h:i A', strtotime($s['opened_at'])) ?>
                        <?= $s['closed_at'] ? ' → ' . date('h:i A', strtotime($s['closed_at'])) : '' ?>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <?php if ($isOpen): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-lg text-[10px] font-black">
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>Abierto
                        </span>
                    <?php else: ?>
                        <span class="px-2 py-0.5 bg-gray-100 text-gray-500 rounded-lg text-[10px] font-bold">Cerrado · <?= $dur ?></span>
                    <?php endif; ?>
                    <button hx-get="actions/cashier/shift_view.php?id=<?= urlencode($s['id']) ?>"
                            hx-target="#modal-container"
                            class="p-1.5 text-gray-300 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                    <button onclick="window.open('actions/cashier/shift_print.php?id=<?= urlencode($s['id']) ?>','_blank','width=420,height=700')"
                            class="p-1.5 text-gray-300 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center mb-2">
                <div class="bg-gray-50 rounded-xl p-2">
                    <div class="text-[10px] text-gray-400 font-bold uppercase">Fondo</div>
                    <div class="text-xs font-mono font-bold text-gray-700"><?= $sym ?><?= number_format($s['starting_amount'],2) ?></div>
                </div>
                <div class="bg-emerald-50 rounded-xl p-2">
                    <div class="text-[10px] text-emerald-500 font-bold uppercase">Ventas</div>
                    <div class="text-xs font-mono font-bold text-emerald-700"><?= $sym ?><?= number_format($s['total_sales'],2) ?></div>
                </div>
                <div class="bg-gray-800 rounded-xl p-2">
                    <div class="text-[10px] text-gray-400 font-bold uppercase">Total</div>
                    <div class="text-xs font-mono font-bold text-white"><?= $sym ?><?= number_format($total,2) ?></div>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-gray-400">
                <span>Abierto: <strong class="text-gray-600"><?= htmlspecialchars($s['opened_by_name'] ?? '—') ?></strong></span>
                <?php if ($s['closed_by_name']): ?>
                    <span>Cerrado: <strong class="text-gray-600"><?= htmlspecialchars($s['closed_by_name']) ?></strong></span>
                <?php endif; ?>
                <span class="font-bold text-blue-500"><?= (int)$s['order_count'] ?> órd.</span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</div>

