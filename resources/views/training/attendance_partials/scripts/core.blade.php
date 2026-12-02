<script>
    // Bulletproof dynamic base URL aligned with global window.APP_BASE_PATH
    function getAppBaseUrl() {
        if (typeof window !== 'undefined' && window.APP_BASE_PATH) {
            return window.APP_BASE_PATH;
        }
        if (typeof window !== 'undefined' && window.location && window.location.pathname) {
            const p = window.location.pathname;
            const pLower = p.toLowerCase();
            const trIdx = pLower.indexOf('/training');
            if (trIdx > 0) {
                return p.substring(0, trIdx);
            }
            if (pLower.startsWith('/aintimsystem/') || pLower === '/aintimsystem') {
                return p.substring(0, 13);
            }
            if (pLower.startsWith('/aintims/') || pLower === '/aintims') {
                return p.substring(0, 8);
            }
        }
        return (typeof window !== 'undefined' && window.APP_BASE_PATH) ? window.APP_BASE_PATH : "{{ rtrim(request()->getBaseUrl(), '/') }}";
    }

    function appUrl(path) {
        const cleanPath = path.startsWith('/') ? path : '/' + path;
        const base = getAppBaseUrl();
        if (base && !cleanPath.startsWith(base + '/') && cleanPath !== base) {
            return base + cleanPath;
        }
        return cleanPath;
    }

    // Session selection variables (aligned with HG07)
    let currentSessionTRS = '{{ $training ? $training->TRS : "" }}';
    let sessionsArray = [];
    let currentPage = 1;
    const itemsPerPage = 6;
    let participants = [];
    const PUBLIC_PORTAL_URL = "{{ config('app.public_portal_url') && config('app.public_portal_url') !== 'http://localhost' ? rtrim(config('app.public_portal_url'), '/') : '' }}";

function getPortalBaseUrl() {
    // Use the explicitly configured public portal URL (online, internet-reachable portal)
    // so QR codes remain scannable from staff devices outside the office network.
    if (PUBLIC_PORTAL_URL && PUBLIC_PORTAL_URL.trim() !== '') {
        return PUBLIC_PORTAL_URL.replace(/\/+$/, '');
    }
    // Fallback: derive from the current browser origin + base path (dev / localhost only)
    return window.location.origin + getAppBaseUrl();
}

    function adjustMainCardsHeight() {
        const rowEl = document.querySelector('.hg08-main-row') || document.querySelector('.ht07-main-row');
        if (!rowEl) return;
        
        const zoom = parseFloat(document.documentElement.style.zoom) || 1;
        const rect = rowEl.getBoundingClientRect();
        const topOffset = rect.top;
        const viewportHeight = window.innerHeight;
        const remainingScreenHeight = viewportHeight - topOffset - 8;
        const compensatedHeight = remainingScreenHeight / zoom;
        
        if (compensatedHeight > 250) {
            rowEl.style.setProperty('height', compensatedHeight + 'px', 'important');
        }
    }

    window.addEventListener('resize', adjustMainCardsHeight);
    window.addEventListener('load', adjustMainCardsHeight);
    setTimeout(adjustMainCardsHeight, 50);

    document.addEventListener('DOMContentLoaded', function() {
        const dateInputs = $('input[type="date"]');
        dateInputs.on('input change', function() {
            if ($(this).val()) {
                $(this).addClass('has-value');
            } else {
                $(this).removeClass('has-value');
            }
        });
        // Run initial check
        dateInputs.each(function() {
            if ($(this).val()) {
                $(this).addClass('has-value');
            } else {
                $(this).removeClass('has-value');
            }
        });
    });

</script>
