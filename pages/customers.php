<?php
require_once 'includes/components.php';

// --- PHP Logic for this page ---
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$can_approve = in_array($current_user['role'], ['Manager', 'Super Admin']);

$all_customers = get_customers_with_filter($pdo, $filter, $search);

// Stats
$total_outstanding = array_reduce($all_customers, fn($sum, $c) => $sum + $c['outstandingBalance'], 0);
$active_dealers = count(array_filter($all_customers, fn($c) => $c['status'] === 'Approved' && $c['type'] === 'Dealer'));

// Pagination
$current_pagination_page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$items_per_page = 5;
$total_items = count($all_customers);
$total_pages = ceil($total_items / $items_per_page);
$offset = ($current_pagination_page - 1) * $items_per_page;
$paginated_customers = array_slice($all_customers, $offset, $items_per_page);

?>
<div class="max-w-4xl mx-auto pb-24 lg:pb-8">
  <div class="px-4 pt-4 pb-2">
    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Partners</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">Manage dealers, retailers, and outstanding balances.</p>
  </div>
  <!-- Stats Overview -->
  <div class="flex flex-wrap gap-4 p-4">
    <div class="flex min-w-[158px] flex-1 flex-col gap-2 rounded-xl p-5 border border-gray-200 bg-white shadow-sm dark:bg-gray-800 dark:border-gray-700">
      <p class="text-gray-500 text-xs font-medium uppercase tracking-wider dark:text-gray-400">Total Outstanding</p>
      <p class="text-gray-900 tracking-light text-2xl font-bold dark:text-gray-100">₹<?= number_format($total_outstanding) ?></p>
    </div>
    <div class="flex min-w-[158px] flex-1 flex-col gap-2 rounded-xl p-5 border border-gray-200 bg-white shadow-sm dark:bg-gray-800 dark:border-gray-700">
      <p class="text-gray-500 text-xs font-medium uppercase tracking-wider dark:text-gray-400">Active Dealers</p>
      <p class="text-gray-900 tracking-light text-2xl font-bold dark:text-gray-100"><?= $active_dealers ?></p>
    </div>
  </div>

  <!-- Search, Filters, Add New -->
  <div class="px-4 py-2 space-y-3">
     <div class="flex gap-2">
        <input id="customer-search-input" class="flex w-full min-w-0 flex-1 resize-none overflow-hidden rounded-xl text-gray-900 focus:outline-0 focus:ring-2 focus:ring-primary border-gray-200 bg-white h-12 placeholder:text-gray-400 px-4 text-base font-normal leading-normal dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="Search business or contact..." value="<?= htmlspecialchars($search) ?>" />
        <button onclick="openEditModal()" title="Add new partner" class="flex h-12 shrink-0 items-center justify-center gap-x-2 rounded-xl px-4 text-sm font-semibold bg-primary text-white">
            <span class="material-symbols-outlined">add</span>
            <span>New</span>
        </button>
    </div>
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-2">
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=all" class="flex h-9 shrink-0 items-center justify-center gap-x-2 rounded-lg px-4 text-sm font-semibold <?= $filter === 'all' ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600' ?>">All Partners</a>
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=dealers" class="flex h-9 shrink-0 items-center justify-center gap-x-2 rounded-lg px-4 text-sm font-semibold <?= $filter === 'dealers' ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600' ?>">Dealers</a>
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=retailers" class="flex h-9 shrink-0 items-center justify-center gap-x-2 rounded-lg px-4 text-sm font-semibold <?= $filter === 'retailers' ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600' ?>">Retailers</a>
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=overdue" class="flex h-9 shrink-0 items-center justify-center gap-x-2 rounded-lg px-4 text-sm font-semibold <?= $filter === 'overdue' ? 'bg-red-500 text-white' : 'bg-white border border-gray-300 text-red-600 hover:bg-red-50 dark:bg-gray-700 dark:border-gray-600 dark:text-red-400 dark:hover:bg-red-900/40' ?>">Overdue</a>
    </div>
  </div>

  <!-- Directory Section -->
  <div class="px-4 pt-4">
    <div class="py-2 text-sm text-gray-600 dark:text-gray-400">
      Showing <span class="font-semibold text-gray-800 dark:text-gray-200"><?= count($paginated_customers) ?></span> of <span class="font-semibold text-gray-800 dark:text-gray-200"><?= $total_items ?></span> partners.
    </div>

    <?php if (empty($paginated_customers)): ?>
      <div class="text-center py-16 text-gray-500 dark:text-gray-400">
        <span class="material-symbols-outlined text-5xl">group_off</span>
        <p class="mt-2 font-semibold">No Partners Found</p>
        <p class="text-sm">Try adjusting your search or filter criteria.</p>
      </div>
    <?php else: ?>
      <?php foreach ($paginated_customers as $customer): ?>
        <?php render_customer_card($customer, $can_approve); ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  
   <!-- Pagination -->
  <?php if ($total_pages > 1): ?>
    <div class="flex items-center justify-between mt-6 px-4">
        <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=<?= $filter ?>&p=<?= max(1, $current_pagination_page - 1) ?>" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 <?= $current_pagination_page <= 1 ? 'opacity-50 cursor-not-allowed' : '' ?>">Previous</a>
        <span class="text-sm text-gray-700 dark:text-gray-300">Page <span class="font-semibold"><?= $current_pagination_page ?></span> of <span class="font-semibold"><?= $total_pages ?></span></span>
        <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=<?= $filter ?>&p=<?= min($total_pages, $current_pagination_page + 1) ?>" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 <?= $current_pagination_page >= $total_pages ? 'opacity-50 cursor-not-allowed' : '' ?>">Next</a>
    </div>
  <?php endif; ?>
