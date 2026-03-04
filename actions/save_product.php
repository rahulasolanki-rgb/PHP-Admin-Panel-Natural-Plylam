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
    $category_id = $_POST['category_id'];
    $gstRate = $_POST['gstRate'];
    $price = $_POST['price'];
    $price_tier_1 = $_POST['price_tier_1'] ?? $price;
    $price_tier_2 = $_POST['price_tier_2'] ?? $price;
    $price_tier_3 = $_POST['price_tier_3'] ?? $price;
    $price_tier_4 = $_POST['price_tier_4'] ?? $price;
    $priceUnit = $_POST['priceUnit'];
    $stock = $_POST['stock'];
    $reorderLevel = $_POST['reorderLevel'];

    try {
        if (empty($id)) {
            // Create: Get category name for ID generation
            $stmt_cat = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
            $stmt_cat->execute([$category_id]);
            $category_name = $stmt_cat->fetchColumn();

            $new_id = strtoupper(substr($category_name, 0, 3)) . '-' . rand(100, 999);
            $sql = "INSERT INTO products (id, name, category_id, stock, price, price_tier_1, price_tier_2, price_tier_3, price_tier_4, status, priceUnit, gstRate, reorderLevel) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$new_id, $name, $category_id, $stock, $price, $price_tier_1, $price_tier_2, $price_tier_3, $price_tier_4, $priceUnit, $gstRate, $reorderLevel]);
        } else {
            // Update
            $sql = "UPDATE products SET name = ?, category_id = ?, stock = ?, price = ?, price_tier_1 = ?, price_tier_2 = ?, price_tier_3 = ?, price_tier_4 = ?, priceUnit = ?, gstRate = ?, reorderLevel = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $category_id, $stock, $price, $price_tier_1, $price_tier_2, $price_tier_3, $price_tier_4, $priceUnit, $gstRate, $reorderLevel, $id]);
        }
    } catch (PDOException $e) {
        // Handle error
    }
}

header('Location: ../index.php?page=products');
exit;
?>