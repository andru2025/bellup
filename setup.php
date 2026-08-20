<?php
require_once 'database.php';

try {
    // Delete main file and WAL files to ensure completely clean slate
    if (file_exists('comanda.db')) unlink('comanda.db');
    if (file_exists('comanda.db-wal')) unlink('comanda.db-wal');
    if (file_exists('comanda.db-shm')) unlink('comanda.db-shm');
    
    // give filesystem a microsecond
    usleep(10000);

    // Creates new connection via PDO
    $pdo = new PDO("sqlite:" . __DIR__ . "/comanda.db");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("PRAGMA foreign_keys = ON;");
    $pdo->exec("PRAGMA journal_mode = WAL;");
    
    // Execute SQL file
    $sql = file_get_contents('cm.sql');
    $pdo->exec($sql);
    
    echo "Database created and populated successfully!\n";
} catch (\PDOException $e) {
    echo "PDO Error: " . $e->getMessage() . "\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