</div>

<!-- Add/Edit Customer Modal -->
<div id="customer-edit-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col dark:bg-gray-800">
        <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
            <h3 id="modal-title" class="text-lg font-bold dark:text-gray-100">Add New Partner</h3>
            <button onclick="closeEditModal()" title="Close" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="p-6 overflow-y-auto">
            <form id="customer-form" action="<?= BASE_PATH ?>/actions/save_customer.php" method="POST" class="space-y-4">
                <input type="hidden" name="customer_id" id="customer_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="gstin" class="block text-sm font-medium text-gray-700 dark:text-gray-300">GSTIN</label>
                        <div class="relative mt-1">
                            <input type="text" name="gstin" id="gstin" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <button type="button" id="verify-gstin-btn" class="absolute inset-y-0 right-0 px-3 flex items-center text-sm font-semibold text-primary">Verify</button>
                        </div>
                         <div id="gstin-spinner" class="hidden items-center mt-2 text-sm text-gray-500 dark:text-gray-400"><svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Verifying...</div>
                        <p id="gstin-status" class="mt-1 text-xs"></p>
                    </div>
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Business Name*</label>
                        <input type="text" name="name" id="name" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                </div>

                <div>
                    <label for="legalName" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Legal Name</label>
                    <input type="text" name="legalName" id="legalName" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>
                 <div>
                    <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Address</label>
                    <textarea name="address" id="address" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                     <div>
                        <label for="contactPerson" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Contact Person*</label>
                        <input type="text" name="contactPerson" id="contactPerson" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone Number*</label>
                        <input type="tel" name="phone" id="phone" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                </div>
                 <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email Address*</label>
                    <input type="email" name="email" id="email" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>
                 <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                     <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Partner Type</label>
                        <select name="type" id="type" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option>Dealer</option>
                            <option>Retailer</option>
                        </select>
                    </div>
                    <div>
                        <label for="pricing_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Pricing Type</label>
                        <select name="pricing_type" id="pricing_type" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="1"><?= htmlspecialchars(get_pricing_type_label(1, $pdo)) ?></option>
                            <option value="2"><?= htmlspecialchars(get_pricing_type_label(2, $pdo)) ?></option>
                            <option value="3"><?= htmlspecialchars(get_pricing_type_label(3, $pdo)) ?></option>
                            <option value="4"><?= htmlspecialchars(get_pricing_type_label(4, $pdo)) ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="creditLimit" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Credit Limit</label>
                        <input type="number" name="creditLimit" id="creditLimit" value="0" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                </div>
                
            </form>
        </div>
        <div class="p-4 bg-gray-50 border-t rounded-b-xl flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
            <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600">Cancel</button>
            <button type="submit" form="customer-form" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary border border-transparent rounded-lg shadow-sm hover:opacity-90">Save Partner</button>
        </div>
    </div>
