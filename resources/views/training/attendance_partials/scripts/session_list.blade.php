<script>
    // Dynamic UI update for Training Held? status
    window.updateHeldStatusUI = function(val) {
        const selectEl = document.getElementById('display_held');
        const labelEl = document.getElementById('lbl_display_held');
        const statusEl = document.getElementById('display_status');
        if (!selectEl || !labelEl) return;

        selectEl.value = val;

        if (val === 'NO' || val === 'CANCEL' || val === 'CANCELLED') {
            labelEl.className = "sap-label text-danger font-weight-bold mb-0";
            labelEl.innerHTML = '<i class="bi bi-x-circle-fill"></i> Held?';
            selectEl.style.cssText = "border-color: #dc2626 !important; color: #dc2626 !important; background-color: #fef2f2 !important; font-weight: 700;";
            if (statusEl) statusEl.value = 'CANCEL';
        } else {
            labelEl.className = "sap-label font-weight-bold mb-0";
            labelEl.style.color = "#14532d";
            labelEl.innerHTML = '<i class="bi bi-check-circle-fill"></i> Held?';
            selectEl.style.cssText = "border-color: #15803d !important; color: #14532d !important; background-color: #f0fdf4 !important; font-weight: 700;";
            if (statusEl && (statusEl.value === 'CANCEL' || statusEl.value === 'CANCELLED')) {
                statusEl.value = 'CLOSED';
            }
        }
    };

    // Reset Form Fields
    function resetForm() {
        if (document.getElementById('display_tname')) document.getElementById('display_tname').value = '';
        if (document.getElementById('display_trs')) document.getElementById('display_trs').value = '';
        if (document.getElementById('display_tstart')) document.getElementById('display_tstart').value = '';
        if (document.getElementById('display_tend')) document.getElementById('display_tend').value = '';
        if (document.getElementById('display_tstarttime')) document.getElementById('display_tstarttime').value = '';
        if (document.getElementById('display_tendtime')) document.getElementById('display_tendtime').value = '';
        if (document.getElementById('display_tvenue')) document.getElementById('display_tvenue').value = '';
        if (document.getElementById('display_trainer')) document.getElementById('display_trainer').value = '';
        if (document.getElementById('display_trainer_emp_no')) document.getElementById('display_trainer_emp_no').value = '';
        if (document.getElementById('display_trainer_type')) document.getElementById('display_trainer_type').value = 'INTERNAL';
        if (document.getElementById('display_tee_status')) document.getElementById('display_tee_status').value = 'No';
        
        if (document.getElementById('display_training_type')) document.getElementById('display_training_type').value = '';
        if (document.getElementById('display_target')) document.getElementById('display_target').value = '0';
        if (document.getElementById('display_ojt_no')) document.getElementById('display_ojt_no').value = '';
        const topicNumber = document.getElementById('display_topic_no');
        if (topicNumber) {
            topicNumber.value = '';
            topicNumber.placeholder = '';
        }
        if (document.getElementById('display_status')) document.getElementById('display_status').value = 'OPEN';
        if (document.getElementById('display_budget_category')) document.getElementById('display_budget_category').value = '';
        if (document.getElementById('display_trainer_fee')) document.getElementById('display_trainer_fee').value = '0.00';

        if (document.getElementById('lblTarget')) document.getElementById('lblTarget').innerText = '0';
        if (document.getElementById('lblRegistered')) document.getElementById('lblRegistered').innerText = '0';
        if (document.getElementById('lblActual')) document.getElementById('lblActual').innerText = '0';
        if (document.getElementById('lblAttendedCount')) document.getElementById('lblAttendedCount').innerText = '0';
        
        if (typeof updateHeldStatusUI === 'function') {
            updateHeldStatusUI('YES');
        }
        
        const trainingSearch = document.getElementById('training_search');
        if (trainingSearch) trainingSearch.value = '';

        // Reset flow tabs to disabled state with lock icons
        $('#flowTabOjt, #flowTabNormal, #flowTabInhouseExt, #flowTabTee').prop('disabled', true).removeClass('active');
        $('#flowTabOjt i, #flowTabNormal i, #flowTabInhouseExt i, #flowTabTee i').attr('class', 'bi bi-lock-fill text-muted');
        $('#flowTabOjt, #flowTabNormal, #flowTabInhouseExt, #flowTabTee').attr('title', 'Select a training session on the left to activate flow.');

        // Disable QR buttons and action buttons until session is selected
        $('#btnQR').prop('disabled', true);
        $('#btnQuizQR').prop('disabled', true);
        $('#btn_verify_all_hg08').hide();

        // Reset assessment checkboxes
        ['chk_method_nr', 'chk_method_prac', 'chk_method_paper', 'chk_method_tee', 'chk_method_ojt'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.checked = false;
        });
        const summaryBadge = document.getElementById('display_assessment_summary');
        if (summaryBadge) {
            summaryBadge.className = "badge badge-secondary";
            summaryBadge.innerText = "- SELECT SESSION -";
        }

        participants = [];
        if (typeof renderParticipants === 'function') {
            renderParticipants();
        }
    }

    // Status filter state
    let currentStatusFilter = 'ALL';

    /**
     * Switch status filter button: ALL | OPEN | CLOSED
     */
    function setStatusFilter(filter) {
        currentStatusFilter = filter;
        document.querySelectorAll('.status-filter-btn').forEach(btn => {
            const btnFilter = btn.getAttribute('data-filter');
            btn.classList.remove('active-all', 'active-open', 'active-closed');
            if (btnFilter === filter) {
                if (filter === 'ALL') btn.classList.add('active-all');
                else if (filter === 'OPEN') btn.classList.add('active-open');
                else if (filter === 'CLOSED') btn.classList.add('active-closed');
            }
        });
        filterLocalSessions();
    }
    window.setStatusFilter = setStatusFilter;

    /**
     * Filter local sessions list in Column 1 (Matches HG06 Standard)
     */
    function filterLocalSessions() {
        const startDate = document.getElementById('filterStartDate')?.value;
        const endDate = document.getElementById('filterEndDate')?.value;
        const searchInput = document.getElementById('filterOjtNo')?.value.trim().toLowerCase() || '';

        const items = document.querySelectorAll('.session-list-item');
        let visibleCount = 0;

        items.forEach(item => {
            const trs = (item.getAttribute('data-trs') || '').toLowerCase();
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            const topic = (item.getAttribute('data-topic') || '').toLowerCase();
            const ojt = (item.getAttribute('data-ojt') || '').toLowerCase();
            const status = (item.getAttribute('data-status') || 'OPEN').toUpperCase();

            // Status match
            let matchesStatus = true;
            if (currentStatusFilter === 'OPEN') {
                matchesStatus = (status === 'OPEN');
            } else if (currentStatusFilter === 'CLOSED') {
                matchesStatus = (status === 'CLOSED');
            }

            // Search query match (Supports exact, no-space, and multi-word token matching)
            let matchesSearch = true;
            if (searchInput) {
                const noSpace = searchInput.replace(/\s+/g, '');
                const words = searchInput.split(/\s+/).filter(w => w.length > 0);
                const haystack = `${trs} ${title} ${topic} ${ojt}`;
                const haystackNoSpace = haystack.replace(/\s+/g, '');

                matchesSearch = haystack.includes(searchInput) ||
                                haystackNoSpace.includes(noSpace) ||
                                (words.length > 1 && words.every(w => haystack.includes(w)));
            }

            // Date match
            let matchesDate = true;
            const itemDate = item.getAttribute('data-date');
            if (itemDate) {
                if (startDate && itemDate < startDate) matchesDate = false;
                if (endDate && itemDate > endDate) matchesDate = false;
            }

            if (matchesStatus && matchesSearch && matchesDate) {
                item.style.display = 'block';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        const countEl = document.getElementById('lblSessionTotalCount');
        if (countEl) countEl.innerText = visibleCount;
    }
    window.filterLocalSessions = filterLocalSessions;

    /**
     * Reset filters and refresh sessions
     */
    function resetListingFilters() {
        const s = document.getElementById('filterStartDate');
        const e = document.getElementById('filterEndDate');
        const q = document.getElementById('filterOjtNo');
        if (s) s.value = '';
        if (e) e.value = '';
        if (q) q.value = '';
        setStatusFilter('ALL');
    }
    window.resetListingFilters = resetListingFilters;

    /**
     * Select a session from the list
     */
    window.selectSession = function(trs) {
        const trsVal = (trs !== null && trs !== undefined) ? String(trs).trim() : '';
        document.querySelectorAll('.session-list-item').forEach(el => {
            el.classList.remove('active');
            if (el.getAttribute('data-trs') === trsVal) {
                el.classList.add('active');
            }
        });
        if (typeof selectTraining === 'function') {
            selectTraining(trsVal);
        } else if (typeof window.selectTraining === 'function') {
            window.selectTraining(trsVal);
        }
    };

    // Backward-compatibility aliases
    window.performFilter = function() {
        filterLocalSessions();
    };
    window.debouncedPerformFilter = function() {
        filterLocalSessions();
    };

    // Session selection on initial load (only if explicitly requested via query parameter)
    $(document).ready(function() {
        if (typeof currentSessionTRS !== 'undefined' && currentSessionTRS) {
            selectSession(currentSessionTRS);
        } else {
            // User mandate: Do not auto-select any training session by default. Let user select manually.
            resetForm();
        }
    });
</script>
