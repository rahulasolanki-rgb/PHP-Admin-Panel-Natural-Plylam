<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user']) || !can_access($_SESSION['user']['role'], 'orders')) {
    header('Location: ../login.php');
    exit;
}

$order_id = $_GET['id'] ?? null;
$new_status = $_GET['status'] ?? null;
$current_user = $_SESSION['user'];
$pdo = pdo_connect_mysql();

if ($order_id && $new_status) {
    // Permission checks
    $can_process = false;
    if ($new_status == 'Accepted' && in_array($current_user['role'], ['Sales Person', 'Manager', 'Super Admin'])) $can_process = true;
    if ($new_status == 'Approved' && in_array($current_user['role'], ['Manager', 'Super Admin'])) $can_process = true;
    if ($new_status == 'Invoiced' && in_array($current_user['role'], ['Manager', 'Super Admin'])) $can_process = true;
    
    if ($can_process) {
        try {
            // If invoicing, create the invoice first
            if ($new_status == 'Invoiced') {
                $order = get_order_details($pdo, $order_id);
                $subTotal = $order['amount'];
                $cgst = $subTotal * 0.09;
                $sgst = $subTotal * 0.09;
                $grandTotal = $subTotal + $cgst + $sgst;
                $invoice_id = 'INV-' . explode('-', $order_id)[1];

                $sql_inv = "INSERT INTO invoices (id, order_id, issue_date, due_date, sub_total, cgst, sgst, grand_total, status, customer_id, pricing_type) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), ?, ?, ?, ?, 'Due', ?, ?)";
                $stmt_inv = $pdo->prepare($sql_inv);
                $stmt_inv->execute([$invoice_id, $order_id, $subTotal, $cgst, $sgst, $grandTotal, $order['customer_id'], (int)($order['pricing_type'] ?? 1)]);
            }
            
            // Update order status
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);

        } catch (PDOException $e) {
            // Handle error
        }
    }
}

header('Location: ' . $_SERVER['HTTP_REFERER'] ?? '../index.php?page=orders');
exit;
?>
