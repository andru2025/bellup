<?php
require_once '../middleware.php';
requireAuth(['ADMIN']);

header('Content-Type: text/html; charset=UTF-8');

$host    = trim($_POST['db_host'] ?? 'localhost');
$port    = intval($_POST['db_port'] ?? 3306);
$name    = trim($_POST['db_name'] ?? '');
$user    = trim($_POST['db_user'] ?? '');
$pass    = $_POST['db_pass'] ?? '';

if (!$name || !$user) {
    echo '<div class="text-amber-700 text-xs font-bold bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">Completa Host, Base de datos y Usuario para probar.</div>';
    exit;
}

try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE    => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT    => 5,
    ]);
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    echo '<div class="text-emerald-700 text-xs font-bold bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 flex items-center gap-1.5">'
       . '<svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>'
       . 'Conexión exitosa · ' . htmlspecialchars($version) . '</div>';
} catch (\PDOException $e) {
    $msg = $e->getMessage();
    // Simplify error message for display
    if (str_contains($msg, 'Access denied')) {
        $msg = 'Acceso denegado. Verifica usuario y contraseña.';
    } elseif (str_contains($msg, 'Unknown database')) {
        $msg = 'Base de datos "' . htmlspecialchars($name) . '" no existe. Créala primero.';
    } elseif (str_contains($msg, 'Connection refused') || str_contains($msg, "Can't connect")) {
        $msg = 'No se puede conectar a ' . htmlspecialchars($host) . ':' . $port . '. Verifica que MySQL esté activo.';
    }
    echo '<div class="text-red-700 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">'
       . htmlspecialchars($msg) . '</div>';
}
