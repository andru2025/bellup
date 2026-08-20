<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$preselect = $_GET['product_id'] ?? '';

$products = $pdo->query("
    SELECT p.id, p.name, p.category, p.stock, p.is_package, p.units_per_package,
           pu.name AS unit_name
    FROM products p
    LEFT JOIN products pu ON p.sub_product_id = pu.id
    ORDER BY p.name ASC
")->fetchAll();

$productsJson = json_encode(array_map(fn($p) => [
    'id'              => $p['id'],
    'name'            => $p['name'],
    'category'        => $p['category'] ?? '',
    'stock'           => (int)$p['stock'],
    'is_package'      => (int)$p['is_package'],
    'units_per_pkg'   => (int)$p['units_per_package'],
    'unit_name'       => $p['unit_name'] ?? '',
], $products), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);

$preselectJson = $preselect ? json_encode($preselect, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null';
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-start justify-center p-4 pt-6 animate-fade-in overflow-y-auto"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl flex flex-col overflow-hidden animate-slide-up mb-8">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50 flex-shrink-0">
            <h3 class="text-lg font-bold text-gray-800">Registrar Compra de Inventario</h3>
            <button onclick="document.getElementById('modal-container').innerHTML = ''"
                    class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Cuerpo: dos columnas -->
        <div class="flex flex-col lg:flex-row min-h-0">

            <!-- Col izquierda: selector de producto -->
            <div class="lg:w-1/2 border-b lg:border-b-0 lg:border-r border-gray-100 flex flex-col">
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/50">
                    <h4 class="text-xs font-bold text-gray-500 uppercase">Seleccionar Producto</h4>
                </div>

                <!-- Búsqueda -->
                <div class="px-5 py-3 border-b border-gray-100">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <input type="text" id="sp-search"
                               placeholder="Buscar producto..."
                               oninput="spOnSearch(this.value)"
                               class="w-full pl-8 pr-3 py-2 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    </div>
                </div>

                <!-- Lista de productos -->
                <div id="sp-product-list" class="flex-1 overflow-y-auto divide-y divide-gray-50" style="max-height:280px"></div>

                <!-- Paginación lista -->
                <div id="sp-list-pagination" class="px-5 py-2 border-t border-gray-100 flex items-center justify-between"></div>

                <!-- Campos del item a agregar -->
                <div id="sp-add-form" class="px-5 py-4 border-t border-gray-100 bg-gray-50/30 hidden">
                    <div class="mb-3">
                        <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Producto seleccionado</div>
                        <div id="sp-selected-name" class="text-sm font-bold text-gray-800 truncate"></div>
                        <div id="sp-selected-stock" class="text-[10px] text-gray-400 mt-0.5"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div>
                            <label id="sp-qty-label" class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cantidad</label>
                            <input type="number" id="sp-qty" min="1" step="1" placeholder="0"
                                   oninput="spUpdatePreview()"
                                   class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Costo Unit. ($)</label>
                            <input type="number" id="sp-cost" min="0" step="0.01" placeholder="0.00"
                                   oninput="spUpdatePreview()"
                                   class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                    </div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs text-gray-400">Subtotal:</span>
                        <span id="sp-preview-total" class="text-sm font-bold font-mono text-emerald-600">$0.00</span>
                    </div>
                    <button type="button" onclick="spAddItem()"
                            class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-2 px-4 rounded-xl text-sm flex items-center justify-center gap-2 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Agregar a la lista
                    </button>
                    <div id="sp-add-error" class="mt-2 text-xs text-red-500 font-bold hidden"></div>
                </div>
            </div>

            <!-- Col derecha: carrito de items -->
            <div class="lg:w-1/2 flex flex-col">
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                    <h4 class="text-xs font-bold text-gray-500 uppercase">Items a Ingresar</h4>
                    <span id="sp-cart-count" class="text-xs text-gray-400 font-medium">0 productos</span>
                </div>

                <!-- Lista del carrito -->
                <div id="sp-cart-list" class="flex-1 overflow-y-auto" style="max-height:320px">
                    <div id="sp-cart-empty" class="flex flex-col items-center justify-center h-full py-10 text-gray-300">
                        <svg class="w-10 h-10 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <p class="text-sm">Agrega productos desde la lista</p>
                    </div>
                </div>

                <!-- Total general + notas -->
                <div class="px-5 py-4 border-t border-gray-100 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-gray-600">Total general</span>
                        <span id="sp-grand-total" class="text-lg font-bold font-mono text-emerald-600">$0.00</span>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Notas (opcional)</label>
                        <textarea id="sp-notes" rows="2" placeholder="Proveedor, factura, observaciones..."
                                  class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary resize-none"></textarea>
                    </div>
                </div>

                <!-- Feedback del servidor -->
                <div id="sp-form-feedback" class="px-5 pb-2"></div>

                <!-- Botones -->
                <div class="px-5 pb-5 flex gap-3">
                    <button type="button" onclick="document.getElementById('modal-container').innerHTML = ''"
                            class="flex-1 px-4 py-2.5 border border-gray-200 text-gray-600 font-bold rounded-xl hover:bg-gray-50 text-sm">
                        Cancelar
                    </button>
                    <button type="button" id="sp-submit-btn" onclick="spSubmit()" disabled
                            class="flex-1 bg-primary hover:bg-primary/90 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span id="sp-submit-label">Registrar Ingreso</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario hidden para el envío HTMX -->
    <form id="sp-hidden-form"
          hx-post="actions/admin/stock_save.php"
          hx-target="#sp-form-feedback"
          hx-swap="innerHTML"
          style="display:none">
    </form>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
        .sp-product-row.selected { background: #fef3c7; }
    </style>
    <script>
    (function() {
        const SP_PRODUCTS = <?= $productsJson ?>;
        const SP_PRESELECT = <?= $preselectJson ?>;
        const SP_PAGE_SIZE = 8;

        let spQuery     = '';
        let spPage      = 1;
        let spItems     = [];
        let spSelected  = null; // { id, name, category, stock }

        function spNormalize(s) {
            return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
        }

        function spFiltered() {
            if (!spQuery) return SP_PRODUCTS;
            const q = spNormalize(spQuery);
            return SP_PRODUCTS.filter(p =>
                spNormalize(p.name).includes(q) || spNormalize(p.category).includes(q)
            );
        }

        function spRenderList() {
            const list = document.getElementById('sp-product-list');
            const pagEl = document.getElementById('sp-list-pagination');
            const filtered = spFiltered();
            const totalPages = Math.max(1, Math.ceil(filtered.length / SP_PAGE_SIZE));
            if (spPage > totalPages) spPage = totalPages;
            const start = (spPage - 1) * SP_PAGE_SIZE;
            const page  = filtered.slice(start, start + SP_PAGE_SIZE);

            if (!page.length) {
                list.innerHTML = '<div class="px-5 py-8 text-center text-sm text-gray-400">Sin resultados</div>';
                pagEl.innerHTML = '';
                return;
            }

            list.innerHTML = page.map(p => {
                const isSelected = spSelected && spSelected.id === p.id;
                const stockNum   = p.stock;
                const stockLabel = p.is_package ? `${stockNum} caj.` : `${stockNum} uds`;
                const stockBadge = stockNum <= 5
                    ? `<span class="text-[10px] font-bold px-1.5 py-0.5 bg-red-100 text-red-600 rounded">${stockLabel}</span>`
                    : `<span class="text-[10px] font-bold px-1.5 py-0.5 bg-emerald-100 text-emerald-700 rounded">${stockLabel}</span>`;
                const pkgBadge   = p.is_package
                    ? `<span class="text-[10px] font-bold px-1.5 py-0.5 bg-violet-100 text-violet-600 rounded">CAJA ×${p.units_per_pkg}</span>`
                    : '';
                return `
                    <div class="sp-product-row flex items-center justify-between gap-2 px-5 py-2.5 hover:bg-gray-50 cursor-pointer transition-colors ${isSelected ? 'selected' : ''}"
                         onclick="spSelectProduct('${p.id}')">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-gray-800 truncate flex items-center gap-1.5">
                                ${p.name} ${pkgBadge}
                            </div>
                            ${p.category ? `<div class="text-[10px] text-gray-400">${p.category}</div>` : ''}
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            ${stockBadge}
                            <svg class="w-4 h-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </div>
                    </div>`;
            }).join('');

            // Paginación
            if (totalPages <= 1) {
                pagEl.innerHTML = '';
                return;
            }
            let btns = '';
            if (spPage > 1) btns += `<button onclick="spGoPage(${spPage-1})" class="px-2.5 py-1 text-xs bg-white border border-gray-200 rounded-lg hover:bg-gray-50 font-bold">‹</button>`;
            for (let i = Math.max(1, spPage-1); i <= Math.min(totalPages, spPage+1); i++) {
                btns += `<button onclick="spGoPage(${i})" class="px-2.5 py-1 text-xs rounded-lg font-bold ${i===spPage?'bg-primary text-white':'bg-white border border-gray-200 hover:bg-gray-50'}">${i}</button>`;
            }
            if (spPage < totalPages) btns += `<button onclick="spGoPage(${spPage+1})" class="px-2.5 py-1 text-xs bg-white border border-gray-200 rounded-lg hover:bg-gray-50 font-bold">›</button>`;
            pagEl.innerHTML = `
                <span class="text-[10px] text-gray-400">${filtered.length} productos</span>
                <div class="flex gap-1">${btns}</div>`;
        }

        function spSelectProduct(id) {
            const prod = SP_PRODUCTS.find(p => p.id === id);
            if (!prod) return;
            spSelected = prod;

            const stockLabel = prod.is_package ? prod.stock + ' cajas' : prod.stock + ' uds';
            document.getElementById('sp-selected-name').textContent = prod.name + (prod.category ? ' · ' + prod.category : '');
            document.getElementById('sp-selected-stock').textContent = 'Stock actual: ' + stockLabel;

            // Package hint
            let pkgHint = document.getElementById('sp-pkg-hint');
            if (!pkgHint) {
                pkgHint = document.createElement('div');
                pkgHint.id = 'sp-pkg-hint';
                pkgHint.className = 'mt-1 text-[10px] font-bold text-violet-600 hidden';
                document.getElementById('sp-selected-stock').insertAdjacentElement('afterend', pkgHint);
            }
            if (prod.is_package && prod.units_per_pkg > 1) {
                pkgHint.textContent = '1 caja = ' + prod.units_per_pkg + ' uds de "' + prod.unit_name + '"';
                pkgHint.classList.remove('hidden');
                document.getElementById('sp-qty-label').textContent = 'Cantidad (cajas)';
            } else {
                pkgHint.classList.add('hidden');
                document.getElementById('sp-qty-label').textContent = 'Cantidad';
            }

            document.getElementById('sp-add-form').classList.remove('hidden');
            document.getElementById('sp-qty').value  = '';
            document.getElementById('sp-cost').value = '';
            document.getElementById('sp-preview-total').textContent = '$0.00';
            document.getElementById('sp-add-error').classList.add('hidden');
            spRenderList();
            document.getElementById('sp-qty').focus();
        }

        function spGoPage(n) {
            spPage = n;
            spRenderList();
        }

        window.spOnSearch = function(val) {
            spQuery = val;
            spPage  = 1;
            spRenderList();
        };

        window.spUpdatePreview = function() {
            const q = parseFloat(document.getElementById('sp-qty').value)  || 0;
            const c = parseFloat(document.getElementById('sp-cost').value) || 0;
            document.getElementById('sp-preview-total').textContent = '$' + (q * c).toFixed(2);
        };

        window.spSelectProduct = spSelectProduct;
        window.spGoPage        = spGoPage;

        window.spAddItem = function() {
            const errEl = document.getElementById('sp-add-error');
            errEl.classList.add('hidden');
            if (!spSelected) return;
            const qty  = parseInt(document.getElementById('sp-qty').value)   || 0;
            const cost = parseFloat(document.getElementById('sp-cost').value) ?? -1;
            if (qty < 1)   { errEl.textContent = 'La cantidad debe ser al menos 1.';         errEl.classList.remove('hidden'); return; }
            if (cost < 0)  { errEl.textContent = 'El costo unitario no puede ser negativo.'; errEl.classList.remove('hidden'); return; }

            spItems.push({ productId: spSelected.id, name: spSelected.name, qty, cost, isPackage: spSelected.is_package, unitsPkg: spSelected.units_per_pkg });
            spRenderCart();
            // Limpiar campos pero mantener el producto seleccionado para agilizar
            document.getElementById('sp-qty').value  = '';
            document.getElementById('sp-cost').value = '';
            document.getElementById('sp-preview-total').textContent = '$0.00';
            document.getElementById('sp-qty').focus();
        };

        window.spRemoveItem = function(idx) {
            spItems.splice(idx, 1);
            spRenderCart();
        };

        function spRenderCart() {
            const cartEl   = document.getElementById('sp-cart-list');
            const emptyEl  = document.getElementById('sp-cart-empty');
            const countEl  = document.getElementById('sp-cart-count');
            const totalEl  = document.getElementById('sp-grand-total');
            const submitEl = document.getElementById('sp-submit-btn');
            const labelEl  = document.getElementById('sp-submit-label');

            countEl.textContent = spItems.length + (spItems.length === 1 ? ' producto' : ' productos');
            submitEl.disabled   = spItems.length === 0;
            labelEl.textContent = spItems.length > 0 ? `Registrar Ingreso (${spItems.length})` : 'Registrar Ingreso';

            if (!spItems.length) {
                emptyEl.style.display = 'flex';
                // Remove rows if any
                cartEl.querySelectorAll('.sp-cart-row').forEach(el => el.remove());
                totalEl.textContent = '$0.00';
                return;
            }

            emptyEl.style.display = 'none';

            let grandTotal = 0;
            const rows = spItems.map((item, i) => {
                const sub = item.qty * item.cost;
                grandTotal += sub;
                return `
                    <div class="sp-cart-row flex items-center gap-3 px-5 py-2.5 border-b border-gray-50 last:border-b-0">
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-bold text-gray-800 truncate">${item.name}</div>
                            <div class="text-[10px] text-gray-400">${item.qty} ${item.isPackage ? 'caj.' : 'uds'} × $${item.cost.toFixed(2)}</div>
                        </div>
                        <span class="text-sm font-bold font-mono text-gray-700 flex-shrink-0">$${sub.toFixed(2)}</span>
                        <button type="button" onclick="spRemoveItem(${i})"
                                class="p-1 text-gray-300 hover:text-red-400 flex-shrink-0 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>`;
            }).join('');

            // Replace rows while keeping emptyEl
            cartEl.querySelectorAll('.sp-cart-row').forEach(el => el.remove());
            emptyEl.insertAdjacentHTML('afterend', rows);
            totalEl.textContent = '$' + grandTotal.toFixed(2);
        }

        window.spSubmit = function() {
            if (!spItems.length) return;
            const form  = document.getElementById('sp-hidden-form');
            const notes = document.getElementById('sp-notes').value.trim();

            // Limpiar inputs anteriores
            form.querySelectorAll('input[name^="items"], input[name="notes"]').forEach(el => el.remove());

            spItems.forEach((item, i) => {
                const makeInput = (name, value) => {
                    const inp = document.createElement('input');
                    inp.type  = 'hidden';
                    inp.name  = name;
                    inp.value = value;
                    form.appendChild(inp);
                };
                makeInput(`items[${i}][product_id]`, item.productId);
                makeInput(`items[${i}][quantity]`,   item.qty);
                makeInput(`items[${i}][unit_cost]`,  item.cost);
            });

            if (notes) {
                const n = document.createElement('input');
                n.type = 'hidden'; n.name = 'notes'; n.value = notes;
                form.appendChild(n);
            }

            htmx.process(form);
            htmx.trigger(form, 'submit');
        };

        // Cerrar modal solo cuando el servidor confirma el guardado (HX-Trigger: stockChanged)
        document.getElementById('sp-hidden-form').addEventListener('htmx:afterRequest', function(e) {
            const trigger = e.detail.xhr && e.detail.xhr.getResponseHeader('HX-Trigger');
            if (trigger && trigger.includes('stockChanged')) {
                document.getElementById('modal-container').innerHTML = '';
            }
        });

        // Inicializar lista
        spRenderList();

        // Preseleccionar si viene de "Reabastecer"
        if (SP_PRESELECT) {
            spSelectProduct(SP_PRESELECT);
        }
    })();
    </script>
</div>
