<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');
    const mainContent = document.getElementById('main-content');
    const openSidebarButton = document.getElementById('open-sidebar-btn');
    const closeSidebarButton = document.getElementById('close-sidebar-btn');

    const notificationsPanel = document.getElementById('notifications-panel-container');
    const openNotificationsButton = document.getElementById('open-notifications-btn');

    function openSidebar() {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        backdrop.classList.remove('hidden');
        if (window.innerWidth >= 1024) { // lg breakpoint
             mainContent.style.marginLeft = sidebar.offsetWidth + 'px';
        }
    }

    function closeSidebar() {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        backdrop.classList.add('hidden');
        mainContent.style.marginLeft = '0';
        if (notificationsPanel.classList.contains('hidden')) {
            backdrop.classList.add('hidden');
        }
    }

    function toggleNotifications() {
        const isHidden = notificationsPanel.classList.contains('hidden');
        if (isHidden) {
            notificationsPanel.classList.remove('hidden');
            backdrop.classList.remove('hidden');
        } else {
            notificationsPanel.classList.add('hidden');
            if (sidebar.classList.contains('-translate-x-full')) {
               backdrop.classList.add('hidden');
            }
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
        toggleNotifications();
    });

    // Sidebar behavior on larger screens
    function handleResize() {
        if (window.innerWidth >= 1024) { // Tailwind's lg breakpoint
            openSidebar();
        } else {
            closeSidebar();
        }
    }

    window.addEventListener('resize', handleResize);
    handleResize();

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
            
            // Convert hex to RGB components for the CSS variable
            const hexToRgb = (hex) => {
                const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
                return result ? `${parseInt(result[1], 16)}, ${parseInt(result[2], 16)}, ${parseInt(result[3], 16)}` : null;
            };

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
