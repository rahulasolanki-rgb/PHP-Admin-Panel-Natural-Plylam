<?php
require_once '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Basic validation
$required_fields = ['name', 'contactPerson', 'phone', 'email', 'password'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field '$field' is required."]);
        exit;
    }
}

$name = $_POST['name'];
$contactPerson = $_POST['contactPerson'];
$phone = $_POST['phone'];
$email = $_POST['email'];
$password = $_POST['password']; // Remember to hash this in production
$pricing_type = max(1, min(4, (int)($_POST['pricing_type'] ?? 1)));

try {
    $pdo = pdo_connect_mysql();
    $pdo->beginTransaction();

    // Insert into customers table
    $sql_cust = "INSERT INTO customers (name, contactPerson, phone, email, status, pricing_type) VALUES (?, ?, ?, ?, 'Pending Approval', ?)";
    $stmt_cust = $pdo->prepare($sql_cust);
    $stmt_cust->execute([$name, $contactPerson, $phone, $email, $pricing_type]);
    $customer_id = $pdo->lastInsertId();
    
    // Insert into users table
    $sql_user = "INSERT INTO users (name, email, phone, password, role, status, customer_id) VALUES (?, ?, ?, ?, 'Customer', 'Inactive', ?)";
    $stmt_user = $pdo->prepare($sql_user);
    $stmt_user->execute([$contactPerson, $email, $phone, $password, $customer_id]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Registration successful. Your account is pending approval.']);

} catch (PDOException $e) {
    $pdo->rollBack();
    // Check for duplicate email
    if ($e->errorInfo[1] == 1062) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error during registration.']);
    }
}
?>
