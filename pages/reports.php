<?php
// Sales Report Data
$sales_data = [
    ['month' => 'Jan', 'sales' => 65], ['month' => 'Feb', 'sales' => 59],
    ['month' => 'Mar', 'sales' => 80], ['month' => 'Apr', 'sales' => 81],
    ['month' => 'May', 'sales' => 56], ['month' => 'Jun', 'sales' => 55],
    ['month' => 'Jul', 'sales' => 40],
];
$max_sales = max(array_column($sales_data, 'sales')) ?: 1;

// Product Movement Data
$stmt_prod = $pdo->query("SELECT productName, SUM(quantity) as unitsSold FROM order_items GROUP BY productName ORDER BY unitsSold DESC LIMIT 10");
$product_movement = $stmt_prod->fetchAll();

// Outstanding Payments Data
$stmt_out = $pdo->query("SELECT i.id, i.due_date, i.grand_total, c.name as customerName FROM invoices i JOIN customers c ON i.customer_id = c.id WHERE i.status IN ('Due', 'Overdue') ORDER BY i.due_date ASC");
$outstanding = $stmt_out->fetchAll();

?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Sales Report -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
      <h2 class="text-xl font-bold text-gray-800 mb-4 dark:text-gray-200">Sales Overview</h2>
      <div class="flex items-end h-64 space-x-2 sm:space-x-4">
        <?php foreach($sales_data as $data): ?>
          <div class="flex-1 flex flex-col items-center justify-end">
             <div class="w-full bg-primary hover:opacity-90 transition-all rounded-t-md" style="height: <?= ($data['sales'] / $max_sales) * 100 ?>%;"></div>
             <span class="text-xs text-gray-500 mt-2 dark:text-gray-400"><?= $data['month'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    
    <!-- Other Reports Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Product Movement -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
            <h2 class="text-xl font-bold text-gray-800 mb-4 dark:text-gray-200">Top Selling Products</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700/50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Product</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Units Sold</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                    <?php foreach($product_movement as $prod): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200"><?= htmlspecialchars($prod['productName']) ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600 font-semibold text-right dark:text-gray-300"><?= $prod['unitsSold'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Outstanding Payments -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
             <h2 class="text-xl font-bold text-gray-800 mb-4 dark:text-gray-200">Outstanding Payments</h2>
             <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700/50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Customer</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Amount Due</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                    <?php foreach($outstanding as $item): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200">
                                <?= htmlspecialchars($item['customerName']) ?><br>
                                <span class="text-xs text-red-600 dark:text-red-400">Due: <?= date('d M, Y', strtotime($item['due_date'])) ?></span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-800 font-semibold text-right dark:text-gray-200">₹<?= number_format($item['grand_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>