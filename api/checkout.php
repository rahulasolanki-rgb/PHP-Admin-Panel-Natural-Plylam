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

function resolve_checkout_context(PDO $pdo, array $user): array {
    $is_customer = $user['role'] === 'Customer' || $user['role'] === 'Sub-user';
    $is_sales_person = $user['role'] === 'Sales Person';

    if ($is_customer) {
        return [
            'user_id' => (int)$user['id'],
            'customer_id' => (int)$user['customer_id'],
        ];
    }

    if (!$is_sales_person) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only customers and sales persons can checkout.']);
        exit;
    }

    $payload = json_decode(file_get_contents('php://input'), true) ?? [];
    $customer_id = (int)($payload['customer_id'] ?? ($_GET['customer_id'] ?? 0));

    if ($customer_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'customer_id is required for sales person checkout.']);
        exit;
    }

    $stmt_customer = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND sales_person_id = ?');
    $stmt_customer->execute([$customer_id, $user['id']]);
    if (!$stmt_customer->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Customer is not assigned to this sales person.']);
        exit;
    }

    $stmt_cart_user = $pdo->prepare("SELECT id FROM users WHERE customer_id = ? AND role = 'Customer' ORDER BY id ASC LIMIT 1");
    $stmt_cart_user->execute([$customer_id]);
    $cart_user_id = (int)$stmt_cart_user->fetchColumn();

    if ($cart_user_id <= 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Customer login not found for checkout.']);
        exit;
    }

    return [
        'user_id' => $cart_user_id,
        'customer_id' => $customer_id,
    ];
}

$checkout_context = resolve_checkout_context($pdo, $user);

try {
    $stmt = $pdo->prepare('SELECT product_id, quantity FROM cart_items WHERE user_id = ?');
    $stmt->execute([$checkout_context['user_id']]);
    $items = $stmt->fetchAll();

    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
        exit;
    }

    $result = create_order_for_customer($pdo, $checkout_context['customer_id'], $items, $user);

    $stmt_clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $stmt_clear->execute([$checkout_context['user_id']]);

    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Checkout completed successfully.', 'order_id' => $result['order_id'], 'amount' => $result['amount'], 'pricing_type' => $result['pricing_type']]);
} catch (RuntimeException $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Checkout failed.']);
}
?>
