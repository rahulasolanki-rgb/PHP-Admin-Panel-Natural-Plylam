<?php
// This script auto-detects the base path of the application.
// It works from root entry points (index.php/login.php) as well as nested routes
// like /actions/*.php and /api/*.php.

/**
 * Normalize a detected directory into a safe URL base path.
 */
function normalize_base_directory($value)
{
    $value = (string) $value;
    $value = str_replace('\\', '/', $value);

    // Keep URL-path-safe characters only; drop anything that could break HTML attributes.
    $value = preg_replace('#[^A-Za-z0-9/_\-.~%!$&\'()*+,;=:@]#', '', $value);

    // Collapse duplicate slashes and force leading slash for non-empty values.
    $value = preg_replace('#/+#', '/', $value);
    $value = trim($value);

    if ($value === '' || $value === '.' || $value === '/') {
        return '';
    }

    if ($value[0] !== '/') {
        $value = '/' . $value;
    }

    $value = rtrim($value, '/');
    return ($value === '' || $value === '.') ? '' : $value;
}

$directory = '';

// Prefer filesystem-based detection because it is resilient to URL rewriting.
$document_root = $_SERVER['DOCUMENT_ROOT'] ?? '';
$app_root = realpath(__DIR__ . '/..') ?: '';
$document_root_real = $document_root !== '' ? (realpath($document_root) ?: '') : '';

if ($app_root !== '' && $document_root_real !== '') {
    $normalized_app_root = str_replace('\\', '/', $app_root);
    $normalized_document_root = rtrim(str_replace('\\', '/', $document_root_real), '/');

    if ($normalized_document_root !== '' && strpos($normalized_app_root, $normalized_document_root) === 0) {
        $relative_path = substr($normalized_app_root, strlen($normalized_document_root));
        $relative_path = '/' . ltrim((string) $relative_path, '/');
        $directory = rtrim($relative_path, '/');
        if ($directory === '/') {
            $directory = '';
        }
    }
}

// Fallback to request/script inference when document root mapping is unavailable.
if ($directory === '') {
    $script_path = $_SERVER['SCRIPT_NAME'] ?? '';
    $script_path = str_replace('\\', '/', $script_path);

    $request_uri = $_SERVER['REQUEST_URI'] ?? '';
    $request_path = parse_url($request_uri, PHP_URL_PATH) ?: '';
    $request_path = str_replace('\\', '/', $request_path);

    $directory = rtrim(dirname($script_path), '/');
    if ($directory === '.' || $directory === '\\') {
        $directory = '';
    }

    // Some hosts/proxies rewrite SCRIPT_NAME to /index.php even when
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
}

// Requests handled through /actions or /api should still resolve to app root.
if (preg_match('#/(actions|api)$#', $directory)) {
    $directory = dirname($directory);
}

$base_path = rtrim(str_replace('\\', '/', $directory), '/');
$base_path = normalize_base_directory($base_path);

define('BASE_PATH', $base_path);
?>
