<?php
// This script auto-detects the base path of the application.
// It removes known script entry points from the request URI to find the root.
// Example: /timber-app/index.php -> /timber-app
// Example: /index.php -> (empty string)
$script_path = $_SERVER['SCRIPT_NAME'];
$base_path = preg_replace('/(index\.php|login\.php|actions\/.*|api\/.*)$/', '', $script_path);
$base_path = rtrim($base_path, '/');
define('BASE_PATH', $base_path);
?>