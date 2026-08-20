<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN']);

$pdo = getDB();

$id = $_POST['id'] ?? null;
$name = trim($_POST['name'] ?? '');
$role = $_POST['role'] ?? 'WAITER';
$pin = trim($_POST['pin'] ?? '');
$station_id = $_POST['station_id'] ?: null;
$active = isset($_POST['active']) ? 1 : 0;

$validRoles = ['ADMIN', 'WAITER', 'CASHIER', 'KITCHEN'];
if (empty($name) || !in_array($role, $validRoles) || !preg_match('/^\d{4}$/', $pin)) {
    die('<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: Nombre, rol válido y PIN de 4 dígitos son requeridos.</div>');
}

try {
    if ($id) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, role = ?, pin = ?, station_id = ?, active = ? WHERE id = ?");
        $stmt->execute([$name, $role, $pin, $station_id, $active, $id]);
    } else {
        $newId = uniqid('usr_');
        $stmt = $pdo->prepare("INSERT INTO users (id, name, role, pin, station_id, active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$newId, $name, $role, $pin, $station_id, $active]);
    }
    echo '';
    header('HX-Trigger: usersChanged');
} catch (PDOException $e) {
    handleDbError($e);
}
