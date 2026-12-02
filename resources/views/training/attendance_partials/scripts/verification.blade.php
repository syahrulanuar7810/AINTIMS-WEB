<script>
    window.verifyAllParticipantsHG08 = function() {
        const trsInput = document.getElementById('display_trs');
        let trs = trsInput ? trsInput.value.trim() : '';
        const tname = document.getElementById('display_tname')?.value.trim() || '';

        if (!trs && !tname) {
            if (typeof showSystemAlert === 'function') {
                showSystemAlert('Please select a training session or record first.', 'VALIDATION REQUIRED', 'warning');
            } else {
                alert('Please select a training session or record first.');
            }
            return;
        }
        if (!trs) trs = 'DIRECT-KEYIN';

        if (!participants || participants.length === 0) {
            if (typeof showSystemAlert === 'function') {
                showSystemAlert('Participant list is empty. No participants to acknowledge.', 'PARTICIPANTS REQUIRED', 'warning');
            } else {
                alert('No participants to acknowledge.');
            }
            return;
        }

        const eligible = participants.filter(p => !p.is_absent);
        if (eligible.length === 0) {
            if (typeof showSystemAlert === 'function') {
                showSystemAlert('All participants are marked as Absent. Cannot acknowledge.', 'VALIDATION REQUIRED', 'warning');
            } else {
                alert('All participants are absent. Cannot acknowledge.');
            }
            return;
        }

        const confirmMsg = `
            <div class="py-1">
                <p class="mb-2 text-dark font-weight-semibold" style="font-size: 12px; line-height: 1.5;">
                    You are about to acknowledge attendance for all <strong>${eligible.length}</strong> attended participant(s) in session <strong>${trs}</strong>.
                </p>
                <div class="p-2.5 rounded mb-2" style="background-color: #f0fdf4; border: 1px solid #86efac; font-size: 11px; color: #166534; line-height: 1.5;">
                    <i class="bi bi-info-circle-fill mr-1"></i> <strong>REMINDER:</strong> All eligible participants will be marked with status: <br>
                    <span class="badge mt-1 font-weight-bold" style="background-color: #15803d; color: #ffffff; font-size: 8.5px; padding: 2.5px 8px; letter-spacing: 0.2px;">Ready For Final Verification By TnD</span>
                </div>
                <p class="mb-0 text-muted font-italic" style="font-size: 11px;">
                    Click <strong>OK</strong> to confirm and proceed with acknowledgement, or <strong>CANCEL</strong> to abort.
                </p>
            </div>
        `;

        if (typeof showSystemConfirm === 'function') {
            showSystemConfirm({
                title: 'REMINDER: ACKNOWLEDGE ALL ATTENDANCE',
                message: confirmMsg,
                type: 'info',
                confirmText: 'OK',
                cancelText: 'CANCEL',
                onConfirm: function() {
                    participants.forEach(p => {
                        if (!p.is_absent) {
                            p.is_verified = true;
                            p.verification_status = 'Ready For Final Verification By TnD';
                            p.status = 'Attended';
                        }
                    });
                    renderParticipants();
                    submitAttendanceSave(false, true);
                }
            });
        } else {
            if (confirm("REMINDER: This will acknowledge attendance for all " + eligible.length + " attended participant(s) in session " + trs + " and set their status to Ready For Final Verification By TnD.\n\nClick OK to proceed or CANCEL to abort.")) {
                participants.forEach(p => {
                    if (!p.is_absent) {
                        p.is_verified = true;
                        p.verification_status = 'Ready For Final Verification By TnD';
                        p.status = 'Attended';
                    }
                });
                renderParticipants();
                submitAttendanceSave(false, true);
            }
        }
    };

    // Global Save Attendance Verification Function
    window.submitAttendanceSave = function(silent = false, isBulkAck = false) {
        const trsInput = document.getElementById('display_trs');
        let trs = trsInput ? trsInput.value.trim() : '';
        const tname = document.getElementById('display_tname')?.value.trim() || '';

        if (!trs && !tname) {
            if (!silent) {
                if (typeof showSystemAlert === 'function') {
                    showSystemAlert('Please select a training session or record first.', 'VALIDATION REQUIRED', 'warning');
                } else {
                    alert('Please select a training session or record first.');
                }
            }
            return;
        }

        if (!trs) trs = 'DIRECT-KEYIN';

        if (!participants || participants.length === 0) {
            if (!silent) {
                if (typeof showSystemAlert === 'function') {
                    showSystemAlert('Please add at least one participant to the training session attendance list before saving.', 'PARTICIPANTS REQUIRED', 'warning');
                } else {
                    alert('Please add at least one participant.');
                }
            }
            return;
        }

        const saveBtn = document.getElementById('btn_save_attendance') || document.getElementById('btn_verify_all_hg08');
        if (saveBtn && !silent) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> SAVING...';
        }

        const tnameInput = document.getElementById('display_tname');
        const tstartInput = document.getElementById('display_tstart');
        const tendInput = document.getElementById('display_tend');
        const ttimeStartInput = document.getElementById('display_ttime_start');
        const ttimeEndInput = document.getElementById('display_ttime_end');
        const ttimeInput = document.getElementById('display_ttime');
        const tvenueInput = document.getElementById('display_venue');
        const trainerInput = document.getElementById('display_trainer');
        const trainerTypeInput = document.getElementById('display_trainer_type');
        const heldInput = document.getElementById('display_status');
        const trainingHeld = heldInput ? heldInput.value : 'YES';

        let formattedTime = '';
        if (ttimeStartInput && ttimeEndInput && ttimeStartInput.value) {
            formattedTime = ttimeStartInput.value + (ttimeEndInput.value ? ' - ' + ttimeEndInput.value : '');
        } else if (ttimeInput) {
            formattedTime = ttimeInput.value;
        }

        const formattedParticipants = participants.map(p => ({
            emp_no: p.emp_no || p.empno || '',
            emp_name: p.emp_name || p.name || '',
            dept_code: p.dept_code || p.deptcode || '',
            sec_code: p.sec_code || p.seccode || '',
            supervisor_no: p.supervisor_no || p.superNo || '',
            supervisor_name: p.supervisor_name || p.superName || '',
            supervisor_email: p.supervisor_email || p.superEmail || '',
            is_absent: p.is_absent ? 1 : 0,
            is_attended_qr: p.is_attended_qr ? 1 : 0,
            is_verified: (p.is_verified || p.verification_status === 'Ready For Final Verification By TnD' || p.verification_status === 'VERIFIED') ? 1 : 0,
            verification_status: (p.is_verified || p.verification_status === 'Ready For Final Verification By TnD' || p.verification_status === 'VERIFIED') ? 'Ready For Final Verification By TnD' : (p.verification_status || 'PENDING'),
            quiz_score: (p.quiz_score !== undefined && p.quiz_score !== null) ? p.quiz_score : '',
            organizer_result: p.organizer_result || '',
            ojt_status: p.ojt_status || '',
            trainer_rating: p.trainer_rating || '',
            training_rating: p.training_rating || '',
            verification_remarks: p.verification_remarks || '',
            observation_period: p.observation_period || '6'
        }));

        const data = {
            _token: '{{ csrf_token() }}',
            training_code: trs,
            training_title: tnameInput ? tnameInput.value : '',
            start_date: tstartInput ? tstartInput.value : '',
            end_date: tendInput ? tendInput.value : '',
            time: formattedTime,
            venue: tvenueInput ? tvenueInput.value : '',
            trainer_name: trainerInput ? trainerInput.value : '',
            trainer_type: trainerTypeInput ? trainerTypeInput.value : '',
            training_held: trainingHeld,
            participants: formattedParticipants
        };

        // Display standard centered app progress bar overlay only if not silent
        if (!silent && typeof window.startProcessing === 'function') {
            window.startProcessing('SAVING ATTENDANCE & ACKNOWLEDGEMENT', 'Please wait while the system synchronizes records and dispatches email notifications...');
        }

        const storeEndpoint = (typeof appUrl === 'function') ? appUrl('/training/attendance/store') : '/training/attendance/store';
        fetch(storeEndpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(async res => {
            const result = await res.json();
            if (res.ok && result.success !== false) window.trainingRosterUpdates.publish(trs);
            return result;
        })
        .then(result => {
            if (typeof window.stopProcessing === 'function') {
                window.stopProcessing();
            }
            if (result.success !== false) {
                if (!silent) {
                    if (typeof showSystemModal === 'function') {
                        showSystemModal({
                            title: 'TRANSACTION STATUS',
                            message: `<div class="text-center py-2">
                                <div class="mb-2 text-success font-weight-bold" style="font-size: 13.5px;">
                                    <i class="bi bi-patch-check-fill mr-1"></i> ${isBulkAck ? 'All Participants Acknowledged by TnD' : 'Attendance & Acknowledgement Saved'}
                                </div>
                                <div class="text-dark font-weight-bold" style="font-size: 12px;">${trs} · ${formattedParticipants.length} Pax</div>
                                <div class="mt-2 badge font-weight-bold px-3 py-1" style="font-size: 8.5px; background-color: #dcfce7; color: #14532d; border: 1px solid #16a34a; letter-spacing: 0.2px;">Ready For Final Verification By TnD</div>
                                <div class="mt-2 text-muted" style="font-size: 10px;">Transaction recorded successfully and queued for final verification in HG10.</div>
                            </div>`,
                            type: 'success',
                            autoClose: true,
                            autoCloseTimeout: 2000,
                            btnText: 'OK',
                            onConfirm: function() {
                                if (trs && typeof fetchUpdatedRoster === 'function') {
                                    fetchUpdatedRoster(trs);
                                }
                            }
                        });
                    } else if (typeof showSuccessCard === 'function') {
                        showSuccessCard('Saved', 'Training attendance saved successfully.');
                    }
                }
                if (trs && typeof fetchUpdatedRoster === 'function') {
                    fetchUpdatedRoster(trs);
                }
            } else {
                if (typeof showSystemModal === 'function') {
                    showSystemModal({
                        title: 'TRANSACTION FAILED',
                        message: result.message || 'An error occurred while saving attendance verification.',
                        type: 'danger',
                        btnText: 'OK'
                    });
                } else {
                    alert(result.message || 'Error saving attendance.');
                }
            }
        })
        .catch(err => {
            console.error('Save Attendance Error:', err);
            if (typeof showSystemModal === 'function') {
                showSystemModal({
                    title: 'SYSTEM ERROR',
                    message: 'An unexpected server error occurred while saving attendance records.',
                    type: 'danger',
                    btnText: 'OK'
                });
            } else {
                alert('An error occurred while saving.');
            }
        })
        .finally(() => {
            if (typeof window.stopProcessing === 'function') {
                window.stopProcessing();
            }
            const btnVerifyAll = document.getElementById('btn_verify_all_hg08');
            if (btnVerifyAll) {
                btnVerifyAll.disabled = false;
                btnVerifyAll.innerHTML = '<i class="bi bi-patch-check-fill mr-1"></i> ACKNOWLEDGE ALL';
            }
            const btnSaveAtt = document.getElementById('btn_save_attendance');
            if (btnSaveAtt) {
                btnSaveAtt.disabled = false;
                btnSaveAtt.innerHTML = '<i class="bi bi-save"></i> Save Attendance &amp; Acknowledgement';
            }
        });
    };

