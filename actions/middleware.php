<?php
session_start();

function requireAuth(array $allowedRoles = []) {
    if (!isset($_SESSION['user_id'])) {
        header('HX-Redirect: ./');
        exit;
    }
    if (!empty($allowedRoles)) {
        if (!in_array($_SESSION['user_role'], $allowedRoles)) {
            header("HTTP/1.1 403 Forbidden");
            echo '<div class="p-8 text-center text-red-500 font-bold bg-red-50 rounded-2xl border border-red-200">Acceso No Autorizado</div>';
            exit;
        }
    }
    verifyCsrf();
}

function verifyCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token || !isset($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        echo '<div class="p-6 text-center text-red-500 font-bold bg-red-50 rounded-2xl border border-red-200">Acción no autorizada. Recarga la página.</div>';
        exit;
    }
}

function handleDbError(\PDOException $e, ?\PDO $pdo = null, bool $json = false): void {
    if ($pdo !== null) {
        try { $pdo->rollBack(); } catch (\Throwable $ignored) {}
    }
    error_log('[bellup-error] ' . date('Y-m-d H:i:s') . ' ' . $e->getMessage());
    http_response_code(500);
    if ($json) {
        echo json_encode(['error' => 'Error del servidor. Inténtalo de nuevo.']);
    } else {
        echo '<div class="p-4 bg-red-50 text-red-600 rounded-xl border border-red-200">Error del servidor. Inténtalo de nuevo.</div>';
    }
    exit;
}
