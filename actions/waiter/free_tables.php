<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'WAITER']);

$pdo = getDB();

// List free tables for the change-table selector
$tables = $pdo->query("SELECT t.*, a.name as area_name FROM `tables` t JOIN areas a ON t.area_id = a.id WHERE t.status = 'FREE' ORDER BY a.name, t.number + 0")->fetchAll();

if (empty($tables)) {
    echo '<p class="text-center text-gray-400 text-sm py-4">No hay mesas libres disponibles.</p>';
    echo '<button onclick="document.getElementById(\'change-table-modal\').classList.add(\'hidden\')" class="w-full mt-2 py-2 bg-gray-100 text-gray-600 rounded-xl text-sm font-bold">Cerrar</button>';
} else {
    echo '<div class="grid grid-cols-3 gap-2 mb-3">';
    foreach ($tables as $t) {
        echo '<button onclick="doChangeTable(\'' . htmlspecialchars($t['id']) . '\',\'' . htmlspecialchars($t['number']) . '\',\'' . htmlspecialchars($t['area_name']) . '\')" 
                class="flex flex-col items-center p-3 rounded-xl border border-gray-200 hover:border-emerald-400 hover:bg-emerald-50 transition-colors">
                <div class="w-10 h-10 rounded-full bg-emerald-500 flex items-center justify-center mb-1">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M3 14h18M5 18l-2 3m16-3l2 3M5 6l-2-3m16 3l2-3"></path></svg>
                </div>
                <span class="font-bold text-xs text-gray-800">Mesa ' . htmlspecialchars($t['number']) . '</span>
                <span class="text-[9px] text-gray-400">' . htmlspecialchars($t['area_name']) . '</span>
              </button>';
    }
    echo '</div>';
    echo '<button onclick="document.getElementById(\'change-table-modal\').classList.add(\'hidden\')" class="w-full py-2 bg-gray-100 text-gray-600 rounded-xl text-sm font-bold">Cancelar</button>';
}
