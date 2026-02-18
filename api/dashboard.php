<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($user['role'] !== 'Sales Person') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    // Get monthly sales
    $stmt_sales = $pdo->prepare("SELECT SUM(amount) FROM orders WHERE sales_person_id = ? AND status = 'Completed' AND MONTH(order_date) = MONTH(CURDATE())");
    $stmt_sales->execute([$user['id']]);
    $monthly_sales = $stmt_sales->fetchColumn() ?: 0;

    // Get new orders this week
    $stmt_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE sales_person_id = ? AND order_date >= CURDATE() - INTERVAL 7 DAY");
    $stmt_orders->execute([$user['id']]);
    $new_orders_week = $stmt_orders->fetchColumn() ?: 0;

    // Get assigned customers
    $stmt_customers = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE sales_person_id = ?");
    $stmt_customers->execute([$user['id']]);
    $assigned_customers = $stmt_customers->fetchColumn() ?: 0;
    
    echo json_encode([
        'monthly_sales' => (float)$monthly_sales,
        'new_orders_week' => (int)$new_orders_week,
        'assigned_customers' => (int)$assigned_customers
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch dashboard data.']);
}
?>
