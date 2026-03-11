<?php
require_once 'auth_middleware.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';

    if ($action !== 'mark_paid') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
    }

    if (!in_array($user['role'], ['Manager', 'Super Admin', 'Admin / Owner'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }

    $payload = json_decode(file_get_contents('php://input'), true) ?? [];
    $invoice_id = trim((string)($payload['invoice_id'] ?? ($_POST['invoice_id'] ?? '')));

    if ($invoice_id === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'invoice_id is required.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, order_id, status FROM invoices WHERE id = ? LIMIT 1');
        $stmt->execute([$invoice_id]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Invoice not found.']);
            exit;
        }

        if ($invoice['status'] !== 'Paid') {
            $stmt_invoice = $pdo->prepare("UPDATE invoices SET status = 'Paid' WHERE id = ?");
            $stmt_invoice->execute([$invoice_id]);
        }

        $stmt_order = $pdo->prepare("UPDATE orders SET paymentStatus = 'Paid' WHERE id = ?");
        $stmt_order->execute([$invoice['order_id']]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Invoice marked as paid.', 'invoice_id' => $invoice_id]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to mark invoice as paid.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

try {
    $invoice_id = trim((string)($_GET['id'] ?? ''));
    if ($invoice_id !== '') {
        $stmt = $pdo->prepare('SELECT i.*, c.name AS customer_name, c.address AS customer_address, c.phone AS customer_phone, c.sales_person_id, o.sales_person_id AS order_sales_person_id, COALESCE(i.pricing_type, o.pricing_type, 1) AS pricing_type FROM invoices i JOIN customers c ON c.id = i.customer_id JOIN orders o ON o.id = i.order_id WHERE i.id = ? LIMIT 1');
        $stmt->execute([$invoice_id]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Invoice not found.']);
            exit;
        }

        $is_customer_owner = ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') && (int)$invoice['customer_id'] === (int)$user['customer_id'];
        $is_sales_owner = $user['role'] === 'Sales Person' && ((int)$invoice['sales_person_id'] === (int)$user['id'] || (int)$invoice['order_sales_person_id'] === (int)$user['id']);
        $is_admin = in_array($user['role'], ['Manager', 'Super Admin', 'Admin / Owner'], true);

        if (!$is_customer_owner && !$is_sales_owner && !$is_admin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }

        $stmt_items = $pdo->prepare('SELECT product_id, productName, quantity, unitPrice FROM order_items WHERE order_id = ?');
        $stmt_items->execute([$invoice['order_id']]);

        $invoice['pricing_type'] = (int)($invoice['pricing_type'] ?? 1);
        $invoice['items'] = $stmt_items->fetchAll();
        $invoice['company_info'] = get_company_info($pdo);
        $invoice['can_mark_paid'] = $is_admin && (($invoice['status'] ?? '') !== 'Paid');
        unset($invoice['sales_person_id'], $invoice['order_sales_person_id']);

        echo json_encode(['success' => true, 'data' => $invoice]);
        exit;
    }

    $where = [];
    $params = [];

    if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
        $where[] = 'i.customer_id = ?';
        $params[] = $user['customer_id'];
    } elseif ($user['role'] === 'Sales Person') {
        $scope = strtolower(trim((string)($_GET['scope'] ?? 'assigned')));
        if (!in_array($scope, ['assigned', 'mine'], true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid scope.']);
            exit;
        }

        $customer_id = (int)($_GET['customer_id'] ?? 0);

        if ($scope === 'mine') {
            $where[] = 'o.sales_person_id = ?';
            $params[] = $user['id'];

            if ($customer_id > 0) {
                $where[] = 'i.customer_id = ?';
                $params[] = $customer_id;
            }
        } else {
            if ($customer_id > 0) {
                $stmt_customer = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND sales_person_id = ?');
                $stmt_customer->execute([$customer_id, $user['id']]);
                if (!$stmt_customer->fetch()) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Forbidden']);
                    exit;
                }
                $where[] = 'i.customer_id = ?';
                $params[] = $customer_id;
            } else {
                $where[] = 'c.sales_person_id = ?';
                $params[] = $user['id'];
            }
        }
    } elseif (!in_array($user['role'], ['Manager', 'Super Admin', 'Admin / Owner'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }

    $status = trim((string)($_GET['status'] ?? ''));
    if ($status !== '') {
        $where[] = 'i.status = ?';
        $params[] = $status;
    }

    $search = trim((string)($_GET['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(i.id LIKE ? OR i.order_id LIKE ? OR c.name LIKE ?)';
        $search_param = '%' . $search . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }

    $from_date = trim((string)($_GET['from_date'] ?? ''));
    if ($from_date !== '') {
        $where[] = 'DATE(i.issue_date) >= ?';
        $params[] = $from_date;
    }

    $to_date = trim((string)($_GET['to_date'] ?? ''));
    if ($to_date !== '') {
        $where[] = 'DATE(i.issue_date) <= ?';
        $params[] = $to_date;
    }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $per_page = max(1, min(100, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $per_page;

    $where_sql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';

    $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM invoices i JOIN customers c ON c.id = i.customer_id JOIN orders o ON o.id = i.order_id' . $where_sql);
    $count_stmt->execute($params);
    $total = (int)$count_stmt->fetchColumn();

    $data_params = $params;
    $data_params[] = $per_page;
    $data_params[] = $offset;

    $stmt = $pdo->prepare('SELECT i.id, i.order_id, i.issue_date, i.due_date, i.grand_total, i.sub_total, i.status, i.cgst, i.sgst, c.name AS customer_name, COALESCE(i.pricing_type, o.pricing_type, 1) AS pricing_type FROM invoices i JOIN customers c ON c.id = i.customer_id JOIN orders o ON o.id = i.order_id' . $where_sql . ' ORDER BY i.issue_date DESC LIMIT ? OFFSET ?');
    $stmt->execute($data_params);

    echo json_encode([
        'success' => true,
        'data' => array_map(static function ($invoice) {
                $invoice['pricing_type'] = (int)($invoice['pricing_type'] ?? 1);
                return $invoice;
            }, $stmt->fetchAll()),
        'pagination' => [
            'page' => $page,
            'per_page' => $per_page,
            'total' => $total,
            'total_pages' => (int)ceil($total / $per_page),
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch invoices.']);
}
?>
