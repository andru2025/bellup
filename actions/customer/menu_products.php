<?php
require_once '../../database.php';
session_start();

header('Content-Type: application/json');

$pdo = getDB();

$company = $pdo->query("SELECT name, logo_url, whatsapp, phone FROM company_info LIMIT 1")->fetch();

$products = $pdo->query("
    SELECT id, name, category, price, description, image_url, allow_extras
    FROM products
    WHERE is_available = 1
      AND (category != 'Adicionales' OR category IS NULL)
      AND (is_package = 0 OR is_package IS NULL)
    ORDER BY category, name
")->fetchAll();

$extras = $pdo->query("
    SELECT id, name, price FROM products
    WHERE category = 'Adicionales' AND is_available = 1
    ORDER BY name
")->fetchAll();

$categories = [];
foreach ($products as $p) {
    $cat = $p['category'] ?: 'General';
    if (!in_array($cat, $categories)) $categories[] = $cat;
}

if (empty($_SESSION['menu_nonce'])) {
    $_SESSION['menu_nonce'] = bin2hex(random_bytes(16));
}

echo json_encode([
    'products'   => $products,
    'categories' => $categories,
    'extras'     => $extras,
    'company'    => [
        'name'     => $company['name'] ?? 'Restaurante',
        'logo_url' => $company['logo_url'] ?? null,
        'whatsapp' => $company['whatsapp'] ?: ($company['phone'] ?? ''),
    ],
    'nonce' => $_SESSION['menu_nonce'],
]);