function openVerificationModal(index) {
    const p = participants[index];
    if (!p) return;

    document.getElementById('ver_participant_index').value = index;
    document.getElementById('ver_emp_name').innerText = p.emp_name;
    document.getElementById('ver_emp_no').innerText = 'EMP NO: ' + p.emp_no;
    document.getElementById('ver_dept_code').innerText = 'DEPT: ' + (p.dept_code || '-');
    
    document.getElementById('ver_super_name').innerText = p.supervisor_name || 'NO SUPERVISOR ASSIGNED';
    document.getElementById('ver_super_email').innerText = (p.supervisor_email && p.supervisor_email !== '-') ? p.supervisor_email : 'No email on record (Will fallback to HR)';
    document.getElementById('ver_super_no').innerText = p.supervisor_no || '-';
    
    let attBadge = p.is_attended 
        ? `<span class="badge badge-open font-weight-bold" style="font-size: 10px; border-radius: 4px;"><i class="bi bi-qr-code-scan mr-1"></i> ATTENDED</span>`
        : (p.is_absent ? `<span class="badge font-weight-bold" style="background: #dc2626; color: #fff; font-size: 10px; border-radius: 4px;">ABSENT</span>` : `<span class="badge badge-closed font-weight-bold" style="font-size: 10px; border-radius: 4px;">REGISTERED</span>`);
    document.getElementById('ver_attendance_badge').innerHTML = attBadge;

    const alertBox = document.getElementById('modal_alert_container');
    if (alertBox) {
        alertBox.style.display = 'none';
        alertBox.innerHTML = '';
    }

    const isVer = (p.is_verified === true || p.verification_status === 'Ready For Final Verification By TnD' || p.verification_status === 'VERIFIED');
    document.getElementById('chkDocVerified').checked = isVer;
    
    // Always default to unselected ("") for unverified staff so TnD must explicitly select a status
    if (isVer) {
        document.getElementById('ver_status_select').value = 'Ready For Final Verification By TnD';
    } else {
        document.getElementById('ver_status_select').value = '';
    }

    updateDocVerifiedUI(isVer);

    document.getElementById('ver_status_select').style.borderColor = '#cbd5e1';
    
    // Conditionally display External Organizer Result, Quiz Score & Observation Period fields
    const isInhouseExtFlow = (currentFlowTab === 'INHOUSE_EXT' || $('#display_trainer_type').val() === 'EXI');
    const isOjtFlow = (document.getElementById('display_ojt_no').value.trim() !== '') && !isInhouseExtFlow;
    const isTeeFlow = !isInhouseExtFlow && (currentFlowTab === 'EXTERNAL_TEE' || $('#display_tee_status').val() === 'Yes' || $('#display_trainer_type').val() === 'EXTERNAL' || $('#display_trainer_type').val() === 'EX');
    
    const modalTitleEl = document.getElementById('ver_modal_title');
    if (modalTitleEl) {
        modalTitleEl.innerText = isInhouseExtFlow 
            ? 'TnD Attendance Acknowledgement (In-House Ext. Trainer)' 
            : 'TnD Attendance Acknowledgement';
    }

    const statusLabelEl = document.getElementById('lbl_ver_status_title');
    if (statusLabelEl) {
        statusLabelEl.innerText = isInhouseExtFlow ? 'STATUS' : 'VERIFICATION STATUS';
    }

    const superSec = document.getElementById('ver_superior_section');
    if (superSec) {
        superSec.style.display = isInhouseExtFlow ? 'none' : 'block';
    }

    // External Organizer Result container (PASS / FAIL / ATTENDED)
    const extOrgContainer = document.getElementById('ver_external_organizer_container');
    if (extOrgContainer) {
        extOrgContainer.style.display = isTeeFlow ? 'flex' : 'none';
    }
    const extOrgSelect = document.getElementById('ver_organizer_result');
    if (extOrgSelect) {
        extOrgSelect.value = (p.organizer_result || '').toUpperCase();
    }
    const extOrgScore = document.getElementById('ver_organizer_score');
    if (extOrgScore) {
        extOrgScore.value = (p.quiz_score || '');
    }

    const quizScoreContainer = document.getElementById('ver_quiz_score_container');
    if (quizScoreContainer) {
        // Quiz Score input for Internal / OJT trainings
        quizScoreContainer.style.display = (isOjtFlow && !isTeeFlow) ? 'block' : 'none';
    }
    const quizScoreInput = document.getElementById('ver_quiz_score');
    if (quizScoreInput) {
        let scoreToFill = '';
        if (p.online_quiz_pct !== null && p.online_quiz_pct !== undefined && p.online_quiz_pct !== '') {
            scoreToFill = p.online_quiz_pct;
        } else if (p.quiz_score !== null && p.quiz_score !== undefined && p.quiz_score !== '') {
            const numericScore = parseFloat(p.quiz_score);
            scoreToFill = isNaN(numericScore) ? '' : numericScore;
        }
        quizScoreInput.value = scoreToFill;
    }

    const obsPeriodContainer = document.getElementById('ver_obs_period_container');
    if (obsPeriodContainer) {
        // Show 6-month observation period selection for TEE flow
        obsPeriodContainer.style.display = isTeeFlow ? 'block' : 'none';
    }
    const obsPeriodSelect = document.getElementById('ver_observation_period');
    if (obsPeriodSelect) {
        obsPeriodSelect.value = p.observation_period || '6';
    }

    document.getElementById('ver_trainer_rating').value = p.trainer_rating || '';
    document.getElementById('ver_training_rating').value = p.training_rating || '';
    document.getElementById('ver_remarks').value = p.verification_remarks || '';

    $('#verificationModal').modal('show');
}

