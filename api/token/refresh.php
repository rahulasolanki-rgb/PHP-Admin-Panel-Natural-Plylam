<?php
require_once '../auth_middleware.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$old_token = get_bearer_token();
if (!$old_token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authorization header missing.']);
    exit;
}

$pdo = pdo_connect_mysql();
$stmt = $pdo->prepare('SELECT user_id FROM api_tokens WHERE token = ? AND (expires_at IS NULL OR expires_at > NOW())');
$stmt->execute([$old_token]);
$token_row = $stmt->fetch();

if (!$token_row) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token.']);
    exit;
}

$new_token = bin2hex(random_bytes(32));
$token_ttl_minutes = 60;

$pdo->beginTransaction();
try {
    $insert = $pdo->prepare('INSERT INTO api_tokens (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))');
    $insert->execute([$token_row['user_id'], $new_token, $token_ttl_minutes]);

    $delete = $pdo->prepare('DELETE FROM api_tokens WHERE token = ?');
    $delete->execute([$old_token]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'token' => $new_token,
        'expires_in' => $token_ttl_minutes * 60,
    ]);
} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to refresh token.']);
}
?>
