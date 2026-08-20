<?php
require 'database.php';
$pdo = getDB();
try {
    $pdo->exec("ALTER TABLE order_items ADD COLUMN is_paid INTEGER NOT NULL DEFAULT 0;");
    echo "OK - is_paid added to order_items\n";
} catch(Exception $e) {
    if(strpos($e->getMessage(), 'duplicate') !== false) echo "OK - Column exists\n";
    else echo "Info: " . htmlspecialchars($e->getMessage()) . "\n";
}
