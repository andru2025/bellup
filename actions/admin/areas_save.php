<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();
$id = $_POST['id'] ?? null;
$name = trim($_POST['name'] ?? '');

if (empty($name)) {
    die('<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: El nombre es requerido.</div>');
}

try {
    if ($id) {
        $stmt = $pdo->prepare("UPDATE areas SET name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO areas (id, name) VALUES (?, ?)");
        $stmt->execute([uniqid('area_'), $name]);
    }
    echo '';
    header('HX-Trigger: areasChanged');
} catch (PDOException $e) {
    handleDbError($e);
}
