<?php
require 'database.php';
$pdo = getDB();

function alterSafe(PDO $pdo, string $sql, string $label): void {
    try {
        $pdo->exec($sql);
        echo "OK  — $label\n";
    } catch (Exception $e) {
        if (stripos($e->getMessage(), 'duplicate') !== false) {
            echo "OK  — $label (ya existía)\n";
        } else {
            echo "ERR — $label: " . htmlspecialchars($e->getMessage()) . "\n";
        }
    }
}

header('Content-Type: text/plain; charset=utf-8');
echo "=== Migración v3: Módulo Menú Digital para Clientes ===\n\n";

alterSafe($pdo,
    "ALTER TABLE orders ADD COLUMN source TEXT NOT NULL DEFAULT 'INTERNAL'",
    "orders.source (INTERNAL | CUSTOMER)"
);

alterSafe($pdo,
    "ALTER TABLE company_info ADD COLUMN whatsapp TEXT",
    "company_info.whatsapp"
);

echo "\n=== Migración completada ===\n";
echo "Acceda a http://[su-servidor]/bell/menu.php para ver el menú digital.\n";
echo "Configure el número de WhatsApp en Admin → Configuración.\n";
