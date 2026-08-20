<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

header('Content-Type: text/html; charset=UTF-8');

// ── Validación del archivo ────────────────────────────────────────────────────

if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
    echo errBox('No se recibió ningún archivo o hubo un error al subirlo.');
    exit;
}

$file     = $_FILES['archivo'];
$ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$maxBytes = 5 * 1024 * 1024; // 5 MB

if ($file['size'] > $maxBytes) {
    echo errBox('El archivo supera el límite de 5 MB.');
    exit;
}

if (!in_array($ext, ['xlsx', 'csv'])) {
    echo errBox('Formato no permitido. Sube un archivo .xlsx o .csv.');
    exit;
}

// ── Parseo del archivo ────────────────────────────────────────────────────────

$rows = [];

if ($ext === 'xlsx') {
    $rows = parseXlsx($file['tmp_name']);
} else {
    $rows = parseCsv($file['tmp_name']);
}

if ($rows === false) {
    echo errBox('No se pudo leer el archivo. Verifica que sea una plantilla válida.');
    exit;
}

if (empty($rows)) {
    echo errBox('El archivo no contiene datos. Fila 1 es el encabezado; agrega productos desde la fila 2.');
    exit;
}

// ── Carga de estaciones para lookup ──────────────────────────────────────────

$stationsMap = [];
foreach ($pdo->query("SELECT id, name FROM preparation_stations WHERE active = 1") as $s) {
    $stationsMap[mb_strtolower(trim($s['name']))] = $s['id'];
}

// ── Procesamiento e inserción ─────────────────────────────────────────────────

$created  = 0;
$skipped  = 0;
$errors   = [];

try {
    $pdo->beginTransaction();

    $insert = $pdo->prepare("
        INSERT INTO products (id, name, category, price, description, stock,
                              is_available, allow_extras, station_id,
                              is_package, units_per_package, image_url)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)
    ");

    $insertedMap  = [];  // nombre_lower → id insertado
    $packageLinks = [];  // [[productId, subNombreLower], ...]

    foreach ($rows as $lineNum => $row) {
        $nombre = trim($row[0] ?? '');
        if ($nombre === '') { $skipped++; continue; }

        $categoria          = trim($row[1] ?? '');
        $precio             = max(0.0, (float)str_replace(',', '.', trim($row[2] ?? '0')));
        $descripcion        = trim($row[3] ?? '');
        $stockInicial       = max(0, (int)trim($row[4] ?? '0'));
        $esDisponible       = (int)(trim($row[5] ?? '1') === '1' || trim($row[5] ?? '1') === '');
        $permiteExtras      = trim($row[6] ?? '0') === '1' ? 1 : 0;
        $estacionNombre     = mb_strtolower(trim($row[7] ?? ''));
        $stationId          = $stationsMap[$estacionNombre] ?? null;
        $esPaquete          = trim($row[8] ?? '0') === '1' ? 1 : 0;
        $unidadesPorPaquete = max(1, (int)trim($row[9] ?? '1'));
        $prodUnidadNombre   = mb_strtolower(trim($row[10] ?? ''));

        $productId = uniqid('prod_');

        try {
            $insert->execute([
                $productId,
                $nombre,
                $categoria ?: null,
                $precio,
                $descripcion ?: null,
                $stockInicial,
                $esDisponible,
                $permiteExtras,
                $stationId,
                $esPaquete,
                $unidadesPorPaquete,
            ]);
            $insertedMap[mb_strtolower($nombre)] = $productId;
            if ($esPaquete && $prodUnidadNombre !== '') {
                $packageLinks[] = [$productId, $prodUnidadNombre];
            }
            $created++;
        } catch (PDOException $e) {
            error_log('[bellup-error] import fila ' . ($lineNum + 2) . ': ' . $e->getMessage());
            $errors[] = "Fila " . ($lineNum + 2) . " (\"" . htmlspecialchars($nombre) . "\"): Error al insertar (posible duplicado o dato inválido).";
        }
    }

    // Segunda pasada: enlazar sub_product_id para paquetes
    if (!empty($packageLinks)) {
        $existingMap = [];
        foreach ($pdo->query("SELECT id, LOWER(name) as n FROM products") as $r) {
            $existingMap[$r['n']] = $r['id'];
        }
        $updSub = $pdo->prepare("UPDATE products SET sub_product_id = ? WHERE id = ?");
        foreach ($packageLinks as [$pkgId, $subNombre]) {
            $subId = $insertedMap[$subNombre] ?? $existingMap[$subNombre] ?? null;
            if ($subId) $updSub->execute([$subId, $pkgId]);
        }
    }

    $pdo->commit();

} catch (PDOException $e) {
    handleDbError($e, $pdo);
}

header('HX-Trigger: productsChanged');

