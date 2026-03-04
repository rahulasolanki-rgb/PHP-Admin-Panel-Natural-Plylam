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
      case 'Approved': case 'Accepted': return 'bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300';
      case 'Invoiced': return 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300';
      case 'Created': return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300';
      case 'Cancelled': return 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300';
      default: return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300';
    }
}

// --- Data Fetching Functions ---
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
            tally_company VARCHAR(255)
        )");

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
                'tally_company' => $settings['tally_company']
            ];
        } else {
            // Seed default data if table is empty
            $pdo->exec("INSERT INTO settings (id, company_name, gstin, phone, address, tally_ip, tally_port, tally_company)
                        VALUES (1, 'Timber Inc.', '29AAAAA0000A1Z5', '9988776655', '123 Industrial Area, Bangalore, 560001', '192.168.1.100', '9000', 'Natural Plylam (23-24)')");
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
        'tally_company' => 'Natural Plylam (23-24)'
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

function get_notifications($pdo) {
    // This is a mocked implementation. A real one would query a notifications table.
    return [
        ['id' => 1, 'type' => 'new_order', 'message' => 'New order ORD-26004 from Elegant Interiors.', 'timestamp' => '2026-08-02 11:30:00', 'seen' => false, 'link' => 'orders'],
        ['id' => 2, 'type' => 'low_stock', 'message' => 'Stock for "12mm Commercial Plywood" is low (8 units).', 'timestamp' => '2026-08-02 09:00:00', 'seen' => false, 'link' => 'products'],
        ['id' => 3, 'type' => 'new_customer', 'message' => 'New customer "Elegant Interiors" requires approval.', 'timestamp' => '2026-08-01 16:45:00', 'seen' => true, 'link' => 'customers'],
    ];
}

function get_dashboard_stats($pdo) {
    $stmt_sales = $pdo->query("SELECT SUM(amount) as total FROM orders WHERE status = 'Completed'");
    $total_sales = $stmt_sales->fetchColumn() ?: 0;

    $stmt_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Created', 'Accepted')");
    $new_orders = $stmt_orders->fetchColumn() ?: 0;
    
    $stmt_stock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0 AND stock < reorderLevel");
    $low_stock = $stmt_stock->fetchColumn() ?: 0;
    
    $stmt_approvals = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'Pending Approval'");
    $pending_approvals = $stmt_approvals->fetchColumn() ?: 0;

    return [
        'totalSales' => $total_sales,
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
    $sql = "SELECT p.*, c.name as categoryName FROM products p LEFT JOIN categories c ON p.category_id = c.id";
    $params = [];
    if (!empty($search)) {
        $sql .= " WHERE p.name LIKE ?";
        $params[] = '%' . $search . '%';
    }
    $sql .= " ORDER BY p.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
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
?>
