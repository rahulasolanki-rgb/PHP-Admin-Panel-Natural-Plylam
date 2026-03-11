<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

$current_user = $_SESSION['user'];
if (!in_array($current_user['role'], ['Manager', 'Super Admin', 'Admin / Owner'], true)) {
    header('Location: ../index.php?page=invoices&paid=0');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=invoices');
    exit;
}

$invoice_id = trim((string)($_POST['invoice_id'] ?? ''));
if ($invoice_id === '') {
    header('Location: ../index.php?page=invoices&paid=0');
    exit;
}

$pdo = pdo_connect_mysql();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id, order_id, status FROM invoices WHERE id = ? LIMIT 1');
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch();

    if (!$invoice) {
        $pdo->rollBack();
        header('Location: ../index.php?page=invoices&paid=0');
        exit;
    }

    if ($invoice['status'] !== 'Paid') {
        $stmt_invoice = $pdo->prepare("UPDATE invoices SET status = 'Paid' WHERE id = ?");
        $stmt_invoice->execute([$invoice_id]);
    }

    $stmt_order = $pdo->prepare("UPDATE orders SET paymentStatus = 'Paid' WHERE id = ?");
    $stmt_order->execute([$invoice['order_id']]);

    $pdo->commit();
    header('Location: ../index.php?page=invoices&paid=1');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: ../index.php?page=invoices&paid=0');
    exit;
}
