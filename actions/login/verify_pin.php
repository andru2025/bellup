<?php
session_start();
require_once '../../database.php';
$pdo = getDB();

$userId = $_POST['user_id'] ?? null;
$pin    = $_POST['pin']     ?? null;

if (!$userId || !$pin) {
    echo '<div id="pin-error" class="px-6 pt-4 text-center text-red-500 font-medium text-sm">Datos inválidos</div>';
    exit;
}

$lockKey = 'pin_lock_' . $userId;
$attKey  = 'pin_att_'  . $userId;
$lockUntil = $_SESSION[$lockKey] ?? 0;
if (time() < $lockUntil) {
    $mins = (int) ceil(($lockUntil - time()) / 60);
    echo '<div id="pin-error" class="px-6 pt-4 text-center text-red-500 font-medium text-sm">Cuenta bloqueada. Intenta en ' . $mins . ' min.</div>';
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, role, station_id FROM users WHERE id = ? AND pin = ? AND active = 1");
$stmt->execute([$userId, $pin]);
$user = $stmt->fetch();

if ($user) {
    $_SESSION[$attKey]  = 0;
    $_SESSION[$lockKey] = 0;
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['station_id'] = $user['station_id'];
    session_regenerate_id(true);
    header('HX-Redirect: ./');
    exit;
} else {
    $_SESSION[$attKey] = ($_SESSION[$attKey] ?? 0) + 1;
    if ($_SESSION[$attKey] >= 5) {
        $_SESSION[$lockKey] = time() + 900;
        $_SESSION[$attKey]  = 0;
    }
    header('HX-Retarget: #pin-error');
    header('HX-Reswap: outerHTML');
    echo '<div id="pin-error" class="px-6 pt-4 text-center text-red-500 font-medium text-sm animate-pulse">PIN Incorrecto</div>';
    echo '<script>pin = ""; document.getElementById("pin-input").value = ""; for(let i=1;i<=4;i++) document.getElementById("dot-"+i).classList.remove("dot-active");</script>';
    exit;
}
