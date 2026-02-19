<?php
$stats = get_dashboard_stats($pdo);
$recent_orders = get_recent_orders($pdo);

$sales_data = [
    ['month' => 'Jan', 'sales' => 65], ['month' => 'Feb', 'sales' => 59],
    ['month' => 'Mar', 'sales' => 80], ['month' => 'Apr', 'sales' => 81],
    ['month' => 'May', 'sales' => 56], ['month' => 'Jun', 'sales' => 55],
    ['month' => 'Jul', 'sales' => 40],
];
$max_sales = max(array_column($sales_data, 'sales'));

function get_order_status_class_dashboard($status) {
    switch ($status) {
      case 'Completed': return 'bg-green-100 text-green-800';
      case 'Dispatched': return 'bg-blue-100 text-blue-800';
      case 'Approved': return 'bg-teal-100 text-teal-800';
      case 'Accepted': return 'bg-cyan-100 text-cyan-800';
      case 'Created': return 'bg-gray-200 text-gray-800';
      case 'Cancelled': return 'bg-red-100 text-red-800';
      default: return 'bg-gray-200 text-gray-800';
    }
}
?>

<div class="p-2 sm:p-4">
  <!-- Stats Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
      <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center"><span class="material-symbols-outlined text-blue-500">trending_up</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500">Total Sales</p>
        <p class="text-2xl font-bold text-gray-900">₹<?= number_format($stats['totalSales']) ?></p>
      </div>
    </div>
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
      <div class="h-12 w-12 rounded-full bg-emerald-100 flex items-center justify-center"><span class="material-symbols-outlined text-emerald-500">add_shopping_cart</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500">New Orders</p>
        <p class="text-2xl font-bold text-gray-900"><?= $stats['newOrders'] ?></p>
      </div>
    </div>
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
      <div class="h-12 w-12 rounded-full bg-amber-100 flex items-center justify-center"><span class="material-symbols-outlined text-amber-500">inventory_2</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500">Low Stock</p>
        <p class="text-2xl font-bold text-gray-900"><?= $stats['lowStockItems'] ?></p>
      </div>
    </div>
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
      <div class="h-12 w-12 rounded-full bg-indigo-100 flex items-center justify-center"><span class="material-symbols-outlined text-indigo-500">pending_actions</span></div>
      <div>
        <p class="text-sm font-medium text-gray-500">Approvals</p>
        <p class="text-2xl font-bold text-gray-900"><?= $stats['pendingApprovals'] ?></p>
      </div>
    </div>
  </div>

  <!-- Charts and Recent Orders -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Sales Chart -->
    <div class="lg:col-span-3 bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
      <h2 class="text-lg font-bold text-gray-800 mb-4">Sales Overview</h2>
      <div class="flex items-end h-64 space-x-2 sm:space-x-4">
        <?php foreach($sales_data as $data): ?>
          <div class="flex-1 flex flex-col items-center justify-end">
             <div 
               class="w-full bg-primary hover:opacity-90 transition-all rounded-t-md" 
               style="height: <?= ($data['sales'] / $max_sales) * 100 ?>%;">
             </div>
             <span class="text-xs text-gray-500 mt-2"><?= $data['month'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Recent Orders -->
    <div class="lg:col-span-3 bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
      <h2 class="text-lg font-bold text-gray-800 mb-4">Recent Orders</h2>
      <div class="space-y-4">
        <?php foreach($recent_orders as $order): ?>
          <div class="flex items-center justify-between">
            <div>
              <p class="font-medium text-gray-800"><?= htmlspecialchars($order['customerName']) ?></p>
              <p class="text-sm text-gray-500"><?= htmlspecialchars($order['id']) ?></p>
            </div>
            <div class="text-right">
              <p class="font-semibold text-gray-800">₹<?= number_format($order['amount']) ?></p>
              <span class="px-2 py-1 text-xs font-semibold rounded-full <?= get_order_status_class_dashboard($order['status']) ?>">
                <?= htmlspecialchars($order['status']) ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>