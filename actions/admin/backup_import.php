<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

header('Content-Type: text/html; charset=UTF-8');

if (empty($_FILES['backup']['tmp_name']) || $_FILES['backup']['error'] !== UPLOAD_ERR_OK) {
    echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">No se recibió ningún archivo o el tamaño excede el límite del servidor.</div>';
    exit;
}

$file = $_FILES['backup'];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if ($ext !== 'sql') {
    echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">Solo se aceptan archivos <strong>.sql</strong> generados por el botón Descargar Respaldo.</div>';
    exit;
}

$content = file_get_contents($file['tmp_name']);
if ($content === false || strlen($content) < 10) {
    echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">Archivo .sql vacío o ilegible.</div>';
    exit;
}

if (!str_contains($content, 'Bellugapp Pro')) {
    echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">El archivo no parece ser un respaldo de Bellugapp Pro.</div>';
    exit;
}

try {
    $pdo = getDB();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    $lines  = explode("\n", $content);
    $errors = 0;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '--')) continue;
        try {
            $pdo->exec($line);
        } catch (\PDOException $e) {
            $errors++;
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo '<div class="text-emerald-600 text-xs font-bold bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2">'
       . '<div class="flex items-center gap-1.5 mb-1"><svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Base de datos restaurada correctamente.</div>'
       . ($errors > 0 ? '<div class="font-normal text-amber-500">' . $errors . ' línea(s) con errores omitidas.</div>' : '')
       . '<div class="font-normal text-emerald-500">Recargando...</div>'
       . '</div>'
       . '<script>setTimeout(() => { htmx.ajax("GET", "actions/admin/settings.php?flash=restored", "#dashboard-content"); }, 2000);</script>';
} catch (\PDOException $e) {
    echo '<div class="text-red-600 text-xs font-bold bg-red-50 border border-red-200 rounded-xl px-3 py-2">Error al restaurar: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
