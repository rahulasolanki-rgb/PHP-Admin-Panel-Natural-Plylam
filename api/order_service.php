<?php

function build_price_column_for_tier(int $pricing_type): string {
    $normalized = max(1, min(4, $pricing_type));
    return 'price_tier_' . $normalized;
}

function fetch_customer_context(PDO $pdo, int $customer_id): array {
    $stmt_cust = $pdo->prepare('SELECT name, sales_person_id, status, pricing_type FROM customers WHERE id = ?');
    $stmt_cust->execute([$customer_id]);
    $customer_data = $stmt_cust->fetch();

    if (!$customer_data) {
        throw new RuntimeException('Customer not found.');
    }

    if ($customer_data['status'] !== 'Approved') {
        throw new RuntimeException('Customer approval is pending.');
    }

    return $customer_data;
}

function create_order_for_customer(PDO $pdo, int $customer_id, array $items): array {
    if (empty($items)) {
        throw new InvalidArgumentException('Order items are required.');
    }

    $sanitized_items = [];
    foreach ($items as $item) {
        $product_id = $item['product_id'] ?? null;
        $quantity = (int)($item['quantity'] ?? 0);

        if (!$product_id || $quantity <= 0) {
            throw new InvalidArgumentException('Each item must include product_id and quantity > 0.');
        }

        $sanitized_items[] = [
            'product_id' => $product_id,
            'quantity' => $quantity
        ];
    }

    $pdo->beginTransaction();

    try {
        $customer_data = fetch_customer_context($pdo, $customer_id);
        $pricing_type = (int)$customer_data['pricing_type'];
        $price_column = build_price_column_for_tier($pricing_type);

        $sales_person_id = $customer_data['sales_person_id'] ?? null;
        $sales_person_name = 'Unassigned';

        if ($sales_person_id) {
            $stmt_sp = $pdo->prepare('SELECT name FROM users WHERE id = ?');
            $stmt_sp->execute([$sales_person_id]);
            $sales_person_name = $stmt_sp->fetchColumn() ?: 'Unassigned';
        }

        $product_ids = array_column($sanitized_items, 'product_id');
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $stmt_products = $pdo->prepare("SELECT id, name, {$price_column} AS effective_price FROM products WHERE id IN ($placeholders) AND status = 'Active'");
        $stmt_products->execute($product_ids);
        $products = $stmt_products->fetchAll();

        $products_by_id = [];
        foreach ($products as $product) {
            $products_by_id[$product['id']] = $product;
        }

        $total_amount = 0;
        foreach ($sanitized_items as $item) {
            if (!isset($products_by_id[$item['product_id']])) {
                throw new RuntimeException('Invalid or inactive product in order: ' . $item['product_id']);
            }

            $total_amount += $item['quantity'] * (float)$products_by_id[$item['product_id']]['effective_price'];
        }

        $order_id = 'ORD-' . time() . '-' . random_int(100, 999);

        $stmt_order = $pdo->prepare("INSERT INTO orders (id, customerName, amount, status, paymentStatus, salesPerson, customer_id, sales_person_id, pricing_type) VALUES (?, ?, ?, 'Created', 'Credit', ?, ?, ?, ?)");
        $stmt_order->execute([
            $order_id,
            $customer_data['name'],
            $total_amount,
            $sales_person_name,
            $customer_id,
            $sales_person_id,
            $pricing_type,
        ]);

        $stmt_item = $pdo->prepare('INSERT INTO order_items (order_id, product_id, productName, quantity, unitPrice) VALUES (?, ?, ?, ?, ?)');
        foreach ($sanitized_items as $item) {
            $product = $products_by_id[$item['product_id']];
            $stmt_item->execute([
                $order_id,
                $item['product_id'],
                $product['name'],
                $item['quantity'],
                $product['effective_price']
            ]);
        }

        $pdo->commit();

        return [
            'order_id' => $order_id,
            'amount' => $total_amount,
            'pricing_type' => $pricing_type,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
