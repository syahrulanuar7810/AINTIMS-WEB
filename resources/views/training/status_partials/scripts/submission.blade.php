<script>
    function hasOtherDetailsChanged() {
        if (!originalSessionData) return false;
        
        const s = originalSessionData;
        if ($('#TName').val() !== (s.TName || '')) return true;
        if ($('#TSDate').val() !== (s.TSDate ? s.TSDate.substring(0, 10) : '')) return true;
        if ($('#TEDate').val() !== (s.TEDate ? s.TEDate.substring(0, 10) : '')) return true;
        if ($('#TSTime').val() !== (s.TSTime ? s.TSTime.substring(0, 5) : '')) return true;
        if ($('#TETime').val() !== (s.TETime ? s.TETime.substring(0, 5) : '')) return true;
        if ($('#Venue').val() !== (s.Venue || '')) return true;
        if ($('#TrainerType').val() !== (s.TrainerType === 'EX' || s.TrainerType === 'EXI' ? 'EXTERNAL' : 'INTERNAL')) return true;
        if ($('#Trainer').val() !== (s.TrainerCode || s.Trainer || '')) return true;
        if ($('#TrainerName').val() !== (s.resolvedTrainerName || s.TrainerName || s.Trainer || '')) return true;
        if ((parseInt($('#Target').val()) || 1) !== (parseInt(s.Target) || 1)) return true;
        if ($('#TEE_Status').val() !== (s.TEE_Status === 'Yes' ? 'Yes' : 'No')) return true;
        if ($('#BudgetCategory').val() !== (s.BudgetCategory || '')) return true;
        if ((parseFloat($('#TrainerFee').val()) || 0) !== (parseFloat(s.TrainerFee) || 0)) return true;

        // Check roster changes
        const currentRosterJSON = JSON.stringify((sessionRoster || []).map(p => p.empno).sort());
        if (originalRosterJSON !== currentRosterJSON) return true;

        return false;
    }

    // Save Session via AJAX (Prompts E-Sign ONLY if non-status details changed)
    function submitStatusForm() {
        const trs = $('#TRS').val();
        if (!trs) return;

        const statusVal = $('#Status').val();
        if ((statusVal === 'CANCEL' || statusVal === 'CANCELLED') && !$('#CancelReason').val().trim()) {
            showAlert('warning', 'Validation Error', 'Please enter a cancellation reason.');
            return;
        }
        if (statusVal === 'POSTPONED' && !$('#PostponedDate').val()) {
            showAlert('warning', 'Validation Error', 'Please select a new postponed date.');
            return;
        }

        const performSave = function() {
            window.startProcessing('SAVING RECORDS...', 'Updating session details & participant list in databases...');

            const trainerTypeVal = $('#TrainerType').val();
            let trainerVal = $('#Trainer').val().trim();
            const trainerNameVal = $('#TrainerName').val().trim();
            if (trainerTypeVal === 'EXTERNAL' && (!trainerVal || trainerVal === 'EXTERNAL') && trainerNameVal) {
                trainerVal = trainerNameVal;
            }

            // Gather roster values
            const payload = {
                _token: '{{ csrf_token() }}',
                TName: $('#TName').val(),
                TSDate: $('#TSDate').val(),
                TEDate: $('#TEDate').val(),
                TSTime: $('#TSTime').val(),
                TETime: $('#TETime').val(),
                Venue: $('#Venue').val(),
                TrainerType: trainerTypeVal,
                Trainer: trainerVal,
                TrainerName: trainerNameVal,
                Target: parseInt($('#Target').val()) || 1,
                Status: $('#Status').val(),
                CancelReason: $('#CancelReason').val(),
                PostponedDate: $('#PostponedDate').val(),
                TEE_Status: $('#TEE_Status').val(),
                BudgetCategory: $('#BudgetCategory').val(),
                TrainerFee: parseFloat($('#TrainerFee').val()) || 0,
                participants: sessionRoster,
                esign_purpose: $('input[name="esign_purpose"]').val() || ''
            };

            $.ajax({
                url: `/api/training/session-status/${trs}/store`,
                method: 'POST',
                data: payload,
                success: function(res) {
                    window.stopProcessing();
                    disableEdit();
                    performFilter();
                    loadSessionDetails(trs);
                    showAlert('success', 'Session Saved', res.message || 'Training session status updated successfully.');
                },
                error: function(xhr) {
                    window.stopProcessing();
                    showAlert('danger', 'Save Failed', xhr.responseJSON?.message || 'Error occurred while saving session status.');
                }
            });
        };

        // GAMP 5 Compliance: Re-authorization (E-Sign password) is ONLY required when modifying session details/participants.
        // Changing Session Status alone (e.g. OPEN -> CONFIRMED) saves directly without re-entering password.
        if (hasOtherDetailsChanged()) {
            const actionText = `Update Training Session Details & Participants: ${trs}`;
            window.showESign(actionText, performSave);
        } else {
            performSave();
        }
    }

    // Delete Session via AJAX (Prompts E-Sign first)
    function deleteCurrentSession() {
        const trs = $('#TRS').val();
        if (!trs) {
            showAlert('warning', 'Session Required', 'Please select a session first!');
            return;
        }

        const status = $('#Status').val();
        if (status === 'CLOSED' || status === 'CONCLUDED') {
            showAlert('danger', 'Delete Suspended', 'Delete Suspended: Status is already CLOSED/CONCLUDED.');
            return;
        }

        window.showESign(`Delete Session: ${trs}`, function() {
            window.startProcessing('DELETING SESSION...', 'Permanently removing session from databases...');

            $.ajax({
                url: `/api/training/session-status/${trs}`,
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(res) {
                    window.stopProcessing();
                    window.showElegantConfirm('DELETED SUCCESSFUL', res.message || 'Session removed successfully.', function() {
                        currentSessionTRS = '';
                        resetForm();
                        performFilter();
                    });
                },
                error: function(xhr) {
                    window.stopProcessing();
                    showAlert('danger', 'Delete Failed', xhr.responseJSON?.message || 'Failed to delete training session.');
                }
            });
        });
    }

    // Print session report
    function printSessionReport() {
        const trs = $('#TRS').val();
        if (!trs) {
            showAlert('warning', 'Session Required', 'Please select a session to print first!');
            return;
        }
        
        // Open print view in new window
        window.open(`/training/print-on-demand?trs=${trs}`, '_blank');
    }

    // Reset Form Fields
    function resetForm() {
        $('#hg07Form').trigger('reset');
        $('#lblTrainerCode').text('Trainer Emp No');
        $('#TrainerName').val('');
        $('#lblTarget').text('0');
        $('#lblRegistered').text('0');
        $('#lblActual').text('0');
        $('#rosterCountBadge').text('0 Pax');
        $('#rosterBody').html('<tr><td colspan="4" class="text-center py-4 text-muted font-italic">Select a training session on the left to view participants.</td></tr>');
        sessionRoster = [];
        disableEdit();
        $('#btnQR').prop('disabled', true);
        updateDateLabels();
        updateStatusDependentFields();
    }


</script>
