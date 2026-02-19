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
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$items_per_page = 5;
$total_items = count($all_customers);
$total_pages = ceil($total_items / $items_per_page);
$offset = ($page - 1) * $items_per_page;
$paginated_customers = array_slice($all_customers, $offset, $items_per_page);

?>
<div class="page-container-narrow">
  <!-- Stats Overview -->
  <div class="stats-grid">
    <div class="stat-box">
      <p class="stat-box-label">Total Outstanding</p>
      <p class="stat-box-value">₹<?= number_format($total_outstanding) ?></p>
    </div>
    <div class="stat-box">
      <p class="stat-box-label">Active Dealers</p>
      <p class="stat-box-value"><?= $active_dealers ?></p>
    </div>
  </div>

  <!-- Search, Filters, Add New -->
  <div class="controls-container">
     <div class="search-add-bar">
        <input id="customer-search-input" class="form-input search-input" placeholder="Search business or contact..." value="<?= htmlspecialchars($search) ?>" />
        <button onclick="openEditModal()" title="Add new partner" class="btn btn-primary add-new-btn">
            <span class="material-symbols-outlined">add</span>
            <span>New</span>
        </button>
    </div>
    <div class="filter-tabs no-scrollbar">
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All Partners</a>
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=dealers" class="filter-tab <?= $filter === 'dealers' ? 'active' : '' ?>">Dealers</a>
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=retailers" class="filter-tab <?= $filter === 'retailers' ? 'active' : '' ?>">Retailers</a>
      <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=overdue" class="filter-tab overdue <?= $filter === 'overdue' ? 'active' : '' ?>">Overdue</a>
    </div>
  </div>

  <!-- Directory Section -->
  <div class="directory-container">
    <div class="results-summary">
      Showing <span><?= count($paginated_customers) ?></span> of <span><?= $total_items ?></span> partners.
    </div>

    <?php if (empty($paginated_customers)): ?>
      <div class="empty-state">
        <span class="material-symbols-outlined">group_off</span>
        <p>No Partners Found</p>
        <p>Try adjusting your search or filter criteria.</p>
      </div>
    <?php else: ?>
      <?php foreach ($paginated_customers as $customer): ?>
        <?php render_customer_card($customer, $can_approve); ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  
   <!-- Pagination -->
  <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=<?= $filter ?>&p=<?= max(1, $page - 1) ?>" class="btn btn-secondary <?= $page <= 1 ? 'disabled' : '' ?>">Previous</a>
        <span class="pagination-text">Page <span><?= $page ?></span> of <span><?= $total_pages ?></span></span>
        <a href="<?= BASE_PATH ?>/index.php?page=customers&filter=<?= $filter ?>&p=<?= min($total_pages, $page + 1) ?>" class="btn btn-secondary <?= $page >= $total_pages ? 'disabled' : '' ?>">Next</a>
    </div>
  <?php endif; ?>
</div>

