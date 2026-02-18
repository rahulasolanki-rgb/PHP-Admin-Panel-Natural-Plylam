<?php
function authenticate_request() {
    require_once '../config/database.php';
    
    $headers = getallheaders();
    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authorization header missing.']);
        exit;
    }
    
    $auth_header = $headers['Authorization'];
    if (preg_match('/Bearer\s(\S+)/', $auth_header, $matches)) {
        $token = $matches[1];
        $pdo = pdo_connect_mysql();
        
        // Find user by token
        // In a real app, also check for token expiry
        $stmt = $pdo->prepare("SELECT u.* FROM users u JOIN api_tokens at ON u.id = at.user_id WHERE at.token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Unset sensitive data before returning
            unset($user['password']);
            return $user;
        }
    }
    
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token.']);
    exit;
}
?>
