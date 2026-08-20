<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_POST['id'] ?? null;
$number = trim($_POST['number'] ?? '');
$area_id = $_POST['area_id'] ?? null;

if (empty($number) || empty($area_id)) {
    die('<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: Número y zona son requeridos.</div>');
}

try {
    if ($id) {
        $stmt = $pdo->prepare("UPDATE `tables` SET number = ?, area_id = ? WHERE id = ?");
        $stmt->execute([$number, $area_id, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO `tables` (id, number, area_id, status) VALUES (?, ?, ?, 'FREE')");
        $stmt->execute([uniqid('tbl_'), $number, $area_id]);
    }
    echo '';
    header('HX-Trigger: areasChanged');
} catch (PDOException $e) {
    handleDbError($e);
}
