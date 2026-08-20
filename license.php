<?php
require_once __DIR__ . '/database.php';

function getLicenseInfo(): array {
    if (!empty($_SESSION['license_info'])) {
        return $_SESSION['license_info'];
    }

    $default = [
        'valid'           => false,
        'plan'            => 'basic',
        'status'          => 'not_found',
        'email'           => LICENSE_EMAIL,
        'company'         => null,
        'duration_type'   => null,
        'expires_at'      => null,
        'days_remaining'  => 0,
        'hours_remaining' => null,
        'message'         => 'No se pudo contactar el servidor de licencias.',
    ];

    // Leer email de licencia desde DB (fallback a constante de config)
    $licenseEmail = LICENSE_EMAIL;
    try {
        $pdo = getDB();
        try { $pdo->exec("ALTER TABLE system_config ADD COLUMN license_email TEXT"); } catch (Exception $e) {}
        $cfg = $pdo->query("SELECT license_email FROM system_config LIMIT 1")->fetch();
        if ($cfg && !empty($cfg['license_email'])) {
            $licenseEmail = $cfg['license_email'];
        }
    } catch (Exception $e) {}

    // Leer o generar installation_id persistente
    $installIdFile = __DIR__ . '/install.id';
    if (!file_exists($installIdFile)) {
        $installId = 'inst_' . bin2hex(random_bytes(16));
        file_put_contents($installIdFile, $installId, LOCK_EX);
    } else {
        $installId = trim(file_get_contents($installIdFile));
    }

    $url = LICENSE_SERVER_URL
         . '?email='      . urlencode($licenseEmail)
         . '&key='        . urlencode(LICENSE_API_KEY)
         . '&install_id=' . urlencode($installId);

    $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
    $json = @file_get_contents($url, false, $ctx);

    if ($json === false) {
        $_SESSION['license_info'] = $default;
        return $default;
    }

    $data = json_decode($json, true);
    if (!$data) {
        $_SESSION['license_info'] = $default;
        return $default;
    }

    $_SESSION['license_info'] = $data;
    return $data;
}

function getLicensePlan(): string {
    $info = getLicenseInfo();
    if (!$info['valid'] || $info['status'] === 'expired') {
        return 'basic';
    }
    return $info['plan'] ?? 'basic';
}
