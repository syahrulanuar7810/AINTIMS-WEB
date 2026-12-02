<script>
    let attendancePollingInterval;
    let activeRosterSession = '';
    let sessionLoadSequence = 0;
    let activeAttendanceView = 'assessment';
    let clockFetchSequence = 0;
    let clockFetchInFlight = false;
    let clockEvents = [];

    function renderClockEvents() {
        const names = new Map(participants.map(p => [p.emp_no, p.emp_name]));
        ['IN', 'OUT'].forEach(direction => {
            const body = document.getElementById(direction === 'IN' ? 'clockInEvents' : 'clockOutEvents');
            body.replaceChildren();
            clockEvents.filter(event => event.direction === direction).forEach(event => {
                const row = body.insertRow();
                [event.emp_no, names.get(event.emp_no.toUpperCase()) || '-', event.time].forEach(value => {
                    row.insertCell().textContent = value;
                });
            });
        });
    }

    async function refreshClockEvents() {
        const trs = activeRosterSession;
        if (activeAttendanceView !== 'clock' || !trs || clockFetchInFlight) return;
        const sequence = ++clockFetchSequence;
        clockFetchInFlight = true;
        try {
            const response = await fetch(appUrl(`/training/attendance/${encodeURIComponent(trs)}/clock-events`), { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || `HTTP ${response.status}`);
            if (sequence !== clockFetchSequence || trs !== activeRosterSession || activeAttendanceView !== 'clock') return;
            clockEvents = data.events;
            renderClockEvents();
            document.getElementById('clockEventsMessage').textContent = clockEvents.length ? '' : 'No QR clocking events recorded for this session.';
        } catch (error) {
            if (sequence !== clockFetchSequence || trs !== activeRosterSession || activeAttendanceView !== 'clock') return;
            document.getElementById('clockEventsMessage').textContent = error.message || 'Unable to load clocking history. Please retry.';
            console.error('Unable to load attendance clock events:', error);
        } finally {
            if (sequence === clockFetchSequence) clockFetchInFlight = false;
        }
    }

    window.setAttendanceView = function(view) {
        activeAttendanceView = view;
        const clock = view === 'clock';
        if (!clock) {
            clockFetchSequence++;
            clockFetchInFlight = false;
        }
        document.getElementById('attendanceClockView').style.display = clock ? 'block' : 'none';
        document.getElementById('attendanceAssessmentView').style.display = clock ? 'none' : 'flex';
        document.getElementById('clockViewNotes').style.display = clock ? 'block' : 'none';
        [['attendanceViewTab', clock], ['assessmentViewTab', !clock]].forEach(([id, selected]) => {
            const tab = document.getElementById(id);
            tab.setAttribute('aria-selected', String(selected));
            tab.classList.toggle('btn-primary', selected);
            tab.classList.toggle('btn-outline-primary', !selected);
        });
        if (clock) refreshClockEvents();
    };

    function updateAttendanceRoster(data, preserveView = false) {
        document.getElementById('attendanceSyncMessage').textContent = data.portal_sync_failed
            ? 'AINEdu synchronization failed. Attendance may be out of date; check the application log.'
            : '';
        const nextParticipants = (data.participants || []).map(p => {
            const statusStr = String(p.status || 'Registered').trim();
            const statusUpper = statusStr.toUpperCase();
            const isAbsent = statusUpper === 'ABSENT';
            const isAttended = !isAbsent && (Boolean(p.is_attended) || ['YES', 'VERIFIED', 'QR', 'ATTENDED', 'PRESENT'].includes(statusUpper));
            const isVerBool = (p.is_verified === true || p.is_verified === 1 || p.is_verified === '1' || (p.verification_status && String(p.verification_status).toUpperCase() === 'VERIFIED') || statusUpper === 'VERIFIED');
            return {
                emp_no: String(p.empno || p.emp_no || p.EmpNo || '').trim().toUpperCase(),
                emp_name: String(p.name || p.emp_name || p.EmpName || '').trim().toUpperCase(),
                dept_code: String(p.deptcode || p.dept_code || '-').trim().toUpperCase(),
                sec_code: String(p.seccode || p.sec_code || '').trim().toUpperCase(),
                position: p.position ? String(p.position).trim() : '-',
                grade: p.grade ? String(p.grade).trim() : '-',
                supervisor_no: String(p.supervisor_no || '').trim().toUpperCase(),
                supervisor_name: String(p.supervisor_name || 'NO SUPERVISOR ASSIGNED').trim().toUpperCase(),
                supervisor_email: String(p.supervisor_email || '').trim().toLowerCase(),
                status: statusStr,
                is_attended: isAttended,
                is_attended_qr: Boolean(p.is_attended_qr || isAttended),
                is_absent: isAbsent,
                is_verified: isVerBool,
                verification_status: isVerBool ? 'VERIFIED' : 'PENDING',
                clock_in_time: p.clock_in_time ? String(p.clock_in_time).trim() : '',
                quiz_score: (p.quiz_score !== null && p.quiz_score !== undefined && p.quiz_score !== '') ? p.quiz_score : '',
                quiz_remarks: p.quiz_remarks ? String(p.quiz_remarks).trim() : '',
                online_quiz_pct: (p.online_quiz_pct !== null && p.online_quiz_pct !== undefined) ? p.online_quiz_pct : null,
                online_quiz_status: p.online_quiz_status ? String(p.online_quiz_status).trim().toUpperCase() : null,
                online_quiz_time: p.online_quiz_time || null,
                quiz_trials: parseInt(p.quiz_trials) || 1,
                trainer_rating: (p.trainer_rating !== null && p.trainer_rating !== undefined) ? p.trainer_rating : '',
                training_rating: (p.training_rating !== null && p.training_rating !== undefined) ? p.training_rating : '',
                verification_remarks: p.verification_remarks ? String(p.verification_remarks) : '',
                observation_period: p.observation_period ? String(p.observation_period) : '6',
                organizer_result: String(p.organizer_result || p.assessment || '').trim().toUpperCase(),
                ojt_status: String(p.ojt_status || '').trim().toUpperCase(),
                ojt_score: (p.ojt_score !== null && p.ojt_score !== undefined && p.ojt_score !== '') ? p.ojt_score : '',
                ojt_days_left: (typeof p.ojt_days_left !== 'undefined') ? parseInt(p.ojt_days_left) : 7,
                ojt_is_overdue: Boolean(p.ojt_is_overdue),
                ojt_due_date: p.ojt_due_date ? String(p.ojt_due_date) : '',
                tee_refnum: p.tee_refnum ? String(p.tee_refnum) : '',
                tee_status: p.tee_status ? String(p.tee_status) : '',
                tee_duedate: p.tee_duedate ? String(p.tee_duedate) : '',
                tee_score: (p.tee_score !== null && p.tee_score !== undefined && p.tee_score !== '') ? p.tee_score : '',
                tee_teid: p.tee_teid || '',
                tee_months_left: (typeof p.tee_months_left !== 'undefined') ? parseInt(p.tee_months_left) : 6,
                tee_days_left: (typeof p.tee_days_left !== 'undefined') ? parseInt(p.tee_days_left) : 7,
                tee_in_obs: Boolean(p.tee_in_obs),
                tee_is_overdue: Boolean(p.tee_is_overdue)
            };
        });
        if (preserveView && JSON.stringify(nextParticipants) === JSON.stringify(participants)) return;

        const scroll = document.getElementById('attendanceTableScrollContainer');
        const scrollTop = scroll?.scrollTop;
        const scrollLeft = scroll?.scrollLeft;
        participants = nextParticipants;
        if (activeAttendanceView === 'clock') renderClockEvents();
        const registered = document.getElementById('lblRegistered');
        if (registered) registered.innerText = participants.length;
        window.renderParticipants();

        if (preserveView && scroll) {
            scroll.scrollTop = scrollTop;
            scroll.scrollLeft = scrollLeft;
        }
    }

    const refreshAttendanceRoster = window.trainingRosterUpdates.watch(
        () => $('#verificationModal').hasClass('show') ? '' : activeRosterSession,
        data => updateAttendanceRoster(data, true)
    );

    function fetchUpdatedRoster(trs) {
        return refreshAttendanceRoster(trs);
    }
    window.fetchUpdatedRoster = fetchUpdatedRoster;
    window.refreshCurrentRoster = () => fetchUpdatedRoster();

    function startAttendancePolling(trs) {
        clearInterval(attendancePollingInterval);
        activeRosterSession = String(trs || '').trim();
        if (!activeRosterSession) document.getElementById('attendanceSyncMessage').textContent = '';
        clockFetchSequence++;
        clockFetchInFlight = false;
        clockEvents = [];
        renderClockEvents();
        document.getElementById('clockEventsMessage').textContent = activeRosterSession ? 'Loading clocking history...' : 'Select a training session to view clocking history.';
        if (activeRosterSession) {
            if (activeAttendanceView === 'clock') refreshClockEvents();
            attendancePollingInterval = setInterval(() => {
                fetchUpdatedRoster();
                if (activeAttendanceView === 'clock') refreshClockEvents();
            }, 2500);
        }
    }
    window.startAttendancePolling = startAttendancePolling;

    // Select specific training
    window.loadSessionDetails = function(trs) {
        if (typeof window.selectTraining === 'function') {
            window.selectTraining(trs);
        }
    };

    window.selectTraining = function(trs) {
        const loadSequence = ++sessionLoadSequence;
        startAttendancePolling('');
        let activeLookupKey = (trs !== null && trs !== undefined) ? String(trs).trim() : '';
        if (!activeLookupKey) {
            const activeItem = document.querySelector(`.session-list-item[data-trs="${trs}"]`) || document.querySelector('.session-list-item.active');
            if (activeItem) {
                activeLookupKey = (activeItem.getAttribute('data-title') || activeItem.getAttribute('data-topic') || '').trim();
            }
        }
        if (!activeLookupKey) activeLookupKey = 'DIRECT-KEYIN';
        currentSessionTRS = trs || activeLookupKey;
        
        // Reset the status filter when explicitly selecting a session.
        currentRosterFilter = 'ALL';
        $('#filterTabAll, #filterTabPending, #filterTabVerified').removeClass('active');
        $('#filterTabAll').addClass('active');

        // Highlight active session item in the sidebar list
        $('.session-list-item').removeClass('active');
        $(`.session-list-item[data-trs="${trs}"]`).addClass('active');

        const spinner = document.getElementById('train_spinner');
        const search = document.getElementById('training_search');
        
        if (spinner) spinner.style.display = 'block';

        if (typeof window.startProcessing === 'function') {
            window.startProcessing('LOADING TRAINING DETAILS...', `Retrieving session [${activeLookupKey}] specifications & participant list...`);
        }

        const detailsEndpoint = (typeof appUrl === 'function') 
            ? appUrl(`/training/details/${encodeURIComponent(activeLookupKey)}?_t=${Date.now()}`)
            : `/training/details/${encodeURIComponent(activeLookupKey)}?_t=${Date.now()}`;

        const processLoadedTrainingData = function(data) {
            if (data.error) {
                if (typeof showAlert === 'function') {
                    showAlert('danger', 'Error', data.error);
                } else {
                    alert(data.error);
                }
                return;
            }
            
            // Update training info fields
            const t = data.session || data.training || {};
            const tNameUpper = String(t.TName || '').trim().toUpperCase();
            const tVenueUpper = String(t.Venue || '').trim().toUpperCase();
            const tTrainerUpper = String(t.Trainer || '').trim().toUpperCase();

            const parseDateString = (val) => {
                if (!val) return '';
                const str = String(val).trim();
                if (str.length >= 10 && str.indexOf('-') === 4) return str.substring(0, 10);
                return str;
            };
            const parseTimeString = (val) => {
                if (!val) return '';
                const str = String(val).trim();
                if (str.includes(' ')) {
                    const timePart = str.split(' ')[1] || '';
                    if (timePart.includes(':')) {
                        const p = timePart.split(':');
                        return `${p[0].padStart(2, '0')}:${p[1].padStart(2, '0')}`;
                    }
                }
                if (str.includes(':')) {
                    const parts = str.split(':');
                    return `${parts[0].padStart(2, '0')}:${parts[1].padStart(2, '0')}`;
                }
                return str;
            };

            if (search) search.value = tNameUpper;
            if (document.getElementById('display_tname')) document.getElementById('display_tname').value = tNameUpper;
            if (document.getElementById('display_trs')) document.getElementById('display_trs').value = String(t.TRS || '').trim().toUpperCase();
            if (document.getElementById('display_tstart')) document.getElementById('display_tstart').value = parseDateString(t.TSDate);
            if (document.getElementById('display_tend')) document.getElementById('display_tend').value = parseDateString(t.TEDate);
            if (document.getElementById('display_tstarttime')) document.getElementById('display_tstarttime').value = parseTimeString(t.TSTime);
            if (document.getElementById('display_tendtime')) document.getElementById('display_tendtime').value = parseTimeString(t.TETime);
            if (document.getElementById('display_tvenue')) document.getElementById('display_tvenue').value = tVenueUpper;
            if (document.getElementById('display_trainer')) document.getElementById('display_trainer').value = tTrainerUpper;
            if (document.getElementById('display_trainer_emp_no')) document.getElementById('display_trainer_emp_no').value = String(t.TrainerCode || t.TrainerEmpNo || '').trim().toUpperCase();
            if (document.getElementById('display_trainer_type')) document.getElementById('display_trainer_type').value = t.TrainerType || 'INTERNAL';
            if (document.getElementById('display_tee_status')) document.getElementById('display_tee_status').value = t.TEE_Status || 'No';

            // Add new fields population with placeholder filtering
            const rawOjtUpper = String(t.OJTNo || '').trim().toUpperCase();
            const isPlaceholderOjt = ['-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE', ''].includes(rawOjtUpper) || /^TR\d+/i.test(rawOjtUpper);
            const isRealOjt = !isPlaceholderOjt && (rawOjtUpper.startsWith('OJT') || t.displayType === 'OJT');
            const rawTrainerType = String(t.TrainerType || '').trim().toUpperCase();
            const rawTrainingType = String(t.training_type || t.TrainingType || t.displayType || '').trim().toUpperCase();
            const isExi = (
                rawTrainerType === 'EXI' || 
                rawTrainerType.includes('EXI') || 
                rawTrainerType.includes('IN-HOUSE') || 
                rawTrainerType.includes('IN HOUSE') ||
                rawTrainingType === 'INHOUSE_EXT' ||
                rawTrainingType.includes('IN-HOUSE (EXT)')
            );

            const trainingTypeNames = {
                'OJT': 'OJT',
                'GENERAL_F2F': 'GENERAL (F2F)',
                'GENERAL_AINEDU': 'GENERAL (AINEDU)',
                'BRIEFING': 'BRIEFING',
                'INHOUSE_EXT': 'IN-HOUSE (EXT)',
                'PUBLIC': 'PUBLIC (EXT)',
                'WEBINAR': 'WEBINAR'
            };
            let dispType = trainingTypeNames[rawTrainingType] || '';
            if (!dispType) {
                if (isRealOjt) {
                    dispType = 'OJT';
                } else if (isExi) {
                    dispType = 'IN-HOUSE (EXT)';
                } else if (rawTrainerType === 'IN' || rawTrainerType === 'INTERNAL') {
                    dispType = 'INTERNAL';
                } else {
                    dispType = 'EXTERNAL';
                }
            }

            if (document.getElementById('display_training_type')) document.getElementById('display_training_type').value = dispType;
            let normTrainerType = 'INTERNAL';
            if (rawTrainerType === 'EX' || rawTrainerType === 'EXTERNAL' || rawTrainerType === 'EXT') {
                normTrainerType = 'EXTERNAL';
            } else if (isExi || rawTrainerType === 'EXI' || rawTrainerType.includes('INHOUSE') || rawTrainerType.includes('EXT')) {
                normTrainerType = 'INHOUSE WITH EXT';
            } else {
                normTrainerType = 'INTERNAL';
            }
            if (document.getElementById('display_trainer_type')) {
                document.getElementById('display_trainer_type').value = normTrainerType;
            }

            window.currentSessionAssessment = {
                has_quiz: Boolean(t.has_quiz || t.Eva_Paper),
                has_ojt: Boolean(t.has_ojt || t.Eva_OJob || isRealOjt),
                has_tee: Boolean(t.has_tee || t.Eva_TEE || String(t.TEE_Status).toUpperCase() === 'YES')
            };
            if (document.getElementById('display_target')) document.getElementById('display_target').value = t.Target || '0';
            if (document.getElementById('display_ojt_no')) document.getElementById('display_ojt_no').value = isRealOjt ? rawOjtUpper : '';
            const topicNumber = document.getElementById('display_topic_no');
            if (topicNumber) {
                topicNumber.value = String(t.TopicNo || '').trim().toUpperCase();
                topicNumber.placeholder = String(t.training_type || '').trim().toUpperCase() === 'OJT' ? 'Unassigned' : '';
            }
            const targetPax = parseInt(t.Target) || 0;
            const regCount = data.participants ? data.participants.length : 0;
            const isFull = targetPax > 0 && regCount >= targetPax;

            let calcRegStatus = 'OPEN';
            const todayVal = new Date();
            todayVal.setHours(0, 0, 0, 0);
            if (t.TEDate) {
                const endDateVal = new Date(t.TEDate);
                endDateVal.setHours(23, 59, 59, 999);
                if (todayVal > endDateVal) calcRegStatus = 'CLOSED';
            }
            const rawSt = String(t.Status || '').trim().toUpperCase();
            if (rawSt === 'CANCEL' || rawSt === 'CANCELLED' || rawSt === 'CANCELED' || rawSt === 'X') {
                calcRegStatus = 'CANCEL';
            } else if (rawSt === 'POSTPONED' || rawSt === 'P') {
                calcRegStatus = 'POSTPONED';
            } else if (rawSt === 'CLOSED' || rawSt === 'NO' || isFull) {
                calcRegStatus = 'CLOSED';
            }

            if (document.getElementById('display_status')) document.getElementById('display_status').value = calcRegStatus;
            if (document.getElementById('display_budget_category')) document.getElementById('display_budget_category').value = String(t.BudgetCategory || '').trim().toUpperCase();
            if (document.getElementById('display_trainer_fee')) document.getElementById('display_trainer_fee').value = t.TrainerFee || '0.00';

            if (rawSt === 'CANCEL' || rawSt === 'CANCELLED' || rawSt === 'CANCELED') {
                if (typeof updateHeldStatusUI === 'function') updateHeldStatusUI('NO');
            } else {
                if (typeof updateHeldStatusUI === 'function') updateHeldStatusUI('YES');
            }

            // Enable QR Code buttons
            $('#btnQR').prop('disabled', false);
            $('#btnQuizQR').prop('disabled', false);
            $('#btn_verify_all_hg08').show();

            // Compute and display Evaluation Type (Assessment) Checkboxes accurately matching HG06 standard
            const isExiTrainer = (isExi || rawTrainerType === 'EXI' || t.displayType === 'INHOUSE_EXT');
            const evalMethod = String(t.evaluation_method || '').trim().toUpperCase();
            const methStr = String(t.methodology || t.EvaluationType || '').trim().toUpperCase();
            let hasNr = !!t.Eva_NR || methStr.includes('NOT REQUIRED') || methStr === 'NR';
            let hasPrac = !!t.Eva_Practical || methStr.includes('PRACTICAL') || methStr.includes('PRAC');
            let hasPaper = !!t.Eva_Paper || methStr.includes('PAPER') || t.has_quiz === true || evalMethod === 'QUIZ';
            let hasOjt = !!t.Eva_OJob || methStr.includes('OJOB') || methStr.includes('ON JOB') || methStr.includes('OBSERVATION');
            let hasTee = !!t.Eva_TEE || methStr.includes('TEE') || methStr.includes('6M') || (String(t.TEE_Status || '').toUpperCase() === 'YES');

            if (Array.isArray(t.evaluations)) {
                t.evaluations.forEach(ev => {
                    const evU = String(ev).toUpperCase();
                    if (evU.includes('PAPER') || evU.includes('WRITTEN') || evU.includes('QUIZ')) hasPaper = true;
                    if (evU.includes('PRACTICAL')) hasPrac = true;
                    if (evU.includes('JOB') || evU.includes('OBSERV') || evU.includes('OJT')) hasOjt = true;
                    if (evU.includes('TEE') || evU.includes('EFFECTIVENESS') || evU.includes('6M')) hasTee = true;
                });
            }

            if (methStr.includes('BOTH') && !hasOjt && !hasPaper && !hasPrac && !hasTee) {
                hasOjt = true;
                hasPaper = true;
            }

            if (hasTee || hasOjt || hasPaper || hasPrac) {
                hasNr = false;
            } else if (!hasNr) {
                if (isExiTrainer) {
                    hasNr = true;
                } else {
                    hasOjt = true;
                }
            }

            // Maintain window.currentSessionHasQuiz and assessment requirements for HG08 multi-module tracking
            window.currentSessionHasQuiz = hasPaper;
            window.currentSessionAssessmentRequirements = {
                hasNr: hasNr,
                hasPrac: hasPrac,
                hasPaper: hasPaper,
                hasOjt: hasOjt,
                hasTee: hasTee,
                trainingType: t.training_type || '',
                pax: targetPax,
                formCode: (targetPax === 1 && (t.training_type === 'OJT' || t.training_type === 'BRIEFING')) ? 'F-Y-016' : 'F-Y-002'
            };

            const chkNr = document.getElementById('chk_method_nr');
            const lblNr = document.getElementById('lbl_method_nr');
            const chkPrac = document.getElementById('chk_method_prac');
            const lblPrac = document.getElementById('lbl_method_prac');
            const chkPaper = document.getElementById('chk_method_paper');
            const lblPaper = document.getElementById('lbl_method_paper');
            const chkOjt = document.getElementById('chk_method_ojt');
            const lblOjt = document.getElementById('lbl_method_ojt');
            const chkTee = document.getElementById('chk_method_tee');
            const lblTee = document.getElementById('lbl_method_tee');
            const summaryBadge = document.getElementById('display_assessment_summary');

            let activeMethods = [];

            if (chkNr) chkNr.checked = hasNr;
            if (lblNr) {
                lblNr.className = hasNr ? "custom-control-label font-weight-extrabold" : "custom-control-label text-muted font-weight-normal";
                lblNr.style.setProperty('color', hasNr ? '#dc2626' : '#94a3b8', 'important');
                if (hasNr) activeMethods.push('Not Required');
            }

            if (chkPrac) chkPrac.checked = hasPrac;
            if (lblPrac) {
                lblPrac.className = hasPrac ? "custom-control-label font-weight-extrabold" : "custom-control-label text-muted font-weight-normal";
                lblPrac.style.setProperty('color', hasPrac ? '#0369a1' : '#94a3b8', 'important');
                if (hasPrac) activeMethods.push('Practical Test');
            }

            if (chkPaper) chkPaper.checked = hasPaper;
            if (lblPaper) {
                lblPaper.className = hasPaper ? "custom-control-label font-weight-extrabold" : "custom-control-label text-muted font-weight-normal";
                lblPaper.style.setProperty('color', hasPaper ? '#004085' : '#94a3b8', 'important');
                if (hasPaper) activeMethods.push('Paper Test');
            }

            if (chkOjt) chkOjt.checked = hasOjt;
            if (lblOjt) {
                lblOjt.className = hasOjt ? "custom-control-label font-weight-extrabold" : "custom-control-label text-muted font-weight-normal";
                lblOjt.style.setProperty('color', hasOjt ? '#0d9488' : '#94a3b8', 'important');
                if (hasOjt) activeMethods.push('On Job Observ.');
            }

            if (chkTee) chkTee.checked = hasTee;
            if (lblTee) {
                lblTee.className = hasTee ? "custom-control-label font-weight-extrabold" : "custom-control-label text-muted font-weight-normal";
                lblTee.style.setProperty('color', hasTee ? '#0284c7' : '#94a3b8', 'important');
                if (hasTee) activeMethods.push('6M TEE');
            }

            if (summaryBadge) {
                const formLabel = (targetPax === 1 && (t.training_type === 'OJT' || t.training_type === 'BRIEFING')) ? ' [F-Y-016 Ind.]' : ' [F-Y-002 Group]';
                if (hasNr) {
                    summaryBadge.className = "badge badge-danger";
                    summaryBadge.innerText = 'NOT REQUIRED' + formLabel;
                } else if (activeMethods.length > 0) {
                    summaryBadge.className = "badge badge-success";
                    summaryBadge.innerText = activeMethods.join(' + ') + formLabel;
                } else {
                    summaryBadge.className = "badge badge-secondary";
                    summaryBadge.innerText = 'ATTENDANCE ONLY' + formLabel;
                }
            }

            // Aligned stats loading
            if (document.getElementById('lblTarget')) document.getElementById('lblTarget').innerText = t.Target || '0';
            if (document.getElementById('lblRegistered')) document.getElementById('lblRegistered').innerText = data.participants ? data.participants.length : '0';
            if (document.getElementById('lblActual')) document.getElementById('lblActual').innerText = t.Actual || '0';
            if (document.getElementById('lblAttendedCount')) {
                document.getElementById('lblAttendedCount').innerText = t.Actual || '0';
            }
            
            const results = document.getElementById('training_results');
            if (results) results.style.display = 'none';

            // Configure Quiz QR button visibility based on assessment configuration
            if (window.currentSessionAssessment && window.currentSessionAssessment.has_quiz) {
                $('#btnQuizQR').prop('disabled', false).attr('title', 'Online Quiz Assessment QR');
            } else {
                $('#btnQuizQR').prop('disabled', true).attr('title', 'Quiz not applicable for this training session');
            }

            updateAttendanceRoster(data);

            // Start polling for real-time attendance check-ins
            if (typeof startAttendancePolling === 'function' && t.TRS) {
                startAttendancePolling(t.TRS);
            }
        };

        fetch(detailsEndpoint, { cache: 'no-store' })
            .then(res => {
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                return res.json();
            })
            .then(data => {
                if (loadSequence === sessionLoadSequence) processLoadedTrainingData(data);
            })
            .catch(err => {
                if (loadSequence !== sessionLoadSequence) return;
                console.error(`Training details fetch failed [${detailsEndpoint}]:`, err.message);
                // Show user-visible error in roster area
                const tbody = document.getElementById('attendanceTableBody');
                if (tbody) {
                    tbody.innerHTML = `<tr><td colspan="20" class="text-center text-danger py-3">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        Failed to load participants. Please re-select the training session.
                    </td></tr>`;
                }
            })
            .finally(() => {
                if (loadSequence !== sessionLoadSequence) return;
                if (spinner) spinner.style.display = 'none';
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
            });
    }

    // Backward-compatibility alias
    window.switchFlowTab = function(flow) {
        if (typeof window.renderParticipants === 'function') {
            window.renderParticipants();
        } else if (typeof renderParticipants === 'function') {
            renderParticipants();
        }
    };

    // Direct navigation to HG13 Setup Handouts, Quiz & Checklist
    window.goToHandoutsQuizSetup = function() {
        const trs = (document.getElementById('display_trs') ? document.getElementById('display_trs').value : (typeof currentSessionTRS !== 'undefined' ? currentSessionTRS : '')).trim();
        if (!trs) {
            if (typeof showAlert === 'function') {
                showAlert('warning', 'Select Session', 'Please select a training session first.');
            } else {
                alert('Please select a training session first.');
            }
            return;
        }
        window.location.href = `{{ url('/training/hg13') }}?trs=${encodeURIComponent(trs)}`;
    };

    // Auto-refresh roster when Job Observation Assessment Form is saved in child tab
    window.addEventListener('message', function(event) {
        if (event.origin === window.location.origin && event.data && (event.data.type === 'ASSESSMENT_SAVED' || event.data.type === 'OBSERVATION_SAVED')) {
            const trs = event.data.trs || (document.getElementById('display_trs') ? document.getElementById('display_trs').value : '');
            if (trs && typeof fetchUpdatedRoster === 'function') {
                fetchUpdatedRoster(trs);
            }
            const empNo = event.data.emp_no ? `for ${event.data.emp_no}` : '';
            if (typeof showAlert === 'function') {
                showAlert('success', 'Assessment Saved', `Job Observation assessment ${empNo} was saved and updated.`);
            }
        }
    });

</script>
