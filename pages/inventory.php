<?php
$stmt = $pdo->query("SELECT i.*, p.name as productName, u.name as userName FROM inventory_logs i JOIN products p ON i.product_id = p.id JOIN users u ON i.adjusted_by = u.id ORDER BY i.timestamp DESC");
$logs = $stmt->fetchAll();
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
        <div class="flow-root">
            <ul role="list" class="-mb-8 p-6">
            <?php foreach($logs as $log): ?>
                <li>
                    <div class="relative pb-8">
                        <?php if ($log !== end($logs)): ?><span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200 dark:bg-gray-700" aria-hidden="true"></span><?php endif; ?>
                        <div class="relative flex space-x-3">
                            <div>
                                <span class="h-8 w-8 rounded-full flex items-center justify-center ring-8 ring-white dark:ring-gray-800 <?= $log['change'] > 0 ? 'bg-green-500' : 'bg-red-500' ?>">
                                    <span class="material-symbols-outlined text-white text-lg"><?= $log['change'] > 0 ? 'add' : 'remove' ?></span>
                                </span>
                            </div>
                            <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                       <span class="font-medium text-gray-900 dark:text-gray-100"><?= htmlspecialchars($log['userName']) ?></span> 
                                       adjusted stock for <span class="font-medium text-gray-900 dark:text-gray-100"><?= htmlspecialchars($log['productName']) ?></span>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1 italic dark:text-gray-400">Reason: "<?= htmlspecialchars($log['reason']) ?>"</p>
                                </div>
                                <div class="text-right text-sm whitespace-nowrap text-gray-500 dark:text-gray-400">
                                    <time datetime="<?= $log['timestamp'] ?>"><?= date('M d, Y', strtotime($log['timestamp'])) ?></time>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>