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

    if ($app_role && $user['role'] !== $app_role) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'This account does not have access to the requested app role.']);
        exit;
    }

    $token = bin2hex(random_bytes(32));
    $stmt_token = $pdo->prepare('INSERT INTO api_tokens (user_id, token) VALUES (?, ?)');
    $stmt_token->execute([$user['id'], $token]);

    unset($user['password']);
    echo json_encode(['success' => true, 'token' => $token, 'user' => $user]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
?>
