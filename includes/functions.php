<?php

// --- Permissions ---
const PERMISSIONS = [
    'Super Admin' => ['dashboard', 'orders', 'products', 'categories', 'inventory', 'customers', 'sales-persons', 'invoices', 'reports', 'user-management', 'settings'],
    'Admin / Owner' => ['dashboard', 'orders', 'products', 'categories', 'inventory', 'customers', 'sales-persons', 'invoices', 'reports', 'settings'],
    'Manager' => ['dashboard', 'orders', 'products', 'categories', 'inventory', 'customers', 'sales-persons', 'invoices', 'reports'],
    'Sales Person' => ['dashboard', 'orders', 'customers', 'products', 'settings'],
    'Customer' => ['dashboard', 'orders', 'products', 'settings'],
    'Sub-user' => ['dashboard', 'orders', 'products', 'settings'],
];

function get_allowed_views($role) {
    return PERMISSIONS[$role] ?? [];
}

function can_access($role, $page) {
    return in_array($page, get_allowed_views($role));
}

// --- Navigation & UI Helpers ---
function get_sidebar_nav_items() {
    return [
      ['id' => 'dashboard', 'name' => 'Dashboard', 'icon' => 'dashboard', 'colorClass' => 'text-blue-500'],
      ['id' => 'orders', 'name' => 'Orders', 'icon' => 'receipt_long', 'colorClass' => 'text-emerald-500'],
      ['id' => 'products', 'name' => 'Products', 'icon' => 'inventory_2', 'colorClass' => 'text-purple-500'],
      ['id' => 'categories', 'name' => 'Categories', 'icon' => 'category', 'colorClass' => 'text-teal-500'],
      ['id' => 'inventory', 'name' => 'Inventory', 'icon' => 'warehouse', 'colorClass' => 'text-amber-500'],
      ['id' => 'customers', 'name' => 'Partners', 'icon' => 'groups', 'colorClass' => 'text-orange-500'],
      ['id' => 'sales-persons', 'name' => 'Sales Team', 'icon' => 'badge', 'colorClass' => 'text-cyan-500'],
      ['id' => 'invoices', 'name' => 'Invoices', 'icon' => 'request_quote', 'colorClass' => 'text-indigo-500'],
      ['id' => 'reports', 'name' => 'Reports', 'icon' => 'analytics', 'colorClass' => 'text-pink-500'],
      ['id' => 'user-management', 'name' => 'User Management', 'icon' => 'manage_accounts', 'colorClass' => 'text-rose-500'],
      ['id' => 'settings', 'name' => 'Settings', 'icon' => 'settings', 'colorClass' => 'text-slate-500'],
    ];
}

function get_bottom_nav_items() {
    return [
        ['id' => 'dashboard', 'name' => 'Dashboard', 'icon' => 'dashboard', 'colorClass' => 'text-blue-500', 'filled' => false],
        ['id' => 'products', 'name' => 'Products', 'icon' => 'inventory_2', 'colorClass' => 'text-purple-500', 'filled' => false],
        ['id' => 'orders', 'name' => 'Orders', 'icon' => 'receipt_long', 'colorClass' => 'text-emerald-500', 'filled' => true],
        ['id' => 'customers', 'name' => 'Partners', 'icon' => 'groups', 'colorClass' => 'text-orange-500', 'filled' => false],
        ['id' => 'settings', 'name' => 'Settings', 'icon' => 'settings', 'colorClass' => 'text-slate-500', 'filled' => false],
    ];
}

function get_page_title($page_id) {
    foreach (get_sidebar_nav_items() as $item) {
        if ($item['id'] === $page_id) {
            return $item['name'];
        }
    }
    return 'Dashboard';
}

function should_show_topbar_title($page_id) {
    $pages_with_custom_header = ['customers'];

    return !in_array($page_id, $pages_with_custom_header, true);
}

