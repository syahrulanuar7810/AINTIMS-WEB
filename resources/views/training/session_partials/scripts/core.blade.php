<script>
    let isEditMode = false;
    let currentSessionData = null;
    let guidanceTimeout = null;
    let allRosterParticipants = [];

    /**
     * Pengawal Mod Transaksi untuk HG05 (NORMAL MODE / NEW MODE / EDIT MODE)
     * Mengemas kini lencana MODE pada User Info Card di bahagian atas mengikut fungsi button.
     */
    function setHg05Mode(mode, hasRecord = false) {
        const m = (mode || '').toUpperCase().trim();
        const modeBadgeEl = document.getElementById('page-mode-badge');
        const modeTextEl = document.getElementById('page-mode-text');
        const modeIconEl = document.getElementById('page-mode-icon');
        
        let displayMode = 'NORMAL MODE';
        let bg = '#15803d'; // Green untuk Normal View
        let border = '#22c55e';
        let iconClass = 'bi-display';

        if (m === 'NEW' || m === 'NEW MODE') {
            displayMode = 'NEW MODE';
            bg = '#0284c7'; // Sky Blue untuk New Session
            border = '#38bdf8';
            iconClass = 'bi-plus-circle';
        } else if (m === 'EDIT' || m === 'EDIT MODE' || m === 'UPDATE') {
            displayMode = 'EDIT MODE';
            bg = '#dc2626'; // Crimson Red untuk Edit Mode
            border = '#f87171';
            iconClass = 'bi-pencil-square';
        } else {
            displayMode = 'NORMAL MODE';
            bg = '#15803d';
            border = '#22c55e';
            iconClass = 'bi-display';
        }

        if (modeTextEl) modeTextEl.textContent = displayMode;
        if (modeBadgeEl) {
            modeBadgeEl.style.setProperty('background', bg, 'important');
            modeBadgeEl.style.setProperty('border-color', border, 'important');
            modeBadgeEl.style.setProperty('color', '#ffffff', 'important');
        }
        if (modeIconEl) {
            modeIconEl.className = 'bi ' + iconClass + ' mr-1.5';
        }
    }
    window.setHg05Mode = setHg05Mode;

    /**
     * Show Auto-Closing Notification Dialog (Executive Light Mode)
     */
    function showAutoCloseAlert(icon, title, text, timerMs = 2000) {
        if (typeof Swal !== 'undefined') {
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
    window.showAutoCloseAlert = showAutoCloseAlert;

    function showExecutiveToast(type, title, message, timerMs = 2000) {
        let toast = document.getElementById('hg05-auto-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'hg05-auto-toast';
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
    window.showExecutiveToast = showExecutiveToast;

    /**
     * Responsive Viewport Row Height Calculation (HG05 Full-Height Standard)
     */
    function adjustHg05RowHeight() {
        const rowEl = document.querySelector('.ht05-row');
        if (!rowEl) return;
        
        // Compensate for CSS zoom factor (e.g. 0.8) so calculated height scales to 100% viewport
        const zoom = parseFloat(document.documentElement.style.zoom) || 1;
        const rect = rowEl.getBoundingClientRect();
        const topOffset = rect.top;
        const viewportHeight = window.innerHeight;
        const remainingScreenHeight = viewportHeight - topOffset - 12;
        const compensatedHeight = remainingScreenHeight / zoom;
        
        if (compensatedHeight > 300) {
            rowEl.style.setProperty('height', compensatedHeight + 'px', 'important');
        }
    }

    // Force body overflow hidden to prevent page scrollbars (legacy VB6 look)
    document.body.style.overflow = 'hidden';
    
    // Register height resizing listeners
    window.addEventListener('resize', adjustHg05RowHeight);
    window.addEventListener('load', function() {
        adjustHg05RowHeight();
    });

    document.addEventListener('DOMContentLoaded', function() {
        // Legacy Date Range inputs Enter key handler
        $('#filterStartDate, #filterEndDate').on('keydown', function(e) {
            if (e.key === 'Enter') {
                performSearch(1);
            }
        });

        // Pulihkan sesi latihan aktif jika kembali dari HG13 melalui URL parameter (?trs=...) atau sessionStorage
        const urlParams = new URLSearchParams(window.location.search);
        let sessionToRestore = urlParams.get('trs') || urlParams.get('session');
        if (!sessionToRestore) {
            sessionToRestore = sessionStorage.getItem('hg05_active_session');
        }

        if (sessionToRestore) {
            sessionToRestore = String(sessionToRestore).trim();
            setTimeout(function() {
                if (typeof loadSessionDetails === 'function') {
                    loadSessionDetails(sessionToRestore);
                }
            }, 180);
        } else {
            setHg05Mode('NORMAL', false);
        }
    });
    
    // Trigger height recalculation early to guarantee sizing
    setTimeout(adjustHg05RowHeight, 50);

    let lastGuidanceTime = 0;

    function showFormGuidanceMessage(e) {
        if (!e) return;
        const now = Date.now();
        if (now - lastGuidanceTime < 1000) return; // Debounce fast clicks
        lastGuidanceTime = now;

        const x = e.pageX;
        const y = e.pageY;
        
        const bubble = document.createElement('div');
        bubble.className = 'click-guidance-bubble';
        bubble.style.position = 'absolute';
        bubble.style.zIndex = '9999';
        bubble.style.left = `${x - 130}px`; // Centered horizontally over the cursor
        bubble.style.top = `${y - 70}px`;  // Floating above the cursor
        bubble.style.backgroundColor = 'rgba(6, 95, 70, 0.85)'; // Forest green with 85% opacity
        bubble.style.border = '1px solid rgba(16, 185, 129, 0.4)';
        bubble.style.color = '#ffffff';
        bubble.style.padding = '12px';
        bubble.style.borderRadius = '6px';
        bubble.style.fontSize = '10.5px';
        bubble.style.fontWeight = '600';
        bubble.style.boxShadow = '0 6px 15px rgba(0,0,0,0.35)';
        bubble.style.pointerEvents = 'none'; // Allow click-throughs
        bubble.style.width = '260px'; // 10cm style format card length
        bubble.style.minHeight = '65px';
        bubble.style.display = 'flex';
        bubble.style.flexDirection = 'column';
        bubble.style.alignItems = 'center';
        bubble.style.justifyContent = 'center';
        bubble.style.textAlign = 'center';
        bubble.style.gap = '6px';
        bubble.style.opacity = '0';
        bubble.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        bubble.style.transform = 'translateY(5px)';
        
        bubble.innerHTML = `
            <i class="bi bi-info-circle-fill" style="color: #34d399; font-size: 16px;"></i>
            <span style="line-height: 1.4;">
                Please click <strong style="color: #34d399; text-decoration: underline;">"New"</strong> or select a training session to begin.
            </span>
        `;
        
        document.body.appendChild(bubble);
        
        // Force reflow
        bubble.offsetHeight;
        bubble.style.opacity = '1';
        bubble.style.transform = 'translateY(0)';
        
        setTimeout(() => {
            bubble.style.opacity = '0';
            bubble.style.transform = 'translateY(-5px)';
            setTimeout(() => {
                bubble.remove();
            }, 600); // Wait for the 0.6s transition to complete
        }, 1200); // Fully visible for 1.2 seconds
    }

    document.addEventListener('click', function(e) {
        if (isEditMode) return;
        
        const col2 = document.getElementById('colSessionSetup');
        const col3 = document.getElementById('colRosterDetails');
        
        if ((col2 && col2.contains(e.target)) || (col3 && col3.contains(e.target))) {
            // Do not trigger guidance when clicking main control buttons
            if (e.target.closest('#btnNew') || e.target.closest('#btnEdit') || e.target.closest('#btnSave') || e.target.closest('#btnDelete') || e.target.closest('#btnPrint')) {
                return;
            }
            showFormGuidanceMessage(e);
        }
    });

    function initNewSession() {
        isEditMode = true;
        setHg05Mode('NEW', false);
        sessionStorage.removeItem('hg05_active_session');
        
        // Reset and unlock form fields
        document.getElementById('hg05Form').reset();
        allRosterParticipants = [];
        renderRosterTable();
        
        const trsInput = document.getElementById('TRS');
        trsInput.value = 'NEW';
        trsInput.style.setProperty('background-color', '#16a34a', 'important');
        trsInput.style.setProperty('color', '#ffffff', 'important');
        trsInput.style.setProperty('font-weight', '700', 'important');
        trsInput.style.setProperty('text-align', 'center', 'important');
        
        // Reset summary KPIs
        if (document.getElementById('lblTarget')) document.getElementById('lblTarget').innerText = '0';
        if (document.getElementById('lblRegistered')) document.getElementById('lblRegistered').innerText = '0';
        if (document.getElementById('lblActual')) document.getElementById('lblActual').innerText = '0';

        const readonlyIds = ['TRS', 'TopicNo', 'paxGrade', 'paxPosition', 'paxDiv', 'paxDept', 'paxSect', 'paxSub'];
        document.querySelectorAll('#hg05Form .sap-input').forEach(el => {
            if(!readonlyIds.includes(el.id)) {
                el.classList.remove('sap-input-readonly');
                el.style.pointerEvents = 'auto';
                if(el.tagName === 'INPUT') el.readOnly = false;
                if(el.tagName === 'SELECT' || el.tagName === 'BUTTON') el.disabled = false;
            }
        });

        if (document.getElementById('chk_method_nr')) { document.getElementById('chk_method_nr').checked = false; document.getElementById('chk_method_nr').disabled = false; }
        if (document.getElementById('chk_method_prac')) { document.getElementById('chk_method_prac').checked = false; document.getElementById('chk_method_prac').disabled = false; }
        if (document.getElementById('chk_method_paper')) { document.getElementById('chk_method_paper').checked = false; document.getElementById('chk_method_paper').disabled = false; }
        if (document.getElementById('chk_method_ojt')) { document.getElementById('chk_method_ojt').checked = false; document.getElementById('chk_method_ojt').disabled = false; }
        if (document.getElementById('chk_method_tee')) { document.getElementById('chk_method_tee').checked = false; document.getElementById('chk_method_tee').disabled = false; }
        if (document.getElementById('EvaluationType')) document.getElementById('EvaluationType').value = '';
        
        document.getElementById('btnSave').disabled = false;
        document.getElementById('btnNew').disabled = true;
        document.getElementById('btnEdit').disabled = true;
        if (document.getElementById('btnDelete')) document.getElementById('btnDelete').disabled = true;
        if (document.getElementById('btnPrint')) document.getElementById('btnPrint').disabled = true;
        if (document.getElementById('btnSetupHandoutsQuiz')) {
            document.getElementById('btnSetupHandoutsQuiz').disabled = false;
            document.getElementById('btnSetupHandoutsQuiz').style.pointerEvents = 'auto';
        }
        const btnCancel = document.getElementById('btnCancel');
        if (btnCancel) btnCancel.style.display = 'inline-flex';
        
        // Show add participant section
        document.getElementById('addParticipantSection').classList.remove('d-none');
        // Default TrainingType to INTERNAL when creating a new session
        const trTypeEl = document.getElementById('TrainingType');
        if (trTypeEl) {
            trTypeEl.value = 'INTERNAL';
        }

        const ojtNo = document.getElementById('OJTNo');
        const btnSearchOJT = document.getElementById('btnSearchOJT');
        if (ojtNo) {
            ojtNo.readOnly = false;
            ojtNo.classList.remove('sap-input-readonly');
        }
        if (btnSearchOJT) {
            btnSearchOJT.disabled = false;
            btnSearchOJT.classList.remove('sap-input-readonly');
        }

        handleTrainingTypeChange();
        if (typeof handleTrainerTypeChange === 'function') handleTrainerTypeChange();
    }
    
    function enableEditMode() {
        if (!currentSessionData || !currentSessionData.training || !currentSessionData.training.TRS) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Session Required',
                    text: 'Please select a training session from the list first!',
                    confirmButtonColor: '#004085'
                });
            } else {
                alert('Please select a training session first!');
            }
            return;
        }
        isEditMode = true;
        setHg05Mode('EDIT', true);
        
        const readonlyIds = ['TRS', 'TopicNo', 'paxGrade', 'paxPosition', 'paxDiv', 'paxDept', 'paxSect', 'paxSub'];
        document.querySelectorAll('#hg05Form .sap-input').forEach(el => {
            if(!readonlyIds.includes(el.id)) {
                el.classList.remove('sap-input-readonly');
                el.style.pointerEvents = 'auto';
                if(el.tagName === 'INPUT') el.readOnly = false;
                if(el.tagName === 'SELECT' || el.tagName === 'BUTTON') el.disabled = false;
            }
        });

        const ojtNo = document.getElementById('OJTNo');
        const btnSearchOJT = document.getElementById('btnSearchOJT');
        const curType = document.getElementById('TrainingType')?.value;
        if (curType === 'OJT' || !curType) {
            if (ojtNo) {
                ojtNo.readOnly = false;
                ojtNo.classList.remove('sap-input-readonly');
            }
            if (btnSearchOJT) {
                btnSearchOJT.disabled = false;
                btnSearchOJT.classList.remove('sap-input-readonly');
            }
        }

        if (document.getElementById('chk_method_nr')) document.getElementById('chk_method_nr').disabled = false;
        if (document.getElementById('chk_method_prac')) document.getElementById('chk_method_prac').disabled = false;
        if (document.getElementById('chk_method_paper')) document.getElementById('chk_method_paper').disabled = false;
        if (document.getElementById('chk_method_ojt')) document.getElementById('chk_method_ojt').disabled = false;
        if (document.getElementById('chk_method_tee')) document.getElementById('chk_method_tee').disabled = false;
        
        document.getElementById('btnSave').disabled = false;
        document.getElementById('btnNew').disabled = true;
        document.getElementById('btnEdit').disabled = true;
        if (document.getElementById('btnDelete')) document.getElementById('btnDelete').disabled = true;
        if (document.getElementById('btnPrint')) document.getElementById('btnPrint').disabled = true;
        const btnCancel = document.getElementById('btnCancel');
        if (btnCancel) btnCancel.style.display = 'inline-flex';
        
        document.getElementById('addParticipantSection').classList.remove('d-none');
        clearPaxFields();
        
        handleTrainingTypeChange(true);
        if (typeof handleTrainerTypeChange === 'function') handleTrainerTypeChange();
        renderRosterTable();
    }

    function resetToDefaultState() {
        currentSessionData = null;
        isEditMode = false;
        allRosterParticipants = [];
        setHg05Mode('NORMAL', false);
        sessionStorage.removeItem('hg05_active_session');

        const form = document.getElementById('hg05Form');
        if (form) form.reset();

        const trsInput = document.getElementById('TRS');
        if (trsInput) {
            trsInput.value = '';
            trsInput.style.removeProperty('background-color');
            trsInput.style.removeProperty('color');
            trsInput.style.removeProperty('font-weight');
            trsInput.style.removeProperty('text-align');
        }

        const clearFields = ['OJTNo', 'TopicNo', 'TName', 'TSDate', 'TEDate', 'TSTime', 'TETime', 'Venue', 'TrainerFee', 'TrainerEmpNo', 'TrainerNameInt', 'TrainerNameExt', 'TrainerSalutation', 'TrainerField', 'EvaluationType'];
        clearFields.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });

        const targetEl = document.getElementById('Target');
        if (targetEl) targetEl.value = '0';

        const trainingType = document.getElementById('TrainingType');
        if (trainingType) trainingType.value = '';
        document.getElementById('hg05CatalogControls')?.classList.add('d-none');
        clearHg05CatalogResults();
        hg05TopicDetailSequence++;

        const budgetCat = document.getElementById('BudgetCategory');
        if (budgetCat) budgetCat.value = '';

        const trainerType = document.getElementById('TrainerType');
        if (trainerType) trainerType.value = '';

        const teeReq = document.getElementById('TEERequired');
        if (teeReq) teeReq.value = 'NO';

        ['chk_method_nr', 'chk_method_prac', 'chk_method_paper', 'chk_method_ojt', 'chk_method_tee'].forEach(id => {
            const chk = document.getElementById(id);
            if (chk) {
                chk.checked = false;
                chk.disabled = true;
            }
        });

        document.querySelectorAll('#hg05Form .sap-input').forEach(el => {
            el.classList.add('sap-input-readonly');
            if (el.tagName === 'INPUT') el.readOnly = true;
            if (el.tagName === 'SELECT' || el.tagName === 'BUTTON') el.disabled = true;
        });

        const btnSearchOJT = document.getElementById('btnSearchOJT');
        if (btnSearchOJT) {
            btnSearchOJT.disabled = true;
            btnSearchOJT.classList.add('sap-input-readonly');
        }

        // Toolbar buttons
        if (document.getElementById('btnCancel')) document.getElementById('btnCancel').style.display = 'none';
        if (document.getElementById('btnNew')) document.getElementById('btnNew').disabled = false;
        if (document.getElementById('btnEdit')) document.getElementById('btnEdit').disabled = true;
        if (document.getElementById('btnSave')) document.getElementById('btnSave').disabled = true;
        if (document.getElementById('btnDelete')) document.getElementById('btnDelete').disabled = true;
        if (document.getElementById('btnPrint')) document.getElementById('btnPrint').disabled = true;
        if (document.getElementById('btnSetupHandoutsQuiz')) {
            document.getElementById('btnSetupHandoutsQuiz').disabled = false;
            document.getElementById('btnSetupHandoutsQuiz').style.pointerEvents = 'auto';
        }

        // Reset KPIs
        if (document.getElementById('lblTarget')) document.getElementById('lblTarget').innerText = '0';
        if (document.getElementById('lblRegistered')) document.getElementById('lblRegistered').innerText = '0';
        if (document.getElementById('lblActual')) document.getElementById('lblActual').innerText = '0';

        if (typeof handleTrainerTypeChange === 'function') handleTrainerTypeChange();

        // Reset Roster Table
        const rosterBody = document.getElementById('rosterBody');
        if (rosterBody) {
            rosterBody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted font-italic">Select a training session on the left to view details.</td></tr>';
        }
        const rosterBadge = document.getElementById('rosterCountBadge');
        if (rosterBadge) rosterBadge.innerText = '0 Participants';
        const totalFooterCount = document.getElementById('lblRosterTotalCount');
        if (totalFooterCount) totalFooterCount.textContent = '0';
        if (typeof clearPaxFields === 'function') clearPaxFields();

        // Clear active session highlight in list
        document.querySelectorAll('.session-list-item').forEach(item => {
            item.classList.remove('active');
            item.style.backgroundColor = '';
            item.style.boxShadow = '';
        });

        if (typeof clearPaxFields === 'function') clearPaxFields();
    }

    function disableEditMode() {
        isEditMode = false;
        
        const btnCancel = document.getElementById('btnCancel');
        if (btnCancel) btnCancel.style.display = 'none';
        if (document.getElementById('btnSave')) document.getElementById('btnSave').disabled = true;
        if (document.getElementById('btnNew')) document.getElementById('btnNew').disabled = false;
        const hasSession = !!(currentSessionData && currentSessionData.training && currentSessionData.training.TRS && currentSessionData.training.TRS !== 'NEW');
        if (document.getElementById('btnEdit')) document.getElementById('btnEdit').disabled = !hasSession;
        if (document.getElementById('btnDelete')) document.getElementById('btnDelete').disabled = !hasSession;
        if (document.getElementById('btnPrint')) document.getElementById('btnPrint').disabled = !hasSession;
        if (document.getElementById('btnSetupHandoutsQuiz')) {
            document.getElementById('btnSetupHandoutsQuiz').disabled = !hasSession;
            document.getElementById('btnSetupHandoutsQuiz').style.pointerEvents = hasSession ? 'auto' : 'none';
        }

        document.querySelectorAll('#hg05Form .sap-input').forEach(el => {
            el.classList.add('sap-input-readonly');
            if (el.tagName === 'INPUT') el.readOnly = true;
            if (el.tagName === 'SELECT' || el.tagName === 'BUTTON') el.disabled = true;
        });

        if (document.getElementById('chk_method_nr')) document.getElementById('chk_method_nr').disabled = true;
        if (document.getElementById('chk_method_prac')) document.getElementById('chk_method_prac').disabled = true;
        if (document.getElementById('chk_method_paper')) document.getElementById('chk_method_paper').disabled = true;
        if (document.getElementById('chk_method_ojt')) document.getElementById('chk_method_ojt').disabled = true;
        if (document.getElementById('chk_method_tee')) document.getElementById('chk_method_tee').disabled = true;

        clearPaxFields();
    }

    function cancelEditMode() {
        disableEditMode();
        
        const prevTrs = (currentSessionData && currentSessionData.training && currentSessionData.training.TRS && currentSessionData.training.TRS !== 'NEW') 
            ? currentSessionData.training.TRS 
            : '';

        if (prevTrs) {
            loadSessionDetails(prevTrs);
        } else {
            resetToDefaultState();
        }
    }
    
</script>
