<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$token = trim($_POST['token'] ?? ($payload['token'] ?? ''));
$new_password = (string)($_POST['new_password'] ?? ($payload['new_password'] ?? ''));

if ($token === '' || $new_password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token and new_password are required.']);
    exit;
}

if (strlen($new_password) < 8) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
    exit;
}

try {
    $pdo = pdo_connect_mysql();
    $token_hash = hash('sha256', $token);

    $stmt = $pdo->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
    $stmt->execute([$token_hash]);
    $reset = $stmt->fetch();

    if (!$reset) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired reset token.']);
        exit;
    }

    $pdo->beginTransaction();
    $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
    $update->execute([password_hash($new_password, PASSWORD_DEFAULT), $reset['user_id']]);

    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$reset['user_id']]);
    $pdo->prepare('DELETE FROM api_tokens WHERE user_id = ?')->execute([$reset['user_id']]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Password has been reset successfully.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to reset password.']);
}
?>
