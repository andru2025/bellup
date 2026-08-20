<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

header('Content-Type: text/html; charset=UTF-8');

$items = $_POST['items'] ?? [];
$notes = trim($_POST['notes'] ?? '');

function errBox(string $msg): void {
    echo '<div class="p-3 text-red-600 text-sm font-bold bg-red-50 rounded-xl border border-red-200">' . htmlspecialchars($msg) . '</div>';
}

if (empty($items) || !is_array($items)) {
    errBox('Debes agregar al menos un producto a la lista antes de registrar.');
    exit;
}

// Validar todos los items antes de abrir transacción
$validated = [];
foreach ($items as $idx => $item) {
    $productId = trim($item['product_id'] ?? '');
    $quantity  = intval($item['quantity']   ?? 0);
    $unitCost  = floatval($item['unit_cost'] ?? 0);

    if (empty($productId)) { errBox("Item " . ($idx+1) . ": producto no válido."); exit; }
    if ($quantity < 1)     { errBox("Item " . ($idx+1) . ": la cantidad debe ser al menos 1."); exit; }
    if ($unitCost < 0)     { errBox("Item " . ($idx+1) . ": el costo unitario no puede ser negativo."); exit; }

    $prod = $pdo->prepare("SELECT id, name FROM products WHERE id = ?");
    $prod->execute([$productId]);
    if (!$prod->fetch()) { errBox("Item " . ($idx+1) . ": el producto no existe."); exit; }

    $validated[] = [
        'product_id' => $productId,
        'quantity'   => $quantity,
        'unit_cost'  => $unitCost,
        'total_cost' => $quantity * $unitCost,
    ];
}

try {
    $pdo->beginTransaction();

    $now = date('Y-m-d H:i:s');
    $insertPurchase = $pdo->prepare("
        INSERT INTO stock_purchases (id, product_id, quantity, unit_cost, total_cost, notes, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $updateStock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");

    foreach ($validated as $item) {
        $id = uniqid('sp_');
        $insertPurchase->execute([
            $id,
            $item['product_id'],
            $item['quantity'],
            $item['unit_cost'],
            $item['total_cost'],
            $notes ?: null,
            $now,
        ]);
        $updateStock->execute([$item['quantity'], $item['product_id']]);
    }

    $pdo->commit();

    header('HX-Trigger: stockChanged');
    echo '';

} catch (PDOException $e) {
    handleDbError($e, $pdo);
}
