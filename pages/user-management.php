<?php
$users = get_all_users($pdo);
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Manage staff access and roles.</p>
        </div>
        <button onclick="openUserModal()" title="Add a new user" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-white font-semibold py-2 px-4 rounded-lg shadow-md hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined">add</span>
            Add New User
        </button>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto dark:bg-gray-800 dark:border-gray-700">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                    <th class="relative px-6 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                <?php foreach($users as $user): ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900 dark:text-gray-100"><?= htmlspecialchars($user['name']) ?></div>
                        <div class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($user['email']) ?></div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($user['role']) ?></td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $user['status'] == 'Active' ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300' ?>">
                            <?= htmlspecialchars($user['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <button onclick='openDetailModal(<?= $user['id'] ?>)' class="text-primary hover:underline mr-3">View</button>
                        <button onclick='openUserModal(<?= json_encode($user) ?>)' class="text-primary hover:underline">Edit</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit User Modal -->
<div id="user-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-xl max-h-[90vh] overflow-hidden flex flex-col dark:bg-gray-800">
        <form id="user-form" action="<?= BASE_PATH ?>/actions/save_user.php" method="POST" class="flex h-full min-h-0 flex-col">
            <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
                <h3 id="user-modal-title" class="text-lg font-bold dark:text-gray-100">Add New User</h3>
                <button type="button" title="Close" onclick="closeUserModal()" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="flex-1 min-h-0 p-6 space-y-4 overflow-y-auto">
                <input type="hidden" name="id" id="user_id">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="block text-sm font-medium dark:text-gray-300">Full Name</label><input type="text" name="name" id="user_name" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    <div><label class="block text-sm font-medium dark:text-gray-300">Phone</label><input type="text" name="phone" id="user_phone" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></div>
                </div>
                <div><label class="block text-sm font-medium dark:text-gray-300">Email</label><input type="email" name="email" id="user_email" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                <div><label class="block text-sm font-medium dark:text-gray-300">Password (leave blank to keep unchanged)</label><input type="password" name="password" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium dark:text-gray-300">Role</label>
                        <select name="role" id="user_role" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option>Sales Person</option>
                            <option>Manager</option>
                            <option>Admin / Owner</option>
                            <option>Super Admin</option>
                        </select>
                    </div>
                     <div>
                        <label class="block text-sm font-medium dark:text-gray-300">Status</label>
                        <select name="status" id="user_status" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option>Active</option>
                            <option>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="shrink-0 sticky bottom-0 p-4 bg-gray-50 border-t flex justify-end dark:bg-gray-800/50 dark:border-gray-700">
                <button type="button" onclick="closeUserModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
                <button type="submit" class="ml-3 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save User</button>
            </div>
        </form>
    </div>
</div>

<!-- User Detail Modal -->
<div id="user-detail-modal" class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div id="user-detail-content" class="bg-white rounded-xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col dark:bg-gray-800">
        <!-- Content loaded via AJAX -->
    </div>
</div>

<script>
const userModal = document.getElementById('user-modal');
const userDetailModal = document.getElementById('user-detail-modal');
const basePath = <?= json_encode(BASE_PATH) ?>;
const userDetailContent = document.getElementById('user-detail-content');

function openUserModal(user = null) {
    if (window.closeSidebar) window.closeSidebar();
    document.getElementById('user-form').reset();
    if (user) {
        document.getElementById('user-modal-title').textContent = 'Edit User';
        document.getElementById('user_id').value = user.id;
        document.getElementById('user_name').value = user.name;
        document.getElementById('user_phone').value = user.phone || '';
        document.getElementById('user_email').value = user.email || '';
        document.getElementById('user_role').value = user.role;
        document.getElementById('user_status').value = user.status;
    } else {
        document.getElementById('user-modal-title').textContent = 'Add New User';
    }
    userModal.classList.remove('hidden');
    userModal.classList.add('flex');
    document.body.classList.add('overflow-hidden');
}

function closeUserModal() {
    userModal.classList.add('hidden');
    userModal.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
}

async function openDetailModal(userId) {
    if (window.closeSidebar) window.closeSidebar();
    userDetailModal.classList.remove('hidden');
    userDetailModal.classList.add('flex');
    document.body.classList.add('overflow-hidden');
    userDetailContent.innerHTML = '<div class="p-8 text-center dark:text-gray-300">Loading...</div>';
    
    try {
        const response = await fetch(`${basePath}/actions/get_user_details.php?id=${userId}`);
        if (!response.ok) throw new Error('Failed to load user details');
        const html = await response.text();
        userDetailContent.innerHTML = html;
    } catch (e) {
        userDetailContent.innerHTML = '<div class="p-8 text-center text-red-500">Failed to load details.</div>';
    }
}

function closeDetailModal() {
    userDetailModal.classList.add('hidden');
    userDetailModal.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
}
</script>
