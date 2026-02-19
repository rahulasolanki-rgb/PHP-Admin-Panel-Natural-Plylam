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

    if ($id) {
        try {
            // Check if category is in use by any products
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmt_check->execute([$id]);
            $count = $stmt_check->fetchColumn();

            if ($count > 0) {
                $_SESSION['category_message'] = ['type' => 'error', 'text' => 'Cannot delete category as it is currently assigned to products.'];
            } else {
                // Delete the category
                $stmt_delete = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt_delete->execute([$id]);
                $_SESSION['category_message'] = ['type' => 'success', 'text' => 'Category deleted successfully.'];
            }
        } catch (PDOException $e) {
            $_SESSION['category_message'] = ['type' => 'error', 'text' => 'A database error occurred.'];
        }
    }
}

header('Location: ../index.php?page=categories');
exit;
?>