<script>
    function handleCheckboxChange(trigger) {
        const chkNr = document.getElementById('chk_method_nr');
        const chkPrac = document.getElementById('chk_method_prac');
        const chkPaper = document.getElementById('chk_method_paper');
        const chkOjt = document.getElementById('chk_method_ojt');
        const chkTee = document.getElementById('chk_method_tee');
        
        if (!chkNr || !chkPrac || !chkPaper || !chkOjt) return;

        if (trigger === 'nr') {
            if (chkNr.checked) {
                chkPrac.checked = false;
                chkPaper.checked = false;
                chkOjt.checked = false;
                if (chkTee) chkTee.checked = false;
            }
        } else {
            if (chkPrac.checked || chkPaper.checked || chkOjt.checked || (chkTee && chkTee.checked)) {
                chkNr.checked = false;
            }
        }

        // Auto-sync TEERequired dropdown if 6M TEE is checked
        const teeReq = document.getElementById('TEERequired');
        if (chkTee && teeReq) {
            if (chkTee.checked) {
                teeReq.value = 'YES';
            }
        }

        let method = '';
        if (chkNr.checked) {
            method = 'Not Required';
        } else {
            const parts = [];
            if (chkPrac.checked) parts.push('Practical Test');
            if (chkPaper.checked) parts.push('Paper Test');
            if (chkOjt.checked) parts.push('On Job Observ.');
            if (chkTee && chkTee.checked) parts.push('6M TEE');

            if (parts.length > 1) {
                method = 'Both (' + parts.join(' & ') + ')';
            } else if (parts.length === 1) {
                method = parts[0];
            }
        }
        if (document.getElementById('EvaluationType')) {
            document.getElementById('EvaluationType').value = method;
        }
    }

    function handleTrainingTypeChange(preserveValues = false) {
        hg05TopicDetailSequence++;
        const type = document.getElementById('TrainingType').value;
        const ojtNo = document.getElementById('OJTNo');
        const btnSearchOJT = document.getElementById('btnSearchOJT');
        const tName = document.getElementById('TName');
        const teeReq = document.getElementById('TEERequired');

        const chkNr = document.getElementById('chk_method_nr');
        const chkPrac = document.getElementById('chk_method_prac');
        const chkPaper = document.getElementById('chk_method_paper');
        const chkOjt = document.getElementById('chk_method_ojt');
        const chkTee = document.getElementById('chk_method_tee');
        if (isEditMode) {
            if (chkNr) chkNr.disabled = false;
            if (chkPrac) chkPrac.disabled = false;
            if (chkPaper) chkPaper.disabled = false;
            if (chkOjt) chkOjt.disabled = false;
            if (chkTee) chkTee.disabled = false;
        } else {
            if (chkNr) chkNr.disabled = true;
            if (chkPrac) chkPrac.disabled = true;
            if (chkPaper) chkPaper.disabled = true;
            if (chkOjt) chkOjt.disabled = true;
            if (chkTee) chkTee.disabled = true;
        }
        
        const isNewSession = document.getElementById('TRS').value === 'NEW';
        const trainerType = document.getElementById('TrainerType');
        const catalog = document.getElementById('hg05CatalogControls');
        const catalogEnabled = isEditMode && type === 'OJT';
        catalog?.classList.toggle('d-none', !catalogEnabled);
        if (catalogEnabled) {
            document.getElementById('hg05CatalogSop').disabled = document.getElementById('hg05CatalogSelection').value !== 'SOPNO';
        } else {
            clearHg05CatalogResults();
        }

        if (type === 'SKILL') {
            ojtNo.value = '';
            document.getElementById('TopicNo').value = '';
            ojtNo.readOnly = true;
            ojtNo.classList.add('sap-input-readonly');
            btnSearchOJT.disabled = true;
            tName.readOnly = !isEditMode;
            tName.classList.toggle('sap-input-readonly', !isEditMode);
            document.getElementById('ojtDropdownMenu').style.display = 'none';
            document.getElementById('titleDropdownMenu').style.display = 'none';
        } else if (type === 'OJT') {
            if (!preserveValues) {
                ojtNo.value = '';
                document.getElementById('TopicNo').value = '';
                tName.value = '';
            }
            ojtNo.readOnly = !isEditMode;
            ojtNo.classList.toggle('sap-input-readonly', !isEditMode);
            btnSearchOJT.disabled = !isEditMode;
            tName.readOnly = true;
            tName.classList.add('sap-input-readonly');
            if (catalogEnabled && !preserveValues) searchHg05Catalog();
        } else if (type === 'INTERNAL' || type === 'GENERAL_F2F' || type === 'GENERAL_AINEDU' || type === 'BRIEFING' || type === '') {
            if (isEditMode) {
                // Internal Training: Allows searching OJT code / topic or entering custom title
                ojtNo.readOnly = false;
                ojtNo.classList.remove('sap-input-readonly');
                btnSearchOJT.disabled = false;
                btnSearchOJT.classList.remove('sap-input-readonly');
                tName.readOnly = false;
                tName.classList.remove('sap-input-readonly');
                if (isNewSession) teeReq.value = 'NO';
                if (trainerType && (!trainerType.value || trainerType.value === 'EXTERNAL' || trainerType.value === 'EXI')) {
                    trainerType.value = 'INTERNAL';
                    handleTrainerTypeChange();
                }
            }
        } else if (type === 'EXTERNAL' || type === 'PUBLIC' || type === 'WEBINAR' || type === 'TEE') {
            if (!preserveValues && isEditMode) ojtNo.value = '';
            ojtNo.readOnly = true;
            ojtNo.classList.add('sap-input-readonly');
            btnSearchOJT.disabled = true;
            btnSearchOJT.classList.add('sap-input-readonly');
            
            if (isEditMode) {
                tName.readOnly = false;
                tName.classList.remove('sap-input-readonly');
                teeReq.value = 'YES'; // External training courses require TEE
                if (trainerType) {
                    trainerType.value = 'EXTERNAL';
                    handleTrainerTypeChange();
                }
            }
        } else if (type === 'INHOUSE WITH EXTERNAL TRAINER' || type === 'INHOUSE_EXT') {
            if (!preserveValues && isEditMode) ojtNo.value = '';
            ojtNo.readOnly = true;
            ojtNo.classList.add('sap-input-readonly');
            btnSearchOJT.disabled = true;
            btnSearchOJT.classList.add('sap-input-readonly');
            
            if (isEditMode) {
                tName.readOnly = false;
                tName.classList.remove('sap-input-readonly');
                teeReq.value = 'YES'; // In-house External requires TEE
                if (trainerType) {
                    trainerType.value = 'EXI';
                    handleTrainerTypeChange();
                }
            }
        }
    }
    
    function handleTrainerTypeChange(clearTrainer = false) {
        const type = (document.getElementById('TrainerType')?.value || '').toUpperCase();
        const lblEmpNo = document.getElementById('lblTrainerEmpNo');
        const lblName = document.getElementById('lblTrainerName');
        const inputEmpNo = document.getElementById('TrainerEmpNo');
        const inputName = document.getElementById('TrainerNameInt');
        const btnLookup = document.getElementById('btnLookupTrainer');
        const dropdown = document.getElementById('trainer-live-search-dropdown');
        if (clearTrainer) {
            inputEmpNo.value = '';
            inputName.value = '';
        }
        
        if (dropdown) {
            dropdown.classList.add('d-none');
            dropdown.style.display = 'none';
        }

        if (type === 'EXI') {
            if (lblEmpNo) {
                lblEmpNo.textContent = 'Salutation / Agency';
                lblEmpNo.className = 'sap-label text-warning mb-0';
            }
            if (lblName) {
                lblName.textContent = 'External Speaker / Agency Name';
                lblName.className = 'sap-label text-warning mb-0';
            }
            if (inputEmpNo) {
                inputEmpNo.placeholder = 'e.g. Pegawai JPJ / PERKESO...';
                inputEmpNo.readOnly = !isEditMode;
                if (isEditMode) inputEmpNo.classList.remove('sap-input-readonly');
                else inputEmpNo.classList.add('sap-input-readonly');
            }
            if (inputName) {
                inputName.placeholder = 'Speaker or Agency Name (Free Text)...';
                inputName.readOnly = !isEditMode;
                if (isEditMode) inputName.classList.remove('sap-input-readonly');
                else inputName.classList.add('sap-input-readonly');
            }
            if (btnLookup) {
                btnLookup.classList.add('d-none');
                btnLookup.style.display = 'none';
            }
        } else if (type === 'EXTERNAL') {
            if (lblEmpNo) {
                lblEmpNo.textContent = 'Salutation / Code';
                lblEmpNo.className = 'sap-label text-warning mb-0';
            }
            if (lblName) {
                lblName.textContent = 'External Trainer / Provider Name';
                lblName.className = 'sap-label text-warning mb-0';
            }
            if (inputEmpNo) {
                inputEmpNo.placeholder = 'Dr / Mr / Ms...';
                inputEmpNo.readOnly = !isEditMode;
                if (isEditMode) inputEmpNo.classList.remove('sap-input-readonly');
                else inputEmpNo.classList.add('sap-input-readonly');
            }
            if (inputName) {
                inputName.placeholder = 'Type External Trainer Name (Free Text)...';
                inputName.readOnly = !isEditMode;
                if (isEditMode) inputName.classList.remove('sap-input-readonly');
                else inputName.classList.add('sap-input-readonly');
            }
            if (btnLookup) {
                btnLookup.classList.add('d-none');
                btnLookup.style.display = 'none';
            }
        } else {
            // INTERNAL TRAINER (Default)
            if (lblEmpNo) {
                lblEmpNo.textContent = 'Trainer Emp No';
                lblEmpNo.className = 'sap-label mb-0';
                lblEmpNo.style.color = '#004085';
                lblEmpNo.style.fontWeight = '700';
            }
            if (lblName) {
                lblName.textContent = 'Trainer Employee Name';
                lblName.className = 'sap-label mb-0';
                lblName.style.color = '#004085';
                lblName.style.fontWeight = '700';
            }
            if (inputEmpNo) {
                inputEmpNo.placeholder = 'Lookup Emp No...';
                inputEmpNo.readOnly = !isEditMode;
                if (isEditMode) inputEmpNo.classList.remove('sap-input-readonly');
                else inputEmpNo.classList.add('sap-input-readonly');
            }
            if (inputName) {
                inputName.placeholder = 'Trainer Employee Name...';
                inputName.readOnly = !isEditMode;
                if (isEditMode) inputName.classList.remove('sap-input-readonly');
                else inputName.classList.add('sap-input-readonly');
            }
            if (btnLookup) {
                btnLookup.classList.remove('d-none');
                btnLookup.style.display = 'flex';
                btnLookup.disabled = !isEditMode;
            }
        }
    }

    // Variable kawalan untuk elakkan multiple fetch requests serentak
    let activeDetailsLoadingTrs = null;
    let sessionDetailLoadSequence = 0;

    function updateHg05Roster(rows, preserveView = false) {
        const nextParticipants = rows.map(p => ({
            empno: p.empno || p.EmpNo || '',
            name: p.name || p.EmpName || '',
            deptcode: p.deptcode || p.DeptCode || p.department || '-',
            grade: p.grade || p.Grade || '-',
            position: p.position || p.Position || p.post || p.Post || '-',
            div: p.div || p.Div || p.division || '-',
            sect: p.sect || p.seccode || p.Section || '-',
            sub: p.sub || p.subseccode || '-',
            status: p.status || p.Status || 'Registered',
            notes: p.notes || p.Notes || ''
        }));
        if (preserveView && JSON.stringify(nextParticipants) === JSON.stringify(allRosterParticipants)) return;

        const scroll = document.querySelector('#colRosterDetails .table-responsive');
        const scrollTop = scroll?.scrollTop;
        const scrollLeft = scroll?.scrollLeft;
        allRosterParticipants = nextParticipants;
        renderRosterTable(!preserveView);
        if (preserveView && scroll) {
            scroll.scrollTop = scrollTop;
            scroll.scrollLeft = scrollLeft;
        }
    }

    window.trainingRosterUpdates.watch(
        () => !isEditMode && !activeDetailsLoadingTrs ? (currentSessionData?.training || currentSessionData?.session)?.TRS : '',
        data => {
            currentSessionData.participants = data.participants;
            updateHg05Roster(data.participants, true);
        }
    );

    function loadSessionDetails(trs) {
        if (!trs) return;
        trs = String(trs).trim();
        
        // Elakkan duplicate call jika session ini sedang dimuat turun
        if (activeDetailsLoadingTrs === trs) return;
        activeDetailsLoadingTrs = trs;
        const loadSequence = ++sessionDetailLoadSequence;
        
        document.querySelectorAll('.session-list-item').forEach(el => el.classList.remove('active'));
        const activeLink = document.querySelector(`.session-list-item[data-trs="${trs}"]`);
        if (activeLink) {
            activeLink.classList.add('active');
            const listTee = (activeLink.getAttribute('data-tee') || '').toUpperCase() === 'YES';
            if (listTee) {
                const chkTeePre = document.getElementById('chk_method_tee');
                if (chkTeePre) chkTeePre.checked = true;
                const teeReqPre = document.getElementById('TEERequired');
                if (teeReqPre) teeReqPre.value = 'YES';
                const chkNrPre = document.getElementById('chk_method_nr');
                if (chkNrPre) chkNrPre.checked = false;
            }
        }

        // Buka kunci semua form elements terlebih dahulu supaya JavaScript boleh set value
        document.querySelectorAll('#hg05Form input, #hg05Form select').forEach(el => {
            el.disabled = false;
        });

        if (typeof window.startProcessing === 'function') {
            window.startProcessing('LOADING SESSION DETAILS...', `Retrieving session [${trs}] specifications & participant list...`);
        }

        // Gunakan AbortController bersama timeout 12 saat bagi elakkan interface tersangkut selamanya
        const abortCtrl = new AbortController();
        const timeoutTimer = setTimeout(() => {
            abortCtrl.abort();
        }, 12000);

        const detailsEndpoint = `{{ url('/training/details') }}/${encodeURIComponent(trs)}`;

        fetch(detailsEndpoint, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: abortCtrl.signal
        })
            .then(async res => {
                clearTimeout(timeoutTimer);
                if (!res.ok) {
                    const errorJson = await res.json().catch(() => ({}));
                    throw new Error(errorJson.message || errorJson.error || `HTTP ${res.status}: Failed to load session details.`);
                }
                return res.json();
            })
            .then(data => {
                if (loadSequence !== sessionDetailLoadSequence) return;
                if (data.error) {
                    throw new Error(data.error);
                }
                
                currentSessionData = data;
                const t = data.training || data.session;
                if (!t) {
                    throw new Error('Training session data is empty or missing.');
                }
                
                isEditMode = false;
                if (typeof setHg05Mode === 'function') setHg05Mode('NORMAL', true);
                sessionStorage.setItem('hg05_active_session', t.TRS || trs);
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
                
                const trsInput = document.getElementById('TRS');
                if (trsInput) {
                    trsInput.value = t.TRS || '';
                    trsInput.style.removeProperty('background-color');
                    trsInput.style.removeProperty('color');
                    trsInput.style.removeProperty('font-weight');
                    trsInput.style.removeProperty('text-align');
                }

                if (document.getElementById('TName')) document.getElementById('TName').value = t.TName || '';
                if (document.getElementById('Venue')) document.getElementById('Venue').value = t.Venue || '';
                
                const parseDateString = (val) => {
                    if (!val) return '';
                    const str = String(val).trim();
                    if (str.length >= 10 && str.indexOf('-') === 4) return str.substring(0, 10);
                    try {
                        const d = new Date(str);
                        if (!isNaN(d.getTime())) {
                            const yyyy = d.getFullYear();
                            const mm = String(d.getMonth() + 1).padStart(2, '0');
                            const dd = String(d.getDate()).padStart(2, '0');
                            return `${yyyy}-${mm}-${dd}`;
                        }
                    } catch (err) {}
                    return str;
                };
                const parseTimeString = (val) => {
                    if (!val) return '';
                    const str = String(val).trim();
                    if (str.includes(':')) {
                        const parts = str.split(':');
                        const hh = parts[0].padStart(2, '0');
                        const mm = parts[1].padStart(2, '0');
                        return `${hh}:${mm}`;
                    }
                    return str;
                };

                if (document.getElementById('TSDate')) document.getElementById('TSDate').value = parseDateString(t.TSDate);
                if (document.getElementById('TEDate')) document.getElementById('TEDate').value = parseDateString(t.TEDate);
                if (document.getElementById('TSTime')) document.getElementById('TSTime').value = parseTimeString(t.TSTime);
                if (document.getElementById('TETime')) document.getElementById('TETime').value = parseTimeString(t.TETime);
                if (document.getElementById('Target')) document.getElementById('Target').value = t.Target || 0;
                
                const rawOjt = (t.OJTNo || '').trim();
                const isPlaceholder = ['-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE', ''].includes(rawOjt.toUpperCase()) || /^TR\d+/i.test(rawOjt);
                const isRealOjt = !isPlaceholder && rawOjt.toUpperCase().startsWith('OJT-');
                
                if (document.getElementById('OJTNo')) document.getElementById('OJTNo').value = isRealOjt ? rawOjt : '';
                let resolvedTopicNo = t.TopicNo || '';
                if (!resolvedTopicNo && isRealOjt && typeof ojtTopics !== 'undefined') {
                    const match = ojtTopics.find(o => o.OJTNo === rawOjt);
                    if (match && match.TopicNo) resolvedTopicNo = match.TopicNo;
                }
                if (document.getElementById('TopicNo')) document.getElementById('TopicNo').value = resolvedTopicNo;
                let rawMethod = (t.methodology || '').trim().toUpperCase();
                const isTeeSession = (t.TEE_Status || '').toUpperCase() === 'YES' || parseInt(t.Eva_TEE) === 1 || rawMethod.includes('TEE') || rawMethod.includes('6M');
                
                if (document.getElementById('TEERequired')) {
                    document.getElementById('TEERequired').value = isTeeSession ? 'YES' : 'NO';
                }
                
                const rawTrainerType = (t.TrainerType || '').trim().toUpperCase();
                const isExiTrainer = (rawTrainerType === 'EXI' || t.displayType === 'INHOUSE_EXT');
                let hasOjt = (parseInt(t.Eva_OJob) === 1);
                let hasPaper = (parseInt(t.Eva_Paper) === 1 || t.has_quiz === true);
                let hasPrac = (parseInt(t.Eva_Practical) === 1);
                let hasTee = isTeeSession;
                let hasNr = (parseInt(t.Eva_NR) === 1);

                // Semak t.evaluations jika ada dari IN_0150D
                if (Array.isArray(t.evaluations)) {
                    t.evaluations.forEach(ev => {
                        const evU = String(ev).toUpperCase();
                        if (evU.includes('PAPER') || evU.includes('WRITTEN') || evU.includes('QUIZ')) hasPaper = true;
                        if (evU.includes('PRACTICAL')) hasPrac = true;
                        if (evU.includes('JOB') || evU.includes('OBSERV') || evU.includes('OJT')) hasOjt = true;
                        if (evU.includes('TEE') || evU.includes('EFFECTIVENESS') || evU.includes('6M')) hasTee = true;
                    });
                }

                // Semak teks methodology
                if (rawMethod.includes('PRACTICAL')) hasPrac = true;
                if (rawMethod.includes('PAPER') || rawMethod.includes('WRITTEN') || rawMethod.includes('QUIZ')) hasPaper = true;
                if (rawMethod.includes('JOB') || rawMethod.includes('OBSERVATION') || rawMethod.includes('OJT')) hasOjt = true;
                if (rawMethod.includes('TEE') || rawMethod.includes('6M')) hasTee = true;
                if (rawMethod.includes('BOTH') && !hasOjt && !hasPaper && !hasPrac && !hasTee) {
                    hasOjt = true;
                    hasPaper = true;
                }

                if (hasTee || hasOjt || hasPaper || hasPrac) {
                    hasNr = false;
                } else if (parseInt(t.Eva_NR) === 1 || rawMethod.includes('NOT REQUIRED') || rawMethod.includes('DUMMY') || rawMethod.includes('PROJECT')) {
                    hasNr = true;
                } else if (isExiTrainer) {
                    hasNr = true;
                } else {
                    hasOjt = true;
                }
                
                const chkNr = document.getElementById('chk_method_nr');
                if (chkNr) { chkNr.checked = hasNr; chkNr.disabled = true; }
                const chkPrac = document.getElementById('chk_method_prac');
                if (chkPrac) { chkPrac.checked = hasPrac; chkPrac.disabled = true; }
                const chkPaper = document.getElementById('chk_method_paper');
                if (chkPaper) { chkPaper.checked = hasPaper; chkPaper.disabled = true; }
                const chkOjt = document.getElementById('chk_method_ojt');
                if (chkOjt) { chkOjt.checked = hasOjt; chkOjt.disabled = true; }
                const chkTee = document.getElementById('chk_method_tee');
                if (chkTee) { chkTee.checked = hasTee; chkTee.disabled = true; }

                let matchedMethod = '';
                if (hasNr) {
                    matchedMethod = 'Not Required';
                } else {
                    const parts = [];
                    if (hasPrac) parts.push('Practical Test');
                    if (hasPaper) parts.push('Paper Test');
                    if (hasOjt) parts.push('On Job Observ.');
                    if (hasTee) parts.push('6M TEE');
                    matchedMethod = parts.length > 1 ? 'Both (' + parts.join(' & ') + ')' : (parts[0] || 'On Job Observ.');
                }
                if (document.getElementById('EvaluationType')) document.getElementById('EvaluationType').value = matchedMethod;

                if (document.getElementById('BudgetCategory')) document.getElementById('BudgetCategory').value = t.BudgetCategory || '';
                if (document.getElementById('TrainerFee')) document.getElementById('TrainerFee').value = t.TrainerFee || '';
                if (document.getElementById('TrainingType')) {
                    const rawType = (t.training_type || '').toUpperCase();
                    if (rawType === 'SKILL' || rawType === 'SKILLS' || rawType === 'OJT') {
                        document.getElementById('TrainingType').value = rawType === 'OJT' ? 'OJT' : 'SKILL';
                    } else if (rawType.includes('INHOUSE') || rawType === 'EXI' || rawTrainerType === 'EXI') {
                        document.getElementById('TrainingType').value = 'INHOUSE WITH EXTERNAL TRAINER';
                    } else if (rawType === 'EXTERNAL' || rawType === 'PUBLIC' || rawType === 'WEBINAR' || rawType === 'TEE' || rawTrainerType === 'EX' || rawTrainerType === 'EXTERNAL') {
                        document.getElementById('TrainingType').value = 'EXTERNAL';
                    } else {
                        document.getElementById('TrainingType').value = 'INTERNAL';
                    }
                }
                handleTrainingTypeChange(true);
                document.getElementById('TrainerEmpNo').value = '';
                
                if (rawTrainerType === 'EXI') {
                    if (document.getElementById('TrainerType')) document.getElementById('TrainerType').value = 'EXI';
                    handleTrainerTypeChange();
                    if (document.getElementById('TrainerNameExt')) document.getElementById('TrainerNameExt').value = t.Trainer || '';
                    if (document.getElementById('TrainerNameInt')) document.getElementById('TrainerNameInt').value = t.Trainer || '';
                } else if (rawTrainerType === 'EX' || rawTrainerType === 'EXTERNAL') {
                    if (document.getElementById('TrainerType')) document.getElementById('TrainerType').value = 'EXTERNAL';
                    handleTrainerTypeChange();
                    if (document.getElementById('TrainerNameExt')) document.getElementById('TrainerNameExt').value = t.Trainer || '';
                    if (document.getElementById('TrainerNameInt')) document.getElementById('TrainerNameInt').value = t.Trainer || '';
                } else {
                    if (document.getElementById('TrainerType')) document.getElementById('TrainerType').value = 'INTERNAL';
                    handleTrainerTypeChange();
                    if (document.getElementById('TrainerEmpNo')) document.getElementById('TrainerEmpNo').value = t.TrainerCode || '';
                    if (document.getElementById('TrainerNameInt')) document.getElementById('TrainerNameInt').value = t.Trainer || '';
                }
                
                document.querySelectorAll('#hg05Form .sap-input').forEach(el => {
                    el.classList.add('sap-input-readonly');
                    if (el.tagName === 'INPUT') {
                        el.readOnly = true;
                    }
                    if (el.tagName === 'SELECT') {
                        el.disabled = false;
                        el.style.pointerEvents = 'none';
                    }
                });

                if (document.getElementById('btnSetupHandoutsQuiz')) {
                    document.getElementById('btnSetupHandoutsQuiz').disabled = false;
                    document.getElementById('btnSetupHandoutsQuiz').style.pointerEvents = 'auto';
                }
                
                // Populate summary stats
                if (document.getElementById('lblTarget')) document.getElementById('lblTarget').innerText = t.Target || 0;
                if (document.getElementById('lblActual')) document.getElementById('lblActual').innerText = t.Actual || 0;
                
                if (typeof clearPaxFields === 'function') clearPaxFields();
                updateHg05Roster(data.participants || []);
            })
            .catch(err => {
                if (loadSequence !== sessionDetailLoadSequence) return;
                console.error("Error loading session details:", err);
                const errMsg = err.name === 'AbortError' 
                    ? 'Request timed out semasa memuat turun maklumat sesi. Sila cuba sekali lagi.' 
                    : (err.message || 'Tidak dapat memuat turun maklumat sesi latihan.');
                if (typeof window.showAlert === 'function') {
                    window.showAlert('danger', 'RALAT MEMUAT TURUN SESI', errMsg);
                } else if (typeof Swal === 'function') {
                    Swal.fire({ icon: 'error', title: 'RALAT', text: errMsg });
                } else {
                    alert(errMsg);
                }
            })
            .finally(() => {
                if (loadSequence !== sessionDetailLoadSequence) return;
                activeDetailsLoadingTrs = null;
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
                // Fallback keselamatan untuk pastikan overlay ditutup
                setTimeout(() => {
                    if (loadSequence !== sessionDetailLoadSequence) return;
                    const overlay = document.getElementById('processing-overlay');
                    if (overlay && overlay.style.display !== 'none') {
                        if (typeof window.stopProcessing === 'function') window.stopProcessing();
                        else overlay.style.display = 'none';
                    }
                }, 400);
            });
    }

    // Redirect to Training Handouts, Quiz & OJT Checklist Setup page (HG13)
    function goToHandoutsQuizSetup() {
        const trs = (document.getElementById('TRS')?.value || '').trim();

        // CASE 1: New Training Session (TRS === 'NEW' or New Mode)
        if (isEditMode && (!trs || trs === 'NEW')) {
            const title = (document.getElementById('TName')?.value || '').trim();
            const sDate = (document.getElementById('TSDate')?.value || '').trim();
            const eDate = (document.getElementById('TEDate')?.value || '').trim();
            const targetVal = parseInt(document.getElementById('Target')?.value) || 0;
            const trType = (document.getElementById('TrainingType')?.value || '').trim();
            const ojtNo = (document.getElementById('OJTNo')?.value || '').trim();

            if (!title) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Training Title Required',
                        text: 'Please enter a Training Title before saving and proceeding to Handouts & Quiz setup.',
                        confirmButtonColor: '#004085'
                    });
                } else {
                    alert('Please enter a Training Title first.');
                }
                document.getElementById('TName')?.focus();
                return;
            }

            if (!sDate || !eDate) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Training Dates Required',
                        text: 'Please specify the Start Date and End Date before proceeding.',
                        confirmButtonColor: '#004085'
                    });
                } else {
                    alert('Please specify the Start Date and End Date first.');
                }
                return;
            }

            if (targetVal <= 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Target Participants Required',
                        text: 'Please specify a Planned Target (Capacity) of at least 1 pax.',
                        confirmButtonColor: '#004085'
                    });
                } else {
                    alert('Please specify a Planned Target capacity first.');
                }
                document.getElementById('Target')?.focus();
                return;
            }

            if (trType === 'OJT' && !ojtNo) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'OJT Code Required',
                        text: 'Please select an OJT Code / Topic before proceeding.',
                        confirmButtonColor: '#004085'
                    });
                } else {
                    alert('Please select an OJT Code / Topic first.');
                }
                return;
            }

            // Prompt user with SweetAlert2 Executive Light Mode Dialog
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: 'Save & Advance to Setup?',
                    html: `
                        <div style="font-size: 12px; color: #334155; line-height: 1.5; text-align: left; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 12px 14px;">
                            <div style="margin-bottom: 8px;"><strong>Title:</strong> <span style="color: #004085; font-weight: 700;">${escapeHtml(title)}</span></div>
                            <div class="text-muted" style="font-size: 11px; margin-bottom: 8px;">
                                This new session must be saved to the database first to generate its official <strong>TRS Number</strong> before attaching Handouts, Quiz Questions, or OJT Checklists (HG13).
                            </div>
                            <div class="p-2 rounded" style="background-color: #eff6ff; border: 1px solid #bfdbfe; font-size: 11px; color: #1e40af;">
                                <i class="bi bi-arrow-right-circle-fill mr-1"></i> Save this session now and proceed directly to <strong>HG13 Setup</strong>?
                            </div>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: '<i class="bi bi-save2-fill mr-1"></i> Save &amp; Advance (HG13)',
                    cancelButtonText: '<i class="bi bi-x-circle mr-1"></i> Stay on HG05',
                    confirmButtonColor: '#15803d',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true
                }).then((res) => {
                    if (res.isConfirmed) {
                        submitSessionForm(true);
                    }
                });
            } else {
                if (confirm('This session must be saved first to generate a TRS number. Save and advance now?')) {
                    submitSessionForm(true);
                }
            }
            return;
        }

        // CASE 2: Existing Session with Unsaved Changes (Edit Mode)
        if (isEditMode && trs && trs !== 'NEW') {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: 'Save Changes Before Advancing?',
                    html: `
                        <div style="font-size: 12px; color: #334155; text-align: left;">
                            Session <strong style="font-family: monospace; color: #004085;">[${escapeHtml(trs)}]</strong> has unsaved modifications. Would you like to save changes and proceed to HG13 Setup?
                        </div>
                    `,
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: '<i class="bi bi-save2-fill mr-1"></i> Save &amp; Advance',
                    denyButtonText: '<i class="bi bi-arrow-right mr-1"></i> Proceed Without Saving',
                    cancelButtonText: '<i class="bi bi-x-circle mr-1"></i> Cancel',
                    confirmButtonColor: '#15803d',
                    denyButtonColor: '#0284c7',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true
                }).then((res) => {
                    if (res.isConfirmed) {
                        submitSessionForm(true);
                    } else if (res.isDenied) {
                        sessionStorage.setItem('hg05_active_session', trs);
                        window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(trs)}?ref=hg05`;
                    }
                });
            } else {
                if (confirm('Save changes before proceeding?')) {
                    submitSessionForm(true);
                } else {
                    sessionStorage.setItem('hg05_active_session', trs);
                    window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(trs)}?ref=hg05`;
                }
            }
            return;
        }

        // CASE 3: Existing Session Selected (Normal View Mode)
        if (trs && trs !== 'NEW') {
            sessionStorage.setItem('hg05_active_session', trs);
            window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(trs)}?ref=hg05`;
            return;
        }

        // CASE 4: Initial Empty State (No Session Selected)
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                title: 'No Session Selected',
                text: 'Please select an existing training session from the list, or click "New" on the toolbar to create a new session first.',
                confirmButtonColor: '#004085'
            });
        } else {
            alert('Please select or create a training session first.');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const teeReq = document.getElementById('TEERequired');
        if (teeReq) {
            teeReq.addEventListener('change', function() {
                const trType = document.getElementById('TrainingType');
                if (!trType) return;
                if (this.value === 'YES') {
                    if (trType.value === 'BRIEFING' || trType.value === 'OJT') {
                        trType.value = 'GENERAL_F2F';
                        handleTrainingTypeChange(true);
                    }
                }
            });
        }
    });
</script>
