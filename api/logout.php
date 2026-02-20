<?php
require_once 'auth_middleware.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$token = get_bearer_token();
if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authorization header missing.']);
    exit;
}

$pdo = pdo_connect_mysql();
$stmt = $pdo->prepare('DELETE FROM api_tokens WHERE token = ?');
$stmt->execute([$token]);

echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
?>
