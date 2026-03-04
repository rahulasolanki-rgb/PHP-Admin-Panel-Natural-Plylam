<?php
require_once 'auth_middleware.php';
require_once 'order_service.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();
ensure_product_media_schema($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $where = ['p.status = ?'];
        $params = ['Active'];

        $customer_pricing_type = null;
        if ($user['role'] === 'Customer' || $user['role'] === 'Sub-user') {
            $stmt_customer = $pdo->prepare('SELECT pricing_type, status FROM customers WHERE id = ?');
            $stmt_customer->execute([$user['customer_id']]);
            $customer = $stmt_customer->fetch();

            if (!$customer || $customer['status'] !== 'Approved') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Customer approval is pending.']);
                exit;
            }

            $customer_pricing_type = (int)$customer['pricing_type'];
        }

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
            $selected_pricing_type = $customer_pricing_type ?: 1;
            $selected_price = (float)$product[build_price_column_for_tier($selected_pricing_type)];

            $p_data = [
                'id' => $product['id'],
                'name' => $product['name'],
                'category' => $product['category_name'],
                'price' => $selected_price,
                'priceUnit' => $product['priceUnit'],
                'pricing_type' => $selected_pricing_type,
                'pricing_rates' => [
                    '1' => (float)$product['price_tier_1'],
                    '2' => (float)$product['price_tier_2'],
                    '3' => (float)$product['price_tier_3'],
                    '4' => (float)$product['price_tier_4'],
                ],
                'primary_image' => (string)($product['primary_image_path'] ?? ''),
                'images' => get_product_images($pdo, $product['id']),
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
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';

    if ($action !== 'upload_images') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
    }

    if (!in_array($user['role'], ['Super Admin', 'Admin / Owner', 'Manager', 'Sales Person'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }

    $product_id = trim($_POST['product_id'] ?? '');
    if ($product_id === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'product_id is required.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$product_id]);
        $product_exists = $stmt->fetchColumn();

        if (!$product_exists) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Product not found.']);
            exit;
        }

        $has_primary = isset($_FILES['primary_image']) && (($_FILES['primary_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        $has_gallery = isset($_FILES['product_images']) && is_array($_FILES['product_images']['name']) && count($_FILES['product_images']['name']) > 0;

        if (!$has_primary && !$has_gallery) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'primary_image or product_images are required.']);
            exit;
        }

        $primary_image_path = '';
        if ($has_primary) {
            $primary_image_path = set_product_primary_image($pdo, $product_id, $_FILES['primary_image']);
        }

        $gallery_images = [];
        if ($has_gallery) {
            $gallery_images = add_product_gallery_images($pdo, $product_id, $_FILES['product_images']);
        }

        echo json_encode([
            'success' => true,
            'message' => 'Product images uploaded successfully.',
            'product_id' => $product_id,
            'primary_image' => $primary_image_path,
            'gallery_images' => $gallery_images,
        ]);
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload product images.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
?>
