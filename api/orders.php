<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $sql = "SELECT * FROM orders";
        $params = [];
        
        if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
            $sql .= " WHERE customer_id = ?";
            $params[] = $user['customer_id'];
        } elseif ($user['role'] === 'Sales Person') {
            // Updated to show orders from all assigned customers
            $sql = "SELECT o.* FROM orders o JOIN customers c ON o.customer_id = c.id WHERE c.sales_person_id = ?";
            $params[] = $user['id'];
        }
        $sql .= " ORDER BY order_date DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        echo json_encode($orders);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to fetch orders.']);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Only customers can create orders via API
    if ($user['role'] !== 'Customer' && $user['role'] !== 'Sub-user') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['items'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Order items are required.']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $customer_id = $user['customer_id'];
        $items = $data['items'];
        $sales_person_id = null;
        $sales_person_name = 'Unassigned';

        // Fetch customer name and assigned sales person
        $stmt_cust = $pdo->prepare("SELECT name, sales_person_id FROM customers WHERE id = ?");
        $stmt_cust->execute([$customer_id]);
        $customer_data = $stmt_cust->fetch();
        $customer_name = $customer_data['name'];
        
        if ($customer_data['sales_person_id']) {
            $sales_person_id = $customer_data['sales_person_id'];
            $stmt_sp = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $stmt_sp->execute([$sales_person_id]);
            $sales_person_name = $stmt_sp->fetchColumn();
        }

        // Calculate total amount by fetching prices from DB
        $total_amount = 0;
        $product_ids = array_column($items, 'product_id');
        $sql_prices = "SELECT id, price FROM products WHERE id IN (" . implode(',', array_fill(0, count($product_ids), '?')) . ")";
        $stmt_prices = $pdo->prepare($sql_prices);
        $stmt_prices->execute($product_ids);
        $db_prices = array_column($stmt_prices->fetchAll(), 'price', 'id');

        foreach ($items as $item) {
            $total_amount += $item['quantity'] * ($db_prices[$item['product_id']] ?? 0);
        }

        // Create the order
        $order_id = 'ORD-' . time();
        $sql_order = "INSERT INTO orders (id, customerName, amount, status, paymentStatus, salesPerson, customer_id, sales_person_id) VALUES (?, ?, ?, 'Created', 'Credit', ?, ?, ?)";
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->execute([$order_id, $customer_name, $total_amount, $sales_person_name, $customer_id, $sales_person_id]);

        // Create order items
        $sql_items = "INSERT INTO order_items (order_id, product_id, productName, quantity, unitPrice) VALUES (?, ?, ?, ?, ?)";
        $stmt_items = $pdo->prepare($sql_items);
        foreach($items as $item) {
            $stmt_prod_name = $pdo->prepare("SELECT name FROM products WHERE id = ?");
            $stmt_prod_name->execute([$item['product_id']]);
            $product_name = $stmt_prod_name->fetchColumn();
            
            $stmt_items->execute([$order_id, $item['product_id'], $product_name, $item['quantity'], $db_prices[$item['product_id']]]);
        }
        
        $pdo->commit();
        http_response_code(201);
        echo json_encode(['success' => true, 'message' => 'Order created successfully.', 'order_id' => $order_id]);

    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error during order creation.', 'error' => $e->getMessage()]);
    }
}
?>
