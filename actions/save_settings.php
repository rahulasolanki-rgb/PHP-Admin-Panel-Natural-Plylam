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
        // Ensure settings row and schema exist before updates.
        get_company_info($pdo);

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
        } elseif ($type === 'pricing_labels') {
            $default_labels = get_default_pricing_labels();
            $label_1 = trim($_POST['pricing_label_1'] ?? '') ?: $default_labels[1];
            $label_2 = trim($_POST['pricing_label_2'] ?? '') ?: $default_labels[2];
            $label_3 = trim($_POST['pricing_label_3'] ?? '') ?: $default_labels[3];
            $label_4 = trim($_POST['pricing_label_4'] ?? '') ?: $default_labels[4];

            $stmt = $pdo->prepare("UPDATE settings SET pricing_label_1 = ?, pricing_label_2 = ?, pricing_label_3 = ?, pricing_label_4 = ? WHERE id = 1");
            $stmt->execute([$label_1, $label_2, $label_3, $label_4]);
        }

        $updated_section = 'Company information';
        if ($type === 'tally') {
            $updated_section = 'Tally configuration';
        } elseif ($type === 'pricing_labels') {
            $updated_section = 'Pricing labels';
        }

        $_SESSION['settings_message'] = [
            'type' => 'success',
            'text' => $updated_section . ' updated successfully.'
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
