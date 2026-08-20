<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

// Cambio de tema visual (petición independiente sin datos de empresa)
if (isset($_POST['visual_theme'])) {
    $allowed = ['restaurant', 'fastfood', 'pizzeria', 'liquor', 'dark'];
    $theme = trim($_POST['visual_theme']);
    if (in_array($theme, $allowed, true)) {
        $pdo->prepare("UPDATE system_config SET visual_theme = ?")->execute([$theme]);
    }
    header('HX-Redirect: ./');
    exit;
}

$name     = trim($_POST['name']     ?? '');
$address  = trim($_POST['address']  ?? '');
$phone    = trim($_POST['phone']    ?? '');
$whatsapp = trim($_POST['whatsapp'] ?? '');
$removeLogo = !empty($_POST['remove_logo']);

header('Content-Type: text/html; charset=UTF-8');

if (empty($name)) {
    echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">El nombre del negocio es requerido.</div>';
    exit;
}

$logoUrl = null;
$updateLogo = false;

if ($removeLogo) {
    $logoUrl = null;
    $updateLogo = true;
}

if (!empty($_FILES['logo']['tmp_name'])) {
    $file = $_FILES['logo'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($ext, $allowed)) {
        echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">Formato de imagen no permitido. Use PNG, JPG o WebP.</div>';
        exit;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">El archivo supera el límite de 2 MB.</div>';
        exit;
    }

    $dir = __DIR__ . '/../../uploads/logos/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $filename = 'logo_' . time() . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">Error al guardar el archivo de logo.</div>';
        exit;
    }

    $logoUrl = 'uploads/logos/' . $filename;
    $updateLogo = true;
}

try {
    $existing = $pdo->query("SELECT id FROM company_info LIMIT 1")->fetch();

    if ($existing) {
        if ($updateLogo) {
            $pdo->prepare("UPDATE company_info SET name = ?, address = ?, phone = ?, whatsapp = ?, logo_url = ? WHERE id = ?")
                ->execute([$name, $address, $phone, $whatsapp, $logoUrl, $existing['id']]);
        } else {
            $pdo->prepare("UPDATE company_info SET name = ?, address = ?, phone = ?, whatsapp = ? WHERE id = ?")
                ->execute([$name, $address, $phone, $whatsapp, $existing['id']]);
        }
    } else {
        $pdo->prepare("INSERT INTO company_info (name, address, phone, whatsapp, logo_url) VALUES (?, ?, ?, ?, ?)")
            ->execute([$name, $address, $phone, $whatsapp, $logoUrl]);
    }

    echo '<div class="text-emerald-600 text-xs font-bold bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 flex items-center gap-1.5">'
       . '<svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>'
       . 'Cambios guardados correctamente.</div>';

} catch (PDOException $e) {
    handleDbError($e);
}