function updateDocVerifiedUI(isChecked) {
    const container = document.getElementById('docVerifiedCardContainer');
    const label = document.getElementById('docVerifiedLabel');
    const subtext = document.getElementById('docVerifiedSubtext');

    if (!container || !label || !subtext) return;

    const isInhouse = (currentFlowTab === 'INHOUSE_EXT' || $('#display_trainer_type').val() === 'EXI');

    if (isChecked) {
        container.style.cssText = "background-color: #f0fdf4 !important; border-color: #86efac !important; padding: 10px 12px 10px 48px !important; border-radius: 6px;";
        label.className = "custom-control-label font-weight-bold text-success";
        label.innerHTML = isInhouse
            ? '<i class="bi bi-patch-check-fill text-success mr-1"></i> Attendance & Sign-In Sheet Complete (Ready For Final Verification)'
            : '<i class="bi bi-patch-check-fill text-success mr-1"></i> Document Completed & Verified by TnD';
        subtext.className = "d-block mt-1 font-weight-semibold";
        subtext.style.color = "#166534";
        subtext.innerText = isInhouse
            ? "Staff attendance clocking confirmed and sign-in sheet is complete (No assessment required)."
            : "Staff's training document / form is received and fully verified by TnD.";
    } else {
        container.style.cssText = "background-color: #fef2f2 !important; border-color: #fca5a5 !important; padding: 10px 12px 10px 48px !important; border-radius: 6px;";
        label.className = "custom-control-label font-weight-bold text-danger";
        label.innerHTML = isInhouse
            ? '<i class="bi bi-exclamation-triangle-fill text-danger mr-1"></i> Attendance / Sign-In Pending Review'
            : '<i class="bi bi-exclamation-triangle-fill text-danger mr-1"></i> Document Pending / Unverified';
        subtext.className = "d-block mt-1 font-weight-semibold";
        subtext.style.color = "#991b1b";
        subtext.innerText = isInhouse
            ? "Uncheck indicates attendance record or sign-in sheet is incomplete or pending TnD review."
            : "Uncheck indicates staff training document is incomplete or pending TnD verification.";
    }
}