// ── Respuesta: modal de resultados ────────────────────────────────────────────
?>
<div id="modal-backdrop"
     class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in"
     onclick="if(event.target === this) document.getElementById('modal-container').innerHTML = ''">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden animate-slide-up p-6 text-center">

        <?php if ($created > 0): ?>
            <div class="w-16 h-16 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-1">Importación completada</h3>
        <?php else: ?>
            <div class="w-16 h-16 bg-amber-50 text-amber-400 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-1">Sin productos nuevos</h3>
        <?php endif; ?>

        <div class="flex justify-center gap-4 my-4">
            <?php if ($created > 0): ?>
            <div class="text-center">
                <div class="text-2xl font-bold text-emerald-600"><?= $created ?></div>
                <div class="text-xs text-gray-400">Creado<?= $created !== 1 ? 's' : '' ?></div>
            </div>
            <?php endif; ?>
            <?php if ($skipped > 0): ?>
            <div class="text-center">
                <div class="text-2xl font-bold text-gray-400"><?= $skipped ?></div>
                <div class="text-xs text-gray-400">Fila<?= $skipped !== 1 ? 's' : '' ?> vacía<?= $skipped !== 1 ? 's' : '' ?></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
            <div class="text-center">
                <div class="text-2xl font-bold text-red-500"><?= count($errors) ?></div>
                <div class="text-xs text-gray-400">Error<?= count($errors) !== 1 ? 'es' : '' ?></div>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border border-red-100 rounded-xl p-3 text-left mb-4 max-h-32 overflow-y-auto">
            <?php foreach ($errors as $err): ?>
                <p class="text-xs text-red-600 mb-0.5"><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <button onclick="document.getElementById('modal-container').innerHTML = ''"
                class="w-full bg-primary hover:bg-primary/90 text-white font-bold py-2.5 px-4 rounded-xl text-sm transition-colors">
            Aceptar
        </button>
    </div>

    <style>
        .animate-slide-up { animation: modalSlideUp .3s cubic-bezier(.16,1,.3,1) forwards; }
        @keyframes modalSlideUp { from { transform: translateY(20px) scale(.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    </style>
</div>

<?php

// ── Funciones de parseo ───────────────────────────────────────────────────────

function errBox(string $msg): string {
    return '<div class="p-4 text-red-600 text-sm font-bold bg-red-50 rounded-xl border border-red-200">'
        . htmlspecialchars($msg) . '</div>';
}

function xlColToIdx(string $ref): int {
    preg_match('/^([A-Z]+)/i', $ref, $m);
    $letters = strtoupper($m[1] ?? '');
    $idx = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $idx = $idx * 26 + (ord($letters[$i]) - 64);
    }
    return $idx;
}

function getCellValue(\SimpleXMLElement $cell, array $ss): string {
    $type = (string)($cell['t'] ?? '');
    if ($type === 's') {
        return $ss[(int)(string)$cell->v] ?? '';
    }
    if ($type === 'inlineStr') {
        return (string)($cell->is->t ?? '');
    }
    return (string)($cell->v ?? '');
}

function parseXlsx(string $path): array|false {
    if (!class_exists('ZipArchive')) return false;

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return false;

    $sheetXml   = $zip->getFromName('xl/worksheets/sheet1.xml');
    $ssXml      = $zip->getFromName('xl/sharedStrings.xml');
    $zip->close();

    if (!$sheetXml) return false;

    // Shared strings
    $sharedStrings = [];
    if ($ssXml) {
        $ssXml = str_replace(' xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"', '', $ssXml);
        $ssDoc = @simplexml_load_string($ssXml);
        if ($ssDoc) {
            foreach ($ssDoc->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } else {
                    $text = '';
                    foreach ($si->r as $r) { $text .= (string)($r->t ?? ''); }
                    $sharedStrings[] = $text;
                }
            }
        }
    }

    // Strip default namespace so SimpleXML can find elements by local name
    $sheetXml = str_replace(' xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"', '', $sheetXml);
    $sheetDoc = @simplexml_load_string($sheetXml);
    if (!$sheetDoc) return false;

    $rows   = [];
    $rowIdx = 0;

    foreach ($sheetDoc->sheetData->row as $xmlRow) {
        $rowNum = (int)($xmlRow['r'] ?? 0);
        if ($rowNum <= 1) continue; // skip header row 1

        // Build column-indexed array for this row
        $cells = [];
        foreach ($xmlRow->c as $cell) {
            $ref = (string)($cell['r'] ?? '');
            $col = xlColToIdx($ref); // 1-based
            if ($col >= 1 && $col <= 11) {
                $cells[$col] = getCellValue($cell, $sharedStrings);
            }
        }

        // Map to 0-based sequential array [0..10]
        $row = [];
        for ($c = 1; $c <= 11; $c++) {
            $row[] = $cells[$c] ?? '';
        }

        $rows[$rowIdx++] = $row;
    }

    return $rows;
}

function parseCsv(string $path): array|false {
    $handle = fopen($path, 'r');
    if (!$handle) return false;

    // Detect and skip BOM
    $bom = fread($handle, 3);
    if ($bom !== "\xEF\xBB\xBF") rewind($handle);

    $rows   = [];
    $lineNo = 0;

    while (($cols = fgetcsv($handle, 0, ',')) !== false) {
        $lineNo++;
        if ($lineNo === 1) continue; // skip header

        // Normalize to 11 columns
        $row = array_pad(array_map('trim', $cols), 11, '');
        $rows[] = array_slice($row, 0, 11);
    }

    fclose($handle);
    return $rows;
}