<!-- Add/Edit Customer Modal -->
<div id="customer-edit-modal" class="modal-overlay hidden">
    <div class="modal-content" style="max-width: 32rem;">
        <div class="modal-header">
            <h3 id="modal-title" class="modal-title">Add New Partner</h3>
            <button onclick="closeEditModal()" title="Close" class="btn-icon">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="modal-body">
            <form id="customer-form" action="<?= BASE_PATH ?>/actions/save_customer.php" method="POST" class="form-grid">
                <input type="hidden" name="customer_id" id="customer_id">
                
                <div class="form-group grid-col-2">
                    <div>
                        <label for="gstin" class="form-label">GSTIN</label>
                        <div class="relative">
                            <input type="text" name="gstin" id="gstin" class="form-input">
                            <button type="button" id="verify-gstin-btn" class="verify-btn">Verify</button>
                        </div>
                         <div id="gstin-spinner" class="spinner-text hidden"><svg class="spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Verifying...</div>
                        <p id="gstin-status" class="form-status-text"></p>
                    </div>
                    <div>
                        <label for="name" class="form-label">Business Name*</label>
                        <input type="text" name="name" id="name" required class="form-input">
                    </div>
                </div>

                <div class="form-group">
                    <label for="legalName" class="form-label">Legal Name</label>
                    <input type="text" name="legalName" id="legalName" class="form-input">
                </div>
                 <div class="form-group">
                    <label for="address" class="form-label">Address</label>
                    <textarea name="address" id="address" rows="2" class="form-textarea"></textarea>
                </div>

                <div class="form-group grid-col-2">
                     <div>
                        <label for="contactPerson" class="form-label">Contact Person*</label>
                        <input type="text" name="contactPerson" id="contactPerson" required class="form-input">
                    </div>
                    <div>
                        <label for="phone" class="form-label">Phone Number*</label>
                        <input type="tel" name="phone" id="phone" required class="form-input">
                    </div>
                </div>
                 <div class="form-group">
                    <label for="email" class="form-label">Email Address*</label>
                    <input type="email" name="email" id="email" required class="form-input">
                </div>
                 <div class="form-group grid-col-2">
                     <div>
                        <label for="type" class="form-label">Partner Type</label>
                        <select name="type" id="type" class="form-select">
                            <option>Dealer</option>
                            <option>Retailer</option>
                        </select>
                    </div>
                    <div>
                        <label for="creditLimit" class="form-label">Credit Limit</label>
                        <input type="number" name="creditLimit" id="creditLimit" value="0" class="form-input">
                    </div>
                </div>
                
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Cancel</button>
            <button type="submit" form="customer-form" class="btn btn-primary">Save Partner</button>
        </div>
    </div>
</div>

<!-- Customer Detail Modal -->
<div id="customer-detail-modal" class="modal-overlay hidden">
    <div id="customer-detail-content" class="modal-content" style="max-width: 42rem;">
        <!-- Content loaded via AJAX -->
    </div>
</div>

<style>
.page-container-narrow { max-width: 56rem; margin: 0 auto; padding-bottom: 6rem; }
.stats-grid { display: flex; flex-wrap: wrap; gap: 1rem; padding: 1rem; }
.stat-box { flex: 1; min-width: 158px; display: flex; flex-direction: column; gap: 0.5rem; padding: 1.25rem; border: 1px solid var(--color-border-light); background-color: var(--color-bg-light); box-shadow: var(--shadow-sm); border-radius: var(--border-radius-xl); }
.dark .stat-box { background-color: var(--color-bg-dark-2); border-color: var(--color-border-dark); }
.stat-box-label { color: var(--color-text-light-2); font-size: 0.75rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.05em; }
.dark .stat-box-label { color: var(--color-text-dark-2); }
.stat-box-value { color: var(--color-text-light-1); font-size: 1.5rem; font-weight: 700; }
.dark .stat-box-value { color: var(--color-text-dark-1); }

.controls-container { padding: 0.5rem 1rem; }
.controls-container > *:not(:last-child) { margin-bottom: 0.75rem; }
.search-add-bar { display: flex; gap: 0.5rem; }
.search-input { flex: 1; min-width: 0; height: 3rem; }
.add-new-btn { height: 3rem; flex-shrink: 0; }
.directory-container { padding: 1rem 1rem 0; }
.results-summary { padding: 0.5rem 0; font-size: var(--font-size-sm); color: var(--color-text-light-2); }
.dark .results-summary { color: var(--color-text-dark-2); }
.results-summary span { font-weight: 600; color: var(--color-text-light-1); }
.dark .results-summary span { color: var(--color-text-dark-1); }

.empty-state { text-align: center; padding: 4rem 0; color: var(--color-text-light-2); }
.dark .empty-state { color: var(--color-text-dark-2); }
.empty-state .material-symbols-outlined { font-size: 3rem; }
.empty-state p:first-of-type { margin-top: 0.5rem; font-weight: 600; }
.empty-state p:last-of-type { font-size: var(--font-size-sm); }