function get_notification_details($type) {
    switch ($type) {
        case 'new_order':
            return ['icon' => 'receipt_long', 'colorClass' => 'bg-emerald-100 text-emerald-600'];
        case 'low_stock':
            return ['icon' => 'warning', 'colorClass' => 'bg-yellow-100 text-yellow-600'];
        case 'new_customer':
            return ['icon' => 'group_add', 'colorClass' => 'bg-blue-100 text-blue-600'];
        case 'invoice_generated':
            return ['icon' => 'request_quote', 'colorClass' => 'bg-indigo-100 text-indigo-600'];
        default:
            return ['icon' => 'notifications', 'colorClass' => 'bg-gray-100 text-gray-600'];
    }
}

function get_order_status_class($status) {
    switch ($status) {
      case 'Dispatched': case 'Completed': return 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300';
      case 'Approved': return 'bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300';
      case 'Invoiced': return 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300';
      case 'Created': return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300';
      case 'Cancelled': return 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300';
      default: return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300';
    }
}

function get_default_pricing_labels() {
    return [
        1 => 'Retail',
        2 => 'Bulk',
        3 => 'Wholesale',
        4 => 'Distributor',
    ];
}

function get_pricing_type_labels($pdo = null) {
    static $cached_labels = null;

    if ($cached_labels !== null) {
        return $cached_labels;
    }

    $defaults = get_default_pricing_labels();

    if ($pdo === null && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    if (!$pdo) {
        $cached_labels = $defaults;
        return $cached_labels;
    }

    try {
        $stmt = $pdo->query("SELECT pricing_label_1, pricing_label_2, pricing_label_3, pricing_label_4 FROM settings WHERE id = 1 LIMIT 1");
        $row = $stmt ? $stmt->fetch() : false;

        if ($row) {
            $cached_labels = [
                1 => trim((string)($row['pricing_label_1'] ?: $defaults[1])),
                2 => trim((string)($row['pricing_label_2'] ?: $defaults[2])),
                3 => trim((string)($row['pricing_label_3'] ?: $defaults[3])),
                4 => trim((string)($row['pricing_label_4'] ?: $defaults[4])),
            ];
            return $cached_labels;
        }
    } catch (PDOException $e) {
        // Fall back to defaults if settings table/columns are not ready.
    }

    $cached_labels = $defaults;
    return $cached_labels;
}

function get_pricing_type_label($pricing_type, $pdo = null) {
    $pricing_labels = get_pricing_type_labels($pdo);
    $pricing_type = (int)($pricing_type ?: 1);

    return $pricing_labels[$pricing_type] ?? $pricing_labels[1];
}

// --- Data Fetching Functions ---
function ensure_settings_table_columns($pdo) {
    $required_columns = [
        'pricing_label_1' => "VARCHAR(50) NOT NULL DEFAULT 'Retail'",
        'pricing_label_2' => "VARCHAR(50) NOT NULL DEFAULT 'Bulk'",
        'pricing_label_3' => "VARCHAR(50) NOT NULL DEFAULT 'Wholesale'",
        'pricing_label_4' => "VARCHAR(50) NOT NULL DEFAULT 'Distributor'",
    ];

    foreach ($required_columns as $column => $definition) {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM settings LIKE ?");
        $stmt->execute([$column]);

        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE settings ADD COLUMN {$column} {$definition}");
        }
    }
}

