<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=settings');
    exit;
}

$ip = trim($_POST['tally_ip'] ?? '');
$port = (int)($_POST['tally_port'] ?? 0);
$company = trim($_POST['tally_company'] ?? '');

if ($ip === '' || $port <= 0) {
    $_SESSION['settings_message'] = [
        'type' => 'error',
        'text' => 'Please provide a valid Tally IP address and port before testing connection.'
    ];

    header('Location: ../index.php?page=settings');
    exit;
}

$pdo = pdo_connect_mysql();
$errorMessage = null;
$connection = @fsockopen($ip, $port, $errno, $errstr, 3);

if ($connection) {
    fclose($connection);

    $description = sprintf('Connection test successful for %s:%d%s.', $ip, $port, $company !== '' ? " ({$company})" : '');
    add_tally_sync_log($pdo, 'Connection', $description);

    $_SESSION['settings_message'] = [
        'type' => 'success',
        'text' => 'Tally connection test successful.'
    ];
} else {
    $errorMessage = $errstr !== '' ? $errstr : 'Unable to reach the Tally server.';
    add_tally_sync_log($pdo, 'Error', sprintf('Connection test failed for %s:%d. %s', $ip, $port, $errorMessage));

    $_SESSION['settings_message'] = [
        'type' => 'error',
        'text' => 'Tally connection test failed: ' . $errorMessage
    ];
}

header('Location: ../index.php?page=settings');
exit;
