<?php
session_start();
require_once '../config/base_path.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (isset($_SESSION['user']['id'])) {
    $pdo = pdo_connect_mysql();
    clear_notifications_for_user($pdo, (int)$_SESSION['user']['id']);
}

$defaultRedirect = BASE_PATH . '/index.php?page=dashboard';

$redirectParam = $_GET['redirect'] ?? '';
if (is_string($redirectParam) && $redirectParam !== '') {
    $decodedRedirect = urldecode($redirectParam);
    $redirectPath = parse_url($decodedRedirect, PHP_URL_PATH) ?: '';
    $redirectQuery = parse_url($decodedRedirect, PHP_URL_QUERY) ?: '';

    if ($redirectPath !== '' && strpos($redirectPath, BASE_PATH . '/') === 0) {
        $target = $redirectPath;
        if ($redirectQuery !== '') {
            $target .= '?' . $redirectQuery;
        }

        header('Location: ' . $target);
        exit;
    }
}

$referer = $_SERVER['HTTP_REFERER'] ?? '';
if (!empty($referer)) {
    $refererParts = parse_url($referer);
    $currentHost = $_SERVER['HTTP_HOST'] ?? '';

    $isSameHost = empty($refererParts['host']) || $refererParts['host'] === $currentHost;
    $refererPath = $refererParts['path'] ?? '';

    if ($isSameHost && $refererPath !== '' && strpos($refererPath, BASE_PATH . '/') === 0) {
        $target = $refererPath;

        if (!empty($refererParts['query'])) {
            $target .= '?' . $refererParts['query'];
        }

        header('Location: ' . $target);
        exit;
    }
}

header('Location: ' . $defaultRedirect);
exit;
?>
