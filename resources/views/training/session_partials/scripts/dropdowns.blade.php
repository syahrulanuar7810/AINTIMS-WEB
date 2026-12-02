<script>
    let hg05CatalogRequest;
    let hg05CatalogTimer;
    let hg05TopicDetailSequence = 0;

    function clearHg05CatalogResults() {
        clearTimeout(hg05CatalogTimer);
        hg05CatalogRequest?.abort();
        const results = document.getElementById('hg05CatalogResults');
        if (results) results.replaceChildren();
    }

    function queueHg05CatalogSearch() {
        clearHg05CatalogResults();
        hg05CatalogTimer = setTimeout(searchHg05Catalog, 220);
    }

    async function searchHg05Catalog() {
        clearHg05CatalogResults();
        if (!isEditMode || document.getElementById('TrainingType').value !== 'OJT') return;

        const selection = document.getElementById('hg05CatalogSelection').value;
        const sop = document.getElementById('hg05CatalogSop');
        sop.disabled = selection !== 'SOPNO';
        const results = document.getElementById('hg05CatalogResults');
        const request = new AbortController();
        hg05CatalogRequest = request;
        const params = new URLSearchParams({
            catalog: 'hg05', selection,
            sop: sop.disabled ? '' : sop.value.trim(),
            search: document.getElementById('hg05CatalogSearch').value.trim()
        });
        if (selection === 'SOPNO' && !params.get('sop')) {
            results.textContent = 'Enter an SOP number to find linked topics.';
            return;
        }

        try {
            const response = await fetch(@json(route('api.training.available_topics')) + '?' + params, {
                signal: request.signal, headers: { Accept: 'application/json' }
            });
            if (!response.ok) throw new Error('Catalog request failed');
            const { data } = await response.json();
            if (request.signal.aborted) return;
            if (!data.length) results.textContent = 'No matching topics.';
            data.forEach(topic => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action py-1';
                button.textContent = [topic.TopicNo, topic.Topic, topic.OJTCodeNo].filter(Boolean).join(' · ');
                button.addEventListener('click', () => {
                    const topicNo = String(topic.TopicNo || '').trim();
                    const title = String(topic.Topic || '').trim();
                    const ojtCode = String(topic.OJTCodeNo || '').trim();
                    document.getElementById('TopicNo').value = topicNo;
                    document.getElementById('TName').value = title;
                    document.getElementById('OJTNo').value = ojtCode;
                    lookupOjtTopicWithNo(topicNo, ojtCode, title);
                    clearHg05CatalogResults();
                });
                results.appendChild(button);
            });
        } catch {
            if (!request.signal.aborted) results.textContent = 'Unable to load topics. Try again.';
        }
    }

    function handleOjtNoFocus() {
        if (isEditMode && !document.getElementById('OJTNo').readOnly) {
            filterOjtDropdown();
        }
    }

    function handleOjtNoInput() {
        if (isEditMode && !document.getElementById('OJTNo').readOnly) {
            if (document.getElementById('TrainingType').value === 'OJT') {
                document.getElementById('TopicNo').value = '';
                document.getElementById('TName').value = '';
                hg05TopicDetailSequence++;
            }
            filterOjtDropdown();
        }
    }

    function filterOjtDropdown() {
        const menu = document.getElementById('ojtDropdownMenu');
        if (!menu) return;
        
        if (typeof ojtTopics === 'undefined' || !Array.isArray(ojtTopics) || ojtTopics.length === 0) {
            menu.style.display = 'none';
            return;
        }

        const query = (document.getElementById('OJTNo')?.value || '').toLowerCase().trim();
        
        // Filter items matching OJT Number, Topic Number, or Topic Title
        const filtered = ojtTopics.filter(item => {
            if (!query) return true;
            return (item.OJTNo || '').toLowerCase().includes(query) || 
                   (item.TopicNo || '').toLowerCase().includes(query) || 
                   (item.Topic || '').toLowerCase().includes(query);
        });

        // Limit to 25 items for high performance and clean display
        const limited = filtered.slice(0, 25);

        menu.innerHTML = '';
        if (limited.length === 0) {
            menu.innerHTML = '<div class="p-2.5 text-center text-muted font-italic" style="font-size: 11px;">No matching OJT Code or Topic found.</div>';
            menu.style.display = 'block';
        } else {
            limited.forEach(item => {
                const div = document.createElement('div');
                div.className = 'dropdown-item p-2 border-bottom';
                div.style.cursor = 'pointer';
                const ojtText = item.OJTNo && item.OJTNo !== '-' ? escapeHtml(item.OJTNo) : 'GENERAL / NO OJT';
                const topicNoText = item.TopicNo ? escapeHtml(item.TopicNo) : '-';
                const topicTitleText = escapeHtml(item.Topic || '');
                
                div.innerHTML = `<div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-primary font-monospace" style="font-size: 11.5px;">${ojtText}</strong>
                                    <span class="badge badge-secondary" style="font-size: 9.5px; font-weight: 700;">Topic #: ${topicNoText}</span>
                                 </div>
                                 <div class="text-dark font-weight-bold text-truncate" style="font-size: 11px;" title="${topicTitleText}">${topicTitleText}</div>`;
                div.onmousedown = function(e) {
                    e.preventDefault(); // Prevent blur before click executes
                };
                div.onclick = function() {
                    if (document.getElementById('OJTNo')) document.getElementById('OJTNo').value = item.OJTNo || '';
                    if (document.getElementById('TName')) document.getElementById('TName').value = item.Topic || '';
                    if (document.getElementById('TopicNo')) document.getElementById('TopicNo').value = item.TopicNo || '';
                    lookupOjtTopicWithNo(item.TopicNo || item.OJTNo, item.OJTNo, item.Topic);
                    menu.style.display = 'none';
                };
                menu.appendChild(div);
            });
            menu.style.display = 'block';
        }
    }

    // Hide dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const ojtInput = document.getElementById('OJTNo');
        const ojtMenu = document.getElementById('ojtDropdownMenu');
        if (ojtInput && ojtMenu && !ojtInput.contains(e.target) && !ojtMenu.contains(e.target)) {
            ojtMenu.style.display = 'none';
        }
    });

    function handleVenueFocus() {
        if (isEditMode) {
            filterVenueDropdown();
        }
    }

    function handleVenueInput() {
        if (isEditMode) {
            filterVenueDropdown();
        }
    }

    function filterVenueDropdown() {
        const query = document.getElementById('Venue').value.toLowerCase().trim();
        const menu = document.getElementById('venueDropdownMenu');
        if (!menu) return;

        const filtered = venues.filter(v => v.toLowerCase().includes(query));
        const limited = filtered.slice(0, 15);

        menu.innerHTML = '';
        if (limited.length === 0) {
            menu.style.display = 'none';
        } else {
            limited.forEach(vName => {
                const div = document.createElement('div');
                div.className = 'dropdown-item';
                div.innerText = vName;
                div.onclick = function() {
                    document.getElementById('Venue').value = vName;
                    menu.style.display = 'none';
                };
                menu.appendChild(div);
            });
            menu.style.display = 'block';
        }
    }

    function handleTrainerExtFocus() {
        const trType = document.getElementById('TrainerType')?.value;
        if (isEditMode && (trType === 'EXTERNAL' || trType === 'EXI')) {
            filterTrainerExtDropdown();
        }
    }

    function handleTrainerExtInput() {
        const trType = document.getElementById('TrainerType')?.value;
        if (isEditMode && (trType === 'EXTERNAL' || trType === 'EXI')) {
            filterTrainerExtDropdown();
        }
    }

    function filterTrainerExtDropdown() {
        const query = (document.getElementById('TrainerNameInt').value || '').toLowerCase().trim();
        const menu = document.getElementById('trainerDropdownMenu');
        if (!menu) return;

        const filtered = externalTrainers.filter(t => (t.name || '').toLowerCase().includes(query));
        const limited = filtered.slice(0, 15);

        menu.innerHTML = '';
        if (limited.length === 0) {
            menu.style.display = 'none';
        } else {
            limited.forEach(item => {
                const div = document.createElement('div');
                div.className = 'dropdown-item';
                div.innerText = item.name;
                div.onclick = function() {
                    document.getElementById('TrainerNameInt').value = item.name;
                    if (document.getElementById('TrainerNameExt')) document.getElementById('TrainerNameExt').value = item.name;
                    if (item.salutation && document.getElementById('TrainerSalutation')) document.getElementById('TrainerSalutation').value = item.salutation;
                    if (item.field && document.getElementById('TrainerField')) document.getElementById('TrainerField').value = item.field;
                    menu.style.display = 'none';
                };
                menu.appendChild(div);
            });
            menu.style.display = 'block';
        }
    }

    let titleSearchTimeout = null;

    function handleTitleFocus() {
        if (isEditMode) {
            filterTitleDropdown();
        }
    }

    function handleTitleInput() {
        if (titleSearchTimeout) clearTimeout(titleSearchTimeout);
        titleSearchTimeout = setTimeout(() => {
            filterTitleDropdown();
        }, 250);
    }

    function filterTitleDropdown() {
        if (!isEditMode || ['SKILL', 'OJT'].includes(document.getElementById('TrainingType').value)) return;
        const query = document.getElementById('TName').value.trim();
        const menu = document.getElementById('titleDropdownMenu');
        if (!menu) return;

        if (query.length < 2) {
            menu.style.display = 'none';
            return;
        }

        const searchTitlesUrl = @json(url('/api/training-titles/search')) + `?q=${encodeURIComponent(query)}`;
        fetch(searchTitlesUrl)
            .then(res => res.json())
            .then(titlesList => {
                if (!isEditMode || ['SKILL', 'OJT'].includes(document.getElementById('TrainingType').value) || document.getElementById('TName').value.trim() !== query) return;
                menu.innerHTML = '';
                if (titlesList.length === 0) {
                    menu.style.display = 'none';
                } else {
                    titlesList.forEach(title => {
                        const div = document.createElement('div');
                        div.className = 'dropdown-item';
                        div.innerText = title;
                        div.onclick = function() {
                            document.getElementById('TName').value = title;
                            lookupOjtTopicWithNo('', '', title);
                            menu.style.display = 'none';
                        };
                        menu.appendChild(div);
                    });
                    menu.style.display = 'block';
                }
            })
            .catch(err => {
                console.error("Error searching training titles:", err);
            });
    }

    document.addEventListener('click', function(e) {
        const ojtInput = document.getElementById('OJTNo');
        const ojtMenu = document.getElementById('ojtDropdownMenu');
        if (ojtInput && ojtMenu && !ojtInput.contains(e.target) && !ojtMenu.contains(e.target)) {
            ojtMenu.style.display = 'none';
        }
        const venueInput = document.getElementById('Venue');
        const venueMenu = document.getElementById('venueDropdownMenu');
        if (venueInput && venueMenu && !venueInput.contains(e.target) && !venueMenu.contains(e.target)) {
            venueMenu.style.display = 'none';
        }
        const trainerInput = document.getElementById('TrainerNameExt');
        const trainerMenu = document.getElementById('trainerDropdownMenu');
        if (trainerInput && trainerMenu && !trainerInput.contains(e.target) && !trainerMenu.contains(e.target)) {
            trainerMenu.style.display = 'none';
        }
        const titleInput = document.getElementById('TName');
        const titleMenu = document.getElementById('titleDropdownMenu');
        if (titleInput && titleMenu && !titleInput.contains(e.target) && !titleMenu.contains(e.target)) {
            titleMenu.style.display = 'none';
        }
    });

    function lookupOjtTopic() {
        const trType = document.getElementById('TrainingType');
        if (!isEditMode || trType?.value === 'SKILL') return;
        if (trType && (!trType.value || trType.value === '')) {
            trType.value = 'INTERNAL';
        }
        const query = (document.getElementById('OJTNo')?.value || '').trim();
        if (!query) {
            document.getElementById('OJTNo')?.focus();
            filterOjtDropdown();
            return;
        }

        const match = ojtTopics.find(item => 
            (item.OJTNo && item.OJTNo.toLowerCase() === query.toLowerCase()) ||
            (item.TopicNo && item.TopicNo.toLowerCase() === query.toLowerCase()) ||
            (item.Topic && item.Topic.toLowerCase() === query.toLowerCase())
        ) || ojtTopics.find(item => 
            (item.OJTNo && item.OJTNo.toLowerCase().includes(query.toLowerCase())) ||
            (item.TopicNo && item.TopicNo.toLowerCase().includes(query.toLowerCase())) ||
            (item.Topic && item.Topic.toLowerCase().includes(query.toLowerCase()))
        );

        if (match) {
            document.getElementById('OJTNo').value = match.OJTNo;
            document.getElementById('TopicNo').value = match.TopicNo;
            document.getElementById('TName').value = match.Topic;
            lookupOjtTopicWithNo(match.TopicNo || match.OJTNo, match.OJTNo, match.Topic);
            const menu = document.getElementById('ojtDropdownMenu');
            if (menu) menu.style.display = 'none';
            return;
        }

        lookupOjtTopicWithNo(query);
    }

    function lookupOjtTopicWithNo(topicNo, ojtCodeNo, expectedTitle) {
        const trType = document.getElementById('TrainingType');
        if (trType?.value === 'SKILL') return;
        const sequence = ++hg05TopicDetailSequence;
        if (trType && (!trType.value || trType.value === '')) {
            trType.value = 'INTERNAL';
        }

        // Instant auto-fill from client-side ojtTopics cache
        const cached = ojtTopics.find(item => 
            (topicNo && (item.TopicNo === topicNo || item.OJTNo === topicNo)) ||
            (ojtCodeNo && (item.OJTNo === ojtCodeNo || item.TopicNo === ojtCodeNo)) ||
            (expectedTitle && item.Topic && item.Topic.toLowerCase() === expectedTitle.toLowerCase())
        );

        if (cached) {
            if (cached.TopicNo) document.getElementById('TopicNo').value = cached.TopicNo;
            if (cached.OJTNo) document.getElementById('OJTNo').value = cached.OJTNo;
            if (cached.Topic) document.getElementById('TName').value = cached.Topic;
        } else {
            if (topicNo && topicNo.startsWith('TR')) {
                document.getElementById('TopicNo').value = topicNo;
            }
            if (ojtCodeNo) {
                document.getElementById('OJTNo').value = ojtCodeNo;
            }
            if (expectedTitle) {
                document.getElementById('TName').value = expectedTitle;
            }
        }

        const queryCode = (cached && cached.TopicNo) ? cached.TopicNo : (topicNo || ojtCodeNo);
        let url = @json(url('/api/ojt-topic')) + `/${encodeURIComponent(queryCode)}`;
        const ojtParam = (cached && cached.OJTNo) ? cached.OJTNo : ojtCodeNo;
        if (ojtParam) {
            url += `?ojt=${encodeURIComponent(ojtParam)}`;
        }

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (sequence !== hg05TopicDetailSequence || trType?.value === 'SKILL') return;
                if (data.error) {
                    console.warn("OJT Topic API warning:", data.error);
                    return;
                }
                
                // Auto-fill Topic Number from master topic details
                if (data.TopicNo) {
                    document.getElementById('TopicNo').value = data.TopicNo;
                }
                if (data.OJTCodeNo && data.OJTCodeNo !== '-') {
                    document.getElementById('OJTNo').value = data.OJTCodeNo;
                }
                document.getElementById('TName').value = expectedTitle || data.Topic || '';
                
                let method = '';
                let hasOjt = false;
                let hasPaper = false;
                let hasPrac = false;
                let hasTee = false;
                let hasNr = false;

                if (parseInt(data.Eva_Practical) === 1) hasPrac = true;
                if (parseInt(data.Eva_Paper) === 1) hasPaper = true;
                if (parseInt(data.Eva_OJob) === 1) hasOjt = true;
                if (parseInt(data.Eva_TEE) === 1) hasTee = true;

                // Parse evaluations array from API if present
                if (data.evaluations && Array.isArray(data.evaluations) && data.evaluations.length > 0) {
                    data.evaluations.forEach(e => {
                        const trimmedE = String(e).trim().toUpperCase();
                        if (trimmedE.includes('PRACTICAL')) hasPrac = true;
                        if (trimmedE.includes('PAPER') || trimmedE.includes('WRITTEN') || trimmedE.includes('QUIZ')) hasPaper = true;
                        if (trimmedE.includes('JOB') || trimmedE.includes('OBSERV') || trimmedE.includes('OJT')) hasOjt = true;
                        if (trimmedE.includes('TEE') || trimmedE.includes('EFFECTIVENESS') || trimmedE.includes('6M')) hasTee = true;
                    });
                }

                if (hasTee || hasPrac || hasPaper || hasOjt) {
                    hasNr = false;
                } else if (parseInt(data.Eva_NR) === 1) {
                    hasNr = true;
                } else {
                    hasOjt = true; // Fallback to On Job Observation for OJT topics
                }
                
                if (hasNr) {
                    method = 'Not Required';
                } else {
                    const parts = [];
                    if (hasPrac) parts.push('Practical Test');
                    if (hasPaper) parts.push('Paper Test');
                    if (hasOjt) parts.push('On Job Observ.');
                    if (hasTee) parts.push('6M TEE');

                    if (parts.length > 1) {
                        method = 'Both (' + parts.join(' & ') + ')';
                    } else if (parts.length === 1) {
                        method = parts[0];
                    }
                }

                // Ensure checkboxes are interactive when in edit mode
                if (typeof isEditMode !== 'undefined' && isEditMode) {
                    ['chk_method_nr', 'chk_method_prac', 'chk_method_paper', 'chk_method_ojt', 'chk_method_tee'].forEach(id => {
                        const el = document.getElementById(id);
                        if (el) el.disabled = false;
                    });
                }

                const chkNr = document.getElementById('chk_method_nr');
                if (chkNr) chkNr.checked = hasNr;
                const chkPrac = document.getElementById('chk_method_prac');
                if (chkPrac) chkPrac.checked = hasPrac;
                const chkPaper = document.getElementById('chk_method_paper');
                if (chkPaper) chkPaper.checked = hasPaper;
                const chkOjt = document.getElementById('chk_method_ojt');
                if (chkOjt) chkOjt.checked = hasOjt;
                const chkTee = document.getElementById('chk_method_tee');
                if (chkTee) chkTee.checked = hasTee;

                if (hasTee && document.getElementById('TEERequired')) document.getElementById('TEERequired').value = 'YES';
                if (document.getElementById('EvaluationType')) document.getElementById('EvaluationType').value = method;
            })
            .catch(err => {
                if (sequence !== hg05TopicDetailSequence || trType?.value === 'SKILL') return;
                console.error(err);
                alert('Error fetching OJT Topic details');
            });
    }

    // =========================================================================
    // INTERNAL TRAINER EMPLOYEE LOOKUP & LIVE TYPEAHEAD (HG05)
    // =========================================================================
    let _lastLoadedTrainerEmpNo = null;
    let trainerSearchTimer = null;
    let selectedTrainerIndex = -1;

    function lookupTrainerEmployee(explicitEmpNo) {
        const empNo = (explicitEmpNo || document.getElementById('TrainerEmpNo').value || '').trim();
        const trType = (document.getElementById('TrainerType')?.value || '').toUpperCase();
        
        if (trType !== 'INTERNAL') return;

        if (!empNo) {
            document.getElementById('TrainerNameInt').value = '';
            _lastLoadedTrainerEmpNo = null;
            return;
        }

        if (empNo === _lastLoadedTrainerEmpNo) return;
        _lastLoadedTrainerEmpNo = empNo;

        // 1. FAST PATH: Check RAM cache _activeStaffDirectory (<0.2ms)
        if (typeof _activeStaffDirectory !== 'undefined' && Array.isArray(_activeStaffDirectory) && _activeStaffDirectory.length > 0) {
            const upper = empNo.toUpperCase();
            const found = _activeStaffDirectory.find(e => (e.empno || e.EmpNo || '').toUpperCase() === upper);
            if (found) {
                document.getElementById('TrainerNameInt').value = found.empname || found.EmpName || '';
                return;
            }
        }

        // 2. AJAX Path: /training/session/employee/{empno}
        $.ajax({
            url: '{{ url("/training/session/employee") }}/' + encodeURIComponent(empNo),
            type: 'GET',
            success: function(res) {
                if (res && res.success && res.employee) {
                    const emp = res.employee;
                    document.getElementById('TrainerNameInt').value = emp.EmpName || '';
                } else {
                    fallbackTrainerDetails(empNo);
                }
            },
            error: function() {
                fallbackTrainerDetails(empNo);
            }
        });
    }

    function fallbackTrainerDetails(empNo) {
        fetch('{{ url("/employee/details") }}/' + encodeURIComponent(empNo))
            .then(res => res.json())
            .then(data => {
                if (data && !data.error && (data.name || data.empname)) {
                    document.getElementById('TrainerNameInt').value = data.name || data.empname;
                } else {
                    document.getElementById('TrainerNameInt').value = 'Employee not found';
                }
            })
            .catch(err => {
                console.error(err);
                document.getElementById('TrainerNameInt').value = 'Employee not found';
            });
    }

    function performLiveTrainerSearch(rawQuery) {
        const trType = (document.getElementById('TrainerType')?.value || '').toUpperCase();
        if (trType !== 'INTERNAL') {
            $('#trainer-live-search-dropdown').addClass('d-none').hide();
            return;
        }

        const query = (rawQuery || '').trim();
        selectedTrainerIndex = -1;

        if (!query || query === '-') {
            $('#trainer-live-search-dropdown').addClass('d-none').hide();
            $('#trainer-live-search-list').empty();
            return;
        }

        // 1. FAST PATH: RAM Cache (<0.2ms)
        if (typeof _activeStaffDirectory !== 'undefined' && Array.isArray(_activeStaffDirectory) && _activeStaffDirectory.length > 0) {
            const upperQ = query.toUpperCase();
            const prefixMatches = [];
            const containsMatches = [];

            for (let i = 0; i < _activeStaffDirectory.length; i++) {
                const emp = _activeStaffDirectory[i];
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
                clearTimeout(trainerSearchTimer);
                renderLiveTrainerDropdown(matches);
                return;
            }
        }

        // 2. SLOW PATH: Server Search Fallback
        clearTimeout(trainerSearchTimer);
        trainerSearchTimer = setTimeout(() => {
            $.ajax({
                url: '{{ route("employee.search") }}',
                type: 'GET',
                data: { q: query },
                success: function(res) {
                    const trainerType = document.getElementById('TrainerType')?.value;
                    if (trainerType === 'INTERNAL' && isEditMode) renderLiveTrainerDropdown(res);
                },
                error: function() {
                    $('#trainer-live-search-dropdown').addClass('d-none').hide();
                }
            });
        }, 120);
    }

    function renderLiveTrainerDropdown(res) {
        const list = $('#trainer-live-search-list');
        list.empty();
        selectedTrainerIndex = -1;

        if (!res || res.length === 0) {
            list.append('<div class="p-2 text-center text-muted font-italic" style="font-size: 10px;">NO MATCHING EMPLOYEES</div>');
            $('#trainer-live-search-dropdown').removeClass('d-none').show();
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
                selectTrainerFromTypeahead(empNo, empName);
            });

            list.append(item);
        });

        $('#trainer-live-search-dropdown').removeClass('d-none').show();
    }

    function selectTrainerFromTypeahead(empNo, empName) {
        _lastLoadedTrainerEmpNo = empNo;
        $('#TrainerEmpNo').val(empNo);
        $('#TrainerNameInt').val(empName);
        $('#trainer-live-search-dropdown').addClass('d-none').hide();
        $('#trainer-live-search-list').empty();
    }

    function highlightTrainerTypeaheadItem(items) {
        items.removeClass('active');
        if (selectedTrainerIndex >= 0 && selectedTrainerIndex < items.length) {
            const active = $(items[selectedTrainerIndex]);
            active.addClass('active');
            const dropdown = $('#trainer-live-search-dropdown');
            const itemTop = active.position().top;
            if (itemTop < 0) {
                dropdown.scrollTop(dropdown.scrollTop() + itemTop);
            } else if (itemTop + active.outerHeight() > dropdown.height()) {
                dropdown.scrollTop(dropdown.scrollTop() + (itemTop + active.outerHeight() - dropdown.height()));
            }
        }
    }

    function handleTrainerKeydown(e) {
        const dropdown = $('#trainer-live-search-dropdown');
        const items = dropdown.find('.emp-autocomplete-item[data-empno]');

        if (!dropdown.hasClass('d-none') && items.length > 0) {
            if (e.which === 40) { // Down
                e.preventDefault();
                selectedTrainerIndex = (selectedTrainerIndex + 1) % items.length;
                highlightTrainerTypeaheadItem(items);
                return;
            } else if (e.which === 38) { // Up
                e.preventDefault();
                selectedTrainerIndex = (selectedTrainerIndex - 1 + items.length) % items.length;
                highlightTrainerTypeaheadItem(items);
                return;
            } else if (e.which === 13) { // Enter
                e.preventDefault();
                if (selectedTrainerIndex >= 0 && selectedTrainerIndex < items.length) {
                    const activeItem = $(items[selectedTrainerIndex]);
                    selectTrainerFromTypeahead(activeItem.data('empno'), activeItem.data('empname'));
                } else {
                    dropdown.addClass('d-none').hide();
                    lookupTrainerEmployee();
                }
                return;
            } else if (e.which === 27) { // Escape
                dropdown.addClass('d-none').hide();
                return;
            }
        } else if (e.which === 13) {
            e.preventDefault();
            lookupTrainerEmployee();
        }
    }

    function openTrainerLookupModal() {
        if (!isEditMode) return;
        window._lookupTarget = 'trainer';
        const labelEl = document.getElementById('modalPaxLookupLabel');
        if (labelEl) labelEl.innerHTML = '<i class="bi bi-person-badge-fill mr-1"></i> Select Internal Trainer';
        $('#modalPaxLookup').modal('show');
        setTimeout(() => {
            const input = document.getElementById('paxLookupSearch');
            if (input) {
                input.value = '';
                input.focus();
                if (typeof onPaxLookupSearchInput === 'function') {
                    onPaxLookupSearchInput('');
                }
            }
        }, 300);
    }

    $(document).ready(function() {
        let trainerDebounce = null;

        $('#TrainerEmpNo').on('input', function() {
            const trType = ($('#TrainerType').val() || '').toUpperCase();
            if (trType !== 'INTERNAL') return;

            const val = $(this).val().trim();
            performLiveTrainerSearch(val);

            // Auto-load if user types complete employee number (4+ chars)
            clearTimeout(trainerDebounce);
            if (val.length >= 4 && val !== '-') {
                trainerDebounce = setTimeout(() => {
                    lookupTrainerEmployee(val);
                }, 350);
            }
        });

        $('#TrainerEmpNo').on('change blur', function() {
            const trType = ($('#TrainerType').val() || '').toUpperCase();
            if (trType === 'INTERNAL') {
                lookupTrainerEmployee();
            }
        });

        $('#TrainerEmpNo').on('focus click', function() {
            const trType = ($('#TrainerType').val() || '').toUpperCase();
            if (trType === 'INTERNAL') {
                const val = $(this).val().trim();
                if (val && val !== '-') {
                    performLiveTrainerSearch(val);
                }
            }
        });

        $('#TrainerNameInt').on('input', function() {
            const trType = ($('#TrainerType').val() || '').toUpperCase();
            if (trType === 'INTERNAL') {
                const val = $(this).val().trim();
                performLiveTrainerSearch(val);
            }
        });

        $('#TrainerNameInt').on('focus click', function() {
            const trType = ($('#TrainerType').val() || '').toUpperCase();
            if (trType === 'INTERNAL') {
                const val = $(this).val().trim();
                if (val && val !== '-') {
                    performLiveTrainerSearch(val);
                }
            }
        });

        $('#TrainerEmpNo, #TrainerNameInt').on('keydown', function(e) {
            const trType = ($('#TrainerType').val() || '').toUpperCase();
            if (trType === 'INTERNAL') {
                handleTrainerKeydown(e);
            }
        });

        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#TrainerEmpNo, #TrainerNameInt, #trainer-live-search-dropdown').length) {
                $('#trainer-live-search-dropdown').addClass('d-none').hide();
            }
        });
    });
</script>
