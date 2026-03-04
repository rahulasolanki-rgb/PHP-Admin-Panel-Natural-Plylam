<?php
$search = $_GET['search'] ?? '';
$all_products = get_all_products($pdo, $search);
$all_categories = get_all_categories($pdo);
$category_names = array_column($all_categories, 'name');
$categories = array_merge(['All'], $category_names);

$active_category = $_GET['category'] ?? 'All';

$filtered_products = $all_products;
$product_message = $_SESSION['product_message'] ?? null;
unset($_SESSION['product_message']);

if ($active_category !== 'All') {
    $filtered_products = array_filter($all_products, fn($p) => $p['categoryName'] === $active_category);
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php if ($product_message): ?>
        <div class="mb-4 rounded-lg border px-4 py-3 text-sm <?= ($product_message['type'] ?? '') === 'success' ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200' : 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200' ?>">
            <?= htmlspecialchars($product_message['text'] ?? '') ?>
        </div>
    <?php endif; ?>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Manage your product catalog and inventory.</p>
        </div>
        <button onclick="openProductModal()" title="Add a new product" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-white font-semibold py-2 px-4 rounded-lg shadow-md hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined">add</span>
            Add New Product
        </button>
    </div>

    <!-- Search -->
    <div class="mb-4">
        <input id="product-search-input" type="text" placeholder="Search for products..." value="<?= htmlspecialchars($search) ?>" class="block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <!-- Category Filters -->
    <div class="mb-6 overflow-x-auto no-scrollbar pb-2">
        <div class="flex gap-2">
        <?php foreach($categories as $category): ?>
            <a href="<?= BASE_PATH ?>/index.php?page=products&category=<?= urlencode($category) ?>&search=<?= urlencode($search) ?>" class="flex h-9 shrink-0 items-center justify-center gap-x-2 rounded-lg px-4 text-sm font-semibold whitespace-nowrap <?= $active_category == $category ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600' ?>">
                <?= htmlspecialchars($category) ?>
            </a>
        <?php endforeach; ?>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <?php if (empty($filtered_products)): ?>
            <p class="col-span-full text-center text-gray-500 py-10 dark:text-gray-400">No products found.</p>
        <?php else: ?>
            <?php foreach($filtered_products as $product): ?>
                <?php $product_json = htmlspecialchars(json_encode($product, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden dark:bg-gray-800 dark:border-gray-700">
                    <?php if (!empty($product['primary_image_path'])): ?>
                        <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($product['primary_image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-36 object-cover">
                    <?php else: ?>
                        <div class="w-full h-36 bg-gray-100 dark:bg-gray-700"></div>
                    <?php endif; ?>
                    <div class="p-4">
                        <p class="font-bold text-gray-800 truncate dark:text-gray-200"><?= htmlspecialchars($product['name']) ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($product['id']) ?></p>
                        <div class="mt-2 flex justify-between items-center">
                            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">R1 ₹<?= number_format($product['price_tier_1'] ?? $product['price']) ?></p>
                            <span class="text-xs font-semibold px-2 py-1 rounded-full <?= $product['stock'] <= $product['reorderLevel'] ? 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300' : 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' ?>">
                                <?= $product['stock'] ?> in stock
                            </span>
                        </div>
                    </div>
                    <div class="p-2 bg-gray-50 border-t flex justify-end gap-2 dark:bg-gray-700/50 dark:border-gray-700">
                        <button type="button" title="Adjust stock" data-product='<?= $product_json ?>' onclick="openStockModal(JSON.parse(this.dataset.product))" class="h-8 w-8 flex items-center justify-center rounded-md border border-gray-300 text-gray-600 hover:border-primary hover:text-primary dark:border-gray-600 dark:text-gray-400 dark:hover:border-primary dark:hover:text-primary"><span class="material-symbols-outlined text-base">tune</span></button>
                        <button type="button" title="Edit product" data-product='<?= $product_json ?>' onclick="openProductModal(JSON.parse(this.dataset.product))" class="h-8 w-8 flex items-center justify-center rounded-md border border-gray-300 text-gray-600 hover:border-primary hover:text-primary dark:border-gray-600 dark:text-gray-400 dark:hover:border-primary dark:hover:text-primary"><span class="material-symbols-outlined text-base">edit</span></button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>


<!-- Add/Edit Product Modal -->
<div id="product-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl h-[90vh] flex flex-col overflow-hidden dark:bg-gray-800">
        <form id="product-form" action="<?= BASE_PATH ?>/actions/save_product.php" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
            <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
                <h3 id="product-modal-title" class="text-lg font-bold dark:text-gray-100">Add New Product</h3>
                <button type="button" title="Close" onclick="closeProductModal()" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-6 overflow-y-auto space-y-4 flex-1 min-h-0">
                <input type="hidden" name="id" id="product_id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Product Name</label>
                    <input type="text" name="name" id="product_name" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Primary Image</label>
                        <input type="file" name="primary_image" id="product_primary_image" accept="image/*" class="mt-1 block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:file:bg-gray-600 dark:file:text-gray-100">
                        <p class="text-xs text-gray-500 mt-1 dark:text-gray-400">If not uploaded, it stays blank.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Additional Images</label>
                        <input type="file" name="product_images[]" id="product_images" accept="image/*" multiple class="mt-1 block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:file:bg-gray-600 dark:file:text-gray-100">
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(1, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_1" id="product_price_tier_1" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(2, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_2" id="product_price_tier_2" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(3, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_3" id="product_price_tier_3" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(4, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_4" id="product_price_tier_4" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                </div>
                 <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Category</label>
                        <select name="category_id" id="product_category" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                            <?php foreach($all_categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">GST Rate (%)</label>
                        <select name="gstRate" id="product_gst" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                            <option>5</option>
                            <option>12</option>
                            <option>18</option>
                            <option>28</option>
                        </select>
                    </div>
                </div>
                 <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Base Price (<?= htmlspecialchars(get_pricing_type_label(1, $pdo)) ?>)</label>
                        <input type="number" step="0.01" name="price" id="product_price" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Price Unit</label>
                        <select name="priceUnit" id="product_price_unit" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                            <option value="per piece">Per Piece</option>
                            <option value="per sqft">Per Sq.Ft.</option>
                            <option value="per cft">Per C.Ft.</option>
                        </select>
                    </div>
                </div>
                 <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Current Stock</label>
                        <input type="number" name="stock" id="product_stock" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Reorder Level</label>
                        <input type="number" name="reorderLevel" id="product_reorder" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                    </div>
                </div>
            </div>
            <div class="p-4 bg-gray-50 border-t mt-auto flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
                <button type="button" onclick="closeProductModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
                <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div id="stock-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md dark:bg-gray-800">
         <form action="<?= BASE_PATH ?>/actions/adjust_stock.php" method="POST">
            <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
                <h3 class="text-lg font-bold dark:text-gray-100">Adjust Stock</h3>
                <button type="button" title="Close" onclick="closeStockModal()" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" name="product_id" id="stock_product_id">
                <div>
                    <p class="font-semibold dark:text-gray-200" id="stock_product_name"></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Current Stock: <span id="stock_current_value"></span></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Adjustment (e.g., 50 or -10)</label>
                    <input type="number" name="change" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Reason for Adjustment</label>
                    <input type="text" name="reason" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
            </div>
            <div class="p-4 bg-gray-50 border-t flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
                <button type="button" onclick="closeStockModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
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
        if (window.closeSidebar) window.closeSidebar();
        closeStockModal();
        document.getElementById('product-form').reset();
        document.getElementById('product_primary_image').value = '';
        document.getElementById('product_images').value = '';
        if (product) {
            document.getElementById('product-modal-title').textContent = 'Edit Product';
            document.getElementById('product_id').value = product.id;
            document.getElementById('product_name').value = product.name;
            document.getElementById('product_category').value = product.category_id;
            document.getElementById('product_gst').value = product.gstRate;
            document.getElementById('product_price').value = product.price;
            document.getElementById('product_price_tier_1').value = product.price_tier_1 || product.price;
            document.getElementById('product_price_tier_2').value = product.price_tier_2 || product.price;
            document.getElementById('product_price_tier_3').value = product.price_tier_3 || product.price;
            document.getElementById('product_price_tier_4').value = product.price_tier_4 || product.price;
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
        if (window.closeSidebar) window.closeSidebar();
        closeProductModal();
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
