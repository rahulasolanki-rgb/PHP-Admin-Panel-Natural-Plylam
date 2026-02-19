<?php
$all_categories = get_all_categories($pdo);

$message = null;
if (isset($_SESSION['category_message'])) {
    $message = $_SESSION['category_message'];
    unset($_SESSION['category_message']);
}
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Add, edit, or remove product categories.</p>
        </div>
        <button onclick="openCategoryModal()" title="Add a new category" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-white font-semibold py-2 px-4 rounded-lg shadow-md hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined">add</span>
            Add New Category
        </button>
    </div>

    <?php if ($message): ?>
        <div class="mb-4 px-4 py-3 text-sm rounded-lg <?= $message['type'] === 'success' ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <!-- Categories Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto dark:bg-gray-800 dark:border-gray-700">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Category Name</th>
                    <th class="relative px-6 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                <?php foreach($all_categories as $category): ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100"><?= htmlspecialchars($category['name']) ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <button onclick='openCategoryModal(<?= json_encode($category) ?>)' class="text-primary hover:underline mr-4">Edit</button>
                        <button onclick='openDeleteModal(<?= json_encode($category) ?>)' class="text-red-600 hover:underline dark:text-red-400">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Category Modal -->
<div id="category-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md dark:bg-gray-800">
        <form id="category-form" action="<?= BASE_PATH ?>/actions/save_category.php" method="POST">
            <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
                <h3 id="category-modal-title" class="text-lg font-bold dark:text-gray-100">Add New Category</h3>
                <button type="button" title="Close" onclick="closeCategoryModal()" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-6">
                <input type="hidden" name="id" id="category_id">
                <div>
                    <label class="block text-sm font-medium dark:text-gray-300">Category Name</label>
                    <input type="text" name="name" id="category_name" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required>
                </div>
            </div>
            <div class="p-4 bg-gray-50 border-t flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
                <button type="button" onclick="closeCategoryModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
                <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save Category</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm dark:bg-gray-800">
        <form action="<?= BASE_PATH ?>/actions/delete_category.php" method="POST">
            <div class="p-6 text-center">
                <input type="hidden" name="id" id="delete_category_id">
                <span class="material-symbols-outlined text-5xl text-red-500">warning</span>
                <h3 class="mt-2 text-lg font-bold dark:text-gray-100">Confirm Deletion</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Are you sure you want to delete the category "<span id="delete_category_name" class="font-semibold"></span>"? This action cannot be undone.</p>
            </div>
            <div class="p-4 bg-gray-50 flex justify-center gap-3 dark:bg-gray-800/50 dark:border-t dark:border-gray-700">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
const categoryModal = document.getElementById('category-modal');
const deleteModal = document.getElementById('delete-modal');

function openCategoryModal(category = null) {
    if (window.closeSidebar) window.closeSidebar();
    document.getElementById('category-form').reset();
    if (category) {
        document.getElementById('category-modal-title').textContent = 'Edit Category';
        document.getElementById('category_id').value = category.id;
        document.getElementById('category_name').value = category.name;
    } else {
        document.getElementById('category-modal-title').textContent = 'Add New Category';
    }
    categoryModal.classList.remove('hidden');
    categoryModal.classList.add('flex');
}

function closeCategoryModal() {
    categoryModal.classList.add('hidden');
    categoryModal.classList.remove('flex');
}

function openDeleteModal(category) {
    if (window.closeSidebar) window.closeSidebar();
    document.getElementById('delete_category_id').value = category.id;
    document.getElementById('delete_category_name').textContent = category.name;
    deleteModal.classList.remove('hidden');
    deleteModal.classList.add('flex');
}

function closeDeleteModal() {
    deleteModal.classList.add('hidden');
    deleteModal.classList.remove('flex');
}
</script>