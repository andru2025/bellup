<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$filter   = $_GET['filter']    ?? 'month';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to']   ?? '';
$now      = date('Y-m-d');

switch ($filter) {
    case 'today':  $whereDate = "DATE(sp.created_at) = '$now'"; break;
    case 'week':   $whereDate = "sp.created_at >= '" . date('Y-m-d', strtotime('-7 days')) . "'"; break;
    case 'year':   $whereDate = "sp.created_at >= '" . date('Y-01-01') . "'"; break;
    case 'custom':
        $from = $dateFrom ?: $now;
        $to   = $dateTo   ?: $now;
        $whereDate = "DATE(sp.created_at) BETWEEN '$from' AND '$to'";
        break;
    default:
        $filter    = 'month';
        $whereDate = "sp.created_at >= '" . date('Y-m-01') . "'";
}

$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');

$extraWhere   = '';
$filterParams = [];
if ($search !== '') {
    $extraWhere    .= " AND (p.name LIKE ? OR p.category LIKE ?)";
    $filterParams[] = "%$search%";
    $filterParams[] = "%$search%";
}
if ($category !== '') {
    $extraWhere    .= " AND p.category = ?";
    $filterParams[] = $category;
}

$stmt = $pdo->prepare("
    SELECT sp.created_at, p.name AS product_name, p.category,
           sp.quantity, sp.unit_cost, sp.total_cost, sp.notes
    FROM stock_purchases sp
    LEFT JOIN products p ON sp.product_id = p.id
    WHERE $whereDate $extraWhere
    ORDER BY sp.created_at DESC
");
$stmt->execute($filterParams);
$rows = $stmt->fetchAll();

// XLSX helpers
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

$headers   = ['Fecha','Producto','Categoría','Cantidad','Costo Unit. ($)','Total ($)','Notas'];
$colWidths = [18, 28, 18, 12, 16, 16, 30];

$colsXml = '<cols>';
foreach ($colWidths as $i => $w) {
    $c = $i + 1;
    $colsXml .= "<col min=\"{$c}\" max=\"{$c}\" width=\"{$w}\" customWidth=\"1\"/>";
}
$colsXml .= '</cols>';

$sheetData = '<sheetData>';

// Header row (bold)
$row1 = '<row r="1">';
foreach ($headers as $i => $h) {
    $row1 .= xlStr(xlCol($i + 1), 1, $h, 1);
}
$row1 .= '</row>';
$sheetData .= $row1;

// Data rows
$rowNum = 2;
foreach ($rows as $r) {
    $dataRow  = '<row r="' . $rowNum . '">';
    $dataRow .= xlStr(xlCol(1), $rowNum, date('d/m/Y H:i', strtotime($r['created_at'])));
    $dataRow .= xlStr(xlCol(2), $rowNum, $r['product_name'] ?? '[Eliminado]');
    $dataRow .= xlStr(xlCol(3), $rowNum, $r['category'] ?? '');
    $dataRow .= xlNum(xlCol(4), $rowNum, $r['quantity']);
    $dataRow .= xlNum(xlCol(5), $rowNum, $r['unit_cost']);
    $dataRow .= xlNum(xlCol(6), $rowNum, $r['total_cost']);
    $dataRow .= xlStr(xlCol(7), $rowNum, $r['notes'] ?? '');
    $dataRow .= '</row>';
    $sheetData .= $dataRow;
    $rowNum++;
}
$sheetData .= '</sheetData>';

$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . $colsXml . $sheetData . '</worksheet>';

$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    . '<Default Extension="xml"  ContentType="application/xml"/>'
    . '<Override PartName="/xl/workbook.xml"           ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
    . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
    . '<Override PartName="/xl/styles.xml"            ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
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
    . '<sheets><sheet name="Historial" sheetId="1" r:id="rId1"/></sheets>'
    . '</workbook>';

$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<fonts count="2">'
    .   '<font><sz val="11"/><name val="Calibri"/></font>'
    .   '<font><b/><sz val="11"/><name val="Calibri"/></font>'
    . '</fonts>'
    . '<fills count="2">'
    .   '<fill><patternFill patternType="none"/></fill>'
    .   '<fill><patternFill patternType="gray125"/></fill>'
    . '</fills>'
    . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
    . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
    . '<cellXfs count="2">'
    .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
    .   '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>'
    . '</cellXfs>'
    . '</styleSheet>';

$filterLabels = ['today'=>'Hoy','week'=>'Semana','month'=>'Mes','year'=>'Año','custom'=>'Personalizado'];
$suffix = ($filterLabels[$filter] ?? $filter) . ($category ? '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $category) : '');
$filename = 'historial_compras_' . $suffix . '_' . date('Y-m-d') . '.xlsx';

$tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
$zip = new ZipArchive();
$zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('[Content_Types].xml',        $contentTypes);
$zip->addFromString('_rels/.rels',                $rels);
$zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
$zip->addFromString('xl/workbook.xml',            $workbook);
$zip->addFromString('xl/styles.xml',              $styles);
$zip->addFromString('xl/worksheets/sheet1.xml',   $sheetXml);
$zip->close();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: no-cache');
readfile($tmp);
unlink($tmp);
