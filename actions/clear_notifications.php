<?php
session_start();
require_once '../config/base_path.php';

// In a real application, this would update the database to mark notifications as deleted or read for the user.
// For this demo, we'll just clear them from the session, which will be repopulated on next login.
// This is a mock action as the provided schema doesn't have a user-notification link table.

$defaultRedirect = BASE_PATH . '/index.php?page=dashboard';
$referer = $_SERVER['HTTP_REFERER'] ?? '';

if (!empty($referer)) {
    $refererParts = parse_url($referer);
    $currentHost = $_SERVER['HTTP_HOST'] ?? '';

    $isSameHost = empty($refererParts['host']) || $refererParts['host'] === $currentHost;

    if ($isSameHost && !empty($refererParts['path'])) {
        $redirectPath = $refererParts['path'];

        if (!empty($refererParts['query'])) {
            $redirectPath .= '?' . $refererParts['query'];
        }

        header('Location: ' . $redirectPath);
        exit;
    }
}

header('Location: ' . $defaultRedirect);
exit;
?>
