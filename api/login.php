<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$email = $_POST['email'] ?? ($payload['email'] ?? '');
$password = $_POST['password'] ?? ($payload['password'] ?? '');
$app_role = $_POST['app_role'] ?? ($payload['app_role'] ?? null);
$token_ttl_minutes = 60;

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

try {
    $pdo = pdo_connect_mysql();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND status = "Active"');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $valid_password = $user && (password_verify($password, $user['password']) || $password === $user['password']);

    if (!$valid_password) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials.']);
        exit;
    }


    if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
        $stmt_customer = $pdo->prepare('SELECT status, pricing_type FROM customers WHERE id = ?');
        $stmt_customer->execute([$user['customer_id']]);
        $customer = $stmt_customer->fetch();

        if (!$customer || $customer['status'] !== 'Approved') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Your account is pending approval.']);
            exit;
        }

        $user['customer_status'] = $customer['status'];
        $user['pricing_type'] = (int)$customer['pricing_type'];
    }

    $resolved_app_role = is_string($app_role) ? trim($app_role) : '';
    if ($resolved_app_role === '') {
        $resolved_app_role = $user['role'];
    }

    if ($user['role'] !== $resolved_app_role) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'This account does not have access to the requested app role.']);
        exit;
    }

    $token = bin2hex(random_bytes(32));
    $stmt_token = $pdo->prepare('INSERT INTO api_tokens (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))');
    $stmt_token->execute([$user['id'], $token, $token_ttl_minutes]);

    unset($user['password']);
    echo json_encode([
        'success' => true,
        'token' => $token,
        'expires_in' => $token_ttl_minutes * 60,
        'app_role' => $resolved_app_role,
        'user' => $user,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
?>
