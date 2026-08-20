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
    case 'today':
        $whereSP = "DATE(sp.created_at) = '$now'";
        $whereO  = "DATE(o.created_at) = '$now'";
        break;
    case 'week':
        $whereSP = "sp.created_at >= '" . date('Y-m-d', strtotime('-7 days')) . "'";
        $whereO  = "o.created_at >= '" . date('Y-m-d', strtotime('-7 days')) . "'";
        break;
    case 'year':
        $whereSP = "sp.created_at >= '" . date('Y-01-01') . "'";
        $whereO  = "o.created_at >= '" . date('Y-01-01') . "'";
        break;
    case 'custom':
        $from    = $dateFrom ?: $now;
        $to      = $dateTo   ?: $now;
        $whereSP = "DATE(sp.created_at) BETWEEN '$from' AND '$to'";
        $whereO  = "DATE(o.created_at) BETWEEN '$from' AND '$to'";
        break;
    default:
        $filter  = 'month';
        $whereSP = "sp.created_at >= '" . date('Y-m-01') . "'";
        $whereO  = "o.created_at >= '" . date('Y-m-01') . "'";
}

$productId     = trim($_GET['product_id'] ?? '');
$spProdWhere   = $productId ? "AND sp.product_id = ?" : '';
$oiProdWhere   = $productId ? "AND oi.product_id = ?" : '';
$productParams = $productId ? [$productId, $productId] : [];

$sql = "
SELECT product_id,
       MAX(product_name) AS product_name,
       MAX(category)     AS category,
       MAX(sale_price)   AS sale_price,
       SUM(in_units)     AS in_units,
       SUM(in_cost)      AS in_cost,
       SUM(out_units)    AS out_units,
       SUM(out_revenue)  AS out_revenue
FROM (
    SELECT sp.product_id,
           COALESCE(p.name,'[Eliminado]') AS product_name,
           COALESCE(p.category,'')        AS category,
           COALESCE(p.price, 0)           AS sale_price,
           SUM(sp.quantity)               AS in_units,
           SUM(sp.total_cost)             AS in_cost,
           0 AS out_units, 0 AS out_revenue
    FROM stock_purchases sp
    LEFT JOIN products p ON sp.product_id = p.id
    WHERE $whereSP $spProdWhere
    GROUP BY sp.product_id

    UNION ALL

    SELECT oi.product_id,
           COALESCE(p.name, oi.product_name, '[Eliminado]') AS product_name,
           COALESCE(p.category,'')                          AS category,
           COALESCE(p.price, 0)                             AS sale_price,
           0 AS in_units, 0 AS in_cost,
           SUM(oi.quantity)               AS out_units,
           SUM(oi.quantity * oi.unit_price) AS out_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE o.status = 'CLOSED'
      AND oi.product_id IS NOT NULL
      AND $whereO $oiProdWhere
    GROUP BY oi.product_id
) AS t
GROUP BY product_id
ORDER BY out_revenue DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($productParams);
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

$headers   = ['Producto','Categoría','Precio Venta','Entradas (uds)','Costo Compras ($)','P. Compra Prom. ($)','Salidas (uds)','Ingresos Ventas ($)','Balance ($)','Margen (%)'];
$colWidths = [30, 18, 14, 14, 18, 18, 14, 20, 14, 12];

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
    $avgCost = (float)$r['in_units'] > 0 ? (float)$r['in_cost'] / (float)$r['in_units'] : 0;
    $cogs    = (float)$r['out_units'] * $avgCost;
    $balance = (float)$r['out_revenue'] - $cogs;
    $margin  = (float)$r['out_revenue'] > 0 ? round(($balance / (float)$r['out_revenue']) * 100, 2) : 0;
    $dataRow  = '<row r="' . $rowNum . '">';
    $avgCost  = (float)$r['in_units'] > 0 ? round((float)$r['in_cost'] / (float)$r['in_units'], 4) : 0;
    $dataRow .= xlStr(xlCol(1),  $rowNum, (string)$r['product_name']);
    $dataRow .= xlStr(xlCol(2),  $rowNum, (string)$r['category']);
    $dataRow .= xlNum(xlCol(3),  $rowNum, $r['sale_price']);
    $dataRow .= xlNum(xlCol(4),  $rowNum, $r['in_units']);
    $dataRow .= xlNum(xlCol(5),  $rowNum, $r['in_cost']);
    $dataRow .= xlNum(xlCol(6),  $rowNum, $avgCost);
    $dataRow .= xlNum(xlCol(7),  $rowNum, $r['out_units']);
    $dataRow .= xlNum(xlCol(8),  $rowNum, $r['out_revenue']);
    $dataRow .= xlNum(xlCol(9),  $rowNum, $balance);
    $dataRow .= xlNum(xlCol(10), $rowNum, $margin);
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
    . '<sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets>'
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
$filename = 'reporte_inventario_' . ($filterLabels[$filter] ?? $filter) . '_' . date('Y-m-d') . '.xlsx';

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
