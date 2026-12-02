<script>
    let isEditMode = false;
    let currentSessionTRS = '';
    let sessionRoster = [];
    let sessionsArray = [];
    let currentPage = 1;
    const itemsPerPage = 8;
    let originalSessionData = null;
    let originalRosterJSON = '';

    // Live Clock for workstation feel

    function updateClock() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('en-GB', { hour12: false });
        const clockEl = document.getElementById('clock');
        if (clockEl) {
            clockEl.innerText = timeStr;
        }
    }
    setInterval(updateClock, 1000);
    updateClock();

    // Update labels helper for Postponed status
    function updateDateLabels() {
        var statusVal = $('#Status').val();
        if (statusVal === 'POSTPONED') {
            $('#lblTSDate').text('Select New Date');
            $('#lblTEDate').text('Select End Date');
        } else {
            $('#lblTSDate').text('Start Date');
            $('#lblTEDate').text('End Date');
        }
    }


    function showCursorTip(e, text) {
        $('.cursor-tip').remove();

        const tip = $('<div class="cursor-tip"></div>').text(text);
        tip.css({
            position: 'absolute',
            top: (e.pageY - 15) + 'px',
            left: (e.pageX + 15) + 'px',
            backgroundColor: '#111827',
            color: '#ffffff',
            padding: '8px 14px',
            borderRadius: '6px',
            fontSize: '11px',
            fontWeight: '600',
            border: '1.5px solid #ff9f43',
            boxShadow: '0 4px 12px rgba(255, 159, 67, 0.35)',
            zIndex: 99999,
            pointerEvents: 'none',
            opacity: 0,
            transform: 'translateY(5px)',
            transition: 'all 0.2s ease-out'
        });

        $('body').append(tip);

        // Force reflow
        tip[0].offsetHeight;

        tip.css({
            opacity: 1,
            transform: 'translateY(0)'
        });

        setTimeout(function() {
            tip.css({
                opacity: 0,
                transform: 'translateY(-5px)'
            });
            setTimeout(function() {
                tip.remove();
            }, 200);
        }, 2000);
    }

    // Dynamic 3 Main Cards Screen Height Sizing
    function adjustMainCardsHeight() {
        const rowEl = document.querySelector('.ht07-main-row');
        if (!rowEl) return;
        
        const zoom = parseFloat(document.documentElement.style.zoom) || 1;
        const rect = rowEl.getBoundingClientRect();
        const topOffset = rect.top;
        const viewportHeight = window.innerHeight;
        const remainingScreenHeight = viewportHeight - topOffset - 14;
        const compensatedHeight = remainingScreenHeight / zoom;
        
        if (compensatedHeight > 300) {
            rowEl.style.setProperty('height', compensatedHeight + 'px', 'important');
        }
    }

    window.addEventListener('resize', adjustMainCardsHeight);
    window.addEventListener('load', adjustMainCardsHeight);
    setTimeout(adjustMainCardsHeight, 50);
</script>

</script>
