<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

header('Content-Type: application/json');

$pdo    = getDB();
$period = $_GET['period'] ?? 'daily';
$from   = $_GET['from']   ?? null;
$to     = $_GET['to']     ?? null;

$from = ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) ? $from : null;
$to   = ($to   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   ? $to   : null;

function queryRows(PDO $pdo, string $period, ?string $from, ?string $to): array {
    switch ($period) {
        case 'daily':
            $f = $from ?? date('Y-m-d', strtotime('-6 days'));
            $t = $to   ?? date('Y-m-d');
            return $pdo->query("
                SELECT DATE(created_at) as label, COALESCE(SUM(total),0) as total
                FROM orders WHERE status='CLOSED' AND DATE(created_at) BETWEEN '$f' AND '$t'
                GROUP BY DATE(created_at) ORDER BY label ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

        case 'weekly':
            $f = $from ?? date('Y-m-d', strtotime('-56 days'));
            $t = $to   ?? date('Y-m-d');
            return $pdo->query("
                SELECT DATE_SUB(DATE(created_at), INTERVAL (DAYOFWEEK(created_at)+5)%7 DAY) as label,
                       COALESCE(SUM(total),0) as total
                FROM orders WHERE status='CLOSED' AND DATE(created_at) BETWEEN '$f' AND '$t'
                GROUP BY label ORDER BY label ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

        case 'monthly':
            $f = $from ? date('Y-m-01', strtotime($from)) : date('Y-m-01', strtotime('-365 days'));
            $t = $to   ? date('Y-m-t',  strtotime($to))   : date('Y-m-t');
            return $pdo->query("
                SELECT DATE_FORMAT(created_at,'%Y-%m') as label, COALESCE(SUM(total),0) as total
                FROM orders WHERE status='CLOSED' AND DATE(created_at) BETWEEN '$f' AND '$t'
                GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY label ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

        case 'annual':
            $fy = $from ? date('Y', strtotime($from)) : (string)(date('Y') - 4);
            $ty = $to   ? date('Y', strtotime($to))   : date('Y');
            return $pdo->query("
                SELECT DATE_FORMAT(created_at,'%Y') as label, COALESCE(SUM(total),0) as total
                FROM orders WHERE status='CLOSED'
                AND YEAR(created_at) BETWEEN '$fy' AND '$ty'
                GROUP BY DATE_FORMAT(created_at,'%Y') ORDER BY label ASC
            ")->fetchAll(PDO::FETCH_ASSOC);
    }
    return [];
}

function fillGaps(array $rows, string $period, ?string $from, ?string $to): array {
    $map = [];
    foreach ($rows as $r) { $map[$r['label']] = (float)$r['total']; }
    $out = [];

    switch ($period) {
        case 'daily':
            $cur = new DateTime($from ?? date('Y-m-d', strtotime('-6 days')));
            $end = new DateTime($to   ?? date('Y-m-d'));
            while ($cur <= $end) {
                $lbl = $cur->format('Y-m-d');
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
                $cur->modify('+1 day');
            }
            break;

        case 'weekly':
            $cur = new DateTime($from ?? date('Y-m-d', strtotime('-56 days')));
            $end = new DateTime($to   ?? date('Y-m-d'));
            $dow = (int)$cur->format('N');
            if ($dow > 1) $cur->modify('-'.($dow - 1).' days');
            while ($cur <= $end) {
                $lbl = $cur->format('Y-m-d');
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
                $cur->modify('+7 days');
            }
            break;

        case 'monthly':
            $cur = new DateTime($from ? date('Y-m-01', strtotime($from)) : date('Y-m-01', strtotime('-365 days')));
            $end = new DateTime($to   ? date('Y-m-01', strtotime($to))   : date('Y-m-01'));
            while ($cur <= $end) {
                $lbl = $cur->format('Y-m');
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
                $cur->modify('+1 month');
            }
            break;

        case 'annual':
            $fy = (int)($from ? date('Y', strtotime($from)) : date('Y') - 4);
            $ty = (int)($to   ? date('Y', strtotime($to))   : date('Y'));
            for ($y = $fy; $y <= $ty; $y++) {
                $lbl = (string)$y;
                $out[] = ['label' => $lbl, 'total' => $map[$lbl] ?? 0.0];
            }
            break;
    }
    return $out;
}

$rows   = queryRows($pdo, $period, $from, $to);
$filled = fillGaps($rows, $period, $from, $to);

echo json_encode(['rows' => $filled]);
