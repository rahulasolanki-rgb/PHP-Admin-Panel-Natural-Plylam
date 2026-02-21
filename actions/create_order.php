<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user']) || !can_access($_SESSION['user']['role'], 'orders')) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();
    $pdo->beginTransaction();

    $customer_id = $_POST['customer_id'];
    $items = $_POST['items'];
    $user_id = $_SESSION['user']['id'];
    $user_name = $_SESSION['user']['name'];
    
    try {
        // Fetch customer name
        $stmt_cust = $pdo->prepare("SELECT name FROM customers WHERE id = ?");
        $stmt_cust->execute([$customer_id]);
        $customer_name = $stmt_cust->fetchColumn();

        // Calculate total amount
        $total_amount = 0;
        foreach ($items as $item) {
            $total_amount += $item['quantity'] * $item['unitPrice'];
        }

        // Create the order
        $order_id = 'ORD-' . time();
        $sql_order = "INSERT INTO orders (id, customerName, amount, status, paymentStatus, salesPerson, customer_id, sales_person_id) VALUES (?, ?, ?, 'Created', 'Credit', ?, ?, ?)";
        $stmt_order = $pdo->prepare($sql_order);
        // Note: salesPerson logic needs to be more robust, for now, it's the creator
        $stmt_order->execute([$order_id, $customer_name, $total_amount, $user_name, $customer_id, $user_id]);

        // Create order items
        $sql_items = "INSERT INTO order_items (order_id, product_id, productName, quantity, unitPrice) VALUES (?, ?, ?, ?, ?)";
        $stmt_items = $pdo->prepare($sql_items);
        foreach($items as $item) {
            $stmt_prod_name = $pdo->prepare("SELECT name FROM products WHERE id = ?");
            $stmt_prod_name->execute([$item['product_id']]);
            $product_name = $stmt_prod_name->fetchColumn();
            
            $stmt_items->execute([$order_id, $item['product_id'], $product_name, $item['quantity'], $item['unitPrice']]);
        }
        
        $pdo->commit();
        header('Location: ../index.php?page=orders&created=1&order_id=' . urlencode($order_id));
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        // Handle error, maybe with session flash message
        error_log($e->getMessage());
        header('Location: ../index.php?page=orders&created=0');
        exit;
    }
}

header('Location: ../index.php?page=orders');
exit;
?>
