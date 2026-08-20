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
echo "=== Migración v2: Inventario por Cajas/Paquetes ===\n\n";

// --- Columnas de products ---
alterSafe($pdo,
    "ALTER TABLE products ADD COLUMN stock INTEGER NOT NULL DEFAULT 0",
    "products.stock"
);
alterSafe($pdo,
    "ALTER TABLE products ADD COLUMN is_package INTEGER NOT NULL DEFAULT 0",
    "products.is_package"
);
alterSafe($pdo,
    "ALTER TABLE products ADD COLUMN units_per_package INTEGER NOT NULL DEFAULT 1",
    "products.units_per_package"
);
alterSafe($pdo,
    "ALTER TABLE products ADD COLUMN sub_product_id TEXT REFERENCES products(id)",
    "products.sub_product_id"
);

// --- Trigger de descomposición automática ---
// Dispara cuando el stock de una unidad individual baja de 0
// y hay una caja/paquete vinculada con stock disponible.
// La caja se descuenta en 1 y se suman sus unidades al producto individual.
try {
    $pdo->exec("DROP TRIGGER IF EXISTS trg_stock_auto_decompose");
    $pdo->exec("
        CREATE TRIGGER trg_stock_auto_decompose
        AFTER UPDATE OF stock ON products
        WHEN NEW.stock < 0
          AND NEW.is_package = 0
          AND EXISTS (
              SELECT 1 FROM products
              WHERE is_package = 1
                AND sub_product_id = NEW.id
                AND stock > 0
          )
        BEGIN
            UPDATE products
            SET stock = stock - 1
            WHERE id = (
                SELECT id FROM products
                WHERE is_package = 1
                  AND sub_product_id = NEW.id
                  AND stock > 0
                LIMIT 1
            );
            UPDATE products
            SET stock = stock + (
                SELECT units_per_package FROM products
                WHERE is_package = 1
                  AND sub_product_id = NEW.id
                LIMIT 1
            )
            WHERE id = NEW.id;
        END
    ");
    echo "OK  — trigger trg_stock_auto_decompose\n";
} catch (Exception $e) {
    echo "ERR — trigger: " . htmlspecialchars($e->getMessage()) . "\n";
}

echo "\n=== Migración completada ===\n";
echo "Ejecute setup.php si está reseteando la BD desde cero (el trigger también se crea en database.php).\n";
