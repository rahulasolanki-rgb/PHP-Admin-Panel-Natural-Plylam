<?php
$search = $_GET['search'] ?? '';
$all_products = get_all_products($pdo, $search);
$all_categories = get_all_categories($pdo);
$category_names = array_column($all_categories, 'name');
$categories = array_merge(['All'], $category_names);

$active_category = $_GET['category'] ?? 'All';

$filtered_products = $all_products;
if ($active_category !== 'All') {
    $filtered_products = array_filter($all_products, fn($p) => $p['categoryName'] === $active_category);
}
?>

<div class="page-container">
    <!-- Header -->
    <div class="page-header">
        <div>
            <p class="page-subtitle">Manage your product catalog and inventory.</p>
        </div>
        <button onclick="openProductModal()" title="Add a new product" class="btn btn-primary">
            <span class="material-symbols-outlined">add</span>
            Add New Product
        </button>
    </div>

    <!-- Search -->
    <div class="mb-4">
        <input id="product-search-input" type="text" placeholder="Search for products..." value="<?= htmlspecialchars($search) ?>" class="form-input">
    </div>

    <!-- Category Filters -->
    <div class="filter-tabs-container">
        <div class="filter-tabs no-scrollbar">
        <?php foreach($categories as $category): ?>
            <a href="<?= BASE_PATH ?>/index.php?page=products&category=<?= urlencode($category) ?>&search=<?= urlencode($search) ?>" class="filter-tab <?= $active_category == $category ? 'active' : '' ?>">
                <?= htmlspecialchars($category) ?>
            </a>
        <?php endforeach; ?>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="products-grid">
        <?php if (empty($filtered_products)): ?>
            <p class="empty-grid-message">No products found.</p>
        <?php else: ?>
            <?php foreach($filtered_products as $product): ?>
                <div class="product-card">
                    <div class="product-card-body">
                        <p class="product-name"><?= htmlspecialchars($product['name']) ?></p>
                        <p class="product-id"><?= htmlspecialchars($product['id']) ?></p>
                        <div class="product-details">
                            <p class="product-price">₹<?= number_format($product['price']) ?></p>
                            <span class="status-pill <?= $product['stock'] <= $product['reorderLevel'] ? 'status-cancelled' : 'status-completed' ?>">
                                <?= $product['stock'] ?> in stock
                            </span>
                        </div>
                    </div>
                    <div class="product-card-footer">
                        <button title="Adjust stock" onclick='openStockModal(<?= json_encode($product) ?>)' class="btn btn-icon btn-secondary"><span class="material-symbols-outlined">tune</span></button>
                        <button title="Edit product" onclick='openProductModal(<?= json_encode($product) ?>)' class="btn btn-icon btn-secondary"><span class="material-symbols-outlined">edit</span></button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>