.pagination { display: flex; align-items: center; justify-content: space-between; margin-top: 1.5rem; padding: 0 1rem; }
.pagination .btn.disabled { opacity: 0.5; cursor: not-allowed; }
.pagination-text { font-size: var(--font-size-sm); color: var(--color-text-light-1); }
.dark .pagination-text { color: var(--color-text-dark-3); }
.pagination-text span { font-weight: 600; }

/* Modal form specifics */
.form-grid > *:not(:last-child) { margin-bottom: 1rem; }
.form-group.grid-col-2 { display: grid; grid-template-columns: repeat(1, 1fr); gap: 1rem; }
@media(min-width: 768px) { .form-group.grid-col-2 { grid-template-columns: repeat(2, 1fr); } }
.relative { position: relative; }
.verify-btn { position: absolute; inset: 0 0 0 auto; padding: 0 0.75rem; display: flex; align-items: center; font-size: var(--font-size-sm); font-weight: 600; color: var(--color-primary); }
.spinner-text { display: flex; align-items: center; margin-top: 0.5rem; font-size: var(--font-size-sm); color: var(--color-text-light-2); }
.dark .spinner-text { color: var(--color-text-dark-2); }
.spinner { animation: spin 1s linear infinite; margin-right: 0.5rem; height: 1rem; width: 1rem; color: var(--color-primary); }
.spinner circle { opacity: 0.25; } .spinner path { opacity: 0.75; }
@keyframes spin { to { transform: rotate(360deg); } }
.form-status-text { margin-top: 0.25rem; font-size: var(--font-size-xs); }
.form-status-text.success { color: #16a34a; } .dark .form-status-text.success { color: #4ade80; }
.form-status-text.error { color: #dc2626; } .dark .form-status-text.error { color: #f87171; }
</style>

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
    } else {
        modalTitle.textContent = 'Add New Partner';
        document.getElementById('customer_id').value = '';
    }
    closeCustomerDetailModal(); // Close detail modal if open
    editModal.classList.remove('hidden');
}

function closeEditModal() {
    editModal.classList.add('hidden');
}

async function openCustomerDetailModal(customerId) {
    detailModal.classList.remove('hidden');
    detailModalContent.innerHTML = '<div style="padding: 2rem; text-align: center;">Loading...</div>';
    
    try {
        const response = await fetch(`<?= BASE_PATH ?>/actions/get_customer_details.php?id=${customerId}`);
        const html = await response.text();
        detailModalContent.innerHTML = html;
    } catch (e) {
        detailModalContent.innerHTML = '<div style="padding: 2rem; text-align: center; color: var(--color-red);">Failed to load details.</div>';
    }
}

function closeCustomerDetailModal() {
    detailModal.classList.add('hidden');
}


verifyBtn.addEventListener('click', async () => {
    const gstin = gstinInput.value.trim();
    if (gstin.length !== 15) {
        gstinStatus.textContent = 'Please enter a valid 15-digit GSTIN.';
        gstinStatus.className = 'form-status-text error';
        return;
    }

    gstinSpinner.classList.remove('hidden');
    verifyBtn.disabled = true;
    gstinStatus.textContent = '';
    
    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/verify_gstin.php?gstin=${gstin}`);
        if (!response.ok) {
            throw new Error('Verification failed');
        }
        const data = await response.json();
        legalNameInput.value = data.name;
        addressInput.value = data.address;
        gstinStatus.textContent = 'GSTIN Verified Successfully!';
        gstinStatus.className = 'form-status-text success';

    } catch (error) {
        gstinStatus.textContent = 'GSTIN verification failed. Please check the number.';
        gstinStatus.className = 'form-status-text error';
    } finally {
        gstinSpinner.classList.add('hidden');
        verifyBtn.disabled = false;
    }
});

</script>