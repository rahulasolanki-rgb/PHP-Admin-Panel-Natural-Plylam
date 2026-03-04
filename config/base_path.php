<?php
// This script auto-detects the base path of the application.
// It works from root entry points (index.php/login.php) as well as nested routes
// like /actions/*.php and /api/*.php.

$script_path = $_SERVER['SCRIPT_NAME'] ?? '';
$script_path = str_replace('\\', '/', $script_path);

$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$request_path = parse_url($request_uri, PHP_URL_PATH) ?: '';
$request_path = str_replace('\\', '/', $request_path);

$directory = rtrim(dirname($script_path), '/');
if ($directory === '.' || $directory === '\\') {
    $directory = '';
}

// Some hosts/proxies (e.g. preview URLs) rewrite SCRIPT_NAME to /index.php even when
// the app is served from a subdirectory. Infer the real directory from REQUEST_URI.
$script_name = basename($script_path);
if ($request_path !== '' && $script_name !== '' && substr($request_path, -strlen($script_name)) === $script_name) {
    $request_directory = rtrim(dirname($request_path), '/');
    if ($request_directory === '.' || $request_directory === '\\') {
        $request_directory = '';
    }

    if ($request_directory !== '' && ($directory === '' || strlen($request_directory) > strlen($directory))) {
        $directory = $request_directory;
    }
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