function get_company_info($pdo) {

    try {
        // Ensure settings table exists (for demo purposes, we check/create here)
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            id INT PRIMARY KEY DEFAULT 1,
            company_name VARCHAR(255),
            gstin VARCHAR(20),
            phone VARCHAR(20),
            address TEXT,
            logo_url VARCHAR(255),
            tally_ip VARCHAR(50),
            tally_port VARCHAR(10),
            tally_company VARCHAR(255),
            pricing_label_1 VARCHAR(50) NOT NULL DEFAULT 'Retail',
            pricing_label_2 VARCHAR(50) NOT NULL DEFAULT 'Bulk',
            pricing_label_3 VARCHAR(50) NOT NULL DEFAULT 'Wholesale',
            pricing_label_4 VARCHAR(50) NOT NULL DEFAULT 'Distributor'
        )");

        ensure_settings_table_columns($pdo);

        $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        $settings = $stmt ? $stmt->fetch() : false;

        if ($settings) {
            return [
                'name' => $settings['company_name'],
                'gstin' => $settings['gstin'],
                'phone' => $settings['phone'],
                'address' => $settings['address'],
                'logoUrl' => $settings['logo_url'],
                'tally_ip' => $settings['tally_ip'],
                'tally_port' => $settings['tally_port'],
                'tally_company' => $settings['tally_company'],
                'pricing_labels' => [
                    1 => trim((string)($settings['pricing_label_1'] ?: 'Retail')),
                    2 => trim((string)($settings['pricing_label_2'] ?: 'Bulk')),
                    3 => trim((string)($settings['pricing_label_3'] ?: 'Wholesale')),
                    4 => trim((string)($settings['pricing_label_4'] ?: 'Distributor')),
                ]
            ];
        } else {
            // Seed default data if table is empty
            $pdo->exec("INSERT INTO settings (id, company_name, gstin, phone, address, tally_ip, tally_port, tally_company, pricing_label_1, pricing_label_2, pricing_label_3, pricing_label_4)
                        VALUES (1, 'Timber Inc.', '29AAAAA0000A1Z5', '9988776655', '123 Industrial Area, Bangalore, 560001', '192.168.1.100', '9000', 'Natural Plylam (23-24)', 'Retail', 'Bulk', 'Wholesale', 'Distributor')");
        }
    } catch (PDOException $e) {
        // Fallback if DB is not ready
    }

    return [
        'name' => 'Timber Inc.',
        'gstin' => '29AAAAA0000A1Z5',
        'phone' => '9988776655',
        'address' => '123 Industrial Area, Bangalore, 560001',
        'logoUrl' => '',
        'tally_ip' => '192.168.1.100',
        'tally_port' => '9000',
        'tally_company' => 'Natural Plylam (23-24)',
        'pricing_labels' => get_default_pricing_labels(),
    ];
}

function ensure_tally_sync_logs_table($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tally_sync_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(50) NOT NULL,
        description TEXT NOT NULL,
        timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
}

function add_tally_sync_log($pdo, $type, $description) {
    ensure_tally_sync_logs_table($pdo);

    $stmt = $pdo->prepare("INSERT INTO tally_sync_logs (type, description) VALUES (?, ?)");
    $stmt->execute([$type, $description]);
}

function get_tally_sync_logs($pdo, $limit = 20) {
    ensure_tally_sync_logs_table($pdo);

    $limit = (int)$limit;
    if ($limit < 1) {
        $limit = 20;
    }

    $stmt = $pdo->query("SELECT type, description, timestamp FROM tally_sync_logs ORDER BY timestamp DESC, id DESC LIMIT {$limit}");
    return $stmt ? $stmt->fetchAll() : [];
}

function ensure_notifications_schema($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(50) NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(100) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_active TINYINT(1) NOT NULL DEFAULT 1
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS notification_user_status (
        user_id INT NOT NULL,
        notification_id INT NOT NULL,
        seen TINYINT(1) NOT NULL DEFAULT 0,
        cleared TINYINT(1) NOT NULL DEFAULT 0,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, notification_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE
    )");
}

function seed_default_notifications($pdo) {
    ensure_notifications_schema($pdo);

    $count = (int)$pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO notifications (type, message, link, created_at) VALUES (?, ?, ?, ?)');
    $stmt->execute(['new_order', 'New order ORD-26004 from Elegant Interiors.', 'orders', '2026-08-02 11:30:00']);
    $stmt->execute(['low_stock', 'Stock for "12mm Commercial Plywood" is low (8 units).', 'products', '2026-08-02 09:00:00']);
    $stmt->execute(['new_customer', 'New customer "Elegant Interiors" requires approval.', 'customers', '2026-08-01 16:45:00']);
}

