<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();
    $user_id = $_SESSION['user']['id'];

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validations
    if ($new_password !== $confirm_password) {
        $_SESSION['settings_message'] = ['type' => 'error', 'text' => 'New passwords do not match.'];
        header('Location: ../index.php?page=settings');
        exit;
    }
    if (strlen($new_password) < 8) {
        $_SESSION['settings_message'] = ['type' => 'error', 'text' => 'Password must be at least 8 characters long.'];
        header('Location: ../index.php?page=settings');
        exit;
    }

    try {
        // Get current user's hashed password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        // Verify the current password
        if ($user && password_verify($current_password, $user['password'])) {
            // Hash the new password and update it
            $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update_stmt->execute([$new_hashed_password, $user_id]);

            $_SESSION['settings_message'] = ['type' => 'success', 'text' => 'Password updated successfully.'];
        } else {
            $_SESSION['settings_message'] = ['type' => 'error', 'text' => 'Incorrect current password.'];
        }

    } catch (PDOException $e) {
        $_SESSION['settings_message'] = ['type' => 'error', 'text' => 'A database error occurred.'];
    }
}

header('Location: ../index.php?page=settings');
exit;
?>