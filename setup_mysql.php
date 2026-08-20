<?php
// setup_mysql.php — Inicializa el esquema MySQL/MariaDB desde cm_mysql.sql
// Ejecutar desde CLI: php setup_mysql.php
// O desde el navegador: http://localhost/bellup/setup_mysql.php
// ⚠️  DESTRUYE y recrea todas las tablas. Solo para instalación inicial.

header('Content-Type: text/plain; charset=UTF-8');

$cfgFile = __DIR__ . '/db_config.php';
if (!file_exists($cfgFile)) {
    die("ERROR: db_config.php no encontrado. Crea el archivo primero o usa el panel de configuración.\n");
}

require_once $cfgFile;

if (!defined('DB_DRIVER') || DB_DRIVER !== 'mysql') {
    die("ERROR: DB_DRIVER no es 'mysql'. Edita db_config.php y cambia DB_DRIVER a 'mysql'.\n");
}

echo "Bellugapp Pro — Setup MySQL/MariaDB\n";
echo str_repeat('=', 50) . "\n";
echo "Host: " . DB_HOST . ":" . DB_PORT . "\n";
echo "Base de datos: " . DB_NAME . "\n\n";

// Conectar sin especificar base de datos para poder crearla si no existe
try {
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Base de datos '" . DB_NAME . "' lista.\n";
    $pdo->exec("USE `" . DB_NAME . "`");
} catch (\PDOException $e) {
    die("ERROR conectando a MySQL: " . $e->getMessage() . "\n");
}

// Leer cm_mysql.sql
$sqlFile = __DIR__ . '/cm_mysql.sql';
if (!file_exists($sqlFile)) {
    die("ERROR: cm_mysql.sql no encontrado.\n");
}

$rawSql = file_get_contents($sqlFile);

// Eliminar comentarios de línea (--)
$lines = explode("\n", $rawSql);
$cleanLines = [];
foreach ($lines as $line) {
    $trimmed = ltrim($line);
    if (!str_starts_with($trimmed, '--')) {
        $cleanLines[] = $line;
    }
}
$cleanSql = implode("\n", $cleanLines);

// Dividir en statements (punto y coma al final de línea)
$statements = array_filter(
    array_map('trim', explode(';', $cleanSql)),
    fn($s) => $s !== ''
);

$ok     = 0;
$errors = 0;

foreach ($statements as $stmt) {
    if (trim($stmt) === '') continue;
    try {
        $pdo->exec($stmt);
        $ok++;
        // Show progress for table creations
        if (preg_match('/CREATE TABLE.*?`?(\w+)`?\s*\(/i', $stmt, $m)) {
            echo "  ✓ Tabla: " . $m[1] . "\n";
        } elseif (preg_match('/CREATE INDEX\s+\w+\s+ON\s+`?(\w+)`?/i', $stmt, $m)) {
            echo "  ✓ Índice en: " . $m[1] . "\n";
        } elseif (preg_match('/INSERT INTO\s+`?(\w+)`?/i', $stmt, $m)) {
            echo "  ✓ Seed en: " . $m[1] . "\n";
        }
    } catch (\PDOException $e) {
        // Ignore "already exists" errors for idempotency
        if (str_contains($e->getMessage(), 'already exists') ||
            str_contains($e->getMessage(), "Duplicate entry") && str_contains($stmt, 'INSERT')) {
            continue;
        }
        echo "  ✗ Error en statement: " . substr(trim($stmt), 0, 60) . "...\n";
        echo "    → " . $e->getMessage() . "\n";
        $errors++;
    }
}

echo "\n" . str_repeat('-', 50) . "\n";

// Nota: el trigger trg_stock_auto_decompose fue eliminado.
// MariaDB no permite UPDATE sobre la misma tabla desde un trigger (error 1442).
// La descomposición de cajas se maneja en PHP con decomposePackageIfNeeded() (database.php).
$pdo->exec("DROP TRIGGER IF EXISTS trg_stock_auto_decompose");
echo "  ✓ Trigger de stock (no aplica en MariaDB — lógica en PHP).\n";

echo str_repeat('=', 50) . "\n";
if ($errors === 0) {
    echo "✅  Setup completado exitosamente ($ok statements).\n";
    echo "    Próximo paso: cambia DB_DRIVER a 'mysql' en db_config.php\n";
    echo "    y accede al sistema normalmente.\n";
} else {
    echo "⚠️  Setup completado con $errors error(es). Revisa los mensajes arriba.\n";
}