function get_notifications($pdo) {
    ensure_notifications_schema($pdo);
    seed_default_notifications($pdo);

    $user_id = (int)($_SESSION['user']['id'] ?? 0);
    if ($user_id <= 0) {
        return [];
    }

    $sql = "SELECT n.id, n.type, n.message, n.link, n.created_at AS timestamp,
                   COALESCE(nus.seen, 0) AS seen
            FROM notifications n
            LEFT JOIN notification_user_status nus
              ON nus.notification_id = n.id AND nus.user_id = ?
            WHERE n.is_active = 1 AND COALESCE(nus.cleared, 0) = 0
            ORDER BY n.created_at DESC, n.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function clear_notifications_for_user($pdo, int $user_id): void {
    ensure_notifications_schema($pdo);

    $stmt = $pdo->prepare('SELECT id FROM notifications WHERE is_active = 1');
    $stmt->execute();
    $notification_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($notification_ids)) {
        return;
    }

    $upsert = $pdo->prepare('INSERT INTO notification_user_status (user_id, notification_id, seen, cleared) VALUES (?, ?, 1, 1)
        ON DUPLICATE KEY UPDATE seen = VALUES(seen), cleared = VALUES(cleared)');

    foreach ($notification_ids as $notification_id) {
        $upsert->execute([$user_id, (int)$notification_id]);
    }
}

function get_dashboard_stats($pdo) {
    $stmt_pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Created', 'Approved')");
    $pending_orders = $stmt_pending_orders->fetchColumn() ?: 0;

    $stmt_new_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Created'");
    $new_orders = $stmt_new_orders->fetchColumn() ?: 0;

    $stmt_stock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0 AND stock < reorderLevel");
    $low_stock = $stmt_stock->fetchColumn() ?: 0;

    $stmt_approvals = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'Pending Approval'");
    $pending_approvals = $stmt_approvals->fetchColumn() ?: 0;

    return [
        'pendingOrders' => $pending_orders,
        'newOrders' => $new_orders,
        'lowStockItems' => $low_stock,
        'pendingApprovals' => $pending_approvals,
    ];
}

function get_recent_orders($pdo, $limit = 5) {
    $stmt = $pdo->prepare("SELECT * FROM orders ORDER BY order_date DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function get_recent_dispatched_orders($pdo, $limit = 5) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE status = 'Dispatched' ORDER BY order_date DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function get_monthly_sales_for_year($pdo, $year) {
    $stmt = $pdo->prepare("
        SELECT 
            MONTH(order_date) as month_num, 
            SUM(amount) as sales 
        FROM orders 
        WHERE YEAR(order_date) = ? AND status = 'Completed'
        GROUP BY MONTH(order_date)
        ORDER BY MONTH(order_date)
    ");
    $stmt->execute([$year]);
    $results = $stmt->fetchAll();

    // Initialize all months to 0
    $months = array_fill(1, 12, 0);

    foreach ($results as $row) {
        $months[(int)$row['month_num']] = (float)$row['sales'];
    }

    $sales_data = [];
    foreach ($months as $month_num => $sales) {
        $sales_data[] = [
            'month' => date('M', mktime(0, 0, 0, $month_num, 10)), // 'Jan', 'Feb', etc.
            'sales' => $sales
        ];
    }
    
    return $sales_data;
}

function get_sales_overview_year($pdo) {
    $current_year = (int)date('Y');

    // Prefer current year when there is completed sales data.
    $stmt_current = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'Completed' AND YEAR(order_date) = ?");
    $stmt_current->execute([$current_year]);
    if ((int)$stmt_current->fetchColumn() > 0) {
        return $current_year;
    }

    // Otherwise show the latest year that has completed sales.
    $latest_completed_year = (int)$pdo->query("SELECT MAX(YEAR(order_date)) FROM orders WHERE status = 'Completed'")->fetchColumn();
    if ($latest_completed_year > 0) {
        return $latest_completed_year;
    }

    // Fallback to latest available order year, then current year.
    $latest_order_year = (int)$pdo->query("SELECT MAX(YEAR(order_date)) FROM orders")->fetchColumn();
    return $latest_order_year > 0 ? $latest_order_year : $current_year;
}

function get_customers_with_filter($pdo, $filter = 'all', $search = '') {
    $sql = "SELECT * FROM customers";
    $where = [];
    $params = [];

    switch ($filter) {
        case 'dealers':
            $where[] = "type = 'Dealer'";
            break;
        case 'retailers':
            $where[] = "type = 'Retailer'";
            break;
        case 'overdue':
            $where[] = "outstandingBalance > 0";
            break;
    }

    if (!empty($search)) {
        $where[] = "(name LIKE ? OR contactPerson LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    
    $sql .= " ORDER BY name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_all_products($pdo, $search = '') {
    ensure_product_media_schema($pdo);

    $sql = "SELECT p.*, c.name as categoryName FROM products p LEFT JOIN categories c ON p.category_id = c.id";
    $params = [];
    if (!empty($search)) {
        $sql .= " WHERE p.name LIKE ?";
        $params[] = '%' . $search . '%';
    }
    $sql .= " ORDER BY p.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    foreach ($products as &$product) {
        $product['primary_image_path'] = (string)($product['primary_image_path'] ?? '');
        $product['images'] = get_product_images($pdo, $product['id']);
    }
    unset($product);

    return $products;
}

function get_all_categories($pdo) {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    return $stmt->fetchAll();
}

function get_all_users($pdo) {
    $stmt = $pdo->query("SELECT * FROM users WHERE role != 'Customer' AND role != 'Sub-user' ORDER BY name ASC");
    return $stmt->fetchAll();
}

function get_user_by_id($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function get_user_activity($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM activity_logs WHERE user_id = ? ORDER BY timestamp DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}


function get_orders_with_filters($pdo, $current_user, $filters) {
    $sql = "SELECT * FROM orders";
    $where = [];
    $params = [];

    // Role-based filtering
    if ($current_user['role'] == 'Sales Person') {
        $where[] = "sales_person_id = ?";
        $params[] = $current_user['id'];
    }

    // Status filter
    if (!empty($filters['status']) && $filters['status'] !== 'All') {
        $where[] = "status = ?";
        $params[] = $filters['status'];
    }

    // Search term filter
    if (!empty($filters['search'])) {
        $where[] = "(id LIKE ? OR customerName LIKE ?)";
        $params[] = '%' . $filters['search'] . '%';
        $params[] = '%' . $filters['search'] . '%';
    }
    
    // Date range filter
    if (!empty($filters['date_from'])) {
        $where[] = "DATE(order_date) >= ?";
        $params[] = $filters['date_from'];
    }
    if (!empty($filters['date_to'])) {
        $where[] = "DATE(order_date) <= ?";
        $params[] = $filters['date_to'];
    }

    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    
    // Sorting
    $sort_key = $filters['sort_key'] ?? 'order_date';
    $sort_dir = $filters['sort_dir'] ?? 'desc';
    $sql .= " ORDER BY $sort_key $sort_dir";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_order_details($pdo, $order_id) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if ($order) {
        $stmt_items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt_items->execute([$order_id]);
        $order['items'] = $stmt_items->fetchAll();
    }
    return $order;
}

function get_customer_by_name($pdo, $name) {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE name = ?");
    $stmt->execute([$name]);
    return $stmt->fetch();
}


function ensure_order_images_table($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id VARCHAR(50) NOT NULL,
        uploaded_by INT NULL,
        image_path VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
    )");
}

function ensure_customer_images_table($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        uploaded_by INT NULL,
        image_path VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
        FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
    )");
}

function detect_image_extension(array $file): string {
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($file['tmp_name']);
    } elseif (function_exists('mime_content_type')) {
        $mime = (string)mime_content_type($file['tmp_name']);
    }

    if ($mime !== '' && isset($allowed[$mime])) {
        return $allowed[$mime];
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $imageMime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
    if ($imageMime !== '' && isset($allowed[$imageMime])) {
        return $allowed[$imageMime];
    }

    $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return $extension === 'jpeg' ? 'jpg' : $extension;
    }

    throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');
}

function store_uploaded_image(array $file, string $folder): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Image size must be less than 5MB.');
    }

    $extension = detect_image_extension($file);

    $target_dir = __DIR__ . '/../uploads/' . trim($folder, '/');
    if (!is_dir($target_dir) && !mkdir($target_dir, 0775, true) && !is_dir($target_dir)) {
        throw new RuntimeException('Unable to create upload directory.');
    }

    $filename = uniqid('img_', true) . '.' . $extension;
    $target_path = $target_dir . '/' . $filename;

    $saved = move_uploaded_file($file['tmp_name'], $target_path);
    if (!$saved) {
        $saved = @rename($file['tmp_name'], $target_path) || @copy($file['tmp_name'], $target_path);
    }

    if (!$saved) {
        throw new RuntimeException('Failed to save uploaded image.');
    }

    return 'uploads/' . trim($folder, '/') . '/' . $filename;
}

