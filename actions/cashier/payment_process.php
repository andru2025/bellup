<?php
require_once '../middleware.php';
require_once '../../database.php';
requireAuth(['ADMIN', 'CASHIER']);

$pdo = getDB();
$orderId = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$orderId) die();

$currencyCode = $_POST['currency_code'] ?? 'USD';
$method = $_POST['method'] ?? 'CASH';
$originalAmount = floatval($_POST['original_amount'] ?? 0);

if ($originalAmount <= 0) {
    die('<div class="p-4 text-center text-red-500 font-bold bg-white rounded-xl">Error: Monto inválido.</div>');
}

// Get exchange rate for the selected currency
$cur = $pdo->prepare("SELECT * FROM currencies WHERE code = ?");
$cur->execute([$currencyCode]);
$currency = $cur->fetch();
$rate = $currency ? $currency['rate'] : 1;

// Convert to base currency
$baseAmount = $originalAmount / $rate;

try {
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("INSERT INTO payments (id, order_id, amount, method, currency_code, exchange_rate, original_amount, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([uniqid('pay_'), $orderId, $baseAmount, $method, $currencyCode, $rate, $originalAmount, $now]);
    
    // Re-render the payment modal by including it directly
    $_GET['id'] = $orderId;
    include __DIR__ . '/payment_modal.php';
    exit;
} catch (PDOException $e) {
    handleDbError($e, $pdo);
}
