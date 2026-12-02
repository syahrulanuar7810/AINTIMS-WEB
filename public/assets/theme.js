/* ============================================
   AIN System — Theme Management
   ============================================ */

(function() {
    const ThemeManager = {
        init: function() {
            this.apply('light');
        },

        apply: function(theme) {
            document.documentElement.setAttribute('data-theme', 'light');
            localStorage.setItem('theme', 'light');
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: 'light' } }));
        },

        toggle: function() {
            this.apply('light');
            return 'light';
        }
    };

    window.AINTheme = ThemeManager;
    ThemeManager.init();
})();
