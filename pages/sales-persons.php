<?php
$stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.phone, u.status,
    (SELECT COUNT(*) FROM orders o WHERE o.sales_person_id = u.id) as assignedOrders,
    (SELECT SUM(o.amount) FROM orders o WHERE o.sales_person_id = u.id AND o.status = 'Completed') as totalSales
    FROM users u WHERE u.role = 'Sales Person'");
$stmt->execute();
$sales_persons = $stmt->fetchAll();
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="space-y-4">
        <?php foreach($sales_persons as $person): ?>
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between">
                    <div>
                        <p class="font-bold text-lg text-gray-900 dark:text-gray-100"><?= htmlspecialchars($person['name']) ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($person['email']) ?></p>
                    </div>
                     <span class="mt-2 sm:mt-0 text-xs font-semibold px-2 py-1 rounded-full <?= $person['status'] === 'Active' ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300' ?>">
                        <?= htmlspecialchars($person['status']) ?>
                    </span>
                </div>
                <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-4 text-center">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Sales</p>
                        <p class="text-xl font-bold text-gray-800 dark:text-gray-200">₹<?= number_format($person['totalSales'] ?? 0) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Assigned Orders</p>
                        <p class="text-xl font-bold text-gray-800 dark:text-gray-200"><?= $person['assignedOrders'] ?></p>
                    </div>
                     <div class="col-span-2 sm:col-span-1 mt-2 sm:mt-0 sm:text-right">
                         <a href="<?= BASE_PATH ?>/index.php?page=orders&sales_person_id=<?= $person['id'] ?>" class="px-4 py-2 text-sm font-medium bg-primary text-white rounded-lg hover:opacity-90">View Orders</a>
                     </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>