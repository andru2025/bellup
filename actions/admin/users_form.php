<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_GET['id'] ?? null;
$user = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
}

$stmt = $pdo->query("SELECT * FROM preparation_stations WHERE active = 1 ORDER BY name");
$stations = $stmt->fetchAll();

$roles = [
    'ADMIN'   => 'Administrador',
    'WAITER'  => 'Mesero',
    'CASHIER' => 'Cajero',
    'KITCHEN' => 'Cocina',
];
?>
<div id="modal-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden animate-slide-up">
        
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div>
                <h3 class="text-xl font-bold text-gray-800"><?= $user ? 'Editar Usuario' : 'Nuevo Usuario' ?></h3>
                <p class="text-xs text-gray-500">Configure nombre, rol, PIN y estación de trabajo.</p>
            </div>
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="p-2 text-gray-400 hover:text-gray-700 bg-white rounded-xl shadow-sm border border-gray-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="p-6 overflow-y-auto flex-grow">
            <form id="userForm" hx-post="actions/admin/users_save.php" hx-target="#modal-container" class="space-y-5">
                <?php if ($user): ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($user['id']) ?>">
                <?php endif; ?>

                <!-- Nombre -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nombre Completo</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($user['name'] ?? '') ?>"
                           class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm font-medium"
                           placeholder="Ej. María López">
                </div>

                <!-- Rol y PIN -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Rol</label>
                        <select name="role" required class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm">
                            <?php foreach ($roles as $val => $label): ?>
                                <option value="<?= $val ?>" <?= ($user && $user['role'] === $val) ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">PIN (4 dígitos)</label>
                        <input type="text" name="pin" required maxlength="4" pattern="[0-9]{4}" inputmode="numeric"
                               value="<?= htmlspecialchars($user['pin'] ?? '') ?>"
                               class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm font-mono font-bold text-center tracking-[0.5em]"
                               placeholder="• • • •">
                    </div>
                </div>

                <!-- Estación -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Estación Asignada (Opcional)</label>
                    <select name="station_id" class="w-full bg-gray-50 border border-gray-200 py-2.5 px-3 rounded-xl focus:border-primary focus:ring-1 focus:ring-primary text-sm">
                        <option value="">Sin asignar</option>
                        <?php foreach ($stations as $st): ?>
                            <option value="<?= htmlspecialchars($st['id']) ?>" <?= ($user && $user['station_id'] === $st['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($st['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-[10px] text-gray-400 mt-1">Útil para roles de cocina. Define dónde recibirá las comandas.</p>
                </div>

                <!-- Estado -->
                <label class="flex items-center gap-3 cursor-pointer p-3 border border-gray-100 rounded-xl hover:bg-gray-50">
                    <input type="checkbox" name="active" value="1" <?= (!$user || $user['active']) ? 'checked' : '' ?> class="w-4 h-4 text-primary rounded border-gray-300">
                    <div>
                        <span class="text-sm font-bold text-gray-700">Usuario Activo</span>
                        <p class="text-[10px] text-gray-400">Si se desactiva, no podrá iniciar sesión con su PIN.</p>
                    </div>
                </label>

            </form>
        </div>
        
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3 flex-shrink-0">
            <button onclick="document.getElementById('modal-container').innerHTML = ''" class="px-5 py-2 border border-gray-300 text-gray-600 font-bold rounded-xl hover:bg-gray-100 transition-colors text-sm">Cancelar</button>
            <button onclick="htmx.trigger('#userForm', 'submit')" class="bg-primary hover:bg-primary/90 text-white font-bold py-2 px-6 rounded-xl shadow-sm transition-all text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                Guardar
            </button>
        </div>
    </div>
    
    <style>
        .animate-slide-up { animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>

