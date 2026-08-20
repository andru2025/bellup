<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'KITCHEN']);

$pdo = getDB();

// Fetch stations
$stations = $pdo->query("SELECT * FROM preparation_stations WHERE active = 1 ORDER BY name")->fetchAll();

$userStationId = $_SESSION['station_id'] ?? null;

$typeLabels = ['DINE_IN'=>'Mesa','DIRECT'=>'Directa','DELIVERY'=>'Delivery'];
$typeColors = ['DINE_IN'=>'bg-blue-100 text-blue-700','DIRECT'=>'bg-emerald-100 text-emerald-700','DELIVERY'=>'bg-purple-100 text-purple-700'];
?>
<div class="animate-fade-in p-4 md:p-6 flex flex-col h-full" id="kitchen-module">

    <!-- Header -->
    <div class="mb-4 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <h2 class="text-xl font-bold text-gray-800">Cocina / Preparación</h2>
            <div id="kitchen-new-badge" class="hidden px-2 py-1 bg-red-500 text-white text-xs font-bold rounded-full animate-pulse">
                NUEVO
            </div>
        </div>
        
        <div class="flex items-center gap-3 w-full sm:w-auto">
            <label class="text-sm font-bold text-gray-600 whitespace-nowrap">Área:</label>
            <select id="kitchen-station-select" onchange="window.forceKitchenPoll()" class="w-full sm:w-48 bg-white border border-gray-200 py-2 px-3 rounded-xl text-sm font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm">
                <?php if (!$userStationId): ?>
                    <option value="">Todas las áreas</option>
                <?php endif; ?>
                <?php foreach($stations as $s): ?>
                    <option value="<?= htmlspecialchars($s['id']) ?>" <?= $s['id'] === $userStationId ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button hx-get="actions/kitchen/history.php" hx-target="#modal-container" class="bg-gray-100 hover:bg-gray-200 text-gray-600 p-2 rounded-xl transition-colors" title="Ver Completados">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </button>
        </div>
    </div>

    <!-- Orders Container -->
    <div id="kitchen-orders-container" class="flex-grow overflow-y-auto grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-4 pb-20 content-start">
        <div class="text-center text-gray-400 py-12 col-span-full" id="kitchen-empty-state">
            <svg class="w-16 h-16 mx-auto mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            <p>No hay pedidos pendientes en esta área.</p>
        </div>
    </div>

</div>

<!-- Audio for notification -->
<audio id="kitchen-audio" preload="auto">
    <!-- Using a generic bell sound (Data URI could be used, or a simple path if exists. Assuming standard html5 behavior) -->
    <source src="data:audio/mp3;base64,//NExAAAAANIAAAAAExBTUUzLjEwMKqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqq//NExAAAAANIAAAAAExBTUUzLjEwMKqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqq" type="audio/mpeg">
</audio>

