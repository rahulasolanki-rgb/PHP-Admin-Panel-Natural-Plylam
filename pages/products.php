<?php
$search = $_GET['search'] ?? '';
$products = get_all_products($pdo, $search);
$categories = ['All', 'Plywood', 'Timber', 'Veneer'];
$active_category = $_GET['category'] ?? 'All';

$filtered_products = $products;
if ($active_category !== 'All') {
    $filtered_products = array_filter($products, fn($p) => $p['category'] === $active_category);
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Products</h1>
            <p class="text-sm text-gray-500">Manage your product catalog and inventory.</p>
        </div>
        <button onclick="openProductModal()" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-white font-semibold py-2 px-4 rounded-lg shadow-md hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined">add</span>
            Add New Product
        </button>
    </div>

    <!-- Search -->
    <div class="mb-4">
        <input id="product-search-input" type="text" placeholder="Search for products..." value="<?= htmlspecialchars($search) ?>" class="form-input w-full border-gray-300 rounded-lg">
    </div>

    <!-- Category Filters -->
    <div class="mb-4">
        <div class="flex space-x-2 border-b">
        <?php foreach($categories as $category): ?>
            <a href="<?= BASE_PATH ?>/index.php?page=products&category=<?= $category ?>&search=<?= urlencode($search) ?>" class="px-3 py-2 text-sm font-medium <?= $active_category == $category ? 'text-primary border-b-2 border-primary' : 'text-gray-500 hover:text-gray-700' ?>">
                <?= $category ?>
            </a>
        <?php endforeach; ?>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <?php if (empty($filtered_products)): ?>
            <p class="col-span-full text-center text-gray-500 py-10">No products found.</p>
        <?php else: ?>
            <?php foreach($filtered_products as $product): ?>
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="p-4">
                        <p class="font-bold text-gray-800 truncate"><?= htmlspecialchars($product['name']) ?></p>
                        <p class="text-sm text-gray-500"><?= htmlspecialchars($product['id']) ?></p>
                        <div class="mt-2 flex justify-between items-center">
                            <p class="text-lg font-semibold text-gray-900">₹<?= number_format($product['price']) ?></p>
                            <span class="text-xs font-semibold px-2 py-1 rounded-full <?= $product['stock'] <= $product['reorderLevel'] ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' ?>">
                                <?= $product['stock'] ?> in stock
                            </span>
                        </div>
                    </div>
                    <div class="p-2 bg-gray-50 border-t flex justify-end gap-2">
                        <button onclick='openStockModal(<?= json_encode($product) ?>)' class="p-2 text-gray-500 hover:text-primary"><span class="material-symbols-outlined text-base">tune</span></button>
                        <button onclick='openProductModal(<?= json_encode($product) ?>)' class="p-2 text-gray-500 hover:text-primary"><span class="material-symbols-outlined text-base">edit</span></button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>


<!-- Add/Edit Product Modal -->
<div id="product-modal" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col">
        <form id="product-form" action="<?= BASE_PATH ?>/actions/save_product.php" method="POST" class="flex flex-col h-full">
            <div class="flex items-center justify-between p-4 border-b">
                <h3 id="product-modal-title" class="text-lg font-bold">Add New Product</h3>
                <button type="button" onclick="closeProductModal()" class="p-2 rounded-full hover:bg-gray-100"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-6 overflow-y-auto space-y-4">
                <input type="hidden" name="id" id="product_id">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Product Name</label>
                    <input type="text" name="name" id="product_name" class="mt-1 form-input w-full border-gray-300 rounded-lg" required>
                </div>
                 <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Category</label>
                        <select name="category" id="product_category" class="mt-1 form-select w-full border-gray-300 rounded-lg" required>
                            <option>Plywood</option>
                            <option>Timber</option>
                            <option>Veneer</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">GST Rate (%)</label>
                        <select name="gstRate" id="product_gst" class="mt-1 form-select w-full border-gray-300 rounded-lg" required>
                            <option>5</option>
                            <option>12</option>
                            <option>18</option>
                            <option>28</option>
                        </select>
                    </div>
                </div>
                 <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Price</label>
                        <input type="number" step="0.01" name="price" id="product_price" class="mt-1 form-input w-full border-gray-300 rounded-lg" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Price Unit</label>
                        <select name="priceUnit" id="product_price_unit" class="mt-1 form-select w-full border-gray-300 rounded-lg" required>
                            <option value="per piece">Per Piece</option>
                            <option value="per sqft">Per Sq.Ft.</option>
                            <option value="per cft">Per C.Ft.</option>
                        </select>
                    </div>
                </div>
                 <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Current Stock</label>
                        <input type="number" name="stock" id="product_stock" class="mt-1 form-input w-full border-gray-300 rounded-lg" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Reorder Level</label>
                        <input type="number" name="reorderLevel" id="product_reorder" class="mt-1 form-input w-full border-gray-300 rounded-lg" required>
                    </div>
                </div>
            </div>
            <div class="p-4 bg-gray-50 border-t mt-auto flex justify-end">
                <button type="button" onclick="closeProductModal()" class="px-4 py-2 text-sm font-medium bg-white border border-gray-300 rounded-lg">Cancel</button>
                <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div id="stock-modal" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md">
         <form action="<?= BASE_PATH ?>/actions/adjust_stock.php" method="POST">
            <div class="flex items-center justify-between p-4 border-b">
                <h3 class="text-lg font-bold">Adjust Stock</h3>
                <button type="button" onclick="closeStockModal()" class="p-2 rounded-full hover:bg-gray-100"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" name="product_id" id="stock_product_id">
                <div>
                    <p class="font-semibold" id="stock_product_name"></p>
                    <p class="text-sm text-gray-500">Current Stock: <span id="stock_current_value"></span></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Adjustment (e.g., 50 or -10)</label>
                    <input type="number" name="change" class="mt-1 form-input w-full border-gray-300 rounded-lg" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Reason for Adjustment</label>
                    <input type="text" name="reason" class="mt-1 form-input w-full border-gray-300 rounded-lg" required>
                </div>
            </div>
            <div class="p-4 bg-gray-50 border-t flex justify-end">
                <button type="button" onclick="closeStockModal()" class="px-4 py-2 text-sm font-medium bg-white border border-gray-300 rounded-lg">Cancel</button>
                <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Adjust Stock</button>
            </div>
        </form>
    </div>
</div>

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
            document.getElementById('product_category').value = product.category;
            document.getElementById('product_gst').value = product.gstRate;
            document.getElementById('product_price').value = product.price;
            document.getElementById('product_price_unit').value = product.priceUnit;
            document.getElementById('product_stock').value = product.stock;
            document.getElementById('product_reorder').value = product.reorderLevel;
        } else {
            document.getElementById('product-modal-title').textContent = 'Add New Product';
        }
        productModal.classList.remove('hidden');
        productModal.classList.add('flex');
    }
    
    function closeProductModal() {
        productModal.classList.add('hidden');
        productModal.classList.remove('flex');
    }
    
    function openStockModal(product) {
        document.getElementById('stock_product_id').value = product.id;
        document.getElementById('stock_product_name').textContent = product.name;
        document.getElementById('stock_current_value').textContent = product.stock;
        stockModal.classList.remove('hidden');
        stockModal.classList.add('flex');
    }

    function closeStockModal() {
        stockModal.classList.add('hidden');
        stockModal.classList.remove('flex');
    }
</script>