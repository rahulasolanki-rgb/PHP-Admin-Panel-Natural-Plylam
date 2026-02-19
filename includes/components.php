<?php

function render_customer_card($customer, $can_approve) {
    $status_color = $customer['status'] === 'Approved' ? 'text-green-600 bg-green-100 dark:text-green-300 dark:bg-green-900/50' : 'text-amber-600 bg-amber-100 dark:text-amber-300 dark:bg-amber-900/50';
?>
<div class="bg-white p-4 rounded-xl border border-gray-200 mb-3 dark:bg-gray-800 dark:border-gray-700">
    <div class="flex items-start justify-between">
        <div>
            <p class="font-bold text-gray-800 dark:text-gray-200"><?= htmlspecialchars($customer['name']) ?></p>
            <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($customer['contactPerson']) ?></p>
        </div>
        <span class="text-xs font-semibold px-2 py-1 rounded-full <?= $status_color ?>"><?= htmlspecialchars($customer['status']) ?></span>
    </div>
    <div class="mt-4 flex justify-between items-center text-sm text-gray-600 dark:text-gray-400">
        <div>
            <p><span class="font-medium dark:text-gray-300">Balance:</span> ₹<?= number_format($customer['outstandingBalance']) ?></p>
            <p><span class="font-medium dark:text-gray-300">Type:</span> <?= htmlspecialchars($customer['type']) ?></p>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($customer['status'] === 'Pending Approval' && $can_approve): ?>
                <a href="<?= BASE_PATH ?>/actions/approve_customer.php?id=<?= $customer['id'] ?>" class="px-3 py-1.5 text-xs font-bold text-white bg-green-500 rounded-lg hover:bg-green-600">Approve</a>
            <?php endif; ?>
            <button onclick="openCustomerDetailModal(<?= $customer['id'] ?>)" class="px-3 py-1.5 text-xs font-semibold text-gray-700 bg-gray-100 border border-gray-200 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-600">View</button>
        </div>
    </div>
</div>
<?php
}

?>