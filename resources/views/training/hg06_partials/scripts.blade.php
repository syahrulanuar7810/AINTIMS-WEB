<script>
    // Helper to sanitize HTML text to prevent XSS
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // State management for HG06 Registration System
    let selectedTrs = @json($activeTrs ?? '');
    let selectedStaffEmpNo = null;
    let selectedStaffEmpName = null;
    let currentStatusFilter = 'ALL';
    let currentSessionData = null;
    let currentSessionParticipants = [];
    let sessionLoadSequence = 0;
    let isSubmittingRegistration = false;
    let activeDirectoryList = null;
    let directoryRequest = null;
    let staffSearchTimer = null;
    let staffSearchSequence = 0;
    let staffLookupSequence = 0;
    let selectedLiveStaffIndex = -1;
    let liveStaffMatches = [];

    document.addEventListener('DOMContentLoaded', function () {
        // Setup CSRF header for all jQuery and fetch calls
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (window.jQuery && csrfToken) {
            $.ajaxSetup({
                headers: { 'X-CSRF-TOKEN': csrfToken }
            });
        }

        // Initialize session selection only if explicit activeTrs is provided (e.g. from redirect or URL param)
        // By default on page load, keep training unselected so user searches and selects manually
        if (selectedTrs) {
            selectSession(selectedTrs);
        } else {
            updateRegisterButtonState();
        }

        for (const inputId of ['staffEmpNo', 'staffEmpName']) {
            const input = document.getElementById(inputId);
            input.addEventListener('input', () => {
                resetStaffSelection(inputId);
                performLiveStaffSearch(input);
            });
            input.addEventListener('focus', () => {
                if (!selectedStaffEmpNo && input.value.trim()) performLiveStaffSearch(input);
            });
            input.addEventListener('keydown', handleStaffKeydown);
        }

        // Tutup dropdown apabila klik di luar kawasan carian
        document.addEventListener('click', function (e) {
            const dropdown = document.getElementById('staff-live-search-dropdown');
            const nameInput = document.getElementById('staffEmpName');
            const noInput = document.getElementById('staffEmpNo');
            if (dropdown && !dropdown.contains(e.target) && e.target !== nameInput && e.target !== noInput) {
                hideStaffLiveDropdown();
            }
        });
    });

    /**
     * Set Status Filter (ALL, OPEN, CLOSED)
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

    /**
     * Filter local sessions in Column 1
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
            const status = item.getAttribute('data-status') || 'OPEN'; // 'OPEN' or 'CLOSED'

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

    /**
     * Select Training Session
     */
    function selectSession(trs) {
        if (!trs) return;
        const loadSequence = ++sessionLoadSequence;
        selectedTrs = trs;
        currentSessionData = null;

        // Highlight active list item cleanly via CSS classes
        document.querySelectorAll('.session-list-item').forEach(el => {
            if (el.getAttribute('data-trs') === trs) {
                el.classList.add('active');
            } else {
                el.classList.remove('active');
            }
            el.style.backgroundColor = '';
            el.style.boxShadow = '';
        });

        // Show processing status HUD overlay aligned with HG08 standard
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('LOADING SESSION DETAILS...', `Retrieving session [${trs}] specifications & attendees...`);
        }

        fetchHg06Json(@json(url('/training/register')) + '/' + encodeURIComponent(trs) + '/details')
            .then(data => {
                if (loadSequence !== sessionLoadSequence) return;
                const s = data.session || data.training || {};
                const participants = data.participants || [];
                currentSessionData = s;
                currentSessionParticipants = participants;

                // Update Session Specifications
                document.getElementById('detailTrs').value = s.TRS || trs;
                document.getElementById('detailType').value = s.training_type || s.TrainerType || 'INTERNAL';
                document.getElementById('detailOjt').value = (s.OJTNo && s.OJTNo !== '-') ? s.OJTNo : 'N/A';
                document.getElementById('detailTopicNo').value = s.TopicNo || '-';
                
                const titleEl = document.getElementById('detailTName');
                titleEl.value = s.TName || '-';
                titleEl.title = s.TName || '-';

                document.getElementById('detailTSDate').value = s.TSDate || '-';
                document.getElementById('detailTEDate').value = s.TEDate || '-';
                document.getElementById('detailTSTime').value = s.TSTime ? s.TSTime.substring(0, 5) : '-';
                document.getElementById('detailTETime').value = s.TETime ? s.TETime.substring(0, 5) : '-';
                document.getElementById('detailVenue').value = s.Venue || '-';
                document.getElementById('detailTrainerEmp').value = s.TrainerCode || '-';
                
                const trainerEl = document.getElementById('detailTrainerName');
                trainerEl.value = s.TrainerName || s.Trainer || '-';
                trainerEl.title = trainerEl.value;

                // Evaluation method checkboxes (Exactly as in HG05)
                const methStr = String(s.methodology || s.EvaluationType || '').toUpperCase();
                const hasNr = !!s.Eva_NR || methStr.includes('NOT REQUIRED') || methStr === 'NR';
                const hasPrac = !!s.Eva_Practical || methStr.includes('PRACTICAL') || methStr.includes('PRAC');
                const hasPaper = !!s.Eva_Paper || methStr.includes('PAPER');
                const hasOjt = !!s.Eva_OJob || methStr.includes('OJOB') || methStr.includes('ON JOB') || methStr.includes('OBSERVATION');
                const hasTee = !!s.Eva_TEE || methStr.includes('TEE') || (String(s.TEE_Status || '').toUpperCase() === 'YES');

                const chkNr = document.getElementById('chk_method_nr');
                if (chkNr) chkNr.checked = hasNr;
                const chkPrac = document.getElementById('chk_method_prac');
                if (chkPrac) chkPrac.checked = hasPrac;
                const chkPaper = document.getElementById('chk_method_paper');
                if (chkPaper) chkPaper.checked = hasPaper;
                const chkOjt = document.getElementById('chk_method_ojt');
                if (chkOjt) chkOjt.checked = hasOjt;
                const chkTee = document.getElementById('chk_method_tee');
                if (chkTee) chkTee.checked = hasTee;

                let evalText = [];
                if (hasOjt) evalText.push('On Job Observation');
                if (hasPaper) evalText.push('Paper Test');
                if (hasPrac) evalText.push('Practical Test');
                if (hasTee) evalText.push('6M TEE');
                if (hasNr) evalText.push('Not Required');

                const evalInput = document.getElementById('detailEvaluationType');
                if (evalInput) evalInput.value = evalText.length > 0 ? evalText.join(', ') : (s.methodology || 'Not Required');
                document.getElementById('detailTEERequired').value = hasTee ? 'YES' : 'NO';

                updateRegistrationRoster(s, participants);
            })
            .catch(err => {
                if (loadSequence !== sessionLoadSequence) return;
                console.error("Error fetching session details:", err);
                showAutoCloseAlert('error', 'Unable to load session', 'Select the training session again to retry.');
            })
            .finally(() => {
                if (loadSequence !== sessionLoadSequence) return;
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
            });
    }

    function updateRegistrationRoster(session, participants) {
        // KPI Calculations
        const targetPax = parseInt(session.Target, 10) || 0;
        const registeredPax = participants.filter(p => !['ABSENT', 'CANCELLED', 'NO'].includes(String(p.status || p.Status || '').trim().toUpperCase())).length;
        const openBalance = targetPax > 0 ? Math.max(0, targetPax - registeredPax) : 0;
        const isFull = targetPax > 0 && registeredPax >= targetPax;

        document.getElementById('lblTargetPax').innerText = targetPax;
        document.getElementById('lblRegisteredPax').innerText = registeredPax;
        document.getElementById('lblOpenSeatBalance').innerText = openBalance;

        // Update Seat Balance Widget & Status Badge
        const seatCard = document.getElementById('cardSeatBalance');
        const seatBadge = document.getElementById('badgeSeatBalance');
        const seatIcon = document.getElementById('iconSeatBalance');
        const seatNum = document.getElementById('lblOpenSeatBalance');
        const sessionStatusBadge = document.getElementById('sessionStatusBadge');

        if (isFull) {
            sessionStatusBadge.className = 'badge';
            sessionStatusBadge.style = 'font-size: 9.5px; font-weight: 800; background-color: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; padding: 2px 7px;';
            sessionStatusBadge.innerText = 'CLOSED (FULL PAX)';

            seatCard.style = 'background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border: 2px solid #f87171 !important; border-left: 5px solid #dc2626 !important; height: 56px; min-height: 56px; padding: 4px 10px;';
            seatBadge.className = 'badge mt-0.5 font-weight-bold';
            seatBadge.style = 'font-size: 8px; background-color: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; width: fit-content; padding: 1px 4px;';
            seatBadge.innerText = 'FULL (NO SEATS)';
            seatIcon.className = 'bi bi-x-circle-fill text-danger';
            seatNum.style.color = '#dc2626';
        } else {
            sessionStatusBadge.className = 'badge';
            sessionStatusBadge.style = 'font-size: 9.5px; font-weight: 800; background-color: #dcfce7; color: #15803d; border: 1px solid #86efac; padding: 2px 7px;';
            sessionStatusBadge.innerText = 'OPEN FOR REGISTRATION';

            seatCard.style = 'background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #86efac !important; border-left: 5px solid #16a34a !important; height: 56px; min-height: 56px; padding: 4px 10px;';
            seatBadge.className = 'badge mt-0.5 font-weight-bold';
            seatBadge.style = 'font-size: 8px; background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; width: fit-content; padding: 1px 4px;';
            seatBadge.innerText = 'SEATS OPEN';
            seatIcon.className = 'bi bi-ticket-perforated-fill text-success';
            seatNum.style.color = '#16a34a';
        }

        const item = document.querySelector(`.session-list-item[data-trs="${CSS.escape(selectedTrs)}"]`);
        const paxCount = item?.querySelector('.session-pax-count');
        if (paxCount) {
            paxCount.textContent = `${registeredPax}/${targetPax}`;
            paxCount.classList.toggle('text-danger', isFull);
            paxCount.classList.toggle('text-primary', !isFull);
            item.dataset.available = openBalance;
            const isClosed = isFull || String(session.Status || '').trim().toUpperCase() === 'CLOSED';
            item.dataset.status = isClosed ? 'CLOSED' : 'OPEN';
            const statusBadge = item.querySelector('.badge-status-open, .badge-status-closed');
            if (statusBadge) {
                statusBadge.textContent = item.dataset.status;
                statusBadge.classList.toggle('badge-status-closed', isClosed);
                statusBadge.classList.toggle('badge-status-open', !isClosed);
            }
        }

        const scroll = document.getElementById('sessionRosterTableScroll');
        const scrollTop = scroll?.scrollTop;
        renderSessionRoster(participants);
        if (scroll) scroll.scrollTop = scrollTop;
        updateRegisterButtonState();
    }

    const refreshRegistrationRoster = window.trainingRosterUpdates.watch(
        () => currentSessionData && !isSubmittingRegistration ? selectedTrs : '',
        data => {
            currentSessionData = data.session || data.training || currentSessionData;
            currentSessionParticipants = data.participants;
            updateRegistrationRoster(currentSessionData, currentSessionParticipants);
        }
    );

    /**
     * Render Registered Participants in Bottom Roster Card
     */
    function renderSessionRoster(participants) {
        const tbody = document.getElementById('sessionRosterTableBody');
        const countEl = document.getElementById('lblRosterPaxCount');
        const footerCountEl = document.getElementById('lblRosterFooterCount');
        const totalPax = participants ? participants.length : 0;

        if (countEl) countEl.innerText = totalPax;
        if (footerCountEl) footerCountEl.innerText = totalPax;

        if (!tbody) return;
        tbody.innerHTML = '';

        if (!participants || participants.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted font-italic font-weight-bold" style="font-size: 11px;">
                        <i class="bi bi-people mr-1"></i> No participants registered in this session yet.
                    </td>
                </tr>
            `;
            return;
        }

        const newestFirst = [...participants].sort((left, right) =>
            (right.registered_at || '').localeCompare(left.registered_at || '')
        );

        newestFirst.forEach((p, idx) => {
            const tr = document.createElement('tr');
            tr.className = 'align-middle';
            const pEmpNo = String(p.empno || p.EmpNo || '').trim().toUpperCase();
            tr.setAttribute('data-empno', pEmpNo);
            
            const isAttended = (p.is_attended === true || p.is_attended === 1 || String(p.is_attended) === '1');
            const pStatusUpper = String(p.status || '').toUpperCase();
            let statusBadge = `<span class="badge" style="font-size: 9px; font-weight: 700; background-color: #e0f2fe; color: #004085; border: 1px solid #bae6fd;">Registered</span>`;
            if (isAttended || pStatusUpper === 'ATTEND' || pStatusUpper === 'ATTENDED') {
                statusBadge = `<span class="badge" style="font-size: 9px; font-weight: 700; background-color: #dcfce7; color: #15803d; border: 1px solid #86efac;">Attended</span>`;
            } else if (pStatusUpper === 'ABSENT' || pStatusUpper === 'NO' || pStatusUpper === 'CANCELLED') {
                statusBadge = `<span class="badge" style="font-size: 9px; font-weight: 700; background-color: #fee2e2; color: #dc2626; border: 1px solid #fca5a5;">Absent</span>`;
            } else {
                statusBadge = `<span class="badge" style="font-size: 9px; font-weight: 700; background-color: #e0f2fe; color: #004085; border: 1px solid #bae6fd;">Registered</span>`;
            }

            const isCurrentStaff = selectedStaffEmpNo && pEmpNo === String(selectedStaffEmpNo).trim().toUpperCase();
            if (isCurrentStaff) {
                tr.style.backgroundColor = '#e0f2fe';
                tr.style.boxShadow = 'inset 4px 0 0 #004085';
            }

            tr.innerHTML = `
                <td style="font-size: 10px; text-align: center; color: #64748b;" class="font-weight-bold">${idx + 1}</td>
                <td style="font-size: 10.5px; font-family: monospace; font-weight: 700; color: #004085;">${p.empno || '-'}</td>
                <td style="font-size: 10.5px; font-weight: 700; color: #0f172a;" class="text-truncate" title="${p.name || ''}">${p.name || '-'}</td>
                <td style="font-size: 10px; font-weight: 600; color: #334155;">${p.deptcode || '-'}</td>
                <td style="font-size: 10px; text-align: center; font-weight: 700;">${p.grade || '-'}</td>
                <td style="font-size: 10px; color: #475569;" class="text-truncate" title="${p.position || '-'}">${p.position || '-'}</td>
                <td style="font-size: 9px; text-align: center;">${statusBadge}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    async function fetchHg06Json(url) {
        const response = await fetch(url, {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            signal: AbortSignal.timeout(10000)
        });
        if (!response.ok) throw new Error('Request failed with HTTP ' + response.status);
        return response.json();
    }

    function performLiveStaffSearch(input) {
        hideStaffLiveDropdown();
        const query = input.value.trim();
        if (!query || query === '-') return;

        const sequence = staffSearchSequence;
        staffSearchTimer = setTimeout(async () => {
            try {
                const matches = await fetchHg06Json(@json(route('employee.search')) + '?term=' + encodeURIComponent(query));
                if (sequence !== staffSearchSequence) return;

                const exact = input.id === 'staffEmpNo' && matches.find(emp => emp.empno.toUpperCase() === query.toUpperCase());
                if (exact) {
                    selectStaff(exact);
                } else {
                    renderLiveStaffDropdown(matches);
                }
            } catch {
                if (sequence === staffSearchSequence) {
                    document.getElementById('paxFeedback').textContent = 'Staff search failed. Try again.';
                }
            }
        }, 180);
    }

    function renderLiveStaffDropdown(matches) {
        const list = document.getElementById('staff-live-search-list');
        const dropdown = document.getElementById('staff-live-search-dropdown');
        if (!list || !dropdown) return;

        list.innerHTML = '';
        selectedLiveStaffIndex = -1;
        liveStaffMatches = matches;

        if (!matches || matches.length === 0) {
            list.innerHTML = '<div class="p-2 text-center text-muted font-italic" style="font-size: 10px;">NO MATCHING EMPLOYEES</div>';
            dropdown.classList.remove('d-none');
            return;
        }

        matches.forEach(emp => {
            const item = document.createElement('div');
            item.className = 'emp-autocomplete-item d-flex justify-content-between align-items-center';
            item.dataset.empno = emp.empno;
            item.innerHTML = `
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <span class="font-weight-bold font-monospace text-primary" style="font-size: 11px; min-width: 48px;">${escapeHtml(emp.empno)}</span>
                    <strong class="text-dark" style="font-size: 11px;">${escapeHtml(emp.empname)}</strong>
                </div>
                <span class="badge badge-light border text-muted" style="font-size: 9px; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                    ${escapeHtml(emp.dept || '-')}
                </span>
            `;

            item.addEventListener('mousedown', function (e) {
                e.preventDefault();
                selectStaff(emp);
            });

            list.appendChild(item);
        });

        dropdown.classList.remove('d-none');
    }

    function handleStaffKeydown(e) {
        if (!['Enter', 'ArrowDown', 'ArrowUp', 'Escape'].includes(e.key)) return;
        const dropdown = document.getElementById('staff-live-search-dropdown');
        const items = dropdown.classList.contains('d-none')
            ? []
            : dropdown.querySelectorAll('.emp-autocomplete-item[data-empno]');

        if (e.key === 'Enter') {
            e.preventDefault();
            if (selectedLiveStaffIndex >= 0 && items.length) {
                selectStaff(liveStaffMatches[selectedLiveStaffIndex]);
            } else if (e.currentTarget.id === 'staffEmpNo') {
                const empNo = e.currentTarget.value.trim();
                if (empNo && empNo !== '-') lookupStaffByNumber(empNo);
            } else if (items.length === 1) {
                selectStaff(liveStaffMatches[0]);
            } else if (!selectedStaffEmpNo) {
                performLiveStaffSearch(e.currentTarget);
            }
        } else if (e.key === 'Escape') {
            hideStaffLiveDropdown();
        } else if (items.length) {
            e.preventDefault();
            if (e.key === 'ArrowDown') {
                selectedLiveStaffIndex = (selectedLiveStaffIndex + 1) % items.length;
            } else {
                selectedLiveStaffIndex = selectedLiveStaffIndex <= 0 ? items.length - 1 : selectedLiveStaffIndex - 1;
            }
            highlightStaffTypeaheadItem(items);
        }
    }

    function highlightStaffTypeaheadItem(items) {
        items.forEach(el => el.classList.remove('active'));
        if (selectedLiveStaffIndex >= 0 && selectedLiveStaffIndex < items.length) {
            const active = items[selectedLiveStaffIndex];
            active.classList.add('active');
            active.scrollIntoView({ block: 'nearest' });
        }
    }

    function hideStaffLiveDropdown() {
        clearTimeout(staffSearchTimer);
        staffSearchSequence++;
        selectedLiveStaffIndex = -1;
        liveStaffMatches = [];
        document.getElementById('staff-live-search-dropdown')?.classList.add('d-none');
    }

    async function lookupStaffByNumber(empNo) {
        if (selectedStaffEmpNo?.toUpperCase() === empNo.toUpperCase()) return;
        hideStaffLiveDropdown();
        const sequence = ++staffLookupSequence;
        const feedback = document.getElementById('paxFeedback');
        feedback.textContent = 'Loading staff details...';

        try {
            const [employee] = await fetchHg06Json(@json(route('employee.search')) + '?exact=1&term=' + encodeURIComponent(empNo));
            if (sequence !== staffLookupSequence) return;

            if (employee) {
                selectStaff(employee);
            } else {
                feedback.textContent = 'No active staff member found for ' + empNo + '.';
            }
        } catch {
            if (sequence === staffLookupSequence) feedback.textContent = 'Staff lookup failed. Try again.';
        }
    }

    function selectStaff(employee) {
        hideStaffLiveDropdown();
        const sequence = ++staffLookupSequence;
        selectedStaffEmpNo = employee.empno;
        selectedStaffEmpName = employee.empname;

        document.getElementById('paxFeedback').textContent = '';
        document.getElementById('staffEmpNo').value = employee.empno;
        document.getElementById('staffEmpName').value = employee.empname;
        document.getElementById('staffGrade').value = employee.grade || '-';
        document.getElementById('staffPosition').value = employee.position || '-';
        document.getElementById('staffDiv').value = employee.div || '-';
        document.getElementById('staffDept').value = employee.dept || '-';
        document.getElementById('staffSect').value = employee.sect || '-';
        document.getElementById('staffSub').value = employee.sub || '-';

        updateRegisterButtonState();
        loadStaffTrainingRecords(employee.empno, sequence);
    }

    /**
     * Staff history loads independently from the participant profile.
     */
    async function loadStaffTrainingRecords(empNo, sequence) {
        renderStaffHistory(empNo, [], 'Loading training records...');

        try {
            const historyUrl = @json(url('/api/employee')) + '/' + encodeURIComponent(empNo) + '/training-history';
            const data = await fetchHg06Json(historyUrl);
            if (sequence === staffLookupSequence) {
                renderStaffHistory(empNo, Array.isArray(data) ? data : (data.history || []));
            }
        } catch {
            if (sequence === staffLookupSequence) renderStaffHistory(empNo, [], 'Unable to load training records.');
        }
    }

    /**
     * Render Staff Training Records History (Participant Details Card - HG05 Exact Match)
     */
    function renderStaffHistory(empNo, history, emptyMessage = 'No previous training records found for this employee.') {
        const lblEmp = document.getElementById('lblStaffHistEmpNo');
        const lblCount = document.getElementById('lblStaffHistCount');
        const lblFooterCount = document.getElementById('lblStaffHistFooterCount');
        const tbody = document.getElementById('staffHistTableBody');
        if (!tbody) return;

        if (lblEmp) lblEmp.innerText = empNo || '-';
        const count = history ? history.length : 0;
        if (lblCount) lblCount.innerText = `${count} Record${count === 1 ? '' : 's'}`;
        if (lblFooterCount) lblFooterCount.innerText = count;

        if (!history || history.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="3" class="text-center py-3 text-muted font-italic" style="font-size: 9.5px;">
                        ${escapeHtml(emptyMessage)}
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        history.forEach(item => {
            let rawDate = item.formatted_date || item.TDate || item.TSDate || '-';
            let dateStr = rawDate;
            if (rawDate && rawDate !== '-') {
                try {
                    if (/^\d{4}-\d{2}-\d{2}/.test(rawDate)) {
                        const parts = rawDate.split(/[-T ]/);
                        const monthNames = ["JAN", "FEB", "MAR", "APR", "MAY", "JUN", "JUL", "AUG", "SEP", "OCT", "NOV", "DEC"];
                        const mIdx = parseInt(parts[1], 10) - 1;
                        dateStr = `${parts[2]}-${monthNames[mIdx] || parts[1]}-${parts[0]}`;
                    } else {
                        dateStr = String(rawDate).toUpperCase();
                    }
                } catch (e) {
                    dateStr = String(rawDate).toUpperCase();
                }
            }
            const titleStr = escapeHtml(item.Title || item.TName || '-');
            const rawStatus = String(item.Status || item.participant_status || 'Attend').trim().toUpperCase();

            let statusBadge = `<span class="badge badge-secondary" style="font-size: 8px; padding: 2px 5px;">${escapeHtml(rawStatus)}</span>`;
            if (rawStatus.includes('COMPET')) {
                statusBadge = `<span class="badge" style="background-color: #15803d; color: #ffffff; font-size: 8px; padding: 2px 5px; font-weight: 800;">COMPETENCE</span>`;
            } else if (rawStatus.includes('OBSERV')) {
                statusBadge = `<span class="badge" style="background-color: #fef3c7; color: #b45309; border: 1px solid #f59e0b; font-size: 8px; padding: 2px 5px; font-weight: 800;">OBSERVATION</span>`;
            } else if (rawStatus.includes('TRAIN')) {
                statusBadge = `<span class="badge" style="background-color: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; font-size: 8px; padding: 2px 5px; font-weight: 800;">RE-TRAINING</span>`;
            } else if (rawStatus.includes('ATTEND') || rawStatus === 'YES') {
                statusBadge = `<span class="badge" style="background-color: #e0f2fe; color: #004085; border: 1px solid #93c5fd; font-size: 8px; padding: 2px 5px; font-weight: 800;">ATTEND</span>`;
            }

            html += `
                <tr style="height: 22px;">
                    <td style="font-weight: 700; font-family: monospace; font-size: 9px; white-space: nowrap; color: #004085; padding: 2px 6px; line-height: 1.2;">${escapeHtml(dateStr)}</td>
                    <td style="font-size: 9.5px; font-weight: 600; color: #0f172a; padding: 2px 6px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; line-height: 1.2;" class="text-truncate" title="${titleStr}">${titleStr}</td>
                    <td class="text-center" style="padding: 2px 6px; white-space: nowrap; line-height: 1.2;">${statusBadge}</td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    function resetStaffSelection(keepInputId) {
        hideStaffLiveDropdown();
        staffLookupSequence++;
        selectedStaffEmpNo = null;
        selectedStaffEmpName = null;
        document.getElementById('paxFeedback').textContent = '';

        for (const id of ['staffEmpNo', 'staffEmpName', 'staffGrade', 'staffPosition', 'staffDiv', 'staffDept', 'staffSect', 'staffSub']) {
            if (id !== keepInputId) document.getElementById(id).value = '';
        }
        renderStaffHistory('', [], 'Enter employee number above to view training records.');
        updateRegisterButtonState();
    }

    function clearStaffForm() {
        resetStaffSelection();
        document.getElementById('staffAttendStatus').value = 'YES';
        document.getElementById('staffNotes').value = '';
    }

    /**
     * Check if staff can be registered and update Register button state
     */
    function updateRegisterButtonState() {
        const btn = document.getElementById('btnRegisterPax');
        if (!btn || isSubmittingRegistration) return;

        const effectiveEmpNo = selectedStaffEmpNo || (document.getElementById('staffEmpNo')?.value || '').trim();

        // Check if employee is already enrolled in this session
        const alreadyEnrolled = effectiveEmpNo && currentSessionParticipants.some(p => {
            const pNo = (p.empno || p.EmpNo || '').trim().toUpperCase();
            return pNo === effectiveEmpNo.toUpperCase();
        });

        btn.disabled = false;
        if (alreadyEnrolled) {
            btn.innerHTML = '<i class="bi bi-arrow-repeat mr-1"></i> REGISTER / UPDATE';
            btn.title = `Update attendance / notes for ${selectedStaffEmpName || effectiveEmpNo}`;
        } else {
            btn.innerHTML = '<i class="bi bi-person-plus-fill mr-1"></i> REGISTER / UPDATE';
            btn.title = (selectedTrs && effectiveEmpNo)
                ? `Register ${selectedStaffEmpName || effectiveEmpNo} into ${selectedTrs}`
                : 'Click to Register / Update Participant';
        }
    }

    /**
     * Active Staff Directory Modal Handling
     */
    function openStaffLookupModal() {
        $('#staffLookupModal').modal('show');
        if (activeDirectoryList !== null) {
            filterModalStaffDirectory();
        } else if (!directoryRequest) {
            const tbody = document.getElementById('modalStaffTableBody');
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm" role="status"></span> Loading staff directory...</td></tr>';
            directoryRequest = fetchHg06Json(@json(route('employee.active_directory')))
                .then(directory => {
                    if (!Array.isArray(directory)) throw new Error('Invalid staff directory');
                    activeDirectoryList = directory;
                    document.getElementById('modalStaffCount').textContent = directory.length;
                    filterModalStaffDirectory();
                })
                .catch(() => {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger">Unable to load staff directory. Close and reopen to retry.</td></tr>';
                })
                .finally(() => { directoryRequest = null; });
        }
    }

    function filterModalStaffDirectory() {
        if (activeDirectoryList === null) return;
        const query = document.getElementById('modalStaffSearchInput')?.value.trim().toLowerCase() || '';
        if (!query) {
            renderModalStaffDirectory(activeDirectoryList.slice(0, 50));
            return;
        }

        const filtered = activeDirectoryList.filter(emp => {
            const no = (emp.empno || emp.EmpNo || '').toLowerCase();
            const name = (emp.empname || emp.EmpName || '').toLowerCase();
            const dept = (emp.dept || emp.deptcode || emp.Dept || '').toLowerCase();
            const pos = (emp.position || '').toLowerCase();
            return no.includes(query) || name.includes(query) || dept.includes(query) || pos.includes(query);
        });

        renderModalStaffDirectory(filtered.slice(0, 50));
    }

    function renderModalStaffDirectory(list) {
        const tbody = document.getElementById('modalStaffTableBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!list || list.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted font-italic" style="font-size: 11px;">
                        No staff members found matching criteria.
                    </td>
                </tr>
            `;
            return;
        }

        list.forEach(emp => {
            const no = escapeHtml(emp.empno);
            const name = escapeHtml(emp.empname);
            const dept = escapeHtml(emp.dept || '-');
            const pos = escapeHtml(emp.position || '-');

            const tr = document.createElement('tr');
            tr.className = 'align-middle';
            tr.innerHTML = `
                <td style="font-size: 10.5px; font-family: monospace; font-weight: 700; color: #004085;">${no}</td>
                <td style="font-size: 10.5px; font-weight: 700; color: #0f172a;" class="text-truncate" title="${name}">${name}</td>
                <td style="font-size: 10px; font-weight: 600; color: #334155;">${dept}</td>
                <td style="font-size: 10px; color: #475569;" class="text-truncate" title="${pos}">${pos}</td>
                <td style="text-align: center;">
                    <button type="button" class="btn btn-xs btn-primary font-weight-bold px-2 py-0.5" style="font-size: 10px; background-color: #004085; border-color: #004085;">
                        SELECT
                    </button>
                </td>
            `;
            tr.querySelector('button').addEventListener('click', () => {
                $('#staffLookupModal').modal('hide');
                selectStaff(emp);
            });
            tbody.appendChild(tr);
        });
    }

    /**
     * Show Auto-Closing Notification Dialog (Executive Light Mode)
     */
    function showAutoCloseAlert(icon, title, text, timerMs = 2000) {
        if (window.Swal) {
            Swal.fire({
                icon: icon, // 'success', 'warning', 'error', 'info'
                title: title,
                text: text,
                timer: timerMs,
                timerProgressBar: true,
                showConfirmButton: false,
                background: '#ffffff',
                color: '#0f172a',
                backdrop: `rgba(15, 23, 42, 0.45)`,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });
        } else {
            showExecutiveToast(icon, title, text, timerMs);
        }
    }

    /**
     * Executive Fallback Toast for Standalone / Offline environments
     */
    function showExecutiveToast(type, title, message, timerMs = 2000) {
        let toast = document.getElementById('hg06-auto-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'hg06-auto-toast';
            toast.style.cssText = 'position: fixed; top: 80px; left: 50%; transform: translateX(-50%); z-index: 10000; min-width: 320px; max-width: 500px; box-shadow: 0 10px 25px rgba(0,0,0,0.25); border-radius: 8px; padding: 12px 18px; display: flex; align-items: center; gap: 12px; font-family: inherit; transition: opacity 0.3s ease;';
            document.body.appendChild(toast);
        }

        const isSuccess = (type === 'success');
        const isError = (type === 'error');
        const bg = isSuccess ? '#ecfdf5' : (isError ? '#fef2f2' : '#fffbeb');
        const border = isSuccess ? '#10b981' : (isError ? '#ef4444' : '#f59e0b');
        const textCol = isSuccess ? '#065f46' : (isError ? '#991b1b' : '#92400e');
        const iconHtml = isSuccess 
            ? '<i class="bi bi-check-circle-fill" style="font-size: 24px; color: #10b981;"></i>' 
            : (isError ? '<i class="bi bi-x-circle-fill" style="font-size: 24px; color: #ef4444;"></i>' : '<i class="bi bi-exclamation-triangle-fill" style="font-size: 24px; color: #f59e0b;"></i>');

        toast.style.backgroundColor = bg;
        toast.style.border = `2px solid ${border}`;
        toast.style.color = textCol;
        toast.style.opacity = '1';
        toast.innerHTML = `
            ${iconHtml}
            <div style="flex: 1 1 auto; line-height: 1.3;">
                <div style="font-weight: 800; font-size: 13px;">${escapeHtml(title)}</div>
                <div style="font-size: 11.5px; margin-top: 3px;">${escapeHtml(message)}</div>
            </div>
        `;

        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 300);
        }, timerMs);
    }

    /**
     * Submit Participant Registration / Update (AJAX with Autoclose Dialog)
     */
    function submitRegistration() {
        if (isSubmittingRegistration) return;
        const trs = selectedTrs || (document.getElementById('detailTrs')?.value || '').trim();
        if (!trs || trs === '-') {
            showAutoCloseAlert('warning', 'Session Required', 'Please select a training session from the left list first.', 2500);
            return;
        }

        const empInput = document.getElementById('staffEmpNo');
        let empNo = selectedStaffEmpNo || (empInput?.value || '').trim();
        if (!empNo || empNo === '-') {
            showAutoCloseAlert('warning', 'Employee Required', 'Please enter or select an Employee Number.', 2500);
            if (empInput) empInput.focus();
            return;
        }

        isSubmittingRegistration = true;
        const btn = document.getElementById('btnRegisterPax');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> SAVING...';
        }

        const notes = document.getElementById('staffNotes')?.value.trim() || '';
        const attendStatus = document.getElementById('staffAttendStatus')?.value || 'YES';
        const participant = {
            empno: empNo,
            name: selectedStaffEmpName || document.getElementById('staffEmpName')?.value || empNo,
            deptcode: document.getElementById('staffDept')?.value || '-',
            grade: document.getElementById('staffGrade')?.value || '-',
            position: document.getElementById('staffPosition')?.value || '-',
            status: ['NO', 'ABSENT', 'CANCELLED'].includes(attendStatus.toUpperCase()) ? 'Absent' : 'Registered',
            is_attended: false,
        };

        const postData = {
            emp_no: empNo,
            notes: notes,
            status: attendStatus,
            _token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        };

        fetch(`{{ url('/training/register') }}/${encodeURIComponent(trs)}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': postData._token,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(postData)
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            return { status: res.status, ok: res.ok, body: data };
        })
        .then(({ status, ok, body }) => {
            isSubmittingRegistration = false;
            updateRegisterButtonState();

            if (!ok || !body.success) {
                const errMsg = body.message || `Registration failed (HTTP ${status})`;
                showAutoCloseAlert('error', 'Registration Failed', errMsg, 3500);
                return;
            }

            window.trainingRosterUpdates.publish(body.trs || trs);
            window.showSystemModal({
                title: 'REGISTRATION SUCCESSFUL',
                message: `Staff ${escapeHtml(empNo)} recorded as ${escapeHtml(participant.status.toUpperCase())}.`,
                type: 'success',
                autoCloseTimeout: 1000
            });
            if (selectedTrs !== trs || !currentSessionData) return;

            const existingIdx = currentSessionParticipants.findIndex(p => String(p.empno || p.EmpNo || '').trim().toUpperCase() === empNo.toUpperCase());
            if (existingIdx >= 0) {
                currentSessionParticipants[existingIdx] = { ...currentSessionParticipants[existingIdx], ...participant };
            } else {
                currentSessionParticipants.unshift({ ...participant, registered_at: body.registered_at });
            }

            updateRegistrationRoster(currentSessionData, currentSessionParticipants);

            // Highlight and scroll to the newly registered row in the table
            setTimeout(() => {
                if (selectedTrs !== trs) return;
                const targetRow = document.querySelector(`#sessionRosterTableBody tr[data-empno="${CSS.escape(empNo.toUpperCase())}"]`);
                if (targetRow) {
                    targetRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }, 80);

            if (selectedStaffEmpNo === empNo) loadStaffTrainingRecords(empNo, ++staffLookupSequence);
            void refreshRegistrationRoster(trs);
        })
        .catch(err => {
            isSubmittingRegistration = false;
            updateRegisterButtonState();
            console.error("Registration error:", err);
            showAutoCloseAlert('error', 'Transaction Error', err.message || 'An unexpected error occurred during registration.', 3500);
        });
    }
    function viewHandoutsQuizSetup() {
        if (!selectedTrs) {
            Swal.fire({
                icon: 'warning',
                title: 'No Session Selected',
                text: 'Please select a training session first.',
                confirmButtonColor: '#004085'
            });
            return;
        }
        window.location.href = `/training/setup/${selectedTrs}`;
    }
    window.viewHandoutsQuizSetup = viewHandoutsQuizSetup;
</script>
