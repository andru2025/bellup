<?php
require_once '../../database.php';
$pdo = getDB();

$userId = $_GET['user_id'] ?? null;
if (!$userId) die("User required");

$stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) die("User not found");
?>
<main id="app-content" class="flex-grow flex flex-col w-full h-full items-center justify-center relative">
    <div class="fixed inset-0 bg-gray-900/40 backdrop-blur-sm flex items-end sm:items-center justify-center p-4 z-50 animate-fade-in">
        <div class="bg-white rounded-t-3xl sm:rounded-3xl shadow-xl w-full max-w-sm overflow-hidden flex flex-col transform transition-all animate-slide-up relative">
            
            <!-- Header -->
            <div class="p-6 pb-4 text-center border-b border-gray-100 flex flex-col items-center relative">
                <button hx-get="actions/login/select_user.php" hx-target="#app-content" hx-swap="outerHTML" class="absolute left-6 top-6 text-gray-400 hover:text-gray-700 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </button>
                
                <div class="w-16 h-16 rounded-full bg-primary/10 text-primary flex items-center justify-center mb-3">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <h2 class="text-xl font-bold text-gray-800">Hola, <?= htmlspecialchars($user['name']) ?></h2>
                <p class="text-sm text-gray-500">Ingresa tu código PIN</p>
            </div>

            <!-- Error Message -->
            <div id="pin-error" class="px-6 pt-4 text-center text-red-500 font-medium text-sm hidden"></div>

            <!-- PIN Display -->
            <div class="p-6 flex justify-center gap-4">
                <div id="dot-1" class="w-4 h-4 rounded-full border-2 border-gray-300 flex-shrink-0 transition-colors"></div>
                <div id="dot-2" class="w-4 h-4 rounded-full border-2 border-gray-300 flex-shrink-0 transition-colors"></div>
                <div id="dot-3" class="w-4 h-4 rounded-full border-2 border-gray-300 flex-shrink-0 transition-colors"></div>
                <div id="dot-4" class="w-4 h-4 rounded-full border-2 border-gray-300 flex-shrink-0 transition-colors"></div>
            </div>

            <!-- Hidden form for HTMX submission -->
            <form id="pin-form" 
                  hx-post="actions/login/verify_pin.php" 
                  hx-target="#app-content" 
                  hx-swap="outerHTML">
                <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['id']) ?>">
                <input type="hidden" name="pin" id="pin-input" value="">
            </form>

            <!-- Keypad -->
            <div class="p-6 pt-0 bg-gray-50/50">
                <div class="grid grid-cols-3 gap-3">
                    <?php for($i = 1; $i <= 9; $i++): ?>
                    <button type="button" onclick="addDigit('<?= $i ?>')" class="h-16 bg-white rounded-xl shadow-sm border border-gray-100 text-2xl font-bold text-gray-700 hover:bg-gray-50 hover:border-primary/30 active:bg-gray-100 transition-all">
                        <?= $i ?>
                    </button>
                    <?php endfor; ?>
                    
                    <div></div>
                    
                    <button type="button" onclick="addDigit('0')" class="h-16 bg-white rounded-xl shadow-sm border border-gray-100 text-2xl font-bold text-gray-700 hover:bg-gray-50 hover:border-primary/30 active:bg-gray-100 transition-all">
                        0
                    </button>
                    
                    <button type="button" onclick="removeDigit()" class="h-16 bg-transparent rounded-xl flex items-center justify-center text-gray-500 hover:bg-gray-200 active:bg-gray-300 transition-all">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414 6.414a2 2 0 001.414.586H19a2 2 0 002-2V7a2 2 0 00-2-2h-8.172a2 2 0 00-1.414.586L3 12z"></path></svg>
                    </button>
                </div>
            </div>
            
        </div>
    </div>
    
    <style>
        .animate-fade-in { animation: fadeIn 0.2s ease-out forwards; }
        .animate-slide-up { animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .dot-active { background-color: var(--color-primary) !important; border-color: var(--color-primary) !important; }
    </style>

    <script>
        var pin = '';
        
        function updateDots() {
            for (let i = 1; i <= 4; i++) {
                const dot = document.getElementById('dot-' + i);
                if (pin.length >= i) {
                    dot.classList.add('dot-active');
                } else {
                    dot.classList.remove('dot-active');
                }
            }
        }
        
        function addDigit(d) {
            if (pin.length >= 4) return;
            pin += d;
            document.getElementById('pin-input').value = pin;
            document.getElementById('pin-error').classList.add('hidden');
            updateDots();
            
            if (pin.length === 4) {
                // Auto-submit when 4 digits entered
                htmx.trigger('#pin-form', 'submit');
            }
        }
        
        function removeDigit() {
            pin = pin.slice(0, -1);
            document.getElementById('pin-input').value = pin;
            document.getElementById('pin-error').classList.add('hidden');
            updateDots();
        }
    </script>
</main>

