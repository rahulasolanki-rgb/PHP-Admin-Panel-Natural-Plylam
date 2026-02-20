<?php
require_once 'auth_middleware.php';
require_once 'order_service.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

if ($user['role'] !== 'Customer' && $user['role'] !== 'Sub-user') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only customers can checkout.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT product_id, quantity FROM cart_items WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $items = $stmt->fetchAll();

    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
        exit;
    }

    $result = create_order_for_customer($pdo, (int)$user['customer_id'], $items);

    $stmt_clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $stmt_clear->execute([$user['id']]);

    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Checkout completed successfully.', 'order_id' => $result['order_id'], 'amount' => $result['amount']]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Checkout failed.']);
}
?>
