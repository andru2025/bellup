<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$stations = $pdo->query(
    "SELECT name FROM preparation_stations WHERE active = 1 ORDER BY name"
)->fetchAll(PDO::FETCH_COLUMN);
$stationList = implode(' | ', $stations) ?: 'Sin estaciones configuradas';

// ── Helpers ──────────────────────────────────────────────────────────────────

function xlCol(int $n): string {
    $r = '';
    while ($n > 0) { $n--; $r = chr(65 + $n % 26) . $r; $n = intdiv($n, 26); }
    return $r;
}

function xlStr(string $col, int $row, string $val, int $style = 0): string {
    $ref = $col . $row;
    $v   = htmlspecialchars($val, ENT_XML1, 'UTF-8');
    return "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t xml:space=\"preserve\">{$v}</t></is></c>";
}

function xlNum(string $col, int $row, $val, int $style = 0): string {
    $ref = $col . $row;
    return "<c r=\"{$ref}\" s=\"{$style}\"><v>" . (float)$val . "</v></c>";
}

// ── Definición de columnas ────────────────────────────────────────────────────

$headers = [
    'nombre', 'categoria', 'precio', 'descripcion',
    'stock_inicial', 'es_disponible', 'permite_extras', 'estacion_nombre',
    'es_paquete', 'unidades_por_paquete', 'producto_unidad_nombre',
];

$hints = [
    'Obligatorio. Nombre del producto.',
    'Opcional. Ej: Bebidas, Comidas.',
    'Obligatorio. Número. Ej: 12.50',
    'Opcional. Descripción breve.',
    'Opcional. Entero ≥ 0. Ej: 10',
    '1 = Visible, 0 = Oculto',
    '1 = Con extras, 0 = Sin extras',
    'Opcional. Estaciones: ' . $stationList,
    '1 = Es caja/paquete, 0 = Unidad individual',
    'Entero ≥ 1. Cuántas unidades trae la caja. Ej: 24',
    'Opcional. Nombre exacto del producto-unidad que contiene esta caja.',
];

$example = [
    'Hamburguesa Clásica', 'Comidas', '12.50', 'Con papas fritas',
    '20', '1', '0', $stations[0] ?? '',
    '0', '1', '',
];

$colWidths = [25, 16, 12, 28, 14, 14, 14, 26, 12, 22, 30];

// ── Construcción de sheet1.xml ────────────────────────────────────────────────

$colsXml = '<cols>';
foreach ($colWidths as $i => $w) {
    $c = $i + 1;
    $colsXml .= "<col min=\"{$c}\" max=\"{$c}\" width=\"{$w}\" customWidth=\"1\"/>";
}
$colsXml .= '</cols>';

$sheetData = '<sheetData>';

// Fila 1: encabezados en negrita
$row1 = '<row r="1">';
foreach ($headers as $i => $h) {
    $row1 .= xlStr(xlCol($i + 1), 1, $h, 1); // style 1 = bold
}
$row1 .= '</row>';

// Fila 2: indicaciones en gris itálico
$row2 = '<row r="2">';
foreach ($hints as $i => $h) {
    $row2 .= xlStr(xlCol($i + 1), 2, $h, 2); // style 2 = gray italic
}
$row2 .= '</row>';

// Fila 3: ejemplo (eliminar antes de importar)
$row3 = '<row r="3">';
foreach ($example as $i => $v) {
    $col = xlCol($i + 1);
    // precio (C) y stock_inicial (E) y es_disponible (F) y permite_extras (G) son numéricos
    if (in_array($i, [2, 4, 5, 6, 8, 9])) {
        $row3 .= xlNum($col, 3, $v);
    } else {
        $row3 .= xlStr($col, 3, $v);
    }
}
$row3 .= '</row>';

$sheetData .= $row1 . $row2 . $row3 . '</sheetData>';

$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . $colsXml
    . $sheetData
    . '</worksheet>';

// ── Ficheros del paquete XLSX ─────────────────────────────────────────────────

$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    . '<Default Extension="xml"  ContentType="application/xml"/>'
    . '<Override PartName="/xl/workbook.xml"            ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
    . '<Override PartName="/xl/worksheets/sheet1.xml"  ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
    . '<Override PartName="/xl/styles.xml"             ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
    . '</Types>';

$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
    . '</Relationships>';

$wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
    . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"    Target="styles.xml"/>'
    . '</Relationships>';

$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
    . '         xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
    . '<sheets><sheet name="Productos" sheetId="1" r:id="rId1"/></sheets>'
    . '</workbook>';

$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<fonts count="3">'
    .   '<font><sz val="11"/><name val="Calibri"/></font>'                                       // 0 normal
    .   '<font><b/><sz val="11"/><name val="Calibri"/></font>'                                   // 1 bold
    .   '<font><i/><sz val="10"/><color rgb="FF999999"/><name val="Calibri"/></font>'            // 2 gray italic
    . '</fonts>'
    . '<fills count="2">'
    .   '<fill><patternFill patternType="none"/></fill>'
    .   '<fill><patternFill patternType="gray125"/></fill>'
    . '</fills>'
    . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
    . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
    . '<cellXfs count="3">'
    .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'   // 0 default
    .   '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>'   // 1 bold
    .   '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0"/>'   // 2 gray italic
    . '</cellXfs>'
    . '</styleSheet>';

// ── Generar XLSX con ZipArchive ───────────────────────────────────────────────

$tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
$zip = new ZipArchive();
$zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('[Content_Types].xml',       $contentTypes);
$zip->addFromString('_rels/.rels',               $rels);
$zip->addFromString('xl/_rels/workbook.xml.rels',$wbRels);
$zip->addFromString('xl/workbook.xml',           $workbook);
$zip->addFromString('xl/styles.xml',             $styles);
$zip->addFromString('xl/worksheets/sheet1.xml',  $sheetXml);
$zip->close();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="plantilla_productos.xlsx"');
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: no-cache');
readfile($tmp);
unlink($tmp);
