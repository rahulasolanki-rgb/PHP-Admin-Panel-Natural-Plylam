<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

$current_user = $_SESSION['user'];
if (!in_array($current_user['role'], ['Manager', 'Super Admin'])) {
    // Optionally set a session flash message for permission denied
    header('Location: ../index.php?page=customers');
    exit;
}

$customer_id = $_GET['id'] ?? null;

if ($customer_id) {
    try {
        $pdo = pdo_connect_mysql();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE customers SET status = 'Approved' WHERE id = ?");
        $stmt->execute([$customer_id]);

        $stmt_users = $pdo->prepare("UPDATE users SET status = 'Active' WHERE customer_id = ? AND role IN ('Customer', 'Sub-user')");
        $stmt_users->execute([$customer_id]);

        $pdo->commit();
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Handle DB error, maybe log it and set a session error message
    }
}

header('Location: ../index.php?page=customers');
exit;
?>
