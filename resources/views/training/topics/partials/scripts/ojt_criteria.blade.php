<script>
    // ============================================
    // POSITION MASTER & GRADE RESOLUTION (SY_0140)
    // ============================================
    window.positionGradeMap = @json($positionGradeMap ?? []);

    function onPositionSelectChange() {
        const sel = $('#app_position_select');
        const pos = sel.val() ? sel.val().trim() : '';
        let grade = '';
        if (pos) {
            const optGrade = sel.find('option:selected').data('grade');
            if (optGrade !== undefined && optGrade !== null && optGrade !== '') {
                grade = String(optGrade).trim();
            } else if (window.positionGradeMap && window.positionGradeMap[pos]) {
                grade = String(window.positionGradeMap[pos]).trim();
            }
        }
        $('#app_grade_input').val(grade);
    }

    // ============================================
    // POSITION INLINE ADD (IN_0150H)
    // ============================================
    function addPositionFromInlineRow() {
        if (!isEditMode) return;
        const div     = $('#app_div_select').val()    || '-';
        const dept    = $('#app_dept_select').val()   || '-';
        const sect    = $('#app_sec_select').val()    || '-';
        const subsec  = $('#app_subsec_select').val() || '-';
        const unit    = $('#app_unit_select').val()   || '-';
        const pos     = $('#app_position_select').val() || '';
        const grade   = $('#app_grade_input').val() ? $('#app_grade_input').val().trim() : '';
        const effDate = $('#app_effdate_input').val() ? $('#app_effdate_input').val().trim() : '';
        let ojt = $('#app_ojt_input').val() ? $('#app_ojt_input').val().trim() : '';
        if (ojt === '__custom__') {
            ojt = '';
        }

        if (div === '-' && dept === '-' && sect === '-' && subsec === '-' && unit === '-' && !pos) {
            showAlertModal('Please select at least one org scope level (Division, Dept, Section, Sub-Section, or Unit) or a Position.', 'Validation', 'warning');
            return;
        }
        if (!pos) {
            showAlertModal('Position is required. Please select a Position / Designation.', 'Validation', 'warning');
            return;
        }

        positionList.push({
            DivCode:     div,
            DeptCode:    dept,
            SectCode:    sect,
            SubSectCode: subsec,
            UnitCode:    unit,
            Position:    pos,
            OJTCodeNo:   ojt,
            OJTEffDate:  effDate,
            Grade:       grade,
            Status:      'ACTIVE',
        });
        renderPositions();

        // Also check matching grade checkbox in Grade Mapping card
        if (grade) {
            const gCode = grade.replace(/GRADE/i, 'G').trim().toUpperCase();
            const $gChk = $(`#grade_${gCode.toLowerCase()}`);
            if ($gChk.length && !$gChk.is(':checked')) {
                $gChk.prop('checked', true).trigger('change');
            }
        }

        // Reset inline inputs
        $('#app_div_select').val('-');
        populateDeptDropdown('-', '-');
        $('#app_position_select').val('');
        $('#app_grade_input').val('');
        $('#app_ojt_input').val('');
        $('#app_effdate_input').val('');
        if (typeof filterAppOjtByScope === 'function') {
            filterAppOjtByScope('');
        }
        updateOrgHint();
    }


    // Alias kept for backward compat
    function addApplicabilityFromSelect() { addPositionFromInlineRow(); }

    // Legacy addApplicability (modal) — delegates to positionList
    function addApplicability() {
        const div = $('#selDiv').val() || '-';
        const dept = $('#selDept').val() || '-';
        const sect = $('#selSect').val() || '-';

        positionList.push({
            DivCode: div, DeptCode: dept, SectCode: sect,
            SubSectCode: '-', UnitCode: '-', Position: '',
            OJTCodeNo: '', OJTEffDate: '', Grade: '', Status: 'ACTIVE',
        });
        renderPositions();
        $('#modalApp').modal('hide');
    }

    // SOP
    // SOP AJAX Live Search
    let sopSearchTimer = null;
    let selectedSopForAdd = null;

    function addSopFromDirectInput() {
        if (!isEditMode) return;
        const val = selectedSopForAdd ? selectedSopForAdd.id : ($('#direct_sop_input').val().trim());
        const name = selectedSopForAdd ? selectedSopForAdd.name : '';
        const rev = selectedSopForAdd ? selectedSopForAdd.rev : '';
        const effDate = selectedSopForAdd ? (selectedSopForAdd.effective_date || '-') : '-';
        if (!val) {
            showAlertModal('Please select a valid SOP from the search results.', 'SOP Validation', 'warning');
            return;
        }
        const exists = sopList.some(s => (typeof s === 'object' ? s.id : s) === val);
        if (!exists) {
            sopList.push({
                id: val,
                sop_no: val,
                title: name || (masterSopMap[val] || '-'),
                rev: rev || '-',
                effective_date: effDate || '-'
            });
            renderSops();
        } else {
            showAlertModal(`SOP '${val}' is already linked.`, 'Duplicate SOP', 'warning');
        }
        $('#direct_sop_input').val('');
        $('#sopSearchDropdown').hide();
        selectedSopForAdd = null;
    }

    $(document).ready(function() {
        // SOP live search
        $(document).on('input', '#direct_sop_input', function() {
            const q = $(this).val().trim();
            clearTimeout(sopSearchTimer);
            selectedSopForAdd = null;
            if (q.length < 2) { $('#sopSearchDropdown').hide(); return; }
            sopSearchTimer = setTimeout(function() {
                $.ajax({
                    url: '{{ route("api.training.sop_search") }}',
                    data: { q: q },
                    success: function(res) {
                        const results = res.results || [];
                        if (results.length === 0) {
                            $('#sopSearchDropdown').html('<div style="padding:8px 10px; color:#64748b;">No active SOPs found.</div>').show();
                            return;
                        }
                        let html = '';
                        results.forEach(r => {
                            const revBadge = `<span class="badge" style="background-color: #000000 !important; color: #ffffff !important; font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 4px; letter-spacing: 0.5px; box-shadow: 0 1px 2px rgba(0,0,0,0.25);">Rev: ${r.rev || '-'}</span>`;
                            const effBadge = `<span class="badge" style="background-color: #000000 !important; color: #ffffff !important; font-size: 9.5px; font-weight: 800; padding: 2px 7px; border-radius: 4px; letter-spacing: 0.3px; box-shadow: 0 1px 2px rgba(0,0,0,0.25);">Eff: ${r.effective_date || '-'}</span>`;
                            html += `<div class="sop-search-item" style="padding:5px 8px; cursor:pointer; border-bottom:1px solid #f1f5f9;" 
                                data-id="${r.id}" data-name="${r.name.replace(/"/g, '&quot;')}" data-rev="${r.rev || ''}" data-effdate="${r.effective_date || '-'}"
                                onmousedown="selectSopResult(this)">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span style="font-weight:700; color:#004085; font-size:10.5px;">${r.id}</span>
                                    <div class="d-flex align-items-center" style="gap:4px;">
                                        ${revBadge}
                                        ${effBadge}
                                    </div>
                                </div>
                                <div style="color:#334155; font-size:9.5px; line-height:1.2; margin-top:2px;">${r.name}</div>
                            </div>`;
                        });
                        $('#sopSearchDropdown').html(html).show();
                    },
                    error: function() { $('#sopSearchDropdown').hide(); }
                });
            }, 300);
        });

        $(document).on('blur', '#direct_sop_input', function() {
            setTimeout(() => $('#sopSearchDropdown').hide(), 200);
        });

        $(document).on('focus', '#direct_sop_input', function() {
            if ($(this).val().trim().length >= 2) { $('#sopSearchDropdown').show(); }
        });

        // Trainer dynamic modal event listeners
        $('#modalTrainer').on('shown.bs.modal', function () {
            $('#trainerSearchInput').val('');
            filterTrainerSearch();
            $('#trainerSearchInput').focus();
            $('#modalTrainerLinkedCount').text(trainerList.length);
        });

        $(document).on('keydown', '#trainerSearchInput', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const $firstRow = $('#tableTrainerSearch tbody tr.trainer-row-item:not(.bg-light)').first();
                if ($firstRow.length) {
                    const id = $firstRow.data('id');
                    const name = $firstRow.data('name');
                    addTrainerDirect(id, name, $firstRow.find('button')[0], false);
                }
            }
        });
    });

    function selectSopResult(el) {
        const id = $(el).data('id');
        const name = $(el).data('name');
        const rev = $(el).data('rev');
        const effDate = $(el).data('effdate') || '-';
        selectedSopForAdd = { id: id, name: name, rev: rev, effective_date: effDate };
        $('#direct_sop_input').val(id + (rev ? ' (Rev ' + rev + ')' : '') + (effDate && effDate !== '-' ? ' [' + effDate + ']' : '') + ' - ' + name);
        $('#sopSearchDropdown').hide();
    }

    // ==========================================
    // SOP MASTER MODAL LOOKUP (#modalSopMaster)
    // ==========================================
    let sopModalDebounceTimer = null;

    function openSopLookupModal() {
        if (!isEditMode) return;
        $('#modalSopMaster').modal('show');
        loadSopMasterList(false);
    }

    function debounceSopModalSearch() {
        clearTimeout(sopModalDebounceTimer);
        sopModalDebounceTimer = setTimeout(function() {
            loadSopMasterList(false);
        }, 250);
    }

    function triggerSopModalSearch() {
        clearTimeout(sopModalDebounceTimer);
        loadSopMasterList(false);
    }

    function loadSopMasterList(forceRefresh) {
        const q = ($('#modalSopSearchInput').val() || '').trim();
        const type = $('input[name="sopSearchType"]:checked').val() || 'no';
        const tbody = $('#tableSopMasterModalBody');
        tbody.html('<tr><td colspan="6" class="text-center text-muted py-4" style="font-size:11.5px;"><div class="spinner-border spinner-border-sm text-primary mr-1" role="status"></div> Loading active SOP master list...</td></tr>');

        $.ajax({
            url: '{{ route("api.training.sop_search") }}',
            data: {
                q: q,
                type: type,
                modal: 1,
                all: (q === '' ? 1 : 0)
            },
            success: function(res) {
                const results = res.results || [];
                $('#modalSopCount').text(res.total !== undefined ? res.total : results.length);

                if (results.length === 0) {
                    tbody.html('<tr><td colspan="6" class="text-center text-muted py-4" style="font-size:11.5px;">No active SOPs matched your search criteria.</td></tr>');
                    return;
                }

                let html = '';
                results.forEach((r, idx) => {
                    const rowNo = idx + 1;
                    const rId = (r.id || '').replace(/"/g, '&quot;');
                    const rName = (r.name || '').replace(/"/g, '&quot;');
                    const rRev = (r.rev || '-').replace(/"/g, '&quot;');
                    const rEff = (r.effective_date || '-').replace(/"/g, '&quot;');
                    const isLinked = sopList.some(s => (typeof s === 'object' ? s.id : s) === r.id);

                    html += `<tr style="cursor: pointer;" class="sop-master-modal-row"
                        data-id="${rId}" data-name="${rName}" data-rev="${rRev}" data-eff="${rEff}"
                        ondblclick="selectSopFromModal('${rId}', '${rName}', '${rRev}', '${rEff}', true)">
                        <td style="text-align: center; color: #64748b; font-weight: 700; font-size: 11px;">${rowNo}</td>
                        <td style="font-weight: 800; color: #004085; font-size: 11.5px; white-space: nowrap;">${r.id}</td>
                        <td style="text-align: center;">
                            <span class="badge" style="background-color: #000000 !important; color: #ffffff !important; font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 4px;">${r.rev || '-'}</span>
                        </td>
                        <td style="font-size: 11px; color: #0f172a; font-weight: 600;">${r.name}</td>
                        <td style="text-align: center; font-weight: 700; color: #004085; font-size: 11px; white-space: nowrap;">${r.effective_date || '-'}</td>
                        <td style="text-align: center; white-space: nowrap;">
                            ${isLinked 
                                ? '<span class="badge badge-success px-2 py-1" style="font-size: 10px;"><i class="bi bi-check2-circle mr-1"></i>Linked</span>' 
                                : `<button type="button" class="btn btn-sm btn-primary py-0 px-2" style="font-size: 10px; height: 22px; line-height: 1; font-weight: 700;" onclick="selectSopFromModal('${rId}', '${rName}', '${rRev}', '${rEff}', false)"><i class="bi bi-check2"></i> Select</button>`}
                        </td>
                    </tr>`;
                });
                tbody.html(html);
            },
            error: function() {
                tbody.html('<tr><td colspan="6" class="text-center text-danger py-3" style="font-size:11.5px;"><i class="bi bi-exclamation-triangle-fill mr-1"></i> Failed to query active SOP master list.</td></tr>');
                $('#modalSopCount').text('0');
            }
        });
    }

    function selectSopFromModal(id, name, rev, effDate, autoAdd) {
        selectedSopForAdd = { id: id, name: name, rev: rev, effective_date: effDate };
        $('#direct_sop_input').val(id + (rev && rev !== '-' ? ' (Rev ' + rev + ')' : '') + (effDate && effDate !== '-' ? ' [' + effDate + ']' : '') + ' - ' + name);
        $('#modalSopMaster').modal('hide');
        if (autoAdd && isEditMode) {
            addSopFromDirectInput();
        } else {
            $('#btnAddSopDirect').focus();
        }
    }

    $(document).ready(function() {
        $('#modalSopMaster').on('shown.bs.modal', function() {
            $('#modalSopSearchInput').focus();
        });
        $(document).on('keydown', '#modalSopSearchInput', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                loadSopMasterList(false);
            }
        });
    });

    function addSop() {
        const val = $('#inputSOPNo').val() ? $('#inputSOPNo').val().trim() : '';
        if(!val) {
            showAlertModal('Please select a valid SOP Number from the master list.', 'SOP Validation', 'warning');
            return;
        }

        const exists = sopList.some(s => (typeof s === 'object' ? s.id : s) === val);
        if(!exists) {
            sopList.push({
                id: val,
                sop_no: val,
                title: masterSopMap[val] || '-',
                rev: '-',
                effective_date: '-'
            });
            renderSops();
        } else {
            showAlertModal(`SOP No '${val}' is already linked to this topic.`, 'Duplicate SOP', 'warning');
        }
        $('#inputSOPNo').val('');
        $('#modalSop').modal('hide');
    }

    function removeSop(index) {
        sopList.splice(index, 1);
        renderSops();
    }

    function renderSops() {
        let html = '';
        sopList.forEach((sop, index) => {
            const sopCode = typeof sop === 'object' ? (sop.id || sop.sop_no || '') : sop;
            const sopTitle = (typeof sop === 'object' && sop.title) ? sop.title : (masterSopMap[sopCode] || '-');
            const sopRev = (typeof sop === 'object' && sop.rev !== undefined && sop.rev !== '') ? sop.rev : '-';
            const sopEffDate = (typeof sop === 'object' && sop.effective_date !== undefined && sop.effective_date !== '') ? sop.effective_date : '-';
            html += `<tr>
                <td style="font-weight:800; color:#004085; font-size:11.5px; padding:4px 4px;">${sopCode}</td>
                <td style="color:#0f172a; font-weight:600; font-size:11.5px; line-height:1.3; padding:4px 4px;">${sopTitle}</td>
                <td style="width:55px; text-align:center; padding:3px 2px;">
                    <span class="badge" style="background-color:#000000 !important; color:#ffffff !important; font-weight:800; font-size:11px; padding:2px 6px; border-radius:4px; display:inline-block; min-width:30px; letter-spacing:0.5px; box-shadow:0 1px 2px rgba(0,0,0,0.25); border:1px solid #1e293b;" title="Revision: ${sopRev}">
                        ${sopRev}
                    </span>
                </td>
                <td style="width:95px; text-align:center; padding:3px 2px;">
                    <span class="badge" style="background-color:#000000 !important; color:#ffffff !important; font-weight:800; font-size:10px; padding:2px 6px; border-radius:4px; display:inline-block; white-space:nowrap; letter-spacing:0.3px; box-shadow:0 1px 2px rgba(0,0,0,0.25); border:1px solid #1e293b;" title="Effective Date: ${sopEffDate}">
                        ${sopEffDate}
                    </span>
                </td>
                <td style="width:24px; text-align:center; padding:2px 1px;">
                    <button type="button" class="action-del-btn" style="display:${isEditMode ? 'inline-flex' : 'none'} !important;" onclick="removeSop(${index})" title="Remove SOP"><i class="bi bi-trash3-fill"></i></button>
                    <input type="hidden" name="sops[]" value="${sopCode}">
                </td>
            </tr>`;
        });
        if(sopList.length === 0) {
            html = '<tr><td colspan="5" class="text-center text-muted py-2" style="font-size: 10.5px;">No linked SOPs.</td></tr>';
        }
        $('#tableSop tbody').html(html);
    }

    // Trainers
    function addTrainer() {
        showAddTrainerModal();
    }

    function showAddTrainerModal() {
        if (!isEditMode) return;
        $('#modalTrainer').modal('show');
    }

    // Dynamic Staff / Trainer Search & Auto-Filter
    function filterTrainerSearch() {
        const rawQ = ($('#trainerSearchInput').val() || '').trim();
        const tokens = rawQ.toLowerCase().split(/\s+/).filter(Boolean);
        const tbody = $('#tableTrainerSearch tbody');
        const countSpan = $('#trainerSearchResultCount');

        let matches = allEmployees || [];
        if (tokens.length > 0) {
            matches = matches.filter(e => {
                const id = (e.id || '').toLowerCase();
                const name = (e.name || '').toLowerCase();
                return tokens.every(token => id.includes(token) || name.includes(token));
            });
        }

        if (tokens.length > 0) {
            countSpan.html(`Found <strong class="text-primary">${matches.length}</strong> matching staff`);
        } else {
            countSpan.html(`Showing top ${Math.min(matches.length, 100)} of ${allEmployees.length} staff (type to filter)`);
        }

        const displayList = tokens.length > 0 ? matches.slice(0, 200) : matches.slice(0, 100);

        if (displayList.length === 0) {
            tbody.html(`<tr><td colspan="3" class="text-center py-4 text-muted"><i class="bi bi-person-x text-warning mr-1" style="font-size:18px;"></i> No staff found matching "<strong>${$('<div>').text(rawQ).html()}</strong>"</td></tr>`);
            return;
        }

        let html = '';
        displayList.forEach(e => {
            const isLinked = trainerList.some(t => t.id === e.id);
            const safeName = (e.name || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
            const actionBtn = isLinked 
                ? `<span class="badge badge-success px-2 py-1" style="font-size:9.5px; font-weight:700;"><i class="bi bi-check2"></i> Linked</span>`
                : `<button type="button" class="btn btn-xs btn-primary font-weight-bold px-2" onclick="addTrainerDirect('${e.id}', '${safeName}', this, false)" style="font-size:9.5px; height:22px; line-height:1; white-space:nowrap;"><i class="bi bi-plus-lg"></i> Add</button>`;

            html += `<tr class="trainer-row-item ${isLinked ? 'bg-light text-muted' : ''}" data-id="${e.id}" data-name="${safeName}" ondblclick="addTrainerDirect('${e.id}', '${safeName}', this, true)" title="${isLinked ? 'Already linked' : 'Click Add or double-click row to link'}">
                <td style="width:110px; font-weight:700; color:#004085; font-size:10.5px; vertical-align:middle;">${e.id}</td>
                <td style="font-weight:600; color:#0f172a; font-size:11px; vertical-align:middle;">${e.name}</td>
                <td style="width:85px; text-align:center; vertical-align:middle;">${actionBtn}</td>
            </tr>`;
        });
        tbody.html(html);
    }

    function clearTrainerSearch() {
        $('#trainerSearchInput').val('');
        filterTrainerSearch();
        $('#trainerSearchInput').focus();
    }

    function addTrainerDirect(empNo, empName, btnEl, closeModalAfter) {
        if (!isEditMode) {
            showAlertModal('Form is not in edit mode. Please click Add New or Edit first.', 'Notice', 'info');
            return;
        }
        if (!empNo) return;
        if (!trainerList.some(t => t.id === empNo)) {
            trainerList.push({
                id: empNo,
                name: empName || empNo
            });
            renderTrainers();
        }
        if (btnEl) {
            const $row = $(btnEl).closest('tr');
            $row.addClass('bg-light text-muted');
            $row.find('td:last').html('<span class="badge badge-success px-2 py-1" style="font-size:9.5px; font-weight:700;"><i class="bi bi-check2"></i> Linked</span>');
        }
        if (closeModalAfter) {
            $('#modalTrainer').modal('hide');
        }
    }

    function removeTrainer(index) {
        trainerList.splice(index, 1);
        renderTrainers();
        if ($('#modalTrainer').is(':visible')) {
            filterTrainerSearch();
        }
    }

    // render trainers in table Trainer
    function renderTrainers() {
        let html = '';
        trainerList.forEach((t, index) => {
            html += `<tr>
                <td style="font-weight:800; color:#004085; font-size:11.5px; padding:4px 4px;">${t.id}</td>
                <td style="color:#0f172a; font-weight:700; font-size:11.5px; padding:4px 4px;">${t.name}</td>
                <td style="width:26px; text-align:center; padding:2px 1px;">
                    <button type="button" class="action-del-btn" style="display:${isEditMode ? 'inline-flex' : 'none'} !important;" onclick="removeTrainer(${index})" title="Remove Trainer"><i class="bi bi-trash3-fill"></i></button>
                    <input type="hidden" name="trainers[]" value="${t.id}">
                </td>
            </tr>`;
        });
        if(trainerList.length === 0) {
            html = '<tr><td colspan="3" class="text-center text-muted py-2">No trainers linked.</td></tr>';
        }
        $('#tableTrainer tbody').html(html);
        $('#modalTrainerLinkedCount').text(trainerList.length);
    }

    // ============================================================
    // TRAINING RECORDS (Sessions HR_0026 & Competency HR_0020)
    // ============================================================
    function switchTrRecordView(viewType) {
        activeTrRecordView = viewType;
        if (viewType === 'sessions') {
            $('#trSessionsPanel').show();
            $('#trCompletionsPanel').hide();
            $('#btnTrSessionsTab').addClass('active');
            $('#btnTrCompletionsTab').removeClass('active');
        } else {
            $('#trSessionsPanel').hide();
            $('#trCompletionsPanel').show();
            $('#btnTrCompletionsTab').addClass('active');
            $('#btnTrSessionsTab').removeClass('active');
        }
        filterTrainingRecords();
    }

    function renderTrSessions(sessions) {
        const tbody = $('#tableTrSessionsBody');
        if (!sessions || sessions.length === 0) {
            tbody.html('<tr><td colspan="9" class="text-center text-muted py-3" style="font-size:11px;"><i class="bi bi-info-circle mr-1"></i> No training sessions (<code>HR_0026</code>) recorded for this topic/OJT.</td></tr>');
            return;
        }

        let html = '';
        sessions.forEach(s => {
            const trs = s.TRS || '-';
            const title = s.TName || '-';
            const dateStr = (s.TSDate && s.TEDate && s.TSDate !== s.TEDate) ? `${s.TSDate} ~ ${s.TEDate}` : (s.TSDate || '-');
            const timeStr = (s.TSTime && s.TETime) ? `${s.TSTime} - ${s.TETime}` : (s.TSTime || '-');
            const venue = s.Venue || '-';
            const trainer = s.Trainer || '-';
            const attendees = `${s.Actual} / ${s.Target || '-'}`;
            const rawStatus = (s.Status || 'OPEN').toUpperCase();

            let statusBadge = '';
            if (rawStatus === 'OPEN' || rawStatus === 'ACTIVE' || rawStatus === 'CONFIRMED' || rawStatus === 'IN_PROGRESS') {
                statusBadge = `<span class="badge badge-success" style="background-color:#15803d !important; font-size:10px; font-weight:700;">${rawStatus}</span>`;
            } else if (rawStatus === 'CLOSED' || rawStatus === 'CONCLUDED') {
                statusBadge = `<span class="badge badge-secondary" style="background-color:#475569 !important; font-size:10px; font-weight:700;">CLOSED</span>`;
            } else if (rawStatus === 'CANCELLED' || rawStatus === 'CANCELED') {
                statusBadge = `<span class="badge badge-danger" style="background-color:#dc2626 !important; font-size:10px; font-weight:700;">CANCEL</span>`;
            } else {
                statusBadge = `<span class="badge badge-light border" style="font-size:10px; font-weight:700;">${rawStatus}</span>`;
            }

            const actionBtn = trs && trs !== '-'
                ? `<a href="{{ url('/training/verification') }}/${encodeURIComponent(trs)}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-1.5" title="Open Training Session Verification" style="font-size:10px; line-height:1.2;"><i class="bi bi-box-arrow-up-right"></i></a>`
                : '<span class="text-muted">—</span>';

            html += `<tr>
                <td style="font-weight:800; color:#004085; font-size:11.5px; white-space:nowrap;">${trs}</td>
                <td style="font-weight:700; color:#0f172a; font-size:11.5px; line-height:1.25;" title="${title}">${title}</td>
                <td style="text-align:center; font-size:11px; white-space:nowrap; font-weight:600;">${dateStr}</td>
                <td style="text-align:center; font-size:10.5px; white-space:nowrap; color:#475569;">${timeStr}</td>
                <td style="font-size:11px; color:#334155;">${venue}</td>
                <td style="font-size:11px; font-weight:600; color:#0f172a;">${trainer}</td>
                <td style="text-align:center;"><span class="badge badge-light border" style="font-size:10.5px; font-weight:700; color:#004085; padding:2px 6px;">${attendees}</span></td>
                <td style="text-align:center;">${statusBadge}</td>
                <td style="text-align:center;">${actionBtn}</td>
            </tr>`;
        });
        tbody.html(html);
    }

    function renderTrCompletions(records) {
        const tbody = $('#tableTrCompletionsBody');
        if (!records || records.length === 0) {
            tbody.html('<tr><td colspan="9" class="text-center text-muted py-3" style="font-size:11px;"><i class="bi bi-info-circle mr-1"></i> No individual employee competency records (<code>HR_0020</code>) found for this topic.</td></tr>');
            return;
        }

        let html = '';
        records.forEach(r => {
            const empNo = r.EmpNo || '-';
            const empName = r.EmpName || '-';
            const deptSec = (r.Dept && r.Dept !== '-') ? `${r.Dept}${r.Sec && r.Sec !== '-' ? ' / ' + r.Sec : ''}` : '-';
            const dateStr = r.TDate || '-';
            const sopNo = r.SOPNo || '-';
            const trainer = r.Trainer || '-';
            const venue = r.Venue || '-';
            const period = r.Period ? `${r.Period} M` : '-';
            const rawStatus = (r.Status || 'Competence').trim();

            let statusBadge = '';
            if (rawStatus.toLowerCase() === 'competence') {
                statusBadge = `<span class="badge badge-success" style="background-color:#15803d !important; font-size:10px; font-weight:700;">Competence</span>`;
            } else if (rawStatus.toLowerCase() === 'observation') {
                statusBadge = `<span class="badge badge-warning" style="background-color:#b45309 !important; color:#ffffff !important; font-size:10px; font-weight:700;">Observation</span>`;
            } else {
                statusBadge = `<span class="badge badge-light border" style="font-size:10px; font-weight:700;">${rawStatus}</span>`;
            }

            const sopPill = (sopNo && sopNo !== '-')
                ? `<span class="badge badge-light border" style="font-size:10.5px; font-weight:700; color:#004085;">${sopNo}</span>`
                : '<span class="text-muted">—</span>';

            html += `<tr>
                <td style="font-weight:800; color:#004085; font-size:11.5px; white-space:nowrap;">${empNo}</td>
                <td style="font-weight:700; color:#0f172a; font-size:11.5px; line-height:1.25;">${empName}</td>
                <td style="font-size:10.5px; font-weight:600; color:#475569;">${deptSec}</td>
                <td style="text-align:center; font-size:11px; font-weight:600; white-space:nowrap;">${dateStr}</td>
                <td style="font-size:11px;">${sopPill}</td>
                <td style="font-size:11px; font-weight:600; color:#0f172a;">${trainer}</td>
                <td style="font-size:10.5px; color:#334155;">${venue}</td>
                <td style="text-align:center; font-size:10.5px; font-weight:700; color:#004085;">${period}</td>
                <td style="text-align:center;">${statusBadge}</td>
            </tr>`;
        });
        tbody.html(html);
    }

    function filterTrainingRecords() {
        const q = ($('#trSearchFilterInput').val() || '').trim().toLowerCase();
        if (activeTrRecordView === 'sessions') {
            if (!q) {
                renderTrSessions(topicTrainingSessions);
                return;
            }
            const filtered = topicTrainingSessions.filter(s => {
                return (s.TRS || '').toLowerCase().includes(q) ||
                       (s.TName || '').toLowerCase().includes(q) ||
                       (s.TSDate || '').toLowerCase().includes(q) ||
                       (s.Trainer || '').toLowerCase().includes(q) ||
                       (s.Venue || '').toLowerCase().includes(q) ||
                       (s.Status || '').toLowerCase().includes(q);
            });
            renderTrSessions(filtered);
        } else {
            if (!q) {
                renderTrCompletions(topicTrainingRecords);
                return;
            }
            const filtered = topicTrainingRecords.filter(r => {
                return (r.EmpNo || '').toLowerCase().includes(q) ||
                       (r.EmpName || '').toLowerCase().includes(q) ||
                       (r.Dept || '').toLowerCase().includes(q) ||
                       (r.Sec || '').toLowerCase().includes(q) ||
                       (r.TDate || '').toLowerCase().includes(q) ||
                       (r.Trainer || '').toLowerCase().includes(q) ||
                       (r.SOPNo || '').toLowerCase().includes(q) ||
                       (r.Status || '').toLowerCase().includes(q);
            });
            renderTrCompletions(filtered);
        }
    }

    // ============================================
    // TAB 2: CHANGE TITLE ACTION
    // ============================================
    function submitTitleChange() {
        const form = $('#titleChangeForm');
        if(!form[0].reportValidity()) return;

        showConfirmModal('Are you sure you want to CHANGE this training title?', function(confirmed) {
            if(confirmed) {
                $.ajax({
                    url: "{{ route('training.topics.change_title') }}",
                    type: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        if(res.success) {
                            showAlertModal(res.message, 'Title Change Success', 'success');
                            loadTopicDetails($('#txtOldTopicNo').val());
                        } else {
                            showAlertModal('Error: ' + res.message, 'Title Change Error', 'error');
                        }
                    },
                    error: function() {
                        showAlertModal('A system error occurred. Please verify your fields.', 'System Error', 'error');
                    }
                });
            }
        }, 'Change Title Confirmation');
    }

    // ============================================
    // TAB 3: TOPIC MIGRATION ACTION
    // ============================================
    function populateTargetDesc() {
        const selVal = $('#txtNew_TopicNo').val();
        if (selVal) {
            $('#txtManual_NewTopicNo').val('');
            const opt = $('#txtNew_TopicNo option:selected');
            const desc = opt.data('desc') || '';
            $('#txtNew_Desc').val(desc);
        }
    }

    function onManualTopicInput() {
        const val = $('#txtManual_NewTopicNo').val().trim();
        if (val) {
            $('#txtNew_TopicNo').val('');
            if (!$('#txtNew_Desc').val()) {
                $('#txtNew_Desc').val($('#txtCurr_Desc').val());
            }
        }
    }

    function generateNextTopicNo() {
        const $btn = $('#btnGenerateTopicNo');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Generating...');

        $.ajax({
            url: "{{ route('training.topics.generate_next_no') }}",
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.success && res.next_topic_no) {
                    $('#txtManual_NewTopicNo').val(res.next_topic_no);
                    $('#txtNew_TopicNo').val('');
                    if (!$('#txtNew_Desc').val()) {
                        $('#txtNew_Desc').val($('#txtCurr_Desc').val());
                    }
                    if (typeof showAlertToast === 'function') {
                        showAlertToast('Generated Next Topic No from SY_0040: ' + res.next_topic_no, 'success');
                    }
                } else {
                    showAlertModal('Failed to generate next topic number: ' + (res.message || 'Unknown error'), 'Generation Error', 'error');
                }
            },
            error: function() {
                showAlertModal('Failed to fetch next topic number from server.', 'Generation Error', 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    }

    function resetMigrateChecklist() {
        $('.migrate-step span[id]').text('PENDING').removeClass('sap-badge-success').addClass('sap-badge-warning');
    }

    function submitMigration() {
        const src = $('#txtCurr_TopicNo').val().trim();
        const manualDest = $('#txtManual_NewTopicNo').val().trim().toUpperCase();
        const selectDest = $('#txtNew_TopicNo').val();
        const dest = manualDest || selectDest;

        if(!dest) {
            showAlertModal('Please select a Target Topic No or enter a New Topic Number.', 'Migration Validation', 'warning');
            return;
        }

        if (src.toUpperCase() === dest.toUpperCase()) {
            showAlertModal('Source Topic No and Target Topic No cannot be identical.', 'Migration Validation', 'warning');
            return;
        }

        const isNewTopic = Boolean(manualDest && !selectDest);
        const confirmMsg = isNewTopic
            ? `Are you sure you want to MIGRATE all training sub-records and student history from '${src}' to a NEW topic '${dest}'? Once done, '${src}' will be purged.`
            : `Are you sure you want to MIGRATE all training sub-records and student history from '${src}' to '${dest}'? Once done, '${src}' will be purged.`;

        showConfirmModal(confirmMsg, function(confirmed) {
            if(confirmed) {
                // Set all checks to RUNNING
                $('.migrate-step span[id]').text('PROCESSING...').removeClass('sap-badge-warning').addClass('sap-badge-info');

                $.ajax({
                    url: "{{ route('training.topics.migrate') }}",
                    type: 'POST',
                    data: $('#migrateForm').serialize(),
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    success: function(res) {
                        if(res.success) {
                            $('.migrate-step span[id]').text('DONE').removeClass('sap-badge-info sap-badge-warning').addClass('sap-badge-success');
                            showAlertModal('Migration Completed Successfully!', 'Migration Complete', 'success');
                            setTimeout(() => window.location.reload(), 1500);
                        } else {
                            showAlertModal('Migration Failed: ' + res.message, 'Migration Failed', 'error');
                            resetMigrateChecklist();
                        }
                    },
                    error: function(xhr) {
                        const errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'A system error occurred during migration.';
                        showAlertModal(errMsg, 'System Error', 'error');
                        resetMigrateChecklist();
                    }
                });
            }
        }, 'Migrate Confirmation');
    }
    // ---------- POSITION MAPPING (IN_0150H) ----------
    let positionList = [];
    let selectedPositionIdx = -1;

    function renderPositions() {
        const tbody = $('#positionTableBody');
        if (!positionList || positionList.length === 0) {
            tbody.html('<tr><td colspan="11" class="text-center text-muted py-3" style="font-size:11px;">No OJT positions mapped. Click <strong>Add</strong> above to begin.</td></tr>');
            selectedPositionIdx = -1;
            return;
        }
        let html = '';
        positionList.forEach((p, i) => {
            const div     = p.DivCode    || '-';
            const dept    = p.DeptCode   || '-';
            const sect    = p.SectCode   || '-';
            const subsec  = p.SubSectCode|| '-';
            const unit    = p.UnitCode   || '-';
            const pos     = p.Position   || '';
            const ojt     = p.OJTCodeNo  || '';
            const effDate = p.OJTEffDate ? String(p.OJTEffDate).substring(0, 10) : '';
            const grade   = (p.Grade && p.Grade !== '-') ? p.Grade : ((window.positionGradeMap && window.positionGradeMap[pos]) ? window.positionGradeMap[pos] : '');
            const isSelected = (selectedPositionIdx === i);
            html += `<tr style="cursor: pointer; ${isSelected ? 'background-color: #e0f2fe;' : ''}" class="${isSelected ? 'selected-pos-row' : ''}" onclick="selectPositionRow(${i}, this)">
                <td style="font-weight:700; color:#475569; text-align:center; padding:4px 2px; font-size:11px;">${i + 1}</td>
                <td style="font-weight:800; color:#004085; text-align:center; padding:4px 2px; font-size:11.5px;">${div}</td>
                <td style="font-weight:800; color:#0f172a; text-align:center; padding:4px 2px; font-size:11.5px;">${dept}</td>
                <td style="font-weight:700; color:#1e293b; text-align:center; padding:4px 2px; font-size:11px;">${sect}</td>
                <td style="font-weight:600; color:#334155; text-align:center; padding:4px 2px; font-size:11px;">${subsec}</td>
                <td style="font-weight:600; color:#334155; text-align:center; padding:4px 2px; font-size:11px;">${unit}</td>
                <td style="padding:4px 4px;"><span style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:2px 8px; border-radius:4px; font-weight:800; font-size:11px; display:inline-block; max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${pos}">${pos || '<em class="text-muted">—</em>'}</span></td>
                <td style="text-align:center; padding:4px 2px;"><span class="badge" style="background:#f8fafc; color:#004085; border:1px solid #cbd5e1; font-weight:800; font-size:10px; padding:3px 6px;">${grade || '—'}</span></td>
                <td style="font-size:11.5px; color:#dc2626; font-weight:800; padding:4px 4px; white-space:nowrap;">${ojt || '<span class=\'text-muted\'>—</span>'}</td>
                <td style="font-size:11px; color:#004085; font-weight:700; text-align:center; padding:4px 2px; white-space:nowrap;">${effDate || '<span class=\'text-muted\'>—</span>'}</td>
                <td style="text-align:center; padding:2px 2px;">
                    <button type="button" class="action-del-btn" style="display:${isEditMode ? 'inline-flex' : 'none'} !important;" onclick="event.stopPropagation(); removePosition(${i})" title="Remove Position"><i class="bi bi-trash3-fill"></i></button>
                    <input type="hidden" name="positions[${i}][DivCode]" value="${div}">
                    <input type="hidden" name="positions[${i}][DeptCode]" value="${dept}">
                    <input type="hidden" name="positions[${i}][SectCode]" value="${sect}">
                    <input type="hidden" name="positions[${i}][SubSectCode]" value="${subsec}">
                    <input type="hidden" name="positions[${i}][UnitCode]" value="${unit}">
                    <input type="hidden" name="positions[${i}][Position]" value="${pos}">
                    <input type="hidden" name="positions[${i}][Grade]" value="${grade}">
                    <input type="hidden" name="positions[${i}][OJTCodeNo]" value="${ojt}">
                    <input type="hidden" name="positions[${i}][OJTEffDate]" value="${effDate}">
                    <input type="hidden" name="positions[${i}][Status]" value="${p.Status || 'ACTIVE'}">
                </td>
            </tr>`;
        });
        tbody.html(html);
    }

    function selectPositionRow(idx, rowElem) {
        selectedPositionIdx = idx;
        $('#positionTableBody tr').removeClass('selected-pos-row').css('background-color', '');
        $(rowElem).addClass('selected-pos-row').css('background-color', '#e0f2fe');

        if (idx >= 0 && idx < positionList.length) {
            const item = positionList[idx];
            if (item) {
                $('#app_div_select').val(item.DivCode || '-');
                if (typeof populateDeptDropdown === 'function') {
                    populateDeptDropdown(item.DivCode || '-', item.DeptCode || '-');
                    populateSecDropdown(item.DeptCode || '-', item.SectCode || '-');
                    populateSubSecDropdown(item.SectCode || '-', item.SubSectCode || '-');
                    populateUnitDropdown(item.SubSectCode || '-', item.UnitCode || '-');
                }
                $('#app_position_select').val(item.Position || '');
                $('#app_grade_input').val(item.Grade || ((window.positionGradeMap && window.positionGradeMap[item.Position]) ? window.positionGradeMap[item.Position] : ''));
                $('#app_ojt_input').val(item.OJTCodeNo || '');
                $('#app_effdate_input').val(item.OJTEffDate ? String(item.OJTEffDate).substring(0, 10) : '');
                if (typeof updateOrgHint === 'function') {
                    updateOrgHint();
                }
            }
        }

        if (isEditMode) {
            $('#btnRemoveAppDirect').prop('disabled', false);
        }
    }

    function removeSelectedPosition() {
        if (!isEditMode) return;
        if (selectedPositionIdx >= 0 && selectedPositionIdx < positionList.length) {
            removePosition(selectedPositionIdx);
            selectedPositionIdx = -1;
        } else if (positionList.length > 0) {
            removePosition(positionList.length - 1);
        }
    }

    function removePosition(idx) {
        positionList.splice(idx, 1);
        if (selectedPositionIdx === idx) {
            selectedPositionIdx = -1;
        } else if (selectedPositionIdx > idx) {
            selectedPositionIdx--;
        }
        renderPositions();
        if (typeof filterAppOjtByScope === 'function') {
            filterAppOjtByScope();
        }
    }

    function showAddPositionModal() {
        if (!isEditMode) return;
        $('#posPosition').val('');
        $('#posDiv').val('');
        $('#posDept').val('');
        $('#posSect').val('');
        $('#posSubSect').val('');
        $('#posUnit').val('');
        $('#posOJTCode').val('');
        $('#posEffDate').val('');
        $('#posGrade').val('');
        $('#posStatus').val('ACTIVE');
        $('#modalAddPosition').modal('show');
    }

    function addPositionToList() {
        const pos = $('#posPosition').val().trim();
        if (!pos) { alert('Please select or enter a Position / Designation.'); return; }
        positionList.push({
            Position:    pos,
            DivCode:     $('#posDiv').val().trim()    || '-',
            DeptCode:    $('#posDept').val().trim()   || '-',
            SectCode:    $('#posSect').val().trim()   || '-',
            SubSectCode: $('#posSubSect').val().trim()|| '-',
            UnitCode:    $('#posUnit').val().trim()   || '-',
            OJTCodeNo:   ($('#posOJTCode').val() && $('#posOJTCode').val() !== '__custom__') ? $('#posOJTCode').val().trim() : '',
            OJTEffDate:  $('#posEffDate').val().trim(),
            Grade:       $('#posGrade').val().trim(),
            Status:      $('#posStatus').val() || 'ACTIVE',
        });
        renderPositions();
        if (typeof filterAppOjtByScope === 'function') {
            filterAppOjtByScope();
        }
        $('#modalAddPosition').modal('hide');
    }

    // ---------- ASSESSMENT METHOD & HANDOUT/QUIZ SETUP ----------
    window.syncEvaPaperCheckboxes = function() {
        const isWritten = document.getElementById('eva_write') ? document.getElementById('eva_write').checked : false;
        const evaPaper = document.getElementById('Eva_Paper');
        const evaNR = document.getElementById('Eva_NR');
        if (evaPaper) evaPaper.checked = isWritten;
        if (isWritten && evaNR) evaNR.checked = false;
        window.updateSetupButtonState();
    };

    window.handleEvaNRChange = function() {
        const evaNR = document.getElementById('Eva_NR');
        if (evaNR && evaNR.checked) {
            $('#eva_prac').prop('checked', false);
            $('#eva_write').prop('checked', false);
            $('#eva_ojt').prop('checked', false);
            $('#eva_tee').prop('checked', false);
            const evaPaper = document.getElementById('Eva_Paper');
            if (evaPaper) evaPaper.checked = false;
        }
        window.updateSetupButtonState();
    };

    window.updateSetupButtonState = function() {
        const evaWriteEl = document.getElementById('eva_write');
        const isWrittenChecked = evaWriteEl ? evaWriteEl.checked : false;
        const topicNo = (document.getElementById('TopicNo')?.value || '').trim();
        const isSavedTopic = topicNo && topicNo !== 'NEW';

        const btnQuiz = document.getElementById('btnSetupHandoutQuiz');
        if (btnQuiz) {
            btnQuiz.disabled = !(isWrittenChecked && isSavedTopic);
            if (!isSavedTopic) {
                btnQuiz.title = 'Please save this new topic first to generate a Topic ID before setting up Quiz questions.';
            } else if (!isWrittenChecked) {
                btnQuiz.title = "Check 'Paper Test' to configure Quiz questions and handouts.";
            } else {
                btnQuiz.title = 'Click to configure Quiz Questions, Answer Keys & Passing Marks in HG13 for ' + topicNo;
            }
            if (btnQuiz.parentElement) {
                btnQuiz.parentElement.title = btnQuiz.title;
            }
        }

        const evaOjtEl = document.getElementById('eva_ojt');
        const isOjtChecked = evaOjtEl ? evaOjtEl.checked : false;
        const btnOjt = document.getElementById('btnSetupOjtChecklist');
        if (btnOjt) {
            btnOjt.disabled = !(isOjtChecked && isSavedTopic);
            if (!isSavedTopic) {
                btnOjt.title = 'Please save this new topic first to generate a Topic ID before setting up OJT Criteria.';
            } else if (!isOjtChecked) {
                btnOjt.title = "Check 'On Job Observ.' to configure OJT Criteria.";
            } else {
                btnOjt.title = 'Click to configure OJT Observation Checklist Criteria in HG13 for ' + topicNo;
            }
            if (btnOjt.parentElement) {
                btnOjt.parentElement.title = btnOjt.title;
            }
        }
    };

    function goToHandoutQuizSetup() {
        const topicNo = document.getElementById('TopicNo').value;
        if (!topicNo || topicNo === 'NEW') {
            alert('Please select or save a topic first.');
            return;
        }
        window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(topicNo)}?ref=hg03&tab=quiz`;
    }

    function goToOjtChecklistSetup() {
        const topicNo = document.getElementById('TopicNo').value;
        if (!topicNo || topicNo === 'NEW') {
            alert('Please select or save a topic first.');
            return;
        }
        window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(topicNo)}?ref=hg03&tab=checklist`;
    }

    // ---------- HG03 AUTO-FILTER SEARCH ON TYPE (INSTANT 0MS CLIENT-SIDE) ----------
    $(document).ready(function() {
        $('#searchTopicInput').on('input', function() {
            const q = $(this).val().toLowerCase().trim();
            
            // Instant 0ms client-side filter on listing items
            $('.hg03-list-wrapper .sap-list-item').each(function() {
                const text = $(this).text().toLowerCase();
                if (!q || text.includes(q)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
    });

</script>
