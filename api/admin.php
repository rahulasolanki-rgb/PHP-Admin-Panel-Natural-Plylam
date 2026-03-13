<?php
require_once 'auth_middleware.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

$resource = $_GET['resource'] ?? '';
$action = $_GET['action'] ?? '';

$admin_roles = ['Super Admin', 'Admin / Owner', 'Manager'];
$can_manage_admin = in_array($user['role'], $admin_roles, true);

function read_json_payload(): array {
    $payload = json_decode(file_get_contents('php://input'), true);
    return is_array($payload) ? $payload : [];
}

function parse_pagination(array $query): array {
    $page = max(1, (int)($query['page'] ?? 1));
    $per_page = max(1, min(100, (int)($query['per_page'] ?? 20)));
    return [$page, $per_page, ($page - 1) * $per_page];
}

function parse_bool_flag($value): bool {
    $normalized = strtolower(trim((string)$value));
    return in_array($normalized, ['1', 'true', 'yes'], true);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        if ($resource === 'dashboard') {
            if ($can_manage_admin) {
                $monthly_sales = (float)($pdo->query("SELECT COALESCE(SUM(amount), 0) FROM orders WHERE status = 'Completed' AND MONTH(order_date) = MONTH(CURDATE()) AND YEAR(order_date) = YEAR(CURDATE())")->fetchColumn() ?: 0);
                $new_orders_week = (int)($pdo->query("SELECT COUNT(*) FROM orders WHERE order_date >= CURDATE() - INTERVAL 7 DAY")->fetchColumn() ?: 0);
                $assigned_customers = (int)($pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn() ?: 0);
                $pending_orders_count = (int)($pdo->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('Completed', 'Cancelled')")->fetchColumn() ?: 0);
                $total_outstanding = (float)($pdo->query("SELECT COALESCE(SUM(outstandingBalance), 0) FROM customers")->fetchColumn() ?: 0);
                $due_invoices_count = (int)($pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Due'")->fetchColumn() ?: 0);

                echo json_encode(compact('monthly_sales', 'new_orders_week', 'assigned_customers', 'pending_orders_count', 'total_outstanding', 'due_invoices_count'));
                exit;
            }

            if ($user['role'] === 'Sales Person') {
                $stmt_sales = $pdo->prepare("SELECT SUM(amount) FROM orders WHERE sales_person_id = ? AND status = 'Completed' AND MONTH(order_date) = MONTH(CURDATE()) AND YEAR(order_date) = YEAR(CURDATE())");
                $stmt_sales->execute([$user['id']]);
                $monthly_sales = (float)($stmt_sales->fetchColumn() ?: 0);

                $stmt_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE sales_person_id = ? AND order_date >= CURDATE() - INTERVAL 7 DAY");
                $stmt_orders->execute([$user['id']]);
                $new_orders_week = (int)($stmt_orders->fetchColumn() ?: 0);

                $stmt_customers = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE sales_person_id = ?');
                $stmt_customers->execute([$user['id']]);
                $assigned_customers = (int)($stmt_customers->fetchColumn() ?: 0);

                $stmt_pending_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE sales_person_id = ? AND status NOT IN ('Completed', 'Cancelled')");
                $stmt_pending_orders->execute([$user['id']]);
                $pending_orders_count = (int)($stmt_pending_orders->fetchColumn() ?: 0);

                $stmt_outstanding = $pdo->prepare('SELECT COALESCE(SUM(outstandingBalance), 0) FROM customers WHERE sales_person_id = ?');
                $stmt_outstanding->execute([$user['id']]);
                $total_outstanding = (float)($stmt_outstanding->fetchColumn() ?: 0);

                $stmt_due_invoices = $pdo->prepare("SELECT COUNT(*) FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE c.sales_person_id = ? AND i.status = 'Due'");
                $stmt_due_invoices->execute([$user['id']]);
                $due_invoices_count = (int)($stmt_due_invoices->fetchColumn() ?: 0);

                echo json_encode(compact('monthly_sales', 'new_orders_week', 'assigned_customers', 'pending_orders_count', 'total_outstanding', 'due_invoices_count'));
                exit;
            }

            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }

        if ($resource === 'customers') {
            if (!$can_manage_admin && $user['role'] !== 'Sales Person') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $where = [];
            $params = [];

            if ($user['role'] === 'Sales Person') {
                $where[] = 'c.sales_person_id = ?';
                $params[] = $user['id'];
            }

            $search = trim((string)($_GET['search'] ?? ''));
            if ($search !== '') {
                $where[] = '(c.id LIKE ? OR c.name LIKE ? OR c.contactPerson LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)';
                $like = '%' . $search . '%';
                $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
            }

            $status = trim((string)($_GET['status'] ?? ''));
            if ($status !== '') {
                $where[] = 'c.status = ?';
                $params[] = $status;
            }

            $where_sql = count($where) ? (' WHERE ' . implode(' AND ', $where)) : '';
            $stmt = $pdo->prepare('SELECT c.id, c.name, c.contactPerson, c.phone, c.email, c.outstandingBalance, c.status, c.pricing_type, c.sales_person_id, u.name AS sales_person_name FROM customers c LEFT JOIN users u ON u.id = c.sales_person_id' . $where_sql . ' ORDER BY c.created_at DESC LIMIT 200');
            $stmt->execute($params);

            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        if ($resource === 'users') {
            if (!$can_manage_admin && $user['role'] !== 'Super Admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $search = trim((string)($_GET['search'] ?? ''));
            $params = [];
            $where = '';
            if ($search !== '') {
                $where = 'WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? OR role LIKE ?';
                $like = '%' . $search . '%';
                $params = [$like, $like, $like, $like];
            }

            $stmt = $pdo->prepare('SELECT id, name, email, phone, role, status, customer_id, created_at FROM users ' . $where . ' ORDER BY created_at DESC LIMIT 200');
            $stmt->execute($params);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        if ($resource === 'settings') {
            if (!$can_manage_admin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $settings = get_company_info($pdo);
            echo json_encode(['success' => true, 'data' => $settings]);
            exit;
        }

        if ($resource === 'orders') {
            if (!$can_manage_admin && $user['role'] !== 'Sales Person') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $where = [];
            $params = [];

            if ($user['role'] === 'Sales Person') {
                $where[] = 'o.customer_id IN (SELECT id FROM customers WHERE sales_person_id = ?)';
                $params[] = $user['id'];
            }

            $status = trim((string)($_GET['status'] ?? ''));
            if ($status !== '') {
                $where[] = 'o.status = ?';
                $params[] = $status;
            }

            $payment_status = trim((string)($_GET['payment_status'] ?? ''));
            if ($payment_status !== '') {
                $where[] = 'o.paymentStatus = ?';
                $params[] = $payment_status;
            }

            $search = trim((string)($_GET['search'] ?? ''));
            if ($search !== '') {
                $where[] = '(o.id LIKE ? OR o.customerName LIKE ? OR c.name LIKE ?)';
                $like = '%' . $search . '%';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }

            $from_date = trim((string)($_GET['from_date'] ?? ''));
            if ($from_date !== '') {
                $where[] = 'DATE(o.order_date) >= ?';
                $params[] = $from_date;
            }

            $to_date = trim((string)($_GET['to_date'] ?? ''));
            if ($to_date !== '') {
                $where[] = 'DATE(o.order_date) <= ?';
                $params[] = $to_date;
            }

            [$page, $per_page, $offset] = parse_pagination($_GET);

            $where_sql = count($where) ? (' WHERE ' . implode(' AND ', $where)) : '';
            $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM orders o LEFT JOIN customers c ON c.id = o.customer_id' . $where_sql);
            $count_stmt->execute($params);
            $total = (int)$count_stmt->fetchColumn();

            $data_params = $params;
            $data_params[] = $per_page;
            $data_params[] = $offset;

            $stmt = $pdo->prepare('SELECT o.id, o.customer_id, o.customerName, o.order_date, o.amount, o.status, o.paymentStatus, o.sales_person_id, o.salesPerson, o.pricing_type, c.name AS customer_name FROM orders o LEFT JOIN customers c ON c.id = o.customer_id' . $where_sql . ' ORDER BY o.order_date DESC LIMIT ? OFFSET ?');
            $stmt->execute($data_params);

            echo json_encode([
                'success' => true,
                'data' => $stmt->fetchAll(),
                'pagination' => [
                    'page' => $page,
                    'per_page' => $per_page,
                    'total' => $total,
                    'total_pages' => (int)ceil($total / max(1, $per_page)),
                ],
            ]);
            exit;
        }

        if ($resource === 'invoices') {
            if (!$can_manage_admin && $user['role'] !== 'Sales Person') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $where = [];
            $params = [];

            if ($user['role'] === 'Sales Person') {
                $where[] = 'c.sales_person_id = ?';
                $params[] = $user['id'];
            }

            $status = trim((string)($_GET['status'] ?? ''));
            if ($status !== '') {
                $where[] = 'i.status = ?';
                $params[] = $status;
            }

            $search = trim((string)($_GET['search'] ?? ''));
            if ($search !== '') {
                $where[] = '(i.id LIKE ? OR i.order_id LIKE ? OR c.name LIKE ?)';
                $like = '%' . $search . '%';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }

            [$page, $per_page, $offset] = parse_pagination($_GET);

            $where_sql = count($where) ? (' WHERE ' . implode(' AND ', $where)) : '';
            $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id' . $where_sql);
            $count_stmt->execute($params);
            $total = (int)$count_stmt->fetchColumn();

            $data_params = $params;
            $data_params[] = $per_page;
            $data_params[] = $offset;

            $stmt = $pdo->prepare('SELECT i.id, i.order_id, i.customer_id, c.name AS customer_name, i.issue_date, i.due_date, i.sub_total, i.cgst, i.sgst, i.grand_total, i.status, i.pricing_type FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id' . $where_sql . ' ORDER BY i.issue_date DESC LIMIT ? OFFSET ?');
            $stmt->execute($data_params);

            echo json_encode([
                'success' => true,
                'data' => $stmt->fetchAll(),
                'pagination' => [
                    'page' => $page,
                    'per_page' => $per_page,
                    'total' => $total,
                    'total_pages' => (int)ceil($total / max(1, $per_page)),
                ],
            ]);
            exit;
        }

        if ($resource === 'products') {
            if (!$can_manage_admin && $user['role'] !== 'Sales Person') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $where = [];
            $params = [];

            $search = trim((string)($_GET['search'] ?? ''));
            if ($search !== '') {
                $where[] = '(p.id LIKE ? OR p.name LIKE ? OR c.name LIKE ?)';
                $like = '%' . $search . '%';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }

            $status = trim((string)($_GET['status'] ?? ''));
            if ($status !== '') {
                $where[] = 'p.status = ?';
                $params[] = $status;
            }

            $category_id = (int)($_GET['category_id'] ?? 0);
            if ($category_id > 0) {
                $where[] = 'p.category_id = ?';
                $params[] = $category_id;
            }

            $low_stock_only = parse_bool_flag($_GET['low_stock_only'] ?? '0');
            if ($low_stock_only) {
                $where[] = 'p.stock <= p.reorderLevel';
            }

            [$page, $per_page, $offset] = parse_pagination($_GET);

            $where_sql = count($where) ? (' WHERE ' . implode(' AND ', $where)) : '';
            $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id' . $where_sql);
            $count_stmt->execute($params);
            $total = (int)$count_stmt->fetchColumn();

            $data_params = $params;
            $data_params[] = $per_page;
            $data_params[] = $offset;

            $stmt = $pdo->prepare('SELECT p.id, p.name, p.category_id, c.name AS category_name, p.stock, p.price, p.price_tier_1, p.price_tier_2, p.price_tier_3, p.price_tier_4, p.status, p.priceUnit, p.gstRate, p.reorderLevel, p.primary_image_path, (p.stock <= p.reorderLevel) AS low_stock FROM products p LEFT JOIN categories c ON c.id = p.category_id' . $where_sql . ' ORDER BY p.created_at DESC LIMIT ? OFFSET ?');
            $stmt->execute($data_params);

            echo json_encode([
                'success' => true,
                'data' => $stmt->fetchAll(),
                'pagination' => [
                    'page' => $page,
                    'per_page' => $per_page,
                    'total' => $total,
                    'total_pages' => (int)ceil($total / max(1, $per_page)),
                ],
            ]);
            exit;
        }

        if ($resource === 'categories') {
            if (!$can_manage_admin && $user['role'] !== 'Sales Person') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC');
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid resource.']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to fetch data.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = read_json_payload();

    try {
        if ($action === 'approve_customer') {
            if (!in_array($user['role'], ['Manager', 'Super Admin'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $customer_id = (int)($payload['customer_id'] ?? 0);
            if ($customer_id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'customer_id is required.']);
                exit;
            }

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE customers SET status = 'Approved' WHERE id = ?")->execute([$customer_id]);
            $pdo->prepare("UPDATE users SET status = 'Active' WHERE customer_id = ? AND role IN ('Customer', 'Sub-user')")->execute([$customer_id]);
            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'Customer approved successfully.']);
            exit;
        }

        if ($action === 'update_order_status') {
            if (!in_array($user['role'], ['Sales Person', 'Manager', 'Super Admin'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $order_id = trim((string)($payload['order_id'] ?? ''));
            $new_status = trim((string)($payload['status'] ?? ''));
            if ($order_id === '' || $new_status === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'order_id and status are required.']);
                exit;
            }

            $can_process = false;
            if ($new_status === 'Approved' && in_array($user['role'], ['Sales Person', 'Manager', 'Super Admin'], true)) {
                $can_process = true;
            }
            if ($new_status === 'Invoiced' && in_array($user['role'], ['Manager', 'Super Admin'], true)) {
                $can_process = true;
            }

            if (!$can_process) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Status change not permitted.']);
                exit;
            }

            if ($new_status === 'Invoiced') {
                $order = get_order_details($pdo, $order_id);
                if (!$order) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Order not found.']);
                    exit;
                }

                $sub_total = (float)$order['amount'];
                $cgst = $sub_total * 0.09;
                $sgst = $sub_total * 0.09;
                $grand_total = $sub_total + $cgst + $sgst;
                $invoice_id = 'INV-' . explode('-', $order_id)[1];

                $check_invoice = $pdo->prepare('SELECT id FROM invoices WHERE id = ?');
                $check_invoice->execute([$invoice_id]);
                if (!$check_invoice->fetch()) {
                    $sql_inv = "INSERT INTO invoices (id, order_id, issue_date, due_date, sub_total, cgst, sgst, grand_total, status, customer_id, pricing_type) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), ?, ?, ?, ?, 'Due', ?, ?)";
                    $stmt_inv = $pdo->prepare($sql_inv);
                    $stmt_inv->execute([$invoice_id, $order_id, $sub_total, $cgst, $sgst, $grand_total, $order['customer_id'], (int)($order['pricing_type'] ?? 1)]);
                }
            }

            $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $stmt->execute([$new_status, $order_id]);

            echo json_encode(['success' => true, 'message' => 'Order updated successfully.']);
            exit;
        }

        if ($action === 'mark_invoice_paid') {
            if (!in_array($user['role'], ['Manager', 'Super Admin', 'Admin / Owner'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $invoice_id = trim((string)($payload['invoice_id'] ?? ''));
            if ($invoice_id === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'invoice_id is required.']);
                exit;
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, order_id FROM invoices WHERE id = ? LIMIT 1');
            $stmt->execute([$invoice_id]);
            $invoice = $stmt->fetch();

            if (!$invoice) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Invoice not found.']);
                exit;
            }

            $pdo->prepare("UPDATE invoices SET status = 'Paid' WHERE id = ?")->execute([$invoice_id]);
            $pdo->prepare("UPDATE orders SET paymentStatus = 'Paid' WHERE id = ?")->execute([$invoice['order_id']]);
            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'Invoice marked as paid.']);
            exit;
        }

        if ($action === 'save_user') {
            if (!in_array($user['role'], ['Super Admin', 'Manager'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $id = isset($payload['id']) ? (int)$payload['id'] : 0;
            $name = trim((string)($payload['name'] ?? ''));
            $phone = trim((string)($payload['phone'] ?? ''));
            $email = trim((string)($payload['email'] ?? ''));
            $password = (string)($payload['password'] ?? '');
            $role = trim((string)($payload['role'] ?? ''));
            $status = trim((string)($payload['status'] ?? 'Active'));

            if ($name === '' || $email === '' || $role === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'name, email and role are required.']);
                exit;
            }

            if ($id <= 0) {
                if ($password === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'password is required for new user.']);
                    exit;
                }

                $sql = 'INSERT INTO users (name, phone, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)';
                $pdo->prepare($sql)->execute([$name, $phone, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
            } else {
                if ($password !== '') {
                    $sql = 'UPDATE users SET name = ?, phone = ?, email = ?, password = ?, role = ?, status = ? WHERE id = ?';
                    $pdo->prepare($sql)->execute([$name, $phone, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status, $id]);
                } else {
                    $sql = 'UPDATE users SET name = ?, phone = ?, email = ?, role = ?, status = ? WHERE id = ?';
                    $pdo->prepare($sql)->execute([$name, $phone, $email, $role, $status, $id]);
                }
            }

            echo json_encode(['success' => true, 'message' => 'User saved successfully.']);
            exit;
        }

        if ($action === 'save_settings') {
            if (!$can_manage_admin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            get_company_info($pdo);
            $type = trim((string)($payload['type'] ?? 'general'));

            if ($type === 'general') {
                $stmt = $pdo->prepare('UPDATE settings SET company_name = ?, gstin = ?, phone = ?, address = ? WHERE id = 1');
                $stmt->execute([
                    (string)($payload['company_name'] ?? ''),
                    (string)($payload['gstin'] ?? ''),
                    (string)($payload['phone'] ?? ''),
                    (string)($payload['address'] ?? ''),
                ]);
            } elseif ($type === 'tally') {
                $stmt = $pdo->prepare('UPDATE settings SET tally_ip = ?, tally_port = ?, tally_company = ? WHERE id = 1');
                $stmt->execute([
                    (string)($payload['tally_ip'] ?? ''),
                    (string)($payload['tally_port'] ?? ''),
                    (string)($payload['tally_company'] ?? ''),
                ]);
            } elseif ($type === 'pricing_labels') {
                $defaults = get_default_pricing_labels();
                $stmt = $pdo->prepare('UPDATE settings SET pricing_label_1 = ?, pricing_label_2 = ?, pricing_label_3 = ?, pricing_label_4 = ? WHERE id = 1');
                $stmt->execute([
                    trim((string)($payload['pricing_label_1'] ?? '')) ?: $defaults[1],
                    trim((string)($payload['pricing_label_2'] ?? '')) ?: $defaults[2],
                    trim((string)($payload['pricing_label_3'] ?? '')) ?: $defaults[3],
                    trim((string)($payload['pricing_label_4'] ?? '')) ?: $defaults[4],
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid settings type.']);
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Settings updated successfully.']);
            exit;
        }

        if ($action === 'save_category') {
            if (!$can_manage_admin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $id = isset($payload['id']) ? (int)$payload['id'] : 0;
            $name = trim((string)($payload['name'] ?? ''));

            if ($name === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'name is required.']);
                exit;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?');
                $stmt->execute([$name, $id]);
                echo json_encode(['success' => true, 'message' => 'Category updated successfully.']);
                exit;
            }

            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
            echo json_encode(['success' => true, 'message' => 'Category created successfully.', 'id' => (int)$pdo->lastInsertId()]);
            exit;
        }

        if ($action === 'save_product') {
            if (!$can_manage_admin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $product_id = trim((string)($payload['id'] ?? ''));
            $name = trim((string)($payload['name'] ?? ''));
            $category_id = (int)($payload['category_id'] ?? 0);
            $stock = (int)($payload['stock'] ?? 0);
            $price_tier_1 = (float)($payload['price_tier_1'] ?? 0);
            $price_tier_2 = (float)($payload['price_tier_2'] ?? 0);
            $price_tier_3 = (float)($payload['price_tier_3'] ?? 0);
            $price_tier_4 = (float)($payload['price_tier_4'] ?? 0);
            $status = trim((string)($payload['status'] ?? 'Active'));
            $price_unit = trim((string)($payload['priceUnit'] ?? 'sheet'));
            $gst_rate = (int)($payload['gstRate'] ?? 18);
            $reorder_level = (int)($payload['reorderLevel'] ?? 10);

            if ($product_id === '' || $name === '' || $category_id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'id, name and category_id are required.']);
                exit;
            }

            $base_price = (float)($payload['price'] ?? $price_tier_1);

            $stmt_check = $pdo->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
            $stmt_check->execute([$product_id]);
            $exists = (bool)$stmt_check->fetchColumn();

            if ($exists) {
                $sql = 'UPDATE products SET name = ?, category_id = ?, stock = ?, price = ?, price_tier_1 = ?, price_tier_2 = ?, price_tier_3 = ?, price_tier_4 = ?, status = ?, priceUnit = ?, gstRate = ?, reorderLevel = ? WHERE id = ?';
                $pdo->prepare($sql)->execute([$name, $category_id, $stock, $base_price, $price_tier_1, $price_tier_2, $price_tier_3, $price_tier_4, $status, $price_unit, $gst_rate, $reorder_level, $product_id]);
                echo json_encode(['success' => true, 'message' => 'Product updated successfully.']);
                exit;
            }

            $sql = 'INSERT INTO products (id, name, category_id, stock, price, price_tier_1, price_tier_2, price_tier_3, price_tier_4, status, priceUnit, gstRate, reorderLevel) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $pdo->prepare($sql)->execute([$product_id, $name, $category_id, $stock, $base_price, $price_tier_1, $price_tier_2, $price_tier_3, $price_tier_4, $status, $price_unit, $gst_rate, $reorder_level]);
            echo json_encode(['success' => true, 'message' => 'Product created successfully.']);
            exit;
        }

        if ($action === 'delete_product') {
            if (!$can_manage_admin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit;
            }

            $product_id = trim((string)($payload['product_id'] ?? ''));
            if ($product_id === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'product_id is required.']);
                exit;
            }

            $stmt_orders = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
            $stmt_orders->execute([$product_id]);
            if ((int)$stmt_orders->fetchColumn() > 0) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Product cannot be deleted because it is used in orders.']);
                exit;
            }

            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$product_id]);
            echo json_encode(['success' => true, 'message' => 'Product deleted successfully.']);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Duplicate record found.']);
            exit;
        }

        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
