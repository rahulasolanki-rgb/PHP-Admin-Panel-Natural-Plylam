<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user']) || !can_access($_SESSION['user']['role'], 'inventory')) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();
    $pdo->beginTransaction();

    $product_id = $_POST['product_id'];
    $change = (int)$_POST['change'];
    $reason = $_POST['reason'];
    $user_id = $_SESSION['user']['id'];

    try {
        // Get current stock
        $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $current_stock = $stmt->fetchColumn();
        
        $new_stock = $current_stock + $change;

        // Update product stock
        $stmt_update = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $stmt_update->execute([$new_stock, $product_id]);

        // Create inventory log
        $stmt_log = $pdo->prepare("INSERT INTO inventory_logs (product_id, adjusted_by, `change`, new_stock, reason) VALUES (?, ?, ?, ?, ?)");
        $stmt_log->execute([$product_id, $user_id, $change, $new_stock, $reason]);
        
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        // Handle error
    }
}

header('Location: ../index.php?page=products');
exit;
?>
