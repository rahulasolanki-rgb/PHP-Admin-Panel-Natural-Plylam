<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

$current_user = $_SESSION['user'];
if (!in_array($current_user['role'], ['Manager', 'Super Admin', 'Sales Person'])) {
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'] ?? null;
    $note = trim($_POST['note'] ?? '');
    $user_id = $current_user['id'];

    if ($customer_id && !empty($note)) {
        try {
            $pdo = pdo_connect_mysql();
            $stmt = $pdo->prepare("INSERT INTO customer_notes (customer_id, user_id, note) VALUES (?, ?, ?)");
            $stmt->execute([$customer_id, $user_id, $note]);
        } catch (PDOException $e) {
            // Handle error
        }
    }
}

header('Location: ../index.php?page=customers');
exit;
?>
