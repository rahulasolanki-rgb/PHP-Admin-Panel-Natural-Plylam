<?php
require_once 'auth_middleware.php';
require_once 'order_service.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

function resolve_cart_user_context(PDO $pdo, array $user): array {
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
        echo json_encode(['success' => false, 'message' => 'Only customers and sales persons can access cart.']);
        exit;
    }

    $customer_id = (int)($_GET['customer_id'] ?? 0);
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        $payload = json_decode(file_get_contents('php://input'), true) ?? [];
        if ($customer_id === 0) {
            $customer_id = (int)($payload['customer_id'] ?? 0);
        }
    }

    if ($customer_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'customer_id is required for sales person cart access.']);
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
        echo json_encode(['success' => false, 'message' => 'Customer login not found for cart operations.']);
        exit;
    }

    return [
        'user_id' => $cart_user_id,
        'customer_id' => $customer_id,
    ];
}

$cart_context = resolve_cart_user_context($pdo, $user);
$cart_user_id = $cart_context['user_id'];

try {
    $customer_context = fetch_customer_context($pdo, $cart_context['customer_id']);
    $pricing_type = (int)$customer_context['pricing_type'];
    $price_column = build_price_column_for_tier($pricing_type);
} catch (RuntimeException $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT ci.product_id, p.priceUnit, p.name, p.{$price_column} AS price, ci.quantity, (p.{$price_column} * ci.quantity) AS line_total FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.user_id = ? ORDER BY ci.id DESC");
    $stmt->execute([$cart_user_id]);
    $items = $stmt->fetchAll();

    $total = 0;
    foreach ($items as $item) {
        $total += (float)$item['line_total'];
    }

    echo json_encode(['items' => $items, 'total' => $total, 'pricing_type' => $pricing_type]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true) ?? [];
    $product_id = $payload['product_id'] ?? null;
    $quantity = (int)($payload['quantity'] ?? 0);

    if (!$product_id || $quantity < 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'product_id and quantity >= 1 are required.']);
        exit;
    }

    $stmt_product = $pdo->prepare("SELECT id FROM products WHERE id = ? AND status = 'Active'");
    $stmt_product->execute([$product_id]);
    if (!$stmt_product->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)');
    $stmt->execute([$cart_user_id, $product_id, $quantity]);

    echo json_encode(['success' => true, 'message' => 'Cart updated successfully.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $product_id = $_GET['product_id'] ?? null;

    if ($product_id) {
        $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$cart_user_id, $product_id]);
        echo json_encode(['success' => true, 'message' => 'Item removed from cart.']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $stmt->execute([$cart_user_id]);
    echo json_encode(['success' => true, 'message' => 'Cart cleared.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
?>
