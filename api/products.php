<?php
require_once 'auth_middleware.php';
header('Content-Type: application/json');

$user = authenticate_request();
$pdo = pdo_connect_mysql();

try {
    $stmt = $pdo->query("SELECT * FROM products WHERE status = 'Active'");
    $products = $stmt->fetchAll();
    
    // Customize output based on user role
    $output = [];
    foreach ($products as $product) {
        $p_data = [
            'id' => $product['id'],
            'name' => $product['name'],
            'category' => $product['category'],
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
    
    echo json_encode($output);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch products.']);
}
?>
