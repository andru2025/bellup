<?php
require_once '../middleware.php';
require_once '../../database.php';
require_once '../../config.php';
require_once '../../license.php';
requireAuth(['ADMIN']);

$licenseInfo      = getLicenseInfo();
$hasActiveLicense = ($licenseInfo['valid'] === true);
$hasFullPlan      = $hasActiveLicense && in_array($licenseInfo['plan'], ['full', 'trial']);

$pdo = getDB();

// --- KPIs del día ---
$today = date('Y-m-d');
$kpiDay = $pdo->query("
    SELECT COALESCE(SUM(total),0) as sales,
           COUNT(*) as orders,
           COALESCE(AVG(total),0) as avg_ticket
    FROM orders
    WHERE status='CLOSED' AND DATE(created_at)='$today'
")->fetch();

$activeTables = $pdo->query("SELECT COUNT(*) as active FROM `tables` WHERE status='OCCUPIED'")->fetch();
$totalTables  = $pdo->query("SELECT COUNT(*) as total FROM `tables`")->fetch();

// --- Helper: rellena huecos en series de tiempo ---
function fillGaps(array $rows, string $period, ?string $from, ?string $to): array {
    $map = [];
    foreach ($rows as $r) { $map[$r['label']] = (float)$r['total']; }
    $out = [];
    switch ($period) {
        case 'daily':
            $cur = new DateTime($from ?? date('Y-m-d', strtotime('-6 days')));
            $end = new DateTime($to   ?? date('Y-m-d'));
            while ($cur <= $end) {
                $lbl = $cur->format('Y-m-d');
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
                $cur->modify('+1 day');
            }
            break;
        case 'weekly':
            $cur = new DateTime($from ?? date('Y-m-d', strtotime('-56 days')));
            $end = new DateTime($to   ?? date('Y-m-d'));
            $dow = (int)$cur->format('N');
            if ($dow > 1) $cur->modify('-'.($dow - 1).' days');
            while ($cur <= $end) {
                $lbl = $cur->format('Y-m-d');
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
                $cur->modify('+7 days');
            }
            break;
        case 'monthly':
            $cur = new DateTime($from ? date('Y-m-01', strtotime($from)) : date('Y-m-01', strtotime('-365 days')));
            $end = new DateTime($to   ? date('Y-m-01', strtotime($to))   : date('Y-m-01'));
            while ($cur <= $end) {
                $lbl = $cur->format('Y-m');
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
                $cur->modify('+1 month');
            }
            break;
        case 'annual':
            $fy = (int)($from ? date('Y', strtotime($from)) : date('Y') - 4);
            $ty = (int)($to   ? date('Y', strtotime($to))   : date('Y'));
            for ($y = $fy; $y <= $ty; $y++) {
                $lbl = (string)$y;
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
            }
            break;
    }
    return $out;
}

// --- Datos para gráficos (con gap-fill) ---
$d6  = date('Y-m-d', strtotime('-6 days'));
$d56 = date('Y-m-d', strtotime('-56 days'));
$d1y = date('Y-m-d', strtotime('-365 days'));
$d5y = date('Y-m-d', strtotime('-5 years'));

$chartDaily = fillGaps($pdo->query("
    SELECT DATE(created_at) as label, COALESCE(SUM(total),0) as total
    FROM orders WHERE status='CLOSED' AND DATE(created_at) >= '$d6'
    GROUP BY DATE(created_at) ORDER BY label ASC
")->fetchAll(PDO::FETCH_ASSOC), 'daily', null, null);

$chartWeekly = fillGaps($pdo->query("
    SELECT DATE_SUB(DATE(created_at), INTERVAL (DAYOFWEEK(created_at)+5)%7 DAY) as label,
           COALESCE(SUM(total),0) as total
    FROM orders WHERE status='CLOSED' AND DATE(created_at) >= '$d56'
    GROUP BY label ORDER BY label ASC
")->fetchAll(PDO::FETCH_ASSOC), 'weekly', null, null);

$chartMonthly = fillGaps($pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') as label, COALESCE(SUM(total),0) as total
    FROM orders WHERE status='CLOSED' AND DATE(created_at) >= '$d1y'
    GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY label ASC
")->fetchAll(PDO::FETCH_ASSOC), 'monthly', null, null);

$y5ago = date('Y') - 5;
$chartAnnual = fillGaps($pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y') as label, COALESCE(SUM(total),0) as total
    FROM orders WHERE status='CLOSED' AND YEAR(created_at) >= '$y5ago'
    GROUP BY DATE_FORMAT(created_at,'%Y') ORDER BY label ASC
")->fetchAll(PDO::FETCH_ASSOC), 'annual', null, null);

// Moneda base
$baseCurrency = $pdo->query("SELECT code, symbol FROM currencies WHERE is_system_base=1 LIMIT 1")->fetch();
$currSymbol = $baseCurrency ? htmlspecialchars($baseCurrency['symbol']) : '$';

$todayLabel = date('d \d\e F \d\e Y');
?>
<div class="animate-fade-in p-4 md:p-6">

    <!-- Encabezado -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Resumen Operativo</h2>
        <p class="text-sm text-gray-500"><?= $todayLabel ?></p>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">

        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wide">Ventas Día</div>
                <div class="text-xl font-bold text-gray-800 truncate"><?= $currSymbol ?><?= number_format($kpiDay['sales'], 2) ?></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2v1m-6 4h4m-4 4h4"/></svg>
            </div>
            <div>
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wide">Comandas</div>
                <div class="text-xl font-bold text-gray-800"><?= $kpiDay['orders'] ?></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            </div>
            <div>
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wide">Mesas Activas</div>
                <div class="text-xl font-bold text-gray-800"><?= $activeTables['active'] ?><span class="text-sm font-normal text-gray-400"> / <?= $totalTables['total'] ?></span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wide">Ticket Promedio</div>
                <div class="text-xl font-bold text-gray-800 truncate"><?= $currSymbol ?><?= number_format($kpiDay['avg_ticket'], 2) ?></div>
            </div>
        </div>

    </div>

    <!-- Gráficos de ventas -->
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 mb-8">

        <!-- Fila: título + tabs de período -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
            <h3 class="text-base font-bold text-gray-800">Ventas Históricas</h3>
            <div class="flex gap-1.5" id="chartTabBtns">
                <button onclick="switchAdminChart('daily')"   class="chart-tab px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors bg-primary text-white"   data-period="daily">Diario</button>
                <button onclick="switchAdminChart('weekly')"  class="chart-tab px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors bg-gray-100 text-gray-600 hover:bg-gray-200" data-period="weekly">Semanal</button>
                <button onclick="switchAdminChart('monthly')" class="chart-tab px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors bg-gray-100 text-gray-600 hover:bg-gray-200" data-period="monthly">Mensual</button>
                <button onclick="switchAdminChart('annual')"  class="chart-tab px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors bg-gray-100 text-gray-600 hover:bg-gray-200" data-period="annual">Anual</button>
            </div>
        </div>

        <!-- Filtro de fechas -->
        <div class="flex flex-wrap items-center gap-2 pb-4 border-b border-gray-100 mb-4">
            <span class="text-xs font-medium text-gray-400">Rango:</span>
            <input type="date" id="chartFrom"
                   class="text-sm border border-gray-200 rounded-lg px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary text-gray-700">
            <span class="text-xs text-gray-400">–</span>
            <input type="date" id="chartTo"
                   class="text-sm border border-gray-200 rounded-lg px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary text-gray-700">
            <button onclick="_applyChartFilter()"
                    class="px-3 py-1 bg-primary text-white text-sm rounded-lg font-semibold hover:bg-primary/90 transition-colors">
                Aplicar
            </button>
            <button onclick="_resetChartFilter()" id="chartClearBtn"
                    class="hidden px-3 py-1 bg-gray-100 text-gray-600 text-sm rounded-lg font-semibold hover:bg-gray-200 transition-colors">
                Limpiar
            </button>
            <span id="chartFilterBadge" class="hidden text-xs text-primary font-medium"></span>
        </div>

        <div style="position:relative;height:280px;">
            <canvas id="adminSalesChart"></canvas>
        </div>
    </div>

    <!-- Atajos Rápidos -->
    <?php if ($hasFullPlan): ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <button hx-get="actions/cashier/home.php" hx-target="#dashboard-content" hx-swap="innerHTML"
                class="bg-primary hover:bg-primary/90 text-white rounded-2xl p-6 shadow border border-transparent transition-all flex flex-col items-center justify-center gap-3 active:scale-95">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            <span class="font-semibold text-sm">Caja Rápida</span>
        </button>
        <button hx-get="actions/kitchen/home.php" hx-target="#dashboard-content" hx-swap="innerHTML"
                class="bg-white hover:bg-gray-50 text-gray-800 rounded-2xl p-6 shadow-sm border border-gray-100 transition-all flex flex-col items-center justify-center gap-3 active:scale-95">
            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <span class="font-semibold text-sm">Visor Cocina</span>
        </button>
    </div>
    <?php endif; ?>

</div>

<script>
(function () {
    // Datos pre-cargados (con gap-fill desde PHP)
    const _preloaded = {
        daily:   <?= json_encode(array_values($chartDaily)) ?>,
        weekly:  <?= json_encode(array_values($chartWeekly)) ?>,
        monthly: <?= json_encode(array_values($chartMonthly)) ?>,
        annual:  <?= json_encode(array_values($chartAnnual)) ?>
    };
    const _currSymbol = <?= json_encode($currSymbol) ?>;

    let _chart       = null;
    let _curPeriod   = 'daily';
    let _filtered    = false;

    // Formatea la etiqueta raw según el período
    function fmtLabel(raw, period) {
        if (period === 'annual') return raw;
        if (period === 'monthly') {
            const [y, m] = raw.split('-');
            return new Date(+y, +m - 1, 1).toLocaleDateString('es', { month: 'short', year: 'numeric' });
        }
        // daily / weekly: "15 Ene"
        const d = new Date(raw + 'T00:00:00');
        return d.toLocaleDateString('es', { day: '2-digit', month: 'short' });
    }

    function renderChart(rows) {
        const labels = rows.map(r => fmtLabel(r.label, _curPeriod));
        const data   = rows.map(r => parseFloat(r.total));

        if (_chart) { _chart.destroy(); _chart = null; }

        const ctx = document.getElementById('adminSalesChart');
        if (!ctx) return;

        _chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Ventas',
                    data,
                    backgroundColor: 'rgba(234,88,12,0.75)',
                    borderColor: 'rgba(234,88,12,1)',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' ' + _currSymbol + ctx.parsed.y.toLocaleString('es-VE', { minimumFractionDigits: 2 })
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 }, color: '#6b7280', maxRotation: 45 }
                    },
                    y: {
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: {
                            font: { size: 11 }, color: '#6b7280',
                            callback: v => _currSymbol + v.toLocaleString('es-VE')
                        },
                        beginAtZero: true
                    }
                }
            }
        });
    }

    function setActivePeriodTab(period) {
        document.querySelectorAll('#chartTabBtns .chart-tab').forEach(btn => {
            const on = btn.dataset.period === period;
            btn.classList.toggle('bg-primary',          on);
            btn.classList.toggle('text-white',          on);
            btn.classList.toggle('bg-gray-100',        !on);
            btn.classList.toggle('text-gray-600',      !on);
            btn.classList.toggle('hover:bg-gray-200',  !on);
        });
    }

    window.switchAdminChart = function (period) {
        _curPeriod = period;
        setActivePeriodTab(period);
        if (_filtered) {
            // Hay filtro activo → refetch con las mismas fechas
            const from = document.getElementById('chartFrom').value;
            const to   = document.getElementById('chartTo').value;
            fetchAndRender(period, from, to);
        } else {
            renderChart(_preloaded[period]);
        }
    };

    function fetchAndRender(period, from, to) {
        let url = 'actions/admin/chart_data.php?period=' + period;
        if (from) url += '&from=' + from;
        if (to)   url += '&to='   + to;
        fetch(url)
            .then(r => r.json())
            .then(json => renderChart(json.rows))
            .catch(() => renderChart(_preloaded[period]));
    }

    window._applyChartFilter = function () {
        const from = document.getElementById('chartFrom').value;
        const to   = document.getElementById('chartTo').value;
        if (!from && !to) return;
        _filtered = true;
        document.getElementById('chartClearBtn').classList.remove('hidden');
        const badge = document.getElementById('chartFilterBadge');
        badge.classList.remove('hidden');
        badge.textContent = (from || '…') + ' → ' + (to || '…');
        fetchAndRender(_curPeriod, from, to);
    };

    window._resetChartFilter = function () {
        _filtered = false;
        document.getElementById('chartFrom').value = '';
        document.getElementById('chartTo').value   = '';
        document.getElementById('chartClearBtn').classList.add('hidden');
        document.getElementById('chartFilterBadge').classList.add('hidden');
        renderChart(_preloaded[_curPeriod]);
    };

    // Inicializar
    function init() {
        if (typeof Chart !== 'undefined') {
            renderChart(_preloaded['daily']);
        } else {
            const iv = setInterval(() => {
                if (typeof Chart !== 'undefined') { clearInterval(iv); renderChart(_preloaded['daily']); }
            }, 50);
        }
    }
    init();
})();
</script>
