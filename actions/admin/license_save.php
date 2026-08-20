<?php
require_once '../middleware.php';
require_once '../../database.php';
require_once '../../config.php';
require_once '../../license.php';
requireAuth(['ADMIN']);

$email = trim($_POST['license_email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('HX-Redirect: actions/admin/settings.php?flash=license_invalid');
    exit;
}

$pdo = getDB();
$pdo->prepare("UPDATE system_config SET license_email = ?")->execute([$email]);

// Forzar re-verificación en la próxima petición
unset($_SESSION['license_info']);

// Recargar el módulo de configuración con el estado fresco de licencia
header('HX-Redirect: ./');
exit;