function add_order_image($pdo, string $order_id, int $uploaded_by, array $file): string {
    ensure_order_images_table($pdo);
    $image_path = store_uploaded_image($file, 'order-images');

    $stmt = $pdo->prepare('INSERT INTO order_images (order_id, uploaded_by, image_path) VALUES (?, ?, ?)');
    $stmt->execute([$order_id, $uploaded_by, $image_path]);

    return $image_path;
}

function get_order_images($pdo, string $order_id): array {
    ensure_order_images_table($pdo);
    $stmt = $pdo->prepare('SELECT oi.id, oi.image_path, oi.created_at, u.name AS uploaded_by_name FROM order_images oi LEFT JOIN users u ON u.id = oi.uploaded_by WHERE oi.order_id = ? ORDER BY oi.created_at DESC, oi.id DESC');
    $stmt->execute([$order_id]);
    return $stmt->fetchAll();
}

function add_customer_image($pdo, int $customer_id, int $uploaded_by, array $file): string {
    ensure_customer_images_table($pdo);
    $image_path = store_uploaded_image($file, 'customer-images');

    $stmt = $pdo->prepare('INSERT INTO customer_images (customer_id, uploaded_by, image_path) VALUES (?, ?, ?)');
    $stmt->execute([$customer_id, $uploaded_by, $image_path]);

    return $image_path;
}

