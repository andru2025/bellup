<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$tables = [
    'preparation_stations', 'users', 'areas', 'tables', 'products',
    'product_extras', 'product_favorites', 'categories', 'customers',
    'orders', 'order_items', 'order_item_extras', 'currencies', 'payments',
    'shift_reports', 'stock_purchases', 'system_config', 'module_status',
    'events', 'notifications', 'company_info',
];

$filename = 'bellup_backup_' . date('Ymd_His') . '.sql';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');

echo "-- Bellugapp Pro — MySQL Backup\n";
echo "-- Generado: " . date('Y-m-d H:i:s') . "\n";
echo "-- Base de datos: " . DB_NAME . "\n\n";
echo "SET FOREIGN_KEY_CHECKS = 0;\n";
echo "SET NAMES utf8mb4;\n\n";

foreach ($tables as $tbl) {
    try {
        $rows = $pdo->query("SELECT * FROM `$tbl`")->fetchAll();
    } catch (\PDOException $e) {
        continue;
    }

    echo "-- Tabla: $tbl\n";
    echo "TRUNCATE TABLE `$tbl`;\n";

    if (!empty($rows)) {
        $cols  = array_keys($rows[0]);
        $cList = implode(', ', array_map(fn($c) => "`$c`", $cols));

        foreach ($rows as $row) {
            $vals = array_map(function($v) use ($pdo) {
                if ($v === null) return 'NULL';
                if (is_numeric($v)) return $v;
                return $pdo->quote((string)$v);
            }, array_values($row));
            echo "INSERT INTO `$tbl` ($cList) VALUES (" . implode(', ', $vals) . ");\n";
        }
    }
    echo "\n";
}

echo "SET FOREIGN_KEY_CHECKS = 1;\n";
exit;
