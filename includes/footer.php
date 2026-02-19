<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');
    const openSidebarButton = document.getElementById('open-sidebar-btn');
    const closeSidebarButton = document.getElementById('close-sidebar-btn');

    const notificationsPanel = document.getElementById('notifications-panel-container');
    const openNotificationsButton = document.getElementById('open-notifications-btn');

    function openSidebar() {
        if (sidebar) sidebar.style.transform = 'translateX(0)';
        if (backdrop) backdrop.classList.remove('hidden');
    }

    function closeSidebar() {
        if (sidebar) sidebar.style.transform = 'translateX(-100%)';
        if (notificationsPanel && notificationsPanel.classList.contains('hidden')) {
            if (backdrop) backdrop.classList.add('hidden');
        }
    }
    
    function closeNotifications() {
        if (notificationsPanel) notificationsPanel.classList.add('hidden');
        if (sidebar && sidebar.style.transform === 'translateX(-100%)') {
           if (backdrop) backdrop.classList.add('hidden');
        }
    }

    function toggleNotifications() {
        if (notificationsPanel.classList.contains('hidden')) {
            notificationsPanel.classList.remove('hidden');
            if (backdrop) backdrop.classList.remove('hidden');
        } else {
            closeNotifications();
        }
    }
    
    openSidebarButton?.addEventListener('click', openSidebar);
    closeSidebarButton?.addEventListener('click', closeSidebar);
    openNotificationsButton?.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleNotifications();
    });
    
    backdrop?.addEventListener('click', () => {
        closeSidebar();
        closeNotifications();
    });

    // Light/Dark mode toggle logic
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    const lightIcon = document.getElementById('theme-toggle-light-icon');
    const darkIcon = document.getElementById('theme-toggle-dark-icon');

    function applyTheme() {
        if (document.documentElement.classList.contains('dark')) {
            if(lightIcon) lightIcon.classList.remove('hidden');
            if(darkIcon) darkIcon.classList.add('hidden');
        } else {
            if(lightIcon) lightIcon.classList.add('hidden');
            if(darkIcon) darkIcon.classList.remove('hidden');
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