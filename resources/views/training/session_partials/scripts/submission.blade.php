<script>
    function submitSessionForm(autoAdvance = false) {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                || document.querySelector('input[name="_token"]')?.value 
                || '{{ csrf_token() }}';

            const getVal = (id) => {
                const el = document.getElementById(id);
                return el ? el.value.trim() : '';
            };

            const trsValue = getVal('TRS') || 'NEW';
            const feeVal = getVal('TrainerFee');
            const trainerType = getVal('TrainerType') || 'INTERNAL';
            const trainingType = getVal('TrainingType');
            const trainerEmpNoRaw = getVal('TrainerEmpNo');
            const trainerEmpNo = (trainerType === 'INTERNAL' && trainerEmpNoRaw !== '') ? trainerEmpNoRaw.substring(0, 50) : null;
            const rosterNumbers = rows => rows.map(p => String(p.empno || p.EmpNo || '').trim().toUpperCase()).filter(Boolean);
            const participants = rosterNumbers(allRosterParticipants);
            const participantSet = new Set(participants);
            const removedParticipants = trsValue === 'NEW' ? [] : rosterNumbers(currentSessionData?.participants || []).filter(number => !participantSet.has(number));

            const isTeeChecked = document.getElementById('chk_method_tee')?.checked || getVal('TEERequired') === 'YES';
            let finalEvalType = getVal('EvaluationType');
            if (!finalEvalType || ((trainerType === 'EXI' || trainerType === 'EXTERNAL') && finalEvalType === 'Not Required' && isTeeChecked)) {
                finalEvalType = isTeeChecked ? '6M TEE' : 'Not Required';
            }

            const formData = {
                _token: csrfToken,
                TRS: trsValue,
                TrainingType: trainingType,
                OJTNo: getVal('OJTNo'),
                TopicNo: getVal('TopicNo'),
                TName: getVal('TName'),
                Target: getVal('Target'),
                TSDate: getVal('TSDate'),
                TEDate: getVal('TEDate'),
                TSTime: getVal('TSTime') || null,
                TETime: getVal('TETime') || null,
                TEERequired: isTeeChecked ? 'YES' : (getVal('TEERequired') || 'NO'),
                Venue: getVal('Venue'),
                TrainerType: trainerType,
                TrainerEmpNo: trainerEmpNo,
                TrainerNameInt: getVal('TrainerNameInt'),
                TrainerSalutation: trainerType === 'INTERNAL' ? '' : trainerEmpNoRaw,
                TrainerNameExt: trainerType === 'INTERNAL' ? '' : getVal('TrainerNameInt'),
                TrainerField: getVal('TrainerField'),
                EvaluationType: finalEvalType || 'Not Required',
                BudgetCategory: getVal('BudgetCategory'),
                TrainerFee: feeVal !== '' ? parseFloat(feeVal) : null,
                participants,
                removed_participants: removedParticipants
            };

            // Basic front-end validation
            if (!formData.TName) {
                showAutoCloseAlert('warning', 'Title Required', 'Training Title is required!', 2500);
                return;
            }
            if (!formData.TSDate || !formData.TEDate) {
                showAutoCloseAlert('warning', 'Dates Required', 'Start and End Dates are required!', 2500);
                return;
            }
            if (!formData.Target || parseInt(formData.Target) <= 0) {
                showAutoCloseAlert('warning', 'Capacity Required', 'No. of Participants must be at least 1!', 2500);
                return;
            }
            if (trainingType === 'OJT' && !formData.TopicNo && !formData.OJTNo) {
                showAutoCloseAlert('warning', 'Topic Required', 'Select a catalog topic for OJT training.', 2500);
                return;
            }
            
            const submitUrl = @json(route('training.session.store_hg05'));
            
            fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': formData._token
                },
                body: JSON.stringify(formData)
            })
            .then(async res => {
                const rawText = await res.text();
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (e) {
                    console.error("Non-JSON Server Response:", rawText);
                    alert(`Server returned non-JSON response (Status ${res.status}):\n` + rawText.substring(0, 400));
                    return;
                }

                if (!res.ok || !data.success) {
                    let errorMsg = data.message || 'Save failed.';
                    if (data.errors) {
                        const detail = Object.values(data.errors).flat().join('\n');
                        errorMsg += '\n' + detail;
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Save Failed',
                            html: `<div style="text-align: left; font-size: 11.5px; color: #dc2626; white-space: pre-line;">${escapeHtml(errorMsg)}</div>`,
                            confirmButtonColor: '#dc2626'
                        });
                    } else {
                        alert(errorMsg);
                    }
                    return;
                }

                const savedTrs = data.trs || formData.TRS;
                const isNew = (!formData.TRS || formData.TRS === 'NEW');
                window.trainingRosterUpdates.publish(savedTrs);

                // If autoAdvance is requested (e.g. user clicked "Setup Handouts, Quiz & Checklist" on a new/unsaved session)
                if (autoAdvance) {
                    sessionStorage.setItem('hg05_active_session', savedTrs);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: isNew ? 'Saved & Advancing to Setup!' : 'Updated & Advancing to Setup!',
                            html: `
                                <div style="text-align: center; font-size: 12px; color: #0f172a; line-height: 1.5;">
                                    <div>Official TRS: <strong style="color: #004085; font-family: monospace; font-size: 14px;">${escapeHtml(savedTrs)}</strong></div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Proceeding to Handouts, Quiz &amp; Checklist Setup (HG13)...</div>
                                </div>
                            `,
                            timer: 1300,
                            showConfirmButton: false
                        });
                        setTimeout(() => {
                            window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(savedTrs)}?ref=hg05`;
                        }, 1200);
                    } else {
                        window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(savedTrs)}?ref=hg05`;
                    }
                    return;
                }

                // High-Contrast Executive Light Mode Transaction Status Dialog (Default Save Workflow)
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: isNew ? 'Training Session Registered Successfully!' : 'Training Session Updated Successfully!',
                        html: `
                            <div style="text-align: left; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 12px 14px; margin-top: 10px; font-size: 11.5px; color: #0f172a; line-height: 1.6;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 6px;">
                                    <span style="font-weight: 800; color: #475569; text-transform: uppercase; font-size: 10.5px;">TRS NUMBER</span>
                                    <span style="background: #004085; color: #ffffff; font-weight: 900; font-size: 12.5px; padding: 2px 10px; border-radius: 4px; font-family: monospace;">${escapeHtml(savedTrs)}</span>
                                </div>
                                <div style="margin-bottom: 4px;"><strong>Title:</strong> <span style="color: #004085; font-weight: 700;">${escapeHtml(formData.TName)}</span></div>
                                <div style="margin-bottom: 4px;"><strong>Date:</strong> ${escapeHtml(formData.TSDate)} to ${escapeHtml(formData.TEDate)}</div>
                                <div style="margin-bottom: 4px;"><strong>Type &bull; Venue:</strong> ${escapeHtml(formData.TrainingType)} &bull; ${escapeHtml(formData.Venue || 'N/A')}</div>
                                <div style="margin-bottom: 4px;"><strong>Registered Pax:</strong> <strong style="color: #15803d;">${formData.participants.length}</strong> of ${formData.Target}</div>
                                <div><strong>Transaction Status:</strong> <span style="color: #15803d; font-weight: 800;"><i class="bi bi-check-circle-fill mr-1"></i> RECORDED &amp; SYNCED</span></div>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: '<i class="bi bi-check2-circle mr-1"></i> Continue in HG05',
                        cancelButtonText: '<i class="bi bi-gear-fill mr-1"></i> Setup Quiz &amp; Handouts (HG13)',
                        confirmButtonColor: '#004085',
                        cancelButtonColor: '#0284c7',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.cancel) {
                            sessionStorage.setItem('hg05_active_session', savedTrs);
                            window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(savedTrs)}?ref=hg05`;
                        }
                    });
                } else {
                    alert(data.message || `Training Session saved successfully under TRS: ${savedTrs}`);
                }

                // Reset mode and toolbar buttons
                isEditMode = false;
                if (typeof setHg05Mode === 'function') setHg05Mode('NORMAL', true);
                sessionStorage.setItem('hg05_active_session', savedTrs);
                if (document.getElementById('btnCancel')) document.getElementById('btnCancel').style.display = 'none';
                if (document.getElementById('btnSave')) document.getElementById('btnSave').disabled = true;
                if (document.getElementById('btnNew')) document.getElementById('btnNew').disabled = false;
                if (document.getElementById('btnEdit')) document.getElementById('btnEdit').disabled = false;
                if (document.getElementById('btnDelete')) document.getElementById('btnDelete').disabled = false;
                if (document.getElementById('btnPrint')) document.getElementById('btnPrint').disabled = false;
                if (document.getElementById('btnSetupHandoutsQuiz')) {
                    document.getElementById('btnSetupHandoutsQuiz').disabled = false;
                    document.getElementById('btnSetupHandoutsQuiz').style.pointerEvents = 'auto';
                }

                // Lock form fields
                document.querySelectorAll('#hg05Form input, #hg05Form select').forEach(el => {
                    el.disabled = true;
                });

                // Auto-refresh training listing in left-hand column and select newly created/saved TRS
                performSearch(1, savedTrs);
            })
            .catch(err => {
                console.error("Submission Error:", err);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Submission Error',
                        text: "Form submission failed: " + err.message,
                        confirmButtonColor: '#dc2626'
                    });
                } else {
                    alert("Form submission failed: " + err.message);
                }
            });
        } catch (err) {
            console.error("Submit Error:", err);
            alert("Save failed: " + err.message);
        }
    }

    function printSession() {
        const trs = (document.getElementById('TRS')?.value || '').trim();
        if (!trs || trs === 'NEW') {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Session Required',
                    text: 'Please select a training session to print first!',
                    confirmButtonColor: '#004085'
                });
            } else {
                alert('Please select a training session to print first!');
            }
            return;
        }
        window.open(`/training/print-on-demand?trs=${encodeURIComponent(trs)}`, '_blank');
    }

    function deleteSession() {
        const trs = (document.getElementById('TRS')?.value || '').trim();
        if (!trs || trs === 'NEW') {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Session Required',
                    text: 'Please select a training session to delete first!',
                    confirmButtonColor: '#004085'
                });
            } else {
                alert('Please select a training session to delete first!');
            }
            return;
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Delete Training Session?',
                text: `Are you sure you want to delete session [${trs}]? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="bi bi-trash mr-1"></i> Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    executeDelete(trs);
                }
            });
        } else if (confirm(`Are you sure you want to delete session [${trs}]?`)) {
            executeDelete(trs);
        }
    }

    function executeDelete(trs) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
            || document.querySelector('input[name="_token"]')?.value 
            || '{{ csrf_token() }}';

        const deleteUrl = @json(url('/api/training/session-status')) + `/${encodeURIComponent(trs)}`;
        fetch(deleteUrl, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted',
                        text: data.message || `Session [${trs}] deleted successfully.`,
                        confirmButtonColor: '#004085'
                    });
                } else {
                    alert(data.message || `Session [${trs}] deleted successfully.`);
                }
                if (typeof resetToDefaultState === 'function') {
                    resetToDefaultState();
                }
                performSearch(1);
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Delete Failed',
                        text: data.message || 'Failed to delete session.',
                        confirmButtonColor: '#dc2626'
                    });
                } else {
                    alert(data.message || 'Failed to delete session.');
                }
            }
        })
        .catch(err => {
            console.error("Delete Error:", err);
            alert("Delete failed: " + err.message);
        });
    }
</script>
