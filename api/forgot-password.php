<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$email = trim($_POST['email'] ?? ($payload['email'] ?? ''));

if ($email === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email is required.']);
    exit;
}

try {
    $pdo = pdo_connect_mysql();

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND status = "Active"');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $reset_token = bin2hex(random_bytes(32));
        $token_hash = hash('sha256', $reset_token);

        $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);
        $insert = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))');
        $insert->execute([$user['id'], $token_hash]);

        echo json_encode([
            'success' => true,
            'message' => 'If your email is registered, password reset instructions have been generated.',
            'reset_token' => $reset_token,
            'expires_in' => 1800,
        ]);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'If your email is registered, password reset instructions have been generated.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
?>
