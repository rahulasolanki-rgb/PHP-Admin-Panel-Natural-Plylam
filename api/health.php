<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$api_version = '1.1.0';
$db_ok = false;

try {
    $pdo = pdo_connect_mysql();
    $pdo->query('SELECT 1');
    $db_ok = true;
} catch (Throwable $e) {
    $db_ok = false;
}

http_response_code($db_ok ? 200 : 503);
echo json_encode([
    'success' => $db_ok,
    'status' => $db_ok ? 'ok' : 'degraded',
    'api_version' => $api_version,
    'php_version' => PHP_VERSION,
    'database' => $db_ok ? 'up' : 'down',
    'timestamp' => gmdate('c'),
]);
?>
