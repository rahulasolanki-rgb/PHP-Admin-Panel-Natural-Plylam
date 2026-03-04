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

$syncData = $_POST['sync_data'] ?? [];
if (!is_array($syncData) || count($syncData) === 0) {
    $_SESSION['settings_message'] = [
        'type' => 'error',
        'text' => 'Please select at least one data type to sync.'
    ];

    header('Location: ../index.php?page=settings');
    exit;
}

$pdo = pdo_connect_mysql();
$companyInfo = get_company_info($pdo);
$ip = trim($companyInfo['tally_ip'] ?? '');
$port = (int)($companyInfo['tally_port'] ?? 0);

if ($ip === '' || $port <= 0) {
    $_SESSION['settings_message'] = [
        'type' => 'error',
        'text' => 'Please configure Tally IP and port before running sync.'
    ];

    header('Location: ../index.php?page=settings');
    exit;
}

$connection = @fsockopen($ip, $port, $errno, $errstr, 3);
if (!$connection) {
    $errorMessage = $errstr !== '' ? $errstr : 'Unable to reach the Tally server.';
    add_tally_sync_log($pdo, 'Error', sprintf('Sync failed due to connection error for %s:%d. %s', $ip, $port, $errorMessage));

    $_SESSION['settings_message'] = [
        'type' => 'error',
        'text' => 'Sync failed: could not connect to Tally server. ' . $errorMessage
    ];

    header('Location: ../index.php?page=settings');
    exit;
}
fclose($connection);

$selectedItems = array_map(function ($item) {
    return ucfirst(trim((string)$item));
}, $syncData);

$selectedItems = array_filter($selectedItems, function ($item) {
    return $item !== '';
});

if (count($selectedItems) === 0) {
    $_SESSION['settings_message'] = [
        'type' => 'error',
        'text' => 'No valid sync data was selected.'
    ];

    header('Location: ../index.php?page=settings');
    exit;
}

$description = 'Manual sync triggered for: ' . implode(', ', $selectedItems) . '.';
add_tally_sync_log($pdo, 'Sync', $description);

$_SESSION['settings_message'] = [
    'type' => 'success',
    'text' => 'Sync started successfully for: ' . implode(', ', $selectedItems)
];

header('Location: ../index.php?page=settings');
exit;
