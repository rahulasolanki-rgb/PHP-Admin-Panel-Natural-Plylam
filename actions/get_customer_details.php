<?php
session_start();
require_once '../config/base_path.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    http_response_code(403); exit;
}

$customer_id = $_GET['id'] ?? null;
if (!$customer_id) {
    http_response_code(400); exit;
}

$pdo = pdo_connect_mysql();
$current_user = $_SESSION['user'];

// Get Customer Details
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

// Get Recent Orders
$stmt_orders = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC LIMIT 5");
$stmt_orders->execute([$customer_id]);
$orders = $stmt_orders->fetchAll();

// Get Notes
$stmt_notes = $pdo->prepare("SELECT cn.*, u.name as salesPersonName FROM customer_notes cn JOIN users u ON cn.user_id = u.id WHERE cn.customer_id = ? ORDER BY cn.created_at DESC");
$stmt_notes->execute([$customer_id]);
$notes = $stmt_notes->fetchAll();
$images = get_customer_images($pdo, (int)$customer_id);

$can_edit = in_array($current_user['role'], ['Manager', 'Super Admin']);
?>

<div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
    <h3 class="text-lg font-bold dark:text-gray-100">Partner Details</h3>
    <button type="button" title="Close" onclick="closeCustomerDetailModal()" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
</div>
<div class="p-6 overflow-y-auto">
    <div class="mb-6">
        <p class="font-bold text-xl text-gray-900 dark:text-gray-100"><?= htmlspecialchars($customer['name']) ?></p>
        <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($customer['contactPerson']) ?></p>
        <div class="mt-2 text-sm text-gray-700 dark:text-gray-300">
            <p><?= htmlspecialchars($customer['email']) ?> | <?= htmlspecialchars($customer['phone']) ?></p>
            <p><?= htmlspecialchars($customer['address']) ?></p>
        </div>
    </div>

    <div class="mb-6">
        <h4 class="font-bold text-md text-gray-800 mb-2 dark:text-gray-200">Uploaded Images / Logos</h4>
        <?php if (!empty($images)): ?>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <?php foreach($images as $image): ?>
                    <a href="<?= BASE_PATH ?>/<?= htmlspecialchars($image['image_path']) ?>" target="_blank" rel="noopener noreferrer" class="group block rounded-lg border border-gray-200 overflow-hidden dark:border-gray-700">
                        <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($image['image_path']) ?>" alt="Customer image" class="h-24 w-full object-cover bg-gray-100 dark:bg-gray-700">
                        <div class="px-2 py-1 text-[11px] text-gray-500 dark:text-gray-400 truncate">
                            <?= htmlspecialchars($image['uploaded_by_name'] ?? 'Uploaded image') ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No images uploaded yet.</p>
        <?php endif; ?>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <h4 class="font-bold text-md text-gray-800 mb-2 dark:text-gray-200">Recent Orders</h4>
            <ul class="space-y-3">
                <?php foreach($orders as $order): ?>
                <li class="flex justify-between items-center">
                    <div>
                        <p class="text-sm font-medium text-primary"><?= htmlspecialchars($order['id']) ?></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400"><?= date('d M, Y', strtotime($order['order_date'])) ?></p>
                    </div>
                    <span class="text-xs font-semibold px-2 py-1 rounded-full <?= get_order_status_class($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span>
                </li>
                <?php endforeach; ?>
                <?php if(empty($orders)): ?><p class="text-sm text-gray-500 dark:text-gray-400">No recent orders found.</p><?php endif; ?>
            </ul>
        </div>
        <div>
            <h4 class="font-bold text-md text-gray-800 mb-2 dark:text-gray-200">Sales Notes</h4>
            <ul class="space-y-3 max-h-48 overflow-y-auto pr-2">
                 <?php foreach($notes as $note): ?>
                 <li class="bg-gray-50 p-2 rounded-lg dark:bg-gray-700/50">
                    <p class="text-sm text-gray-700 dark:text-gray-300">"<?= htmlspecialchars($note['note']) ?>"</p>
                    <p class="text-xs text-gray-500 mt-1 dark:text-gray-400">- <?= htmlspecialchars($note['salesPersonName']) ?> on <?= date('d M, Y', strtotime($note['created_at'])) ?></p>
                 </li>
                 <?php endforeach; ?>
                 <?php if(empty($notes)): ?><p class="text-sm text-gray-500 dark:text-gray-400">No notes for this partner.</p><?php endif; ?>
            </ul>
             <?php if($can_edit): ?>
            <form action="<?= BASE_PATH ?>/actions/add_customer_note.php" method="POST" class="mt-4">
                <input type="hidden" name="customer_id" value="<?= $customer_id ?>">
                <textarea name="note" rows="2" class="form-textarea w-full border-gray-300 rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="Add a new note..."></textarea>
                <button type="submit" class="mt-2 w-full px-3 py-1.5 text-xs font-bold text-white bg-primary rounded-lg hover:opacity-90">Add Note</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if($can_edit): ?>
<div class="p-4 bg-gray-50 border-t flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
    <button onclick='openEditModal(<?= json_encode($customer) ?>)' class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">Edit Partner</button>
</div>
<?php endif; ?>