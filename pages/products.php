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
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" id="products-page-root">
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
        <p class="text-sm text-gray-500 dark:text-gray-400">Manage your product catalog and inventory.</p>
        <a href="<?= BASE_PATH ?>/index.php?page=product-form" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-white font-semibold py-2 px-4 rounded-lg shadow-md hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined">add</span>
            Add New Product
        </a>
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

                    <?php if (!empty($product['images'])): ?>
                        <div class="px-2 pt-2 grid grid-cols-4 gap-1">
                            <?php foreach (array_slice($product['images'], 0, 4) as $image): ?>
                                <img src="<?= BASE_PATH ?>/<?= htmlspecialchars((string)$image['image_path']) ?>" alt="Product image" class="h-10 w-full rounded border border-gray-200 object-cover dark:border-gray-700">
                            <?php endforeach; ?>
                        </div>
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
                        <a href="<?= BASE_PATH ?>/index.php?page=product-form&id=<?= urlencode((string)$product['id']) ?>" title="Edit product" class="h-8 w-8 flex items-center justify-center rounded-md border border-gray-300 text-gray-600 hover:border-primary hover:text-primary dark:border-gray-600 dark:text-gray-400 dark:hover:border-primary dark:hover:text-primary"><span class="material-symbols-outlined text-base">edit</span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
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
    if (!root) return;

    const stockModal = document.getElementById('stock-modal');
    const searchInput = document.getElementById('product-search-input');

    const closeModal = (modal) => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    const openStockModal = (product) => {
        document.getElementById('stock_product_id').value = product?.id ?? '';
        document.getElementById('stock_product_name').textContent = product?.name ?? '';
        document.getElementById('stock_current_value').textContent = String(product?.stock ?? '0');
        stockModal.classList.remove('hidden');
        stockModal.classList.add('flex');
    };

    searchInput.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('search', searchInput.value.trim());
        window.location.href = url.toString();
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-action]');
        if (!trigger) {
            if (event.target === stockModal) closeModal(stockModal);
            return;
        }

        const action = trigger.dataset.action;
        if (action === 'open-stock-modal') {
            const payload = trigger.dataset.product ? JSON.parse(trigger.dataset.product) : null;
            openStockModal(payload || {});
        }
        if (action === 'close-stock-modal') {
            closeModal(stockModal);
        }
    });
})();
</script>
