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

    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $items = $_POST['items'] ?? [];
    $user_id = (int)$_SESSION['user']['id'];
    $user_name = (string)$_SESSION['user']['name'];
    $user_role = (string)($_SESSION['user']['role'] ?? '');

    try {
        $stmt_cust = $pdo->prepare("SELECT name, status, pricing_type FROM customers WHERE id = ?");
        $stmt_cust->execute([$customer_id]);
        $customer = $stmt_cust->fetch();

        if (!$customer || $customer['status'] !== 'Approved') {
            throw new RuntimeException('Customer is pending approval.');
        }

        $pricing_type = max(1, min(4, (int)$customer['pricing_type']));
        $price_column = 'price_tier_' . $pricing_type;

        $product_ids = [];
        foreach ($items as $item) {
            if (!empty($item['product_id'])) {
                $product_ids[] = $item['product_id'];
            }
        }

        if (empty($product_ids)) {
            throw new RuntimeException('At least one product is required.');
        }

        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $stmt_products = $pdo->prepare("SELECT id, name, {$price_column} AS unit_price FROM products WHERE id IN ($placeholders)");
        $stmt_products->execute($product_ids);
        $products = $stmt_products->fetchAll();
        $products_by_id = [];
        foreach ($products as $product) {
            $products_by_id[$product['id']] = $product;
        }

        $total_amount = 0;
        foreach ($items as $item) {
            $product_id = $item['product_id'] ?? '';
            $qty = (int)($item['quantity'] ?? 0);
            if ($qty <= 0 || !isset($products_by_id[$product_id])) {
                continue;
            }
            $total_amount += $qty * (float)$products_by_id[$product_id]['unit_price'];
        }

        $order_id = 'ORD-' . time();
        $sales_person_id = null;
        $sales_person_name = 'Unassigned';

        if ($user_role === 'Sales Person') {
            $sales_person_id = $user_id;
            $sales_person_name = $user_name;
        }

        $sql_order = "INSERT INTO orders (id, customerName, amount, status, paymentStatus, salesPerson, customer_id, sales_person_id, pricing_type) VALUES (?, ?, ?, 'Created', 'Credit', ?, ?, ?, ?)";
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->execute([$order_id, $customer['name'], $total_amount, $sales_person_name, $customer_id, $sales_person_id, $pricing_type]);

        $sql_items = "INSERT INTO order_items (order_id, product_id, productName, quantity, unitPrice) VALUES (?, ?, ?, ?, ?)";
        $stmt_items = $pdo->prepare($sql_items);
        foreach ($items as $item) {
            $product_id = $item['product_id'] ?? '';
            $qty = (int)($item['quantity'] ?? 0);
            if ($qty <= 0 || !isset($products_by_id[$product_id])) {
                continue;
            }

            $product = $products_by_id[$product_id];
            $stmt_items->execute([$order_id, $product_id, $product['name'], $qty, $product['unit_price']]);
        }

        $pdo->commit();
        header('Location: ../index.php?page=orders&created=1&order_id=' . urlencode($order_id));
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        header('Location: ../index.php?page=orders&created=0');
        exit;
    }
}

header('Location: ../index.php?page=orders');
exit;
?>
