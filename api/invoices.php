<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

// This endpoint is for customers
if ($user['role'] !== 'Customer' && $user['role'] !== 'Sub-user') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, issue_date, due_date, grand_total, status FROM invoices WHERE customer_id = ? ORDER BY issue_date DESC");
    $stmt->execute([$user['customer_id']]);
    $invoices = $stmt->fetchAll();
    echo json_encode($invoices);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch invoices.']);
}
?>
