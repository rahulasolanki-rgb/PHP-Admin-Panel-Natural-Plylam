<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    http_response_code(403);
    exit;
}

$user_id = $_GET['id'] ?? null;
if (!$user_id) {
    http_response_code(400);
    exit;
}

$pdo = pdo_connect_mysql();
$user = get_user_by_id($pdo, $user_id);
$activities = get_user_activity($pdo, $user_id);
?>

<div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
    <h3 class="text-lg font-bold dark:text-gray-100">User Details</h3>
    <button type="button" title="Close" onclick="closeDetailModal()" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
</div>
<div class="p-6 overflow-y-auto">
    <div class="mb-6">
        <p class="font-bold text-xl text-gray-900 dark:text-gray-100"><?= htmlspecialchars($user['name']) ?></p>
        <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($user['role']) ?></p>
        <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Email: <?= htmlspecialchars($user['email']) ?></p>
        <p class="text-sm text-gray-700 dark:text-gray-300">Phone: <?= htmlspecialchars($user['phone']) ?></p>
    </div>
    <div>
        <h4 class="font-bold text-md text-gray-800 mb-2 dark:text-gray-200">Recent Activity</h4>
        <ul class="space-y-3">
            <?php foreach($activities as $activity): ?>
            <li>
                <p class="text-sm font-medium text-gray-800 dark:text-gray-200"><?= htmlspecialchars($activity['action']) ?></p>
                <p class="text-sm text-gray-600 dark:text-gray-400"><?= htmlspecialchars($activity['description']) ?></p>
                <p class="text-xs text-gray-400"><?= date('M d, Y, h:i A', strtotime($activity['timestamp'])) ?></p>
            </li>
            <?php endforeach; ?>
             <?php if(empty($activities)): ?>
                <p class="text-sm text-gray-500 dark:text-gray-400">No recent activity found.</p>
             <?php endif; ?>
        </ul>
    </div>
</div>