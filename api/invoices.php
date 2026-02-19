<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

try {
    if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
        $stmt = $pdo->prepare('SELECT id, order_id, issue_date, due_date, grand_total, status FROM invoices WHERE customer_id = ? ORDER BY issue_date DESC');
        $stmt->execute([$user['customer_id']]);
        echo json_encode($stmt->fetchAll());
        exit;
    }

    if ($user['role'] === 'Sales Person') {
        $customer_id = $_GET['customer_id'] ?? null;

        if ($customer_id) {
            $stmt = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND sales_person_id = ?');
            $stmt->execute([$customer_id, $user['id']]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $stmt_inv = $pdo->prepare('SELECT i.id, i.order_id, i.issue_date, i.due_date, i.grand_total, i.status, c.name AS customer_name FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE i.customer_id = ? ORDER BY i.issue_date DESC');
            $stmt_inv->execute([$customer_id]);
            echo json_encode($stmt_inv->fetchAll());
            exit;
        }

        $stmt = $pdo->prepare('SELECT i.id, i.order_id, i.issue_date, i.due_date, i.grand_total, i.status, c.name AS customer_name FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE c.sales_person_id = ? ORDER BY i.issue_date DESC');
        $stmt->execute([$user['id']]);
        echo json_encode($stmt->fetchAll());
        exit;
    }

    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch invoices.']);
}
?>
