<?php
$stats = get_dashboard_stats($pdo);
$recent_orders = get_recent_orders($pdo);

// Get sales data for the current demo year (2026)
$sales_data = get_monthly_sales_for_year($pdo, 2026);
$max_sales = max(array_column($sales_data, 'sales')) ?: 1;

function get_order_status_class_dashboard($status) {
    switch ($status) {
      case 'Completed': return 'status-completed';
      case 'Dispatched': return 'status-dispatched';
      case 'Approved': return 'status-approved';
      case 'Accepted': return 'status-approved'; /* Using same as approved */
      case 'Created': return 'status-created';
      case 'Cancelled': return 'status-cancelled';
      default: return 'status-created';
    }
}
?>

<div class="page-container" style="padding:var(--space-2) sm:var(--space-4)">
  <!-- Stats Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
      <div class="stat-card-icon" style="--icon-color: var(--color-blue);"><span class="material-symbols-outlined">trending_up</span></div>
      <div>
        <p class="stat-card-label">Total Sales</p>
        <p class="stat-card-value">₹<?= number_format($stats['totalSales']) ?></p>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="--icon-color: var(--color-emerald);"><span class="material-symbols-outlined">add_shopping_cart</span></div>
      <div>
        <p class="stat-card-label">New Orders</p>
        <p class="stat-card-value"><?= $stats['newOrders'] ?></p>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="--icon-color: var(--color-amber);"><span class="material-symbols-outlined">inventory_2</span></div>
      <div>
        <p class="stat-card-label">Low Stock</p>
        <p class="stat-card-value"><?= $stats['lowStockItems'] ?></p>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="--icon-color: var(--color-indigo);"><span class="material-symbols-outlined">pending_actions</span></div>
      <div>
        <p class="stat-card-label">Approvals</p>
        <p class="stat-card-value"><?= $stats['pendingApprovals'] ?></p>
      </div>
    </div>
  </div>

  <!-- Charts and Recent Orders -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Sales Chart -->
    <div class="card lg-col-span-3">
      <h2 class="text-lg font-bold mb-4">Sales Overview (2026)</h2>
      <div class="chart-container">
        <?php foreach($sales_data as $data): ?>
          <div class="chart-bar-wrapper">
             <div class="chart-bar" style="height: <?= ($data['sales'] / $max_sales) * 100 ?>%;"></div>
             <span class="chart-label"><?= $data['month'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Recent Orders -->
    <div class="card lg-col-span-3">
      <h2 class="text-lg font-bold mb-4">Recent Orders</h2>
      <div class="space-y-4">
        <?php foreach($recent_orders as $order): ?>
          <div class="recent-order-item">
            <div>
              <p class="font-medium"><?= htmlspecialchars($order['customerName']) ?></p>
              <p class="text-sm text-gray-500"><?= htmlspecialchars($order['id']) ?></p>
            </div>
            <div class="text-right">
              <p class="font-semibold">₹<?= number_format($order['amount']) ?></p>
              <span class="status-pill <?= get_order_status_class_dashboard($order['status']) ?>">
                <?= htmlspecialchars($order['status']) ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<style>
.grid { display: grid; }
.gap-4 { gap: 1rem; }
.gap-6 { gap: 1.5rem; }
.mb-6 { margin-bottom: 1.5rem; }
.mb-4 { margin-bottom: 1rem; }
.grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
@media (min-width: 640px) { .sm\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (min-width: 1024px) { .lg\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } .lg\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } .lg-col-span-3 { grid-column: span 3 / span 3; } }

.stat-card { background-color: var(--color-bg-light); padding: 1.5rem; border-radius: var(--border-radius-xl); border: 1px solid var(--color-border-light); box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem; }
.dark .stat-card { background-color: var(--color-bg-dark-2); border-color: var(--color-border-dark); }
.stat-card-icon { height: 3rem; width: 3rem; border-radius: 9999px; background-color: rgba(var(--icon-color), 0.1); display: flex; align-items: center; justify-content: center; color: rgb(var(--icon-color)); }
.dark .stat-card-icon { background-color: rgba(var(--icon-color), 0.2); }
.stat-card-label { font-size: 0.875rem; font-weight: 500; color: var(--color-text-light-2); }
.dark .stat-card-label { color: var(--color-text-dark-2); }
.stat-card-value { font-size: 1.5rem; font-weight: 700; color: var(--color-text-light-1); }
.dark .stat-card-value { color: var(--color-text-dark-1); }

.text-lg { font-size: var(--font-size-lg); }
.font-bold { font-weight: var(--font-weight-bold); }
.font-medium { font-weight: var(--font-weight-medium); }
.font-semibold { font-weight: var(--font-weight-semibold); }
.text-sm { font-size: var(--font-size-sm); }
.text-gray-500 { color: var(--color-text-light-2); }
.dark .text-gray-500 { color: var(--color-text-dark-2); }
.text-right { text-align: right; }

.space-y-4 > *:not(:last-child) { margin-bottom: 1rem; }
.recent-order-item { display: flex; align-items: center; justify-content: space-between; }
</style>
