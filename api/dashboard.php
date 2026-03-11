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
    $stmt_sales = $pdo->prepare("SELECT SUM(amount) FROM orders WHERE sales_person_id = ? AND status = 'Completed' AND MONTH(order_date) = MONTH(CURDATE()) AND YEAR(order_date) = YEAR(CURDATE())");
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

    // Get pending orders (all active pipeline orders excluding completed/cancelled)
    $stmt_pending_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE sales_person_id = ? AND status NOT IN ('Completed', 'Cancelled')");
    $stmt_pending_orders->execute([$user['id']]);
    $pending_orders_count = $stmt_pending_orders->fetchColumn() ?: 0;

    // Get total outstanding across assigned customers
    $stmt_outstanding = $pdo->prepare("SELECT COALESCE(SUM(outstandingBalance), 0) FROM customers WHERE sales_person_id = ?");
    $stmt_outstanding->execute([$user['id']]);
    $total_outstanding = $stmt_outstanding->fetchColumn() ?: 0;

    // Get number of due invoices for assigned customers
    $stmt_due_invoices = $pdo->prepare("SELECT COUNT(*) FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE c.sales_person_id = ? AND i.status = 'Due'");
    $stmt_due_invoices->execute([$user['id']]);
    $due_invoices_count = $stmt_due_invoices->fetchColumn() ?: 0;

    echo json_encode([
        'monthly_sales' => (float)$monthly_sales,
        'new_orders_week' => (int)$new_orders_week,
        'assigned_customers' => (int)$assigned_customers,
        'pending_orders_count' => (int)$pending_orders_count,
        'total_outstanding' => (float)$total_outstanding,
        'due_invoices_count' => (int)$due_invoices_count,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch dashboard data.']);
}
?>
