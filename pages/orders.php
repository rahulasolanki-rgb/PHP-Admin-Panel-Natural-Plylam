<?php
// --- PHP Logic for this page ---
$all_statuses = ['All', 'Created', 'Accepted', 'Approved', 'Invoiced', 'Dispatched', 'Completed', 'Cancelled'];

// Filters
$filters = [
    'status' => $_GET['status'] ?? 'All',
    'search' => $_GET['search'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'sort_key' => 'order_date',
    'sort_dir' => 'desc',
];

if (!empty($_GET['sort'])) {
    list($filters['sort_key'], $filters['sort_dir']) = explode('-', $_GET['sort']);
}

$all_orders = get_orders_with_filters($pdo, $current_user, $filters);
$customers = get_customers_with_filter($pdo);
$products = get_all_products($pdo);

// Pagination
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$items_per_page = 10;
$total_items = count($all_orders);
$total_pages = ceil($total_items / $items_per_page);
$offset = ($page - 1) * $items_per_page;
$paginated_orders = array_slice($all_orders, $offset, $items_per_page);
?>

<div class="page-container">
    <!-- Header -->
    <div class="page-header">
        <div>
            <p class="page-subtitle">Manage and track all customer orders.</p>
        </div>
        <button onclick="openCreateModal()" title="Create a new order" class="btn btn-primary">
            <span class="material-symbols-outlined">add</span>
            Create New Order
        </button>
    </div>

    <!-- Filters -->
    <div class="card filter-card">
        <div class="filter-grid">
            <input type="text" name="search" placeholder="Search Order ID or Customer..." value="<?= htmlspecialchars($filters['search']) ?>" class="form-input" onchange="updateAllFilters()">
            <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>" class="form-input" onchange="updateAllFilters()">
            <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>" class="form-input" onchange="updateAllFilters()">
             <select name="sort" class="form-select" onchange="updateAllFilters()">
                <option value="order_date-desc" <?= ($_GET['sort'] ?? '') == 'order_date-desc' ? 'selected' : '' ?>>Newest First</option>
                <option value="order_date-asc" <?= ($_GET['sort'] ?? '') == 'order_date-asc' ? 'selected' : '' ?>>Oldest First</option>
                <option value="amount-desc" <?= ($_GET['sort'] ?? '') == 'amount-desc' ? 'selected' : '' ?>>Amount (High-Low)</option>
                <option value="amount-asc" <?= ($_GET['sort'] ?? '') == 'amount-asc' ? 'selected' : '' ?>>Amount (Low-High)</option>
            </select>
        </div>
    </div>
    
    <!-- Status Tabs -->
    <div class="filter-tabs-container">
        <div class="filter-tabs no-scrollbar">
            <?php foreach($all_statuses as $status): ?>
                <a href="#" onclick="event.preventDefault(); updateAllFilters({status: '<?= $status ?>'})" class="filter-tab <?= $filters['status'] == $status ? 'active' : '' ?>">
                    <?= $status ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Orders List -->
    <div class="data-table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th><span class="sr-only">View</span></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($paginated_orders)): ?>
                <tr><td colspan="6" style="text-align: center; padding: 3rem;">No orders found.</td></tr>
            <?php else: ?>
                <?php foreach ($paginated_orders as $order): ?>
                <tr>
                    <td class="text-primary font-medium"><?= htmlspecialchars($order['id']) ?></td>
                    <td><?= htmlspecialchars($order['customerName']) ?></td>
                    <td class="text-gray-500"><?= date('d M, Y', strtotime($order['order_date'])) ?></td>
                    <td class="font-semibold">₹<?= number_format($order['amount']) ?></td>
                    <td>
                        <span class="status-pill status-<?= strtolower($order['status']) ?>">
                            <?= htmlspecialchars($order['status']) ?>
                        </span>
                    </td>
                    <td style="text-align: right;">
                        <button onclick="openDetailModal('<?= $order['id'] ?>')" class="link-button">View</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <a href="#" onclick="event.preventDefault(); updateAllFilters({page: <?= max(1, $page - 1) ?>})" class="btn btn-secondary <?= $page <= 1 ? 'disabled' : '' ?>">Previous</a>
        <span class="pagination-text">Page <span><?= $page ?></span> of <span><?= $total_pages ?></span></span>
        <a href="#" onclick="event.preventDefault(); updateAllFilters({page: <?= min($total_pages, $page + 1) ?>})" class="btn btn-secondary <?= $page >= $total_pages ? 'disabled' : '' ?>">Next</a>
    </div>
    <?php endif; ?>
</div>

<!-- Order Detail Modal -->
<div id="order-detail-modal" class="modal-overlay hidden">
    <div id="order-detail-content" class="modal-content" style="max-width: 42rem;">
        <!-- Content will be loaded here via AJAX -->
    </div>
</div>

<!-- Create Order Modal -->
<div id="order-create-modal" class="modal-overlay hidden">
    <div class="modal-content" style="max-width: 42rem;">
        <div class="modal-header">
            <h3 class="modal-title">Create New Order</h3>
            <button onclick="closeCreateModal()" title="Close" class="btn-icon"><span class="material-symbols-outlined">close</span></button>
        </div>
        <div class="modal-body">
            <form id="create-order-form" action="<?= BASE_PATH ?>/actions/create_order.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Select a customer</option>
                        <?php foreach($customers as $customer): ?>
                        <option value="<?= $customer['id'] ?>"><?= htmlspecialchars($customer['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="order-items-container" class="order-items-grid">
                    <!-- Item rows will be added here -->
                </div>
                <button type="button" onclick="addOrderItem()" class="link-button mt-2">+ Add Product</button>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" onclick="closeCreateModal()" class="btn btn-secondary">Cancel</button>
            <button type="submit" form="create-order-form" class="btn btn-primary">Create Order</button>
        </div>
    </div>
</div>
<style>
.page-header { display: flex; flex-direction: column; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
@media (min-width: 640px) { .page-header { flex-direction: row; } .page-header .btn { width: auto; } }
.page-subtitle { font-size: var(--font-size-sm); color: var(--color-text-light-2); }
.dark .page-subtitle { color: var(--color-text-dark-2); }
.filter-card { padding: 1rem; margin-bottom: 1.5rem; }
.filter-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
@media (min-width: 768px) { .filter-grid { grid-template-columns: repeat(2, 1fr); } }
@media (min-width: 1024px) { .filter-grid { grid-template-columns: repeat(4, 1fr); } }
.filter-tabs-container { margin-bottom: 1rem; }
.font-medium { font-weight: var(--font-weight-medium); }
.font-semibold { font-weight: var(--font-weight-semibold); }
.text-gray-500 { color: var(--color-text-light-2); }
.dark .text-gray-500 { color: var(--color-text-dark-2); }
.link-button { color: var(--color-primary); text-decoration: none; background: none; border: none; cursor: pointer; font-weight: 500; font-size: var(--font-size-sm); }
.link-button:hover { text-decoration: underline; }
.pagination { display: flex; align-items: center; justify-content: space-between; margin-top: 1.5rem; }
.pagination .btn.disabled { opacity: 0.5; cursor: not-allowed; }
.pagination-text { font-size: var(--font-size-sm); color: var(--color-text-light-1); }
.dark .pagination-text { color: var(--color-text-dark-3); }
.pagination-text span { font-weight: 600; }
.order-items-grid > *:not(:last-child) { margin-bottom: 0.75rem; }
.order-item-row { display: grid; grid-template-columns: 6fr 3fr 2fr 1fr; gap: 0.5rem; align-items: center; }
.order-item-row .btn-icon { color: var(--color-red); }
</style>
<script>
    const productsData = <?= json_encode($products) ?>;

    function updateAllFilters(options = {}) {
        const url = new URL(window.location);
        url.searchParams.set('search', document.querySelector('[name=search]').value);
        url.searchParams.set('date_from', document.querySelector('[name=date_from]').value);
        url.searchParams.set('date_to', document.querySelector('[name=date_to]').value);
        url.searchParams.set('sort', document.querySelector('[name=sort]').value);
        if (options.status !== undefined) { url.searchParams.set('status', options.status); }
        if (options.page !== undefined) { url.searchParams.set('p', options.page); } 
        else { url.searchParams.set('p', '1'); }
        window.location.href = url.toString();
    }

    const detailModal = document.getElementById('order-detail-modal');
    const detailModalContent = document.getElementById('order-detail-content');
    const createModal = document.getElementById('order-create-modal');

    async function openDetailModal(orderId) {
        detailModal.classList.remove('hidden');
        detailModalContent.innerHTML = '<div style="padding:2rem; text-align:center;">Loading...</div>';
        try {
            const response = await fetch(`<?= BASE_PATH ?>/actions/get_order_details.php?id=${orderId}`);
            detailModalContent.innerHTML = await response.text();
        } catch (e) {
            detailModalContent.innerHTML = '<div style="padding:2rem; text-align:center; color:var(--color-red);">Failed to load order details.</div>';
        }
    }

    function closeModal() { detailModal.classList.add('hidden'); }
    function openCreateModal() {
        createModal.classList.remove('hidden');
        document.getElementById('order-items-container').innerHTML = '';
        addOrderItem();
    }
    function closeCreateModal() { createModal.classList.add('hidden'); }

    let itemIndex = 0;
    function addOrderItem() {
        const container = document.getElementById('order-items-container');
        const itemHtml = `
            <div class="order-item-row" id="item-row-${itemIndex}">
                <select name="items[${itemIndex}][product_id]" class="form-select" required>
                    <option value="">Select product</option>
                    ${productsData.map(p => `<option value="${p.id}">${p.name}</option>`).join('')}
                </select>
                <input type="number" name="items[${itemIndex}][quantity]" placeholder="Qty" value="1" min="1" class="form-input" required>
                <input type="number" name="items[${itemIndex}][unitPrice]" placeholder="Price" step="0.01" class="form-input" required>
                <button type="button" onclick="removeOrderItem(${itemIndex})" class="btn-icon">&times;</button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', itemHtml);
        itemIndex++;
    }

    function removeOrderItem(index) { document.getElementById(`item-row-${index}`).remove(); }
</script>