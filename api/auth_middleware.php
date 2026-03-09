<?php
require_once '../config/database.php';

function get_bearer_token() {
    $headers = getallheaders();
    $authorization = $headers['Authorization'] ?? $headers['authorization'] ?? null;

    if (!$authorization) {
        return null;
    }

    if (preg_match('/Bearer\s(\S+)/', $authorization, $matches)) {
        return $matches[1];
    }

    return null;
}

function authenticate_request() {
    $token = get_bearer_token();
    if (!$token) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authorization header missing.']);
        exit;
    }

    $pdo = pdo_connect_mysql();
$stmt = $pdo->prepare("SELECT u.*, c.status AS customer_status, c.pricing_type, c.address,c.Name as businessName, c.contactPerson, c.gstin FROM users u JOIN api_tokens at ON u.id = at.user_id LEFT JOIN customers c ON c.id = u.customer_id WHERE at.token = ? AND (at.expires_at IS NULL OR at.expires_at > NOW())");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        if (($user['role'] === 'Customer' || $user['role'] === 'Sub-user') && $user['customer_status'] !== 'Approved') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Your account is pending approval.']);
            exit;
        }

        $user['pricing_type'] = (int)($user['pricing_type'] ?? 1);
        unset($user['password']);
        return $user;
    }

    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token.']);
    exit;
}
?>
