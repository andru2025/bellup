<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$id = $_POST['id'] ?? null;
$name = trim($_POST['name'] ?? '');
$category = trim($_POST['category'] ?? '');
$price = floatval($_POST['price'] ?? 0);
$station_id = $_POST['station_id'] ?: null;
$description = trim($_POST['description'] ?? '');
$is_available = isset($_POST['is_available']) ? 1 : 0;
$allow_extras = isset($_POST['allow_extras']) ? 1 : 0;
$add_stock = intval($_POST['add_stock'] ?? 0);

// Package fields
$is_package = isset($_POST['is_package']) ? 1 : 0;
$units_per_package = max(1, intval($_POST['units_per_package'] ?? 1));
$sub_product_id = null;
if ($is_package && !empty($_POST['sub_product_id'])) {
    $sub_product_id = $_POST['sub_product_id'];
}
// Non-packages always reset package fields
if (!$is_package) {
    $units_per_package = 1;
}

if (empty($name)) {
    die('<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: Faltan campos requeridos.</div>');
}

// Subida de imagen
$imageUrl = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    if (!isset($_FILES['image']['size']) || $_FILES['image']['size'] > 2097152) {
        die('<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: La imagen supera los 2MB.</div>'); 
    }
    
    // Check type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $fileType = mime_content_type($_FILES['image']['tmp_name']);
    
    if (in_array($fileType, $allowedTypes)) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('img_') . '.' . $ext;
        $targetDir = '../../uploads/products/';
        
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        $targetPath = $targetDir . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $imageUrl = './uploads/products/' . $filename;
        }
    } else {
        die('<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: Formato de imagen no válido. (Soporta JPG, PNG, WEBP)</div>');
    }
}

try {
    if ($id) {
        // Modificar existente
        if ($imageUrl) {
            $stmt = $pdo->prepare("UPDATE products SET name = ?, category = ?, price = ?, is_available = ?, allow_extras = ?, description = ?, station_id = ?, image_url = ?, stock = stock + ?, is_package = ?, units_per_package = ?, sub_product_id = ? WHERE id = ?");
            $stmt->execute([$name, $category, $price, $is_available, $allow_extras, $description, $station_id, $imageUrl, $add_stock, $is_package, $units_per_package, $sub_product_id, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET name = ?, category = ?, price = ?, is_available = ?, allow_extras = ?, description = ?, station_id = ?, stock = stock + ?, is_package = ?, units_per_package = ?, sub_product_id = ? WHERE id = ?");
            $stmt->execute([$name, $category, $price, $is_available, $allow_extras, $description, $station_id, $add_stock, $is_package, $units_per_package, $sub_product_id, $id]);
        }
    } else {
        // Insertar nuevo
        $newId = uniqid('prod_');
        $stmt = $pdo->prepare("INSERT INTO products (id, name, category, price, is_available, allow_extras, description, station_id, image_url, stock, is_package, units_per_package, sub_product_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$newId, $name, $category, $price, $is_available, $allow_extras, $description, $station_id, $imageUrl, $add_stock, $is_package, $units_per_package, $sub_product_id]);
    }

    // Respuesta HTMX: 
    // 1. Cerramos el modal limpiando the innerHTML of default target
    // 2. Disparamos evento 'productsChanged' para que la grilla del CRUD haga hx-get y se refresque
    echo '';
    header('HX-Trigger: productsChanged');
    
} catch (PDOException $e) {
    handleDbError($e);
}
