<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = 'Email and password are required.';
        header('Location: ../login.php');
        exit;
    }

    try {
        $pdo = pdo_connect_mysql();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // NOTE: In a real application, passwords must be hashed.
        // This is a direct comparison for demonstration purposes based on the seed data.
        // Example with hashed passwords: if ($user && password_verify($password, $user['password']))
        if ($user && $password === $user['password']) {
            
            // Prevent customers from logging into the admin panel
            if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
                 $_SESSION['login_error'] = 'Customers cannot log in to the admin panel.';
                 header('Location: ../login.php');
                 exit;
            }

            // Authentication successful, store user data in session
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'customer_id' => $user['customer_id']
            ];
            
            // Redirect to the dashboard
            header('Location: ../index.php');
            exit;

        } else {
            // Authentication failed
            $_SESSION['login_error'] = 'Invalid email or password.';
            header('Location: ../login.php');
            exit;
        }
    } catch (PDOException $e) {
        // In production, log the error instead of displaying it
        $_SESSION['login_error'] = 'Database error: ' . $e->getMessage();
        header('Location: ../login.php');
        exit;
    }
} else {
    // If not a POST request, redirect to login
    header('Location: ../login.php');
    exit;
}
?>
