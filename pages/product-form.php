<?php
ensure_product_media_schema($pdo);
$product_id = trim((string)($_GET['id'] ?? ''));
$all_categories = get_all_categories($pdo);
$product = null;

if ($product_id !== '') {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    if ($product) {
        $product['images'] = get_product_images($pdo, $product_id);
    }
}

$is_edit = (bool)$product;
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100"><?= $is_edit ? 'Edit Product' : 'Add New Product' ?></h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Manage product details and images on this page.</p>
        </div>
        <a href="<?= BASE_PATH ?>/index.php?page=products" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Back to Products</a>
    </div>

    <form action="<?= BASE_PATH ?>/actions/save_product.php" method="POST" enctype="multipart/form-data" class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700">
        <div class="p-6 space-y-6">
            <input type="hidden" name="id" value="<?= htmlspecialchars((string)($product['id'] ?? '')) ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Product Name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars((string)($product['name'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Category</label>
                    <select name="category_id" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                        <option value="">Select category</option>
                        <?php foreach ($all_categories as $cat): ?>
                            <option value="<?= htmlspecialchars((string)$cat['id']) ?>" <?= ((string)($product['category_id'] ?? '') === (string)$cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars((string)$cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">GST Rate (%)</label>
                    <select name="gstRate" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                        <?php foreach (['5','12','18','28'] as $gst): ?>
                            <option value="<?= $gst ?>" <?= ((string)($product['gstRate'] ?? '18') === $gst) ? 'selected' : '' ?>><?= $gst ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Price Unit</label>
                    <select name="priceUnit" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                        <?php foreach (['per piece' => 'Per Piece', 'per sqft' => 'Per Sq.Ft.', 'per cft' => 'Per C.Ft.'] as $value => $label): ?>
                            <option value="<?= $value ?>" <?= ((string)($product['priceUnit'] ?? 'per piece') === $value) ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Base Price (<?= htmlspecialchars(get_pricing_type_label(1, $pdo)) ?>)</label>
                    <input type="number" step="0.01" name="price" value="<?= htmlspecialchars((string)($product['price'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(1, $pdo)) ?> Price</label>
                    <input type="number" step="0.01" name="price_tier_1" value="<?= htmlspecialchars((string)($product['price_tier_1'] ?? $product['price'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(2, $pdo)) ?> Price</label>
                    <input type="number" step="0.01" name="price_tier_2" value="<?= htmlspecialchars((string)($product['price_tier_2'] ?? $product['price'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(3, $pdo)) ?> Price</label>
                    <input type="number" step="0.01" name="price_tier_3" value="<?= htmlspecialchars((string)($product['price_tier_3'] ?? $product['price'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300"><?= htmlspecialchars(get_pricing_type_label(4, $pdo)) ?> Price</label>
                    <input type="number" step="0.01" name="price_tier_4" value="<?= htmlspecialchars((string)($product['price_tier_4'] ?? $product['price'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Current Stock</label>
                    <input type="number" name="stock" value="<?= htmlspecialchars((string)($product['stock'] ?? '0')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Reorder Level</label>
                    <input type="number" name="reorderLevel" value="<?= htmlspecialchars((string)($product['reorderLevel'] ?? '0')) ?>" class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Primary Image</label>
                    <input type="file" name="primary_image" accept="image/*" class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gallery Images</label>
                    <input type="file" name="product_images[]" accept="image/*" multiple class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300">
                </div>
            </div>

            <?php if (!empty($product['primary_image_path']) || !empty($product['images'])): ?>
                <div class="space-y-3">
                    <?php if (!empty($product['primary_image_path'])): ?>
                        <div>
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Current Primary Image</p>
                            <img src="<?= BASE_PATH ?>/<?= htmlspecialchars((string)$product['primary_image_path']) ?>" alt="Primary image" class="h-28 w-28 rounded border border-gray-200 object-cover dark:border-gray-700">
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($product['images'])): ?>
                        <div>
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Current Gallery</p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <?php foreach ($product['images'] as $image): ?>
                                    <img src="<?= BASE_PATH ?>/<?= htmlspecialchars((string)$image['image_path']) ?>" alt="Gallery image" class="h-20 w-full rounded border border-gray-200 object-cover dark:border-gray-700">
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="p-4 bg-gray-50 border-t flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
            <a href="<?= BASE_PATH ?>/index.php?page=products" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</a>
            <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save Product</button>
        </div>
    </form>
</div>
