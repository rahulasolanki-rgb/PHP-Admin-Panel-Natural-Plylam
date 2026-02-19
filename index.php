<?php
session_start();
require_once 'config/base_path.php';

// If the user is not logged in, redirect to the login page
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$pdo = pdo_connect_mysql();
$current_user = $_SESSION['user'];

// Define the current page. Default to 'dashboard'.
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Validate that the requested page exists and the user has permission
$allowed_pages = get_allowed_views($current_user['role']);
if (!in_array($page, $allowed_pages)) {
    // If user tries to access a forbidden page, redirect to their default page
    $page = $allowed_pages[0] ?? 'dashboard';
    header('Location: index.php?page=' . $page);
    exit;
}

$page_path = 'pages/' . $page . '.php';
if (!file_exists($page_path)) {
    // Fallback to dashboard if file doesn't exist
    $page_path = 'pages/dashboard.php';
}

// Fetch company info for the header/sidebar
$company_info = get_company_info($pdo);

// Fetch notifications
$notifications = get_notifications($pdo);
$unseen_notifications_count = count(array_filter($notifications, fn($n) => !$n['seen']));

// Include the main layout
include 'includes/header.php';
?>

<div class="relative min-h-screen">
    <?php include 'includes/sidebar.php'; ?>

    <!-- Backdrop -->
    <div id="backdrop" class="fixed inset-0 z-30 bg-black/40 backdrop-blur-sm hidden"></div>

    <div class="transition-all duration-300 ease-in-out lg:ml-72" id="main-content">
        <?php include 'includes/topbar.php'; ?>

        <!-- Main content -->
        <main class="pb-24 lg:pb-8">
            <?php include $page_path; ?>
        </main>
    </div>

    <!-- Notifications Panel -->
    <div id="notifications-panel-container" class="hidden">
        <?php include 'includes/notifications_panel.php'; ?>
    </div>


    <?php include 'includes/bottom_nav.php'; ?>
</div>

<?php
include 'includes/footer.php';
?>