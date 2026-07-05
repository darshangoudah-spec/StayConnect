// StayConnect Theme Utility
(function() {
    // 1. Immediate execution to prevent flash
    const savedTheme = localStorage.getItem('theme') || 'dark';
    
    const updateIcons = (theme) => {
        const isLight = theme === 'light';
        const sunIcons = document.querySelectorAll('#sunIcon');
        const moonIcons = document.querySelectorAll('#moonIcon');
        
        sunIcons.forEach(icon => {
            icon.style.setProperty('display', isLight ? 'none' : 'block', 'important');
        });
        moonIcons.forEach(icon => {
            icon.style.setProperty('display', isLight ? 'block' : 'none', 'important');
        });
    };

    const applyTheme = (theme) => {
        if (theme === 'light') {
            document.body.classList.add('light-theme');
        } else {
            document.body.classList.remove('light-theme');
        }
        updateIcons(theme);
    };

    if (document.body) {
        applyTheme(savedTheme);
    } else {
        const observer = new MutationObserver((mutations, obs) => {
            if (document.body) {
                applyTheme(savedTheme);
                obs.disconnect();
            }
        });
        observer.observe(document.documentElement, { childList: true, subtree: true });
    }

    window.addEventListener('DOMContentLoaded', () => {
        applyTheme(savedTheme);
        // Observe DOM mutations to dynamically show/hide icons if buttons are rendered/updated
        const observer = new MutationObserver(() => {
            const currentTheme = document.body.classList.contains('light-theme') ? 'light' : 'dark';
            updateIcons(currentTheme);
        });
        observer.observe(document.body, { childList: true, subtree: true });
    });
})();

// 2. Toggle action function
function toggleTheme() {
    const isLight = document.body.classList.contains('light-theme');
    const newTheme = isLight ? 'dark' : 'light';
    
    if (newTheme === 'light') {
        document.body.classList.add('light-theme');
        localStorage.setItem('theme', 'light');
    } else {
        document.body.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
    }

    // Update icons immediately
    const sunIcons = document.querySelectorAll('#sunIcon');
    const moonIcons = document.querySelectorAll('#moonIcon');
    sunIcons.forEach(icon => {
        icon.style.setProperty('display', newTheme === 'light' ? 'none' : 'block', 'important');
    });
    moonIcons.forEach(icon => {
        icon.style.setProperty('display', newTheme === 'light' ? 'block' : 'none', 'important');
    });
}
