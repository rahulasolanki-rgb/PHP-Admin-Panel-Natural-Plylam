<?php
require_once 'auth_middleware.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();
$action = $_GET['action'] ?? null;
$customer_id = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($user['role'] === 'Sales Person' && !$customer_id) {
        $where = [];
        $params = [];

        $scope = strtolower(trim((string)($_GET['scope'] ?? 'mine')));
        if ($scope !== 'mine') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid scope.']);
            exit;
        }

        $where[] = 'sales_person_id = ?';
        $params[] = $user['id'];

        $status = trim((string)($_GET['status'] ?? ''));
        if ($status !== '') {
            if (strcasecmp($status, 'approved') === 0) {
                $status = 'Approved';
            }
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $search = trim((string)($_GET['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(id LIKE ? OR name LIKE ? OR contactPerson LIKE ? OR phone LIKE ? OR email LIKE ?)';
            $search_param = '%' . $search . '%';
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $per_page = max(1, min(100, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per_page;

        $where_sql = ' WHERE ' . implode(' AND ', $where);

        $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM customers' . $where_sql);
        $count_stmt->execute($params);
        $total = (int)$count_stmt->fetchColumn();

        $data_params = $params;
        $data_params[] = $per_page;
        $data_params[] = $offset;

        $stmt = $pdo->prepare('SELECT id, name, contactPerson, phone, email, outstandingBalance, pricing_type, status FROM customers' . $where_sql . ' ORDER BY name ASC LIMIT ? OFFSET ?');
        $stmt->execute($data_params);

        $customers = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => array_map(static function ($customer) {
                $customer['pricing_type'] = (int)($customer['pricing_type'] ?? 1);
                return $customer;
            }, $customers),
            'pagination' => [
                'page' => $page,
                'per_page' => $per_page,
                'total' => $total,
                'total_pages' => (int)ceil($total / $per_page),
            ],
        ]);
        exit;
    }

    if ($user['role'] === 'Sales Person' && $customer_id) {
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND sales_person_id = ?');
        $stmt->execute([$customer_id, $user['id']]);
        $customer = $stmt->fetch();

        if (!$customer) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Customer not found.']);
            exit;
        }

        $stmt_notes = $pdo->prepare('SELECT * FROM customer_notes WHERE customer_id = ? ORDER BY created_at DESC');
        $stmt_notes->execute([$customer_id]);
        $customer['notes'] = $stmt_notes->fetchAll();
        $customer['images'] = get_customer_images($pdo, (int)$customer_id);

        echo json_encode($customer);
        exit;
    }

    if (($user['role'] === 'Customer' || $user['role'] === 'Sub-user') && $action === 'me') {
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
        $stmt->execute([$user['customer_id']]);
        $profile = $stmt->fetch();

        $stmt_users = $pdo->prepare("SELECT id, name, email, phone, role, status FROM users WHERE customer_id = ? AND role IN ('Customer', 'Sub-user')");
        $stmt_users->execute([$user['customer_id']]);
        $profile['users'] = $stmt_users->fetchAll();
        $profile['images'] = get_customer_images($pdo, (int)$user['customer_id']);

        echo json_encode($profile);
        exit;
    }

    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden or invalid request.']);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'upload_image') {
    if (!in_array($user['role'], ['Customer', 'Sub-user', 'Sales Person', 'Super Admin', 'Admin / Owner', 'Manager'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }

    $target_customer_id = (int)($_POST['customer_id'] ?? ($user['customer_id'] ?? 0));
    if ($target_customer_id <= 0 || !isset($_FILES['image'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'customer_id and image are required.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('SELECT id, sales_person_id FROM customers WHERE id = ?');
        $stmt->execute([$target_customer_id]);
        $customer = $stmt->fetch();

        if (!$customer) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Customer not found.']);
            exit;
        }

        $is_customer_owner = in_array($user['role'], ['Customer', 'Sub-user'], true) && (int)$target_customer_id === (int)($user['customer_id'] ?? 0);
        $is_sales_owner = $user['role'] === 'Sales Person' && (int)$customer['sales_person_id'] === (int)$user['id'];
        $is_admin = in_array($user['role'], ['Super Admin', 'Admin / Owner', 'Manager'], true);

        if (!$is_customer_owner && !$is_sales_owner && !$is_admin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }

        $image_path = add_customer_image($pdo, $target_customer_id, (int)$user['id'], $_FILES['image']);
        echo json_encode(['success' => true, 'message' => 'Image uploaded successfully.', 'image_path' => $image_path]);
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload image.']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add_note') {

    if ($user['role'] !== 'Sales Person') {
        http_response_code(403);
        exit;
    }
    $note_customer_id = $_POST['customer_id'] ?? null;
    $note_text = trim($_POST['note'] ?? '');

    if (!$note_customer_id || $note_text === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'customer_id and note are required.']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO customer_notes (customer_id, user_id, note) VALUES (?, ?, ?)');
    $stmt->execute([$note_customer_id, $user['id'], $note_text]);
    echo json_encode(['success' => true, 'message' => 'Note added.']);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create_sub_user') {
    if ($user['role'] !== 'Customer') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only primary customer accounts can create sub-users.']);
        exit;
    }

    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Name, email, and password are required.']);
        exit;
    }

    try {
        $sql = "INSERT INTO users (name, email, phone, password, role, status, customer_id) VALUES (?, ?, ?, ?, 'Sub-user', 'Active', ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $user['customer_id']]);
        echo json_encode(['success' => true, 'message' => 'Sub-user created successfully.']);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'A user with this email already exists.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error.']);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'change_password') {
    $payload = json_decode(file_get_contents('php://input'), true) ?? [];

    $current_password = (string)($_POST['current_password'] ?? ($payload['current_password'] ?? ''));
    $new_password = (string)($_POST['new_password'] ?? ($payload['new_password'] ?? ''));

    if ($current_password === '' || $new_password === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'current_password and new_password are required.']);
        exit;
    }

    if (strlen($new_password) < 8) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $db_user = $stmt->fetch();

    $valid_password = $db_user && (password_verify($current_password, $db_user['password']) || $current_password === $db_user['password']);

    if (!$valid_password) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
        exit;
    }

    $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
    $update->execute([password_hash($new_password, PASSWORD_DEFAULT), $user['id']]);

    $pdo->prepare('DELETE FROM api_tokens WHERE user_id = ?')->execute([$user['id']]);

    echo json_encode(['success' => true, 'message' => 'Password changed successfully. Please login again.']);

} elseif (in_array($_SERVER['REQUEST_METHOD'], ['PUT', 'PATCH'], true) && $action === 'update_profile') {
    $payload = json_decode(file_get_contents('php://input'), true) ?? [];

    if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
        $contactPerson = $payload['contactPerson'] ?? null;
        $phone = $payload['phone'] ?? null;
        $email = $payload['email'] ?? null;
        $address = $payload['address'] ?? null;
        $gstin = $payload['gstin'] ?? null;

        $stmt = $pdo->prepare('UPDATE customers SET contactPerson = COALESCE(?, contactPerson), phone = COALESCE(?, phone), email = COALESCE(?, email), address = COALESCE(?, address), gstin = COALESCE(?, gstin) WHERE id = ?');
        $stmt->execute([$contactPerson, $phone, $email, $address, $gstin, $user['customer_id']]);

        $stmt_user = $pdo->prepare('UPDATE users SET name = COALESCE(?, name), phone = COALESCE(?, phone) WHERE id = ?');
        $stmt_user->execute([$payload['name'] ?? null, $phone, $user['id']]);

        echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
        exit;
    }

    if ($user['role'] === 'Sales Person') {
        $stmt = $pdo->prepare('UPDATE users SET name = COALESCE(?, name), phone = COALESCE(?, phone) WHERE id = ?');
        $stmt->execute([$payload['name'] ?? null, $payload['phone'] ?? null, $user['id']]);

        echo json_encode(['success' => true, 'message' => 'Sales profile updated successfully.']);
        exit;
    }

    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
}
?>
