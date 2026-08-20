<?php
require_once '../middleware.php';
requireAuth(['ADMIN']);

header('Content-Type: text/html; charset=UTF-8');

$driver = trim($_POST['db_driver'] ?? 'sqlite');
$host   = trim($_POST['db_host']   ?? 'localhost');
$port   = max(1, min(65535, intval($_POST['db_port'] ?? 3306)));
$name   = trim($_POST['db_name']   ?? 'bellup');
$user   = trim($_POST['db_user']   ?? 'root');
$pass   = $_POST['db_pass']        ?? '';

if (!in_array($driver, ['sqlite', 'mysql'], true)) {
    echo '<div class="text-red-700 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">Driver inválido.</div>';
    exit;
}

// If switching to MySQL, validate connection first
if ($driver === 'mysql') {
    if (!$name || !$user) {
        echo '<div class="text-amber-700 text-xs font-bold bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">Base de datos y usuario son requeridos para MySQL.</div>';
        exit;
    }
    try {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
        new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    } catch (\PDOException $e) {
        echo '<div class="text-red-700 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">'
           . 'No se pudo conectar a MySQL: ' . htmlspecialchars($e->getMessage()) . '</div>';
        exit;
    }
}

$configPath = __DIR__ . '/../../db_config.php';

$lines   = [];
$lines[] = '<?php';
$lines[] = '// Motor de base de datos: \'sqlite\' | \'mysql\'';
$lines[] = '// Generado el ' . date('Y-m-d H:i:s') . ' desde el panel de configuración';
$lines[] = "define('DB_DRIVER', " . var_export($driver, true) . ');';
$lines[] = '';
$lines[] = '// ── MySQL / MariaDB ──────────────────────────────────────────';
$lines[] = "define('DB_HOST',    " . var_export($host,    true) . ');';
$lines[] = "define('DB_PORT',    " . $port . ');';
$lines[] = "define('DB_NAME',    " . var_export($name,    true) . ');';
$lines[] = "define('DB_USER',    " . var_export($user,    true) . ');';
$lines[] = "define('DB_PASS',    " . var_export($pass,    true) . ');';
$lines[] = "define('DB_CHARSET', 'utf8mb4');";
$lines[] = '';
$lines[] = '// ── SQLite ───────────────────────────────────────────────────';
$lines[] = "define('DB_SQLITE_PATH', __DIR__ . '/comanda.db');";

$content = implode("\n", $lines) . "\n";

if (file_put_contents($configPath, $content) === false) {
    echo '<div class="text-red-700 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">'
       . 'No se pudo escribir db_config.php. Verifica que el servidor tenga permisos de escritura en la carpeta raíz del proyecto.</div>';
    exit;
}

$driverLabel = $driver === 'mysql' ? 'MySQL/MariaDB' : 'SQLite';
echo '<div class="text-emerald-700 text-xs font-bold bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 flex items-center gap-1.5">'
   . '<svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>'
   . 'Configuración guardada. Motor activo: <strong>' . htmlspecialchars($driverLabel) . '</strong>. Recarga la página para que surta efecto.</div>';
