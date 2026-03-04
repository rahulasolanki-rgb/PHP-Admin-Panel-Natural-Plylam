<?php
$current_page_title = get_page_title($page);
$show_topbar_title = should_show_topbar_title($page);
?>
<!-- TopAppBar -->
<div class="sticky top-0 z-20 bg-white/80 backdrop-blur-md border-b border-gray-200 dark-surface-soft dark:border-slate-700">
  <div class="relative flex items-center justify-between h-16 px-4">
    <!-- Left side -->
    <div class="flex items-center">
      <button id="open-sidebar-btn" title="Open menu" class="p-2 -ml-2 text-gray-600 hover:text-primary lg:hidden dark:text-gray-400">
        <span class="material-symbols-outlined">menu</span>
      </button>
    </div>
    
    <?php if ($show_topbar_title): ?>
      <!-- Centered Title -->
      <h2 class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 text-lg font-bold leading-tight tracking-[-0.015em] text-gray-900 dark:text-gray-100"><?= htmlspecialchars($current_page_title) ?></h2>
    <?php endif; ?>
    
    <!-- Right side -->
    <div class="flex items-center justify-end">
      <button id="theme-toggle-btn" title="Toggle theme" class="p-2 text-gray-600 rounded-full hover:text-primary dark:text-gray-300 dark:hover:text-primary">
          <span id="theme-toggle-dark-icon" class="material-symbols-outlined hidden">dark_mode</span>
          <span id="theme-toggle-light-icon" class="material-symbols-outlined hidden">light_mode</span>
      </button>
      <button id="open-notifications-btn" title="View notifications" class="relative p-2 text-gray-600 hover:text-primary dark:text-gray-300">
          <span class="material-symbols-outlined">notifications</span>
          <?php if ($unseen_notifications_count > 0): ?>
            <span class="absolute top-1 right-1 block h-2.5 w-2.5 rounded-full bg-red-500 border-2 border-white dark:border-slate-800"></span>
          <?php endif; ?>
      </button>
    </div>
  </div>
</div>