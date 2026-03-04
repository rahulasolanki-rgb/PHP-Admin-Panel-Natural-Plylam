<?php
// --- PHP Logic for this page ---
$all_statuses = ['All', 'Created', 'Approved', 'Invoiced', 'Dispatched', 'Completed', 'Cancelled'];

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

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Manage and track all customer orders.</p>
        </div>
        <button onclick="openCreateModal()" title="Create a new order" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-white font-semibold py-2 px-4 rounded-lg shadow-md hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined">add</span>
            Create New Order
        </button>
    </div>


    <?php if (isset($_GET['created'])): ?>
        <?php $is_created = $_GET['created'] === '1'; ?>
        <div class="mb-4 rounded-lg border px-4 py-3 text-sm <?= $is_created ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200' : 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200' ?>">
            <?php if ($is_created): ?>
                Order <?= htmlspecialchars($_GET['order_id'] ?? '') ?> created successfully.
            <?php else: ?>
                Failed to create order. Please try again.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 mb-6 dark:bg-gray-800 dark:border-gray-700">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <input type="text" name="search" placeholder="Search Order ID or Customer..." value="<?= htmlspecialchars($filters['search']) ?>" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" onchange="updateAllFilters()">
            <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" onchange="updateAllFilters()">
            <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" onchange="updateAllFilters()">
             <select name="sort" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" onchange="updateAllFilters()">
                <option value="order_date-desc" <?= ($_GET['sort'] ?? '') == 'order_date-desc' ? 'selected' : '' ?>>Newest First</option>
                <option value="order_date-asc" <?= ($_GET['sort'] ?? '') == 'order_date-asc' ? 'selected' : '' ?>>Oldest First</option>
                <option value="amount-desc" <?= ($_GET['sort'] ?? '') == 'amount-desc' ? 'selected' : '' ?>>Amount (High-Low)</option>
                <option value="amount-asc" <?= ($_GET['sort'] ?? '') == 'amount-asc' ? 'selected' : '' ?>>Amount (Low-High)</option>
            </select>
        </div>
    </div>
    
    <!-- Status Tabs -->
    <div class="mb-4 overflow-x-auto no-scrollbar pb-2">
        <div class="flex gap-2">
            <?php foreach($all_statuses as $status): ?>
                <a href="#" onclick="event.preventDefault(); updateAllFilters({status: '<?= $status ?>'})" class="flex h-9 shrink-0 items-center justify-center gap-x-2 rounded-lg px-4 text-sm font-semibold whitespace-nowrap <?= $filters['status'] == $status ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600' ?>">
                    <?= $status ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Orders List -->
    <?php if (empty($paginated_orders)): ?>
    <div class="bg-white rounded-xl border border-gray-200 py-12 text-center text-gray-500 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400">No orders found.</div>
    <?php else: ?>
    <!-- Mobile cards -->
    <div class="space-y-3 md:hidden">
        <?php foreach ($paginated_orders as $order): ?>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm dark:bg-gray-800 dark:border-gray-700">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Order ID</p>
                    <p class="text-sm font-semibold text-primary break-all"><?= htmlspecialchars($order['id']) ?></p>
                </div>
                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= get_order_status_class($order['status']) ?>">
                    <?= htmlspecialchars($order['status']) ?>
                </span>
            </div>

            <div class="mt-3 space-y-1 text-sm">
                <p class="text-gray-700 dark:text-gray-300"><span class="font-medium">Customer:</span> <?= htmlspecialchars($order['customerName']) ?></p>
                <p class="text-gray-700 dark:text-gray-300"><span class="font-medium">Date:</span> <?= date('d M, Y', strtotime($order['order_date'])) ?></p>
                <p class="text-gray-900 font-semibold dark:text-gray-100"><span class="font-medium">Amount:</span> ₹<?= number_format($order['amount']) ?></p>
                <p class="text-gray-700 dark:text-gray-300"><span class="font-medium">Pricing:</span> <?= get_pricing_type_label($order['pricing_type'] ?? 1) ?></p>
            </div>

            <div class="mt-3">
                <button onclick="openDetailModal('<?= $order['id'] ?>')" class="text-primary font-medium hover:underline">View</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block bg-white rounded-xl border border-gray-200 overflow-x-auto dark:bg-gray-800 dark:border-gray-700">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Order ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Customer</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Amount</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Pricing</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Status</th>
                    <th scope="col" class="relative px-6 py-3"><span class="sr-only">View</span></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                <?php foreach ($paginated_orders as $order): ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-primary"><?= htmlspecialchars($order['id']) ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800 dark:text-gray-200"><?= htmlspecialchars($order['customerName']) ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400"><?= date('d M, Y', strtotime($order['order_date'])) ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-800 dark:text-gray-200">₹<?= number_format($order['amount']) ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300"><?= get_pricing_type_label($order['pricing_type'] ?? 1) ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= get_order_status_class($order['status']) ?>">
                            <?= htmlspecialchars($order['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <button onclick="openDetailModal('<?= $order['id'] ?>')" class="text-primary hover:underline">View</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="flex items-center justify-between mt-6">
        <a href="#" onclick="event.preventDefault(); updateAllFilters({page: <?= max(1, $page - 1) ?>})" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 <?= $page <= 1 ? 'opacity-50 cursor-not-allowed' : '' ?>">Previous</a>
        <span class="text-sm text-gray-700 dark:text-gray-300">Page <span class="font-semibold"><?= $page ?></span> of <span class="font-semibold"><?= $total_pages ?></span></span>
        <a href="#" onclick="event.preventDefault(); updateAllFilters({page: <?= min($total_pages, $page + 1) ?>})" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 <?= $page >= $total_pages ? 'opacity-50 cursor-not-allowed' : '' ?>">Next</a>
    </div>
    <?php endif; ?>
</div>

<!-- Order Detail Modal -->
<div id="order-detail-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div id="order-detail-content" class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col dark:bg-gray-800">
        <!-- Content will be loaded here via AJAX -->
    </div>
</div>

<!-- Create Order Modal -->
<div id="order-create-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col dark:bg-gray-800">
        <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
            <h3 class="text-lg font-bold dark:text-gray-100">Create New Order</h3>
            <button onclick="closeCreateModal()" title="Close" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
        </div>
        <div class="p-6 overflow-y-auto">
            <form id="create-order-form" action="<?= BASE_PATH ?>/actions/create_order.php" method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Customer</label>
                    <select name="customer_id" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                        <option value="">Select a customer</option>
                        <?php foreach($customers as $customer): ?>
                        <?php if (($customer['status'] ?? '') === 'Approved'): ?>
                        <option value="<?= $customer['id'] ?>"><?= htmlspecialchars($customer['name']) ?> (<?= get_pricing_type_label($customer['pricing_type'] ?? 1) ?>)</option>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="order-items-container" class="space-y-3">
                    <!-- Item rows will be added here -->
                </div>
                <button type="button" onclick="addOrderItem()" class="text-sm font-medium text-primary hover:underline">+ Add Product</button>
            </form>
        </div>
        <div class="p-4 bg-gray-50 border-t rounded-b-xl flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
            <button type="button" onclick="closeCreateModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600">Cancel</button>
            <button type="submit" form="create-order-form" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary border border-transparent rounded-lg shadow-sm hover:opacity-90">Create Order</button>
        </div>
    </div>
</div>

<script>
    const productsData = <?= json_encode($products) ?>;

    function updateAllFilters(options = {}) {
        const url = new URL(window.location);
        
        // Read all values from form inputs
        url.searchParams.set('search', document.querySelector('[name=search]').value);
        url.searchParams.set('date_from', document.querySelector('[name=date_from]').value);
        url.searchParams.set('date_to', document.querySelector('[name=date_to]').value);
        url.searchParams.set('sort', document.querySelector('[name=sort]').value);

        // Apply new status if provided
        if (options.status !== undefined) {
            url.searchParams.set('status', options.status);
        }
        
        // Handle pagination
        if (options.page !== undefined) {
            url.searchParams.set('p', options.page);
        } else {
            // Reset to page 1 on any filter change (i.e., not a page change)
            url.searchParams.set('p', '1');
        }

        window.location.href = url.toString();
    }

    // --- Modal Logic ---
    const detailModal = document.getElementById('order-detail-modal');
    const detailModalContent = document.getElementById('order-detail-content');
    const createModal = document.getElementById('order-create-modal');

    function executeInlineScripts(container) {
        const scripts = container.querySelectorAll('script');
        scripts.forEach((oldScript) => {
            const newScript = document.createElement('script');
            if (oldScript.src) {
                newScript.src = oldScript.src;
            } else {
                newScript.textContent = oldScript.textContent;
            }
            document.body.appendChild(newScript);
            oldScript.remove();
        });
    }

    async function openDetailModal(orderId) {
        if (window.closeSidebar) window.closeSidebar();
        detailModal.classList.remove('hidden');
        detailModal.classList.add('flex');
        detailModalContent.innerHTML = '<div class="p-8 text-center dark:text-gray-300">Loading...</div>';
        
        try {
            const response = await fetch(`actions/get_order_details.php?id=${orderId}`);
            const html = await response.text();
            detailModalContent.innerHTML = html;
            executeInlineScripts(detailModalContent);
        } catch (e) {
            detailModalContent.innerHTML = '<div class="p-8 text-center text-red-500">Failed to load order details.</div>';
        }
    }

    function closeModal() {
        detailModal.classList.add('hidden');
        detailModal.classList.remove('flex');
    }

    function openCreateModal() {
        if (window.closeSidebar) window.closeSidebar();
        createModal.classList.remove('hidden');
        createModal.classList.add('flex');
        document.getElementById('order-items-container').innerHTML = '';
        addOrderItem();
    }
    
    function closeCreateModal() {
        createModal.classList.add('hidden');
        createModal.classList.remove('flex');
    }

    let itemIndex = 0;
    function addOrderItem() {
        const container = document.getElementById('order-items-container');
        const itemHtml = `
            <div class="grid grid-cols-12 gap-2 items-center" id="item-row-${itemIndex}">
                <select name="items[${itemIndex}][product_id]" class="col-span-6 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                    <option value="">Select product</option>
                    ${productsData.map(p => `<option value="${p.id}">${p.name}</option>`).join('')}
                </select>
                <input type="number" name="items[${itemIndex}][quantity]" placeholder="Qty" value="1" min="1" class="col-span-5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                <button type="button" onclick="removeOrderItem(${itemIndex})" class="col-span-1 text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300">&times;</button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', itemHtml);
        itemIndex++;
    }

    function removeOrderItem(index) {
        document.getElementById(`item-row-${index}`).remove();
    }
</script>