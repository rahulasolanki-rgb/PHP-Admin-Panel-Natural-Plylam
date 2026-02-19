<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user']) || !can_access($_SESSION['user']['role'], 'categories')) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();
    
    $id = $_POST['id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    
    if (empty($name)) {
        $_SESSION['category_message'] = ['type' => 'error', 'text' => 'Category name cannot be empty.'];
        header('Location: ../index.php?page=categories');
        exit;
    }

    try {
        if (empty($id)) {
            // Create new category
            $sql = "INSERT INTO categories (name) VALUES (?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name]);
            $_SESSION['category_message'] = ['type' => 'success', 'text' => 'Category created successfully.'];
        } else {
            // Update existing category
            $sql = "UPDATE categories SET name = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $id]);
            $_SESSION['category_message'] = ['type' => 'success', 'text' => 'Category updated successfully.'];
        }
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) { // Duplicate entry
             $_SESSION['category_message'] = ['type' => 'error', 'text' => 'A category with this name already exists.'];
        } else {
             $_SESSION['category_message'] = ['type' => 'error', 'text' => 'A database error occurred.'];
        }
    }
}

header('Location: ../index.php?page=categories');
exit;
?>