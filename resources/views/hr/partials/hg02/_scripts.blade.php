<script>
    // Global Form Data State & Cascading Org Scope Maps
    const divToDept = @json($divToDept ?? []);
    const deptToSec = @json($deptToSec ?? []);
    const secToSub  = @json($secToSub ?? []);
    const subToUnit = @json($subToUnit ?? []);

    const allDivisions   = @json($divisions);
    const allDepartments = @json($departments);
    const allSections    = @json($sections);
    const allSubsections = @json($subsections);
    const allUnits       = @json($units);

    const divNameMap  = @json($divNames ?? []);
    const deptNameMap = @json($deptNames ?? []);
    const secNameMap  = @json($secNames ?? []);
    const subNameMap  = @json($subNames ?? []);
    const unitNameMap = @json($unitNames ?? []);

    let currentTopicList = [];
    let esignCallback = null;
    let activeRecordTab = 'topic';
    let currentTopicHistory = [];
    let currentEmployeeHistory = [];

    function switchRecordTab(tab) {
        activeRecordTab = tab;
        if (tab === 'topic') {
            $('#tab-btn-topic').addClass('active');
            $('#tab-btn-emp').removeClass('active');
            $('#pane-topic-history').show();
            $('#pane-emp-history').hide();
            $('#active-tab-count-badge').text(`${currentTopicHistory.length} RECORDS`);

            // If topic history is empty, check if topic is loaded; if not, render empty guidance state
            let curTopic = $.trim($('#txtOJTNo').val());
            if (!curTopic || curTopic === '-') {
                curTopic = $.trim($('#badge-topic-number').text());
            }
            if (!curTopic || curTopic === '-') {
                curTopic = $.trim(window._lastUpdatedTopicNo || window._lastActiveTopicNo || '');
            }
            let curTitle = $.trim($('#txtTitle').val()) || $.trim(window._lastUpdatedTitle || window._lastActiveTitle || '');
            let curTDate = $.trim($('#txtTDate').val()) || $.trim(window._lastUpdatedDate || window._lastActiveDate || '');

            if (curTopic && curTopic !== '-' && curTopic !== 'SKILL') {
                if (!currentTopicHistory || currentTopicHistory.length === 0) {
                    refreshTopicHistory(curTopic);
                } else {
                    renderTopicHistoryTable(currentTopicHistory);
                }
            } else if (curTitle && curTitle !== '-') {
                if (!currentTopicHistory || currentTopicHistory.length === 0) {
                    refreshSkillHistory(curTitle, curTDate);
                } else {
                    renderTopicHistoryTable(currentTopicHistory);
                }
            } else {
                renderTopicHistoryTable([]);
            }
        } else {
            $('#tab-btn-emp').addClass('active');
            $('#tab-btn-topic').removeClass('active');
            $('#pane-topic-history').hide();
            $('#pane-emp-history').show();
            $('#active-tab-count-badge').text(`${currentEmployeeHistory.length} RECORDS`);

            // Always ensure the employee grid has the freshest records aligned with topic updates
            let targetEmp = $.trim($('#cboEmpNo').val());
            if (!targetEmp || targetEmp === '-') {
                targetEmp = $.trim($('#badge-staff-number').text());
            }
            if ((!targetEmp || targetEmp === '-') && currentEmployeeHistory && currentEmployeeHistory.length > 0) {
                targetEmp = $.trim(currentEmployeeHistory[0].EmpNo);
            }
            if ((!targetEmp || targetEmp === '-') && window._lastUpdatedEmpNo) {
                targetEmp = $.trim(window._lastUpdatedEmpNo);
            }
            if (targetEmp && targetEmp !== '-') {
                if (!$('#txtEmpName').val() || $('#txtEmpName').val().trim() === '') {
                    loadEmployeeDetails(targetEmp, false);
                } else if (!currentEmployeeHistory || currentEmployeeHistory.length === 0) {
                    refreshEmployeeHistory(targetEmp);
                } else {
                    renderEmployeeHistoryTable(currentEmployeeHistory);
                }
            } else {
                renderEmployeeHistoryTable([]);
            }
        }
        updateCheckedCount();
    }

    // Helper to calculate checked records count and sync header checkbox in active tab
    function updateCheckedCount() {
        const isTopic = activeRecordTab === 'topic';
        const chkSelector = isTopic ? '#tbl-topic-history tbody input.chk-topic-row' : '#tbl-employee-history tbody input.chk-emp-row';
        const allBoxes = $(chkSelector);
        const checkedBoxes = $(`${chkSelector}:checked`);
        const count = checkedBoxes.length;

        $('#checked-records-count').text(count);

        const selectAllId = isTopic ? '#chk-select-all-topic' : '#chk-select-all-emp';
        if (allBoxes.length > 0 && count === allBoxes.length) {
            $(selectAllId).prop('checked', true).prop('indeterminate', false);
        } else if (count > 0) {
            $(selectAllId).prop('checked', false).prop('indeterminate', true);
        } else {
            $(selectAllId).prop('checked', false).prop('indeterminate', false);
        }

        // Dynamic Footer Action Buttons: Enabled & vibrant when records are checked, disabled & grey by default (count === 0)
        const $btnUpdate = $('#btnFooterUpdateSelected');
        const $btnClear = $('#btnFooterClearSelected');
        if (count > 0) {
            $btnUpdate.prop('disabled', false)
                .removeClass('sap-btn-secondary')
                .addClass('sap-btn-success')
                .css({
                    'opacity': '1',
                    'cursor': 'pointer',
                    'background-color': '#15803d',
                    'border-color': '#15803d',
                    'color': '#ffffff',
                    'box-shadow': '0 3px 8px rgba(21, 128, 61, 0.35)'
                });
            $btnClear.prop('disabled', false)
                .removeClass('sap-btn-secondary')
                .addClass('sap-btn-danger')
                .css({
                    'opacity': '1',
                    'cursor': 'pointer',
                    'background-color': '#dc2626',
                    'border-color': '#dc2626',
                    'color': '#ffffff',
                    'box-shadow': '0 3px 8px rgba(220, 38, 38, 0.25)'
                });
        } else {
            $btnUpdate.prop('disabled', true)
                .removeClass('sap-btn-success')
                .addClass('sap-btn-secondary')
                .css({
                    'opacity': '0.5',
                    'cursor': 'not-allowed',
                    'background-color': '#94a3b8',
                    'border-color': '#94a3b8',
                    'color': '#ffffff',
                    'box-shadow': 'none'
                });
            $btnClear.prop('disabled', true)
                .removeClass('sap-btn-danger')
                .addClass('sap-btn-secondary')
                .css({
                    'opacity': '0.5',
                    'cursor': 'not-allowed',
                    'background-color': '#94a3b8',
                    'border-color': '#94a3b8',
                    'color': '#ffffff',
                    'box-shadow': 'none'
                });
        }
    }

    // Quick select only rows with ATTEND status in active table
    function selectOnlyAttendRecords() {
        const isTopic = activeRecordTab === 'topic';
        const chkSelector = isTopic ? '#tbl-topic-history tbody input.chk-topic-row' : '#tbl-employee-history tbody input.chk-emp-row';
        let matched = 0;
        $(chkSelector).each(function() {
            const st = ($(this).data('status') || '').toString().trim().toUpperCase();
            if (st.includes('ATTEND')) {
                $(this).prop('checked', true);
                matched++;
            } else {
                $(this).prop('checked', false);
            }
        });
        updateCheckedCount();
        if (matched === 0) {
            $('#modalNoAttendRecords').modal('show');
        }
    }

    // Helper to display Executive Notice Modal in HG02 instead of default browser alert
    function showHg02Alert(message, title = 'ATTENTION REQUIRED', type = 'warning') {
        $('#hg02NoticeTitle').text(title.toUpperCase());
        $('#hg02NoticeSubtitle').text(title);
        $('#hg02NoticeMessage').html(message);
        if (type === 'danger' || type === 'error') {
            $('#hg02NoticeHeader').css('background', '#991b1b');
            $('#hg02NoticeCard').css({ 'background': '#fef2f2', 'border-color': '#ef4444', 'border-left-color': '#dc2626' });
            $('#hg02NoticeCardIconBox').css({ 'background': '#fee2e2', 'border-color': '#dc2626', 'color': '#b91c1c' });
            $('#hg02NoticeCardIcon').removeClass().addClass('bi bi-x-circle-fill');
            $('#hg02NoticeSubtitle').css('color', '#991b1b');
        } else if (type === 'info') {
            $('#hg02NoticeHeader').css('background', '#004085');
            $('#hg02NoticeCard').css({ 'background': '#f0f9ff', 'border-color': '#38bdf8', 'border-left-color': '#0284c7' });
            $('#hg02NoticeCardIconBox').css({ 'background': '#e0f2fe', 'border-color': '#0284c7', 'color': '#0369a1' });
            $('#hg02NoticeCardIcon').removeClass().addClass('bi bi-info-circle-fill');
            $('#hg02NoticeSubtitle').css('color', '#0369a1');
        } else {
            $('#hg02NoticeHeader').css('background', '#004085');
            $('#hg02NoticeCard').css({ 'background': '#fffbeb', 'border-color': '#f59e0b', 'border-left-color': '#d97706' });
            $('#hg02NoticeCardIconBox').css({ 'background': '#fef3c7', 'border-color': '#d97706', 'color': '#b45309' });
            $('#hg02NoticeCardIcon').removeClass().addClass('bi bi-exclamation-triangle-fill');
            $('#hg02NoticeSubtitle').css('color', '#92400e');
        }
        $('#modalHg02Notice').modal('show');
    }

    // Clear all selections in active table
    function deselectAllRecords() {
        const isTopic = activeRecordTab === 'topic';
        const chkSelector = isTopic ? '#tbl-topic-history tbody input.chk-topic-row' : '#tbl-employee-history tbody input.chk-emp-row';
        $(chkSelector).prop('checked', false);
        const selectAllId = isTopic ? '#chk-select-all-topic' : '#chk-select-all-emp';
        $(selectAllId).prop('checked', false).prop('indeterminate', false);
        updateCheckedCount();
    }

    // Bulk update all checked records to COMPETENCE
    // Helper to reload active history table and clear check selections
    function reloadCurrentHistoryGrids() {
        // 1. Refresh Topic / Session History Grid
        let curTopic = $.trim($('#txtOJTNo').val());
        if (!curTopic || curTopic === '-') {
            curTopic = $.trim($('#badge-topic-number').text());
        }
        if (!curTopic || curTopic === '-') {
            curTopic = $.trim(window._lastUpdatedTopicNo || window._lastActiveTopicNo || '');
        }
        let curTitle = $.trim($('#txtTitle').val()) || $.trim(window._lastUpdatedTitle || window._lastActiveTitle || '');
        let curTDate = $.trim($('#txtTDate').val()) || $.trim(window._lastUpdatedDate || window._lastActiveDate || '');

        if (curTopic && curTopic !== '-' && curTopic !== 'SKILL') {
            refreshTopicHistory(curTopic);
        } else if (curTitle && curTitle !== '-') {
            refreshSkillHistory(curTitle, curTDate);
        }

        // 2. Refresh Employee History Grid (always keep in sync if employee loaded or active)
        let curEmp = $.trim($('#cboEmpNo').val());
        if (!curEmp || curEmp === '-') {
            curEmp = $.trim($('#badge-staff-number').text());
        }
        if ((!curEmp || curEmp === '-') && currentEmployeeHistory && currentEmployeeHistory.length > 0) {
            curEmp = $.trim(currentEmployeeHistory[0].EmpNo);
        }
        if ((!curEmp || curEmp === '-') && (window._lastUpdatedEmpNo || window._lastActiveEmpNo)) {
            curEmp = $.trim(window._lastUpdatedEmpNo || window._lastActiveEmpNo);
        }

        if (curEmp && curEmp !== '-' && curEmp !== '') {
            refreshEmployeeHistory(curEmp);
        }

        // 3. Refresh left panel catalog so pending ATTEND counts update immediately
        performTopicSearch();

        deselectAllRecords();
    }

    // Auto-Close Transaction Success Toast (1.8s)
    function showAutoCloseSuccessToast(msg) {
        $('#toast-success-message').text(msg || 'Status updated to COMPETENCE successfully.');
        $('#modalTransactionSuccessToast').modal('show');
        setTimeout(function() {
            $('#modalTransactionSuccessToast').modal('hide');
        }, 1800);
    }

    // =========================================================================
    // BULK UPDATE: UPDATE SELECTED FLOW
    // =========================================================================
    window._pendingBulkRecords = [];

    function openBulkCompetenceModal() {
        const isTopic = activeRecordTab === 'topic';
        const chkSelector = isTopic ? '#tbl-topic-history tbody input.chk-topic-row' : '#tbl-employee-history tbody input.chk-emp-row';
        let checkedBoxes = $(`${chkSelector}:checked`);

        if (checkedBoxes.length === 0) {
            // Auto check all ATTEND rows to assist user if none checked
            const allAttend = $(chkSelector).filter(function() {
                return ($(this).data('status') || '').toString().trim().toUpperCase().includes('ATTEND');
            });

            if (allAttend.length > 0) {
                allAttend.prop('checked', true);
                updateCheckedCount();
                checkedBoxes = $(`${chkSelector}:checked`);
            } else {
                showHg02Alert('Please check at least one record from the list to update to COMPETENCE.', 'NO RECORDS CHECKED', 'warning');
                return;
            }
        }

        window._pendingBulkRecords = [];
        const tbody = $('#tbl-bulk-confirm-preview tbody');
        tbody.empty();

        const previewRows = [];
        let counter = 1;
        const totalChecked = checkedBoxes.length;

        checkedBoxes.each(function() {
            const empNo = $(this).data('empno') || '-';
            const empName = $(this).data('empname') || $(this).data('name') || '-';
            const title = $(this).data('title') || '-';
            const tdate = $(this).data('tdate') || '-';
            const topicNo = $(this).data('topicno') || '-';
            const status = $(this).data('status') || 'ATTEND';

            window._pendingBulkRecords.push({
                EmpNo: empNo,
                EmpName: empName,
                Title: title,
                TDate: tdate,
                TopicNo: topicNo,
                Status: status
            });

            // Instant rendering: append up to 50 items to preview without freezing browser DOM
            if (counter <= 50) {
                previewRows.push(`
                    <tr>
                        <td class="text-center font-weight-bold" style="width: 35px;">${counter}</td>
                        <td class="text-center font-monospace font-weight-bold text-primary" style="width: 75px;">${empNo}</td>
                        <td style="white-space: normal; line-height: 1.25;">
                            <strong class="text-dark">${title !== '-' ? title : topicNo}</strong>
                            ${empName !== '-' ? `<br><small class="text-muted font-weight-bold">${empName}</small>` : ''}
                        </td>
                        <td class="text-center font-monospace" style="width: 85px;">${tdate}</td>
                        <td class="text-center" style="width: 70px;">
                            <span class="badge badge-warning text-dark font-weight-bold" style="font-size: 9.5px;">${status}</span>
                        </td>
                    </tr>
                `);
            }
            counter++;
        });

        if (totalChecked > 50) {
            previewRows.push(`
                <tr>
                    <td colspan="5" class="text-center py-2 bg-light font-weight-bold text-muted" style="font-size: 11px;">
                        <i class="bi bi-info-circle mr-1 text-primary"></i> Showing first 50 of ${totalChecked} selected records (All ${totalChecked} will be updated)
                    </td>
                </tr>
            `);
        }

        tbody.html(previewRows.join(''));

        if (window._pendingBulkRecords.length === 0) {
            showHg02Alert('No valid records found in selection.', 'SELECTION EMPTY', 'warning');
            return;
        }

        $('#bulk-modal-count-badge').text(`${window._pendingBulkRecords.length} RECORDS SELECTED`);
        $('#modalConfirmUpdateSelected').modal('show');
    }

    function executeBulkCompetenceUpdate() {
        $('#modalConfirmUpdateSelected').modal('hide');

        if (!window._pendingBulkRecords || window._pendingBulkRecords.length === 0) {
            return;
        }

        window.startProcessing('UPDATING RECORDS', `Setting status to COMPETENCE for ${window._pendingBulkRecords.length} record(s)...`);

        if (window._pendingBulkRecords && window._pendingBulkRecords.length > 0) {
            window._lastUpdatedEmpNo = window._pendingBulkRecords[0].EmpNo || '';
            window._lastUpdatedTopicNo = window._pendingBulkRecords[0].TopicNo || '';
            window._lastUpdatedTitle = window._pendingBulkRecords[0].Title || '';
            window._lastUpdatedDate = window._pendingBulkRecords[0].TDate || '';
        }

        $.ajax({
            url: '{{ route("hr.hg02.bulk_update_checked") }}',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}',
                records: window._pendingBulkRecords,
                Status: 'Competence'
            },
            success: function(res) {
                window.stopProcessing();
                if (res.success) {
                    showAutoCloseSuccessToast(`Successfully updated ${window._pendingBulkRecords.length} records to COMPETENCE.`);
                    reloadCurrentHistoryGrids();
                } else {
                    showHg02Alert(res.message || 'Failed to update records.', 'UPDATE FAILED', 'danger');
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                const err = xhr.responseJSON;
                showHg02Alert(err ? err.message : 'Error updating checked records to COMPETENCE.', 'UPDATE ERROR', 'danger');
            }
        });
    }

    // =========================================================================
    // =========================================================================
    // DYNAMIC RECORD UPDATE STATUS FLOW (NO NATIVE CONFIRM())
    // =========================================================================
    function updateStatus() {
        const targetStatus = ($('#cboStatus').val() || 'COMPETENCE').trim();
        handleStatusChange(targetStatus);

        const title = $('#txtTitle').val().trim();
        const tdate = $('#txtTDate').val();
        const empNo = ($('#cboEmpNo').val() || '').trim();
        const empName = ($('#txtEmpName').val() || '').trim();
        const topicNo = ($('#txtOJTNo').val() || '').trim();

        if (!title || !tdate) {
            showHg02Alert('Please select or double-click a training record from the list first to load into the form.', 'NO RECORD SELECTED', 'warning');
            return;
        }

        // Populate single confirmation modal details
        $('#single-confirm-emp-display').text(empNo ? `${empNo} - ${empName || 'Staff'}` : 'All session participants');
        $('#single-confirm-title-display').text(title);
        $('#single-confirm-topic-display').text(topicNo || '-');
        $('#single-confirm-date-display').text(tdate);

        const statusBadgeStyle = targetStatus.toUpperCase() === 'COMPETENCE'
            ? 'background: #dcfce7; color: #15803d; border: 1px solid #86efac;'
            : (targetStatus.toUpperCase() === 'OBSERVATION'
                ? 'background: #fef3c7; color: #b45309; border: 1px solid #f59e0b;'
                : (targetStatus.toUpperCase() === 'RE-TRAINING'
                    ? 'background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5;'
                    : 'background: #e0f2fe; color: #004085; border: 1px solid #93c5fd;'));

        $('#single-confirm-target-status').attr('style', statusBadgeStyle + ' font-weight: 800;').text(targetStatus.toUpperCase());
        $('#single-confirm-action-badge').text('ACTION: SET ' + targetStatus.toUpperCase());

        // Open standard executive modal instead of native browser confirm()
        $('#modalConfirmSingleCompetence').modal('show');
    }
    window.updateToCompetence = updateStatus;
    window.updateStatus = updateStatus;

    function executeSingleCompetenceUpdate() {
        $('#modalConfirmSingleCompetence').modal('hide');

        const title = $('#txtTitle').val().trim();
        const tdate = $('#txtTDate').val();
        const period = $('#txtPeriod').val();
        const empNo = ($('#cboEmpNo').val() || '').trim();
        const topicNo = ($('#txtOJTNo').val() || '').trim();
        const targetStatus = ($('#cboStatus').val() || 'COMPETENCE').trim();

        if (!title || !tdate) return;

        window._lastUpdatedEmpNo = empNo || window._lastActiveEmpNo || '';
        window._lastUpdatedTopicNo = topicNo || window._lastActiveTopicNo || '';
        window._lastUpdatedTitle = title || window._lastActiveTitle || '';
        window._lastUpdatedDate = tdate || window._lastActiveDate || '';

        window.startProcessing('UPDATING RECORD', `Updating record status to ${targetStatus.toUpperCase()}...`);

        // If specific employee is in form, update via single record payload
        if (empNo && empNo !== '-') {
            $.ajax({
                url: '{{ route("hr.hg02.bulk_update_checked") }}',
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}',
                    records: [{
                        EmpNo: empNo,
                        Title: title,
                        TDate: tdate,
                        TopicNo: topicNo,
                        Status: targetStatus
                    }],
                    Status: targetStatus
                },
                success: function(res) {
                    window.stopProcessing();
                    if (res.success) {
                        window._lastDoubleClickedRow = null;
                        window._loadedRecordBackup = null;

                        // 1. Reload active history grids first (queries database and renders updated records)
                        reloadCurrentHistoryGrids();

                        // 2. Clear session form details & reset buttons to default view
                        clearSessionFormOnly();
                        setHg02FormMode('NORMAL', false);

                        showAutoCloseSuccessToast(`Training record status updated to ${targetStatus.toUpperCase()}.`);
                    } else {
                        showHg02Alert(res.message || 'Failed to update record.', 'UPDATE FAILED', 'danger');
                    }
                },
                error: function(xhr) {
                    window.stopProcessing();
                    const err = xhr.responseJSON;
                    showHg02Alert(err ? err.message : `Error updating record to ${targetStatus.toUpperCase()}.`, 'UPDATE ERROR', 'danger');
                }
            });
        } else {
            // Fallback for full session bulk update
            $.ajax({
                url: '{{ route("hr.hg02.bulk_update") }}',
                type: 'POST',
                data: {
                    Title: title,
                    TDate: tdate,
                    Period: period,
                    Status: targetStatus,
                    esign_password: 'BYPASS'
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
                },
                success: function(res) {
                    window.stopProcessing();
                    if (res.success) {
                        window._lastDoubleClickedRow = null;
                        window._loadedRecordBackup = null;

                        // 1. Reload active history grids first
                        reloadCurrentHistoryGrids();

                        // 2. Clear session form details & reset buttons to default view
                        clearSessionFormOnly();
                        setHg02FormMode('NORMAL', false);

                        showAutoCloseSuccessToast(res.message || `Records updated to ${targetStatus.toUpperCase()}.`);
                    } else {
                        showHg02Alert(res.message || 'Failed to update records.', 'UPDATE FAILED', 'danger');
                    }
                },
                error: function(xhr) {
                    window.stopProcessing();
                    const err = xhr.responseJSON;
                    showHg02Alert(err ? err.message : 'Error updating session records.', 'UPDATE ERROR', 'danger');
                }
            });
        }
    }

    // =========================================================================
    // CANCEL / RESTORE LOADED RECORD FEATURE & STATE MACHINE (NORMAL / EDIT MODE)
    // =========================================================================
    window._lastDoubleClickedRow = null;
    window._loadedRecordBackup = null;

    function setCancelButtonState(enabled) {
        const $btn = $('#btnCancel, #btnCancelLoadedRecord');
        if (enabled) {
            $btn.prop('disabled', false)
                .removeAttr('disabled')
                .removeClass('sap-btn-secondary')
                .addClass('sap-btn-warning')
                .css({
                    'opacity': '1',
                    'cursor': 'pointer',
                    'background-color': '#ca8a04',
                    'border-color': '#ca8a04',
                    'color': '#ffffff'
                });
        } else {
            $btn.prop('disabled', true)
                .attr('disabled', 'disabled')
                .removeClass('sap-btn-warning')
                .addClass('sap-btn-secondary')
                .css({
                    'opacity': '0.5',
                    'cursor': 'not-allowed',
                    'background-color': '#94a3b8',
                    'border-color': '#94a3b8',
                    'color': '#ffffff'
                });
        }
    }

    function cancelAction() {
        clearForm();
        setHg02FormMode('NORMAL', false);
    }
    window.cancelAction = cancelAction;

    function setFormFieldsEditable(editable) {
        const inputs = [
            '#txtOJTNo', '#txtTDate', '#txtNOD', '#txtCost', 
            '#txtTrainerEmpNo', '#txtTrainerName', '#txtTitle', 
            '#txtSOPNo', '#txtVenue', '#txtPeriod'
        ];
        inputs.forEach(sel => {
            const $el = $(sel);
            if (editable) {
                $el.prop('readonly', false).removeAttr('readonly').removeClass('bg-light text-muted');
            } else {
                $el.prop('readonly', true).attr('readonly', 'readonly').addClass('bg-light');
            }
        });

        const selects = ['#cboCategory', '#cboTrainer'];
        selects.forEach(sel => {
            const $el = $(sel);
            if (editable) {
                $el.css({ 'pointer-events': 'auto', 'opacity': '1' });
            } else {
                $el.css({ 'pointer-events': 'none', 'opacity': '0.9' });
            }
        });

        if (editable) {
            $('#btnOpenTopicSearch').prop('disabled', false).css({ 'pointer-events': 'auto', 'opacity': '1' });
        } else {
            $('#btnOpenTopicSearch').prop('disabled', true).css({ 'pointer-events': 'none', 'opacity': '0.5' });
        }
    }

    function setHg02FormMode(mode, hasRecord = false) {
        const $modeIndicator = $('#mode-indicator');
        const $formMode = $('#form-mode');
        const $btnNew = $('#btnNew');
        const $btnEdit = $('#btnEdit');
        const $btnUpdate = $('#btnUpdate');
        const $btnSave = $('#btnSave');
        const $btnUpdateToCompetence = $('#btnUpdateToCompetence');
        const $btnDelete = $('#btnDelete');

        const m = (mode || '').toUpperCase().trim();
        let displayMode = 'NORMAL MODE';
        let bg = '#15803d';
        let border = '#22c55e';
        let iconClass = 'bi-display';

        // Status combobox interactivity:
        // Always enabled and selectable when a record is loaded (for UPDATE STATUS) or during NEW / EDIT mode
        if (m === 'EDIT' || m === 'NEW' || hasRecord) {
            $('#cboStatus').prop('disabled', false).removeAttr('disabled').css({ 'pointer-events': 'auto', 'opacity': '1', 'cursor': 'pointer' });
        } else {
            $('#cboStatus').prop('disabled', true).attr('disabled', 'disabled').css({ 'pointer-events': 'none', 'opacity': '0.65', 'cursor': 'not-allowed' });
        }

        if (m === 'EDIT') {
            displayMode = 'EDIT MODE';
            bg = '#dc2626';
            border = '#f87171';
            iconClass = 'bi-pencil-square';

            $formMode.val('EDIT');
            $modeIndicator.text('EDIT MODE');

            // NEW button = disable in edit mode
            $btnNew.prop('disabled', true)
                .removeClass('sap-btn-blue')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // EDIT button = disable
            $btnEdit.prop('disabled', true)
                .removeClass('sap-btn-blue')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // UPDATE button = enable
            $btnUpdate.prop('disabled', false)
                .removeClass('sap-btn-secondary')
                .addClass('sap-btn-blue')
                .css({ 'opacity': '1', 'cursor': 'pointer' });

            // SAVE button = disable in edit mode
            $btnSave.prop('disabled', true)
                .removeClass('sap-btn-blue')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // UPDATE TO COMPETENCE button = disable
            $btnUpdateToCompetence.prop('disabled', true)
                .removeClass('sap-btn-success')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // CANCEL button = enable
            setCancelButtonState(true);

            // DELETE button remains enabled if record loaded
            if (hasRecord) {
                $btnDelete.prop('disabled', false).css({ 'opacity': '1', 'cursor': 'pointer' });
            }

            // Unlock form fields for editing
            setFormFieldsEditable(true);

        } else if (m === 'NEW') {
            displayMode = 'NEW MODE';
            bg = '#15803d';
            border = '#22c55e';
            iconClass = 'bi-plus-circle';

            $formMode.val('NEW');
            $modeIndicator.text('NEW MODE');

            // NEW button = disable
            $btnNew.prop('disabled', true)
                .removeClass('sap-btn-blue')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // EDIT button = disable
            $btnEdit.prop('disabled', true)
                .removeClass('sap-btn-blue')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // UPDATE button = disable
            $btnUpdate.prop('disabled', true)
                .removeClass('sap-btn-blue')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // SAVE button = enable for new record
            $btnSave.prop('disabled', false)
                .removeClass('sap-btn-secondary')
                .addClass('sap-btn-blue')
                .css({ 'opacity': '1', 'cursor': 'pointer' });

            // UPDATE TO COMPETENCE button = disable
            $btnUpdateToCompetence.prop('disabled', true)
                .removeClass('sap-btn-success')
                .addClass('sap-btn-secondary')
                .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // CANCEL button = enable
            setCancelButtonState(true);

            // DELETE button = disable
            $btnDelete.prop('disabled', true).css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

            // Unlock form fields for new record entry
            setFormFieldsEditable(true);

        } else {
            // mode === 'NORMAL'
            displayMode = 'NORMAL MODE';
            bg = '#15803d';
            border = '#22c55e';
            iconClass = 'bi-display';

            $formMode.val('NORMAL');
            $modeIndicator.text('NORMAL MODE');

            // NEW button = enable in normal mode
            $btnNew.prop('disabled', false)
                .removeClass('sap-btn-secondary')
                .addClass('sap-btn-blue')
                .css({ 'opacity': '1', 'cursor': 'pointer' });

            if (hasRecord) {
                // Record is loaded in NORMAL MODE
                // EDIT button = enable
                $btnEdit.prop('disabled', false)
                    .removeClass('sap-btn-secondary')
                    .addClass('sap-btn-blue')
                    .css({ 'opacity': '1', 'cursor': 'pointer' });

                // UPDATE button = disable
                $btnUpdate.prop('disabled', true)
                    .removeClass('sap-btn-blue')
                    .addClass('sap-btn-secondary')
                    .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

                // SAVE button = enable
                $btnSave.prop('disabled', false)
                    .removeClass('sap-btn-secondary')
                    .addClass('sap-btn-blue')
                    .css({ 'opacity': '1', 'cursor': 'pointer' });

                // UPDATE TO COMPETENCE button = enable
                $btnUpdateToCompetence.prop('disabled', false)
                    .removeClass('sap-btn-secondary')
                    .addClass('sap-btn-success')
                    .css({ 'opacity': '1', 'cursor': 'pointer' });

                // CANCEL button = enable
                setCancelButtonState(true);

                // DELETE button = enable
                $btnDelete.prop('disabled', false).css({ 'opacity': '1', 'cursor': 'pointer' });

                // Form fields locked (readonly)
                setFormFieldsEditable(false);

            } else {
                // DEFAULT state: no record loaded
                // EDIT button = disable
                $btnEdit.prop('disabled', true)
                    .removeClass('sap-btn-blue')
                    .addClass('sap-btn-secondary')
                    .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

                // UPDATE button = disable
                $btnUpdate.prop('disabled', true)
                    .removeClass('sap-btn-blue')
                    .addClass('sap-btn-secondary')
                    .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

                // SAVE button = enable
                $btnSave.prop('disabled', false)
                    .removeClass('sap-btn-secondary')
                    .addClass('sap-btn-blue')
                    .css({ 'opacity': '1', 'cursor': 'pointer' });

                // UPDATE TO COMPETENCE button = disable
                $btnUpdateToCompetence.prop('disabled', true)
                    .removeClass('sap-btn-success')
                    .addClass('sap-btn-secondary')
                    .css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

                // CANCEL button = disable
                setCancelButtonState(false);

                // DELETE button = disable
                $btnDelete.prop('disabled', true).css({ 'opacity': '0.5', 'cursor': 'not-allowed' });

                // Form fields locked (readonly)
                setFormFieldsEditable(false);
            }
        }

        // Update Top User Info Card Badge
        $('#page-mode-text').text(displayMode);
        const modeBadgeEl = document.getElementById('page-mode-badge');
        if (modeBadgeEl) {
            modeBadgeEl.style.setProperty('background', bg, 'important');
            modeBadgeEl.style.setProperty('border-color', border, 'important');
            modeBadgeEl.style.setProperty('color', '#ffffff', 'important');
        }
        $('#page-mode-icon').attr('class', 'bi ' + iconClass + ' mr-1.5');
    }

    function restoreFormFromBackup(h) {
        if (!h) return;
        const dateVal = h.RawDate || formatToDateInput(h.TDate);
        $('#txtTDate').val(dateVal);
        $('#txtTitle').val(h.Title !== '-' ? h.Title : '');
        $('#txtSOPNo').val(h.SOPNo !== '-' ? h.SOPNo : '');
        $('#txtCost').val(h.Cost || '0.00');
        $('#txtPeriod').val((h.Period && parseInt(h.Period) > 0) ? h.Period : 6);
        $('#txtNOD').val(h.NOD || '1.0');
        $('#txtVenue').val(h.Venue !== '-' ? h.Venue : '');
        setAssessmentMethodsFromRecord(h);
    }

    function clearSessionFormOnly() {
        $('#txtTDate').val(getTodayDateInput());
        $('#txtNOD').val('1.0');
        $('#txtCost').val('0.00');
        $('#txtPeriod').val('6');
        resetAssessmentMethods();
        $('#txtSessionOJTNo').val('-');
        $('#txtOJTNo').val('');
        $('#txtTitle').val('');
        $('#txtSOPNo').val('');
        $('#txtOrigTitle').val('');
        $('#txtOrigTDate').val('');
        $('#badge-topic-number').text('-');
        $('#cboCategory').val('Internal');
        $('#cboTrainer').empty().append('<option value="">SELECT TRAINER...</option>');
        $('#txtTrainerEmpNo').val('');
        $('#txtTrainer').val('');
        $('#txtTrainerName').val('');
        $('#txtTrainer1').val('');
        hideTrainerLiveSearch();
        $('#txtVenue').val('');
        $('#venue-live-search-dropdown').addClass('d-none').hide();
        $('#venue-live-search-list').empty();
        $('#cboStatus').val('COMPETENCE');
        handleStatusChange('COMPETENCE');
        updateTrainerControls();
        setHg02FormMode('NORMAL', false);
    }

    function cancelLoadedRecord() {
        // 1. Restore the hidden row back into the list!
        if (window._lastDoubleClickedRow && window._lastDoubleClickedRow.$row) {
            window._lastDoubleClickedRow.$row.stop(true, true).css('display', '').show().fadeIn(250);
            window._lastDoubleClickedRow = null;
        }
        window._loadedRecordBackup = null;

        // Ensure all rows in both history tables are fully visible
        $('#tbl-topic-history tbody tr').css('display', '').show();
        $('#tbl-employee-history tbody tr').css('display', '').show();

        // 2. Clear / reset session form details back to default
        clearSessionFormOnly();

        // 3. Set state to default NORMAL mode (all action buttons return to disabled)
        setHg02FormMode('NORMAL', false);
        updateCheckedCount();
    }

    function handleStatusChange(val) {
        const statusVal = String(val || '').trim().toUpperCase();
        const $cbo = $('#cboStatus');
        $cbo.removeClass('status-competence status-attend status-observation status-retraining');
        if (statusVal.includes('COMPET')) {
            $cbo.addClass('status-competence');
        } else if (statusVal.includes('OBSERV')) {
            $cbo.addClass('status-observation');
        } else if (statusVal.includes('TRAIN')) {
            $cbo.addClass('status-retraining');
        } else {
            $cbo.addClass('status-attend');
        }
    }

    function handleAssessmentMethodChange(methodKey, isChecked) {
        const chkNr = document.getElementById('chk_method_nr');
        const chkPrac = document.getElementById('chk_method_prac');
        const chkPaper = document.getElementById('chk_method_paper');
        const chkTee = document.getElementById('chk_method_tee');
        const chkOjt = document.getElementById('chk_method_ojt');

        if (methodKey === 'nr') {
            if (isChecked) {
                if (chkPrac) chkPrac.checked = false;
                if (chkPaper) chkPaper.checked = false;
                if (chkTee) chkTee.checked = false;
                if (chkOjt) chkOjt.checked = false;
            }
        } else {
            if (isChecked && chkNr) {
                chkNr.checked = false;
            }
            if (methodKey === 'tee' && isChecked) {
                const curPeriod = parseInt($('#txtPeriod').val()) || 0;
                if (curPeriod < 6) {
                    $('#txtPeriod').val(6);
                }
                const curStatus = String($('#cboStatus').val() || '').toUpperCase();
                if (curStatus === 'COMPETENCE') {
                    $('#cboStatus').val('OBSERVATION');
                    handleStatusChange('OBSERVATION');
                }
            }
        }

        updateAssessmentSummaryBadge();
    }

    function updateAssessmentSummaryBadge() {
        const chkNr = document.getElementById('chk_method_nr');
        const lblNr = document.getElementById('lbl_method_nr');
        const chkPrac = document.getElementById('chk_method_prac');
        const lblPrac = document.getElementById('lbl_method_prac');
        const chkPaper = document.getElementById('chk_method_paper');
        const lblPaper = document.getElementById('lbl_method_paper');
        const chkTee = document.getElementById('chk_method_tee');
        const lblTee = document.getElementById('lbl_method_tee');
        const chkOjt = document.getElementById('chk_method_ojt');
        const lblOjt = document.getElementById('lbl_method_ojt');
        const badge = document.getElementById('display_assessment_summary');

        const hasNr = chkNr && chkNr.checked;
        const hasPrac = chkPrac && chkPrac.checked;
        const hasPaper = chkPaper && chkPaper.checked;
        const hasTee = chkTee && chkTee.checked;
        const hasOjt = chkOjt && chkOjt.checked;

        if (lblNr) {
            lblNr.style.setProperty('color', '#dc2626', 'important');
            lblNr.style.fontWeight = hasNr ? '800' : '700';
        }
        if (lblPrac) {
            lblPrac.style.setProperty('color', '#0369a1', 'important');
            lblPrac.style.fontWeight = hasPrac ? '800' : '700';
        }
        if (lblPaper) {
            lblPaper.style.setProperty('color', '#004085', 'important');
            lblPaper.style.fontWeight = hasPaper ? '800' : '700';
        }
        if (lblTee) {
            lblTee.style.setProperty('color', '#0284c7', 'important');
            lblTee.style.fontWeight = hasTee ? '800' : '700';
        }
        if (lblOjt) {
            lblOjt.style.setProperty('color', '#0d9488', 'important');
            lblOjt.style.fontWeight = hasOjt ? '800' : '700';
        }

        let activeMethods = [];
        if (hasOjt) activeMethods.push('On Job Observ.');
        if (hasPaper) activeMethods.push('Paper Test');
        if (hasPrac) activeMethods.push('Practical Test');
        if (hasTee) activeMethods.push('6M TEE');

        if (badge) {
            if (hasNr) {
                badge.className = 'badge badge-danger ml-auto';
                badge.innerText = 'NOT REQUIRED';
            } else if (activeMethods.length > 0) {
                badge.className = 'badge badge-success ml-auto';
                badge.innerText = activeMethods.join(' + ');
            } else {
                badge.className = 'badge badge-secondary ml-auto';
                badge.innerText = 'ATTENDANCE ONLY';
            }
        }
    }

    function setAssessmentMethodsFromRecord(h) {
        const methStr = String(h.methodology || h.EvaluationType || h.Category || '').toUpperCase();
        const hasTee = (h.TEE_Status === 'Yes' || h.tee_status === 'Yes' || String(h.Status || '').toUpperCase().includes('OBSERV') || methStr.includes('TEE') || methStr.includes('6M'));
        const hasNr = (!hasTee && (h.Eva_NR || methStr.includes('NOT REQUIRED') || methStr === 'NR'));
        const hasPrac = (h.Eva_Practical || methStr.includes('PRACTICAL') || methStr.includes('PRAC'));
        const hasPaper = (h.Eva_Paper || h.has_quiz || methStr.includes('PAPER') || methStr.includes('QUIZ'));
        const hasOjt = (h.Eva_OJob || methStr.includes('OJT') || methStr.includes('OBSERV') || methStr.includes('ON JOB') || (h.TopicNo && String(h.TopicNo).toUpperCase().startsWith('TR')));

        if (document.getElementById('chk_method_nr')) document.getElementById('chk_method_nr').checked = hasNr;
        if (document.getElementById('chk_method_prac')) document.getElementById('chk_method_prac').checked = hasPrac;
        if (document.getElementById('chk_method_paper')) document.getElementById('chk_method_paper').checked = hasPaper;
        if (document.getElementById('chk_method_tee')) document.getElementById('chk_method_tee').checked = hasTee;
        if (document.getElementById('chk_method_ojt')) document.getElementById('chk_method_ojt').checked = hasOjt;

        updateAssessmentSummaryBadge();
    }

    function resetAssessmentMethods() {
        if (document.getElementById('chk_method_nr')) document.getElementById('chk_method_nr').checked = false;
        if (document.getElementById('chk_method_prac')) document.getElementById('chk_method_prac').checked = false;
        if (document.getElementById('chk_method_paper')) document.getElementById('chk_method_paper').checked = false;
        if (document.getElementById('chk_method_tee')) document.getElementById('chk_method_tee').checked = false;
        if (document.getElementById('chk_method_ojt')) document.getElementById('chk_method_ojt').checked = false;
        updateAssessmentSummaryBadge();
    }

    /**
     * Modern App Toggle for Topic Listing Sidebar (Maximize/Restore View)
     */
    window.toggleTopicListing = function(forceState) {
        const layout = document.querySelector('.hg02-main-layout');
        if (!layout) return;

        const isCurrentlyCollapsed = layout.classList.contains('topic-collapsed');
        const newState = (typeof forceState === 'boolean') ? forceState : !isCurrentlyCollapsed;

        if (newState) {
            layout.classList.add('topic-collapsed');
        } else {
            layout.classList.remove('topic-collapsed');
        }

        try {
            localStorage.setItem('aintims_hg02_topic_collapsed', newState ? '1' : '0');
        } catch (e) {}

        setTimeout(function() {
            $(window).trigger('resize');
            if ($.fn.dataTable) {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            }
        }, 260);
    };

    $(document).ready(function() {
        // Restore Topic Listing Collapsed preference from localStorage
        const savedTopicPref = localStorage.getItem('aintims_hg02_topic_collapsed');
        if (savedTopicPref === '1') {
            toggleTopicListing(true);
        }

        // Initialize Default State (NORMAL MODE, no record loaded)
        setHg02FormMode('NORMAL', false);

        // Initialize Status visual style
        handleStatusChange($('#cboStatus').val());

        // Header Select All checkboxes for Multi-View Tabbed Grid
        $('#chk-select-all-topic').on('change', function() {
            const isChecked = $(this).is(':checked');
            $('#tbl-topic-history tbody input.chk-topic-row').prop('checked', isChecked);
            updateCheckedCount();
        });

        $('#chk-select-all-emp').on('change', function() {
            const isChecked = $(this).is(':checked');
            $('#tbl-employee-history tbody input.chk-emp-row').prop('checked', isChecked);
            updateCheckedCount();
        });

        // Handle Training Type Change
        $('#cboType').on('change', function() {
            adjustFormForTrainingType($(this).val(), true);
        });
        $('#cboTypeQuery').on('change', function() {
            setTrainingType($(this).val(), false, true);
        });
        
        // Handle Trainer Category Change
        $('#cboCategory').on('change', function() {
            adjustFormForTrainerCategory($(this).val());
        });

        // Dynamic Employee Auto-Filter & Typeahead (Search by EmpNo or Name)
        let empSearchTimer = null;
        let selectedEmpIndex = -1;
        window._activeStaffDirectory = [];

        // Preload active staff directory asynchronously for instant sub-millisecond suggestions
        (function preloadActiveStaffDirectory() {
            try {
                const cached = sessionStorage.getItem('aintims_active_staff');
                if (cached) {
                    const parsed = JSON.parse(cached);
                    if (Array.isArray(parsed) && parsed.length > 500) {
                        window._activeStaffDirectory = parsed;
                        return;
                    }
                }
            } catch(e) {}

            $.getJSON('{{ route("employee.active_directory") }}', function(data) {
                if (Array.isArray(data) && data.length > 0) {
                    window._activeStaffDirectory = data;
                    try {
                        sessionStorage.setItem('aintims_active_staff', JSON.stringify(data));
                    } catch(e) {}
                }
            });
        })();

        function renderLiveEmployeeDropdown(res) {
            const list = $('#emp-live-search-list');
            list.empty();
            selectedEmpIndex = -1;

            if (!res || res.length === 0) {
                list.append('<div class="p-2 text-center text-muted font-italic" style="font-size: 10.5px;">NO MATCHING EMPLOYEES</div>');
                $('#emp-live-search-dropdown').removeClass('d-none').show();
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
                    selectEmployeeFromTypeahead(empNo, empName);
                });

                list.append(item);
            });

            $('#emp-live-search-dropdown').removeClass('d-none').show();
        }

        function performLiveEmployeeSearch(rawQuery) {
            const query = (rawQuery || '').trim();
            selectedEmpIndex = -1;

            if (!query || query === '-') {
                $('#emp-live-search-dropdown').addClass('d-none').hide();
                $('#emp-live-search-list').empty();
                return;
            }

            // 1. FAST PATH: Instant Client-Side RAM Filter (<0.2ms)
            if (window._activeStaffDirectory && window._activeStaffDirectory.length > 0) {
                const upperQ = query.toUpperCase();
                const prefixMatches = [];
                const containsMatches = [];

                for (let i = 0; i < window._activeStaffDirectory.length; i++) {
                    const emp = window._activeStaffDirectory[i];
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
                    clearTimeout(empSearchTimer);
                    renderLiveEmployeeDropdown(matches);
                    return; // 0ms instant display!
                }
            }

            // 2. SLOW PATH: Server AJAX Fallback (if not yet cached or searching inactive)
            clearTimeout(empSearchTimer);
            empSearchTimer = setTimeout(() => {
                $.ajax({
                    url: '{{ route("employee.search") }}',
                    type: 'GET',
                    data: { q: query },
                    success: function(res) {
                        renderLiveEmployeeDropdown(res);
                    },
                    error: function() {
                        $('#emp-live-search-dropdown').addClass('d-none').hide();
                    }
                });
            }, 80);
        }

        let empDebounceTimer = null;
        // Trigger live search instantly on typing or focusing in EmpNo or EmpName
        $('#cboEmpNo').on('input', function() {
            const val = $(this).val().trim();
            performLiveEmployeeSearch(val);

            // Auto-load if user types a complete employee number (4+ characters)
            clearTimeout(empDebounceTimer);
            if (val.length >= 4 && val !== '-') {
                empDebounceTimer = setTimeout(() => {
                    if (val !== window._lastLoadedEmpNo) {
                        loadEmployeeDetails(val, true);
                    }
                }, 400);
            }
        });

        // Auto-load on change or blur so whenever user finishes typing or leaves the field, it immediately loads!
        $('#cboEmpNo').on('change blur', function() {
            const val = $(this).val().trim();
            if (val && val !== '-' && val !== window._lastLoadedEmpNo) {
                loadEmployeeDetails(val, true);
            }
        });

        $('#cboEmpNo').on('focus click', function() {
            const val = $(this).val();
            if (val && val.trim().length > 0) {
                performLiveEmployeeSearch(val);
            }
        });

        $('#txtEmpName').on('input', function() {
            const val = $(this).val();
            performLiveEmployeeSearch(val);
        });

        $('#txtEmpName').on('focus click', function() {
            const val = $(this).val();
            if (val && val.trim().length > 0 && val.trim() !== '-') {
                performLiveEmployeeSearch(val);
            }
        });

        // Keyboard navigation (Arrows, Enter, Escape)
        function handleEmpKeydown(e, $input) {
            const dropdown = $('#emp-live-search-dropdown');
            const items = dropdown.find('.emp-autocomplete-item[data-empno]');

            if (!dropdown.hasClass('d-none') && items.length > 0) {
                if (e.which === 40) { // Arrow Down
                    e.preventDefault();
                    selectedEmpIndex = (selectedEmpIndex + 1) % items.length;
                    highlightTypeaheadItem(items);
                    return;
                } else if (e.which === 38) { // Arrow Up
                    e.preventDefault();
                    selectedEmpIndex = (selectedEmpIndex - 1 + items.length) % items.length;
                    highlightTypeaheadItem(items);
                    return;
                } else if (e.which === 13) { // Enter
                    e.preventDefault();
                    if (selectedEmpIndex >= 0 && selectedEmpIndex < items.length) {
                        const activeItem = $(items[selectedEmpIndex]);
                        const chosenEmpNo = activeItem.data('empno');
                        const chosenEmpName = activeItem.data('empname');
                        selectEmployeeFromTypeahead(chosenEmpNo, chosenEmpName);
                    } else {
                        dropdown.addClass('d-none').hide();
                        const queryVal = $('#cboEmpNo').val().trim() || $('#txtEmpName').val().trim();
                        if (queryVal && queryVal !== '-') {
                            loadEmployeeDetails(queryVal, true);
                        }
                    }
                    return;
                } else if (e.which === 27) { // Escape
                    dropdown.addClass('d-none').hide();
                    return;
                }
            } else if (e.which === 13) { // Enter when dropdown is hidden
                e.preventDefault();
                const queryVal = $('#cboEmpNo').val().trim() || $('#txtEmpName').val().trim();
                if (queryVal && queryVal !== '-') {
                    loadEmployeeDetails(queryVal, true);
                }
            }
        }

        $('#cboEmpNo').on('keydown', function(e) {
            handleEmpKeydown(e, $(this));
        });

        $('#txtEmpName').on('keydown', function(e) {
            handleEmpKeydown(e, $(this));
        });

        function highlightTypeaheadItem(items) {
            items.removeClass('active');
            if (selectedEmpIndex >= 0 && selectedEmpIndex < items.length) {
                const activeItem = $(items[selectedEmpIndex]);
                activeItem.addClass('active');
                const container = $('#emp-live-search-dropdown');
                const itemTop = activeItem.position().top;
                const containerScroll = container.scrollTop();
                if (itemTop < 0 || itemTop > container.height()) {
                    container.scrollTop(containerScroll + itemTop);
                }
            }
        }

        function selectEmployeeFromTypeahead(empNo, empName) {
            $('#cboEmpNo').val(empNo);
            if (empName) {
                $('#txtEmpName').val(empName);
            }
            $('#emp-live-search-dropdown').addClass('d-none').hide();
            loadEmployeeDetails(empNo, true);
        }

        // Hide dropdown on clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#cboEmpNo, #txtEmpName, #emp-live-search-dropdown').length) {
                $('#emp-live-search-dropdown').addClass('d-none').hide();
            }
        });

        // ═══ TRAINER CONTROLS LOGIC ═══

        // OJT Internal: Trainer Listbox Selection
        $('#cboTrainer').on('change', function() {
            const val = $(this).val();
            const text = $(this).find('option:selected').data('name') || $(this).find('option:selected').text();
            if (val) {
                $('#txtTrainerEmpNo').val(val);
                $('#txtTrainer').val(val);
                $('#txtTrainerName').val(text.split(' - ')[1] || text);
            } else {
                $('#txtTrainerEmpNo').val('');
                $('#txtTrainer').val('');
                $('#txtTrainerName').val('');
            }
        });

        // SKILL Internal: Type Staff Number in empNo field to autofilter
        let trainerEmpSearchTimer = null;
        let trainerNameSearchTimer = null;
        let selectedTrainerIndex = -1;

        $('#txtTrainerEmpNo').on('input', function() {
            const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';
            const isInternal = ($('#cboCategory').val() || '') === 'Internal';
            if (!isSkill || !isInternal) return;

            const q = $(this).val().trim();
            $('#txtTrainer').val(q);
            clearTimeout(trainerEmpSearchTimer);
            if (q.length === 0) {
                hideTrainerLiveSearch();
                $('#txtTrainerName').val('');
                return;
            }
            trainerEmpSearchTimer = setTimeout(() => {
                searchTrainerLive(q);
            }, 80);
        });

        $('#txtTrainerEmpNo').on('focus click', function() {
            const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';
            const isInternal = ($('#cboCategory').val() || '') === 'Internal';
            if (!isSkill || !isInternal) return;

            const q = $(this).val().trim();
            if (q.length > 0) {
                searchTrainerLive(q);
            }
        });

        // Blur on #txtTrainerEmpNo: auto-resolve exact empno if matched
        $('#txtTrainerEmpNo').on('blur', function() {
            const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';
            const isInternal = ($('#cboCategory').val() || '') === 'Internal';
            if (!isSkill || !isInternal) return;

            const val = $(this).val().trim().toUpperCase();
            if (val && window._activeStaffDirectory && window._activeStaffDirectory.length > 0) {
                const found = window._activeStaffDirectory.find(e => (e.empno || e.EmpNo || '').toUpperCase() === val);
                if (found) {
                    $('#txtTrainerName').val(found.empname || found.EmpName);
                    $('#txtTrainer').val(found.empno || found.EmpNo);
                }
            }
        });

        // SKILL Internal / External: Type Employee Name or external trainer in Trainer Name field
        $('#txtTrainerName').on('input', function() {
            const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';
            const isInternal = ($('#cboCategory').val() || '') === 'Internal';

            if (!isInternal) {
                // External Trainer: Free text input
                $('#txtTrainer1').val($(this).val());
                $('#txtTrainer').val('');
                $('#txtTrainerEmpNo').val('');
                return;
            }

            if (isSkill && isInternal) {
                // Internal Skill Trainer: Name Autofilter
                const q = $(this).val().trim();
                clearTimeout(trainerNameSearchTimer);
                if (q.length === 0) {
                    hideTrainerLiveSearch();
                    $('#txtTrainerEmpNo').val('');
                    $('#txtTrainer').val('');
                    return;
                }
                trainerNameSearchTimer = setTimeout(() => {
                    searchTrainerLive(q);
                }, 80);
            }
        });

        $('#txtTrainerName').on('focus click', function() {
            const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';
            const isInternal = ($('#cboCategory').val() || '') === 'Internal';
            if (!isSkill || !isInternal) return;

            const q = $(this).val().trim();
            if (q.length > 0) {
                searchTrainerLive(q);
            }
        });

        // Keyboard navigation (Up, Down, Enter, Tab, Escape) on trainer inputs
        function handleTrainerKeydown(e, $input) {
            const dropdown = $('#trainer-live-search-dropdown');
            const items = dropdown.find('.trainer-autocomplete-item');

            if (!dropdown.hasClass('d-none') && items.length > 0) {
                if (e.which === 40) { // Down arrow
                    e.preventDefault();
                    selectedTrainerIndex = (selectedTrainerIndex + 1) >= items.length ? 0 : selectedTrainerIndex + 1;
                    highlightTrainerTypeaheadItem(items);
                    return;
                } else if (e.which === 38) { // Up arrow
                    e.preventDefault();
                    selectedTrainerIndex = (selectedTrainerIndex - 1) < 0 ? items.length - 1 : selectedTrainerIndex - 1;
                    highlightTrainerTypeaheadItem(items);
                    return;
                } else if (e.which === 13 || e.which === 9) { // Enter or Tab
                    if (selectedTrainerIndex >= 0 && selectedTrainerIndex < items.length) {
                        e.preventDefault();
                        const activeItem = $(items[selectedTrainerIndex]);
                        selectTrainerFromLiveSearch(activeItem.data('empno'), activeItem.data('empname'));
                        return;
                    } else if (items.length > 0) {
                        e.preventDefault();
                        const firstItem = $(items[0]);
                        selectTrainerFromLiveSearch(firstItem.data('empno'), firstItem.data('empname'));
                        return;
                    }
                } else if (e.which === 27) { // Escape
                    hideTrainerLiveSearch();
                    return;
                }
            } else if (e.which === 13) { // Enter when dropdown hidden
                const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';
                const isInternal = ($('#cboCategory').val() || '') === 'Internal';
                if (isSkill && isInternal) {
                    const q = $input.val().trim();
                    if (q) {
                        searchTrainerLive(q);
                    }
                }
            }
        }

        $('#txtTrainerEmpNo').on('keydown', function(e) {
            handleTrainerKeydown(e, $(this));
        });

        $('#txtTrainerName').on('keydown', function(e) {
            handleTrainerKeydown(e, $(this));
        });

        function highlightTrainerTypeaheadItem(items) {
            items.removeClass('active');
            if (selectedTrainerIndex >= 0 && selectedTrainerIndex < items.length) {
                const activeItem = $(items[selectedTrainerIndex]);
                activeItem.addClass('active');
                const container = $('#trainer-live-search-dropdown');
                const itemTop = activeItem.position().top;
                const containerScroll = container.scrollTop();
                if (itemTop < 0 || itemTop > container.height()) {
                    container.scrollTop(containerScroll + itemTop);
                }
            }
        }

        // Hide trainer search dropdown on click outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#trainer-block, #trainer-live-search-dropdown').length) {
                hideTrainerLiveSearch();
            }
        });

        // ═══ VENUE AUTO-SUGGESTION & AUTO-ADD ═══
        let venueSearchTimer = null;
        let selectedVenueIndex = -1;

        function searchVenueLive(query) {
            $.ajax({
                url: '{{ route("hr.hg02.search_venues") }}',
                type: 'GET',
                data: { q: query },
                success: function(res) {
                    const list = $('#venue-live-search-list');
                    list.empty();
                    selectedVenueIndex = -1;

                    const venues = res.venues || [];
                    const qLower = (query || '').toLowerCase().trim();
                    const exactMatch = venues.some(v => (v || '').toLowerCase().trim() === qLower);

                    if (venues.length === 0 && !query) {
                        $('#venue-live-search-dropdown').addClass('d-none').hide();
                        return;
                    }

                    venues.forEach((v, idx) => {
                        const item = $(`<div class="venue-autocomplete-item" data-index="${idx}" data-venue="${v}">
                            <div class="d-flex align-items-center" style="gap: 6px;">
                                <i class="bi bi-geo-alt-fill text-primary" style="font-size: 11px;"></i>
                                <strong class="text-dark" style="font-size: 11px;">${v}</strong>
                            </div>
                            <span class="badge badge-light border text-muted" style="font-size: 9px;">PREVIOUS</span>
                        </div>`);

                        item.on('mousedown', function(e) {
                            e.preventDefault();
                            selectVenue(v);
                        });

                        list.append(item);
                    });

                    // If query typed is new (not in previous venues), show auto-add indicator
                    if (query && !exactMatch) {
                        const newHint = $(`<div class="p-2 border-top bg-light d-flex align-items-center justify-content-between" style="font-size: 10px; cursor: pointer;">
                            <span class="text-primary font-weight-bold"><i class="bi bi-plus-circle-fill mr-1"></i> "${query}"</span>
                            <span class="badge badge-success font-weight-bold" style="font-size: 8.5px;">AUTO-ADDS ON SAVE</span>
                        </div>`);
                        newHint.on('mousedown', function(e) {
                            e.preventDefault();
                            selectVenue(query);
                        });
                        list.append(newHint);
                    }

                    $('#venue-live-search-dropdown').removeClass('d-none').show();
                },
                error: function() {
                    $('#venue-live-search-dropdown').addClass('d-none').hide();
                }
            });
        }

        function selectVenue(venueName) {
            $('#txtVenue').val(venueName);
            $('#venue-live-search-dropdown').addClass('d-none').hide();
            $('#venue-live-search-list').empty();
        }

        $('#txtVenue').on('input', function() {
            const q = $(this).val().trim();
            clearTimeout(venueSearchTimer);
            selectedVenueIndex = -1;

            venueSearchTimer = setTimeout(() => {
                searchVenueLive(q);
            }, 180);
        });

        $('#txtVenue').on('focus', function() {
            if ($('#form-mode').val() === 'EDIT' || $('#form-mode').val() === 'NEW' || !$('#form-mode').val() || $('#form-mode').val() === 'NORMAL') {
                $(this).prop('readonly', false).removeAttr('readonly').removeClass('bg-light text-muted');
            }
            const q = $(this).val().trim();
            searchVenueLive(q);
        });

        $('#txtVenue').on('keydown', function(e) {
            const dropdown = $('#venue-live-search-dropdown');
            const items = dropdown.find('.venue-autocomplete-item');

            if (!dropdown.hasClass('d-none') && items.length > 0) {
                if (e.which === 40) { // Arrow Down
                    e.preventDefault();
                    selectedVenueIndex = (selectedVenueIndex + 1) % items.length;
                    highlightVenueItem(items);
                    return;
                } else if (e.which === 38) { // Arrow Up
                    e.preventDefault();
                    selectedVenueIndex = (selectedVenueIndex - 1 + items.length) % items.length;
                    highlightVenueItem(items);
                    return;
                } else if (e.which === 13) { // Enter
                    e.preventDefault();
                    if (selectedVenueIndex >= 0 && selectedVenueIndex < items.length) {
                        const chosen = $(items[selectedVenueIndex]).data('venue');
                        selectVenue(chosen);
                    } else {
                        dropdown.addClass('d-none').hide();
                    }
                    return;
                } else if (e.which === 9) { // Tab
                    dropdown.addClass('d-none').hide();
                    return;
                } else if (e.which === 27) { // Escape
                    dropdown.addClass('d-none').hide();
                    return;
                }
            }
        });

        function highlightVenueItem(items) {
            items.removeClass('active');
            if (selectedVenueIndex >= 0 && selectedVenueIndex < items.length) {
                const activeItem = $(items[selectedVenueIndex]);
                activeItem.addClass('active');
                const container = $('#venue-live-search-dropdown');
                const itemTop = activeItem.position().top;
                const containerScroll = container.scrollTop();
                if (itemTop < 0 || itemTop > container.height()) {
                    container.scrollTop(containerScroll + itemTop);
                }
            }
        }

        // Hide venue dropdown on click outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#txtVenue, #venue-live-search-dropdown').length) {
                $('#venue-live-search-dropdown').addClass('d-none').hide();
            }
        });

        // Add Another Participant Dialog Actions
        $('#btn-add-another-yes').on('click', function() {
            $('#modalParticipantSuccessPrompt').modal('hide');
            // Clear only participant inputs, keep session details (topic, trainer, venue, date) intact
            clearParticipantInputsOnly();
            setTimeout(() => {
                $('#cboEmpNo').focus().select();
            }, 180);
            setHg02FormMode('NEW', false);
        });

        $('#btn-add-another-no').on('click', function() {
            $('#modalParticipantSuccessPrompt').modal('hide');
        });

        // Topic No Enter key trigger
        $('#txtOJTNo').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                const tNo = $(this).val().trim();
                if (tNo) loadTopicDetails(tNo);
            }
        });

        // Initialize Form configuration
        adjustFormForTrainingType($('#cboType').val());
        adjustFormForTrainerCategory($('#cboCategory').val());
        
        // Initialize Selection (TOPIC vs SOPNO - Default: TOPIC disabled yellow textbox)
        toggleSearchOption($('#search-topic-option').val() || 'TOPIC');

        // Ensure search query starts completely empty, without any browser autofill (e.g. C2535)
        $('#search-topic-query').val('');
        performTopicSearch();

        // Enforce clean query after Chrome/browser password manager runs its autofill routine
        setTimeout(function() { $('#search-topic-query').val(''); }, 100);
        setTimeout(function() { $('#search-topic-query').val(''); }, 350);

        // Explicitly enforce disabled grey state on footer action buttons until user checks rows
        updateCheckedCount();
    });

    // Reset right side panels when user switches Training Type (OJT vs SKILL)
    function resetRightSidePanels() {
        // 1. Reset Session details inputs
        clearSessionFormOnly();

        // 2. Clear participant inputs
        clearParticipantInputsOnly();

        // 3. Clear both history grids
        currentTopicHistory = [];
        renderTopicHistoryTable([]);
        $('#badge-topic-number').text('-');

        currentEmployeeHistory = [];
        renderEmployeeHistoryTable([]);
        $('#badge-staff-number').text('-');

        // 4. Default to Topic tab with 0 count
        switchRecordTab('topic');
        deselectAllRecords();
        $('#active-tab-count-badge').text('0 RECORDS');

        // 5. Reset cancel button and selection tracking
        if (window._lastDoubleClickedRow && window._lastDoubleClickedRow.$row) {
            window._lastDoubleClickedRow = null;
        }
        window._lastUpdatedEmpNo = null;
        setCancelButtonState(false);
    }

    // Configuration of input locks and catalog query based on Training Type (OJT vs SKILL)
    function setTrainingType(type, focusTitle = true, resetRightSide = false) {
        if (resetRightSide) {
            resetRightSidePanels();
        }

        const isOjt = (type || '').toUpperCase() === 'OJT';
        const cleanType = isOjt ? 'OJT' : 'SKILL';
        
        $('#cboType').val(cleanType);
        $('#cboTypeQuery').val(cleanType);

        if (isOjt) {
            // Rule 1: In OJT mode, button refresh is visible & button "view training with attend status" remain hidden
            $('#btnTopicRefresh').attr('style', 'white-space: nowrap; font-size: 11px !important; height: 33px !important; min-height: 33px !important; padding: 4px 10px !important; display: inline-flex !important; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1);').removeClass('d-none');
            $('#btnViewSkillAttend').attr('style', 'display: none !important;').addClass('d-none');
            $('#search-topic-option').prop('disabled', false);
            $('#search-topic-query').prop('disabled', false).attr('placeholder', 'TYPE TO FILTER TOPIC ROWS...');
            $('#row-topic-option').removeClass('d-none');
            $('#topic-scroll-container').css({ 'opacity': '1', 'pointer-events': 'auto' });

            // Session Form for OJT
            $('#txtOJTNo').prop('disabled', false).removeClass('bg-light').attr('placeholder', 'TR0000');
            $('#btnOpenTopicSearch').prop('disabled', false);
            $('#txtPeriod').val(6);
            $('#txtVenue, #txtTDate, #txtNOD, #txtCost')
                .prop('readonly', false)
                .removeAttr('readonly')
                .removeClass('bg-light text-muted');
            $('#txtTitle').prop('readonly', true).attr('readonly', 'readonly')
                .css({ 'background-color': '#f8fafc', 'border-color': '#cbd5e1', 'color': '#0f172a' })
                .attr('placeholder', 'TRAINING TITLE (LOCKED TO SELECTED CATALOG TOPIC)...');

            // Left panel table headers for OJT
            $('#tbl-topic-search-results thead').html(`
                <tr>
                    <th style="width: 45px; min-width: 45px; text-align: center; white-space: nowrap;">No</th>
                    <th style="width: 140px; min-width: 140px; text-align: center; white-space: nowrap;">Topic No.</th>
                    <th style="white-space: nowrap;">Training Title</th>
                </tr>
            `);

            // Update trainer controls
            updateTrainerControls();

            // Run topic search for OJT
            performTopicSearch();
        } else {
            // Rule 2: In SKILL mode, button "refresh" is hidden while "view training with attend status" is visible
            $('#btnTopicRefresh').attr('style', 'display: none !important;').addClass('d-none');
            $('#btnViewSkillAttend').attr('style', 'white-space: nowrap; font-size: 10.5px !important; padding: 4px 6px !important; text-transform: uppercase; letter-spacing: 0.3px; height: 33px !important; min-height: 33px !important; display: inline-flex !important; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0, 64, 133, 0.25);').removeClass('d-none');
            $('#search-topic-option').prop('disabled', true);
            $('#search-topic-opt-text').prop('disabled', true).val('');
            $('#btn-topic-opt-browse').prop('disabled', true);
            $('#row-topic-option').addClass('d-none');

            // Default state for SKILL: Do NOT query yet, disable listview until user clicks button
            $('#topic-scroll-container').css({ 'opacity': '0.55', 'pointer-events': 'none' });
            $('#search-topic-query').prop('disabled', true).val('').attr('placeholder', 'CLICK BUTTON ABOVE TO QUERY ATTEND SESSIONS...');
            $('#topic-count-badge').text('READY').removeClass('badge-secondary').addClass('badge-warning');

            $('#tbl-topic-search-results thead').html(`
                <tr>
                    <th style="width: 40px; min-width: 40px; text-align: center; white-space: nowrap;">No</th>
                    <th style="width: 95px; min-width: 95px; text-align: center; white-space: nowrap;">Date</th>
                    <th style="white-space: nowrap;">Pending Skill Title (ATTEND)</th>
                </tr>
            `);

            $('#tbl-topic-search-results tbody').html(`
                <tr>
                    <td colspan="3" class="text-center text-muted py-4 font-weight-bold" style="font-size: 11px;">
                        <i class="bi bi-info-circle text-primary mr-1"></i> Click "VIEW TRAINING WITH ATTEND STATUS" above to load records
                    </td>
                </tr>
            `);

            // Session Form for SKILL: Title is free-text, Topic No is disabled/empty
            $('#txtOJTNo').val('').prop('disabled', true).addClass('bg-light').attr('placeholder', '-');
            $('#btnOpenTopicSearch').prop('disabled', true);
            $('#txtSessionOJTNo').val('-');
            $('#badge-topic-number').text('-');
            $('#txtSOPNo').val('');
            $('#txtPeriod').val(6);
            $('#txtTitle, #txtVenue, #txtTDate, #txtNOD, #txtCost, #txtPeriod')
                .prop('readonly', false)
                .removeAttr('readonly')
                .removeClass('bg-light text-muted');
            $('#txtTitle')
                .css({ 'background-color': '#ffffff', 'border-color': '#004085', 'color': '#0f172a' })
                .attr('placeholder', 'CLICK PENDING SKILL FROM LIST OR ENTER TITLE...');

            // Update trainer controls
            updateTrainerControls();

            if (focusTitle) {
                setTimeout(() => $('#txtTitle').focus(), 80);
            }
        }
    }

    // Triggered when user clicks "VIEW TRAINING WITH ATTEND STATUS"
    function loadPendingSkillTrainings() {
        $('#topic-scroll-container').css({ 'opacity': '1', 'pointer-events': 'auto' });
        $('#search-topic-query').prop('disabled', false).val('').attr('placeholder', 'FILTER PENDING SKILL SESSIONS...');
        $('#tbl-topic-search-results tbody').html(`
            <tr>
                <td colspan="3" class="text-center text-muted py-3 font-weight-bold" style="font-size: 11px;">
                    <span class="spinner-border spinner-border-sm text-primary mr-1" role="status"></span> LOADING PENDING SKILL SESSIONS (ATTEND)...
                </td>
            </tr>
        `);
        performTopicSearch();
    }

    // Alias for compatibility
    function adjustFormForTrainingType(type, resetRightSide = false) {
        setTrainingType(type, false, resetRightSide);
    }

    // Update Trainer Controls depending on Training Type (OJT vs SKILL) and Category (Internal vs External)
    function updateTrainerControls() {
        const isOjt = ($('#cboType').val() || '').toUpperCase() === 'OJT';
        const isInternal = ($('#cboCategory').val() || '') === 'Internal';

        // Close any open autofilter dropdown
        $('#trainer-live-search-dropdown').addClass('d-none');

        if (isInternal) {
            // Internal Trainer: empNo textfield is visible
            $('#txtTrainerEmpNo').removeClass('d-none');

            if (isOjt) {
                // Case 1: OJT + Internal
                // Trainer listbox is visible and lists topic trainers
                // empNo is readonly (filled when trainer selected from listbox)
                $('#txtTrainerEmpNo').prop('readonly', true).addClass('theme-input-readonly').attr('placeholder', 'EMP NO');
                $('#cboTrainer').removeClass('d-none');
                $('#txtTrainerName').addClass('d-none');

                // Sync with current cboTrainer selection
                const currentTrainerEmp = $('#cboTrainer').val();
                if (currentTrainerEmp) {
                    $('#txtTrainerEmpNo').val(currentTrainerEmp);
                    $('#txtTrainer').val(currentTrainerEmp);
                }
            } else {
                // Case 2: SKILL + Internal
                // User can type staff number in empNo field (autofilters) OR type name in Trainer Name (autofilters)
                // cboTrainer is hidden
                $('#txtTrainerEmpNo').prop('readonly', false).removeClass('theme-input-readonly').attr('placeholder', 'EMP NO');
                $('#cboTrainer').addClass('d-none');
                $('#txtTrainerName').removeClass('d-none').prop('readonly', false).removeClass('theme-input-readonly')
                    .css({ 'background-color': '#ffffff', 'border-color': '#004085', 'color': '#0f172a', 'cursor': 'text' })
                    .attr('placeholder', 'TYPE TRAINER NAME OR EMP NO...');
            }
        } else {
            // Case 3: External Trainer (Skill or OJT)
            // Free text input: Trainer Name only
            // empNo textfield & cboTrainer are hidden
            $('#txtTrainerEmpNo').addClass('d-none').val('');
            $('#cboTrainer').addClass('d-none');
            $('#txtTrainerName').removeClass('d-none').prop('readonly', false).removeClass('theme-input-readonly')
                .css({ 'background-color': '#ffffff', 'border-color': '#cbd5e1', 'color': '#0f172a', 'cursor': 'text' })
                .attr('placeholder', 'ENTER EXTERNAL TRAINER NAME...');
            $('#txtTrainer').val('');
            $('#txtTrainer1').val($('#txtTrainerName').val());
        }
    }

    function adjustFormForTrainerCategory(category) {
        updateTrainerControls();
    }

    function hideTrainerLiveSearch() {
        $('#trainer-live-search-dropdown').addClass('d-none').hide();
        $('#trainer-live-search-list').empty();
        selectedTrainerIndex = -1;
    }

    function renderTrainerLiveSearchResults(res) {
        const list = $('#trainer-live-search-list');
        list.empty();
        selectedTrainerIndex = -1;

        if (!res || res.length === 0) {
            list.append('<div class="p-2 text-center text-muted font-italic" style="font-size: 10.5px;">NO MATCHING EMPLOYEES</div>');
            $('#trainer-live-search-dropdown').removeClass('d-none').show();
            return;
        }

        res.forEach((emp, index) => {
            const empNo = emp.EmpNo || emp.empno || '';
            const empName = emp.EmpName || emp.empname || '';
            const dept = emp.Department || emp.Dept || emp.dept || emp.Post || emp.position || '-';
            const post = emp.Post || emp.position || '';

            const item = $(`
                <div class="trainer-autocomplete-item emp-autocomplete-item p-2 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9; cursor: pointer; font-size: 11px;" data-index="${index}" data-empno="${empNo}" data-empname="${empName}">
                    <div class="d-flex align-items-center" style="gap: 6px;">
                        <span class="font-weight-bold font-monospace text-primary" style="font-size: 11px; min-width: 48px;">${empNo}</span>
                        <strong class="text-dark" style="font-size: 11px;">${empName}</strong>
                    </div>
                    <span class="badge badge-light border text-muted" style="font-size: 9px; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        ${dept} ${post ? '/ ' + post : ''}
                    </span>
                </div>
            `);

            item.on('mouseenter', function() {
                selectedTrainerIndex = index;
                highlightTrainerTypeaheadItem($('#trainer-live-search-list .trainer-autocomplete-item'));
            });

            // Use mousedown so selection completes before input blur occurs
            item.on('mousedown', function(e) {
                e.preventDefault();
                selectTrainerFromLiveSearch(empNo, empName);
            });

            list.append(item);
        });

        $('#trainer-live-search-dropdown').removeClass('d-none').show();
    }

    // Live search for internal trainer (SKILL mode) - Instant in-memory with AJAX fallback
    function searchTrainerLive(query) {
        const qUpper = (query || '').trim().toUpperCase();
        if (!qUpper) {
            hideTrainerLiveSearch();
            return;
        }

        // Fast-path in-memory filter (<0.2ms)
        if (window._activeStaffDirectory && window._activeStaffDirectory.length > 0) {
            const prefixMatches = [];
            const containsMatches = [];
            for (let i = 0; i < window._activeStaffDirectory.length; i++) {
                const emp = window._activeStaffDirectory[i];
                const no = (emp.empno || emp.EmpNo || '').toUpperCase();
                const name = (emp.empname || emp.EmpName || '').toUpperCase();

                if (no.startsWith(qUpper) || name.startsWith(qUpper)) {
                    prefixMatches.push(emp);
                } else if (no.includes(qUpper) || name.includes(qUpper)) {
                    containsMatches.push(emp);
                }
                if (prefixMatches.length + containsMatches.length >= 35) break;
            }
            const matches = prefixMatches.concat(containsMatches).slice(0, 25);
            if (matches.length > 0) {
                renderTrainerLiveSearchResults(matches);
                return;
            }
        }

        // Slow-path AJAX fallback
        $.ajax({
            url: '{{ route("employee.search") }}',
            type: 'GET',
            data: { q: query },
            success: function(res) {
                renderTrainerLiveSearchResults(res);
            },
            error: function() {
                hideTrainerLiveSearch();
            }
        });
    }

    function selectTrainerFromLiveSearch(empNo, empName) {
        $('#txtTrainerEmpNo').val(empNo);
        $('#txtTrainerName').val(empName);
        $('#txtTrainer').val(empNo);
        $('#txtTrainer1').val('');
        hideTrainerLiveSearch();
    }

    // Search and Load Employee details
    function loadEmployeeDetails(empNo, autoSwitchTab = false) {
        if (!empNo || empNo === '-') return;
        window._lastLoadedEmpNo = empNo;
        window.startProcessing('LOADING EMPLOYEE', 'Fetching details from legacy directory...');
        
        $.ajax({
            url: '{{ url("/hr/hg02/employee") }}/' + encodeURIComponent(empNo),
            type: 'GET',
            success: function(res) {
                window.stopProcessing();
                if (res.success) {
                    const emp = res.employee;
                    const staffId = emp.EmpNo || empNo;
                    window._lastLoadedEmpNo = staffId;
                    $('#cboEmpNo').val(staffId);
                    $('#txtEmpName').val(emp.EmpName);
                    $('#txtDivision').val(emp.Division);
                    $('#txtDepartment').val(emp.Department);
                    $('#txtSection').val(emp.Section);
                    $('#txtSubSection').val(emp.SubSection);
                    $('#txtUnitCode').val(emp.UnitCode);
                    $('#txtPosition').val(emp.Position);
                    $('#txtGrade').val(emp.Grade);
                    $('#txtJDate').val(emp.JoinDate);
                    $('#txtConfirmDt').val(emp.ConfirmDate);
                    $('#txtEStatus').val(emp.Status);
                    $('#txtResignStatus').val(emp.ResignStatus || 'NO');
                    $('#txtResignDt').val(emp.ResignDate || '-');

                    if (emp.ResignStatus === 'YES') {
                        $('#txtResignDt').addClass('text-danger font-weight-bold');
                        $('#txtResignStatus').addClass('text-danger font-weight-bold');
                    } else {
                        $('#txtResignDt').removeClass('text-danger font-weight-bold');
                        $('#txtResignStatus').removeClass('text-danger font-weight-bold');
                    }

                    // Update Staff Number Badge in Tab Header
                    $('#badge-staff-number').text(staffId);

                    // Render Employee History Table
                    currentEmployeeHistory = res.history || [];
                    renderEmployeeHistoryTable(currentEmployeeHistory);
                    
                    if (autoSwitchTab) {
                        switchRecordTab('emp');
                    } else if (activeRecordTab === 'emp') {
                        $('#active-tab-count-badge').text(`${currentEmployeeHistory.length} RECORDS`);
                    }
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                const err = xhr.responseJSON;
                showHg02Alert(err ? err.message : 'Error fetching employee details.', 'FETCH ERROR', 'danger');
                clearEmployeePanel();
            }
        });
    }

    // Helper to render high-contrast status badge (COMPETENCE / ATTEND / etc.)
    function renderStatusBadge(status) {
        const s = String(status || 'ATTEND').trim().toUpperCase();
        if (s === 'COMPETENCE' || s === 'COMPETENT') {
            return `<span class="badge" style="background-color: #15803d; color: #ffffff; font-weight: 800; font-size: 10px; padding: 3px 8px; letter-spacing: 0.5px; border-radius: 3px; box-shadow: 0 1px 2px rgba(0,0,0,0.15);">COMPETENCE</span>`;
        } else if (s === 'ATTEND' || s === 'ATTENDED') {
            return `<span class="badge" style="background-color: #fef08a; color: #713f12; border: 1px solid #facc15; font-weight: 800; font-size: 10px; padding: 3px 8px; letter-spacing: 0.5px; border-radius: 3px;">ATTEND</span>`;
        } else if (s === 'OBSERVATION') {
            return `<span class="badge" style="background-color: #0284c7; color: #ffffff; font-weight: 800; font-size: 10px; padding: 3px 8px; border-radius: 3px;">OBSERVATION</span>`;
        } else if (s === 'RE-TRAINING') {
            return `<span class="badge" style="background-color: #dc2626; color: #ffffff; font-weight: 800; font-size: 10px; padding: 3px 8px; border-radius: 3px;">RE-TRAINING</span>`;
        } else if (s === 'EVALUATED') {
            return `<span class="badge" style="background-color: #0d9488; color: #ffffff; font-weight: 800; font-size: 10px; padding: 3px 8px; border-radius: 3px;">EVALUATED</span>`;
        } else if (!s || s === '-') {
            return `<span class="badge badge-light text-muted" style="font-size: 10px; padding: 3px 7px;">-</span>`;
        } else {
            return `<span class="badge" style="background-color: #0369a1; color: #ffffff; font-weight: 700; font-size: 10px; padding: 3px 8px; border-radius: 3px;">${s}</span>`;
        }
    }

    // Helper to format trainer name nicely (displays empno@fullname, e.g. 07127@MOHAMAD HABIBULLAH BIN NURULHUDA)
    function formatTrainerDisplay(trainer) {
        if (!trainer || trainer === '-') return '-';
        return trainer;
    }

    // Helper to format cost as 2 decimal places
    function formatCostDisplay(cost) {
        if (cost === undefined || cost === null || cost === '' || cost === '-') return '0.00';
        const num = parseFloat(cost);
        return isNaN(num) ? '0.00' : num.toFixed(2);
    }

    function renderEmployeeHistoryTable(history) {
        currentEmployeeHistory = history || [];
        const tbody = $('#tbl-employee-history tbody');
        tbody.empty();

        if (activeRecordTab === 'emp') {
            $('#active-tab-count-badge').text(`${currentEmployeeHistory.length} RECORDS`);
        }

        // Determine if an employee is currently selected
        let curEmp = $.trim($('#cboEmpNo').val());
        if (!curEmp || curEmp === '-') {
            curEmp = $.trim($('#badge-staff-number').text());
        }
        if ((!curEmp || curEmp === '-') && (window._lastUpdatedEmpNo || window._lastActiveEmpNo)) {
            curEmp = $.trim(window._lastUpdatedEmpNo || window._lastActiveEmpNo);
        }
        const curEmpName = $.trim($('#txtEmpName').val());
        const hasEmp = (curEmp && curEmp !== '-' && curEmp !== '');

        if (!currentEmployeeHistory || currentEmployeeHistory.length === 0) {
            $('#banner-emp-empty-hint').show();
            if (!hasEmp) {
                $('#banner-emp-empty-text').text('Please Select or Enter Employee Number Training For History');
                tbody.append(`<tr>
                    <td colspan="20" class="text-center py-5 font-weight-bold" style="background: #ffffff; color: #004085;">
                        <div class="d-flex flex-column align-items-center justify-content-center py-4">
                            <div style="width: 48px; height: 48px; border-radius: 50%; background: #e0f2fe; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                                <i class="bi bi-person-bounding-box" style="font-size: 24px; color: #0284c7;"></i>
                            </div>
                            <span style="font-size: 13.5px; font-weight: 800; color: #004085; letter-spacing: 0.3px;">
                                Please Select or Enter Employee Number Training For History
                            </span>
                            <span class="text-secondary mt-1 font-weight-bold" style="font-size: 11px;">
                                Enter an Employee Number above (e.g. C2535) or select a participant to inspect their training records.
                            </span>
                        </div>
                    </td>
                </tr>`);
            } else {
                const empDisplay = curEmpName ? `${curEmp} - ${curEmpName}` : curEmp;
                $('#banner-emp-empty-text').html(`Employee Selected: <span class="font-monospace text-dark">${empDisplay}</span> &mdash; 0 Past Training Records Found`);
                tbody.append(`<tr>
                    <td colspan="20" class="text-center py-4 font-weight-bold" style="background: #ffffff; color: #64748b;">
                        <div class="d-flex flex-column align-items-center justify-content-center py-3">
                            <i class="bi bi-inbox text-muted mb-2" style="font-size: 24px;"></i>
                            <span style="font-size: 12.5px; font-weight: 700; color: #334155;">
                                No Past Training History Found for Staff: <span class="text-primary font-monospace">${empDisplay}</span>
                            </span>
                        </div>
                    </td>
                </tr>`);
            }
            updateCheckedCount();
            return;
        }

        // Hide empty banner when records are present
        $('#banner-emp-empty-hint').hide();

        const currentEmpNo = $('#cboEmpNo').val() || '';
        const currentEmpName = $('#txtEmpName').val() || '';

        currentEmployeeHistory.forEach((h, idx) => {
            const rowEmpNo = h.EmpNo || currentEmpNo || '-';
            const rowEmpName = h.EmpName && h.EmpName !== '-' ? h.EmpName : (currentEmpName || '-');
            const createdDateFormatted = (h.AddDate && h.AddDate !== '-') ? (h.AddTime ? `${h.AddDate}<br><span class="text-muted" style="font-size: 9.5px;">${h.AddTime}</span>` : h.AddDate) : '-';
            const updatedDateFormatted = (h.EditDate && h.EditDate !== '-') ? (h.EditTime ? `${h.EditDate}<br><span class="text-muted" style="font-size: 9.5px;">${h.EditTime}</span>` : h.EditDate) : '-';
            const safeTitle = (h.Title || '').replace(/"/g, '&quot;');

            const row = $(`<tr style="cursor: pointer;">
                <td style="width: 34px; min-width: 34px; text-align: center; vertical-align: middle;">
                    <input type="checkbox" class="chk-emp-row" 
                           data-empno="${rowEmpNo}" 
                           data-title="${safeTitle}" 
                           data-tdate="${h.TDate || ''}" 
                           data-topicno="${h.TopicNo || ''}" 
                           data-status="${h.Status || ''}"
                           style="cursor: pointer; width: 14px; height: 14px;">
                </td>
                <td style="width: 30px; min-width: 28px; text-align: center; font-weight: 700; padding: 4px 2px;">${idx + 1}</td>
                <td style="width: 76px; min-width: 72px; text-align: center; white-space: nowrap; font-size: 11px;">${h.TDate || '-'}</td>
                <td class="font-weight-bold text-primary font-monospace" style="width: 52px; min-width: 48px; max-width: 54px; text-align: center; white-space: nowrap; padding: 3px 2px;">${rowEmpNo}</td>
                <td title="${rowEmpName}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 120px; max-width: 180px;">${rowEmpName}</td>
                <td class="font-weight-bold text-secondary font-monospace" style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">${h.TopicNo || '-'}</td>
                <td title="${h.Title || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 160px; max-width: 260px;">${h.Title || '-'}</td>
                <td style="width: 82px; min-width: 72px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.SOPNo || '-'}</td>
                <td title="${h.Trainer || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 125px; max-width: 210px;">${formatTrainerDisplay(h.Trainer)}</td>
                <td title="${h.Venue || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 85px; max-width: 130px;">${h.Venue || '-'}</td>
                <td style="width: 76px; min-width: 70px; text-align: center; white-space: nowrap;">${renderStatusBadge(h.Status)}</td>
                <td style="width: 65px; min-width: 58px; text-align: center; white-space: nowrap;">${h.Category || '-'}</td>
                <td style="width: 40px; min-width: 34px; text-align: center; white-space: nowrap;">${h.NOD !== undefined && h.NOD !== null ? h.NOD : '1.0'}</td>
                <td style="width: 70px; min-width: 62px; text-align: right; white-space: nowrap; font-family: monospace;">${formatCostDisplay(h.Cost)}</td>
                <td style="width: 55px; min-width: 48px; text-align: center; white-space: nowrap;">${h.Period !== undefined && h.Period !== null ? h.Period : '-'}</td>
                <td style="width: 75px; min-width: 68px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.TEE_Status || '-'}</td>
                <td style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.AddUser || '-'}</td>
                <td style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap; font-size: 10px; line-height: 1.15;">${createdDateFormatted}</td>
                <td style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.EditUser || '-'}</td>
                <td style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap; font-size: 10px; line-height: 1.15;">${updatedDateFormatted}</td>
            </tr>`);
            
            // Checkbox click stops row event propagation
            row.find('input.chk-emp-row').on('click', function(e) {
                e.stopPropagation();
                updateCheckedCount();
            });

            // Click or double click to edit & load into form for single update
            const selectAndLoadTopicRow = function() {
                const $thisRow = row;
                window._lastDoubleClickedRow = { $row: $thisRow, record: h };

                $('#tbl-employee-history tbody tr').removeClass('table-active');
                $thisRow.addClass('table-active');

                loadRecordToForm(h, rowEmpNo, rowEmpName);
                updateCheckedCount();
            };

            row.find('td:not(:first-child)').on('click', selectAndLoadTopicRow);
            row.on('dblclick', selectAndLoadTopicRow);

            tbody.append(row);
        });

        $('#chk-select-all-emp').prop('checked', false).prop('indeterminate', false);
        updateCheckedCount();
    }

    // Topic selection details loader
    function loadTopicDetails(topicNo, ojtNo) {
        if (!topicNo) return;
        window.startProcessing('LOADING TOPIC', 'Loading OJT and course specifications...');

        $.ajax({
            url: '{{ url("/hr/hg02/topic") }}/' + encodeURIComponent(topicNo),
            type: 'GET',
            success: function(res) {
                window.stopProcessing();
                if (res.success) {
                    $('#txtOJTNo').val(res.topic.TopicNo);
                    $('#txtTitle').val(res.topic.Topic);
                    $('#txtSOPNo').val(res.topic.DefaultSOP);

                    // Update Topic Number Badge in Tab Header
                    const resolvedTopicNo = res.topic.TopicNo || topicNo;
                    $('#badge-topic-number').text(resolvedTopicNo);
                    window._lastActiveTopicNo = resolvedTopicNo;
                    window._lastActiveTitle = res.topic.Topic || '';

                    // Populate trainers dropdown
                    const cbo = $('#cboTrainer');
                    cbo.empty().append('<option value="">SELECT TRAINER...</option>');
                    res.trainers.forEach(t => {
                        cbo.append(`<option value="${t.EmpNo}" data-name="${t.EmpName}">${t.EmpName}</option>`);
                    });

                    // Clear trainer inputs on loading a new topic until selected
                    $('#txtTrainerEmpNo').val('');
                    $('#txtTrainer').val('');
                    $('#txtTrainerName').val('');
                    updateTrainerControls();

                    // Populate Session OJT Details
                    const resolvedOjt = (ojtNo && ojtNo !== '-') ? ojtNo : (res.topic.OJTCodeNo || '-');
                    $('#txtSessionOJTNo').val(resolvedOjt);

                    // Render Topic History
                    currentTopicHistory = res.topicHistory || [];
                    renderTopicHistoryTable(currentTopicHistory);

                    if (activeRecordTab === 'topic') {
                        $('#active-tab-count-badge').text(`${currentTopicHistory.length} RECORDS`);
                    }
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                showHg02Alert('Error loading topic details.', 'FETCH ERROR', 'danger');
            }
        });
    }

    function renderTopicHistoryTable(history) {
        currentTopicHistory = history || [];
        const tbody = $('#tbl-topic-history tbody');
        tbody.empty();

        if (activeRecordTab === 'topic') {
            $('#active-tab-count-badge').text(`${currentTopicHistory.length} RECORDS`);
        }

        // Determine if a topic or session is currently active
        let curTopic = $.trim($('#txtOJTNo').val());
        if (!curTopic || curTopic === '-') {
            curTopic = $.trim($('#badge-topic-number').text());
        }
        if (!curTopic || curTopic === '-') {
            curTopic = $.trim(window._lastUpdatedTopicNo || window._lastActiveTopicNo || '');
        }
        let curTitle = $.trim($('#txtTitle').val()) || $.trim(window._lastUpdatedTitle || window._lastActiveTitle || '');
        const hasTopic = (curTopic && curTopic !== '-' && curTopic !== '') || (curTitle && curTitle !== '-' && curTitle !== '');

        if (!currentTopicHistory || currentTopicHistory.length === 0) {
            $('#banner-topic-empty-hint').show();
            if (!hasTopic) {
                $('#banner-topic-empty-text').text('Please Select Training Topic For History');
                tbody.append(`<tr>
                    <td colspan="20" class="text-center py-5 font-weight-bold" style="background: #ffffff; color: #004085;">
                        <div class="d-flex flex-column align-items-center justify-content-center py-4">
                            <div style="width: 48px; height: 48px; border-radius: 50%; background: #e0f2fe; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                                <i class="bi bi-card-checklist" style="font-size: 24px; color: #0284c7;"></i>
                            </div>
                            <span style="font-size: 13.5px; font-weight: 800; color: #004085; letter-spacing: 0.3px;">
                                Please Select Training Topic For History
                            </span>
                            <span class="text-secondary mt-1 font-weight-bold" style="font-size: 11px;">
                                Select an OJT Topic or Skill Training Session from the left catalog to view attendance logs.
                            </span>
                        </div>
                    </td>
                </tr>`);
            } else {
                const topicDisplay = curTopic && curTopic !== '-' && curTopic !== 'SKILL' ? `[${curTopic}] ${curTitle || ''}` : `[${curTitle || 'Session'}]`;
                $('#banner-topic-empty-text').html(`Topic Selected: <span class="font-monospace text-dark">${topicDisplay}</span> &mdash; 0 Attendance Logs Found`);
                tbody.append(`<tr>
                    <td colspan="20" class="text-center py-4 font-weight-bold" style="background: #ffffff; color: #64748b;">
                        <div class="d-flex flex-column align-items-center justify-content-center py-3">
                            <i class="bi bi-inbox text-muted mb-2" style="font-size: 24px;"></i>
                            <span style="font-size: 12.5px; font-weight: 700; color: #334155;">
                                No Attendance Logs Found for Topic: <span class="text-primary font-monospace">${topicDisplay}</span>
                            </span>
                        </div>
                    </td>
                </tr>`);
            }
            updateCheckedCount();
            return;
        }

        // Hide empty banner when records are present
        $('#banner-topic-empty-hint').hide();

        currentTopicHistory.forEach((h, idx) => {
            const rowEmpNo = h.EmpNo || '-';
            const rowEmpName = h.EmpName || '-';
            const createdDateFormatted = (h.AddDate && h.AddDate !== '-') ? (h.AddTime ? `${h.AddDate}<br><span class="text-muted" style="font-size: 9.5px;">${h.AddTime}</span>` : h.AddDate) : '-';
            const updatedDateFormatted = (h.EditDate && h.EditDate !== '-') ? (h.EditTime ? `${h.EditDate}<br><span class="text-muted" style="font-size: 9.5px;">${h.EditTime}</span>` : h.EditDate) : '-';

            const safeTitle = (h.Title || '').replace(/"/g, '&quot;');
            const row = $(`<tr style="cursor: pointer;">
                <td style="width: 34px; min-width: 34px; text-align: center; vertical-align: middle;">
                    <input type="checkbox" class="chk-topic-row" 
                           data-empno="${rowEmpNo}" 
                           data-title="${safeTitle}" 
                           data-tdate="${h.TDate || ''}" 
                           data-topicno="${h.TopicNo || ''}" 
                           data-status="${h.Status || ''}"
                           style="cursor: pointer; width: 14px; height: 14px;">
                </td>
                <td style="width: 30px; min-width: 28px; text-align: center; font-weight: 700; padding: 4px 2px;">${idx + 1}</td>
                <td style="width: 76px; min-width: 72px; text-align: center; white-space: nowrap; font-size: 11px;">${h.TDate || '-'}</td>
                <td class="font-weight-bold text-primary font-monospace" style="width: 52px; min-width: 48px; max-width: 54px; text-align: center; white-space: nowrap; padding: 3px 2px;">${rowEmpNo}</td>
                <td title="${rowEmpName}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 120px; max-width: 180px;">${rowEmpName}</td>
                <td class="font-weight-bold text-secondary font-monospace" style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">${h.TopicNo || '-'}</td>
                <td title="${h.Title || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 160px; max-width: 260px;">${h.Title || '-'}</td>
                <td style="width: 82px; min-width: 72px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.SOPNo || '-'}</td>
                <td title="${h.Trainer || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 125px; max-width: 210px;">${formatTrainerDisplay(h.Trainer)}</td>
                <td title="${h.Venue || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25; text-align: left; min-width: 85px; max-width: 130px;">${h.Venue || '-'}</td>
                <td style="width: 76px; min-width: 70px; text-align: center; white-space: nowrap;">${renderStatusBadge(h.Status)}</td>
                <td style="width: 65px; min-width: 58px; text-align: center; white-space: nowrap;">${h.Category || '-'}</td>
                <td style="width: 40px; min-width: 34px; text-align: center; white-space: nowrap;">${h.NOD !== undefined && h.NOD !== null ? h.NOD : '1.0'}</td>
                <td style="width: 70px; min-width: 62px; text-align: right; white-space: nowrap; font-family: monospace;">${formatCostDisplay(h.Cost)}</td>
                <td style="width: 55px; min-width: 48px; text-align: center; white-space: nowrap;">${h.Period !== undefined && h.Period !== null ? h.Period : '-'}</td>
                <td style="width: 75px; min-width: 68px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.TEE_Status || '-'}</td>
                <td style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.AddUser || '-'}</td>
                <td style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap; font-size: 10px; line-height: 1.15;">${createdDateFormatted}</td>
                <td style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap; font-size: 10.5px;">${h.EditUser || '-'}</td>
                <td style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap; font-size: 10px; line-height: 1.15;">${updatedDateFormatted}</td>
            </tr>`);

            // Checkbox click stops row event propagation
            row.find('input.chk-topic-row').on('click', function(e) {
                e.stopPropagation();
                updateCheckedCount();
            });

            // Click or double click to edit & load into form for single update
            const selectAndLoadEmpRow = function() {
                const $thisRow = row;
                window._lastDoubleClickedRow = { $row: $thisRow, record: h };

                // Highlight clicked row in topic history table
                $('#tbl-topic-history tbody tr').removeClass('table-active');
                $thisRow.addClass('table-active');

                // 1. Autofill staff details AND automatically load "update training by empno" (switching tab)
                if (h.EmpNo && h.EmpNo !== '-') {
                    $('#cboEmpNo').val(h.EmpNo);
                    loadEmployeeDetails(h.EmpNo, true);
                }
                
                // 2. Load record details into the session form
                loadRecordToForm(h, h.EmpNo, h.EmpName || '');
                updateCheckedCount();
            };

            row.find('td:not(:first-child)').on('click', selectAndLoadEmpRow);
            row.on('dblclick', selectAndLoadEmpRow);

            tbody.append(row);
        });

        $('#chk-select-all-topic').prop('checked', false).prop('indeterminate', false);
        updateCheckedCount();
    }

    let allMasterTopics = [];
    let activeFilteredTopics = [];
    let dynamicFilterTimer = null;

    // Render Topic Rows (Adapts for OJT No | Training Title OR Date | Skill Title)
    function renderTopicRows(topicsList) {
        const tbody = $('#tbl-topic-search-results tbody');
        tbody.empty();
        const list = topicsList || [];
        const isSkill = ($('#cboTypeQuery').val() || $('#cboType').val() || '').toUpperCase() === 'SKILL';
        $('#topic-count-badge').text(`${list.length} ${isSkill ? 'SKILLS' : 'TOPICS'}`);

        if (list.length === 0) {
            tbody.append(`<tr><td colspan="3" class="text-center text-muted py-3">NO ${isSkill ? 'SKILL' : 'TOPIC'} RECORDS FOUND</td></tr>`);
            return;
        }

        const fragment = document.createDocumentFragment();
        list.forEach((t, idx) => {
            const tr = document.createElement('tr');
            tr.style.cursor = 'pointer';

            if (t.isSkill) {
                const totalBadge = `<span class="badge badge-info ml-1" style="font-size: 8.5px; font-weight: 700;">${t.TotalParticipants} STAFF</span>`;
                const attendBadge = t.AttendCount > 0 ? `<span class="badge badge-warning text-dark ml-1" style="font-size: 8.5px; font-weight: 800;"><i class="bi bi-clock mr-1"></i>${t.AttendCount} ATTEND</span>` : '';
                tr.setAttribute('data-title', t.Title || '');
                tr.setAttribute('data-tdate', t.TDate || '');
                tr.innerHTML = `
                    <td style="width: 40px; text-align: center; font-weight: 700;">${idx + 1}</td>
                    <td style="width: 95px; text-align: center;" class="font-monospace text-primary font-weight-bold">${t.TDate || '-'}</td>
                    <td title="${t.Title || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25;">
                        <span class="font-weight-600 text-dark">${t.Title || '-'}</span>
                        <div class="mt-1">${totalBadge}${attendBadge}</div>
                    </td>
                `;

                tr.addEventListener('click', function() {
                    loadSkillSessionDetails(t.Title, t.TDate);
                    $('#tbl-topic-search-results tr').removeClass('table-active');
                    $(tr).addClass('table-active');
                });
            } else {
                const displayTopicNo = t.TopicNo || t.OJTNo || '-';
                tr.setAttribute('data-topic-no', displayTopicNo);
                tr.setAttribute('data-ojt-no', displayTopicNo);

                tr.innerHTML = `
                    <td style="width: 45px; text-align: center; font-weight: 700;">${idx + 1}</td>
                    <td style="width: 140px; text-align: center;" class="font-weight-bold text-primary font-monospace">${displayTopicNo}</td>
                    <td title="${t.Topic || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25;">${t.Topic || '-'}</td>
                `;

                tr.addEventListener('click', function() {
                    loadTopicDetails(displayTopicNo, displayTopicNo);
                    $('#tbl-topic-search-results tr').removeClass('table-active');
                    $(tr).addClass('table-active');
                    $('#topicSearchModal').modal('hide');
                });
            }

            fragment.appendChild(tr);
        });

        tbody[0].appendChild(fragment);
        
        // Update modal container table with active topics if OJT
        if (!isSkill) {
            renderModalTopicRows(activeFilteredTopics);
        }
    }

    // Load Skill Session Details & Participants from HR_0020
    function loadSkillSessionDetails(title, tdate) {
        if (!title) return;
        window.startProcessing('LOADING SKILL SESSION', 'Fetching skill training participants...');

        $.ajax({
            url: '{{ route("hr.hg02.skill_session") }}',
            type: 'GET',
            data: { title: title, tdate: tdate },
            success: function(res) {
                window.stopProcessing();
                if (res.success && res.session) {
                    const s = res.session;
                    $('#cboType').val('SKILL');
                    $('#txtOJTNo').val('').prop('disabled', true).addClass('bg-light').attr('placeholder', '-');
                    $('#btnOpenTopicSearch').prop('disabled', true);
                    $('#txtSessionOJTNo').val('-');
                    $('#badge-topic-number').text('SKILL');
                    $('#txtSOPNo').val('');
                    $('#txtTitle').val(s.Title || '');
                    $('#txtTDate').val(s.TDate || '');
                    $('#txtVenue').val(s.Venue && s.Venue !== '-' ? s.Venue : '');
                    $('#txtNOD').val(s.NOD || '1.0');
                    $('#txtCost').val(s.Cost || '0.00');
                    $('#txtPeriod').val((s.Period && parseInt(s.Period) > 0) ? s.Period : 6);
                    window._lastActiveTopicNo = 'SKILL';
                    window._lastActiveTitle = title;
                    window._lastActiveDate = tdate || '';

                    // Keep left topic listing container active and clickable for subsequent selections
                    $('#topic-scroll-container').css({ 'opacity': '1', 'pointer-events': 'auto' });
                    $('#search-topic-query').prop('disabled', false);

                    // Set Trainer
                    let catVal = s.Category || 'Internal';
                    if (/in-house/i.test(catVal)) catVal = 'IN-HOUSE With EXTERNAL TRAINER';
                    else if (/external/i.test(catVal)) catVal = 'External';
                    $('#cboCategory').val(catVal);
                    if (catVal === 'Internal') {
                        let trainerVal = s.Trainer !== '-' ? s.Trainer : '';
                        if (trainerVal.includes('@')) {
                            let parts = trainerVal.split('@');
                            let tEmp = parts[0];
                            let tName = parts[1];
                            let cbo = $('#cboTrainer');
                            if (cbo.find(`option[value="${tEmp}"]`).length === 0) {
                                cbo.append(`<option value="${tEmp}" data-name="${tName}">${tName}</option>`);
                            }
                            cbo.val(tEmp);
                            $('#txtTrainerEmpNo').val(tEmp);
                            $('#txtTrainer').val(tEmp);
                            $('#txtTrainerName').val(tName);
                        } else {
                            $('#txtTrainerEmpNo').val(trainerVal);
                            $('#txtTrainer').val(trainerVal);
                            $('#txtTrainerName').val(trainerVal);
                        }
                    } else {
                        $('#txtTrainerEmpNo').val('');
                        $('#txtTrainer').val('');
                        $('#txtTrainer1').val(s.Trainer !== '-' ? s.Trainer : '');
                        $('#txtTrainerName').val(s.Trainer !== '-' ? s.Trainer : '');
                    }
                    updateTrainerControls();

                    // Render participants in Attendance List / History
                    currentTopicHistory = res.participants || [];
                    renderTopicHistoryTable(currentTopicHistory);
                    
                    if (activeRecordTab === 'topic') {
                        $('#active-tab-count-badge').text(`${currentTopicHistory.length} RECORDS`);
                    }
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                const err = xhr.responseJSON;
                showHg02Alert(err ? err.message : 'Error loading skill session details.', 'FETCH ERROR', 'danger');
            }
        });
    }

    function createNewSkillEntry() {
        clearForm();
        setTrainingType('SKILL', true);
        $('#tbl-topic-search-results tr').removeClass('table-active');
    }

    const divisionsList = @json($divisions ?? []);
    const departmentsList = @json($departments ?? []);
    const sectionsList = @json($sections ?? []);

    function toggleSearchOption(option) {
        const optText = $('#search-topic-opt-text');
        const browseBtn = $('#btn-topic-opt-browse');

        optText.val('');

        if (option === 'SOPNO') {
            optText.prop('disabled', false)
                   .prop('readonly', false)
                   .addClass('input-pure-yellow')
                   .removeClass('theme-input-readonly')
                   .attr('placeholder', 'TYPE SOP NO (E.G. IO-LVP)...');
            browseBtn.prop('disabled', false)
                     .css({'pointer-events': 'auto', 'opacity': '1', 'cursor': 'pointer'})
                     .attr('title', 'Browse SOP No from mssql.IN_0150F');
        } else {
            // TOPIC
            optText.prop('disabled', true)
                   .prop('readonly', true)
                   .removeClass('input-pure-yellow')
                   .addClass('theme-input-readonly')
                   .attr('placeholder', 'Disabled for TOPIC');
            browseBtn.prop('disabled', true)
                     .css({'pointer-events': 'none', 'opacity': '0.5', 'cursor': 'not-allowed'})
                     .attr('title', 'Disabled for TOPIC');
        }
    }

    function handleOptionBrowseClick() {
        const option = $('#search-topic-option').val();
        if (option === 'SOPNO') {
            openSopSearch();
        }
    }

    let sopTextTimer = null;
    $(document).on('input', '#search-topic-opt-text', function() {
        clearTimeout(sopTextTimer);
        sopTextTimer = setTimeout(() => {
            performTopicSearch();
        }, 350);
    });

    // Search Topics AJAX (Click REFRESH or Enter)
    function performTopicSearch() {
        const category = $('#search-topic-option').val() || 'TOPIC';
        const trainingType = ($('#cboTypeQuery').val() || $('#cboType').val() || 'OJT').toUpperCase();
        let optionVal = '';
        if (category === 'DIVISION' || category === 'DEPARTMENT' || category === 'SECTION') {
            optionVal = $('#search-topic-opt-select').val() || '';
        } else if (category === 'SOPNO') {
            optionVal = $('#search-topic-opt-text').val() || '';
        }
        const query = ($('#search-topic-query').val() || '').trim();

        window.startProcessing('SEARCHING RECORDS', trainingType === 'SKILL' ? 'Loading pending skill training sessions (ATTEND)...' : 'Querying topic directory...');

        $.ajax({
            url: '{{ route("hr.hg02.search_topics") }}',
            type: 'GET',
            data: {
                category: category,
                option_val: optionVal,
                query: query,
                training_type: trainingType
            },
            success: function(res) {
                window.stopProcessing();
                if (res.success) {
                    allMasterTopics = res.topics || [];
                    activeFilteredTopics = allMasterTopics;
                    renderTopicRows(activeFilteredTopics);

                    // Ensure topic listing remains enabled and interactive for the next process
                    if (trainingType === 'SKILL') {
                        if (allMasterTopics.length > 0) {
                            $('#topic-scroll-container').css({ 'opacity': '1', 'pointer-events': 'auto' });
                            $('#search-topic-query').prop('disabled', false).attr('placeholder', 'FILTER PENDING SKILL SESSIONS...');
                            $('#topic-count-badge').text(`${allMasterTopics.length} SKILLS`).removeClass('badge-warning').addClass('badge-secondary');
                        } else {
                            $('#topic-scroll-container').css({ 'opacity': '0.7', 'pointer-events': 'auto' });
                            $('#search-topic-query').prop('disabled', true).val('').attr('placeholder', 'NO PENDING SKILL SESSIONS (ATTEND)');
                            $('#topic-count-badge').text('0 SKILLS').removeClass('badge-warning').addClass('badge-secondary');
                        }
                    } else {
                        $('#topic-scroll-container').css({ 'opacity': '1', 'pointer-events': 'auto' });
                    }
                }
            },
            error: function(xhr, status, error) {
                window.stopProcessing();
                let msg = 'Error searching records.';
                if (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) {
                    msg = xhr.responseJSON.message || xhr.responseJSON.error;
                } else if (xhr.statusText) {
                    msg = `${xhr.statusText} (${xhr.status})`;
                }
                console.error('Error searching records:', xhr);
                showHg02Alert(msg, 'SEARCH ERROR', 'danger');
            }
        });
    }

    // Dynamic Auto-Filter while typing (Topic Title or OJT No / Topic No / Date)
    function dynamicTopicFilter(val) {
        const query = (val || '').toLowerCase().trim();

        // 1. Instant client-side filter against loaded topics (<1ms)
        if (allMasterTopics && allMasterTopics.length > 0) {
            if (!query) {
                activeFilteredTopics = allMasterTopics;
            } else {
                activeFilteredTopics = allMasterTopics.filter(t => {
                    const topic = (t.Topic || t.Title || '').toLowerCase();
                    const topicNo = (t.TopicNo || t.OJTNo || '').toLowerCase();
                    const tDate = (t.TDate || '').toLowerCase();
                    return topic.includes(query) || topicNo.includes(query) || tDate.includes(query);
                });
            }
            renderTopicRows(activeFilteredTopics);
        }

        // 2. Debounced dynamic backend search if user types 2+ characters
        clearTimeout(dynamicFilterTimer);
        if (query.length >= 2) {
            dynamicFilterTimer = setTimeout(() => {
                const trainingType = ($('#cboTypeQuery').val() || $('#cboType').val() || 'OJT').toUpperCase();
                $.ajax({
                    url: '{{ route("hr.hg02.search_topics") }}',
                    type: 'GET',
                    data: { query: query, training_type: trainingType },
                    success: function(res) {
                        if (res.success && res.topics && res.topics.length > 0) {
                            // Merge retrieved topics with allMasterTopics without duplicates
                            const map = new Map();
                            [...res.topics, ...allMasterTopics].forEach(item => {
                                const key = (item.TopicNo || item.OJTNo || '');
                                if (!map.has(key)) map.set(key, item);
                            });
                            allMasterTopics = Array.from(map.values());

                            // Apply current typed query
                            const currentInput = ($('#search-topic-query').val() || '').toLowerCase().trim();
                            activeFilteredTopics = allMasterTopics.filter(t => {
                                const topic = (t.Topic || '').toLowerCase();
                                const topicNo = (t.TopicNo || t.OJTNo || '').toLowerCase();
                                return topic.includes(currentInput) || topicNo.includes(currentInput);
                            });
                            renderTopicRows(activeFilteredTopics);
                        }
                    }
                });
            }, 250);
        }
    }

    // Topic Filters Reset Routine
    function resetTopicFilters() {
        $('#search-topic-query').val('');
        if (allMasterTopics && allMasterTopics.length > 0) {
            activeFilteredTopics = allMasterTopics;
            renderTopicRows(activeFilteredTopics);
        } else {
            performTopicSearch();
        }
    }

    // Modal Search Employee Trigger (Dynamic Real-Time Search)
    let modalEmpSearchTimer = null;

    function performModalEmployeeSearch() {
        const q = ($('#modal-employee-query').val() || '').trim();
        const tbody = $('#tbl-modal-employee-results tbody');
        const badge = $('#modal-emp-count-badge');

        if (!q) {
            tbody.html('<tr><td colspan="3" class="text-center text-muted font-italic py-4" style="font-size: 11px;"><i class="bi bi-keyboard mr-1"></i> TYPE EMP NO OR NAME TO SEARCH...</td></tr>');
            badge.hide().text('');
            return;
        }

        tbody.html('<tr><td colspan="3" class="text-center text-primary py-4" style="font-size: 11px;"><i class="bi bi-arrow-repeat mr-2 spin"></i>Searching active employees...</td></tr>');

        $.ajax({
            url: '{{ route("employee.search") }}',
            type: 'GET',
            data: { q: q },
            success: function(res) {
                tbody.empty();
                if (!res || res.length === 0) {
                    tbody.html('<tr><td colspan="3" class="text-center text-muted font-italic py-4" style="font-size: 11px;"><i class="bi bi-person-x mr-1"></i> NO MATCHING ACTIVE EMPLOYEES FOUND</td></tr>');
                    badge.show().text('0 found');
                    return;
                }

                badge.show().text(`${res.length} found`);

                res.forEach(emp => {
                    const empNo = emp.EmpNo || emp.empno || '';
                    const empName = emp.EmpName || emp.empname || '';
                    const dept = emp.Dept || emp.dept || '';
                    const post = emp.Post || emp.position || '';
                    const deptInfo = [dept, post].filter(Boolean).join(' - ') || '-';

                    const row = $(`<tr class="modal-emp-pick-row" style="cursor: pointer;" title="Click to select ${empName}">
                        <td class="font-weight-bold font-monospace text-primary" style="font-size: 11px; padding: 7px 10px;">${empNo}</td>
                        <td style="font-size: 11px; font-weight: 600; padding: 7px 10px; color: #0f172a;">${empName}</td>
                        <td style="font-size: 10.5px; color: #475569; padding: 7px 10px;">${deptInfo}</td>
                    </tr>`);

                    row.on('click', function() {
                        $('#cboEmpNo').val(empNo);
                        loadEmployeeDetails(empNo, true);
                        $('#employeeSearchModal').modal('hide');
                    });

                    tbody.append(row);
                });
            },
            error: function() {
                tbody.html('<tr><td colspan="3" class="text-center text-danger py-4" style="font-size: 11px;"><i class="bi bi-exclamation-triangle mr-1"></i> Failed to query employee records.</td></tr>');
                badge.hide();
            }
        });
    }

    // Dynamic typing input event for Modal Employee Search
    $('#modal-employee-query').on('input', function() {
        clearTimeout(modalEmpSearchTimer);
        const val = ($(this).val() || '').trim();
        if (val.length === 0) {
            $('#tbl-modal-employee-results tbody').html('<tr><td colspan="3" class="text-center text-muted font-italic py-4" style="font-size: 11px;"><i class="bi bi-keyboard mr-1"></i> TYPE EMP NO OR NAME TO SEARCH...</td></tr>');
            $('#modal-emp-count-badge').hide().text('');
            return;
        }
        modalEmpSearchTimer = setTimeout(() => {
            performModalEmployeeSearch();
        }, 180);
    });

    // Enter key triggers immediate search
    $('#modal-employee-query').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(modalEmpSearchTimer);
            performModalEmployeeSearch();
        }
    });

    // Clear button event
    $('#btn-clear-modal-emp').on('click', function() {
        $('#modal-employee-query').val('').focus();
        $('#tbl-modal-employee-results tbody').html('<tr><td colspan="3" class="text-center text-muted font-italic py-4" style="font-size: 11px;"><i class="bi bi-keyboard mr-1"></i> TYPE EMP NO OR NAME TO SEARCH...</td></tr>');
        $('#modal-emp-count-badge').hide().text('');
    });

    // Open Search Modals
    function openEmployeeSearch() {
        const existingVal = ($('#cboEmpNo').val() || '').trim();
        $('#modal-employee-query').val(existingVal);
        if (existingVal) {
            performModalEmployeeSearch();
        } else {
            $('#tbl-modal-employee-results tbody').html('<tr><td colspan="3" class="text-center text-muted font-italic py-4" style="font-size: 11px;"><i class="bi bi-keyboard mr-1"></i> TYPE EMP NO OR NAME TO SEARCH...</td></tr>');
            $('#modal-emp-count-badge').hide().text('');
        }
        $('#employeeSearchModal').modal('show');
    }

    // Auto-focus search input when employee modal is shown
    $('#employeeSearchModal').on('shown.bs.modal', function () {
        $('#modal-employee-query').focus().select();
    });

    // Auto-focus and initialize Topic Search Modal
    $('#topicSearchModal').on('shown.bs.modal', function () {
        $('#modal-topic-search-input').focus().select();
        modalTopicDynamicFilter($('#modal-topic-search-input').val());
    });

    function openTopicSearch() {
        if ($('#cboType').val() === 'SKILL') {
            showHg02Alert('Skill mode is active. Training title is typed directly in the form (free-text entry). To browse the catalog, switch Training Type to OJT.', 'SKILL MODE ACTIVE', 'info');
            return;
        }

        // Sync query from main search bar if any
        const currentQuery = ($('#search-topic-query').val() || '').trim();
        $('#modal-topic-search-input').val(currentQuery);

        $('#topicSearchModal').modal('show');
    }

    function renderModalTopicRows(topicsList) {
        const tbody = $('#modal-tbl-topic-results tbody');
        tbody.empty();
        const list = topicsList || [];
        $('#modal-topic-count-badge').text(`${list.length} TOPICS`);

        if (list.length === 0) {
            tbody.append('<tr><td colspan="4" class="text-center text-muted py-3">NO MATCHING TOPICS FOUND</td></tr>');
            return;
        }

        const fragment = document.createDocumentFragment();
        list.forEach((t, idx) => {
            const displayTopicNo = t.TopicNo || t.OJTNo || '-';
            const tr = document.createElement('tr');
            tr.style.cursor = 'pointer';
            tr.setAttribute('data-topic-no', displayTopicNo);

            tr.innerHTML = `
                <td style="width: 45px; text-align: center; font-weight: 700;">${idx + 1}</td>
                <td style="width: 120px; text-align: center;" class="font-weight-bold text-primary font-monospace">${displayTopicNo}</td>
                <td title="${t.Topic || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25;">${t.Topic || '-'}</td>
                <td style="width: 80px; text-align: center;">
                    <button type="button" class="btn btn-sm btn-primary py-0 px-2 font-weight-bold" style="font-size: 11px; height: 22px;">Select</button>
                </td>
            `;

            tr.addEventListener('click', function() {
                selectTopicFromLookup(displayTopicNo, t.Topic || '');
            });

            fragment.appendChild(tr);
        });

        tbody[0].appendChild(fragment);
    }

    let modalTopicFilterTimer = null;
    function modalTopicDynamicFilter(val) {
        const query = (val || '').toLowerCase().trim();

        // 1. Instant client-side filter (<1ms)
        if (allMasterTopics && allMasterTopics.length > 0) {
            let filtered;
            if (!query) {
                filtered = allMasterTopics;
            } else {
                filtered = allMasterTopics.filter(t => {
                    const topic = (t.Topic || '').toLowerCase();
                    const topicNo = (t.TopicNo || t.OJTNo || '').toLowerCase();
                    return topic.includes(query) || topicNo.includes(query);
                });
            }
            renderModalTopicRows(filtered);
        }

        // 2. Debounced backend search if query length >= 2
        clearTimeout(modalTopicFilterTimer);
        if (query.length >= 2) {
            modalTopicFilterTimer = setTimeout(() => {
                const category = $('#search-topic-option').val() || 'TOPIC';
                let optionVal = '';
                if (category === 'SOPNO') {
                    optionVal = $('#search-topic-opt-text').val() || '';
                }
                $.ajax({
                    url: '{{ route("hr.hg02.search_topics") }}',
                    type: 'GET',
                    data: {
                        category: category,
                        option_val: optionVal,
                        query: query
                    },
                    success: function(res) {
                        if (res.success && res.topics && res.topics.length > 0) {
                            const map = new Map();
                            [...res.topics, ...allMasterTopics].forEach(item => {
                                const key = (item.TopicNo || item.OJTNo || '');
                                if (!map.has(key)) map.set(key, item);
                            });
                            allMasterTopics = Array.from(map.values());

                            const currentInput = ($('#modal-topic-search-input').val() || '').toLowerCase().trim();
                            const activeFiltered = allMasterTopics.filter(t => {
                                const topic = (t.Topic || '').toLowerCase();
                                const topicNo = (t.TopicNo || t.OJTNo || '').toLowerCase();
                                return topic.includes(currentInput) || topicNo.includes(currentInput);
                            });
                            renderModalTopicRows(activeFiltered);
                        }
                    }
                });
            }, 200);
        }
    }

    function selectTopicFromLookup(topicNo, topicTitle) {
        if (!topicNo || topicNo === '-') return;
        $('#search-topic-opt-text').val(`${topicNo} - ${topicTitle}`);
        loadTopicDetails(topicNo, topicNo);

        // Highlight matching row in left panel
        $('#tbl-topic-search-results tr').removeClass('table-active');
        $(`#tbl-topic-search-results tr[data-topic-no="${topicNo}"]`).addClass('table-active');

        $('#topicSearchModal').modal('hide');
    }

    // ═══════════════════════════════════════════════════════════════════════
    // SOP NO LOOKUP MODAL (mssql.IN_0150F)
    // ═══════════════════════════════════════════════════════════════════════
    let allMasterSops = [];
    let modalSopFilterTimer = null;

    function openSopSearch() {
        if ($('#cboType').val() === 'SKILL') {
            showHg02Alert('Skill mode is active. SOP lookup is available in OJT mode.', 'SKILL MODE ACTIVE', 'info');
            return;
        }

        const currentSop = ($('#search-topic-opt-text').val() || '').trim();
        $('#modal-sop-search-input').val(currentSop);
        $('#sopSearchModal').modal('show');
    }

    $('#sopSearchModal').on('shown.bs.modal', function () {
        $('#modal-sop-search-input').focus().select();
        loadSopModalData($('#modal-sop-search-input').val());
    });

    function loadSopModalData(query) {
        const tbody = $('#modal-tbl-sop-results tbody');
        tbody.html('<tr><td colspan="5" class="text-center text-primary py-4"><i class="bi bi-arrow-repeat spin mr-2"></i>Loading SOP directory from mssql.IN_0150F...</td></tr>');

        $.ajax({
            url: '{{ route("hr.hg02.search_sops") }}',
            type: 'GET',
            data: { query: (query || '').trim() },
            success: function(res) {
                if (res.success && res.sops) {
                    allMasterSops = res.sops;
                    renderModalSopRows(allMasterSops);
                } else {
                    tbody.html('<tr><td colspan="5" class="text-center text-muted py-3">NO SOP RECORDS FOUND</td></tr>');
                    $('#modal-sop-count-badge').text('0 SOPS');
                }
            },
            error: function() {
                tbody.html('<tr><td colspan="5" class="text-center text-danger py-3">ERROR LOADING SOPS FROM IN_0150F</td></tr>');
            }
        });
    }

    function modalSopDynamicFilter(val) {
        clearTimeout(modalSopFilterTimer);
        const q = (val || '').toLowerCase().trim();

        // 1. Instant client-side filter
        if (allMasterSops && allMasterSops.length > 0) {
            const filtered = allMasterSops.filter(s => {
                const sop = (s.SOPNo || '').toLowerCase();
                const topicNo = (s.TopicNo || '').toLowerCase();
                const topic = (s.Topic || '').toLowerCase();
                return sop.includes(q) || topicNo.includes(q) || topic.includes(q);
            });
            renderModalSopRows(filtered);
        }

        // 2. Debounced backend search
        if (q.length >= 2) {
            modalSopFilterTimer = setTimeout(() => {
                $.ajax({
                    url: '{{ route("hr.hg02.search_sops") }}',
                    type: 'GET',
                    data: { query: q },
                    success: function(res) {
                        if (res.success && res.sops) {
                            allMasterSops = res.sops;
                            renderModalSopRows(allMasterSops);
                        }
                    }
                });
            }, 250);
        }
    }

    function renderModalSopRows(sopsList) {
        const tbody = $('#modal-tbl-sop-results tbody');
        tbody.empty();
        const list = sopsList || [];
        $('#modal-sop-count-badge').text(`${list.length} SOPS`);

        if (list.length === 0) {
            tbody.append('<tr><td colspan="5" class="text-center text-muted py-3">NO MATCHING SOPS FOUND</td></tr>');
            return;
        }

        const fragment = document.createDocumentFragment();
        list.forEach((s, idx) => {
            const tr = document.createElement('tr');
            tr.style.cursor = 'pointer';
            tr.setAttribute('data-sop-no', s.SOPNo || '');
            tr.setAttribute('data-topic-no', s.TopicNo || '');

            tr.innerHTML = `
                <td style="width: 45px; text-align: center; font-weight: 700;">${idx + 1}</td>
                <td style="width: 170px; text-align: center;" class="font-weight-bold text-primary font-monospace">${s.SOPNo || '-'}</td>
                <td style="width: 110px; text-align: center;" class="font-weight-bold text-secondary font-monospace">${s.TopicNo || '-'}</td>
                <td title="${s.Topic || ''}" style="white-space: normal; word-break: break-word; line-height: 1.25;">${s.Topic || '-'}</td>
                <td style="width: 80px; text-align: center;">
                    <button type="button" class="btn btn-sm btn-primary py-0 px-2 font-weight-bold" style="font-size: 11px; height: 22px;">Select</button>
                </td>
            `;

            tr.addEventListener('click', function() {
                selectSopFromModal(s.SOPNo, s.TopicNo, s.Topic);
            });

            fragment.appendChild(tr);
        });

        tbody[0].appendChild(fragment);
    }

    function selectSopFromModal(sopNo, topicNo, topicTitle) {
        $('#search-topic-opt-text').val(sopNo);
        $('#sopSearchModal').modal('hide');

        // Query topics matching this SOP No
        performTopicSearch();

        // Also load topic details into the form if TopicNo present
        if (topicNo) {
            loadTopicDetails(topicNo, topicNo);
            $('#txtSOPNo').val(sopNo);
        }
    }

    function openOjtSearch() {
        if ($('#cboType').val() === 'SKILL') {
            showHg02Alert('Skill mode is active. To search OJT topics, switch Training Type to OJT.', 'SKILL MODE ACTIVE', 'info');
            return;
        }
        $('#search-topic-query').focus();
        openTopicSearch();
    }

    // Helper to format date strings to YYYY-MM-DD for <input type="date"> without UTC timezone shift
    function formatToDateInput(dateStr) {
        if (!dateStr || dateStr === '-') return '';
        const s = String(dateStr).trim();
        // 1. If already in YYYY-MM-DD
        if (/^\d{4}-\d{2}-\d{2}/.test(s)) {
            return s.substring(0, 10);
        }
        // 2. Format DD-Mon-YYYY (e.g. 11-Nov-2026 or 11-NOV-2026)
        const dMonY = s.match(/^(\d{1,2})[-/ ]([A-Za-z]{3})[-/ ](\d{4})/);
        if (dMonY) {
            const day = dMonY[1].padStart(2, '0');
            const months = {
                jan: '01', feb: '02', mar: '03', apr: '04', may: '05', jun: '06',
                jul: '07', aug: '08', sep: '09', oct: '10', nov: '11', dec: '12'
            };
            const mKey = dMonY[2].toLowerCase();
            const month = months[mKey] || '01';
            const year = dMonY[3];
            return `${year}-${month}-${day}`;
        }
        // 3. Format DD-MM-YYYY or DD/MM/YYYY
        const dmy = s.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})/);
        if (dmy) {
            return `${dmy[3]}-${dmy[2].padStart(2, '0')}-${dmy[1].padStart(2, '0')}`;
        }
        // 4. Safe local browser getters (never toISOString to avoid UTC offset shift!)
        const d = new Date(s);
        if (!isNaN(d.getTime())) {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        }
        return '';
    }

    function getTodayDateInput() {
        const d = new Date();
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    // Load active record details to form for edit/delete
    function loadRecordToForm(h, empNo, empName) {
        window._loadedRecordBackup = JSON.parse(JSON.stringify(h));

        // Parse and set date without timezone shift
        const dateVal = h.RawDate || formatToDateInput(h.TDate);
        $('#txtTDate').val(dateVal);
        $('#txtOrigTDate').val(dateVal);
        
        const activeTopic = (h.TopicNo && h.TopicNo !== '-') ? h.TopicNo.trim() : '';
        const loadedTitle = h.Title !== '-' ? h.Title : '';

        window._lastActiveTopicNo = activeTopic;
        window._lastActiveTitle = loadedTitle;
        window._lastActiveDate = dateVal;
        window._lastActiveEmpNo = empNo || h.EmpNo || '';
        if (activeTopic) {
            setTrainingType('OJT', false);
            $('#txtOJTNo').val(activeTopic);
            $('#badge-topic-number').text(activeTopic);
            // Fetch parent OJT number
            $.get('{{ url("/hr/hg02/topic") }}/' + encodeURIComponent(activeTopic), function(res) {
                if (res.success && res.topic) {
                    const ojtCode = res.topic.OJTCodeNo || '-';
                    $('#txtSessionOJTNo').val(ojtCode);
                }
            });
        } else {
            // SKILL mode: free text title record
            setTrainingType('SKILL', false);
            $('#txtOJTNo').val('');
            $('#txtSessionOJTNo').val('-');
            $('#badge-topic-number').text('-');
        }
        
        $('#txtTitle').val(loadedTitle);
        $('#txtOrigTitle').val(loadedTitle);
        $('#txtSOPNo').val(h.SOPNo !== '-' ? h.SOPNo : '');
        $('#txtCost').val(h.Cost || '0.00');
        $('#txtPeriod').val((h.Period && parseInt(h.Period) > 0) ? h.Period : 6);
        $('#txtNOD').val(h.NOD || '1.0');
        $('#txtVenue').val(h.Venue !== '-' ? h.Venue : '');
        setAssessmentMethodsFromRecord(h);
        // Set status from loaded record or default to COMPETENCE
        const recStatus = (h.Status && h.Status !== '-') ? String(h.Status).trim().toUpperCase() : 'COMPETENCE';
        let matchedStatus = 'COMPETENCE';
        if (recStatus.includes('OBSERV')) matchedStatus = 'OBSERVATION';
        else if (recStatus.includes('TRAIN')) matchedStatus = 'RE-TRAINING';
        else if (recStatus.includes('COMPET')) matchedStatus = 'COMPETENCE';
        else matchedStatus = 'COMPETENCE';

        $('#cboStatus').val(matchedStatus);
        handleStatusChange(matchedStatus);

        let catToSelect = 'Internal';
        if (h.Category && h.Category !== '-') {
            const rawCat = String(h.Category).trim();
            if (/in-house/i.test(rawCat)) {
                catToSelect = 'IN-HOUSE With EXTERNAL TRAINER';
            } else if (/external/i.test(rawCat)) {
                catToSelect = 'External';
            } else {
                catToSelect = rawCat;
            }
        }
        $('#cboCategory').val(catToSelect);
        if (catToSelect === 'Internal') {
            let trainerVal = h.Trainer !== '-' ? h.Trainer : '';
            if (trainerVal.includes('@')) {
                let parts = trainerVal.split('@');
                let tEmp = parts[0];
                let tName = parts[1];
                let cbo = $('#cboTrainer');
                if (cbo.find(`option[value="${tEmp}"]`).length === 0) {
                    cbo.append(`<option value="${tEmp}" data-name="${tName}">${tName}</option>`);
                }
                cbo.val(tEmp);
                $('#txtTrainerEmpNo').val(tEmp);
                $('#txtTrainer').val(tEmp);
                $('#txtTrainerName').val(tName);
            } else {
                $('#txtTrainerEmpNo').val(trainerVal);
                $('#txtTrainer').val(trainerVal);
                $('#txtTrainerName').val(trainerVal);
            }
        } else {
            let extTrainer = h.Trainer !== '-' ? h.Trainer : '';
            $('#txtTrainerEmpNo').val('');
            $('#txtTrainer').val('');
            $('#txtTrainer1').val(extTrainer);
            $('#txtTrainerName').val(extTrainer);
        }
        updateTrainerControls();

        // Switch to NORMAL MODE with loaded record
        setHg02FormMode('NORMAL', true);
    }

    function triggerEditMode() {
        if (!$('#txtTitle').val()) {
            showHg02Alert('Please select a training session from the list first to edit.', 'SELECTION REQUIRED', 'warning');
            return;
        }
        setHg02FormMode('EDIT', true);
    }

    function confirmUpdateRecord() {
        if ($('#form-mode').val() !== 'EDIT') {
            return;
        }

        if (!$('#txtTitle').val()) {
            showHg02Alert('Please specify a training title!', 'VALIDATION ERROR', 'warning');
            return;
        }
        if (!$('#txtVenue').val()) {
            showHg02Alert('Please specify the training venue!', 'VALIDATION ERROR', 'warning');
            return;
        }

        executeUpdateAction('BYPASS');
    }

    function executeUpdateAction(password) {
        const savedEmpNo = $('#cboEmpNo').val();
        const savedTopicNo = $('#txtOJTNo').val();
        const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';

        window.startProcessing('UPDATING RECORD', 'Saving changes to database systems...');

        let formData = {
            _token: '{{ csrf_token() }}',
            EmpNo: savedEmpNo,
            Title: $('#txtTitle').val(),
            TDate: $('#txtTDate').val(),
            Type: $('#cboType').val(),
            TopicNo: savedTopicNo,
            SOPNo: $('#txtSOPNo').val(),
            Cost: $('#txtCost').val(),
            Period: $('#txtPeriod').val(),
            TEE_Status: $('#chk_method_tee').is(':checked') ? 'Yes' : 'No',
            method_nr: $('#chk_method_nr').is(':checked') ? 1 : 0,
            method_prac: $('#chk_method_prac').is(':checked') ? 1 : 0,
            method_paper: $('#chk_method_paper').is(':checked') ? 1 : 0,
            method_tee: $('#chk_method_tee').is(':checked') ? 1 : 0,
            method_ojt: $('#chk_method_ojt').is(':checked') ? 1 : 0,
            Category: $('#cboCategory').val(),
            Status: $('#cboStatus').val() || $('#hiddenStatus').val() || 'COMPETENCE',
            NOD: $('#txtNOD').val(),
            Venue: $('#txtVenue').val(),
            TrainerEmpNo: $('#cboCategory').val() === 'Internal' ? ($('#txtTrainer').val() || $('#txtTrainerEmpNo').val()) : '',
            TrainerName: $('#txtTrainerName').val(),
            TrainerExternal: $('#cboCategory').val() !== 'Internal' ? $('#txtTrainerName').val() : '',
            OrigTitle: $('#txtOrigTitle').val(),
            OrigTDate: $('#txtOrigTDate').val(),
            mode: 'UPDATE',
            esign_password: password || 'BYPASS'
        };

        $.ajax({
            url: '{{ route("hr.hg02.save") }}',
            type: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
            },
            success: function(res) {
                window.stopProcessing();
                if (res.success) {
                    const updatedTitle = $('#txtTitle').val().trim();
                    const updatedDate = $('#txtTDate').val();

                    // Update trackers
                    $('#txtOrigTitle').val(updatedTitle);
                    $('#txtOrigTDate').val(updatedDate);

                    if (window._loadedRecordBackup) {
                        window._loadedRecordBackup.Title = updatedTitle;
                        window._loadedRecordBackup.TDate = updatedDate;
                        window._loadedRecordBackup.Cost = formData.Cost;
                        window._loadedRecordBackup.NOD = formData.NOD;
                        window._loadedRecordBackup.Venue = formData.Venue;
                        window._loadedRecordBackup.Period = formData.Period;
                    }

                    // Refresh history views
                    if (!isSkill && savedTopicNo && savedTopicNo !== '-') {
                        refreshTopicHistory(savedTopicNo);
                    } else if (updatedTitle) {
                        refreshSkillHistory(updatedTitle);
                    }

                    if (savedEmpNo) {
                        refreshEmployeeHistory(savedEmpNo);
                    }

                    // Return to NORMAL MODE per user requirement
                    setHg02FormMode('NORMAL', true);

                    showAutoCloseSuccessToast('Training record updated successfully.');
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                const err = xhr.responseJSON;
                showHg02Alert(err ? err.message : 'Error occurred while updating record.', 'UPDATE ERROR', 'danger');
            }
        });
    }

    // Reset Forms to Default View
    function clearForm() {
        if (window._lastDoubleClickedRow && window._lastDoubleClickedRow.$row) {
            window._lastDoubleClickedRow.$row.stop(true, true).show();
            window._lastDoubleClickedRow = null;
        }
        window._loadedRecordBackup = null;

        setHg02FormMode('NEW', false);

        // 1. Reset Training Type to default 'OJT'
        setTrainingType('OJT', false);

        // 2. Reset Topic Listing (Left Panel) filters and re-query master topics
        $('#search-topic-option').val('TOPIC');
        toggleSearchOption('TOPIC');
        $('#search-topic-opt-text').val('');
        $('#search-topic-query').val('');
        $('#tbl-topic-search-results tr').removeClass('table-active');
        performTopicSearch();

        // 3. Reset Training Session Details Form
        $('#hg02-main-form')[0].reset();
        $('#txtTDate').val(getTodayDateInput());
        $('#txtNOD').val('1.0');
        $('#txtCost').val('0.00');
        $('#txtPeriod').val('6');
        resetAssessmentMethods();
        $('#txtSessionOJTNo').val('-');
        $('#txtOJTNo').val('');
        $('#txtTitle').val('');
        $('#txtSOPNo').val('');
        $('#txtOrigTitle').val('');
        $('#txtOrigTDate').val('');
        $('#badge-topic-number').text('-');
        $('#cboCategory').val('Internal');
        $('#cboTrainer').empty().append('<option value="">SELECT TRAINER...</option>');
        $('#txtTrainerEmpNo').val('');
        $('#txtTrainer').val('');
        $('#txtTrainerName').val('');
        $('#txtTrainer1').val('');
        hideTrainerLiveSearch();
        $('#txtVenue').val('');
        $('#venue-live-search-dropdown').addClass('d-none').hide();
        $('#venue-live-search-list').empty();
        $('#cboStatus').val('COMPETENCE');
        handleStatusChange('COMPETENCE');
        updateTrainerControls();

        // 4. Reset Participants Frame
        clearEmployeePanel();

        // 5. Reset Multi-View Bottom Tabbed Grid (Card 2.3)
        switchRecordTab('topic');
        currentTopicHistory = [];
        renderTopicHistoryTable([]);
        currentEmployeeHistory = [];
        renderEmployeeHistoryTable([]);
        $('#badge-topic-number').text('-');
        $('#badge-staff-number').text('-');
        $('#active-tab-count-badge').text('0 RECORDS');
    }

    // Clear only the participant inputs (leaves table history and session inputs intact)
    function clearParticipantInputsOnly() {
        window._lastLoadedEmpNo = null;
        $('#cboEmpNo').val('');
        $('#txtEmpName').val('');
        $('#txtDivision').val('-');
        $('#txtDepartment').val('-');
        $('#txtSection').val('-');
        $('#txtSubSection').val('-');
        $('#txtUnitCode').val('-');
        $('#txtPosition').val('-');
        $('#txtGrade').val('-');
        $('#txtJDate').val('-');
        $('#txtConfirmDt').val('-');
        $('#txtEStatus').val('-');
        $('#txtResignStatus').val('NO').removeClass('text-danger font-weight-bold');
        $('#txtResignDt').val('-').removeClass('text-danger font-weight-bold');
        $('#emp-live-search-dropdown').addClass('d-none').hide();
        $('#emp-live-search-list').empty();
    }

    function clearEmployeePanel() {
        clearParticipantInputsOnly();
        window._lastLoadedEmpNo = null;
        $('#badge-staff-number').text('-');
        currentEmployeeHistory = [];
        renderEmployeeHistoryTable([]);
    }

    // Dedicated loaders for visual confirmation on save (does NOT overwrite trainer or session details)
    function refreshTopicHistory(topicNo) {
        if (!topicNo || topicNo === '-') return;
        $.ajax({
            url: '{{ url("/hr/hg02/topic") }}/' + encodeURIComponent(topicNo),
            type: 'GET',
            success: function(res) {
                if (res.success && res.topicHistory) {
                    currentTopicHistory = res.topicHistory;
                    renderTopicHistoryTable(currentTopicHistory);
                    $('#badge-topic-number').text(res.topic.TopicNo || topicNo);
                    if (activeRecordTab === 'topic') {
                        $('#active-tab-count-badge').text(`${currentTopicHistory.length} RECORDS`);
                    }
                }
            }
        });
    }

    function refreshSkillHistory(title, tdate) {
        if (!title) return;
        const curDate = tdate || $.trim($('#txtTDate').val()) || '';
        $.ajax({
            url: '{{ route("hr.hg02.skill_session") }}',
            type: 'GET',
            data: { title: title, tdate: curDate },
            success: function(res) {
                if (res.success && (res.participants || res.history)) {
                    currentTopicHistory = res.participants || res.history || [];
                    renderTopicHistoryTable(currentTopicHistory);
                    $('#badge-topic-number').text('SKILL');
                    window._lastActiveTopicNo = 'SKILL';
                    window._lastActiveTitle = title;
                    window._lastActiveDate = tdate || '';
                    if (activeRecordTab === 'topic') {
                        $('#active-tab-count-badge').text(`${currentTopicHistory.length} RECORDS`);
                    }
                }
            }
        });
    }

    function refreshEmployeeHistory(empNo) {
        if (!empNo) return;
        $.ajax({
            url: '{{ url("/hr/hg02/employee") }}/' + encodeURIComponent(empNo),
            type: 'GET',
            success: function(res) {
                if (res.success && res.history) {
                    currentEmployeeHistory = res.history;
                    renderEmployeeHistoryTable(currentEmployeeHistory);
                    $('#badge-staff-number').text(empNo);
                    if (activeRecordTab === 'emp') {
                        $('#active-tab-count-badge').text(`${currentEmployeeHistory.length} RECORDS`);
                    }
                }
            }
        });
    }

    // Save and Delete Confirmations with E-Signatures
    function confirmSave() {
        // Validate inputs
        if (!$('#cboEmpNo').val()) {
            showHg02Alert('Please select an employee!', 'VALIDATION ERROR', 'warning');
            return;
        }
        if (!$('#txtTitle').val()) {
            showHg02Alert('Please specify a training title!', 'VALIDATION ERROR', 'warning');
            return;
        }
        if (!$('#txtVenue').val()) {
            showHg02Alert('Please specify the training venue!', 'VALIDATION ERROR', 'warning');
            return;
        }

        // Direct Save (GAMP 5 re-validation bypassed per user request)
        executeSaveAction('BYPASS');
    }

    // Confirm Delete
    function confirmDelete() {
        // Validate inputs
        if (!$('#cboEmpNo').val()) {
            showHg02Alert('Please select an employee!', 'VALIDATION ERROR', 'warning');
            return;
        }
        if (!$('#txtTitle').val()) {
            showHg02Alert('Please load the record to delete first!', 'VALIDATION ERROR', 'warning');
            return;
        }

        if (confirm('Are you sure you want to delete this training record?')) {
            executeDeleteAction('BYPASS');
        }
    }

    function executeEsignAction() {
        $('#hg02EsignModal').modal('hide');
        if (esignCallback) {
            esignCallback('BYPASS');
        }
    }

    // Backend Save Trigger
    function executeSaveAction(password) {
        const savedEmpNo = $('#cboEmpNo').val();
        const savedTopicNo = $('#txtOJTNo').val();

        window.startProcessing('SAVING RECORD', 'Saving and synchronising with database systems...');

        let formData = {
            _token: '{{ csrf_token() }}',
            EmpNo: savedEmpNo,
            Title: $('#txtTitle').val(),
            TDate: $('#txtTDate').val(),
            Type: $('#cboType').val(),
            TopicNo: savedTopicNo,
            SOPNo: $('#txtSOPNo').val(),
            Cost: $('#txtCost').val(),
            Period: $('#txtPeriod').val(),
            TEE_Status: $('#chk_method_tee').is(':checked') ? 'Yes' : 'No',
            method_nr: $('#chk_method_nr').is(':checked') ? 1 : 0,
            method_prac: $('#chk_method_prac').is(':checked') ? 1 : 0,
            method_paper: $('#chk_method_paper').is(':checked') ? 1 : 0,
            method_tee: $('#chk_method_tee').is(':checked') ? 1 : 0,
            method_ojt: $('#chk_method_ojt').is(':checked') ? 1 : 0,
            Category: $('#cboCategory').val(),
            Status: $('#cboStatus').val() || $('#hiddenStatus').val() || 'COMPETENCE',
            NOD: $('#txtNOD').val(),
            Venue: $('#txtVenue').val(),
            TrainerEmpNo: $('#cboCategory').val() === 'Internal' ? ($('#txtTrainer').val() || $('#txtTrainerEmpNo').val()) : '',
            TrainerName: $('#txtTrainerName').val(),
            TrainerExternal: $('#cboCategory').val() !== 'Internal' ? $('#txtTrainerName').val() : '',
            mode: 'NEW',
            esign_password: password || 'BYPASS'
        };

        $.ajax({
            url: '{{ route("hr.hg02.save") }}',
            type: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
            },
            success: function(res) {
                window.stopProcessing();
                if (res.success) {
                    const currentTitle = $('#txtTitle').val().trim();
                    const isSkill = ($('#cboType').val() || '').toUpperCase() === 'SKILL';

                    // 1. Immediately re-query and show in "updated training by topic" (latest at top)
                    if (!isSkill && savedTopicNo && savedTopicNo !== '-') {
                        refreshTopicHistory(savedTopicNo);
                    } else if (currentTitle) {
                        refreshSkillHistory(currentTitle);
                    }

                    // 2. Immediately re-query that employee number in "updated training by empno" (latest at top)
                    if (savedEmpNo) {
                        refreshEmployeeHistory(savedEmpNo);
                    }

                    // 3. Reset state to NORMAL for next participant
                    setHg02FormMode('NORMAL', false);

                    // 4. Pop up confirmation dialog asking "Add another participant?"
                    $('#prompt-success-message').text('Training Record Saved Successfully!');
                    $('#prompt-sub-message').text(`Participant [${savedEmpNo}] has been saved into this training session.`);
                    $('#modalParticipantSuccessPrompt').modal('show');
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                const err = xhr.responseJSON;
                showHg02Alert(err ? err.message : 'Error occurred while saving record.', 'SAVE ERROR', 'danger');
            }
        });
    }

    // Backend Delete Trigger
    function executeDeleteAction(password) {
        const savedEmpNo = $('#cboEmpNo').val();
        const savedTopicNo = $('#txtOJTNo').val();

        window.startProcessing('DELETING RECORD', 'Removing training record and writing audit trail...');

        let data = {
            _token: '{{ csrf_token() }}',
            EmpNo: savedEmpNo,
            Title: $('#txtTitle').val(),
            TDate: $('#txtTDate').val(),
            esign_password: password || 'BYPASS'
        };

        $.ajax({
            url: '{{ route("hr.hg02.delete") }}',
            type: 'DELETE',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
            },
            success: function(res) {
                window.stopProcessing();
                if (res.success) {
                    window.showSuccess(res.message || 'Record deleted successfully.');
                    
                    // Reload lists
                    if (savedEmpNo) {
                        loadEmployeeDetails(savedEmpNo);
                    }
                    if (savedTopicNo) {
                        loadTopicDetails(savedTopicNo);
                    }

                    clearForm();
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                const err = xhr.responseJSON;
                showHg02Alert(err ? err.message : 'Error occurred while deleting record.', 'DELETE ERROR', 'danger');
            }
        });
    }
</script>
