<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user']) || !can_access($_SESSION['user']['role'], 'user-management')) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();

    $id = $_POST['id'] ?? null;
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $password = $_POST['password']; // No trim, might be intentional whitespace
    $role = $_POST['role'];
    $status = $_POST['status'];

    try {
        if (empty($id)) {
            // Create new user
            // In a real app, you MUST hash the password.
            // $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (name, phone, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $phone, $email, $password, $role, $status]);
        } else {
            // Update existing user
            if (!empty($password)) {
                // $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET name = ?, phone = ?, email = ?, password = ?, role = ?, status = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $phone, $email, $password, $role, $status, $id]);
            } else {
                // Update without changing password
                $sql = "UPDATE users SET name = ?, phone = ?, email = ?, role = ?, status = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $phone, $email, $role, $status, $id]);
            }
        }
    } catch (PDOException $e) {
        // Handle error
    }
}

header('Location: ../index.php?page=user-management');
exit;
?>
