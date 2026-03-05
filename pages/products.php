<?php
$search = trim((string)($_GET['search'] ?? ''));
$all_products = get_all_products($pdo, $search);
$all_categories = get_all_categories($pdo);
$category_names = array_column($all_categories, 'name');
$categories = array_merge(['All'], $category_names);

$active_category = (string)($_GET['category'] ?? 'All');
$filtered_products = $all_products;
if ($active_category !== 'All') {
    $filtered_products = array_values(array_filter($all_products, static fn($product) => ($product['categoryName'] ?? '') === $active_category));
}

$product_message = $_SESSION['product_message'] ?? null;
unset($_SESSION['product_message']);
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" id="products-page-root">
    <?php if ($product_message): ?>
        <div class="mb-4 rounded-lg border px-4 py-3 text-sm <?= ($product_message['type'] ?? '') === 'success' ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200' : 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200' ?>">
            <?= htmlspecialchars((string)($product_message['text'] ?? '')) ?>
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
        <p class="text-sm text-gray-500 dark:text-gray-400">Manage your product catalog and inventory.</p>
        <button type="button" data-action="open-product-modal" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-white font-semibold py-2 px-4 rounded-lg shadow-md hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined">add</span>
            Add New Product
        </button>
    </div>

    <div class="mb-4">
        <input id="product-search-input" type="text" placeholder="Search for products..." value="<?= htmlspecialchars($search) ?>" class="block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div class="mb-6 overflow-x-auto no-scrollbar pb-2">
        <div class="flex gap-2">
            <?php foreach ($categories as $category): ?>
                <a href="<?= BASE_PATH ?>/index.php?page=products&category=<?= urlencode($category) ?>&search=<?= urlencode($search) ?>" class="flex h-9 shrink-0 items-center justify-center gap-x-2 rounded-lg px-4 text-sm font-semibold whitespace-nowrap <?= $active_category === $category ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600' ?>">
                    <?= htmlspecialchars($category) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <?php if (empty($filtered_products)): ?>
            <p class="col-span-full text-center text-gray-500 py-10 dark:text-gray-400">No products found.</p>
        <?php else: ?>
            <?php foreach ($filtered_products as $product): ?>
                <?php $product_json = htmlspecialchars(json_encode($product, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>
                <article class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden dark:bg-gray-800 dark:border-gray-700">
                    <?php if (!empty($product['primary_image_path'])): ?>
                        <img src="<?= BASE_PATH ?>/<?= htmlspecialchars((string)$product['primary_image_path']) ?>" alt="<?= htmlspecialchars((string)$product['name']) ?>" class="w-full h-36 object-cover">
                    <?php else: ?>
                        <div class="w-full h-36 bg-gray-100 dark:bg-gray-700"></div>
                    <?php endif; ?>
                    <div class="p-4">
                        <p class="font-bold text-gray-800 truncate dark:text-gray-200"><?= htmlspecialchars((string)$product['name']) ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars((string)$product['id']) ?></p>
                        <div class="mt-2 flex justify-between items-center gap-2">
                            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">R1 ₹<?= number_format((float)($product['price_tier_1'] ?? $product['price'] ?? 0), 2) ?></p>
                            <span class="text-xs font-semibold px-2 py-1 rounded-full <?= ((int)($product['stock'] ?? 0)) <= ((int)($product['reorderLevel'] ?? 0)) ? 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300' : 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' ?>">
                                <?= (int)($product['stock'] ?? 0) ?> in stock
                            </span>
                        </div>
                    </div>
                    <div class="p-2 bg-gray-50 border-t flex justify-end gap-2 dark:bg-gray-700/50 dark:border-gray-700">
                        <button type="button" title="Adjust stock" data-action="open-stock-modal" data-product='<?= $product_json ?>' class="h-8 w-8 flex items-center justify-center rounded-md border border-gray-300 text-gray-600 hover:border-primary hover:text-primary dark:border-gray-600 dark:text-gray-400 dark:hover:border-primary dark:hover:text-primary"><span class="material-symbols-outlined text-base">tune</span></button>
                        <button type="button" title="Edit product" data-action="open-product-modal" data-product='<?= $product_json ?>' class="h-8 w-8 flex items-center justify-center rounded-md border border-gray-300 text-gray-600 hover:border-primary hover:text-primary dark:border-gray-600 dark:text-gray-400 dark:hover:border-primary dark:hover:text-primary"><span class="material-symbols-outlined text-base">edit</span></button>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div id="product-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto" aria-hidden="true">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl h-[92vh] flex flex-col overflow-hidden dark:bg-gray-800">
        <form id="product-form" action="<?= BASE_PATH ?>/actions/save_product.php" method="POST" enctype="multipart/form-data" class="flex h-full flex-col">
            <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
                <h3 id="product-modal-title" class="text-lg font-bold dark:text-gray-100">Add New Product</h3>
                <button type="button" data-action="close-product-modal" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto">
                <input type="hidden" name="id" id="product_id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Product Name</label>
                    <input type="text" name="name" id="product_name" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Primary Image</label>
                        <input type="file" name="primary_image" id="product_primary_image" accept="image/*" class="mt-1 block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:file:bg-gray-600 dark:file:text-gray-100">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Additional Images</label>
                        <input type="file" name="product_images[]" id="product_images" accept="image/*" multiple class="mt-1 block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:file:bg-gray-600 dark:file:text-gray-100">
                    </div>
                </div>
                <div id="product-existing-images" class="hidden">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Existing Gallery Images</p>
                    <div id="product-existing-images-grid" class="mt-2 grid grid-cols-4 gap-2"></div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(1, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_1" id="product_price_tier_1" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(2, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_2" id="product_price_tier_2" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(3, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_3" id="product_price_tier_3" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(4, $pdo)) ?></label><input type="number" step="0.01" name="price_tier_4" id="product_price_tier_4" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Category</label>
                        <select name="category_id" id="product_category" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                            <?php foreach ($all_categories as $cat): ?>
                                <option value="<?= htmlspecialchars((string)$cat['id']) ?>"><?= htmlspecialchars((string)$cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">GST Rate (%)</label>
                        <select name="gstRate" id="product_gst" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                            <option value="5">5</option>
                            <option value="12">12</option>
                            <option value="18">18</option>
                            <option value="28">28</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                <button type="button" data-action="close-product-modal" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
                <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save Product</button>
            </div>
        </form>
    </div>
</div>

<div id="stock-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center p-4" aria-hidden="true">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md dark:bg-gray-800">
        <form action="<?= BASE_PATH ?>/actions/adjust_stock.php" method="POST">
            <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
                <h3 class="text-lg font-bold dark:text-gray-100">Adjust Stock</h3>
                <button type="button" data-action="close-stock-modal" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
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
                <button type="button" data-action="close-stock-modal" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
                <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Adjust Stock</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const root = document.getElementById('products-page-root');
    if (!root) {
        return;
    }

    const productModal = document.getElementById('product-modal');
    const stockModal = document.getElementById('stock-modal');
    const productForm = document.getElementById('product-form');
    const searchInput = document.getElementById('product-search-input');

    const fields = {
        id: document.getElementById('product_id'),
        title: document.getElementById('product-modal-title'),
        name: document.getElementById('product_name'),
        category: document.getElementById('product_category'),
        gst: document.getElementById('product_gst'),
        price: document.getElementById('product_price'),
        tier1: document.getElementById('product_price_tier_1'),
        tier2: document.getElementById('product_price_tier_2'),
        tier3: document.getElementById('product_price_tier_3'),
        tier4: document.getElementById('product_price_tier_4'),
        unit: document.getElementById('product_price_unit'),
        stock: document.getElementById('product_stock'),
        reorder: document.getElementById('product_reorder'),
        primaryImage: document.getElementById('product_primary_image'),
        images: document.getElementById('product_images'),
        existingImagesWrap: document.getElementById('product-existing-images'),
        existingImagesGrid: document.getElementById('product-existing-images-grid'),
    };

    const closeModal = (modal) => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
    };

    const openModal = (modal) => {
        if (window.closeSidebar) {
            window.closeSidebar();
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
    };

    const renderExistingImages = (product) => {
        const images = Array.isArray(product?.images) ? product.images : [];
        fields.existingImagesGrid.innerHTML = '';

        if (images.length === 0) {
            fields.existingImagesWrap.classList.add('hidden');
            return;
        }

        const basePath = <?= json_encode(BASE_PATH, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        images.forEach((image) => {
            const rawPath = String(image?.image_path ?? '').replace(/^\/+/, '');
            if (!rawPath) {
                return;
            }
            const img = document.createElement('img');
            img.src = `${basePath}/${rawPath}`;
            img.alt = 'Product image';
            img.className = 'h-16 w-full rounded-md border border-gray-200 object-cover dark:border-gray-700';
            fields.existingImagesGrid.appendChild(img);
        });

        fields.existingImagesWrap.classList.remove('hidden');
    };

    const resetProductForm = () => {
        productForm.reset();
        fields.id.value = '';
        fields.primaryImage.value = '';
        fields.images.value = '';
        fields.existingImagesGrid.innerHTML = '';
        fields.existingImagesWrap.classList.add('hidden');
    };

    const openProductModal = (product = null) => {
        closeModal(stockModal);
        resetProductForm();

        if (product) {
            fields.title.textContent = 'Edit Product';
            fields.id.value = product.id ?? '';
            fields.name.value = product.name ?? '';
            fields.category.value = product.category_id ?? '';
            fields.gst.value = String(product.gstRate ?? '18');
            fields.price.value = product.price ?? '';
            fields.tier1.value = product.price_tier_1 ?? product.price ?? '';
            fields.tier2.value = product.price_tier_2 ?? product.price ?? '';
            fields.tier3.value = product.price_tier_3 ?? product.price ?? '';
            fields.tier4.value = product.price_tier_4 ?? product.price ?? '';
            fields.unit.value = product.priceUnit ?? 'per piece';
            fields.stock.value = product.stock ?? '';
            fields.reorder.value = product.reorderLevel ?? '';
            renderExistingImages(product);
        } else {
            fields.title.textContent = 'Add New Product';
        }

        openModal(productModal);
    };

    const openStockModal = (product) => {
        closeModal(productModal);
        document.getElementById('stock_product_id').value = product?.id ?? '';
        document.getElementById('stock_product_name').textContent = product?.name ?? '';
        document.getElementById('stock_current_value').textContent = String(product?.stock ?? '0');
        openModal(stockModal);
    };

    searchInput.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('search', searchInput.value.trim());
        window.location.href = url.toString();
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-action]');
        if (!trigger) {
            if (event.target === productModal) closeModal(productModal);
            if (event.target === stockModal) closeModal(stockModal);
            return;
        }

        const action = trigger.dataset.action;
        if (action === 'open-product-modal') {
            const payload = trigger.dataset.product ? JSON.parse(trigger.dataset.product) : null;
            openProductModal(payload);
        }
        if (action === 'close-product-modal') {
            closeModal(productModal);
        }
        if (action === 'open-stock-modal') {
            const payload = trigger.dataset.product ? JSON.parse(trigger.dataset.product) : null;
            openStockModal(payload || {});
        }
        if (action === 'close-stock-modal') {
            closeModal(stockModal);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        closeModal(productModal);
        closeModal(stockModal);
    });

    window.openProductModal = openProductModal;
    window.closeProductModal = () => closeModal(productModal);
    window.openStockModal = openStockModal;
    window.closeStockModal = () => closeModal(stockModal);
})();
</script>
