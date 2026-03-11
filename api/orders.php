<?php
require_once 'auth_middleware.php';
require_once 'order_service.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $order_id = $_GET['id'] ?? null;

        if ($order_id) {
            $stmt = $pdo->prepare('SELECT o.*, c.pricing_type AS customer_pricing_type FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.id = ?');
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

            $order['pricing_type'] = (int)($order['pricing_type'] ?: $order['customer_pricing_type']);
            unset($order['customer_pricing_type']);

            $stmt_items = $pdo->prepare('SELECT product_id, productName, quantity, unitPrice FROM order_items WHERE order_id = ?');
            $stmt_items->execute([$order_id]);
            $order['items'] = $stmt_items->fetchAll();
            $order['images'] = get_order_images($pdo, $order_id);

            echo json_encode($order);
            exit;
        }

        $where = [];
        $params = [];

        if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
$where[] = 'o.customer_id = ?';
            $params[] = $user['customer_id'];
        } elseif ($user['role'] === 'Sales Person') {
            $scope = $_GET['scope'] ?? 'assigned';

            if ($scope === 'mine') {
$where[] = 'o.sales_person_id = ?';
                $params[] = $user['id'];
            } else {
$where[] = 'o.customer_id IN (SELECT id FROM customers WHERE sales_person_id = ?)';
                $params[] = $user['id'];
            }
        }

        $status = trim($_GET['status'] ?? '');
        if ($status !== '') {
$where[] = 'o.status = ?';
            $params[] = $status;
        }

        $from_date = trim($_GET['from_date'] ?? '');
        if ($from_date !== '') {
$where[] = 'DATE(o.order_date) >= ?';
            $params[] = $from_date;
        }

        $to_date = trim($_GET['to_date'] ?? '');
        if ($to_date !== '') {
$where[] = 'DATE(o.order_date) <= ?';
            $params[] = $to_date;
        }

        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
$where[] = '(o.id LIKE ? OR o.customerName LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $per_page = max(1, min(100, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per_page;

        $where_sql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';

$count_stmt = $pdo->prepare('SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.customer_id' . $where_sql);
        $count_stmt->execute($params);
        $total = (int)$count_stmt->fetchColumn();

        $data_params = $params;
        $data_params[] = $per_page;
        $data_params[] = $offset;

        $stmt = $pdo->prepare('SELECT o.*, c.pricing_type AS customer_pricing_type FROM orders o JOIN customers c ON c.id = o.customer_id' . $where_sql . ' ORDER BY o.order_date DESC LIMIT ? OFFSET ?');
        $stmt->execute($data_params);

        echo json_encode([
            'success' => true,
            'data' => array_map(function ($row) {
                $row['pricing_type'] = (int)($row['pricing_type'] ?: $row['customer_pricing_type']);
                unset($row['customer_pricing_type']);
                return $row;
            }, $stmt->fetchAll()),
            'pagination' => [
                'page' => $page,
                'per_page' => $per_page,
                'total' => $total,
                'total_pages' => (int)ceil($total / $per_page),
            ],
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to fetch orders.']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';

    if ($action === 'upload_image') {
        $order_id = trim($_POST['order_id'] ?? '');

        if ($order_id === '' || !isset($_FILES['image'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'order_id and image are required.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare('SELECT id, customer_id, sales_person_id FROM orders WHERE id = ?');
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

            $image_path = add_order_image($pdo, $order_id, (int)$user['id'], $_FILES['image']);
            echo json_encode(['success' => true, 'message' => 'Image uploaded successfully.', 'image_path' => $image_path]);
            exit;
        } catch (RuntimeException $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to upload image.']);
            exit;
        }
    }

    if (!in_array($user['role'], ['Customer', 'Sub-user', 'Sales Person'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only customers and sales persons can create orders.']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $target_customer_id = (int)($user['customer_id'] ?? 0);
    if ($user['role'] === 'Sales Person') {
        $target_customer_id = (int)($data['customer_id'] ?? 0);

        if ($target_customer_id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'customer_id is required for sales person order creation.']);
            exit;
        }

        $stmt_customer = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND sales_person_id = ?');
        $stmt_customer->execute([$target_customer_id, $user['id']]);
        if (!$stmt_customer->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Customer is not assigned to this sales person.']);
            exit;
        }
    }

    try {
        $result = create_order_for_customer($pdo, $target_customer_id, $data['items'] ?? [], $user);
        http_response_code(201);
        echo json_encode(['success' => true, 'message' => 'Order created successfully.', 'order_id' => $result['order_id'], 'amount' => $result['amount'], 'pricing_type' => $result['pricing_type']]);
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } catch (RuntimeException $e) {
        http_response_code(403);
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