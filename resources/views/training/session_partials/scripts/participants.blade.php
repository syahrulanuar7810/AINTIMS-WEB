<script>
    let _lastAddedPaxEmpNo = null;

    function addPaxToRoster() {
        if (!isEditMode) {
            showAutoCloseAlert('warning', 'Edit Mode Required', 'Please click "New" or "Edit" on the top toolbar to modify the participant list.', 2500);
            return;
        }

        const targetVal = parseInt(document.getElementById('Target').value) || 0;
        if (targetVal <= 0) {
            showAutoCloseAlert('warning', 'Target Required', 'Please specify a Target (No. of Participants) first.', 2500);
            return;
        }

        const empNo = (document.getElementById('paxEmpNo').value || '').trim().toUpperCase();
        if (!empNo) {
            showAutoCloseAlert('warning', 'Employee Required', 'Please enter or lookup an Employee No.', 2500);
            return;
        }

        const empName = (document.getElementById('paxEmpName').value || '').trim();
        const grade = (document.getElementById('paxGrade').value || '').trim();
        const position = (document.getElementById('paxPosition').value || '').trim();
        const div = (document.getElementById('paxDiv').value || '').trim();
        const dept = (document.getElementById('paxDept').value || '').trim();
        const sect = (document.getElementById('paxSect').value || '').trim();
        const sub = (document.getElementById('paxSub').value || '').trim();
        const attendSel = (document.getElementById('paxAttendStatus')?.value || 'YES').toUpperCase().trim();
        const pStatus = (attendSel === 'NO' || attendSel === 'ABSENT') ? 'ABSENT' : 'REGISTERED';
        const notes = (document.getElementById('paxNotes').value || '').trim();

        const existingIndex = allRosterParticipants.findIndex(p => (p.empno || '').toUpperCase() === empNo.toUpperCase());
        
        if (existingIndex < 0 && allRosterParticipants.length >= targetVal) {
            showAutoCloseAlert('error', 'Capacity Reached', 'Registration Blocked: The participant count has reached the target limit (' + targetVal + ').', 3000);
            return;
        }

        // Standard: In HG05 and HG06, newly registered staff are strictly marked as 'REGISTERED'
        // Status will only change to 'ATTENDED' when they self-register via QR code at the training session
        const paxRecord = {
            empno: empNo,
            name: empName || empNo,
            deptcode: dept || '-',
            grade: grade || '-',
            position: position || '-',
            div: div || '-',
            sect: sect || '-',
            sub: sub || '-',
            status: pStatus,
            notes: notes
        };

        if (existingIndex >= 0) {
            allRosterParticipants[existingIndex] = { ...allRosterParticipants[existingIndex], ...paxRecord };
        } else {
            allRosterParticipants.push(paxRecord);
        }

        _lastAddedPaxEmpNo = empNo;

        const countEl = document.getElementById('lblRegistered');
        if (countEl) countEl.innerText = allRosterParticipants.length;

        clearPaxFields();

        renderRosterTable();

        // Standard 1: Auto-close executive dialog box informing the user
        showAutoCloseAlert('success', 'Participant Added', 'Staff ' + empNo + ' added to participant list (Status: REGISTERED).', 2000);
    }

    function clearPaxFields() {
        const setVal = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val;
        };
        setVal('paxEmpNo', '');
        setVal('paxEmpName', '');
        setVal('paxGrade', '');
        setVal('paxPosition', '');
        setVal('paxDiv', '');
        setVal('paxDept', '');
        setVal('paxSect', '');
        setVal('paxSub', '');
        setVal('paxAttendStatus', 'YES');
        setVal('paxNotes', '');
        const feedback = document.getElementById('paxFeedback');
        if (feedback) feedback.innerText = '';

        // Reset Staff Training Records listview
        const lblEmp = document.getElementById('lblStaffHistEmpNo');
        if (lblEmp) lblEmp.textContent = '-';
        const lblCount = document.getElementById('lblStaffHistCount');
        if (lblCount) lblCount.textContent = '0 Records';
        const lblFooterCount = document.getElementById('lblStaffHistFooterCount');
        if (lblFooterCount) lblFooterCount.textContent = '0';
        const histBody = document.getElementById('staffHistBody');
        if (histBody) {
            histBody.innerHTML = `<tr><td colspan="3" class="text-center py-3 text-muted font-italic" style="font-size: 9.5px;">Enter employee number above to view training records.</td></tr>`;
        }
    }

    // =========================================================================
    // PARTICIPANT EMPLOYEE LOOKUP & LIVE SEARCH (HG02 PARITY)
    // =========================================================================
    let _activeStaffDirectory = [];
    (function initActiveDirectory() {
        try {
            const cached = sessionStorage.getItem('aintims_active_staff');
            if (cached) {
                _activeStaffDirectory = JSON.parse(cached);
            }
        } catch(e) {}
        $.getJSON('{{ route("employee.active_directory") }}', function(data) {
            if (Array.isArray(data) && data.length > 0) {
                _activeStaffDirectory = data;
                try { sessionStorage.setItem('aintims_active_staff', JSON.stringify(data)); } catch(e) {}
            }
        });
    })();

    let _lastLoadedPaxEmpNo = null;

    function fetchAndPopulatePaxDetails(empNo) {
        empNo = (empNo || '').trim();
        if (!empNo || empNo === '-') return;

        const fb = document.getElementById('paxFeedback');
        if (fb) fb.innerText = 'Searching...';

        _lastLoadedPaxEmpNo = empNo;

        // Call backend route: fallback to /hr/hg02/employee or /training/session/employee
        $.ajax({
            url: '{{ url("/training/session/employee") }}/' + encodeURIComponent(empNo),
            type: 'GET',
            success: function(res) {
                if (res && res.success && res.employee) {
                    const emp = res.employee;
                    const staffId = emp.EmpNo || empNo;

                    _lastLoadedPaxEmpNo = staffId;
                    $('#paxEmpNo').val(staffId);
                    $('#paxEmpName').val(emp.EmpName || '');
                    $('#paxGrade').val(emp.Grade || '-');
                    $('#paxPosition').val(emp.Position || '-');
                    $('#paxDiv').val(emp.Division || '-');
                    $('#paxDept').val(emp.Department || '-');
                    $('#paxSect').val(emp.Section || '-');
                    $('#paxSub').val(emp.SubSection || '-');

                    // If already in roster, load existing attend status and notes
                    const existing = allRosterParticipants.find(p => (p.empno || '').toLowerCase() === staffId.toLowerCase());
                    if (existing) {
                        $('#paxAttendStatus').val(existing.status || 'YES');
                        $('#paxNotes').val(existing.notes || '');
                        if (fb) fb.innerText = 'Already enrolled';
                    } else {
                        $('#paxAttendStatus').val('YES');
                        $('#paxNotes').val('');
                        if (fb) fb.innerText = '';
                    }

                    // Render Staff Training Records (Card listview)
                    if (res.history && Array.isArray(res.history)) {
                        renderStaffTrainingRecords(staffId, res.history);
                    } else {
                        loadStaffTrainingRecords(staffId);
                    }
                } else {
                    if (fb) fb.innerText = 'Employee not found';
                }
            },
            error: function() {
                // Secondary fallback to employee lookup service details
                const empDetailsUrl = @json(url('/employee/details')) + `/${encodeURIComponent(empNo)}`;
                fetch(empDetailsUrl)
                    .then(r => r.json())
                    .then(data => {
                        if (data && !data.error) {
                            const staffId = data.empno || empNo;
                            _lastLoadedPaxEmpNo = staffId;
                            $('#paxEmpNo').val(staffId);
                            $('#paxEmpName').val(data.name || data.empname || '');
                            $('#paxGrade').val(data.grade || '-');
                            $('#paxPosition').val(data.position || data.post || '-');
                            $('#paxDiv').val(data.div || data.division || '-');
                            $('#paxDept').val(data.deptcode || data.dept || data.department || '-');
                            $('#paxSect').val(data.sect || data.seccode || data.section || '-');
                            $('#paxSub').val(data.sub || data.subseccode || '-');
                            if (fb) fb.innerText = '';
                            loadStaffTrainingRecords(staffId);
                        } else {
                            if (fb) fb.innerText = 'Employee not found';
                        }
                    })
                    .catch(() => {
                        if (fb) fb.innerText = 'Employee not found';
                    });
            }
        });
    }

    // Memuat turun senarai rekod latihan lampau bagi pekerja
    function renderStaffTrainingRecords(empNo, records) {
        const lblEmp = document.getElementById('lblStaffHistEmpNo');
        const lblCount = document.getElementById('lblStaffHistCount');
        const lblFooterCount = document.getElementById('lblStaffHistFooterCount');
        const histBody = document.getElementById('staffHistBody');
        if (!histBody) return;

        if (lblEmp) lblEmp.textContent = empNo || '-';
        if (!records || records.length === 0) {
            if (lblCount) lblCount.textContent = '0 Records';
            if (lblFooterCount) lblFooterCount.textContent = '0';
            histBody.innerHTML = `<tr><td colspan="3" class="text-center py-3 text-muted font-italic" style="font-size: 9.5px;">No previous training records found for this employee.</td></tr>`;
            return;
        }

        if (lblCount) lblCount.textContent = `${records.length} Record${records.length === 1 ? '' : 's'}`;
        if (lblFooterCount) lblFooterCount.textContent = records.length;

        let html = '';
        records.forEach(r => {
            const date = escapeHtml(r.formatted_date || r.TDate || r.TSDate || '-');
            const title = escapeHtml(r.Title || r.TName || '-');
            const rawStatus = String(r.Status || r.participant_status || 'Attend').trim().toUpperCase();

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
                <tr>
                    <td style="font-weight: 700; font-family: monospace; font-size: 9px; white-space: nowrap; color: #004085; padding: 2px 6px;">${date}</td>
                    <td style="font-size: 9.5px; font-weight: 600; color: #0f172a; padding: 2px 6px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" class="text-truncate" title="${title}">${title}</td>
                    <td class="text-center" style="padding: 2px 6px; white-space: nowrap;">${statusBadge}</td>
                </tr>
            `;
        });
        histBody.innerHTML = html;
    }

    function loadStaffTrainingRecords(empNo) {
        empNo = (empNo || '').trim();
        if (!empNo) return;
        const histUrl = @json(url('/api/employee')) + `/${encodeURIComponent(empNo)}/training-history`;
        fetch(histUrl)
            .then(res => res.json())
            .then(data => {
                const records = Array.isArray(data) ? data : (data.history || []);
                renderStaffTrainingRecords(empNo, records);
            })
            .catch(() => {
                const histBody = document.getElementById('staffHistBody');
                if (histBody) histBody.innerHTML = `<tr><td colspan="3" class="text-center py-2 text-danger font-weight-bold" style="font-size: 9.5px;">Error loading training records.</td></tr>`;
                const lblFooterCount = document.getElementById('lblStaffHistFooterCount');
                if (lblFooterCount) lblFooterCount.textContent = '0';
            });
    }

    // Live Typeahead Dropdown Implementation
    let paxSearchTimer = null;
    let selectedPaxIndex = -1;

    function performLivePaxEmployeeSearch(rawQuery) {
        const query = (rawQuery || '').trim();
        selectedPaxIndex = -1;

        if (!query || query === '-') {
            $('#pax-live-search-dropdown').addClass('d-none').hide();
            $('#pax-live-search-list').empty();
            return;
        }

        // 1. FAST PATH: RAM Cache (<0.2ms)
        if (_activeStaffDirectory && _activeStaffDirectory.length > 0) {
            const upperQ = query.toUpperCase();
            const prefixMatches = [];
            const containsMatches = [];

            for (let i = 0; i < _activeStaffDirectory.length; i++) {
                const emp = _activeStaffDirectory[i];
                const no = (emp.empno || emp.EmpNo || '').toUpperCase();
                const name = (emp.empname || emp.EmpName || '').toUpperCase();

                if (no.startsWith(upperQ)) {
                    prefixMatches.push(emp);
                } else if (no.includes(upperQ) || name.includes(upperQ)) {
                    containsMatches.push(emp);
                }
                if (prefixMatches.length + containsMatches.length >= 35) break;
            }

            const matches = prefixMatches.concat(containsMatches).slice(0, 25);
            if (matches.length > 0) {
                clearTimeout(paxSearchTimer);
                renderLivePaxDropdown(matches);
                return;
            }
        }

        // 2. SLOW PATH: Server Search Fallback
        clearTimeout(paxSearchTimer);
        paxSearchTimer = setTimeout(() => {
            $.ajax({
                url: '{{ route("employee.search") }}',
                type: 'GET',
                data: { q: query },
                success: function(res) {
                    renderLivePaxDropdown(res);
                },
                error: function() {
                    $('#pax-live-search-dropdown').addClass('d-none').hide();
                }
            });
        }, 120);
    }

    function renderLivePaxDropdown(res) {
        const list = $('#pax-live-search-list');
        list.empty();
        selectedPaxIndex = -1;

        if (!res || res.length === 0) {
            list.append('<div class="p-2 text-center text-muted font-italic" style="font-size: 10px;">NO MATCHING EMPLOYEES</div>');
            $('#pax-live-search-dropdown').removeClass('d-none').show();
            return;
        }

        res.forEach((emp, index) => {
            const empNo = emp.EmpNo || emp.empno || '';
            const empName = emp.EmpName || emp.empname || '';
            const dept = emp.Dept || emp.dept || emp.Post || emp.position || '-';

            const item = $(`<div class="emp-autocomplete-item" data-index="${index}" data-empno="${empNo}" data-empname="${empName}">
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <span class="font-weight-bold font-monospace text-primary" style="font-size: 11px; min-width: 48px;">${empNo}</span>
                    <strong class="text-dark" style="font-size: 11px;">${empName}</strong>
                </div>
                <span class="badge badge-light border text-muted" style="font-size: 9px; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                    ${dept}
                </span>
            </div>`);

            item.on('mousedown', function(e) {
                e.preventDefault();
                selectPaxEmployeeFromTypeahead(empNo, empName);
            });

            list.append(item);
        });

        $('#pax-live-search-dropdown').removeClass('d-none').show();
    }

    function selectPaxEmployeeFromTypeahead(empNo, empName) {
        $('#paxEmpNo').val(empNo);
        $('#paxEmpName').val(empName);
        $('#pax-live-search-dropdown').addClass('d-none').hide();
        $('#pax-live-search-list').empty();
        fetchAndPopulatePaxDetails(empNo);
    }

    // Keyboard navigation in typeahead
    function highlightPaxTypeaheadItem(items) {
        items.removeClass('active');
        if (selectedPaxIndex >= 0 && selectedPaxIndex < items.length) {
            const active = $(items[selectedPaxIndex]);
            active.addClass('active');
            const dropdown = $('#pax-live-search-dropdown');
            const itemTop = active.position().top;
            if (itemTop < 0) {
                dropdown.scrollTop(dropdown.scrollTop() + itemTop);
            } else if (itemTop + active.outerHeight() > dropdown.height()) {
                dropdown.scrollTop(dropdown.scrollTop() + (itemTop + active.outerHeight() - dropdown.height()));
            }
        }
    }

    function handlePaxKeydown(e) {
        const dropdown = $('#pax-live-search-dropdown');
        const items = dropdown.find('.emp-autocomplete-item[data-empno]');

        if (!dropdown.hasClass('d-none') && items.length > 0) {
            if (e.which === 40) { // Down
                e.preventDefault();
                selectedPaxIndex = (selectedPaxIndex + 1) % items.length;
                highlightPaxTypeaheadItem(items);
                return;
            } else if (e.which === 38) { // Up
                e.preventDefault();
                selectedPaxIndex = (selectedPaxIndex - 1 + items.length) % items.length;
                highlightPaxTypeaheadItem(items);
                return;
            } else if (e.which === 13) { // Enter
                e.preventDefault();
                if (selectedPaxIndex >= 0 && selectedPaxIndex < items.length) {
                    const activeItem = $(items[selectedPaxIndex]);
                    selectPaxEmployeeFromTypeahead(activeItem.data('empno'), activeItem.data('empname'));
                } else {
                    dropdown.addClass('d-none').hide();
                    const queryVal = ($('#paxEmpNo').val() || $('#paxEmpName').val() || '').trim();
                    if (queryVal && queryVal !== '-') {
                        fetchAndPopulatePaxDetails(queryVal);
                    }
                }
                return;
            } else if (e.which === 27) { // Escape
                dropdown.addClass('d-none').hide();
                return;
            }
        } else if (e.which === 13) {
            e.preventDefault();
            const queryVal = ($('#paxEmpNo').val() || '').trim();
            if (queryVal && queryVal !== '-') {
                fetchAndPopulatePaxDetails(queryVal);
            }
        }
    }

    // Document Ready Event Bindings for Participant Live Search
    $(document).ready(function() {
        let paxDebounce = null;

        $('#paxEmpNo').on('input', function() {
            const val = $(this).val().trim();
            performLivePaxEmployeeSearch(val);

            // Auto-load if user types complete employee number (4+ chars)
            clearTimeout(paxDebounce);
            if (val.length >= 4 && val !== '-') {
                paxDebounce = setTimeout(() => {
                    if (val !== _lastLoadedPaxEmpNo) {
                        fetchAndPopulatePaxDetails(val);
                    }
                }, 400);
            }
        });

        $('#paxEmpNo').on('change blur', function() {
            const val = $(this).val().trim();
            if (val && val !== '-' && val !== _lastLoadedPaxEmpNo) {
                fetchAndPopulatePaxDetails(val);
            }
        });

        $('#paxEmpNo').on('focus click', function() {
            const val = $(this).val().trim();
            if (val && val !== '-') {
                performLivePaxEmployeeSearch(val);
            }
        });

        $('#paxEmpName').on('input', function() {
            const val = $(this).val().trim();
            performLivePaxEmployeeSearch(val);
        });

        $('#paxEmpName').on('focus click', function() {
            const val = $(this).val().trim();
            if (val && val !== '-') {
                performLivePaxEmployeeSearch(val);
            }
        });

        $('#paxEmpNo, #paxEmpName').on('keydown', function(e) {
            handlePaxKeydown(e);
        });

        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#paxEmpNo, #paxEmpName, #pax-live-search-dropdown').length) {
                $('#pax-live-search-dropdown').addClass('d-none').hide();
            }
        });
    });

    // Modal Employee Lookup for "..." Button
    let paxLookupTimeout = null;
    function openPaxLookupModal() {
        window._lookupTarget = 'pax';
        const labelEl = document.getElementById('modalPaxLookupLabel');
        if (labelEl) labelEl.innerHTML = '<i class="bi bi-person-bounding-box mr-1"></i> Select Employee';
        $('#modalPaxLookup').modal('show');
        setTimeout(() => {
            const input = document.getElementById('paxLookupSearch');
            if (input) {
                input.value = '';
                input.focus();
                onPaxLookupSearchInput('');
            }
        }, 300);
    }

    function onPaxLookupSearchInput(val) {
        clearTimeout(paxLookupTimeout);
        paxLookupTimeout = setTimeout(() => {
            loadPaxLookupResults(val);
        }, 250);
    }

    function loadPaxLookupResults(term) {
        const tbody = document.getElementById('paxLookupResultsBody');
        const statusEl = document.getElementById('paxLookupStatus');
        if (!tbody) return;

        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-3 text-muted"><div class="spinner-border spinner-border-sm text-primary mr-1" role="status"></div> Loading employees...</td></tr>`;

        const queryTerm = (term || '').trim();
        const url = queryTerm.length >= 1 ? `/employee/search?term=${encodeURIComponent(queryTerm)}` : `/employee/search?term=00`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                tbody.innerHTML = '';
                if (!data || data.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted font-italic">No employees found matching "${escapeHtml(queryTerm)}".</td></tr>`;
                    if (statusEl) statusEl.innerText = '0 employees found';
                    return;
                }

                if (statusEl) statusEl.innerText = `Found ${data.length} employee${data.length === 1 ? '' : 's'}`;

                data.forEach(item => {
                    const no = escapeHtml(item.empno || item.EmpNo || '');
                    const name = escapeHtml(item.empname || item.EmpName || '');
                    const dept = escapeHtml(item.dept || item.Dept || '-');
                    const grade = escapeHtml(item.grade || item.Grade || '-');
                    const post = escapeHtml(item.post || item.Post || item.position || '-');

                    const tr = document.createElement('tr');
                    tr.style.cursor = 'pointer';
                    tr.innerHTML = `
                        <td style="font-weight: 700; font-family: monospace; color: #004085;">${no}</td>
                        <td style="font-weight: 600;">${name}</td>
                        <td><span class="badge badge-light border text-dark font-weight-bold">${dept}</span></td>
                        <td>${grade}</td>
                        <td><small class="text-muted font-weight-bold">${post}</small></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-primary font-weight-bold py-0 px-2" style="font-size: 10px; background-color: #004085; border-color: #004085;">Select</button>
                        </td>
                    `;
                    tr.onclick = () => {
                        $('#modalPaxLookup').modal('hide');
                        if (window._lookupTarget === 'trainer') {
                            if (typeof _lastLoadedTrainerEmpNo !== 'undefined') _lastLoadedTrainerEmpNo = no;
                            $('#TrainerEmpNo').val(no);
                            $('#TrainerNameInt').val(name);
                            window._lookupTarget = 'pax';
                        } else {
                            fetchAndPopulatePaxDetails(no);
                        }
                    };
                    tbody.appendChild(tr);
                });
            })
            .catch(err => {
                console.error(err);
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-3 text-danger font-weight-bold">Error loading employee search results.</td></tr>`;
            });
    }

    // Render Free Scrolling Participant Roster Table (8 Kolum untuk Layout Penuh)
    function renderRosterTable(scrollToNew = true) {
        const rosterBody = document.getElementById('rosterBody');
        const countBadge = document.getElementById('rosterCountBadge');
        const totalFooterCount = document.getElementById('lblRosterTotalCount');
        if (!rosterBody) return;
        rosterBody.innerHTML = '';

        const totalItems = allRosterParticipants ? allRosterParticipants.length : 0;
        if (countBadge) countBadge.textContent = `${totalItems} Participant${totalItems === 1 ? '' : 's'}`;
        if (totalFooterCount) totalFooterCount.textContent = totalItems;

        const regEl = document.getElementById('lblRegistered');
        if (regEl) regEl.innerText = totalItems;

        const actualEl = document.getElementById('lblActual');
        if (actualEl) {
            const actualCount = allRosterParticipants ? allRosterParticipants.filter(p => {
                const rawAttend = (p.status || 'YES').toUpperCase().trim();
                return rawAttend === 'YES' || rawAttend === 'REGISTERED' || rawAttend === 'ATTENDED';
            }).length : 0;
            actualEl.innerText = actualCount;
        }

        if (!allRosterParticipants || allRosterParticipants.length === 0) {
            rosterBody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted font-italic">No participants registered.</td></tr>`;
            return;
        }

        allRosterParticipants.forEach((p) => {
            const empNo = escapeHtml(p.empno || '');
            const name = escapeHtml(p.name || '');
            const dept = escapeHtml(p.deptcode || '-');
            const grade = escapeHtml(p.grade || '-');
            const position = escapeHtml(p.position || '-');
            const rawStatus = (p.status || 'REGISTERED').toUpperCase().trim();
            const isAttended = rawStatus === 'ATTENDED' || rawStatus === 'YES' || rawStatus === 'QR';
            const isAbsent = rawStatus === 'NO' || rawStatus === 'ABSENT' || rawStatus === 'CANCELLED';

            let attendBadge = `<span class="badge" style="background-color: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; font-weight: 800; font-size: 8.5px; padding: 2px 6px; border-radius: 3px;">REGISTERED</span>`;
            if (isAttended) {
                attendBadge = `<span class="badge" style="background-color: #dcfce7; color: #15803d; border: 1px solid #86efac; font-weight: 800; font-size: 8.5px; padding: 2px 6px; border-radius: 3px;">ATTENDED</span>`;
            } else if (isAbsent) {
                attendBadge = `<span class="badge" style="background-color: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; font-weight: 800; font-size: 8.5px; padding: 2px 6px; border-radius: 3px;">ABSENT</span>`;
            }

            const isNewlyAdded = _lastAddedPaxEmpNo && empNo.toUpperCase() === String(_lastAddedPaxEmpNo).toUpperCase();
            const highlightStyle = isNewlyAdded ? 'background-color: #e0f2fe !important; box-shadow: inset 4px 0 0 #004085 !important;' : '';
            const notes = escapeHtml(p.notes || '-');

            rosterBody.innerHTML += `
                <tr style="cursor: pointer; ${highlightStyle}" data-empno="${empNo}" onclick="fetchAndPopulatePaxDetails('${empNo}')" title="Click to view details and staff training records">
                    <td style="font-weight: 700; font-family: monospace; color: #004085;">${empNo}</td>
                    <td style="font-weight: 600; color: #0f172a;">${name}</td>
                    <td><span class="badge badge-light border font-weight-bold text-dark" style="font-size: 9.5px;">${dept}</span></td>
                    <td class="text-center" style="font-weight: 700; font-size: 9.5px; color: #475569;">${grade}</td>
                    <td style="font-size: 9.5px; color: #334155;" class="text-truncate" title="${position}">${position}</td>
                    <td class="text-center">${attendBadge}</td>
                    <td style="font-size: 9px; color: #64748b;" class="text-truncate" title="${notes}">${notes}</td>
                    <td class="text-center" onclick="event.stopPropagation()">
                        <button class="btn btn-sm btn-danger py-0 px-1.5" type="button" onclick="removePax('${empNo}')" ${!isEditMode ? 'disabled' : ''} title="Remove"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            `;
        });

        // Scroll to newly added row for visual confirmation
        if (scrollToNew && _lastAddedPaxEmpNo) {
            setTimeout(() => {
                const targetRow = document.querySelector(`#rosterBody tr[data-empno="${_lastAddedPaxEmpNo}"]`);
                if (targetRow) {
                    targetRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }, 80);
        }
    }

    function removePax(empNo) {
        if (!isEditMode) return;
        allRosterParticipants = allRosterParticipants.filter(p => (p.empno || '') !== empNo);
        const countEl = document.getElementById('lblRegistered');
        if (countEl) countEl.innerText = allRosterParticipants.length;

        // If removed pax is currently in the inputs, clear them
        const curPaxNo = (document.getElementById('paxEmpNo')?.value || '').trim();
        if (curPaxNo.toLowerCase() === (empNo || '').toLowerCase()) {
            clearPaxFields();
        }

        renderRosterTable();

        // Standard 1: Auto-close executive dialog box informing the user
        showAutoCloseAlert('info', 'Participant Removed', 'Staff ' + empNo + ' removed from participant list.', 2000);
    }
</script>
