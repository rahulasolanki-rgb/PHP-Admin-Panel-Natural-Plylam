<?php
$stats = get_dashboard_stats($pdo);
$recent_orders = get_recent_orders($pdo);
$dispatched_orders = get_recent_dispatched_orders($pdo);

function get_order_status_class_dashboard($status) {
    switch ($status) {
      case 'Completed': return 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300';
      case 'Dispatched': return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
      case 'Approved': return 'bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-300';
      case 'Created': return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300';
      case 'Cancelled': return 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300';
      default: return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300';
    }
}
?>

<div class="p-2 sm:p-4">
  <!-- Stats Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <a href="<?= BASE_PATH ?>/index.php?page=orders" class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark-surface dark:border-slate-700 hover:border-blue-300 dark:hover:border-blue-500 transition-colors">
      <div class="h-12 w-12 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center"><span class="material-symbols-outlined text-blue-500">pending_actions</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Pending Orders</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100"><?= $stats['pendingOrders'] ?></p>
        <p class="text-xs text-blue-600 dark:text-blue-300">Click to view orders</p>
      </div>
    </a>
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark-surface dark:border-slate-700">
      <div class="h-12 w-12 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center"><span class="material-symbols-outlined text-emerald-500">add_shopping_cart</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">New Orders</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100"><?= $stats['newOrders'] ?></p>
      </div>
    </div>
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark-surface dark:border-slate-700">
      <div class="h-12 w-12 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center"><span class="material-symbols-outlined text-amber-500">inventory_2</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Low Stock</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100"><?= $stats['lowStockItems'] ?></p>
      </div>
    </div>
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark-surface dark:border-slate-700">
      <div class="h-12 w-12 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center"><span class="material-symbols-outlined text-indigo-500">pending_actions</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Approvals</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100"><?= $stats['pendingApprovals'] ?></p>
      </div>
    </div>
  </div>

  <!-- Charts and Recent Orders -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Recent Orders -->
    <div class="lg:col-span-3 bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark-surface dark:border-slate-700">
      <h2 class="text-lg font-bold text-gray-800 mb-4 dark:text-gray-200">Recent Orders</h2>
      <div class="space-y-4">
        <?php foreach($recent_orders as $order): ?>
          <div class="flex items-center justify-between">
            <div>
              <p class="font-medium text-gray-800 dark:text-gray-200"><?= htmlspecialchars($order['customerName']) ?></p>
              <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($order['id']) ?></p>
            </div>
            <div class="text-right">
              <p class="font-semibold text-gray-800 dark:text-gray-200">₹<?= number_format($order['amount']) ?></p>
              <span class="px-2 py-1 text-xs font-semibold rounded-full <?= get_order_status_class_dashboard($order['status']) ?>">
                <?= htmlspecialchars($order['status']) ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <!-- Dispatched Orders -->
    <div class="lg:col-span-3 bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark-surface dark:border-slate-700">
      <h2 class="text-lg font-bold text-gray-800 mb-4 dark:text-gray-200">Recently Dispatched Orders</h2>
      <div class="space-y-4">
        <?php if (empty($dispatched_orders)): ?>
          <p class="text-sm text-gray-500 dark:text-gray-400">No dispatched orders found.</p>
        <?php else: ?>
          <?php foreach($dispatched_orders as $order): ?>
            <div class="flex items-center justify-between">
              <div>
                <p class="font-medium text-gray-800 dark:text-gray-200"><?= htmlspecialchars($order['customerName']) ?></p>
                <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($order['id']) ?></p>
              </div>
              <div class="text-right">
                <p class="font-semibold text-gray-800 dark:text-gray-200">₹<?= number_format($order['amount']) ?></p>
                <span class="px-2 py-1 text-xs font-semibold rounded-full <?= get_order_status_class_dashboard($order['status']) ?>">
                  <?= htmlspecialchars($order['status']) ?>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>