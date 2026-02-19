<?php
// Mock data for settings. In a real app, this would be fetched from the database.
$company_info = get_company_info($pdo);
$tally_config = ['ip_address' => '192.168.1.100', 'port' => 9000, 'company_name' => 'Natural Plylam (23-24)'];
$tally_logs = [['type' => 'Import', 'description' => 'Manual sync triggered.', 'timestamp' => '2024-08-01 10:05:00'], ['type' => 'Error', 'description' => 'Failed to connect.', 'timestamp' => '2024-07-30 11:00:00']];

$message = null;
if (isset($_SESSION['settings_message'])) {
    $message = $_SESSION['settings_message'];
    unset($_SESSION['settings_message']);
}
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Settings</h1>
        <?php if ($message): ?>
            <div class="px-4 py-2 text-sm rounded-lg <?= $message['type'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                <?= htmlspecialchars($message['text']) ?>
            </div>
        <?php endif; ?>
    </div>


    <div x-data="{ activeTab: 'general' }">
        <!-- Tabs -->
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                <a href="#" @click.prevent="activeTab = 'general'" :class="{ 'border-primary text-primary': activeTab === 'general', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'general' }" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">General</a>
                <a href="#" @click.prevent="activeTab = 'security'" :class="{ 'border-primary text-primary': activeTab === 'security', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'security' }" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Security</a>
                <a href="#" @click.prevent="activeTab = 'tally'" :class="{ 'border-primary text-primary': activeTab === 'tally', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'tally' }" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Tally ERP</a>
            </nav>
        </div>

        <!-- General Settings Panel -->
        <div x-show="activeTab === 'general'" class="mt-6 space-y-6">
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">Company Information</h3>
                <form class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Company Name</label>
                        <input type="text" value="<?= htmlspecialchars($company_info['name']) ?>" class="mt-1 form-input w-full border-gray-300 rounded-lg">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                         <div><label class="block text-sm font-medium">GSTIN</label><input type="text" value="<?= htmlspecialchars($company_info['gstin']) ?>" class="mt-1 form-input w-full border-gray-300 rounded-lg"></div>
                         <div><label class="block text-sm font-medium">Phone</label><input type="text" value="<?= htmlspecialchars($company_info['phone']) ?>" class="mt-1 form-input w-full border-gray-300 rounded-lg"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Address</label>
                        <textarea rows="2" class="mt-1 form-textarea w-full border-gray-300 rounded-lg"><?= htmlspecialchars($company_info['address']) ?></textarea>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save Changes</button>
                    </div>
                </form>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">Appearance</h3>
                <div class="mt-4">
                    <label for="theme-color-picker" class="block text-sm font-medium text-gray-700">Theme Color</label>
                    <div class="mt-1 flex items-center gap-4">
                        <input type="color" id="theme-color-picker" value="#135bec" class="w-10 h-10 p-1 border border-gray-300 rounded-lg cursor-pointer">
                        <p class="text-sm text-gray-600">Choose a primary color for the admin panel.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Security Settings Panel -->
        <div x-show="activeTab === 'security'" class="mt-6">
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">Change Password</h3>
                <form action="<?= BASE_PATH ?>/actions/change_password.php" method="POST" class="mt-4 space-y-4">
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
                        <input type="password" name="current_password" id="current_password" required class="mt-1 form-input w-full border-gray-300 rounded-lg">
                    </div>
                     <div>
                        <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                        <input type="password" name="new_password" id="new_password" required class="mt-1 form-input w-full border-gray-300 rounded-lg">
                    </div>
                     <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required class="mt-1 form-input w-full border-gray-300 rounded-lg">
                    </div>
                    <div class="text-right">
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Update Password</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tally ERP Settings Panel -->
        <div x-show="activeTab === 'tally'" class="mt-6 space-y-6">
             <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">Tally Configuration</h3>
                 <form class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                         <div><label class="block text-sm font-medium">IP Address</label><input type="text" value="<?= htmlspecialchars($tally_config['ip_address']) ?>" class="mt-1 form-input w-full border-gray-300 rounded-lg"></div>
                         <div><label class="block text-sm font-medium">Port</label><input type="text" value="<?= htmlspecialchars($tally_config['port']) ?>" class="mt-1 form-input w-full border-gray-300 rounded-lg"></div>
                    </div>
                     <div>
                        <label class="block text-sm font-medium">Company Name</label>
                        <input type="text" value="<?= htmlspecialchars($tally_config['company_name']) ?>" class="mt-1 form-input w-full border-gray-300 rounded-lg">
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg">Test Connection</button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Save Config</button>
                    </div>
                 </form>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">Manual Sync</h3>
                <p class="mt-1 text-sm text-gray-600">Select the data you want to sync with Tally immediately.</p>
                <form class="mt-4">
                    <fieldset class="space-y-3">
                        <legend class="sr-only">Data to sync</legend>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_customers" name="sync_data[]" type="checkbox" value="customers" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"></div><div class="ml-3 text-sm leading-6"><label for="sync_customers" class="font-medium text-gray-900">Customers</label></div></div>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_products" name="sync_data[]" type="checkbox" value="products" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"></div><div class="ml-3 text-sm leading-6"><label for="sync_products" class="font-medium text-gray-900">Products</label></div></div>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_orders" name="sync_data[]" type="checkbox" value="orders" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"></div><div class="ml-3 text-sm leading-6"><label for="sync_orders" class="font-medium text-gray-900">Orders</label></div></div>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_invoices" name="sync_data[]" type="checkbox" value="invoices" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"></div><div class="ml-3 text-sm leading-6"><label for="sync_invoices" class="font-medium text-gray-900">Invoices</label></div></div>
                    </fieldset>
                    <div class="mt-6 text-right">
                        <button type="button" onclick="alert('Syncing selected data...')" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg shadow-sm hover:opacity-90">Sync Selected Data</button>
                    </div>
                </form>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">Sync History</h3>
                <ul class="mt-4 space-y-3">
                <?php foreach($tally_logs as $log): ?>
                    <li class="flex items-center justify-between text-sm">
                        <div>
                            <span class="font-semibold <?= $log['type'] == 'Error' ? 'text-red-600' : 'text-gray-800' ?>"><?= $log['type'] ?>:</span>
                            <span><?= htmlspecialchars($log['description']) ?></span>
                        </div>
                        <span class="text-gray-500"><?= date('d M, Y H:i', strtotime($log['timestamp'])) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>