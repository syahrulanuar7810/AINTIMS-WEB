<script>
    // Assessment & Filter States
    let currentRosterFilter = 'ALL';
    let rosterSearchQuery = '';

    window.onRosterSearchInput = function(val) {
        rosterSearchQuery = (val || '').trim().toLowerCase();
        renderParticipants();
    };

    function setRosterFilter(filter) {
        currentRosterFilter = filter;
        $('#filterTabAll, #filterTabPending, #filterTabVerified').removeClass('active');
        if (filter === 'ALL') $('#filterTabAll').addClass('active');
        if (filter === 'PENDING') $('#filterTabPending').addClass('active');
        if (filter === 'VERIFIED') $('#filterTabVerified').addClass('active');
        renderParticipants();
    }
    window.setRosterFilter = setRosterFilter;

    function getSessionAssessmentFlags() {
        const hasQuiz = Boolean(
            (window.currentSessionAssessment && window.currentSessionAssessment.has_quiz) || 
            $('#chk_method_paper').is(':checked') ||
            window.currentSessionHasQuiz
        );
        const hasOjt = Boolean(
            (window.currentSessionAssessment && window.currentSessionAssessment.has_ojt) || 
            $('#chk_method_ojt').is(':checked') || 
            ($('#display_ojt_no').val() && $('#display_ojt_no').val().trim() !== '')
        );
        const hasTee = Boolean(
            (window.currentSessionAssessment && window.currentSessionAssessment.has_tee) || 
            $('#chk_method_tee').is(':checked') || 
            ($('#display_tee_status').val() === 'Yes')
        );
        return { hasQuiz, hasOjt, hasTee };
    }

    function updateAssessmentPills(flags) {
        $('#pillAssessmentQuiz').toggle(flags.hasQuiz);
        $('#pillAssessmentOjt').toggle(flags.hasOjt);
        $('#pillAssessmentTee').toggle(flags.hasTee);
        const hasAny = flags.hasQuiz || flags.hasOjt || flags.hasTee;
        $('#pillAssessmentNone').toggle(!hasAny);
    }

    function getFilteredParticipants() {
        return participants.map((p, idx) => ({ ...p, _realIndex: idx })).filter(p => {
            const isVer = p.is_verified || p.verification_status === 'Ready For Final Verification By TnD' || p.verification_status === 'VERIFIED';
            if (currentRosterFilter === 'VERIFIED' && !isVer) return false;
            if (currentRosterFilter === 'PENDING' && isVer) return false;

            if (rosterSearchQuery) {
                const emp = (p.emp_no || '').toLowerCase();
                const name = (p.emp_name || '').toLowerCase();
                const dept = (p.dept_code || '').toLowerCase();
                if (!emp.includes(rosterSearchQuery) && !name.includes(rosterSearchQuery) && !dept.includes(rosterSearchQuery)) {
                    return false;
                }
            }
            return true;
        });
    }

    /**
     * Render Participant list with FREE SCROLL (NO PAGINATION) and DYNAMIC COLUMNS
     */
    function renderParticipants() {
        const body = document.querySelector('#attendanceTableBody');
        if (!body) return;

        const flags = getSessionAssessmentFlags();
        updateAssessmentPills(flags);

        // Update column headers visibility
        $('#th_quiz_col').toggle(flags.hasQuiz);
        $('#th_ojt_col').toggle(flags.hasOjt);
        $('#th_tee_col').toggle(flags.hasTee);

        // Calculate summary counts
        let actualCount = 0;
        let pendingCount = 0;
        let verifiedCount = 0;

        participants.forEach(p => {
            if (p.is_attended) actualCount++;
            const isVer = p.is_verified || p.verification_status === 'Ready For Final Verification By TnD' || p.verification_status === 'VERIFIED';
            if (isVer) {
                verifiedCount++;
            } else {
                pendingCount++;
            }
        });

        $('#cnt_all').text(participants.length);
        $('#cnt_pending').text(pendingCount);
        $('#cnt_verified').text(verifiedCount);
        $('#lblActual').text(actualCount);
        $('#lblAttendedCount').text(actualCount);
        $('#total_count').text(participants.length);

        const filtered = getFilteredParticipants();
        $('#lblRosterCountInfo').text(`Showing all ${filtered.length} of ${participants.length} participants (Free Scroll)`);

        // Compute empty colspan dynamically
        let totalCols = 6; // EMP NO, NAME, DEPT, ATTENDANCE, CLOCK-IN, ACTIONS
        if (flags.hasQuiz) totalCols++;
        if (flags.hasOjt) totalCols++;
        if (flags.hasTee) totalCols++;

        body.innerHTML = '';
        if (filtered.length === 0) {
            body.innerHTML = `<tr><td colspan="${totalCols}" class="text-center py-4 text-muted font-italic" style="font-size: 11px;">No participants match the selected filter.</td></tr>`;
            return;
        }

        const currentTRS = (document.getElementById('display_trs') ? document.getElementById('display_trs').value : (typeof currentSessionTRS !== 'undefined' ? currentSessionTRS : '')).trim();

        // RENDER ALL ROWS DIRECTLY (FREE SCROLL)
        filtered.forEach(p => {
            const index = p._realIndex;
            const isVer = p.is_verified || p.verification_status === 'VERIFIED' || p.verification_status === 'Ready For Final Verification By TnD';
            const isAbsent = p.is_absent || p.status === 'Absent';

            // 1. Attendance Badge
            let statusBadge = `<span class="badge font-weight-bold" style="background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 9px; padding: 2.5px 5px;"><i class="bi bi-dash-circle"></i> NO RECORD</span>`;
            if (isAbsent) {
                statusBadge = `<span class="badge font-weight-bold" style="background-color: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; font-size: 9px; padding: 2.5px 5px;"><i class="bi bi-x-circle-fill"></i> ABSENT</span>`;
            } else if (p.is_attended || p.is_attended_qr) {
                statusBadge = `<span class="badge font-weight-bold" style="background-color: #dcfce7; color: #14532d; border: 1px solid #15803d; font-size: 9px; padding: 2.5px 5px;"><i class="bi bi-check-circle-fill"></i> ATTENDED</span>`;
            }

            // 2. Attendance Clock-in Time
            const clockingDisplay = (p.is_attended && p.clock_in_time) 
                ? `<span class="badge font-weight-bold" style="font-size: 9.5px; padding: 2px 5px; font-family: monospace; background-color: #f1f5f9; color: #004085; border: 1px solid #cbd5e1; border-radius: 4px;"><i class="bi bi-clock mr-0.5"></i>${p.clock_in_time}</span>` 
                : `<span class="text-muted font-weight-semibold" style="font-size: 10px;">N/A</span>`;

            // 3. Dynamic Column: QUIZ RESULT & MARKS
            let quizCellHtml = '';
            if (flags.hasQuiz) {
                let qContent = `<span class="text-muted" style="font-size: 10px;">-</span>`;
                if (p.is_attended) {
                    const hasOnlinePct = (p.online_quiz_pct !== null && p.online_quiz_pct !== undefined);
                    const hasManualScore = (p.quiz_score !== null && p.quiz_score !== undefined && p.quiz_score !== '');
                    
                    if (hasOnlinePct || hasManualScore) {
                        const pctVal = hasOnlinePct ? p.online_quiz_pct : p.quiz_score;
                        // Hormati keputusan portal (quiz_remarks seperti "PASSED"/"NOT PASSED") jika ada;
                        // jika tiada, guna heuristik >= 80 untuk skor manual.
                        const remarksUpper = String(p.quiz_remarks || '').toUpperCase();
                        const remarksIsPass = remarksUpper.indexOf('NOT PASSED') !== -1 || remarksUpper.indexOf('FAIL') !== -1
                            ? false
                            : (remarksUpper.indexOf('PASSED') !== -1 || remarksUpper.indexOf('PASS') !== -1 ? true : null);
                        const isPass = (remarksIsPass !== null) ? remarksIsPass
                            : (p.online_quiz_status === 'PASSED' || pctVal >= 80);
                        const trials = p.quiz_trials ? p.quiz_trials : 1;
                        const tryLabel = trials > 1 ? `${trials} tries` : `1 try`;
                        
                        qContent = `
                            <div class="d-flex flex-column align-items-center" style="gap: 1.5px; line-height: 1.1;">
                                <span class="badge font-weight-bold" style="background-color: ${isPass ? '#dcfce7' : '#fef2f2'}; color: ${isPass ? '#14532d' : '#991b1b'}; border: 1px solid ${isPass ? '#15803d' : '#fca5a5'}; font-size: 9.5px; padding: 2px 5px; border-radius: 4px;">
                                    <i class="bi ${isPass ? 'bi-patch-check-fill' : 'bi-x-circle-fill'}"></i> ${pctVal}% • ${isPass ? 'PASS' : 'FAIL'}
                                </span>
                                <div class="d-flex align-items-center" style="gap: 4px; font-size: 8.5px;">
                                    <span class="font-weight-bold text-muted">${tryLabel}</span>
                                    <button type="button" class="btn btn-link p-0 font-weight-bold text-primary" onclick="printQuizSheet('${currentTRS}', '${p.emp_no}')" title="Print Quiz Details with Marks" style="font-size: 8.5px; text-decoration: none;">
                                        <i class="bi bi-printer"></i> Print
                                    </button>
                                </div>
                            </div>
                        `;
                    } else if (p.online_quiz_status === 'UNFINALIZED') {
                        qContent = `<span class="badge font-weight-bold" style="background-color: #fff7ed; color: #c2410c; border: 1px solid #fdba74; font-size: 8.5px; padding: 2px 5px;"><i class="bi bi-hourglass-split"></i> IN PROGRESS</span>`;
                    } else {
                        qContent = `<span class="badge font-weight-bold" style="background-color: #fffbeb; color: #b45309; border: 1px dashed #f59e0b; font-size: 8.5px; padding: 2px 5px;" title="Online Quiz configured, awaiting participant attempt"><i class="bi bi-pencil-square mr-0.5"></i> PENDING QUIZ</span>`;
                    }
                }
                quizCellHtml = `<td class="text-center align-middle">${qContent}</td>`;
            }

            // 4. Dynamic Column: OJT JOB OBSERVATION (7-DAY)
            let ojtCellHtml = '';
            const trsSafe = (currentTRS && !['-', 'NONE', 'N/A', 'NULL'].includes(currentTRS.toUpperCase())) ? currentTRS : 'DIRECT-KEYIN';
            const topicSafe = (document.getElementById('display_tname')?.value || '').trim();
            const obsFormBaseUrl = `/observation/form?trs=${encodeURIComponent(trsSafe)}&emp_no=${encodeURIComponent(p.emp_no)}&topic=${encodeURIComponent(topicSafe)}`;

            if (flags.hasOjt) {
                let ojtContent = `<span class="badge badge-light text-muted border" style="font-size: 8px;">WAITING ATTENDANCE</span>`;
                if (p.is_attended) {
                    const ojtSt = (p.ojt_status || '').trim().toUpperCase();
                    if (ojtSt === 'COMPETENT' || ojtSt === 'PASSED' || ojtSt === 'PASS') {
                        ojtContent = `
                            <div class="d-flex flex-column align-items-center" style="gap: 1.5px; line-height: 1.1;">
                                <span class="badge font-weight-bold" style="background-color: #dcfce7; color: #14532d; border: 1px solid #15803d; font-size: 9px; padding: 2px 5px; border-radius: 4px;">
                                    <i class="bi bi-shield-check"></i> COMPETENT ${p.ojt_score ? '(' + p.ojt_score + '%)' : ''}
                                </span>
                                <a href="${obsFormBaseUrl}&mode=print" target="_blank" class="font-weight-bold text-primary" style="font-size: 8.5px; text-decoration: none;">
                                    <i class="bi bi-printer"></i> 2-Page Form
                                </a>
                            </div>
                        `;
                    } else if (ojtSt === 'NOT YET COMPETENT' || ojtSt === 'FAILED' || ojtSt === 'RETRAINING') {
                        ojtContent = `
                            <div class="d-flex flex-column align-items-center" style="gap: 1.5px; line-height: 1.1;">
                                <span class="badge font-weight-bold" style="background-color: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; font-size: 9px; padding: 2px 5px; border-radius: 4px;">
                                    <i class="bi bi-exclamation-triangle-fill"></i> RETRAINING
                                </span>
                                <a href="${obsFormBaseUrl}&mode=print" target="_blank" class="font-weight-bold text-danger" style="font-size: 8.5px; text-decoration: none;">
                                    <i class="bi bi-printer"></i> 2-Page Form
                                </a>
                            </div>
                        `;
                    } else {
                        // Pending supervisor observation within 7 working days
                        const dLeft = (typeof p.ojt_days_left !== 'undefined') ? p.ojt_days_left : 7;
                        const isOverdue = dLeft < 0;
                        const badgeStyle = isOverdue 
                            ? 'background-color: #fef2f2; color: #991b1b; border: 1.5px solid #fca5a5;'
                            : 'background-color: #fffbeb; color: #b45309; border: 1.5px solid #fcd34d;';
                        const countdownText = isOverdue ? `OVERDUE (${Math.abs(dLeft)}d)` : `PENDING [${dLeft}d left]`;

                        ojtContent = `
                            <div class="d-flex flex-column align-items-center" style="gap: 1.5px; line-height: 1.1;">
                                <span class="badge font-weight-bold" style="${badgeStyle} font-size: 8.5px; padding: 2px 5px; border-radius: 4px;">
                                    <i class="bi ${isOverdue ? 'bi-exclamation-octagon-fill' : 'bi-stopwatch'}"></i> ${countdownText}
                                </span>
                                <a href="${obsFormBaseUrl}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-1 font-weight-bold" style="font-size: 8px; height: 17px; line-height: 15px;">
                                    <i class="bi bi-clipboard-check"></i> Assess Form
                                </a>
                            </div>
                        `;
                    }
                }
                ojtCellHtml = `<td class="text-center align-middle">${ojtContent}</td>`;
            }

            // 5. Dynamic Column: 6-MONTH TEE (EVALUATION)
            let teeCellHtml = '';
            if (flags.hasTee) {
                let teeContent = `<span class="badge badge-light text-muted border" style="font-size: 8px;">WAITING ATTENDANCE</span>`;
                if (p.is_attended) {
                    const teeSt = (p.tee_status || '').trim().toUpperCase();
                    if (teeSt === 'EVALUATED' || teeSt === 'VERIFIED BY TND' || teeSt === 'CLOSED') {
                        const scoreDisplay = p.tee_score ? `(${p.tee_score}%)` : '';
                        teeContent = `
                            <div class="d-flex flex-column align-items-center" style="gap: 1.5px; line-height: 1.1;">
                                <span class="badge font-weight-bold" style="background-color: #dcfce7; color: #14532d; border: 1px solid #15803d; font-size: 9px; padding: 2px 5px; border-radius: 4px;">
                                    <i class="bi bi-award-fill"></i> EFFECTIVE ${scoreDisplay}
                                </span>
                                <a href="/evaluations/${p.tee_teid || ''}/print" target="_blank" class="font-weight-bold text-primary" style="font-size: 8.5px; text-decoration: none;">
                                    <i class="bi bi-printer"></i> Print TEE
                                </a>
                            </div>
                        `;
                    } else if (p.tee_in_obs) {
                        const mLeft = p.tee_months_left || 6;
                        teeContent = `
                            <div class="d-flex flex-column align-items-center" style="gap: 1px; line-height: 1.1;">
                                <span class="badge font-weight-bold text-white" style="background-color: #6366f1; border: 1px solid #4f46e5; font-size: 8.5px; padding: 2px 5px; border-radius: 4px;">
                                    <i class="bi bi-calendar-check"></i> OBS [${mLeft} mos left]
                                </span>
                                <span class="text-muted" style="font-size: 7.5px;">Due: ${p.tee_duedate || '6 Months'}</span>
                            </div>
                        `;
                    } else {
                        // Due for evaluation or overdue
                        const dLeft = p.tee_days_left || 7;
                        const isOverdue = p.tee_is_overdue || (dLeft < 0);
                        teeContent = `
                            <div class="d-flex flex-column align-items-center" style="gap: 1.5px; line-height: 1.1;">
                                <span class="badge font-weight-bold" style="background-color: ${isOverdue ? '#fef2f2' : '#fffbeb'}; color: ${isOverdue ? '#991b1b' : '#b45309'}; border: 1.5px solid ${isOverdue ? '#fca5a5' : '#fcd34d'}; font-size: 8.5px; padding: 2px 5px; border-radius: 4px;">
                                    <i class="bi bi-bell-fill"></i> ${isOverdue ? 'OVERDUE' : 'DUE FOR EVAL'}
                                </span>
                                <a href="/evaluations/${p.tee_teid || ''}/evaluate" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-1 font-weight-bold" style="font-size: 8px; height: 17px; line-height: 15px;">
                                    <i class="bi bi-pencil"></i> Evaluate
                                </a>
                            </div>
                        `;
                    }
                }
                teeCellHtml = `<td class="text-center align-middle">${teeContent}</td>`;
            }

            // 6. Verification Status & Action Buttons
            const verBadge = isVer
                ? `<span class="badge font-weight-bold" style="background-color: #f0fdf4 !important; color: #15803d !important; border: 1.5px solid #16a34a !important; font-size: 8.5px; padding: 2px 5px; border-radius: 4px;"><i class="bi bi-patch-check-fill mr-0.5"></i> ACKNOWLEDGED</span>`
                : `<span class="badge font-weight-bold" style="background-color: #fef3c7 !important; color: #92400e !important; border: 1px solid #fcd34d !important; font-size: 8.5px; padding: 2px 5px; border-radius: 4px;"><i class="bi bi-clock-history mr-0.5"></i> PENDING</span>`;

            const actionBtn = `
                <button type="button" class="btn btn-xs ${isVer ? 'btn-success' : 'btn-primary'} font-weight-bold" onclick="handleParticipantAcknowledgeClick(${index})" style="font-size: 8.5px; padding: 2px 6px; border-radius: 4px;" title="${isVer ? 'Status: Acknowledged by TnD' : 'Click to Acknowledge Participant'}">
                    <i class="bi ${isVer ? 'bi-check-circle-fill' : 'bi-shield-check'}"></i> ${isVer ? 'Acknowledged' : 'Acknowledge'}
                </button>
                <button type="button" class="btn btn-xs font-weight-bold ml-1" style="font-size: 8.5px; background-color: #ffffff; color: #dc2626; border: 1px solid #dc2626; padding: 2px 5px; border-radius: 4px;" title="${isAbsent ? 'Restore Participant' : 'Mark as Absent'}" onclick="markParticipantAbsent(${index})">
                    <i class="bi ${isAbsent ? 'bi-arrow-counterclockwise' : 'bi-trash'}"></i>
                </button>
            `;

            const row = document.createElement('tr');
            if (isAbsent) {
                row.style.cssText = "background-color: #fef2f2 !important; border-left: 3px solid #ef4444 !important; opacity: 0.85;";
            } else if (isVer) {
                row.style.cssText = "background-color: #f0fdf4 !important; border-left: 3px solid #15803d !important;";
            }

            const nameCell = `
                <div class="d-flex flex-column" style="line-height: 1.2;">
                    <span class="font-weight-bold" style="font-size: 10.5px; color: ${isAbsent ? '#991b1b' : (isVer ? '#14532d' : '#0f172a')};">
                        ${isVer ? '<i class="bi bi-patch-check-fill text-success mr-0.5"></i>' : ''}${p.emp_name}
                    </span>
                    <span class="text-muted" style="font-size: 8.5px;">
                        ${p.position || '-'} • Sup: <strong class="text-dark">${p.supervisor_name || 'Assigned in SY_0100'}</strong>
                    </span>
                </div>
            `;

            row.innerHTML = `
                <td class="font-weight-bold text-monospace align-middle" style="font-size: 10.5px; color: #004085 !important;">${p.emp_no}</td>
                <td class="align-middle">${nameCell}</td>
                <td class="font-weight-semibold align-middle" style="font-size: 10px; color: #334155 !important;">${p.dept_code || '-'}</td>
                <td class="text-center align-middle">${statusBadge}</td>
                <td class="text-center align-middle">${clockingDisplay}</td>
                ${quizCellHtml}
                ${ojtCellHtml}
                ${teeCellHtml}
                <td class="text-center align-middle" style="white-space: nowrap;">
                    <div class="d-flex align-items-center justify-content-center" style="gap: 4px;">
                        ${verBadge}
                        ${actionBtn}
                    </div>
                </td>
            `;
            body.appendChild(row);
        });
    }
    window.renderParticipants = renderParticipants;

    window.printQuizSheet = function(trs, empNo) {
        if (!trs || !empNo) return;
        const url = `/training/quiz/${encodeURIComponent(trs)}/participant/${encodeURIComponent(empNo)}/print`;
        window.open(url, 'quiz_print_window', 'width=950,height=900,scrollbars=yes');
    };

    function markParticipantAbsent(index) {
        if (participants[index]) {
            if (participants[index].is_absent) {
                participants[index].is_absent = false;
                participants[index].is_attended = false;
                participants[index].status = 'Registered';
            } else {
                participants[index].is_absent = true;
                participants[index].is_attended = false;
                participants[index].status = 'Absent';
            }
            renderParticipants();
        }
    }
    window.markParticipantAbsent = markParticipantAbsent;

    window.handleParticipantAcknowledgeClick = function(index) {
        const p = participants[index];
        if (!p) return;

        const wasVerified = (p.is_verified === true || p.verification_status === 'Ready For Final Verification By TnD' || p.verification_status === 'VERIFIED');
        if (wasVerified) {
            p.is_verified = false;
            p.verification_status = 'PENDING';
            renderParticipants();

            if (typeof showSystemModal === 'function') {
                showSystemModal({
                    title: 'TRANSACTION STATUS',
                    message: `<div class="text-center py-2">
                        <div class="mb-2 text-warning font-weight-bold" style="font-size: 13px;">
                            <i class="bi bi-clock-history mr-1"></i> Status Reverted to Pending
                        </div>
                        <div class="text-dark font-weight-bold" style="font-size: 11px;">${p.emp_name} (${p.emp_no})</div>
                    </div>`,
                    type: 'warning',
                    autoClose: true,
                    autoCloseTimeout: 1400
                });
            }
        } else {
            p.is_verified = true;
            p.verification_status = 'Ready For Final Verification By TnD';
            p.is_absent = false;
            p.is_attended = true;
            p.status = 'Attended';
            renderParticipants();

            if (typeof showSystemModal === 'function') {
                showSystemModal({
                    title: 'TRANSACTION STATUS',
                    message: `<div class="text-center py-2">
                        <div class="mb-2 text-success font-weight-bold" style="font-size: 13px;">
                            <i class="bi bi-patch-check-fill mr-1"></i> Attendance Acknowledged by TnD
                        </div>
                        <div class="text-dark font-weight-bold" style="font-size: 11px;">${p.emp_name} (${p.emp_no})</div>
                    </div>`,
                    type: 'success',
                    autoClose: true,
                    autoCloseTimeout: 1400
                });
            }
        }

        if (typeof submitAttendanceSave === 'function') {
            submitAttendanceSave(true);
        }
    };

    function updateParticipantCount() {
        const totalCountSpan = document.getElementById('total_count');
        if (totalCountSpan) {
            totalCountSpan.innerText = participants.length;
        }
    }
</script>
