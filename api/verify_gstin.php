<?php
header('Content-Type: application/json');

$gstin = $_GET['gstin'] ?? '';

// Basic validation
if (!preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z]{1}[A-Z\d]{1}Z[A-Z\d]{1}$/', $gstin)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid GSTIN format.']);
    exit;
}

// Simulate network delay
usleep(1500000); // 1.5 seconds

// Mock response
$response = [
    'name' => 'Mock Legal Business Name Pvt Ltd',
    'address' => '123 Mock Address, Mock City, Mock State - 110011'
];

echo json_encode($response);
?>
