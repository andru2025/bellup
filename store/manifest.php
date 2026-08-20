<?php
header('Content-Type: application/manifest+json; charset=utf-8');
require_once '../database.php';

$pdo     = getDB();
$company = $pdo->query("SELECT name FROM company_info LIMIT 1")->fetch();
$cfg     = $pdo->query("SELECT visual_theme FROM system_config LIMIT 1")->fetch();

$themeColors = [
    'restaurant' => '#ea580c',
    'fastfood'   => '#f59e0b',
    'pizzeria'   => '#dc2626',
    'liquor'     => '#7c3aed',
    'dark'       => '#374151',
];
$primary = $themeColors[$cfg['visual_theme'] ?? 'restaurant'] ?? '#ea580c';
$name    = $company['name'] ?? 'Menú Digital';

echo json_encode([
    'name'             => $name,
    'short_name'       => mb_substr($name, 0, 14),
    'description'      => 'Pide en línea desde tu dispositivo',
    'start_url'        => './',
    'scope'            => './',
    'display'          => 'standalone',
    'orientation'      => 'portrait-primary',
    'theme_color'      => $primary,
    'background_color' => '#f9fafb',
    'lang'             => 'es',
    'icons'            => [
        ['src' => '../bellugapplogo.jpg', 'sizes' => '192x192', 'type' => 'image/jpeg', 'purpose' => 'any maskable'],
        ['src' => '../bellugapplogo.jpg', 'sizes' => '512x512', 'type' => 'image/jpeg', 'purpose' => 'any maskable'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
