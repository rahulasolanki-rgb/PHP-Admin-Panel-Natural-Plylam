<?php
$bottom_nav_items = get_bottom_nav_items();
$current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!-- Bottom Navigation Bar -->
<div id="bottom-nav" class="fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-lg border-t border-gray-200 px-2 py-3 flex justify-around items-start z-20 lg:hidden dark:bg-gray-800/90 dark:border-gray-700">
  <?php foreach ($bottom_nav_items as $item): ?>
    <?php if (can_access($current_user['role'], $item['id'])): ?>
      <?php
        $is_active = $current_page === $item['id'];
        $text_class = $is_active ? 'text-primary' : 'text-gray-500 dark:text-gray-400';
        $font_class = $is_active ? 'font-bold' : 'font-medium';
        $fill_style = ($is_active && $item['filled']) ? "font-variation-settings: 'FILL' 1;" : '';
      ?>
      <a href="<?= BASE_PATH ?>/index.php?page=<?= $item['id'] ?>" class="flex flex-col items-center gap-1 w-16 <?= $text_class ?>">
        <span class="material-symbols-outlined <?= $item['colorClass'] ?>" style="<?= $fill_style ?>">
          <?= $item['icon'] ?>
        </span>
        <span class="text-[10px] <?= $font_class ?>"><?= $item['name'] ?></span>
      </a>
    <?php endif; ?>
  <?php endforeach; ?>
</div>