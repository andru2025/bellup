<?php
// Atomic standalone setup without requiring other files
$dbFile = __DIR__ . '/comanda.db';

// Kill everything first
array_map('unlink', glob(__DIR__ . '/comanda.*'));

usleep(50000); // Wait for Windows filesystem hooks to clear

try {
    $pdo = new PDO("sqlite:" . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read the SQL file and replace raw CREATE INDEX with IF NOT EXISTS
    $sql = file_get_contents(__DIR__ . '/cm.sql');
    $sql = str_replace('CREATE INDEX', 'CREATE INDEX IF NOT EXISTS', $sql);
    
    // Execute all commands
    $pdo->exec($sql);
    
    echo "SUCCESS: Database comanda.db created perfectly.";
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