function get_customer_images($pdo, int $customer_id): array {
    ensure_customer_images_table($pdo);
    $stmt = $pdo->prepare('SELECT ci.id, ci.image_path, ci.created_at, u.name AS uploaded_by_name FROM customer_images ci LEFT JOIN users u ON u.id = ci.uploaded_by WHERE ci.customer_id = ? ORDER BY ci.created_at DESC, ci.id DESC');
    $stmt->execute([$customer_id]);
    return $stmt->fetchAll();
}


function ensure_product_media_schema($pdo) {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM products LIKE 'primary_image_path'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE products ADD COLUMN primary_image_path VARCHAR(255) NULL DEFAULT NULL AFTER reorderLevel");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id VARCHAR(50) NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");
}

function set_product_primary_image($pdo, string $product_id, ?array $file): string {
    ensure_product_media_schema($pdo);

    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    $image_path = store_uploaded_image($file, 'product-images');
    $stmt = $pdo->prepare('UPDATE products SET primary_image_path = ? WHERE id = ?');
    $stmt->execute([$image_path, $product_id]);

    return $image_path;
}

function add_product_gallery_images($pdo, string $product_id, ?array $files): array {
    ensure_product_media_schema($pdo);
    if (!$files || !isset($files['name']) || !is_array($files['name'])) {
        return [];
    }

    $saved = [];
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $single = [
            'name' => $files['name'][$i] ?? '',
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$i] ?? 0,
        ];

        $image_path = store_uploaded_image($single, 'product-images');
        $stmt = $pdo->prepare('INSERT INTO product_images (product_id, image_path) VALUES (?, ?)');
        $stmt->execute([$product_id, $image_path]);
        $saved[] = $image_path;
    }

    return $saved;
}

function get_product_images($pdo, string $product_id): array {
    ensure_product_media_schema($pdo);
    $stmt = $pdo->prepare('SELECT id, image_path, created_at FROM product_images WHERE product_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$product_id]);
    return $stmt->fetchAll();
}

?>
