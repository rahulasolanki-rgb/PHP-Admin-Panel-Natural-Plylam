<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=orders');
    exit;
}

$order_id = trim($_POST['order_id'] ?? '');

if ($order_id === '' || !isset($_FILES['image'])) {
    header('Location: ../index.php?page=orders');
    exit;
}

$pdo = pdo_connect_mysql();
$user = $_SESSION['user'];

try {
    $stmt = $pdo->prepare('SELECT id, customer_id, sales_person_id FROM orders WHERE id = ?');
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    $is_admin = in_array($user['role'], ['Super Admin', 'Admin / Owner', 'Manager'], true);
    $is_sales_owner = $user['role'] === 'Sales Person' && (int)$order['sales_person_id'] === (int)$user['id'];
    $is_customer_owner = in_array($user['role'], ['Customer', 'Sub-user'], true) && (int)$order['customer_id'] === (int)($user['customer_id'] ?? 0);

    if (!$is_admin && !$is_sales_owner && !$is_customer_owner) {
        throw new RuntimeException('You are not allowed to upload images for this order.');
    }

    add_order_image($pdo, $order_id, (int)$user['id'], $_FILES['image']);

    header('Location: ../index.php?page=orders');
    exit;
} catch (Throwable $e) {
    header('Location: ../index.php?page=orders');
    exit;
}
