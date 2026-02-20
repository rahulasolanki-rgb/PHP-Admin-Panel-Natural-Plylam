<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($user['role'] !== 'Customer' && $user['role'] !== 'Sub-user') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only customers can access cart.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT ci.product_id, p.name, p.price, ci.quantity, (p.price * ci.quantity) AS line_total FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.user_id = ? ORDER BY ci.id DESC');
    $stmt->execute([$user['id']]);
    $items = $stmt->fetchAll();

    $total = 0;
    foreach ($items as $item) {
        $total += (float)$item['line_total'];
    }

    echo json_encode(['items' => $items, 'total' => $total]);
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
    $stmt->execute([$user['id'], $product_id, $quantity]);

    echo json_encode(['success' => true, 'message' => 'Cart updated successfully.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $product_id = $_GET['product_id'] ?? null;

    if ($product_id) {
        $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$user['id'], $product_id]);
        echo json_encode(['success' => true, 'message' => 'Item removed from cart.']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    echo json_encode(['success' => true, 'message' => 'Cart cleared.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
?>
