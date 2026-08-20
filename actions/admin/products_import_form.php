<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$stations = $pdo->query(
    "SELECT name FROM preparation_stations WHERE active = 1 ORDER BY name"
)->fetchAll(PDO::FETCH_COLUMN);
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md flex flex-col overflow-hidden animate-slide-up">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-emerald-50 text-emerald-500 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"></path></svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Importar Productos</h3>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''"
                    class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Cuerpo -->
        <div class="p-6 space-y-5">

            <!-- Paso 1: Descargar plantilla -->
            <div class="bg-blue-50 border border-blue-100 rounded-2xl p-4">
                <div class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-500 text-white text-xs font-bold rounded-full flex items-center justify-center mt-0.5">1</span>
                    <div class="flex-1">
                        <div class="text-sm font-bold text-blue-800 mb-1">Descarga la plantilla Excel</div>
                        <p class="text-xs text-blue-600 mb-3">Llena la plantilla con tus productos. La fila 2 es de ayuda y la fila 3 es un ejemplo — puedes eliminarlas.</p>
                        <a href="actions/admin/products_template.php" target="_blank"
                           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            Descargar plantilla_productos.xlsx
                        </a>
                    </div>
                </div>
            </div>

            <!-- Estaciones disponibles -->
            <?php if (!empty($stations)): ?>
            <div class="bg-amber-50 border border-amber-100 rounded-xl p-3">
                <div class="text-[10px] font-bold text-amber-600 uppercase mb-1">Estaciones de preparación disponibles</div>
                <div class="flex flex-wrap gap-1">
                    <?php foreach ($stations as $s): ?>
                        <span class="text-xs bg-amber-100 text-amber-700 font-medium px-2 py-0.5 rounded"><?= htmlspecialchars($s) ?></span>
                    <?php endforeach; ?>
                </div>
                <p class="text-[10px] text-amber-500 mt-1">Usa exactamente estos nombres en la columna <strong>estacion_nombre</strong>.</p>
            </div>
            <?php endif; ?>

            <!-- Columnas de paquetes -->
            <div class="bg-purple-50 border border-purple-100 rounded-xl p-3">
                <div class="text-[10px] font-bold text-purple-600 uppercase mb-1">Columnas de cajas / paquetes (opcionales)</div>
                <p class="text-[10px] text-purple-500 leading-relaxed">
                    <strong>es_paquete</strong>: 1 si el producto es una caja, 0 si es unidad individual.<br>
                    <strong>unidades_por_paquete</strong>: cuántas unidades trae la caja (ej. 24).<br>
                    <strong>producto_unidad_nombre</strong>: nombre exacto del producto-unidad que contiene esta caja. Puede estar en la misma hoja o ya existir en el catálogo.
                </p>
            </div>

            <!-- Paso 2: Subir archivo -->
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-gray-700 text-white text-xs font-bold rounded-full flex items-center justify-center">2</span>
                    <span class="text-sm font-bold text-gray-700">Sube el archivo llenado</span>
                </div>

                <form id="import-form"
                      hx-post="actions/admin/products_import.php"
                      hx-target="#modal-container"
                      hx-swap="innerHTML"
                      hx-encoding="multipart/form-data"
                      class="space-y-3">

                    <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-200 rounded-2xl bg-gray-50 hover:bg-gray-100 cursor-pointer transition-colors relative">
                        <svg class="w-8 h-8 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                        <span id="import-file-label" class="text-sm text-gray-400 font-medium">Haz clic para seleccionar el archivo</span>
                        <span class="text-xs text-gray-300 mt-1">Formato: .xlsx o .csv</span>
                        <input type="file" name="archivo" id="import-file" accept=".xlsx,.csv"
                               onchange="document.getElementById('import-file-label').textContent = this.files[0]?.name || 'Haz clic para seleccionar'"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                    </label>

                    <div id="import-feedback"></div>

                    <div class="flex gap-3 pt-1">
                        <button type="button" onclick="document.getElementById('modal-container').innerHTML = ''"
                                class="flex-1 px-4 py-2.5 border border-gray-200 text-gray-600 font-bold rounded-xl hover:bg-gray-50 text-sm">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="flex-1 bg-primary hover:bg-primary/90 text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"></path></svg>
                            Importar Productos
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>
