<script>
    function updateStatusDependentFields() {
        var statusVal = $('#Status').val();
        if (statusVal === 'CANCEL' || statusVal === 'CANCELLED') {
            $('#cancelReasonWrapper').removeClass('d-none');
            $('#postponedDateWrapper').addClass('d-none');
        } else if (statusVal === 'POSTPONED') {
            $('#cancelReasonWrapper').addClass('d-none');
            $('#postponedDateWrapper').removeClass('d-none');
        } else {
            $('#cancelReasonWrapper').addClass('d-none');
            $('#postponedDateWrapper').addClass('d-none');
        }
    }

    $(document).ready(function() {
        // Ensure form starts in a clean reset state
        resetForm();

        // Wipe any browser autofilled EmpNo / C2535
        $('#filterOjtNo').val('');

        performFilter();

        setTimeout(function() {
            const userEmpNo = @json(auth()->check() ? trim(auth()->user()->EmpNo) : '');
            const curVal = ($('#filterOjtNo').val() || '').trim().toUpperCase();
            if (curVal === 'C2535' || (userEmpNo && curVal === userEmpNo.toUpperCase())) {
                $('#filterOjtNo').val('');
                performFilter();
            }
        }, 150);

        setTimeout(function() {
            const userEmpNo = @json(auth()->check() ? trim(auth()->user()->EmpNo) : '');
            const curVal = ($('#filterOjtNo').val() || '').trim().toUpperCase();
            if (curVal === 'C2535' || (userEmpNo && curVal === userEmpNo.toUpperCase())) {
                $('#filterOjtNo').val('');
                performFilter();
            }
        }, 500);

        // Show cursor tip if clicking on the main page area when no session is selected
        $(document).on('click', '.col-md-5, .col-md-4', function(e) {
            if (!currentSessionTRS) {
                // Ignore if clicking on interactive help cards/tips buttons
                if ($(e.target).closest('#helpTipsCard, #chkShowAgainTips').length) {
                    return;
                }
                showCursorTip(e, 'Please select trainig in training list to begin');
            }
        });

        // Listen for status changes
        $('#Status').on('change', function() {
            updateDateLabels();
            updateStatusDependentFields();
        });

        // Load preference for help tips card
        var hideTips = localStorage.getItem('hide_session_mgmt_tips') === 'true';
        if (!hideTips) {
            $('#helpTipsCard').slideDown();
            $('#chkShowAgainTips').prop('checked', true);
        } else {
            $('#chkShowAgainTips').prop('checked', false);
        }

        // Dismiss button
        $('#btnDismissTips').on('click', function() {
            var dontShow = $('#chkDontShowAgain').is(':checked');
            if (dontShow) {
                localStorage.setItem('hide_session_mgmt_tips', 'true');
                $('#chkShowAgainTips').prop('checked', false);
            }
            $('#helpTipsCard').slideUp();
        });

        // Show again checkbox in form header
        $('#chkShowAgainTips').on('change', function() {
            var isChecked = $(this).is(':checked');
            if (isChecked) {
                localStorage.setItem('hide_session_mgmt_tips', 'false');
                $('#chkDontShowAgain').prop('checked', false);
                $('#helpTipsCard').slideDown();
            } else {
                localStorage.setItem('hide_session_mgmt_tips', 'true');
                $('#helpTipsCard').slideUp();
            }
        });
    });


    function loadSessionDetails(trs) {
        currentSessionTRS = trs;
        
        fetch(`/api/training/session-status/${trs}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    showAlert('danger', 'Load Failed', data.message || 'Failed to load session details.');
                    return;
                }

                const s = data.session;
                
                // Set fields
                $('#TRS').val(s.TRS);
                $('#TName').val(s.TName);
                $('#TSDate').val(s.TSDate);
                $('#TEDate').val(s.TEDate);
                $('#TSTime').val(s.TSTime ? s.TSTime.substring(0, 5) : '');
                $('#TETime').val(s.TETime ? s.TETime.substring(0, 5) : '');
                $('#Venue').val(s.Venue);
                $('#Target').val(s.Target);
                const rawOjtForm = (s.OJTNo || '').trim();
                const isPlaceholderForm = ['-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE', ''].includes(rawOjtForm.toUpperCase()) || /^TR\d+/i.test(rawOjtForm);
                const isRealOjtForm = !isPlaceholderForm && (rawOjtForm.toUpperCase().startsWith('OJT-') || s.displayType === 'OJT');

                $('#OJTNo').val(isRealOjtForm ? rawOjtForm : '');
                $('#TopicNo').val(s.TopicNo || '');
                $('#TEE_Status').val(s.TEE_Status === 'Yes' ? 'Yes' : 'No');
                $('#BudgetCategory').val(s.BudgetCategory || '');
                $('#TrainerFee').val(s.TrainerFee || '');
                $('#CancelReason').val(s.CancelReason || '');
                $('#PostponedDate').val(s.PostponedDate ? s.PostponedDate.substring(0, 10) : '');

                let statusVal = (s.Status || s.tms_status || 'OPEN').toString().trim().toUpperCase();
                if (statusVal === 'IN-PROGRESS') statusVal = 'IN_PROGRESS';
                else if (statusVal === 'CONCLUDED' || statusVal === 'NO' || statusVal === 'CLOSE') statusVal = 'CLOSED';
                else if (statusVal === 'ACTIVE' || statusVal === 'YES') statusVal = 'OPEN';
                else if (statusVal === 'P') statusVal = 'POSTPONED';
                else if (statusVal === 'CANCELLED' || statusVal === 'CANCELED' || statusVal === 'X') statusVal = 'CANCEL';
                
                $('#Status').val(statusVal);
                updateDateLabels();

                // Training Type Resolution
                const taxonomyLabels = {
                    'OJT': 'INTERNAL — OJT',
                    'GENERAL_F2F': 'INTERNAL — General (Face to face)',
                    'GENERAL_AINEDU': 'INTERNAL — General (AINEdu)',
                    'BRIEFING': 'INTERNAL — Briefing Session',
                    'INHOUSE_EXT': 'EXTERNAL — In-house Ext. Trainer',
                    'PUBLIC': 'EXTERNAL — Public Course',
                    'WEBINAR': 'EXTERNAL — Free Webinar / Online'
                };
                if (s.training_type && taxonomyLabels[s.training_type]) {
                    $('#TrainingType').val(taxonomyLabels[s.training_type]);
                } else if (isRealOjtForm) {
                    $('#TrainingType').val('INTERNAL — OJT');
                } else if (s.TrainerType === 'EXI') {
                    $('#TrainingType').val('EXTERNAL — In-house Ext. Trainer');
                } else if (s.TrainerType === 'EX' || s.TrainerType === 'EXTERNAL' || s.displayType === 'EXTERNAL') {
                    $('#TrainingType').val('EXTERNAL — Public Course');
                } else if ((s.TEE_Status || '').toUpperCase() === 'YES') {
                    $('#TrainingType').val('INTERNAL — General (Face to face)');
                } else {
                    $('#TrainingType').val('INTERNAL — Briefing Session');
                }

                // Trainer Resolution
                const rawTrainer = (s.Trainer || '').trim();
                const rawTrainerName = (data.session.TrainerName || s.TrainerName || '').trim();
                const isExtTrainer = (s.TrainerType === 'EX' || s.TrainerType === 'EXI' || s.TrainerType === 'EXTERNAL' || s.displayType === 'EXTERNAL');

                s.resolvedTrainerName = rawTrainerName || rawTrainer || '';

                if (isExtTrainer) {
                    $('#TrainerType').val('EXTERNAL');
                    $('#lblTrainerCode').text('Trainer Code');
                    $('#Trainer').val(s.TrainerCode && s.TrainerCode !== s.Trainer ? s.TrainerCode : (rawTrainer === rawTrainerName ? 'EXTERNAL' : rawTrainer));
                    $('#TrainerName').val(rawTrainerName || rawTrainer || 'EXTERNAL TRAINER');
                } else {
                    $('#TrainerType').val('INTERNAL');
                    $('#lblTrainerCode').text('Trainer Emp No');
                    $('#Trainer').val(s.TrainerCode || rawTrainer);
                    $('#TrainerName').val(rawTrainerName || rawTrainer || '-');
                }

                // Lock everything
                disableEdit();
                $('#btnQR').prop('disabled', false);
                $('#btnQuizQR').prop('disabled', false);

                // Save roster & session snapshot to memory for diff tracking
                sessionRoster = data.participants || [];
                rosterCurrentPage = 1;
                renderRoster();

                originalSessionData = JSON.parse(JSON.stringify(s));
                originalRosterJSON = JSON.stringify((data.participants || []).map(p => p.empno).sort());
            })
            .catch(err => {
                console.error(err);
                showAlert('danger', 'Connection Error', 'Connection failure loading session details. Please try again.');
            });
    }

    let rosterCurrentPage = 1;
    const ROSTER_PER_PAGE = 15;


    function toggleEdit() {
        if (!currentSessionTRS) {
            showAlert('warning', 'Session Required', 'Please select a training session first!');
            return;
        }

        if (isEditMode) {
            // Cancel edit
            loadSessionDetails(currentSessionTRS);
            return;
        }

        // Enable edit
        isEditMode = true;
        $('#btnEdit').html('<i class="bi bi-x-circle-fill text-danger mr-1"></i>Cancel').addClass('btn-danger');
        $('#btnSave').prop('disabled', false);
        $('#btnAddPax').removeClass('d-none');
        
        // Unlock setup fields except TRS, TrainingType, OJTNo, TopicNo, TrainerName
        $('#hg07Form input, #hg07Form select').each(function() {
            const id = $(this).attr('id');
            if (id !== 'TRS' && id !== 'TrainingType' && id !== 'OJTNo' && id !== 'TopicNo' && id !== 'TrainerName') {
                $(this).removeClass('sap-input-readonly');
                if ($(this).is('input')) $(this).prop('readonly', false);
                if ($(this).is('select')) $(this).prop('disabled', false);
            }
        });
        
        // TrainerName handling in edit mode
        if ($('#TrainerType').val() === 'EXTERNAL') {
            $('#TrainerName').removeClass('sap-input-readonly').prop('readonly', false);
        } else {
            $('#TrainerName').addClass('sap-input-readonly').prop('readonly', true);
        }

        $('#btnSearchTrainer').prop('disabled', false).removeClass('sap-input-readonly');

        // Re-render roster to enable row edits
        renderRoster();
    }

    // Disable Edit and lock form
    function disableEdit() {
        isEditMode = false;
        $('#btnEdit').html('<i class="bi bi-pencil"></i>Edit').removeClass('btn-danger');
        $('#btnSave').prop('disabled', true);
        $('#btnAddPax').addClass('d-none');
        $('#addParticipantSection').addClass('d-none');

        $('#hg07Form input, #hg07Form select').each(function() {
            const id = $(this).attr('id');
            $(this).addClass('sap-input-readonly');
            if ($(this).is('input')) $(this).prop('readonly', true);
            if ($(this).is('select')) $(this).prop('disabled', true);
        });

        $('#btnSearchTrainer').prop('disabled', true).addClass('sap-input-readonly');
    }


    function handleTrainerTypeChange() {
        const type = $('#TrainerType').val();
        if (type === 'EXTERNAL') {
            $('#lblTrainerCode').text('Trainer Code');
            $('#Trainer').val('EXTERNAL');
            $('#TrainerName').val('').prop('readonly', false).removeClass('sap-input-readonly').attr('placeholder', 'Enter external trainer name...').focus();
        } else {
            $('#lblTrainerCode').text('Trainer Emp No');
            $('#Trainer').val('');
            $('#TrainerName').val('').prop('readonly', true).addClass('sap-input-readonly').attr('placeholder', 'Trainer Name (Auto-resolved)...');
        }
    }

    // Lookup Trainer employee
    function lookupTrainer() {
        const type = $('#TrainerType').val();
        const code = $('#Trainer').val().trim();
        if (type !== 'INTERNAL' || !code) return;

        fetch(`/employee/details/${code}`)
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    $('#TrainerName').val('INVALID TRAINER NO');
                } else {
                    $('#TrainerName').val(data.name);
                }
            })
            .catch(() => $('#TrainerName').val('LOOKUP ERROR'));
    }

    // Show Trainer Lookup list
    function triggerTrainerLookup() {
        const type = $('#TrainerType').val();
        if (type === 'INTERNAL') {
            // Launch employee lookup list modal
            window.showElegantConfirm('TRAINER LOOKUP', 'Please enter internal Trainer Employee No directly. System will resolve their full name automatically.', function() {});
        } else {
            showAlert('info', 'Trainer Entry', 'External trainer name can be typed in directly.');
        }
    }


</script>
