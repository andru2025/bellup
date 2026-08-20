<?php
require_once '../../database.php';
session_start();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

// CSRF nonce
if (empty($input['nonce']) || $input['nonce'] !== ($_SESSION['menu_nonce'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Token inválido. Recarga la página e inténtalo de nuevo.']);
    exit;
}

// Rotate nonce
$_SESSION['menu_nonce'] = bin2hex(random_bytes(16));

// Rate limiting: 5 pedidos por hora por sesión
$now  = time();
$sent = $_SESSION['menu_orders_sent'] ?? [];
$sent = array_values(array_filter($sent, fn($t) => ($now - $t) < 3600));
if (count($sent) >= 5) {
    http_response_code(429);
    echo json_encode(['error' => 'Límite de pedidos alcanzado. Espera un momento antes de enviar otro.']);
    exit;
}

$type = $input['type'] ?? 'DIRECT';
if (!in_array($type, ['DINE_IN', 'DIRECT', 'DELIVERY'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de pedido inválido.']);
    exit;
}

$items = $input['items'] ?? [];
if (empty($items)) {
    http_response_code(400);
    echo json_encode(['error' => 'El pedido no tiene ítems.']);
    exit;
}

$customerName    = trim($input['customer_name'] ?? '');
$customerPhone   = trim($input['customer_phone'] ?? '');
$deliveryAddress = trim($input['delivery_address'] ?? '');

if (empty($customerName)) {
    http_response_code(400);
    echo json_encode(['error' => 'El nombre es requerido.']);
    exit;
}

$pdo = getDB();

// Validate product IDs
$validIds = [];
foreach ($pdo->query("SELECT id FROM products WHERE is_available = 1") as $row) {
    $validIds[$row['id']] = true;
}
foreach ($items as $item) {
    if (!empty($item['id']) && !isset($validIds[$item['id']])) {
        http_response_code(400);
        echo json_encode(['error' => 'Producto no disponible: ' . htmlspecialchars($item['name'] ?? '')]);
        exit;
    }
}

$total = 0;
foreach ($items as $item) {
    $qty   = max(1, intval($item['qty'] ?? 1));
    $price = floatval($item['price'] ?? 0);
    $total += $price * $qty;
    foreach ($item['extras'] ?? [] as $e) {
        $total += floatval($e['price'] ?? 0) * $qty;
    }
}

try {
    $pdo->beginTransaction();

    $orderId = uniqid('ord_');
    $now     = date('Y-m-d H:i:s');

    $pdo->prepare("
        INSERT INTO orders
            (id, table_id, table_name, area_name, waiter_id, waiter_name,
             customer_name, customer_doc, customer_phone, delivery_address,
             status, type, total, source, created_at)
        VALUES (?, NULL, '', '', NULL, 'Cliente Digital',
                ?, '', ?, ?,
                'PENDING', ?, ?, 'CUSTOMER', ?)
    ")->execute([$orderId, $customerName, $customerPhone, $deliveryAddress, $type, $total, $now]);

    foreach ($items as $item) {
        $itemId = uniqid('oi_');
        $qty    = max(1, intval($item['qty'] ?? 1));
        $pdo->prepare("
            INSERT INTO order_items (id, order_id, product_id, product_name, quantity, unit_price, notes, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING')
        ")->execute([$itemId, $orderId, $item['id'] ?: null, $item['name'], $qty, floatval($item['price']), trim($item['notes'] ?? '')]);

        foreach ($item['extras'] ?? [] as $extra) {
            $pdo->prepare("INSERT INTO order_item_extras (id, order_item_id, name, price) VALUES (?, ?, ?, ?)")
                ->execute([uniqid('oie_'), $itemId, $extra['name'], floatval($extra['price'])]);
        }
    }

    $pdo->commit();

    $sent[] = time();
    $_SESSION['menu_orders_sent'] = $sent;

    $company  = $pdo->query("SELECT whatsapp, phone FROM company_info LIMIT 1")->fetch();
    $waNumber = preg_replace('/\D/', '', $company['whatsapp'] ?: $company['phone'] ?? '');

    echo json_encode([
        'success'   => true,
        'order_id'  => $orderId,
        'whatsapp'  => $waNumber,
        'total'     => $total,
        'new_nonce' => $_SESSION['menu_nonce'],
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Error interno. Intenta de nuevo.']);
}
