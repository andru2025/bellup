<?php
// migrate_sqlite_to_mysql.php — Copia todos los datos de SQLite → MySQL
// Requiere que MySQL ya esté inicializado con setup_mysql.php
// Ejecutar desde CLI: php migrate_sqlite_to_mysql.php
// O desde el navegador: http://localhost/bellup/migrate_sqlite_to_mysql.php

header('Content-Type: text/plain; charset=UTF-8');

$cfgFile = __DIR__ . '/db_config.php';
if (!file_exists($cfgFile)) {
    die("ERROR: db_config.php no encontrado.\n");
}

require_once $cfgFile;

if (!defined('DB_HOST') || !defined('DB_NAME')) {
    die("ERROR: db_config.php no tiene las constantes MySQL definidas.\n");
}

echo "Bellugapp Pro — Migración SQLite → MySQL\n";
echo str_repeat('=', 55) . "\n\n";

// Conectar a SQLite
$sqlitePath = __DIR__ . '/comanda.db';
if (!file_exists($sqlitePath)) {
    die("ERROR: comanda.db no encontrado en " . $sqlitePath . "\n");
}

try {
    $sqlite = new PDO('sqlite:' . $sqlitePath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $sqlite->exec("PRAGMA foreign_keys = OFF");
    echo "✓ Conectado a SQLite: comanda.db\n";
} catch (\PDOException $e) {
    die("ERROR SQLite: " . $e->getMessage() . "\n");
}

// Conectar a MySQL
try {
    $dsn   = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $mysql = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    echo "✓ Conectado a MySQL: " . DB_HOST . "/" . DB_NAME . "\n\n";
} catch (\PDOException $e) {
    die("ERROR MySQL: " . $e->getMessage() . "\n");
}

$mysql->exec("SET FOREIGN_KEY_CHECKS = 0");
$mysql->exec("SET NAMES utf8mb4");

// Helper: verifica si una tabla existe en SQLite
function tableExistsSqlite(PDO $sqlite, string $table): bool {
    $r = $sqlite->query("SELECT name FROM sqlite_master WHERE type='table' AND name=" . $sqlite->quote($table))->fetch();
    return (bool)$r;
}

// Helper: migra una tabla simple
function migrateTable(PDO $sqlite, PDO $mysql, string $table, string $mysqlTable = ''): void {
    $target = $mysqlTable ?: $table;
    // Check if table exists in SQLite
    if (!tableExistsSqlite($sqlite, $table)) {
        echo "  ~ Tabla '$table' no existe en SQLite, omitida.\n";
        return;
    }

    $rows = $sqlite->query("SELECT * FROM `$table`")->fetchAll();
    if (empty($rows)) {
        echo "  ~ '$table': sin registros.\n";
        $mysql->exec("TRUNCATE TABLE `$target`");
        return;
    }

    $mysql->exec("TRUNCATE TABLE `$target`");

    $columns = array_keys($rows[0]);
    $colList  = implode(', ', array_map(fn($c) => "`$c`", $columns));
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $stmt = $mysql->prepare("INSERT INTO `$target` ($colList) VALUES ($placeholders)");

    $count = 0;
    foreach ($rows as $row) {
        $stmt->execute(array_values($row));
        $count++;
    }

    echo "  ✓ '$table': $count filas migradas.\n";
}

// ── Migración en orden seguro (FK desactivadas) ──────────────

echo "── Infraestructura ──────────────────────────────────────\n";
migrateTable($sqlite, $mysql, 'preparation_stations');
migrateTable($sqlite, $mysql, 'users');
migrateTable($sqlite, $mysql, 'areas');

// 'tables' es palabra reservada en SQL — requiere backticks
if (tableExistsSqlite($sqlite, 'tables')) {
    $rows = $sqlite->query("SELECT * FROM `tables`")->fetchAll();
    $mysql->exec("TRUNCATE TABLE `tables`");
    if (!empty($rows)) {
        $cols  = array_keys($rows[0]);
        $cList = implode(', ', array_map(fn($c) => "`$c`", $cols));
        $phs   = implode(', ', array_fill(0, count($cols), '?'));
        $stmt  = $mysql->prepare("INSERT INTO `tables` ($cList) VALUES ($phs)");
        foreach ($rows as $row) $stmt->execute(array_values($row));
        echo "  ✓ 'tables': " . count($rows) . " filas migradas.\n";
    } else {
        echo "  ~ 'tables': sin registros.\n";
    }
}

echo "\n── Catálogo ─────────────────────────────────────────────\n";

// Products: insertar primero sin sub_product_id para evitar auto-referencia
if (tableExistsSqlite($sqlite, 'products')) {
    $rows = $sqlite->query("SELECT * FROM products")->fetchAll();
    $mysql->exec("TRUNCATE TABLE products");
    if (!empty($rows)) {
        // Insertar sin sub_product_id
        $cols    = array_keys($rows[0]);
        $cList   = implode(', ', array_map(fn($c) => "`$c`", $cols));
        $phs     = implode(', ', array_fill(0, count($cols), '?'));
        $stmt    = $mysql->prepare("INSERT INTO products ($cList) VALUES ($phs)");
        foreach ($rows as $row) {
            $row['sub_product_id'] = null; // insertar sin referencia
            $stmt->execute(array_values($row));
        }
        // Ahora actualizar sub_product_id
        $upd = $mysql->prepare("UPDATE products SET sub_product_id = ? WHERE id = ?");
        foreach ($rows as $row) {
            if (!empty($row['sub_product_id'])) {
                $upd->execute([$row['sub_product_id'], $row['id']]);
            }
        }
        echo "  ✓ 'products': " . count($rows) . " filas migradas (auto-ref. corregida).\n";
    } else {
        echo "  ~ 'products': sin registros.\n";
    }
}

migrateTable($sqlite, $mysql, 'product_extras');
migrateTable($sqlite, $mysql, 'product_favorites');
migrateTable($sqlite, $mysql, 'categories');

echo "\n── Clientes y Ventas ────────────────────────────────────\n";
migrateTable($sqlite, $mysql, 'customers');
migrateTable($sqlite, $mysql, 'orders');
migrateTable($sqlite, $mysql, 'order_items');
migrateTable($sqlite, $mysql, 'order_item_extras');

echo "\n── Finanzas ─────────────────────────────────────────────\n";
migrateTable($sqlite, $mysql, 'currencies');
migrateTable($sqlite, $mysql, 'payments');
migrateTable($sqlite, $mysql, 'shift_reports');
migrateTable($sqlite, $mysql, 'stock_purchases');

echo "\n── Sistema ──────────────────────────────────────────────\n";
migrateTable($sqlite, $mysql, 'system_config');
migrateTable($sqlite, $mysql, 'module_status');
migrateTable($sqlite, $mysql, 'events');
migrateTable($sqlite, $mysql, 'notifications');
migrateTable($sqlite, $mysql, 'company_info');

$mysql->exec("SET FOREIGN_KEY_CHECKS = 1");

// Verificación de conteos
echo "\n" . str_repeat('-', 55) . "\n";
echo "── Verificación de conteos ──────────────────────────────\n";

$tables = [
    'preparation_stations', 'users', 'areas', 'tables', 'products',
    'product_extras', 'product_favorites', 'categories', 'customers',
    'orders', 'order_items', 'order_item_extras', 'currencies', 'payments',
    'shift_reports', 'stock_purchases', 'system_config', 'module_status',
    'events', 'notifications', 'company_info',
];

$allOk = true;
foreach ($tables as $t) {
    if (!tableExistsSqlite($sqlite, $t)) continue;
    $srcCount = (int)$sqlite->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    $dstCount = (int)$mysql->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    $match    = $srcCount === $dstCount;
    if (!$match) $allOk = false;
    $icon = $match ? '✓' : '✗';
    printf("  %s %-28s SQLite: %4d | MySQL: %4d%s\n",
        $icon, $t, $srcCount, $dstCount, $match ? '' : ' ← DIFERENCIA');
}

echo str_repeat('=', 55) . "\n";
if ($allOk) {
    echo "✅  Migración completada. Todos los conteos coinciden.\n";
    echo "    Próximo paso: cambia DB_DRIVER a 'mysql' en db_config.php.\n";
} else {
    echo "⚠️  Migración completada con diferencias. Revisa los registros arriba.\n";
}
