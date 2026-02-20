<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');
    const openSidebarButton = document.getElementById('open-sidebar-btn');
    const closeSidebarButton = document.getElementById('close-sidebar-btn');

    const notificationsPanel = document.getElementById('notifications-panel-container');
    const openNotificationsButton = document.getElementById('open-notifications-btn');

    window.openSidebar = function() {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
    }

    window.closeSidebar = function() {
        sidebar.classList.add('-translate-x-full');
        if (notificationsPanel.classList.contains('hidden')) {
            backdrop.classList.add('hidden');
        }
    }
    
    window.closeNotifications = function() {
        notificationsPanel.classList.add('hidden');
        if (sidebar.classList.contains('-translate-x-full')) {
            backdrop.classList.add('hidden');
        }
    }

    window.toggleNotifications = function() {
        if (notificationsPanel.classList.contains('hidden')) {
            notificationsPanel.classList.remove('hidden');
            window.closeSidebar();
            backdrop.classList.remove('hidden');
        } else {
            closeNotifications();
        }
    }
    
    openSidebarButton?.addEventListener('click', window.openSidebar);
    closeSidebarButton?.addEventListener('click', window.closeSidebar);
    openNotificationsButton?.addEventListener('click', (e) => {
        e.stopPropagation();
        window.toggleNotifications();
    });
    
    backdrop?.addEventListener('click', () => {
        window.closeSidebar();
        window.closeNotifications();
    });

    // Light/Dark mode toggle logic
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    const lightIcon = document.getElementById('theme-toggle-light-icon');
    const darkIcon = document.getElementById('theme-toggle-dark-icon');

    function applyTheme() {
        if (document.documentElement.classList.contains('dark')) {
            lightIcon.classList.remove('hidden');
            darkIcon.classList.add('hidden');
        } else {
            lightIcon.classList.add('hidden');
            darkIcon.classList.remove('hidden');
        }
    }

    themeToggleBtn?.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        applyTheme();
    });
    
    // Apply theme on initial load
    applyTheme();
});
</script>
</body>
</html>