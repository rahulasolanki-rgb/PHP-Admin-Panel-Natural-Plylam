<?php
// --- Main Database Configuration ---
// Replace with your actual database credentials.
$db_host = '127.0.0.1'; // or 'localhost'
$db_name = 'timber_db';
$db_user = 'timber';
$db_pass = 'password';

/**
 * Creates and returns a PDO database connection object.
 * On failure, it terminates the script with an error message.
 *
 * @return PDO The PDO database connection object.
 */
function pdo_connect_mysql() {
    global $db_host, $db_name, $db_user, $db_pass;
    
    $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
        return new PDO($dsn, $db_user, $db_pass, $options);
    } catch (PDOException $e) {
        // In a production environment, you would log this error and show a generic message.
        exit('Failed to connect to database: ' . $e->getMessage());
    }
}
?>
