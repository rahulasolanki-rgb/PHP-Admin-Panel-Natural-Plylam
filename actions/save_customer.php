<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();
    
    // Sanitize and retrieve POST data
    $id = $_POST['customer_id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $gstin = trim($_POST['gstin'] ?? '');
    $legalName = trim($_POST['legalName'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $contactPerson = trim($_POST['contactPerson'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $type = $_POST['type'] ?? 'Dealer';
    $creditLimit = $_POST['creditLimit'] ?? 0;
    $pricing_type = max(1, min(4, (int)($_POST['pricing_type'] ?? 1)));
    
    try {
        if (empty($id)) {
            // Create new customer
            $sql = "INSERT INTO customers (name, gstin, legalName, address, contactPerson, phone, email, type, creditLimit, status, outstandingBalance, pricing_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending Approval', 0, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $gstin, $legalName, $address, $contactPerson, $phone, $email, $type, $creditLimit, $pricing_type]);
        } else {
            // Update existing customer
            $sql = "UPDATE customers SET name = ?, gstin = ?, legalName = ?, address = ?, contactPerson = ?, phone = ?, email = ?, type = ?, creditLimit = ?, pricing_type = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $gstin, $legalName, $address, $contactPerson, $phone, $email, $type, $creditLimit, $pricing_type, $id]);
        }
    } catch (PDOException $e) {
        // Handle error - maybe set a session flash message
        // For now, just redirect
    }
}

header('Location: ../index.php?page=customers');
exit;
?>
