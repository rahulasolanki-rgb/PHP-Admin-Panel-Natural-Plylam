<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();
$action = $_GET['action'] ?? null;
$customer_id = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Sales Person: Get their assigned customers
    if ($user['role'] === 'Sales Person' && !$customer_id) {
        $stmt = $pdo->prepare("SELECT id, name, contactPerson, phone, email, outstandingBalance FROM customers WHERE sales_person_id = ?");
        $stmt->execute([$user['id']]);
        echo json_encode($stmt->fetchAll());
    }
    // Sales Person: Get a specific customer's details with notes
    elseif ($user['role'] === 'Sales Person' && $customer_id) {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ? AND sales_person_id = ?");
        $stmt->execute([$customer_id, $user['id']]);
        $customer = $stmt->fetch();
        
        $stmt_notes = $pdo->prepare("SELECT * FROM customer_notes WHERE customer_id = ? ORDER BY created_at DESC");
        $stmt_notes->execute([$customer_id]);
        $customer['notes'] = $stmt_notes->fetchAll();
        
        echo json_encode($customer);
    }
    // Customer: Get their own profile
    elseif (($user['role'] === 'Customer' || $user['role'] === 'Sub-user') && $action === 'me') {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$user['customer_id']]);
        echo json_encode($stmt->fetch());
    }
    else {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden or invalid request.']);
    }
}
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add_note') {
    if ($user['role'] !== 'Sales Person') {
        http_response_code(403); exit;
    }
    $note_customer_id = $_POST['customer_id'];
    $note_text = $_POST['note'];

    $stmt = $pdo->prepare("INSERT INTO customer_notes (customer_id, user_id, note) VALUES (?, ?, ?)");
    $stmt->execute([$note_customer_id, $user['id'], $note_text]);
    echo json_encode(['success' => true, 'message' => 'Note added.']);
}
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create_sub_user') {
    // Only primary customer accounts can create sub-users
    if ($user['role'] !== 'Customer') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only primary customer accounts can create sub-users.']);
        exit;
    }
    
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? ''; // Must be hashed in production

    if (empty($name) || empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Name, email, and password are required.']);
        exit;
    }

    try {
        $sql = "INSERT INTO users (name, email, phone, password, role, status, customer_id) VALUES (?, ?, ?, ?, 'Sub-user', 'Active', ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $email, $phone, $password, $user['customer_id']]);
        echo json_encode(['success' => true, 'message' => 'Sub-user created successfully.']);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) { // Duplicate entry
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'A user with this email already exists.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error.']);
        }
    }
}
else {
     http_response_code(405);
}
?>
