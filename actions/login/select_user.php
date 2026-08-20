<?php
require_once '../../database.php';
$pdo = getDB();

$company = $pdo->query("SELECT * FROM company_info LIMIT 1")->fetch() ?: ['name' => 'Bellugapp Pro', 'logo_url' => null];

$stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE active = 1 ORDER BY role, name");
$stmt->execute();
$users = $stmt->fetchAll();
?>
<main id="app-content" class="flex-grow flex flex-col w-full h-full p-6 items-center justify-center relative">

    <div class="w-full max-w-sm bg-white rounded-3xl shadow-xl border border-gray-100 p-8">
        <div class="text-center mb-8">
            <?php if ($company['logo_url']): ?>
                <img src="./<?= htmlspecialchars($company['logo_url']) ?>" class="w-16 h-16 object-contain rounded-2xl mx-auto mb-3" alt="Logo">
            <?php endif; ?>
            <h1 class="text-2xl font-bold text-gray-800 tracking-tight mb-2"><?= htmlspecialchars($company['name']) ?></h1>
            <p class="text-gray-500 text-sm">Seleccione su usuario para ingresar</p>
        </div>

        <form 
            hx-get="actions/login/pin_pad.php" 
            hx-target="#app-content" 
            hx-swap="outerHTML"
            class="flex flex-col gap-6"
        >
            <div>
                <label for="user_id" class="block text-sm font-medium text-gray-700 mb-2">Usuario</label>
                <div class="relative">
                    <select id="user_id" name="user_id" required class="appearance-none w-full bg-gray-50 border border-gray-200 text-gray-700 py-3.5 px-4 pr-8 rounded-xl leading-tight focus:outline-none focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                        <option value="" disabled selected>Elegir usuario...</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= htmlspecialchars($user['id']) ?>">
                                <?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['role']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-500">
                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/></svg>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-3.5 px-4 rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
                <span>Continuar</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </button>
        </form>
    </div>

</main>

