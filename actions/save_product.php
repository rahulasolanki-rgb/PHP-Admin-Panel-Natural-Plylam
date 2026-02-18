<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user']) || !can_access($_SESSION['user']['role'], 'products')) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();
    
    $id = $_POST['id'] ?? null;
    $name = $_POST['name'];
    $category = $_POST['category'];
    $gstRate = $_POST['gstRate'];
    $price = $_POST['price'];
    $priceUnit = $_POST['priceUnit'];
    $stock = $_POST['stock'];
    $reorderLevel = $_POST['reorderLevel'];

    try {
        if (empty($id)) {
            // Create: Generate a new ID
            $new_id = strtoupper(substr($category, 0, 3)) . '-' . rand(100, 999);
            $sql = "INSERT INTO products (id, name, category, stock, price, status, priceUnit, gstRate, reorderLevel) VALUES (?, ?, ?, ?, ?, 'Active', ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$new_id, $name, $category, $stock, $price, $priceUnit, $gstRate, $reorderLevel]);
        } else {
            // Update
            $sql = "UPDATE products SET name = ?, category = ?, stock = ?, price = ?, priceUnit = ?, gstRate = ?, reorderLevel = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $category, $stock, $price, $priceUnit, $gstRate, $reorderLevel, $id]);
        }
    } catch (PDOException $e) {
        // Handle error
    }
}

header('Location: ../index.php?page=products');
exit;
?>
