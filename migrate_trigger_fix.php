<?php
// migrate_trigger_fix.php — Elimina el trigger trg_stock_auto_decompose.
// MariaDB no permite que un trigger haga UPDATE sobre la misma tabla que lo activa (error 1442).
// La descomposición de cajas ahora se maneja en PHP (decomposePackageIfNeeded en database.php).
// Ejecutar UNA VEZ desde el navegador o CLI.
header('Content-Type: text/plain; charset=utf-8');
require 'database.php';
$pdo = getDB();

echo "=== Fix: eliminar trigger trg_stock_auto_decompose ===\n\n";

try {
    $pdo->exec("DROP TRIGGER IF EXISTS trg_stock_auto_decompose");
    echo "OK — trigger eliminado. La descomposición ahora es PHP-side.\n";
    echo "\nPuede eliminar este archivo.\n";
} catch (\PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
