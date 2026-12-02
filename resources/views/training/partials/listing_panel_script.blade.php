<script>
    document.querySelectorAll('[data-listing-layout]').forEach(layout => {
        const hideButton = layout.querySelector('.listing-hide');
        const reopenButton = layout.querySelector('.listing-reopen');
        const storageKey = `aintims_${layout.dataset.listingLayout}_listing_collapsed`;

        function setCollapsed(collapsed) {
            layout.classList.toggle('is-listing-collapsed', collapsed);
            hideButton.setAttribute('aria-expanded', String(!collapsed));
            reopenButton.setAttribute('aria-expanded', String(!collapsed));
        }

        try {
            setCollapsed(localStorage.getItem(storageKey) === '1');
        } catch (error) {
            // The panel still works when browser storage is unavailable.
        }

        function toggleListing(collapsed) {
            setCollapsed(collapsed);
            (collapsed ? reopenButton : hideButton).focus();

            try {
                localStorage.setItem(storageKey, collapsed ? '1' : '0');
            } catch (error) {
                // Keep the current layout even if the preference cannot be saved.
            }
        }

        hideButton.addEventListener('click', () => toggleListing(true));
        reopenButton.addEventListener('click', () => toggleListing(false));
    });
</script>
