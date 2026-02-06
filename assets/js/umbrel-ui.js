document.addEventListener('DOMContentLoaded', () => {
    // --- Theme Management ---
    const themeStorageKey = 'umbrel-theme';
    const themeToggleBtn = document.getElementById('themeToggle');
    const body = document.body;

    function getSystemTheme() {
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        // Remove existing theme classes
        body.classList.remove('theme-light', 'theme-dark', 'theme-auto');
        
        if (theme === 'auto') {
            body.classList.add('theme-auto');
            // If auto, we rely on the CSS media query, 
            // but for JS logic if needed, we can check system
            const systemTheme = getSystemTheme();
            // Optional: update specific JS-driven colors if needed (like charts)
        } else {
            body.classList.add(`theme-${theme}`);
        }
        
        localStorage.setItem(themeStorageKey, theme);
        updateToggleIcon(theme);
    }

    function updateToggleIcon(theme) {
        if (!themeToggleBtn) return;
        const icon = themeToggleBtn.querySelector('i');
        if (!icon) return;

        icon.className = '';
        if (theme === 'light') {
            icon.className = 'bi bi-sun-fill';
        } else if (theme === 'dark') {
            icon.className = 'bi bi-moon-stars-fill';
        } else {
            icon.className = 'bi bi-circle-half';
        }
    }

    // Initialize Theme
    const savedTheme = localStorage.getItem(themeStorageKey) || 'auto';
    applyTheme(savedTheme);

    // Toggle Event
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const current = localStorage.getItem(themeStorageKey) || 'auto';
            let next = 'light';
            if (current === 'light') next = 'dark';
            else if (current === 'dark') next = 'auto';
            else next = 'light';
            
            applyTheme(next);
        });
    }

    // --- Dock Logic ---
    const dockItems = document.querySelectorAll('.dock-item');
    const currentPath = window.location.pathname.split('/').pop();

    dockItems.forEach(item => {
        const href = item.getAttribute('href');
        if (!href) return;
        
        // Simple active state match
        if (href === currentPath || (currentPath === '' && href === 'index.php')) {
            item.classList.add('active');
        }

        // Hover scale effect is largely CSS, but we can add sound or bounce here if requested.
        // For now, pure CSS transition is smoother.
    });

    // --- User Dropdown (Vanilla Replacement if Bootstrap fails inside glass) ---
    // Note: Bootstrap JS usually handles this, but if we need custom behavior:
    const userDropdown = document.querySelector('.user-dropdown-toggle');
    if (userDropdown) {
        // Ensuring bootstrap doesn't conflict if we wanted custom, 
        // but let's trust Bootstrap for now since it's loaded in footer.
        // We will just ensure the classes are correct in the HTML.
    }
});
