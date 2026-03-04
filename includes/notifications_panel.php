<div class="fixed inset-0 z-50" onclick="document.getElementById('notifications-panel-container').classList.add('hidden'); document.getElementById('backdrop').classList.add('hidden');">
  <div class="absolute top-4 right-4 w-full max-w-sm bg-white rounded-xl shadow-lg border border-gray-200 dark-surface dark:border-slate-700" onclick="event.stopPropagation()">
      <!-- Panel Header -->
      <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-slate-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Notifications</h3>
        <div class="flex items-center gap-2">
            <?php if(count($notifications) > 0): ?>
                <?php $redirect_uri = urlencode($_SERVER['REQUEST_URI'] ?? (BASE_PATH . '/index.php?page=dashboard')); ?>
                <a href="<?= BASE_PATH ?>/actions/clear_notifications.php?redirect=<?= $redirect_uri ?>" class="text-sm font-medium text-primary hover:opacity-80">
                    Clear All
                </a>
            <?php endif; ?>
            <button title="Close notifications" onclick="document.getElementById('notifications-panel-container').classList.add('hidden'); document.getElementById('backdrop').classList.add('hidden');" class="text-gray-400 hover:text-gray-600 dark:text-gray-400 dark:hover:text-gray-200">
              <span class="material-symbols-outlined">close</span>
            </button>
        </div>
      </div>

      <!-- Notifications List -->
      <div class="max-h-96 overflow-y-auto">
        <?php if(count($notifications) === 0): ?>
          <div class="text-center py-12 text-gray-500 dark:text-gray-400">
            <span class="material-symbols-outlined text-5xl">notifications_off</span>
            <p class="mt-2 font-semibold">No new notifications</p>
            <p class="text-sm">You're all caught up!</p>
          </div>
        <?php else: ?>
          <?php foreach($notifications as $notification): ?>
            <?php $details = get_notification_details($notification['type']); ?>
            <a href="<?= BASE_PATH ?>/index.php?page=<?= htmlspecialchars($notification['link'] ?? '#') ?>" class="flex items-start gap-4 p-4 border-b border-gray-100 hover:bg-gray-50 cursor-pointer dark:border-slate-700 dark:hover:bg-gray-700/50">
              <!-- Icon -->
              <div class="relative flex-shrink-0">
                <div class="w-10 h-10 rounded-full flex items-center justify-center <?= htmlspecialchars($details['colorClass']) ?>">
                  <span class="material-symbols-outlined"><?= htmlspecialchars($details['icon']) ?></span>
                </div>
                <?php if(!$notification['seen']): ?>
                  <span class="absolute top-0 right-0 block h-2.5 w-2.5 rounded-full bg-blue-500 border-2 border-white dark:border-slate-800"></span>
                <?php endif; ?>
              </div>
              <!-- Message and Time -->
              <div class="flex-grow">
                <p class="text-sm text-gray-700 dark:text-gray-300"><?= htmlspecialchars($notification['message']) ?></p>
                <p class="text-xs text-gray-400 mt-1"><?= date('M d, Y, h:i A', strtotime($notification['timestamp'])) ?></p>
              </div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
  </div>
</div>