</div>

<!-- Customer Detail Modal -->
<div id="customer-detail-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div id="customer-detail-content" class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col dark:bg-gray-800">
        <!-- Content loaded via AJAX -->
    </div>
</div>

<script>
const editModal = document.getElementById('customer-edit-modal');
const detailModal = document.getElementById('customer-detail-modal');
const detailModalContent = document.getElementById('customer-detail-content');
const modalTitle = document.getElementById('modal-title');
const form = document.getElementById('customer-form');
const gstinInput = document.getElementById('gstin');
const verifyBtn = document.getElementById('verify-gstin-btn');
const gstinStatus = document.getElementById('gstin-status');
const gstinSpinner = document.getElementById('gstin-spinner');
const legalNameInput = document.getElementById('legalName');
const addressInput = document.getElementById('address');
const searchInput = document.getElementById('customer-search-input');

searchInput.addEventListener('change', () => {
    const url = new URL(window.location);
    url.searchParams.set('search', searchInput.value);
    url.searchParams.set('p', '1'); // Reset to page 1 on new search
    window.location.href = url.toString();
});

function openEditModal(customer = null) {
    if (window.closeSidebar) window.closeSidebar();
    form.reset();
    gstinStatus.textContent = '';
    
    if (customer) {
        modalTitle.textContent = 'Edit Partner';
        document.getElementById('customer_id').value = customer.id;
        document.getElementById('name').value = customer.name;
        document.getElementById('gstin').value = customer.gstin;
        document.getElementById('legalName').value = customer.legalName;
        document.getElementById('address').value = customer.address;
        document.getElementById('contactPerson').value = customer.contactPerson;
        document.getElementById('phone').value = customer.phone;
        document.getElementById('email').value = customer.email;
        document.getElementById('type').value = customer.type;
        document.getElementById('creditLimit').value = customer.creditLimit;
        document.getElementById('pricing_type').value = customer.pricing_type || 1;
    } else {
        modalTitle.textContent = 'Add New Partner';
        document.getElementById('customer_id').value = '';
        document.getElementById('pricing_type').value = '1';
    }
    closeCustomerDetailModal(); // Close detail modal if open
    editModal.classList.remove('hidden');
    editModal.classList.add('flex');
}

function closeEditModal() {
    editModal.classList.add('hidden');
    editModal.classList.remove('flex');
}

async function openCustomerDetailModal(customerId) {
    if (window.closeSidebar) window.closeSidebar();
    detailModal.classList.remove('hidden');
    detailModal.classList.add('flex');
    detailModalContent.innerHTML = '<div class="p-8 text-center dark:text-gray-300">Loading...</div>';
    
    try {
        const response = await fetch(`actions/get_customer_details.php?id=${customerId}`);
        const html = await response.text();
        detailModalContent.innerHTML = html;
    } catch (e) {
        detailModalContent.innerHTML = '<div class="p-8 text-center text-red-500">Failed to load details.</div>';
    }
}

function closeCustomerDetailModal() {
    detailModal.classList.add('hidden');
    detailModal.classList.remove('flex');
}


verifyBtn.addEventListener('click', async () => {
    const gstin = gstinInput.value.trim();
    if (gstin.length !== 15) {
        gstinStatus.textContent = 'Please enter a valid 15-digit GSTIN.';
        gstinStatus.className = 'mt-1 text-xs text-red-600 dark:text-red-400';
        return;
    }

    gstinSpinner.style.display = 'flex';
    verifyBtn.disabled = true;
    gstinStatus.textContent = '';
    
    try {
        const response = await fetch(`api/verify_gstin.php?gstin=${gstin}`);
        if (!response.ok) {
            throw new Error('Verification failed');
        }
        const data = await response.json();
        legalNameInput.value = data.name;
        addressInput.value = data.address;
        gstinStatus.textContent = 'GSTIN Verified Successfully!';
        gstinStatus.className = 'mt-1 text-xs text-green-600 dark:text-green-400';

    } catch (error) {
        gstinStatus.textContent = 'GSTIN verification failed. Please check the number.';
        gstinStatus.className = 'mt-1 text-xs text-red-600 dark:text-red-400';
    } finally {
        gstinSpinner.style.display = 'none';
        verifyBtn.disabled = false;
    }
});

</script>