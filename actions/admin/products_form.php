<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
$product = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

$stmt = $pdo->query("SELECT * FROM preparation_stations ORDER BY name");
$stations = $stmt->fetchAll();

$stmt = $pdo->query("SELECT name FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Individual products for the sub_product_id selector (exclude the product being edited and other packages)
$unitProductsQuery = "SELECT id, name, category FROM products WHERE is_package = 0";
$unitProductsParams = [];
if ($id) {
    $unitProductsQuery .= " AND id != ?";
    $unitProductsParams[] = $id;
}
$unitProductsQuery .= " ORDER BY name";
$unitStmt = $pdo->prepare($unitProductsQuery);
$unitStmt->execute($unitProductsParams);
$unitProducts = $unitStmt->fetchAll();
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden animate-slide-up transform transition-all">
        
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div>
                <h3 class="text-xl font-bold text-gray-800"><?= $product ? 'Editar Producto' : 'Nuevo Producto' ?></h3>
                <p class="text-xs text-gray-500">Configure los detalles, foto y precios.</p>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="p-6 overflow-y-auto flex-grow">
            <!-- IMPORTANT: hx-encoding="multipart/form-data" for file upload -->
            <form id="productForm" hx-post="actions/admin/products_save.php" hx-encoding="multipart/form-data" hx-target="#modal-container" hx-swap="innerHTML" class="space-y-6">
                <?php if ($product): ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']) ?>">
                <?php endif; ?>

                <div class="flex flex-col md:flex-row gap-6">
                    <!-- Columna de Foto -->
                    <div class="w-full md:w-1/3 flex flex-col items-center">
                        <label class="block text-sm font-bold text-gray-700 mb-2 w-full text-center">Foto Principal</label>
                        <div class="w-32 h-32 rounded-2xl border-2 border-dashed border-gray-300 flex items-center justify-center relative overflow-hidden bg-gray-50 group hover:border-primary transition-colors cursor-pointer" onclick="document.getElementById('imageUpload').click()">
                            <?php if ($product && $product['image_url']): ?>
                                <img src="<?= htmlspecialchars($product['image_url']) ?>" id="previewImage" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                </div>
                            <?php else: ?>
                                <img src="" id="previewImage" class="w-full h-full object-cover hidden">
                                <svg class="w-10 h-10 text-gray-400 group-hover:text-primary transition-colors" id="placeholderIcon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <?php endif; ?>
                            <input type="file" name="image" id="imageUpload" accept="image/jpeg, image/png, image/webp" class="hidden" onchange="previewFile()">
                        </div>
                        <p class="text-[10px] text-gray-400 mt-2 text-center">JPG, PNG o WebP<br>Max 2MB.</p>
                    </div>

                    <!-- Resto de Campos -->
                    <div class="w-full md:w-2/3 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nombre</label>
                            <input type="text" name="name" required value="<?= htmlspecialchars($product['name'] ?? '') ?>" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm font-medium">
                        </div>
                        
                        <div class="relative">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700">Categoría</label>
                                <button type="button" 
                                        hx-get="actions/admin/categories_manager.php"
                                        hx-target="#modal-container"
                                        class="text-[10px] text-primary font-bold hover:underline">
                                    + Gestionar
                                </button>
                            </div>
                            <select name="category" required class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm">
                                <option value="" disabled <?= !$product ? 'selected' : '' ?>>Seleccione una categoría...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= ($product && $product['category'] === $cat) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Precio ($)</label>
                            <input type="number" step="0.01" min="0" name="price" required value="<?= htmlspecialchars($product['price'] ?? '0.00') ?>" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm font-mono font-bold">
                        </div>

                        <!-- Nueva fila de stock (Ocupará dos columnas en desktop combinándose con precio) -->
                        <div class="flex gap-2">
                            <div class="w-1/2">
                                <label class="block text-xs font-bold text-gray-400 mb-1">Stock Actual</label>
                                <input type="text" disabled value="<?= htmlspecialchars($product['stock'] ?? '0') ?>" class="w-full bg-gray-100 border-transparent text-gray-500 py-2.5 px-3 rounded-xl font-mono text-center font-bold cursor-not-allowed">
                            </div>
                            <div class="w-1/2">
                                <label class="block text-xs font-bold text-green-600 mb-1">Sumar Stock (+)</label>
                                <input type="number" min="0" step="1" name="add_stock" value="0" class="w-full bg-green-50 border border-green-200 text-green-700 py-2.5 px-3 rounded-xl focus:border-green-500 focus:ring-1 focus:ring-green-500 text-center font-mono font-bold">
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700">Área de Preparación</label>
                                <button type="button" 
                                        hx-get="actions/admin/stations_manager.php"
                                        hx-target="#modal-container"
                                        class="text-[10px] text-emerald-600 font-bold hover:underline">
                                    + Gestionar
                                </button>
                            </div>
                            <select name="station_id" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm">
                                <option value="" <?= (!$product || !$product['station_id']) ? 'selected' : '' ?>>— Ninguna Área</option>
                                <?php foreach ($stations as $station): ?>
                                    <option value="<?= htmlspecialchars($station['id']) ?>" <?= ($product && $product['station_id'] === $station['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($station['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Descripción</label>
                    <textarea name="description" rows="2" class="w-full bg-gray-50 border border-gray-200 py-2 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>

                <div class="flex gap-4">
                    <label class="flex items-center gap-2 cursor-pointer p-3 border border-gray-100 rounded-xl hover:bg-gray-50 flex-1">
                        <input type="checkbox" name="is_available" value="1" <?= (!$product || $product['is_available']) ? 'checked' : '' ?> class="w-4 h-4 text-primary rounded border-gray-300">
                        <span class="text-sm font-bold text-gray-700">Disponible</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer p-3 border border-gray-100 rounded-xl hover:bg-gray-50 flex-1">
                        <input type="checkbox" name="allow_extras" value="1" <?= ($product && $product['allow_extras']) ? 'checked' : '' ?> class="w-4 h-4 text-primary rounded border-gray-300">
                        <span class="text-sm font-bold text-gray-700">Permite Extras</span>
                    </label>
                </div>

                <!-- Sección Paquete/Caja -->
                <div class="border border-gray-100 rounded-2xl overflow-hidden">
                    <label class="flex items-center gap-3 cursor-pointer px-4 py-3 hover:bg-gray-50 transition-colors"
                           onclick="togglePkgSection(this)">
                        <input type="checkbox" name="is_package" id="is_package_check" value="1"
                               <?= ($product && !empty($product['is_package'])) ? 'checked' : '' ?>
                               class="w-4 h-4 text-violet-600 rounded border-gray-300"
                               onclick="event.stopPropagation(); togglePkgSection(this.closest('label'))">
                        <div>
                            <span class="text-sm font-bold text-gray-700">Es un Paquete / Caja</span>
                            <p class="text-[10px] text-gray-400 mt-0.5">Activa si este producto representa una caja de unidades (ej: caja de 24 botellas).</p>
                        </div>
                        <span class="ml-auto text-[10px] font-bold bg-violet-100 text-violet-600 px-2 py-0.5 rounded-full">CAJA</span>
                    </label>
                    <div id="pkg-fields" class="<?= ($product && !empty($product['is_package'])) ? '' : 'hidden' ?> border-t border-gray-100 px-4 py-4 bg-violet-50/30 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Unidades por Paquete</label>
                            <input type="number" name="units_per_package" id="units_per_package" min="1" step="1"
                                   value="<?= htmlspecialchars((string)($product['units_per_package'] ?? 1)) ?>"
                                   class="w-full bg-white border border-violet-200 py-2.5 px-3 rounded-xl focus:border-violet-400 focus:ring-1 focus:ring-violet-300 text-sm font-mono font-bold"
                                   placeholder="Ej: 24">
                            <p class="text-[10px] text-gray-400 mt-1">¿Cuántas unidades individuales trae este paquete?</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Producto Individual Vinculado</label>
                            <select name="sub_product_id" id="sub_product_id"
                                    class="w-full bg-white border border-violet-200 py-2.5 px-3 rounded-xl focus:border-violet-400 focus:ring-1 focus:ring-violet-300 text-sm">
                                <option value="">— Ninguno —</option>
                                <?php foreach ($unitProducts as $up): ?>
                                    <option value="<?= htmlspecialchars($up['id']) ?>"
                                        <?= ($product && ($product['sub_product_id'] ?? '') === $up['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($up['name']) ?>
                                        <?= $up['category'] ? ' (' . htmlspecialchars($up['category']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-[10px] text-gray-400 mt-1">Al vender el producto individual y quedarse sin stock, se abre automáticamente una de estas cajas.</p>
                        </div>
                    </div>
                </div>

                <?php if ($product && $product['allow_extras']): ?>
                <div class="border-t border-gray-100 pt-4 mt-2">
                    <button type="button" 
                            hx-get="actions/admin/products_extras.php?id=<?= urlencode($product['id']) ?>" 
                            hx-target="#modal-container"
                            class="w-full bg-orange-50 text-orange-600 hover:bg-orange-100 border border-orange-200 font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors flex items-center justify-center gap-2 text-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                        Configurar Adicionales/Extras
                    </button>
                    <p class="text-xs text-center text-gray-400 mt-2">Configure ingredientes extras y sus precios unitarios.</p>
                </div>
                <?php endif; ?>

            </form>
        </div>
        
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3 flex-shrink-0">
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="px-5 py-2 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-100 transition-colors text-sm">Cancelar</button>
            <button onclick="document.getElementById('productForm').requestSubmit()" class="bg-primary hover:bg-primary/90 text-white font-bold py-2 px-6 rounded-xl shadow-sm transition-all text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                Guardar
            </button>
        </div>
    </div>
    
    <script>
        function togglePkgSection(labelEl) {
            const cb     = labelEl.querySelector('#is_package_check') || document.getElementById('is_package_check');
            const fields = document.getElementById('pkg-fields');
            const checked = cb.checked;
            fields.classList.toggle('hidden', !checked);
            if (checked) {
                document.getElementById('units_per_package').focus();
            }
        }

        function previewFile() {
            const preview = document.getElementById('previewImage');
            const placeholder = document.getElementById('placeholderIcon');
            const file = document.querySelector('input[type=file]').files[0];
            const reader = new FileReader();

            reader.addEventListener("load", function () {
                preview.src = reader.result;
                preview.classList.remove('hidden');
                if(placeholder) placeholder.classList.add('hidden');
            }, false);

            if (file) {
                reader.readAsDataURL(file);
            }
        }
    </script>
    <style>
        .animate-slide-up { animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>

