<?php
require_once 'auth_middleware.php';
require_once 'order_service.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $order_id = $_GET['id'] ?? null;

        if ($order_id) {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();

            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Order not found.']);
                exit;
            }

            $is_owner = ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') && (int)$order['customer_id'] === (int)$user['customer_id'];
            $is_sales_owner = $user['role'] === 'Sales Person' && (int)$order['sales_person_id'] === (int)$user['id'];
            $is_admin = in_array($user['role'], ['Super Admin', 'Admin / Owner', 'Manager'], true);

            if (!$is_owner && !$is_sales_owner && !$is_admin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $stmt_items = $pdo->prepare('SELECT product_id, productName, quantity, unitPrice FROM order_items WHERE order_id = ?');
            $stmt_items->execute([$order_id]);
            $order['items'] = $stmt_items->fetchAll();

            echo json_encode($order);
            exit;
        }

        $sql = 'SELECT * FROM orders';
        $params = [];

        if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
            $sql .= ' WHERE customer_id = ?';
            $params[] = $user['customer_id'];
        } elseif ($user['role'] === 'Sales Person') {
            $scope = $_GET['scope'] ?? 'assigned';

            if ($scope === 'mine') {
                $sql .= ' WHERE sales_person_id = ?';
                $params[] = $user['id'];
            } else {
                $sql = 'SELECT o.* FROM orders o JOIN customers c ON o.customer_id = c.id WHERE c.sales_person_id = ?';
                $params[] = $user['id'];
            }
        }

        $sql .= ' ORDER BY order_date DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode($stmt->fetchAll());
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to fetch orders.']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user['role'] !== 'Customer' && $user['role'] !== 'Sub-user') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only customers can create orders.']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);

    try {
        $result = create_order_for_customer($pdo, (int)$user['customer_id'], $data['items'] ?? []);
        http_response_code(201);
        echo json_encode(['success' => true, 'message' => 'Order created successfully.', 'order_id' => $result['order_id'], 'amount' => $result['amount']]);
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error during order creation.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
}
?>
