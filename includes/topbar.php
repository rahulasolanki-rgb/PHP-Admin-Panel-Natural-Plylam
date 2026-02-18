<?php
$current_page_title = get_page_title($page);
?>
<!-- TopAppBar -->
<div class="sticky top-0 z-20 bg-white/80 backdrop-blur-md border-b border-gray-200 lg:ml-72">
  <div class="flex items-center p-4 pb-2 justify-between">
    <div class="flex w-12 shrink-0 items-center">
      <button id="open-sidebar-btn" class="p-2 -ml-2 text-gray-600 hover:text-primary lg:hidden">
        <span class="material-symbols-outlined">menu</span>
      </button>
    </div>
    <h2 class="text-lg font-bold leading-tight tracking-[-0.015em] flex-1 text-center"><?= htmlspecialchars($current_page_title) ?></h2>
    <div class="flex w-12 items-center justify-end">
      <button id="open-notifications-btn" class="relative p-2 text-gray-600 hover:text-primary">
          <span class="material-symbols-outlined">notifications</span>
          <?php if ($unseen_notifications_count > 0): ?>
            <span class="absolute top-1 right-1 block h-2.5 w-2.5 rounded-full bg-red-500 border-2 border-white"></span>
          <?php endif; ?>
      </button>
    </div>
  </div>
</div>