<!-- Add/Edit Product Modal -->
<div id="product-modal" class="modal-overlay hidden">
    <div class="modal-content" style="max-width: 32rem;">
        <form id="product-form" action="<?= BASE_PATH ?>/actions/save_product.php" method="POST" class="modal-form">
            <div class="modal-header">
                <h3 id="product-modal-title" class="modal-title">Add New Product</h3>
                <button type="button" title="Close" onclick="closeProductModal()" class="btn-icon"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="modal-body form-grid">
                <input type="hidden" name="id" id="product_id">
                <div class="form-group">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="name" id="product_name" class="form-input" required>
                </div>
                 <div class="form-group grid-col-2">
                    <div>
                        <label class="form-label">Category</label>
                        <select name="category_id" id="product_category" class="form-select" required>
                            <?php foreach($all_categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">GST Rate (%)</label>
                        <select name="gstRate" id="product_gst" class="form-select" required>
                            <option>5</option>
                            <option>12</option>
                            <option>18</option>
                            <option>28</option>
                        </select>
                    </div>
                </div>
                 <div class="form-group grid-col-2">
                    <div>
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" name="price" id="product_price" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Price Unit</label>
                        <select name="priceUnit" id="product_price_unit" class="form-select" required>
                            <option value="per piece">Per Piece</option>
                            <option value="per sqft">Per Sq.Ft.</option>
                            <option value="per cft">Per C.Ft.</option>
                        </select>
                    </div>
                </div>
                 <div class="form-group grid-col-2">
                    <div>
                        <label class="form-label">Current Stock</label>
                        <input type="number" name="stock" id="product_stock" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Reorder Level</label>
                        <input type="number" name="reorderLevel" id="product_reorder" class="form-input" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeProductModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div id="stock-modal" class="modal-overlay hidden">
    <div class="modal-content" style="max-width: 28rem;">
         <form action="<?= BASE_PATH ?>/actions/adjust_stock.php" method="POST">
            <div class="modal-header">
                <h3 class="modal-title">Adjust Stock</h3>
                <button type="button" title="Close" onclick="closeStockModal()" class="btn-icon"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="modal-body form-grid">
                <input type="hidden" name="product_id" id="stock_product_id">
                <div>
                    <p class="font-semibold" id="stock_product_name"></p>
                    <p class="text-sm text-gray-500">Current Stock: <span id="stock_current_value"></span></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Adjustment (e.g., 50 or -10)</label>
                    <input type="number" name="change" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Reason for Adjustment</label>
                    <input type="text" name="reason" class="form-input" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeStockModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Adjust Stock</button>
            </div>
        </form>
    </div>
</div>
<style>
.page-header { display: flex; flex-direction: column; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
@media (min-width: 640px) { .page-header { flex-direction: row; } .page-header .btn { width: auto; } }
.page-subtitle { font-size: var(--font-size-sm); color: var(--color-text-light-2); }
.dark .page-subtitle { color: var(--color-text-dark-2); }
.mb-4 { margin-bottom: 1rem; }
.filter-tabs-container { margin-bottom: 1.5rem; }

.products-grid { display: grid; grid-template-columns: repeat(1, 1fr); gap: 1.5rem; }
@media (min-width: 640px) { .products-grid { grid-template-columns: repeat(2, 1fr); } }
@media (min-width: 768px) { .products-grid { grid-template-columns: repeat(3, 1fr); } }
@media (min-width: 1024px) { .products-grid { grid-template-columns: repeat(4, 1fr); } }
.empty-grid-message { grid-column: 1 / -1; text-align: center; color: var(--color-text-light-2); padding: 2.5rem 0; }
.dark .empty-grid-message { color: var(--color-text-dark-2); }

.product-card { background-color: var(--color-bg-light); border-radius: var(--border-radius-xl); border: 1px solid var(--color-border-light); box-shadow: var(--shadow-sm); overflow: hidden; }
.dark .product-card { background-color: var(--color-bg-dark-2); border-color: var(--color-border-dark); }
.product-card-body { padding: 1rem; }
.product-name { font-weight: 700; color: var(--color-text-light-1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dark .product-name { color: var(--color-text-dark-1); }
.product-id { font-size: var(--font-size-sm); color: var(--color-text-light-2); }
.dark .product-id { color: var(--color-text-dark-2); }
.product-details { margin-top: 0.5rem; display: flex; justify-content: space-between; align-items: center; }
.product-price { font-size: var(--font-size-lg); font-weight: 600; color: var(--color-text-light-1); }
.dark .product-price { color: var(--color-text-dark-1); }
.product-card-footer { padding: 0.5rem; background-color: var(--color-bg-light-2); border-top: 1px solid var(--color-border-light); display: flex; justify-content: flex-end; gap: 0.5rem; }
.dark .product-card-footer { background-color: rgba(55,65,81,0.5); border-color: var(--color-border-dark); }
.product-card-footer .material-symbols-outlined { font-size: 1rem; }

.modal-form { display: flex; flex-direction: column; height: 100%; }
.form-grid > *:not(:last-child) { margin-bottom: 1rem; }
.form-group.grid-col-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
.font-semibold { font-weight: 600; }
.text-sm { font-size: var(--font-size-sm); }
.text-gray-500 { color: var(--color-text-light-2); }
.dark .text-gray-500 { color: var(--color-text-dark-2); }
</style>

<script>
    const productModal = document.getElementById('product-modal');
    const stockModal = document.getElementById('stock-modal');
    const searchInput = document.getElementById('product-search-input');

    searchInput.addEventListener('change', () => {
        const url = new URL(window.location);
        url.searchParams.set('search', searchInput.value);
        window.location.href = url.toString();
    });

    function openProductModal(product = null) {
        document.getElementById('product-form').reset();
        if (product) {
            document.getElementById('product-modal-title').textContent = 'Edit Product';
            document.getElementById('product_id').value = product.id;
            document.getElementById('product_name').value = product.name;
            document.getElementById('product_category').value = product.category_id;
            document.getElementById('product_gst').value = product.gstRate;
            document.getElementById('product_price').value = product.price;
            document.getElementById('product_price_unit').value = product.priceUnit;
            document.getElementById('product_stock').value = product.stock;
            document.getElementById('product_reorder').value = product.reorderLevel;
        } else {
            document.getElementById('product-modal-title').textContent = 'Add New Product';
        }
        productModal.classList.remove('hidden');
    }
    
    function closeProductModal() {
        productModal.classList.add('hidden');
    }
    
    function openStockModal(product) {
        document.getElementById('stock_product_id').value = product.id;
        document.getElementById('stock_product_name').textContent = product.name;
        document.getElementById('stock_current_value').textContent = product.stock;
        stockModal.classList.remove('hidden');
    }

    function closeStockModal() {
        stockModal.classList.add('hidden');
    }
</script>