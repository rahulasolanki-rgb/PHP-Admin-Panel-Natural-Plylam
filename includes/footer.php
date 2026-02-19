<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');
    const openSidebarButton = document.getElementById('open-sidebar-btn');
    const closeSidebarButton = document.getElementById('close-sidebar-btn');

    const notificationsPanel = document.getElementById('notifications-panel-container');
    const openNotificationsButton = document.getElementById('open-notifications-btn');

    function openSidebar() {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
    }

    function closeSidebar() {
        sidebar.classList.add('-translate-x-full');
        if (notificationsPanel.classList.contains('hidden')) {
            backdrop.classList.add('hidden');
        }
    }
    
    function closeNotifications() {
        notificationsPanel.classList.add('hidden');
        if (sidebar.classList.contains('-translate-x-full')) {
            backdrop.classList.add('hidden');
        }
    }

    function toggleNotifications() {
        if (notificationsPanel.classList.contains('hidden')) {
            notificationsPanel.classList.remove('hidden');
            backdrop.classList.remove('hidden');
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

    // Theme color picker logic
    const colorPicker = document.getElementById('theme-color-picker');
    if (colorPicker) {
        // Set initial value from localStorage
        const savedColor = localStorage.getItem('themeColor');
        if(savedColor) {
            colorPicker.value = savedColor;
        }

        colorPicker.addEventListener('input', (event) => {
            const newColor = event.target.value;
            localStorage.setItem('themeColor', newColor);
            
            // Uses global hexToRgb function from header.php
            const rgbColor = hexToRgb(newColor);
            if (rgbColor) {
                document.documentElement.style.setProperty('--color-primary', rgbColor);
            }
        });
    }
});
</script>
</body>
</html>