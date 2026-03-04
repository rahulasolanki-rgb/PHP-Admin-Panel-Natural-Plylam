<?php
// Mock data for settings. In a real app, this would be fetched from the database.
$company_info = get_company_info($pdo);
$tally_config = [
    'ip_address' => $company_info['tally_ip'] ?? '192.168.1.100',
    'port' => $company_info['tally_port'] ?? 9000,
    'company_name' => $company_info['tally_company'] ?? 'Natural Plylam (23-24)'
];
$tally_logs = get_tally_sync_logs($pdo);

$message = null;
if (isset($_SESSION['settings_message'])) {
    $message = $_SESSION['settings_message'];
    unset($_SESSION['settings_message']);
}
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex justify-end items-center mb-6">
        <?php if ($message): ?>
            <div class="px-4 py-2 text-sm rounded-lg <?= $message['type'] === 'success' ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300' ?>">
                <?= htmlspecialchars($message['text']) ?>
            </div>
        <?php endif; ?>
    </div>


    <div id="settings-tabs" data-active-tab="general">
        <!-- Tabs -->
        <div class="border-b border-gray-200 dark:border-gray-700">
            <nav class="-mb-px flex gap-6 overflow-x-auto no-scrollbar" aria-label="Tabs" role="tablist">
                <a href="#" data-tab="general" class="settings-tab shrink-0 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm border-primary text-primary" role="tab" aria-selected="true">General</a>
                <a href="#" data-tab="security" class="settings-tab shrink-0 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-600" role="tab" aria-selected="false">Security</a>
                <a href="#" data-tab="tally" class="settings-tab shrink-0 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-600" role="tab" aria-selected="false">Tally ERP</a>
            </nav>
        </div>

        <!-- General Settings Panel -->
        <div data-tab-panel="general" class="mt-6 space-y-6">
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Company Information</h3>
                <form action="<?= BASE_PATH ?>/actions/save_settings.php" method="POST" class="mt-4 space-y-4">
                    <input type="hidden" name="type" value="general">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Company Name</label>
                        <input type="text" name="company_name" value="<?= htmlspecialchars($company_info['name']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                         <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">GSTIN</label><input type="text" name="gstin" value="<?= htmlspecialchars($company_info['gstin']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></div>
                         <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label><input type="text" name="phone" value="<?= htmlspecialchars($company_info['phone']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Address</label>
                        <textarea name="address" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"><?= htmlspecialchars($company_info['address']) ?></textarea>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg hover:opacity-90 transition-opacity">Save Changes</button>
                    </div>
                </form>
            </div>


            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Pricing Tier Labels</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Set custom names for pricing tiers used across customers, orders, invoices, and products.</p>
                <form action="<?= BASE_PATH ?>/actions/save_settings.php" method="POST" class="mt-4 space-y-4">
                    <input type="hidden" name="type" value="pricing_labels">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tier 1 Label</label><input type="text" name="pricing_label_1" maxlength="50" value="<?= htmlspecialchars($company_info['pricing_labels'][1] ?? 'Retail') ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tier 2 Label</label><input type="text" name="pricing_label_2" maxlength="50" value="<?= htmlspecialchars($company_info['pricing_labels'][2] ?? 'Bulk') ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tier 3 Label</label><input type="text" name="pricing_label_3" maxlength="50" value="<?= htmlspecialchars($company_info['pricing_labels'][3] ?? 'Wholesale') ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tier 4 Label</label><input type="text" name="pricing_label_4" maxlength="50" value="<?= htmlspecialchars($company_info['pricing_labels'][4] ?? 'Distributor') ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white" required></div>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg hover:opacity-90 transition-opacity">Save Pricing Labels</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Security Settings Panel -->
        <div data-tab-panel="security" class="mt-6 hidden">
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Change Password</h3>
                <form action="<?= BASE_PATH ?>/actions/change_password.php" method="POST" class="mt-4 space-y-4">
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Current Password</label>
                        <input type="password" name="current_password" id="current_password" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                     <div>
                        <label for="new_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">New Password</label>
                        <input type="password" name="new_password" id="new_password" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                     <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                    <div class="text-right">
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg">Update Password</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tally ERP Settings Panel -->
        <div data-tab-panel="tally" class="mt-6 space-y-6 hidden">
             <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Tally Configuration</h3>
                 <form action="<?= BASE_PATH ?>/actions/save_settings.php" method="POST" class="mt-4 space-y-4">
                    <input type="hidden" name="type" value="tally">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                         <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">IP Address</label><input type="text" name="tally_ip" value="<?= htmlspecialchars($tally_config['ip_address']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></div>
                         <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Port</label><input type="text" name="tally_port" value="<?= htmlspecialchars($tally_config['port']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></div>
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Company Name</label>
                        <input type="text" name="tally_company" value="<?= htmlspecialchars($tally_config['company_name']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="submit" formaction="<?= BASE_PATH ?>/actions/test_tally_connection.php" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600">Test Connection</button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg hover:opacity-90 transition-opacity">Save Config</button>
                    </div>
                 </form>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Manual Sync</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Select the data you want to sync with Tally immediately.</p>
                <form action="<?= BASE_PATH ?>/actions/sync_tally_data.php" method="POST" class="mt-4">
                    <fieldset class="space-y-3">
                        <legend class="sr-only">Data to sync</legend>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_customers" name="sync_data[]" type="checkbox" value="customers" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary dark:bg-gray-700 dark:border-gray-600"></div><div class="ml-3 text-sm leading-6"><label for="sync_customers" class="font-medium text-gray-900 dark:text-gray-200">Customers</label></div></div>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_products" name="sync_data[]" type="checkbox" value="products" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary dark:bg-gray-700 dark:border-gray-600"></div><div class="ml-3 text-sm leading-6"><label for="sync_products" class="font-medium text-gray-900 dark:text-gray-200">Products</label></div></div>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_orders" name="sync_data[]" type="checkbox" value="orders" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary dark:bg-gray-700 dark:border-gray-600"></div><div class="ml-3 text-sm leading-6"><label for="sync_orders" class="font-medium text-gray-900 dark:text-gray-200">Orders</label></div></div>
                        <div class="relative flex items-start"><div class="flex h-6 items-center"><input id="sync_invoices" name="sync_data[]" type="checkbox" value="invoices" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary dark:bg-gray-700 dark:border-gray-600"></div><div class="ml-3 text-sm leading-6"><label for="sync_invoices" class="font-medium text-gray-900 dark:text-gray-200">Invoices</label></div></div>
                    </fieldset>
                    <div class="mt-6 text-right">
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg shadow-sm hover:opacity-90">Sync Selected Data</button>
                    </div>
                </form>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Sync History</h3>
                <ul class="mt-4 space-y-3">
                <?php foreach($tally_logs as $log): ?>
                    <li class="flex items-center justify-between text-sm">
                        <div>
                            <span class="font-semibold <?= $log['type'] == 'Error' ? 'text-red-600 dark:text-red-400' : 'text-gray-800 dark:text-gray-200' ?>"><?= $log['type'] ?>:</span>
                            <span class="text-gray-700 dark:text-gray-300"><?= htmlspecialchars($log['description']) ?></span>
                        </div>
                        <span class="text-gray-500 dark:text-gray-400"><?= date('d M, Y H:i', strtotime($log['timestamp'])) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabsContainer = document.getElementById('settings-tabs');
    if (!tabsContainer) {
        return;
    }

    const tabButtons = tabsContainer.querySelectorAll('[data-tab]');
    const tabPanels = tabsContainer.querySelectorAll('[data-tab-panel]');

    function setActiveTab(tabName) {
        tabButtons.forEach((button) => {
            const isActive = button.dataset.tab === tabName;
            button.classList.toggle('border-primary', isActive);
            button.classList.toggle('text-primary', isActive);
            button.classList.toggle('border-transparent', !isActive);
            button.classList.toggle('text-gray-500', !isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.tabPanel !== tabName);
        });
    }

    tabButtons.forEach((button) => {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            setActiveTab(button.dataset.tab);
        });
    });

    setActiveTab(tabsContainer.dataset.activeTab || 'general');
});
</script>
