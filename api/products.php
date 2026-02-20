<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

try {
    $where = ['p.status = ?'];
    $params = ['Active'];

    $category = trim($_GET['category'] ?? '');
    if ($category !== '') {
        $where[] = 'c.name = ?';
        $params[] = $category;
    }

    $stock_status = trim($_GET['stock_status'] ?? '');
    if ($stock_status === 'in_stock') {
        $where[] = 'p.stock > 0';
    } elseif ($stock_status === 'out_of_stock') {
        $where[] = 'p.stock <= 0';
    }

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $where[] = '(p.id LIKE ? OR p.name LIKE ? OR c.name LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $per_page = max(1, min(100, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $per_page;

    $where_sql = ' WHERE ' . implode(' AND ', $where);

    $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id' . $where_sql);
    $count_stmt->execute($params);
    $total = (int)$count_stmt->fetchColumn();

    $sort = $_GET['sort'] ?? 'created_at_desc';
    $sort_sql = 'p.created_at DESC';
    if ($sort === 'price_asc') {
        $sort_sql = 'p.price ASC';
    } elseif ($sort === 'price_desc') {
        $sort_sql = 'p.price DESC';
    } elseif ($sort === 'name_asc') {
        $sort_sql = 'p.name ASC';
    }

    $data_params = $params;
    $data_params[] = $per_page;
    $data_params[] = $offset;

    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id' . $where_sql . ' ORDER BY ' . $sort_sql . ' LIMIT ? OFFSET ?');
    $stmt->execute($data_params);
    $products = $stmt->fetchAll();

    $output = [];
    foreach ($products as $product) {
        $p_data = [
            'id' => $product['id'],
            'name' => $product['name'],
            'category' => $product['category_name'],
            'price' => $product['price'],
            'priceUnit' => $product['priceUnit'],
        ];

        if ($user['role'] === 'Sales Person') {
            $p_data['stock'] = (int)$product['stock'];
        } else {
            $p_data['stock_status'] = $product['stock'] > 0 ? 'In Stock' : 'Out of Stock';
        }
        $output[] = $p_data;
    }

    echo json_encode([
        'success' => true,
        'data' => $output,
        'pagination' => [
            'page' => $page,
            'per_page' => $per_page,
            'total' => $total,
            'total_pages' => (int)ceil($total / $per_page),
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch products.']);
}
?>
