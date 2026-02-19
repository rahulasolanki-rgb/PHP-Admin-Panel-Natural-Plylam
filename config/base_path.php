<?php
// This script auto-detects the base path of the application.
// It works from root entry points (index.php/login.php) as well as nested routes
// like /actions/*.php and /api/*.php.

$script_path = $_SERVER['SCRIPT_NAME'] ?? '';
$script_path = str_replace('\\', '/', $script_path);

$directory = rtrim(dirname($script_path), '/');
if ($directory === '.' || $directory === '\\') {
    $directory = '';
}

// Requests handled through /actions or /api should still resolve to app root.
if (preg_match('#/(actions|api)$#', $directory)) {
    $directory = dirname($directory);
}

$base_path = rtrim(str_replace('\\', '/', $directory), '/');
if ($base_path === '.') {
    $base_path = '';
}

define('BASE_PATH', $base_path);
?>
