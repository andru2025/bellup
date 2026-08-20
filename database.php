<?php
date_default_timezone_set('America/Caracas');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $cfgFile = __DIR__ . '/db_config.php';
    if (file_exists($cfgFile) && !defined('DB_HOST')) require_once $cfgFile;

    try {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec("SET NAMES utf8mb4");
    } catch (\PDOException $e) {
        error_log('[bellup-fatal] DB connection failed: ' . $e->getMessage());
        die('Error de conexión a la base de datos.');
    }

    return $pdo;
}

function dbDriver(): string { return 'mysql'; }

function decomposePackageIfNeeded(PDO $pdo, string $productId): void {
    $s = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
    $s->execute([$productId]);
    $stock = (int)$s->fetchColumn();
    while ($stock < 0) {
        $ps = $pdo->prepare("SELECT id, units_per_package FROM products WHERE is_package = 1 AND sub_product_id = ? AND stock > 0 LIMIT 1");
        $ps->execute([$productId]);
        $pkg = $ps->fetch();
        if (!$pkg) break;
        $pdo->prepare("UPDATE products SET stock = stock - 1 WHERE id = ?")->execute([$pkg['id']]);
        $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([(int)$pkg['units_per_package'], $productId]);
        $stock += (int)$pkg['units_per_package'];
    }
}
