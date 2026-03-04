<?php
$sidebar_nav_items = get_sidebar_nav_items();
$current_page = $_GET['page'] ?? 'dashboard';

// Defensive dedupe: if nav items are accidentally repeated upstream,
// keep only the first entry per page id to avoid duplicate sidebar links.
$unique_sidebar_items = [];
foreach ($sidebar_nav_items as $item) {
    if (!isset($unique_sidebar_items[$item['id']])) {
        $unique_sidebar_items[$item['id']] = $item;
    }
}
?>

<aside
  id="sidebar"
  class="fixed inset-y-0 left-0 z-40 w-72 bg-white border-r border-gray-200 transform transition-transform duration-300 ease-in-out flex flex-col -translate-x-full lg:translate-x-0 dark-surface dark:border-slate-700"
  aria-label="Primary"
>
  <div class="flex items-center justify-between p-4 border-b dark:border-slate-700">
    <div class="flex items-center gap-3 min-w-0">
      <?php if (!empty($company_info['logoUrl'])): ?>
        <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($company_info['logoUrl']) ?>" alt="Company Logo" class="h-8 w-8 rounded-md object-cover shrink-0">
      <?php else: ?>
        <div class="h-8 w-8 rounded-md bg-primary/10 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-primary">business_center</span>
        </div>
      <?php endif; ?>
      <h2 class="text-xl font-bold text-primary truncate"><?= htmlspecialchars($company_info['name'] ?? 'Timber Inc.') ?></h2>
    </div>
    <button id="close-sidebar-btn" title="Close menu" class="p-2 text-gray-500 hover:text-primary rounded-full lg:hidden dark:text-gray-400">
      <span class="material-symbols-outlined">close</span>
    </button>
  </div>

  <nav class="mt-4 flex flex-col flex-grow overflow-y-auto pb-4" aria-label="Sidebar navigation">
    <?php foreach ($unique_sidebar_items as $item): ?>
      <?php if (can_access($current_user['role'], $item['id'])): ?>
        <?php
          $is_active = $current_page === $item['id'];
          $active_class = $is_active ? 'bg-primary/10 text-primary font-bold border-r-4 border-primary dark:bg-primary/20' : 'font-medium';
        ?>
        <a
          href="<?= BASE_PATH ?>/index.php?page=<?= $item['id'] ?>"
          title="<?= $item['name'] ?>"
          class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100 hover:text-primary cursor-pointer transition-colors dark:text-gray-300 dark:hover:bg-slate-700/70 <?= $active_class ?>"
        >
          <span class="material-symbols-outlined mr-4 <?= $item['colorClass'] ?>"><?= $item['icon'] ?></span>
          <span><?= $item['name'] ?></span>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>

  <div class="p-4 border-t border-gray-200 dark:border-slate-700">
    <a href="<?= BASE_PATH ?>/actions/logout.php" title="Logout"
      class="flex items-center px-4 py-3 text-gray-700 hover:bg-red-50 hover:text-red-600 rounded-lg cursor-pointer transition-colors font-medium dark:text-gray-300 dark:hover:bg-red-900/40 dark:hover:text-red-400">
      <span class="material-symbols-outlined mr-3 text-red-500">logout</span>
      <span>Logout</span>
    </a>
  </div>
</aside>
