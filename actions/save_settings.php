<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = pdo_connect_mysql();
    $type = $_POST['type'] ?? '';
    
    try {
        if ($type === 'general') {
            $name = $_POST['company_name'] ?? '';
            $gstin = $_POST['gstin'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $address = $_POST['address'] ?? '';
            
            $stmt = $pdo->prepare("UPDATE settings SET company_name = ?, gstin = ?, phone = ?, address = ? WHERE id = 1");
            $stmt->execute([$name, $gstin, $phone, $address]);
        } elseif ($type === 'tally') {
            $ip = $_POST['tally_ip'] ?? '';
            $port = $_POST['tally_port'] ?? '';
            $company = $_POST['tally_company'] ?? '';
            
            $stmt = $pdo->prepare("UPDATE settings SET tally_ip = ?, tally_port = ?, tally_company = ? WHERE id = 1");
            $stmt->execute([$ip, $port, $company]);
        }

        $_SESSION['settings_message'] = [
            'type' => 'success',
            'text' => ($type === 'tally' ? 'Tally configuration' : 'Company information') . ' updated successfully.'
        ];
    } catch (PDOException $e) {
        $_SESSION['settings_message'] = [
            'type' => 'error',
            'text' => 'Database error: ' . $e->getMessage()
        ];
    }
}

header('Location: ../index.php?page=settings');
exit;