function toggleVerStatusBadge(isChecked) {
    document.getElementById('ver_status_select').value = isChecked ? 'Ready For Final Verification By TnD' : 'PENDING';
    document.getElementById('ver_status_select').style.borderColor = '#cbd5e1';
    updateDocVerifiedUI(isChecked);
}

function syncDocVerifiedCheckbox(val) {
    const isChecked = (val === 'Ready For Final Verification By TnD' || val === 'VERIFIED');
    document.getElementById('chkDocVerified').checked = isChecked;
    document.getElementById('ver_status_select').style.borderColor = '#cbd5e1';
    updateDocVerifiedUI(isChecked);
}

function saveVerificationModal() {
    const index = document.getElementById('ver_participant_index').value;
    if (index === '' || !participants[index]) return;

    let verStatus = document.getElementById('ver_status_select').value;
    let isVer = document.getElementById('chkDocVerified').checked;

    if (!verStatus) {
        const alertBox = document.getElementById('modal_alert_container');
        if (alertBox) {
            alertBox.innerHTML = `
                <div class="alert alert-danger alert-dismissible fade show mb-2 py-2 px-3" style="font-size: 11px; font-weight: 600;" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mr-1"></i> <strong>Status Required:</strong> Please select a Status (Ready For Final Verification By TnD or PENDING) before saving.
                    <button type="button" class="close py-2" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            `;
            alertBox.style.display = 'block';
        }
        
        if (typeof showSystemAlert === 'function') {
            showSystemAlert(
                '<strong>ATTENTION: Status has not been selected!</strong><br><br>Please select <strong>Ready For Final Verification By TnD</strong> or <strong>PENDING</strong> from the dropdown menu before saving.',
                'STATUS REQUIRED',
                'warning',
                function() {
                    document.getElementById('ver_status_select').focus();
                    document.getElementById('ver_status_select').style.borderColor = '#dc2626';
                }
            );
        } else {
            alert('ATTENTION: Status has not been selected!\n\nPlease select "Ready For Final Verification By TnD" or "PENDING" from the dropdown before saving.');
            document.getElementById('ver_status_select').focus();
            document.getElementById('ver_status_select').style.borderColor = '#dc2626';
        }
        return;
    }

    document.getElementById('ver_status_select').style.borderColor = '#cbd5e1';

    const p = participants[index];
    const extOrgSelect = document.getElementById('ver_organizer_result');
    const orgResult = extOrgSelect ? extOrgSelect.value : '';
    const extOrgScore = document.getElementById('ver_organizer_score');
    const quizScoreInput = document.getElementById('ver_quiz_score');
    const extOrgContainer = document.getElementById('ver_external_organizer_container');
    const score = (extOrgContainer && extOrgContainer.style.display !== 'none' && extOrgScore && extOrgScore.value)
        ? extOrgScore.value
        : (quizScoreInput ? quizScoreInput.value : '');

    const obsPeriodSelect = document.getElementById('ver_observation_period');
    const obsMonths = obsPeriodSelect ? obsPeriodSelect.value : '6';
    const obsText = `${obsMonths} Month(s)`;
    const trainerRating = document.getElementById('ver_trainer_rating').value;
    const trainingRating = document.getElementById('ver_training_rating').value;
    const remarks = document.getElementById('ver_remarks').value;

    const isAck = (verStatus === 'Ready For Final Verification By TnD' || verStatus === 'VERIFIED' || isVer);

    const executeSave = function() {
        p.is_verified = isAck;
        p.verification_status = isAck ? 'Ready For Final Verification By TnD' : 'PENDING';
        p.organizer_result = orgResult;
        p.quiz_score = score;
        p.observation_period = obsMonths;
        p.trainer_rating = trainerRating;
        p.training_rating = trainingRating;
        p.verification_remarks = remarks;

        renderParticipants();
        $('#verificationModal').modal('hide');

        // Automatically trigger database save to persist the verification state
        if (typeof submitAttendanceSave === 'function') {
            submitAttendanceSave();
        }
    };


    // If marking as Ready For Final Verification By TnD, present confirmation message box
    if (isAck) {
        $('#verificationModal').modal('hide');

        const superName = p.supervisor_name || 'Superior';
        const superEmail = p.supervisor_email || 'No email on record';

        const isInhouse = (currentFlowTab === 'INHOUSE_EXT' || $('#display_trainer_type').val() === 'EXI');
        const isOjt = (document.getElementById('display_ojt_no').value.trim() !== '') && !isInhouse;
        const isTee = (document.getElementById('display_tee_status').value.trim().toUpperCase() === 'YES') && !isInhouse;

        let confirmMsg = '';
        if (isInhouse) {
            confirmMsg = `
                <div class="p-2 mb-2 rounded" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                    <div class="d-flex align-items-center gap-2 text-success font-weight-bold" style="font-size: 13px;">
                        <i class="bi bi-shield-check" style="font-size: 18px;"></i> TND ATTENDANCE ACKNOWLEDGEMENT (IN-HOUSE EXT. TRAINER)
                    </div>
                </div>
                <p class="mt-2 mb-2 font-weight-semibold text-dark" style="font-size: 12px; line-height: 1.6;">
                    You are acknowledging attendance for staff <strong>${p.emp_name}</strong> (<span class="text-primary font-weight-bold">${p.emp_no}</span>).
                </p>
                <div class="p-2.5 rounded mb-2" style="background-color: #f8fafc; border: 1px solid #cbd5e1; font-size: 11.5px; line-height: 1.6;">
                    <div class="mb-1 text-dark"><strong>Assessment Status:</strong> <span class="badge badge-secondary font-weight-bold" style="font-size: 10px;">VOID / NOT REQUIRED (ATTENDANCE ONLY)</span></div>
                    <div class="text-dark font-weight-semibold" style="font-size: 10.5px;">
                        <i class="bi bi-check-circle-fill text-success mr-1"></i> Attendance clocking and sign-in sheet verified. Verification Status will be set to <strong>Ready For Final Verification By TnD</strong> and submitted to the <strong>HG10 Task Center for Final Verification</strong>.
                    </div>
                </div>
                <p class="mb-0 text-muted font-italic" style="font-size: 10.5px;">Do you wish to proceed with TnD acknowledgement?</p>
            `;
        } else if (isOjt) {
            confirmMsg = `
                <div class="p-2 mb-2 rounded" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                    <div class="d-flex align-items-center gap-2 text-success font-weight-bold" style="font-size: 13px;">
                        <i class="bi bi-shield-check" style="font-size: 18px;"></i> TND VERIFICATION & SUPERIOR OJT EVALUATION PROCESS
                    </div>
                </div>
                <p class="mt-2 mb-2 font-weight-semibold text-dark" style="font-size: 12px; line-height: 1.6;">
                    You are verifying training completion for staff <strong>${p.emp_name}</strong> (<span class="text-primary font-weight-bold">${p.emp_no}</span>).
                </p>
                <div class="p-2.5 rounded mb-2" style="background-color: #f8fafc; border: 1px solid #cbd5e1; font-size: 11.5px; line-height: 1.6;">
                    <div class="mb-1"><strong>Selected Observation Window:</strong> <span class="badge badge-primary font-weight-bold" style="font-size: 11px;">3 Days</span></div>
                    <div class="mb-1"><strong>Superior Recipient:</strong> <span class="text-primary font-weight-bold">${superName}</span> (<span class="text-dark font-weight-bold">${superEmail}</span>)</div>
                    <div class="p-2.5 rounded mt-2.5 d-flex align-items-start" style="background-color: #fef08a; border: 1.5px solid #facc15; color: #000000; font-size: 11px; line-height: 1.5; border-radius: 6px;">
                        <i class="bi bi-exclamation-triangle-fill text-dark mr-2 mt-0.5" style="font-size: 16px; flex-shrink: 0;"></i>
                        <div style="color: #000000; font-weight: 600;">
                            An automatic notification email will be dispatched to their Superior requesting them to observe their subordinate's performance during the <strong>3 Days</strong> observation period starting from the training completion date, and submit the On-the-Job Evaluation form within that period.
                        </div>
                    </div>
                </div>
                <p class="mb-0 text-muted font-italic" style="font-size: 10.5px;">Do you wish to proceed with saving this verification and dispatching the email notification?</p>
            `;
        } else if (isTee) {
            confirmMsg = `
                <div class="p-2 mb-2 rounded" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                    <div class="d-flex align-items-center gap-2 text-success font-weight-bold" style="font-size: 13px;">
                        <i class="bi bi-shield-check" style="font-size: 18px;"></i> TND VERIFICATION & SUPERIOR TEE EVALUATION PROCESS
                    </div>
                </div>
                <p class="mt-2 mb-2 font-weight-semibold text-dark" style="font-size: 12px; line-height: 1.6;">
                    You are verifying training completion for staff <strong>${p.emp_name}</strong> (<span class="text-primary font-weight-bold">${p.emp_no}</span>).
                </p>
                <div class="p-2.5 rounded mb-2" style="background-color: #f8fafc; border: 1px solid #cbd5e1; font-size: 11.5px; line-height: 1.6;">
                    <div class="mb-1"><strong>Selected Observation Window:</strong> <span class="badge badge-primary font-weight-bold" style="font-size: 11px;">${obsText}</span></div>
                    <div class="mb-1"><strong>Superior Recipient:</strong> <span class="text-primary font-weight-bold">${superName}</span> (<span class="text-dark font-weight-bold">${superEmail}</span>)</div>
                    <div class="p-2.5 rounded mt-2.5 d-flex align-items-start" style="background-color: #fef08a; border: 1.5px solid #facc15; color: #000000; font-size: 11px; line-height: 1.5; border-radius: 6px;">
                        <i class="bi bi-exclamation-triangle-fill text-dark mr-2 mt-0.5" style="font-size: 16px; flex-shrink: 0;"></i>
                        <div style="color: #000000; font-weight: 600;">
                            An automatic notification email will be dispatched to their Superior requesting them to observe their subordinate's performance during the <strong>${obsText}</strong> observation period starting from the training completion date, and submit the TEE Evaluation form after that period within 7 working days.
                        </div>
                    </div>
                </div>
                <p class="mb-0 text-muted font-italic" style="font-size: 10.5px;">Do you wish to proceed with saving this verification and dispatching the email notification?</p>
            `;
        } else {
            confirmMsg = `
                <div class="p-2 mb-2 rounded" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                    <div class="d-flex align-items-center gap-2 text-success font-weight-bold" style="font-size: 13px;">
                        <i class="bi bi-shield-check" style="font-size: 18px;"></i> TND VERIFICATION & FINALIZATION
                    </div>
                </div>
                <p class="mt-2 mb-2 font-weight-semibold text-dark" style="font-size: 12px; line-height: 1.6;">
                    You are verifying training completion for staff <strong>${p.emp_name}</strong> (<span class="text-primary font-weight-bold">${p.emp_no}</span>).
                </p>
                <div class="p-2.5 rounded mb-2" style="background-color: #f8fafc; border: 1px solid #cbd5e1; font-size: 11.5px; line-height: 1.6;">
                    <div class="text-dark font-weight-semibold" style="font-size: 10.5px;">
                        <i class="bi bi-journal-bookmark-fill text-primary mr-1"></i> This session will be set to <strong>Ready For Final Verification By TnD</strong> and submitted to the <strong>HG10 Task Center for Final Verification</strong>. Official training records (HR_0020) will be finalized in HG10.
                    </div>
                </div>
                <p class="mb-0 text-muted font-italic" style="font-size: 10.5px;">Do you wish to proceed with TnD acknowledgement?</p>
            `;
        }

        if (typeof showSystemConfirm === 'function') {
            showSystemConfirm({
                title: 'CONFIRM ACKNOWLEDGEMENT',
                message: confirmMsg,
                type: 'info',
                confirmText: isOjt || isTee ? 'Acknowledge & Notify' : 'Acknowledge & Save',
                cancelText: 'Cancel',
                onConfirm: function() {
                    executeSave();
                },
                onCancel: function() {
                    $('#verificationModal').modal('show');
                }
            });
        } else {
            executeSave();
        }
    } else {
        executeSave();
    }

}

</script>
