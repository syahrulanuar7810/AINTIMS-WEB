<script>
    let appList = [];
    let sopList = [];
    let trainerList = [];
    let isEditMode = false;
    let selectedTopicNo = '';

    // Training Records state (Sessions HR_0026 & Trainee Completions HR_0020)
    let topicTrainingSessions = [];
    let topicTrainingRecords  = [];
    let activeTrRecordView    = 'sessions';

    const masterSopMap = @json($sopMap);
    const divSecMap = @json($divSecMap);
    const allSections = @json($sections);

    // Cascading Organization Scope maps & masters
    const divToDept = @json($divToDept ?? []);
    const deptToSec = @json($deptToSec ?? []);
    const secToSub  = @json($secToSub ?? []);
    const subToUnit = @json($subToUnit ?? []);

    const allDivisions   = @json($divisions);
    const allDepartments = @json($departments);
    const allSubsections = @json($subsections);
    const allUnits       = @json($units);

    // Fast Code -> Name lookups
    const divNameMap  = {}; (allDivisions || []).forEach(d => { if (d && d.CODE) divNameMap[d.CODE.trim()] = (d.CODENAME || '').trim(); });
    const deptNameMap = {}; (allDepartments || []).forEach(d => { if (d && d.CODE) deptNameMap[d.CODE.trim()] = (d.CODENAME || '').trim(); });
    const secNameMap  = {}; (allSections || []).forEach(s => { if (s && s.CODE) secNameMap[s.CODE.trim()] = (s.CODENAME || '').trim(); });
    const subNameMap  = {}; (allSubsections || []).forEach(s => { if (s && s.CODE) subNameMap[s.CODE.trim()] = (s.CODENAME || '').trim(); });
    const unitNameMap = {}; (allUnits || []).forEach(u => { if (u && u.CODE) unitNameMap[u.CODE.trim()] = (u.CODENAME || '').trim(); });

    // Employee masters for Trainer dynamic search (SY_0100)
    const allEmployees = @json($employees->map(fn($e) => ['id' => trim($e->EmpNo ?? ''), 'name' => trim($e->EmpName ?? '')])->values());
    const masterEmployeeMap = {};
    (allEmployees || []).forEach(e => { if (e && e.id) masterEmployeeMap[e.id] = e.name; });

    // Synchronize full names into text boxes beside comboboxes
    function syncOrgFullNames() {
        const div  = ($('#app_div_select').val() || '-').trim();
        const dept = ($('#app_dept_select').val() || '-').trim();
        const sec  = ($('#app_sec_select').val() || '-').trim();
        const sub  = ($('#app_subsec_select').val() || '-').trim();
        const unit = ($('#app_unit_select').val() || '-').trim();

        $('#app_div_name').val((div !== '-') ? (divNameMap[div] || '') : '');
        $('#app_dept_name').val((dept !== '-') ? (deptNameMap[dept] || '') : '');
        $('#app_sec_name').val((sec !== '-') ? (secNameMap[sec] || '') : '');
        $('#app_subsec_name').val((sub !== '-') ? (subNameMap[sub] || '') : '');
        $('#app_unit_name').val((unit !== '-') ? (unitNameMap[unit] || '') : '');
    }

    // Update bottom description breadcrumb for 3-char codes
    function updateOrgHint() {
        syncOrgFullNames();
        const div  = $('#app_div_select').val()    || '-';
        const dept = $('#app_dept_select').val()   || '-';
        const sec  = $('#app_sec_select').val()    || '-';
        const sub  = $('#app_subsec_select').val() || '-';
        const unit = $('#app_unit_select').val()   || '-';

        let parts = [];
        if (div !== '-')  parts.push(`DIV: <strong style="color:#004085;">${div}</strong> <span style="color:#475569; font-weight:600;">(${divNameMap[div] || 'Division'})</span>`);
        if (dept !== '-') parts.push(`DEPT: <strong style="color:#004085;">${dept}</strong> <span style="color:#475569; font-weight:600;">(${deptNameMap[dept] || 'Dept'})</span>`);
        if (sec !== '-')  parts.push(`SECT: <strong style="color:#004085;">${sec}</strong> <span style="color:#475569; font-weight:600;">(${secNameMap[sec] || 'Section'})</span>`);
        if (sub !== '-')  parts.push(`SUB: <strong style="color:#004085;">${sub}</strong> <span style="color:#475569; font-weight:600;">(${subNameMap[sub] || 'Sub-Section'})</span>`);
        if (unit !== '-') parts.push(`UNIT: <strong style="color:#004085;">${unit}</strong> <span style="color:#475569; font-weight:600;">(${unitNameMap[unit] || 'Unit'})</span>`);

        if (parts.length > 0) {
            $('#orgScopeHint').html(parts.join(' <span style="color:#0284c7; margin:0 4px; font-weight:bold;">➔</span> '));
        } else {
            $('#orgScopeHint').html('<span style="color:#0284c7; font-weight:700;"><i class="bi bi-info-circle mr-1"></i> Select Division to auto-filter Department, Section, Sub-Section, and Unit</span>');
        }
    }

    // Dynamic Org Scope cascading filters (DIV -> DEPT -> SECT -> SUB-SECT -> UNIT)
    function populateDeptDropdown(selectedDiv, currentDeptVal = '-') {
        const $dept = $('#app_dept_select');
        $dept.empty().append('<option value="-">—</option>');

        let deptCodes = [];
        if (selectedDiv && selectedDiv !== '-') {
            deptCodes = divToDept[selectedDiv] || [];
        }

        if (deptCodes.length > 0) {
            deptCodes.forEach(code => {
                const name = deptNameMap[code] || '';
                $dept.append(`<option value="${code}" title="${name}">${code}</option>`);
            });
        } else if (!selectedDiv || selectedDiv === '-') {
            allDepartments.forEach(d => {
                const code = (d.CODE || '').trim();
                const name = (d.CODENAME || '').trim();
                if (code) {
                    $dept.append(`<option value="${code}" title="${name}">${code}</option>`);
                }
            });
        }

        if (currentDeptVal && $dept.find(`option[value="${currentDeptVal}"]`).length) {
            $dept.val(currentDeptVal);
        } else {
            $dept.val('-');
        }

        populateSecDropdown($dept.val(), '-');
    }

    function populateSecDropdown(selectedDept, currentSecVal = '-') {
        const $sec = $('#app_sec_select');
        $sec.empty().append('<option value="-">—</option>');

        let secCodes = [];
        if (selectedDept && selectedDept !== '-') {
            secCodes = deptToSec[selectedDept] || [];
        }

        if (secCodes.length > 0) {
            secCodes.forEach(code => {
                const name = secNameMap[code] || '';
                $sec.append(`<option value="${code}" title="${name}">${code}</option>`);
            });
        } else if (!selectedDept || selectedDept === '-') {
            allSections.forEach(s => {
                const code = (s.CODE || '').trim();
                const name = (s.CODENAME || '').trim();
                if (code) {
                    $sec.append(`<option value="${code}" title="${name}">${code}</option>`);
                }
            });
        }

        if (currentSecVal && $sec.find(`option[value="${currentSecVal}"]`).length) {
            $sec.val(currentSecVal);
        } else {
            $sec.val('-');
        }

        populateSubSecDropdown($sec.val(), '-');
    }

    function populateSubSecDropdown(selectedSec, currentSubVal = '-') {
        const $sub = $('#app_subsec_select');
        $sub.empty().append('<option value="-">—</option>');

        let subCodes = [];
        if (selectedSec && selectedSec !== '-') {
            subCodes = secToSub[selectedSec] || [];
        }

        if (subCodes.length > 0) {
            subCodes.forEach(code => {
                const name = subNameMap[code] || '';
                $sub.append(`<option value="${code}" title="${name}">${code}</option>`);
            });
        } else if (!selectedSec || selectedSec === '-') {
            allSubsections.forEach(s => {
                const code = (s.CODE || '').trim();
                const name = (s.CODENAME || '').trim();
                if (code) {
                    $sub.append(`<option value="${code}" title="${name}">${code}</option>`);
                }
            });
        }

        if (currentSubVal && $sub.find(`option[value="${currentSubVal}"]`).length) {
            $sub.val(currentSubVal);
        } else {
            $sub.val('-');
        }

        populateUnitDropdown($sub.val(), '-');
    }

    function populateUnitDropdown(selectedSub, currentUnitVal = '-') {
        const $unit = $('#app_unit_select');
        $unit.empty().append('<option value="-">—</option>');

        let unitCodes = [];
        if (selectedSub && selectedSub !== '-') {
            unitCodes = subToUnit[selectedSub] || [];
        }

        if (unitCodes.length > 0) {
            unitCodes.forEach(code => {
                const name = unitNameMap[code] || '';
                $unit.append(`<option value="${code}" title="${name}">${code}</option>`);
            });
        } else if (!selectedSub || selectedSub === '-') {
            allUnits.forEach(u => {
                const code = (u.CODE || '').trim();
                const name = (u.CODENAME || '').trim();
                if (code) {
                    $unit.append(`<option value="${code}" title="${name}">${code}</option>`);
                }
            });
        }

        if (currentUnitVal && $unit.find(`option[value="${currentUnitVal}"]`).length) {
            $unit.val(currentUnitVal);
        } else {
            $unit.val('-');
        }
    }

    function showAlertModal(message, title = 'System Notification', type = 'warning') {
        if (typeof window.showSystemModal === 'function') {
            window.showSystemModal({
                title: title,
                message: message,
                type: type === 'error' ? 'danger' : type,
                btnText: 'OK'
            });
        } else {
            alert(message);
        }
    }

    function showConfirmModal(message, callback, title = 'Confirm Action') {
        if (typeof window.showSystemConfirm === 'function') {
            window.showSystemConfirm({
                title: title,
                message: message,
                type: 'warning',
                confirmText: 'Proceed',
                cancelText: 'Cancel',
                onConfirm: function() {
                    callback(true);
                },
                onCancel: function() {
                    callback(false);
                }
            });
        } else {
            if (confirm(message)) {
                callback(true);
            } else {
                callback(false);
            }
        }
    }

    $(document).ready(function() {
        setHg03Mode('NORMAL');
        toggleSearchOption($('#search-topic-option').val() || 'TOPIC');

        // Ensure search query starts completely empty, without any browser autofill (e.g. C2535)
        $('#search-topic-query').val('');
        setTimeout(function() { $('#search-topic-query').val(''); }, 100);
        setTimeout(function() { $('#search-topic-query').val(''); }, 350);
        setTimeout(function() { $('#search-topic-query').val(''); }, 700);

        // Prevent Chrome autofill / suggestion popup when cursor is at Topic Title (Description)
        $('#Topic, #txtNewTopicDesc, #txtNew_Desc').attr({
            'autocomplete': 'off',
            'autocorrect': 'off',
            'autocapitalize': 'off',
            'spellcheck': 'false'
        }).on('focus mousedown', function() {
            $(this).attr('autocomplete', 'off');
        });

        // Dynamic Division -> Department cascading filter (Main Table Filter)
        function updateDeptDropdown(selectedDiv, currentDeptVal) {
            const $deptSelect = $('#filterDept');
            $deptSelect.empty().append('<option value="">-- Dept --</option>');

            let deptCodes = [];
            if (selectedDiv) {
                deptCodes = divToDept[selectedDiv] || [];
                deptCodes.forEach(code => {
                    const name = deptNameMap[code] || '';
                    $deptSelect.append(`<option value="${code}" ${currentDeptVal === code ? 'selected' : ''} title="${name}">${code}</option>`);
                });
            } else {
                allDepartments.forEach(d => {
                    const code = (d.CODE || '').trim();
                    const name = (d.CODENAME || '').trim();
                    if (code) {
                        $deptSelect.append(`<option value="${code}" ${currentDeptVal === code ? 'selected' : ''} title="${name}">${code}</option>`);
                    }
                });
            }
        }

        // Dynamic Department -> Section cascading filter (Main Table Filter)
        function updateSectionDropdown(selectedDept, currentSectVal, selectedDiv) {
            const $sectSelect = $('#filterSect');
            $sectSelect.empty().append('<option value="">-- Sect --</option>');
            
            let sectCodes = [];
            if (selectedDept) {
                sectCodes = deptToSec[selectedDept] || [];
                sectCodes.forEach(code => {
                    const name = secNameMap[code] || '';
                    $sectSelect.append(`<option value="${code}" ${currentSectVal === code ? 'selected' : ''} title="${name}">${code}</option>`);
                });
            } else if (selectedDiv && divSecMap[selectedDiv]) {
                sectCodes = divSecMap[selectedDiv] || [];
                sectCodes.forEach(code => {
                    const name = secNameMap[code] || '';
                    $sectSelect.append(`<option value="${code}" ${currentSectVal === code ? 'selected' : ''} title="${name}">${code}</option>`);
                });
            } else if (!selectedDiv && !selectedDept) {
                allSections.forEach(s => {
                    const code = (s.CODE || '').trim();
                    const name = (s.CODENAME || '').trim();
                    if (code) {
                        $sectSelect.append(`<option value="${code}" ${currentSectVal === code ? 'selected' : ''} title="${name}">${code}</option>`);
                    }
                });
            }
        }

        // Initialize section & department dropdowns on load based on current selected Division / Dept
        const initialDiv = $('#filterDiv').val();
        const initialDept = "{{ $dept ?? '' }}";
        const initialSect = "{{ $sect ?? '' }}";
        if (initialDiv) {
            updateDeptDropdown(initialDiv, initialDept);
            updateSectionDropdown(initialDept, initialSect, initialDiv);
        } else if (initialDept) {
            updateSectionDropdown(initialDept, initialSect, '');
        }

        // Fast AJAX Topic Listings & Pagination (Instant Sub-100ms Transitions)
        window.loadTopicListingAjax = function(targetUrl, pushHistory = true) {
            const $container = $('#topicListingContainer');
            if (!$container.length) return;

            // Parse URL and append ajax_list=1
            const urlObj = new URL(targetUrl, window.location.origin);
            urlObj.searchParams.set('ajax_list', '1');

            // Subtle frosted overlay loader
            let $loader = $('#topicListingLoader');
            if (!$loader.length) {
                $loader = $(`
                    <div id="topicListingLoader" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(2px); z-index: 50; display: flex; align-items: center; justify-content: center; border-radius: 6px;">
                        <div class="spinner-border text-primary spinner-border-sm" role="status" style="width: 1.5rem; height: 1.5rem;">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                `);
                $container.append($loader);
            } else {
                $loader.show();
            }

            $.ajax({
                url: urlObj.toString(),
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(html) {
                    $container.html(html);
                    // Re-highlight active selected topic if present on this page
                    if (selectedTopicNo) {
                        $container.find(`.sap-list-item[data-topic-no="${selectedTopicNo}"]`).addClass('active');
                    }
                    if (pushHistory) {
                        urlObj.searchParams.delete('ajax_list');
                        window.history.pushState({ path: urlObj.toString() }, '', urlObj.toString());
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX topic listing error, falling back to standard load:', error);
                    window.location.href = targetUrl;
                },
                complete: function() {
                    $('#topicListingLoader').remove();
                }
            });
        };

        // Intercept pagination clicks for instant page transitions
        $(document).on('click', '#topicListingContainer .hg03-pagination-container a.page-link', function(e) {
            e.preventDefault();
            const url = $(this).attr('href');
            if (!url || url === '#' || $(this).parent().hasClass('disabled') || $(this).parent().hasClass('active')) {
                return;
            }
            window.loadTopicListingAjax(url, true);
        });

        // Intercept topic search form submit for instant AJAX filtering
        $('#topicSearchForm').on('submit', function(e) {
            e.preventDefault();
            const actionUrl = $(this).attr('action') || window.location.pathname;
            const queryString = $(this).serialize();
            const fullUrl = actionUrl + (queryString ? '?' + queryString : '');
            window.loadTopicListingAjax(fullUrl, true);
        });

        // Browser history navigation back/forward support
        window.addEventListener('popstate', function(e) {
            if (e.state && e.state.path) {
                window.loadTopicListingAjax(e.state.path, false);
            }
        });

        $('#filterDiv').on('change', function() {
            const selectedDiv = $(this).val();
            updateDeptDropdown(selectedDiv, '');
            updateSectionDropdown('', '', selectedDiv);
            $('#topicSearchForm').trigger('submit');
        });

        $('#filterDept').on('change', function() {
            const selectedDept = $(this).val();
            const selectedDiv = $('#filterDiv').val();
            updateSectionDropdown(selectedDept, '', selectedDiv);
            $('#topicSearchForm').trigger('submit');
        });

        $('#filterSect, select[name="category"]').on('change', function() {
            $('#topicSearchForm').trigger('submit');
        });

        // Initialize Position & Org Scope cascading filter
        populateDeptDropdown($('#app_div_select').val(), '-');
        updateOrgHint();

        $('#app_div_select').on('change', function() {
            populateDeptDropdown($(this).val(), '-');
            filterAppOjtByScope();
            updateOrgHint();
        });

        $('#app_dept_select').on('change', function() {
            populateSecDropdown($(this).val(), '-');
            filterAppOjtByScope();
            updateOrgHint();
        });

        $('#app_sec_select').on('change', function() {
            populateSubSecDropdown($(this).val(), '-');
            updateOrgHint();
        });

        $('#app_subsec_select').on('change', function() {
            populateUnitDropdown($(this).val(), '-');
            updateOrgHint();
        });

        $('#app_unit_select').on('change', function() {
            updateOrgHint();
        });

        // Debounce Helper Function
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        // Dynamic Auto-Filter on typing Search Topic No / Title
        const autoSubmitTopicSearch = debounce(function() {
            $('#topicSearchForm').trigger('submit');
        }, 350);

        $('#searchTopicInput').on('input', function() {
            autoSubmitTopicSearch();
        });

        // Restore focus and cursor position to end of search input if active
        const searchInput = document.getElementById('searchTopicInput');
        if (searchInput && searchInput.value) {
            searchInput.focus();
            const val = searchInput.value;
            searchInput.value = '';
            searchInput.value = val;
        }

        // Dynamic Grade Checkbox selection change handler
        $(document).on('change', '.grade-input', function() {
            if ($(this).is(':checked')) {
                $(this).closest('.grade-chk-item').addClass('is-selected');
                $(this).siblings('.grade-label').css('color', '#004085');
            } else {
                $(this).closest('.grade-chk-item').removeClass('is-selected');
                $(this).siblings('.grade-label').css('color', '#64748b');
            }
            updateGradeSummary();
        });

        function updateGradeSummary() {
            const checked = $('.grade-input:checked');
            const cnt = checked.length;
            const totalGrades = $('.grade-input').length;
            const $badge = $('#gradeSummaryBadge');
            if (cnt === totalGrades && totalGrades > 0) {
                $badge.text(`All Grades (${totalGrades})`).css({'background-color': '#15803d', 'color': '#ffffff'}).show();
            } else if (cnt > 0) {
                $badge.text(`${cnt} Grades`).css({'background-color': '#004085', 'color': '#ffffff'}).show();
            } else {
                $badge.text('No Grades').css({'background-color': '#64748b', 'color': '#ffffff'}).show();
            }
        }
        window.updateGradeSummary = updateGradeSummary;

        function selectAllGrades(selectAll) {
            if (!isEditMode && $('#TopicNo').val() !== 'NEW') return;
            $('.grade-input').prop('checked', selectAll).trigger('change');
        }
        window.selectAllGrades = selectAllGrades;

        function toggleGradeMinimizeMaximize() {
            const isMin = $('#gradeCardBody').is(':hidden') || $('#selGradeVisibility').val() === 'hide';
            toggleGradeVisibility(isMin ? 'show' : 'hide');
        }
        window.toggleGradeMinimizeMaximize = toggleGradeMinimizeMaximize;

        function toggleGradeVisibility(val) {
            $('#selGradeVisibility').val(val);
            const $card = $('#gradeMappingCard');
            const $body = $('#gradeCardBody');
            const $btnHide = $('#btnGradeHide');
            const $btnShow = $('#btnGradeShow');

            if (val === 'show') {
                $card.addClass('is-maximized');
                $body.stop(true, true).slideDown(150);
                $btnShow.addClass('active');
                $btnHide.removeClass('active');
                setTimeout(() => {
                    const cardElem = document.getElementById('gradeMappingCard');
                    if (cardElem) {
                        cardElem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }, 160);
            } else {
                $card.removeClass('is-maximized');
                $body.stop(true, true).slideUp(150);
                $btnHide.addClass('active');
                $btnShow.removeClass('active');
            }
        }
        window.toggleGradeVisibility = toggleGradeVisibility;

        // Auto select first topic disabled per user requirement - details load on user click
        // (Prevents unnecessary background AJAX calls on every page/pagination load)

        // Restore active topic if returning from HG13 via "Back to HG03" (?topic=...) or preserved in sessionStorage
        const urlParams = new URLSearchParams(window.location.search);
        let topicToLoad = urlParams.get('topic') || urlParams.get('topicNo') || urlParams.get('TopicNo');
        if (!topicToLoad) {
            topicToLoad = sessionStorage.getItem('hg03_active_topic');
        }

        if (topicToLoad) {
            setTimeout(function() {
                selectTopicByCode(topicToLoad);
            }, 120);
        }

        $(document).on('click', '#detailsPanel', function(e) {
            if (!isEditMode && !String($('#TopicNo').val() || '').trim()) {
                showCursorTip(e);
            }
        });
    });

    let lastGuidanceTimeHg03 = 0;
    function showCursorTip(e, text) {
        if (!e) return;
        const now = Date.now();
        if (now - lastGuidanceTimeHg03 < 1000) return; // Debounce fast clicks
        lastGuidanceTimeHg03 = now;

        $('.click-guidance-bubble, .cursor-tip').remove();

        const x = e.pageX;
        const y = e.pageY;
        const windowWidth = $(window).width();

        let left = x - 130;
        if (left < 10) left = 10;
        if (left + 270 > windowWidth) left = windowWidth - 280;

        let top = y - 75;
        if (top < 10) top = y + 20;

        const bubble = document.createElement('div');
        bubble.className = 'click-guidance-bubble cursor-tip';
        bubble.style.position = 'absolute';
        bubble.style.zIndex = '99999';
        bubble.style.left = `${left}px`;
        bubble.style.top = `${top}px`;
        bubble.style.backgroundColor = '#ffffff';
        bubble.style.border = '1px solid #94a3b8';
        bubble.style.color = '#0f172a';
        bubble.style.padding = '12px 14px';
        bubble.style.borderRadius = '6px';
        bubble.style.fontSize = '11px';
        bubble.style.fontWeight = '600';
        bubble.style.boxShadow = '0 6px 15px rgba(0,0,0,0.35)';
        bubble.style.pointerEvents = 'none';
        bubble.style.width = '270px';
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
            <i class="bi bi-info-circle-fill" style="color: #004085; font-size: 16px;"></i>
            <span style="line-height: 1.4;">
                ${text || 'Please select a <strong style="color: #004085;">Training Topic</strong> or click <strong style="color: #004085; text-decoration: underline;">"New"</strong> to begin.'}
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
            }, 600);
        }, 1300);
    }
    window.showCursorTip = showCursorTip;

    /**
     * After selecting a division, collapse the option text to just the 3-char code
     * so the user sees "IFT" in the box (not the full "IFT : INFORMATION TECHNOLOGY").
     * The value submitted remains the 3-char code regardless.
     */
    function collapseToCode(select) {
        const opt = select.options[select.selectedIndex];
        if (opt && opt.value) {
            opt.text = opt.dataset.code || opt.value;
        }
    }

    function selectListItem(element, topicNo, ojtCode) {
        if (isEditMode) {
            if (typeof showConfirm === 'function') {
                const $confirmBtn = $('#confirmActionBtn');
                const originalText = $confirmBtn.text() || 'Confirm';
                $confirmBtn.text('DISCARD');

                showConfirm('Unsaved Changes', 'Discard unsaved changes?', function() {
                    disableEditMode();
                    doSelectListItem(element, topicNo, ojtCode);
                });

                $('#confirmModal').off('hidden.bs.modal.textRestore').on('hidden.bs.modal.textRestore', function() {
                    $confirmBtn.text(originalText);
                });
            } else {
                if (confirm('Discard unsaved changes?')) {
                    disableEditMode();
                    doSelectListItem(element, topicNo, ojtCode);
                }
            }
            return;
        }
        doSelectListItem(element, topicNo, ojtCode);
    }

    function doSelectListItem(element, topicNo, ojtCode) {
        $('.topic-row, .sap-list-item').removeClass('table-active active');
        $(element).addClass('table-active active');
        selectedTopicNo = topicNo;
        loadTopicDetails(topicNo, ojtCode);
        try {
            const u = new URL(window.location.href);
            u.searchParams.set('topic', topicNo);
            window.history.replaceState({}, '', u.toString());
        } catch(e) {}
    }

    function loadTopicDetails(topicNo, ojtCode) {
        if (!topicNo || topicNo === 'NEW' || topicNo === 'Loading...') return;
        $('.click-guidance-bubble').remove();
        try { sessionStorage.setItem('hg03_active_topic', String(topicNo).trim()); } catch(e) {}
        
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('LOADING TOPIC', `Loading topic [${String(topicNo).trim()}] specifications & details...`);
        }

        $('#TopicNo').removeClass('sap-input-new').css({'background-color': '', 'color': '', 'font-weight': '', 'text-align': ''});
        // Pre-fill OJT code from the list item immediately — avoids mismatch while AJAX loads
        $('#OJTCodeNo').val(ojtCode ? ojtCode.trim() : 'Loading...');
        $('#TopicNo').val('Loading...');
        $('#Topic').val('');

        const topicBaseUrl = '{{ url("/training/topics") }}';
        const cleanTopicNo = encodeURIComponent(String(topicNo || '').trim());
        const ojtQuery = ojtCode ? `?ojt=${encodeURIComponent(String(ojtCode).trim())}` : '';

        $.ajax({
            url: `${topicBaseUrl}/${cleanTopicNo}/edit${ojtQuery}`,
            type: 'GET',
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(data) {
                if (data.error) {
                    showAlertModal('Error loading topic: ' + data.error, 'Topic Load Error', 'error');
                    return;
                }

                // Populate Tab 1: details
                isEditMode = false;
                $('#detailsPanel').addClass('is-view-mode');
                $('#btnSave').prop('disabled', true);
                $('#btnEdit').prop('disabled', false);
                $('#btnNew').prop('disabled', false);
                $('#btnCancel').hide();
                $('#btnRegister').show();

                $('#formMethod').val('PUT');
                $('#mainTopicForm').attr('action', `${topicBaseUrl}/${cleanTopicNo}`);
                const resolvedOjt = (data.topic.OJTCodeNo && data.topic.OJTCodeNo.trim())
                    ? data.topic.OJTCodeNo.trim()
                    : (ojtCode ? ojtCode.trim() : '');
                $('#OJTCodeNo').val(resolvedOjt);
                $('#TopicNo').val(data.topic.TopicNo ? data.topic.TopicNo.trim() : '').prop('readonly', true);
                $('#Topic').val(data.topic.Topic ? data.topic.Topic.trim() : '');
                $('#Category').val(data.topic.Category ? data.topic.Category.trim() : 'OJT');
                $('#Provider').val(data.topic.Provider ? data.topic.Provider.trim() : 'INTERNAL');
                $('#Trainer').val(data.topic.Trainer ? data.topic.Trainer.trim() : 'SUPERVISOR');

                // Store and populate OJT listbox under this topic (default unselected '-')
                window.currentTopicAllOjts = data.ojts || [];
                populateTopicOjtListbox(window.currentTopicAllOjts, '');

                // Reset Checklists & Checkboxes
                $('input[type="checkbox"]').prop('checked', false);

                // Evaluation Methods
                let hasEvaNR = (data.topic && parseInt(data.topic.Eva_NR) === 1);
                let hasEvaPaper = (data.topic && parseInt(data.topic.Eva_Paper) === 1);

                if (data.evaluations) {
                    data.evaluations.forEach(e => {
                        const trimmedE = typeof e === 'string' ? e.trim().toUpperCase() : '';
                        $(`input[name="evaluations[]"][value="${trimmedE}"]`).prop('checked', true);
                        if (trimmedE.includes('PRACTICAL')) $('#eva_prac').prop('checked', true);
                        if (trimmedE.includes('WRITTEN') || trimmedE.includes('PAPER')) $('#eva_write').prop('checked', true);
                        if (trimmedE.includes('ON-JOB') || trimmedE.includes('OBSERVATION') || trimmedE.includes('OJT')) $('#eva_ojt').prop('checked', true);
                        if (trimmedE.includes('TEE') || trimmedE.includes('EFFECTIVENESS') || trimmedE.includes('6M')) $('#eva_tee').prop('checked', true);
                        if (trimmedE.includes('NOT REQUIRED') || trimmedE === 'NR') hasEvaNR = true;
                    });
                }
                if (data.topic && (String(data.topic.TEE_Status).toUpperCase() === 'YES' || parseInt(data.topic.Eva_TEE) === 1)) {
                    $('#eva_tee').prop('checked', true);
                }
                if ($('#eva_write').is(':checked')) hasEvaPaper = true;
                $('#Eva_Paper').prop('checked', hasEvaPaper);
                $('#Eva_NR').prop('checked', hasEvaNR);

                // Reset Grade Checkbox styling
                $('.grade-chk-item').removeClass('is-selected');
                $('.grade-label').css('color', '#64748b');

                // Populate Retraining Frequency Listbox & Badges
                let matchedFreq = '';
                const freqList = (data.frequencies || []).map(f => (typeof f === 'string' ? f.trim().toUpperCase() : ''));

                // Prioritize explicit recurring cycles over generic "NEW"
                for (let f of freqList) {
                    const norm = f.replace(/\s+/g, '_');
                    if (norm.includes('5YEAR') || norm.includes('5_YEAR')) { matchedFreq = '5YEAR'; break; }
                    if (norm.includes('4YEAR') || norm.includes('4_YEAR')) { matchedFreq = '4YEAR'; break; }
                    if (norm.includes('3YEAR') || norm.includes('3_YEAR') || norm === 'BIENNIAL') { matchedFreq = '3YEAR'; break; }
                    if (norm.includes('2YEAR') || norm.includes('2_YEAR')) { matchedFreq = '2YEAR'; break; }
                    if (norm === 'YEARLY' || norm === 'ANNUAL' || norm === '1YEAR' || norm.includes('12_MONTH')) { matchedFreq = 'YEARLY'; break; }
                    if (norm.includes('6_MONTH') || norm === '6MONTHS' || norm === 'OTHERS') { matchedFreq = '6_MONTHS'; break; }
                    if (norm === 'WR' || norm === 'REVISED') { matchedFreq = 'WR'; break; }
                    if (norm === 'LIFETIME') { matchedFreq = 'LIFETIME'; break; }
                }

                // Fallback to NEW / LIFETIME if only NEW was recorded
                if (!matchedFreq) {
                    if (freqList.includes('NEW')) {
                        matchedFreq = 'LIFETIME';
                    } else if (freqList.length > 0) {
                        matchedFreq = freqList[0];
                    }
                }

                $('#frequencySelect').val(matchedFreq || 'WR');

                // Render dynamic badges for all frequency records in IN_0150C
                const $freqBadgeBox = $('#freqBadgeContainer');
                $freqBadgeBox.empty();
                if (freqList.length > 0) {
                    freqList.forEach(rawF => {
                        let badgeBg = '#e2e8f0';
                        let badgeColor = '#0f172a';
                        let labelText = rawF;
                        if (rawF === 'WR') { labelText = 'When Required (WR)'; badgeBg = '#e0f2fe'; badgeColor = '#004085'; }
                        else if (rawF === 'NEW') { labelText = 'Initial / New Staff'; badgeBg = '#f1f5f9'; badgeColor = '#475569'; }
                        else if (rawF === 'YEARLY') { labelText = 'Yearly (12 Mo)'; badgeBg = '#dcfce7'; badgeColor = '#15803d'; }
                        else if (rawF === '3YEAR') { labelText = '3-Year Refresher'; badgeBg = '#e0e7ff'; badgeColor = '#3730a3'; }
                        else if (rawF === 'OTHERS') { labelText = '6-Month Observation'; badgeBg = '#fef3c7'; badgeColor = '#92400e'; }

                        $freqBadgeBox.append(`<span class="badge" style="background:${badgeBg}; color:${badgeColor}; font-size:10px; font-weight:700; border:1px solid #cbd5e1; padding:2px 6px;">${labelText}</span>`);
                    });
                    $('#activeFreqIndicator').text(matchedFreq || 'WR').show();
                } else {
                    $freqBadgeBox.append('<span class="text-muted" style="font-size:10.5px; font-style:italic;">No frequency records found (Default: WR)</span>');
                    $('#activeFreqIndicator').hide();
                }

                // Populate Grade Checkboxes
                const mappedGrades = new Set();

                // 1. From controller active_grades array
                if (Array.isArray(data.active_grades)) {
                    data.active_grades.forEach(g => {
                        if (g) mappedGrades.add(g.toString().trim().toUpperCase());
                    });
                }

                // 2. From raw data.grades array (handles both legacy Grade column and G1..G12 columns)
                if (Array.isArray(data.grades)) {
                    data.grades.forEach(g => {
                        if (typeof g === 'string') {
                            mappedGrades.add(g.replace(/GRADE/i, 'G').trim().toUpperCase());
                        } else if (typeof g === 'object' && g !== null) {
                            const rawG = (g.Grade || '').toString().trim();
                            if (rawG !== '' && rawG !== '-') {
                                mappedGrades.add(rawG.replace(/GRADE/i, 'G').trim().toUpperCase());
                            }
                            for (let i = 1; i <= 12; i++) {
                                const colVal = (g['G' + i] || '').toString().trim().toUpperCase();
                                if (colVal === 'Y' || colVal === '1') {
                                    mappedGrades.add('G' + i);
                                }
                            }
                        }
                    });
                }

                // 3. Auto-resolve from topic's mapped positions (IN_0150H)
                if (Array.isArray(data.positions)) {
                    data.positions.forEach(p => {
                        const pName = (p.Position || '').trim();
                        let pGrade = (p.Grade && p.Grade !== '-') ? p.Grade : '';
                        if (!pGrade && window.positionGradeMap && window.positionGradeMap[pName]) {
                            pGrade = window.positionGradeMap[pName];
                        }
                        if (pGrade && pGrade !== '-') {
                            mappedGrades.add(pGrade.replace(/GRADE/i, 'G').trim().toUpperCase());
                        }
                    });
                }

                // Check checkboxes and apply visual styling across all available grades
                let checkedCount = 0;
                let checkedGradeList = [];
                $('.grade-input').each(function() {
                    const $chk = $(this);
                    const gradeKey = $chk.val().trim().toUpperCase();
                    let isChecked = mappedGrades.has(gradeKey);
                    if (!isChecked && gradeKey.startsWith('G')) {
                        const altKey = 'GRADE' + gradeKey.substring(1);
                        if (mappedGrades.has(altKey)) isChecked = true;
                    }
                    $chk.prop('checked', isChecked);
                    if (isChecked) {
                        checkedCount++;
                        checkedGradeList.push(gradeKey);
                        $chk.closest('.grade-chk-item').addClass('is-selected');
                        $chk.siblings('.grade-label').css('color', '#004085');
                    } else {
                        $chk.closest('.grade-chk-item').removeClass('is-selected');
                        $chk.siblings('.grade-label').css('color', '#64748b');
                    }
                });

                // Update Grade Summary Badge in Card Header
                const $gBadge = $('#gradeSummaryBadge');
                const totalGrades = $('.grade-input').length;
                if (checkedCount > 0) {
                    const spanText = (checkedCount === totalGrades)
                        ? `All Grades (${totalGrades})`
                        : `${checkedCount} Grades`;
                    $gBadge.text(spanText).css({'background-color': '#004085', 'color': '#ffffff'}).show();
                    $('#gradeActiveListText').text('Mapped: ' + checkedGradeList.join(', ')).css('color', '#004085');
                } else {
                    $gBadge.text('No Grades').css({'background-color': '#64748b', 'color': '#ffffff'}).show();
                    $('#gradeActiveListText').text('No grades mapped').css('color', '#64748b');
                }

                // Reset Grade Option dropdown to default "Hide"
                $('#selGradeVisibility').val('hide');
                toggleGradeVisibility('hide');

                appList = data.applicabilities || [];
                sopList = data.sops || [];
                
                trainerList = [];
                if (data.trainers) {
                    data.trainers.forEach(tId => {
                        const tClean = (tId || '').toString().trim();
                        const opt = $(`#selTrainer option[value="${tClean}"]`);
                        const empName = masterEmployeeMap[tClean] || (opt.length ? opt.text().split(' - ')[1] : tClean);
                        trainerList.push({
                            id: tClean,
                            name: empName
                        });
                    });
                }

                positionList = data.positions || [];

                renderSops();
                renderTrainers();
                renderPositions();

                // Apply scope filter to OJT listbox (default unselected '-' like position listbox)
                filterAppOjtByScope('');
                $('#app_ojt_input').val('');

                // Populate Training Records (Sessions & Completions)
                topicTrainingSessions = data.training_sessions || [];
                topicTrainingRecords  = data.training_records || [];
                const topicDisplayCode = (data.topic && data.topic.TopicNo) ? data.topic.TopicNo.trim() : (topicNo || '—');
                $('#trTopicCodeText').text(topicDisplayCode);
                $('#trSessionsBadgeCount').text(topicTrainingSessions.length);
                $('#trCompletionsBadgeCount').text(topicTrainingRecords.length);
                $('#trTotalCountBadge').text((topicTrainingSessions.length + topicTrainingRecords.length) + ' Records');
                $('#trSearchFilterInput').val('');

                renderTrSessions(topicTrainingSessions);
                renderTrCompletions(topicTrainingRecords);

                if (topicTrainingSessions.length > 0) {
                    switchTrRecordView('sessions');
                } else if (topicTrainingRecords.length > 0) {
                    switchTrRecordView('completions');
                } else {
                    switchTrRecordView(activeTrRecordView || 'sessions');
                }

                // Populate Tab 2: Change Title Inputs
                $('#txtOldTopicNo').val(data.topic.TopicNo);
                $('#txtOldTopicDesc').val(data.topic.Topic);
                $('#txtNewTopicDesc').val('');
                $('#txtReason').val('');
                $('#txtRequestedID').val('');
                $('#txtEffDate').val('');

                // Change Title logs
                let logHtml = '';
                if (data.changeLogs && data.changeLogs.length > 0) {
                    data.changeLogs.forEach(l => {
                        logHtml += `<tr>
                            <td>${l.SeqNo}</td>
                            <td>${l.OldTopicDesc}</td>
                            <td>${l.NewTopicDesc}</td>
                            <td>${l.Justification}</td>
                            <td>${l.Requestedby}</td>
                            <td>${l.ChangeBy}</td>
                            <td>${l.ChangeDate} ${l.ChangeTime}</td>
                        </tr>`;
                    });
                } else {
                    logHtml = '<tr><td colspan="7" class="text-center text-muted">No title change logs found.</td></tr>';
                }
                $('#tableTitleLogs tbody').html(logHtml);

                // Populate Tab 3: Migrate Inputs
                $('#txtCurr_TopicNo').val(data.topic.TopicNo);
                $('#txtCurr_Desc').val(data.topic.Topic);
                $('#txtNew_TopicNo').val('');
                $('#txtManual_NewTopicNo').val('');
                $('#txtNew_Desc').val('');
                resetMigrateChecklist();

                // Recalculate button states now that checkboxes are fully loaded
                window.updateSetupButtonState();
                setHg03Mode('NORMAL');
            },
            error: function(xhr, status, error) {
                $('#TopicNo').removeClass('sap-input-new').css({'background-color': '', 'color': '', 'font-weight': '', 'text-align': ''}).val('ERROR');
                $('#Topic').val('');
                let msg = 'Unknown error';
                if (xhr.responseJSON) {
                    msg = xhr.responseJSON.error || xhr.responseJSON.message || JSON.stringify(xhr.responseJSON);
                } else if (xhr.responseText) {
                    msg = xhr.responseText.substring(0, 150);
                } else if (error) {
                    msg = error;
                } else if (xhr.statusText) {
                    msg = xhr.statusText + ' (' + xhr.status + ')';
                }
                showAlertModal('Failed to load topic details: ' + msg, 'Topic Load Error', 'error');
            },
            complete: function() {
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
            }
        });
    }

    // =========================================================================
    // HG03 TOPIC DIRECTORY & SOP SEARCH STATE MACHINE (ALIGNED WITH HG02)
    // =========================================================================
    @php
        $masterTopicsPayload = $topics->map(function($t) {
            return [
                'TopicNo' => trim(is_object($t) ? ($t->TopicNo ?? '') : ($t['TopicNo'] ?? '')),
                'OJTCodeNo' => trim(is_object($t) ? ($t->OJTCodeNo ?? '') : ($t['OJTCodeNo'] ?? '')),
                'Topic' => trim(is_object($t) ? ($t->Topic ?? '') : ($t['Topic'] ?? '-')),
            ];
        })->values();
    @endphp
    let allMasterTopics = {!! json_encode($masterTopicsPayload) !!};
    let activeFilteredTopics = allMasterTopics;
    let dynamicFilterTimer = null;
    let allMasterSops = [];
    let modalSopFilterTimer = null;

    function renderTopicRows(topicsList) {
        const tbody = $('#tbl-topic-search-results tbody');
        tbody.empty();
        const list = topicsList || [];
        $('#topic-count-badge').text(`${list.length} TOPICS`);

        if (list.length === 0) {
            tbody.append('<tr><td colspan="3" class="text-center text-muted py-3 font-weight-bold">NO MATCHING TOPICS FOUND</td></tr>');
            return;
        }

        const fragment = document.createDocumentFragment();
        list.forEach((t, idx) => {
            const tNo = t.TopicNo || t.OJTNo || '-';
            const oNo = t.OJTCodeNo || '';
            const title = t.Topic || '-';
            const tr = document.createElement('tr');
            tr.className = 'topic-row' + (selectedTopicNo === tNo ? ' table-active' : '');
            tr.style.cursor = 'pointer';
            tr.setAttribute('data-topic-no', tNo);
            tr.setAttribute('data-ojt-code', oNo);
            tr.innerHTML = `
                <td style="width: 45px; min-width: 45px; text-align: center; font-weight: 700; font-size: 11.5px;">${idx + 1}</td>
                <td style="width: 130px; min-width: 130px; text-align: center; font-size: 12px;" class="font-weight-bold text-primary font-monospace">${tNo}</td>
                <td title="${title}" style="font-size: 11.5px;">${title}</td>
            `;
            tr.addEventListener('click', function() {
                selectListItem(this, tNo, oNo);
            });
            fragment.appendChild(tr);
        });
        tbody[0].appendChild(fragment);
    }

    function dynamicTopicFilter(val) {
        const query = (val || '').toLowerCase().trim();

        // 1. Instant client-side filter against loaded topics (<1ms)
        if (allMasterTopics && allMasterTopics.length > 0) {
            if (!query) {
                activeFilteredTopics = allMasterTopics;
            } else {
                activeFilteredTopics = allMasterTopics.filter(t => {
                    const topic = (t.Topic || '').toLowerCase();
                    const topicNo = (t.TopicNo || t.OJTCodeNo || '').toLowerCase();
                    return topic.includes(query) || topicNo.includes(query);
                });
            }
            renderTopicRows(activeFilteredTopics);
        }

        // 2. Debounced dynamic backend search if user types 2+ characters
        clearTimeout(dynamicFilterTimer);
        if (query.length >= 2) {
            dynamicFilterTimer = setTimeout(() => {
                const selection = $('#search-topic-option').val() || 'TOPIC';
                const optionVal = (selection === 'SOPNO') ? ($('#search-topic-opt-text').val() || '').trim() : '';
                const div = $('#filterDiv').val() || '';
                const dept = $('#filterDept').val() || '';
                const sect = $('#filterSect').val() || '';
                const category = $('#filterCat').val() || '';

                $.ajax({
                    url: '{{ route("training.topics.search_listing") }}',
                    type: 'GET',
                    data: {
                        selection: selection,
                        option_val: optionVal,
                        div: div,
                        dept: dept,
                        sect: sect,
                        category: category,
                        query: query
                    },
                    success: function(res) {
                        if (res.success && res.topics && res.topics.length > 0) {
                            // Merge retrieved topics with allMasterTopics without duplicates
                            const map = new Map();
                            [...res.topics, ...allMasterTopics].forEach(item => {
                                const key = (item.TopicNo || item.OJTCodeNo || '');
                                if (key && !map.has(key)) map.set(key, item);
                            });
                            allMasterTopics = Array.from(map.values());

                            // Apply current typed query
                            const currentInput = ($('#search-topic-query').val() || '').toLowerCase().trim();
                            activeFilteredTopics = allMasterTopics.filter(t => {
                                const topic = (t.Topic || '').toLowerCase();
                                const topicNo = (t.TopicNo || t.OJTCodeNo || '').toLowerCase();
                                return topic.includes(currentInput) || topicNo.includes(currentInput);
                            });
                            renderTopicRows(activeFilteredTopics);
                        }
                    }
                });
            }, 250);
        }
    }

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
            // TOPIC or OJT
            const optName = (option === 'OJT') ? 'OJT' : 'TOPIC';
            optText.prop('disabled', true)
                   .prop('readonly', true)
                   .removeClass('input-pure-yellow')
                   .addClass('theme-input-readonly')
                   .attr('placeholder', 'Disabled for ' + optName);
            browseBtn.prop('disabled', true)
                     .css({'pointer-events': 'none', 'opacity': '0.5', 'cursor': 'not-allowed'})
                     .attr('title', 'Disabled for ' + optName);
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

    function resetTopicFilters() {
        $('#filterDiv').val('');
        $('#filterDept').val('');
        $('#filterSect').val('');
        $('#filterCat').val('');
        $('#search-topic-option').val('TOPIC');
        toggleSearchOption('TOPIC');
        $('#search-topic-opt-text').val('');
        $('#search-topic-query').val('');
        performTopicSearch();
    }

    function performTopicSearch() {
        const selection = $('#search-topic-option').val() || 'TOPIC';
        const optionVal = (selection === 'SOPNO') ? ($('#search-topic-opt-text').val() || '').trim() : '';
        const div = $('#filterDiv').val() || '';
        const dept = $('#filterDept').val() || '';
        const sect = $('#filterSect').val() || '';
        const category = $('#filterCat').val() || '';
        const query = ($('#search-topic-query').val() || '').trim();

        $.ajax({
            url: '{{ route("training.topics.search_listing") }}',
            type: 'GET',
            data: {
                selection: selection,
                option_val: optionVal,
                div: div,
                dept: dept,
                sect: sect,
                category: category,
                query: query
            },
            success: function(res) {
                if (res.success) {
                    allMasterTopics = res.topics || [];
                    activeFilteredTopics = allMasterTopics;
                    renderTopicRows(activeFilteredTopics);
                }
            },
            error: function(xhr) {
                console.error('Error querying topics:', xhr);
            }
        });
    }

    function openSopSearch() {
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
            url: '{{ route("training.topics.search_sops_catalog") }}',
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
            const sopNo = s.SOPNo || '-';
            const topicNo = s.TopicNo || '-';
            const topic = s.Topic || '-';
            const tr = document.createElement('tr');
            tr.style.cursor = 'pointer';
            tr.setAttribute('data-sop-no', sopNo);

            tr.innerHTML = `
                <td style="width: 45px; text-align: center; font-weight: 700;">${idx + 1}</td>
                <td style="width: 170px; text-align: center;" class="font-weight-bold text-primary font-monospace">${sopNo}</td>
                <td style="width: 110px; text-align: center;" class="font-weight-bold font-monospace">${topicNo}</td>
                <td title="${topic}">${topic}</td>
                <td style="width: 80px; text-align: center;">
                    <button type="button" class="btn btn-sm btn-primary py-0 px-2 font-weight-bold" style="font-size: 11px; height: 22px;">Select</button>
                </td>
            `;

            tr.addEventListener('click', function() {
                selectSopFromLookup(sopNo, topicNo, topic);
            });

            fragment.appendChild(tr);
        });

        tbody[0].appendChild(fragment);
    }

    function selectSopFromLookup(sopNo, topicNo, topic) {
        $('#search-topic-opt-text').val(sopNo);
        $('#sopSearchModal').modal('hide');

        // Query topics matching this SOP No
        performTopicSearch();

        // If topicNo present, also select that topic in the table & load topic details
        if (topicNo && topicNo !== '-') {
            loadTopicDetails(topicNo, '');
            $('#tbl-topic-search-results tr').removeClass('table-active');
            $(`#tbl-topic-search-results tr[data-topic-no="${topicNo}"]`).addClass('table-active');
        }
    }

    function modalSopDynamicFilter(val) {
        clearTimeout(modalSopFilterTimer);
        const q = (val || '').toLowerCase().trim();

        if (allMasterSops && allMasterSops.length > 0) {
            const filtered = allMasterSops.filter(s => {
                const sop = (s.SOPNo || '').toLowerCase();
                const topicNo = (s.TopicNo || '').toLowerCase();
                const topic = (s.Topic || '').toLowerCase();
                return sop.includes(q) || topicNo.includes(q) || topic.includes(q);
            });
            renderModalSopRows(filtered);
        }

        if (q.length >= 2) {
            modalSopFilterTimer = setTimeout(() => {
                $.ajax({
                    url: '{{ route("training.topics.search_sops_catalog") }}',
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

    // =========================================================================
    // HG03 TRANSACTION MODE & BUTTON STATE MACHINE
    // =========================================================================
    function setHg03Mode(mode) {
        const m = (mode || '').toUpperCase().trim();
        const $text = $('#page-mode-text');
        const $icon = $('#page-mode-icon');
        const $btnCancel = $('#btnCancel');
        const $btnNew = $('#btnNew');
        const $btnEdit = $('#btnEdit');
        const $btnSave = $('#btnSave');
        const $btnDelete = $('#btnDelete');

        let displayMode = 'NORMAL MODE';
        let bg = '#15803d';
        let border = '#22c55e';
        let iconClass = 'bi-display';

        if (m === 'NEW') {
            displayMode = 'NEW MODE';
            bg = '#0284c7';
            border = '#38bdf8';
            iconClass = 'bi-plus-circle';

            $btnCancel.prop('disabled', false).removeClass('sap-btn-secondary').addClass('sap-btn-warning').css({'opacity': '1', 'cursor': 'pointer', 'background-color': '#ca8a04', 'border-color': '#ca8a04', 'color': '#ffffff'});
            $btnNew.prop('disabled', true).removeClass('sap-btn-blue').addClass('sap-btn-secondary').css({'opacity': '0.5', 'cursor': 'not-allowed'});
            $btnEdit.prop('disabled', true).removeClass('sap-btn-blue').addClass('sap-btn-secondary').css({'opacity': '0.5', 'cursor': 'not-allowed'});
            $btnSave.prop('disabled', false).removeClass('sap-btn-secondary').addClass('sap-btn-blue').css({'opacity': '1', 'cursor': 'pointer'});
            $btnDelete.prop('disabled', true).css({'opacity': '0.5', 'cursor': 'not-allowed'});
        } else if (m === 'EDIT') {
            displayMode = 'EDIT MODE';
            bg = '#dc2626';
            border = '#f87171';
            iconClass = 'bi-pencil-square';

            $btnCancel.prop('disabled', false).removeClass('sap-btn-secondary').addClass('sap-btn-warning').css({'opacity': '1', 'cursor': 'pointer', 'background-color': '#ca8a04', 'border-color': '#ca8a04', 'color': '#ffffff'});
            $btnNew.prop('disabled', true).removeClass('sap-btn-blue').addClass('sap-btn-secondary').css({'opacity': '0.5', 'cursor': 'not-allowed'});
            $btnEdit.prop('disabled', true).removeClass('sap-btn-blue').addClass('sap-btn-secondary').css({'opacity': '0.5', 'cursor': 'not-allowed'});
            $btnSave.prop('disabled', false).removeClass('sap-btn-secondary').addClass('sap-btn-blue').css({'opacity': '1', 'cursor': 'pointer'});
            if (selectedTopicNo && selectedTopicNo !== 'NEW') {
                $btnDelete.prop('disabled', false).css({'opacity': '1', 'cursor': 'pointer'});
            }
        } else {
            // NORMAL MODE
            displayMode = 'NORMAL MODE';
            bg = '#15803d';
            border = '#22c55e';
            iconClass = 'bi-display';

            $btnCancel.prop('disabled', true).removeClass('sap-btn-warning').addClass('sap-btn-secondary').css({'opacity': '0.5', 'cursor': 'not-allowed', 'background-color': '', 'border-color': '', 'color': ''});
            $btnNew.prop('disabled', false).removeClass('sap-btn-secondary').addClass('sap-btn-blue').css({'opacity': '1', 'cursor': 'pointer'});
            if (selectedTopicNo && selectedTopicNo !== 'NEW') {
                $btnEdit.prop('disabled', false).removeClass('sap-btn-secondary').addClass('sap-btn-blue').css({'opacity': '1', 'cursor': 'pointer'});
                $btnDelete.prop('disabled', false).css({'opacity': '1', 'cursor': 'pointer'});
            } else {
                $btnEdit.prop('disabled', true).removeClass('sap-btn-blue').addClass('sap-btn-secondary').css({'opacity': '0.5', 'cursor': 'not-allowed'});
                $btnDelete.prop('disabled', true).css({'opacity': '0.5', 'cursor': 'not-allowed'});
            }
            $btnSave.prop('disabled', true).removeClass('sap-btn-blue').addClass('sap-btn-secondary').css({'opacity': '0.5', 'cursor': 'not-allowed'});
        }

        // Apply to Top User Info Card Badge
        $text.text(displayMode);
        const modeBadgeEl = document.getElementById('page-mode-badge');
        if (modeBadgeEl) {
            modeBadgeEl.style.setProperty('background', bg, 'important');
            modeBadgeEl.style.setProperty('border-color', border, 'important');
            modeBadgeEl.style.setProperty('color', '#ffffff', 'important');
        }
        $icon.attr('class', 'bi ' + iconClass + ' mr-1.5');
    }
    window.setHg03Mode = setHg03Mode;

    // Toggle edit locks
    function enableEditMode() {
        isEditMode = true;
        $('#detailsPanel').removeClass('is-view-mode');
        setHg03Mode('EDIT');
        $('#btnRegister').hide();
        
        // Enable inputs
        if ($('#TopicNo').val() !== 'NEW') {
            $('#TopicNo').prop('readonly', false).removeClass('sap-input-readonly');
        }
        $('#OJTCodeNo').prop('readonly', false).removeClass('sap-input-readonly');
        $('#btnTopicLookup, #btnOjtLookup').prop('disabled', false);
        $('#Topic').prop('readonly', false).removeClass('sap-input-readonly');
        $('#Category, #Provider, #Trainer').prop('disabled', false).removeClass('sap-input-readonly');
        $('#app_div_select, #app_dept_select, #app_sec_select, #app_subsec_select, #app_unit_select, #app_position_select, #app_ojt_input, #app_effdate_input, #btnAddAppDirect, #btnRemoveAppDirect').prop('disabled', false);
        $('.btn-org-lookup').prop('disabled', false);
        $('#direct_sop_input, #btnOpenSopLookupModal, #btnAddSopDirect').prop('disabled', false);
        $('#frequencySelect').prop('disabled', false).removeClass('sap-input-readonly');
        $('input[type="checkbox"]').prop('disabled', false);
        $('#btnAddApp, #btnAddSOP, #btnAddTrainer, #btnGradeSelectAll, #btnGradeClearAll').prop('disabled', false);
        $('.action-del-btn').css('display', 'inline-flex');
    }

    function disableEditMode() {
        isEditMode = false;
        $('#detailsPanel').addClass('is-view-mode');
        setHg03Mode('NORMAL');
        $('#btnRegister').show();
        
        if ($('#TopicNo').val() === 'NEW') {
            $('#TopicNo').val('');
        }
        $('#TopicNo').removeClass('sap-input-new').addClass('sap-input-readonly').prop('readonly', true);
        $('#OJTCodeNo').addClass('sap-input-readonly').prop('readonly', true);
        $('#btnTopicLookup, #btnOjtLookup').prop('disabled', false);
        $('#TopicNo, #Topic').prop('readonly', true).addClass('sap-input-readonly');
        $('#Category, #Provider, #Trainer').prop('disabled', true).addClass('sap-input-readonly');
        $('#app_div_select, #app_dept_select, #app_sec_select, #app_subsec_select, #app_unit_select, #app_position_select, #app_ojt_input, #app_effdate_input, #btnAddAppDirect, #btnRemoveAppDirect').prop('disabled', true);
        $('.btn-org-lookup').prop('disabled', true);
        $('#app_div_select').val('-');
        populateDeptDropdown('-', '-');
        $('#app_position_select').val('');
        $('#app_grade_input').val('');
        $('#app_ojt_input').val('');
        $('#app_effdate_input').val('');
        updateOrgHint();
        $('#direct_sop_input, #btnOpenSopLookupModal, #btnAddSopDirect').prop('disabled', true);
        $('#frequencySelect').prop('disabled', true).addClass('sap-input-readonly');
        $('input[type="checkbox"]').prop('disabled', true);
        $('.grade-chk-item').each(function() {
            const isChk = $(this).find('.grade-input').is(':checked');
            if (isChk) {
                $(this).addClass('is-selected');
                $(this).find('.grade-label').css('color', '#004085');
            } else {
                $(this).removeClass('is-selected');
                $(this).find('.grade-label').css('color', '#64748b');
            }
        });
        $('#btnAddApp, #btnAddSOP, #btnAddTrainer, #btnGradeSelectAll, #btnGradeClearAll').prop('disabled', true);
        $('.action-del-btn').hide();
        $('#sopSearchDropdown').hide();
        $('#topicSuggestBox').hide();
        $('#selGradeVisibility').val('hide');
        toggleGradeVisibility('hide');
    }

    function cancelEditMode() {
        disableEditMode();
        let targetTopic = (selectedTopicNo && selectedTopicNo !== 'NEW') ? selectedTopicNo : '';
        if (!targetTopic) {
            const firstCard = $('.topic-row, .sap-list-item').first();
            if (firstCard.length) {
                firstCard.click();
                return;
            }
        } else {
            loadTopicDetails(targetTopic);
        }
    }

    function initNewTopic() {
        $('.click-guidance-bubble').remove();
        try { sessionStorage.removeItem('hg03_active_topic'); } catch(e) {}
        isEditMode = true;
        $('#detailsPanel').removeClass('is-view-mode');
        setHg03Mode('NEW');
        $('#btnRegister').hide();

        // Reset forms
        $('#formMethod').val('POST');
        $('#mainTopicForm').attr('action', "{{ route('training.topics.store') }}");
        
        // Topic Number filled with GREEN "NEW" badge
        $('#TopicNo').val('NEW').removeClass('sap-input-readonly').addClass('sap-input-new').prop('readonly', true);
        $('#OJTCodeNo').val('').prop('readonly', false).removeClass('sap-input-readonly');
        $('#btnTopicLookup, #btnOjtLookup').prop('disabled', false);
        $('#Topic').val('').prop('readonly', false).removeClass('sap-input-readonly').focus();
        $('#Category').val('OJT').prop('disabled', false).removeClass('sap-input-readonly');
        $('#Provider').val('INTERNAL').prop('disabled', false).removeClass('sap-input-readonly');
        $('#Trainer').val('SUPERVISOR').prop('disabled', false).removeClass('sap-input-readonly');
        $('#app_div_select, #app_dept_select, #app_sec_select, #app_subsec_select, #app_unit_select, #app_position_select, #app_ojt_input, #app_effdate_input, #btnAddAppDirect, #btnRemoveAppDirect').prop('disabled', false);
        $('.btn-org-lookup').prop('disabled', false);
        $('#app_div_select').val('-');
        populateDeptDropdown('-', '-');
        $('#app_position_select').val('');
        $('#app_grade_input').val('');
        $('#app_effdate_input').val('');
        window.currentTopicAllOjts = [];
        populateTopicOjtListbox([], '');
        updateOrgHint();
        $('#direct_sop_input, #btnOpenSopLookupModal, #btnAddSopDirect').prop('disabled', false);
        $('#frequencySelect').val('WR').prop('disabled', false).removeClass('sap-input-readonly');

        $('input[type="checkbox"]').prop('checked', false).prop('disabled', false);
        $('.grade-chk-item').removeClass('is-selected');
        $('.grade-label').css('color', '#64748b');
        $('#gradeSummaryBadge').hide();
        $('#gradeActiveListText').text('No grades mapped').css('color', '#64748b');
        $('#selGradeVisibility').val('hide');
        toggleGradeVisibility('hide');
        $('#freqBadgeContainer').empty();
        $('#activeFreqIndicator').hide();
        $('#btnAddApp, #btnAddSOP, #btnAddTrainer, #btnGradeSelectAll, #btnGradeClearAll').prop('disabled', false);

        appList = [];
        sopList = [];
        trainerList = [];
        positionList = [];
        renderPositions();
        renderSops();
        renderTrainers();
        updateSetupButtonState();

        // Reset Training Records for new topic
        topicTrainingSessions = [];
        topicTrainingRecords  = [];
        $('#trTopicCodeText').text('NEW');
        $('#trSessionsBadgeCount').text('0');
        $('#trCompletionsBadgeCount').text('0');
        $('#trTotalCountBadge').text('0 Records');
        $('#tableTrSessionsBody').html('<tr><td colspan="9" class="text-center text-muted py-3" style="font-size:11px;"><i class="bi bi-info-circle mr-1"></i> New topic being drafted. No training records exist yet.</td></tr>');
        $('#tableTrCompletionsBody').html('<tr><td colspan="9" class="text-center text-muted py-3" style="font-size:11px;"><i class="bi bi-info-circle mr-1"></i> New topic being drafted. No training records exist yet.</td></tr>');
    }

    // ==========================================
    // TOPIC MASTER LOOKUP & SEARCH AUTOFILL
    // ==========================================
    let topicSearchDebounceTimer = null;
    let topicSuggestDebounceTimer = null;

    function openTopicLookupModal() {
        $('#tableTopicLookup tbody').html('<tr><td colspan="5" class="text-center py-3 text-muted"><i class="bi bi-arrow-repeat spin mr-1"></i> Loading Topic Master list...</td></tr>');
        $('#modalTopicLookup').modal('show');
        $('#topicSearchModalInput').val('').focus();
        fetchTopicsForModal('');
    }

    // Alias for legacy button
    function openOjtLookupModal() {
        openTopicLookupModal();
    }

    function fetchTopicsForModal(query) {
        $.ajax({
            url: "{{ route('api.training.topic_search') }}",
            type: 'GET',
            data: { q: query },
            dataType: 'json',
            success: function(res) {
                renderTopicLookupTable(res.results || []);
            },
            error: function() {
                $('#tableTopicLookup tbody').html('<tr><td colspan="5" class="text-center text-danger py-2">Failed to load topic master list.</td></tr>');
            }
        });
    }

    function renderTopicLookupTable(topics) {
        let html = '';
        if (topics.length > 0) {
            topics.forEach(item => {
                const badgeColor = item.Category === 'GMP' ? '#15803d' : '#004085';
                const badgeBg = item.Category === 'GMP' ? '#dcfce7' : '#e0f2fe';
                html += `<tr style="cursor: pointer;" ondblclick="selectTopicByCode('${item.TopicNo}')">
                    <td class="font-weight-bold text-primary" style="font-size: 11.5px;">${item.TopicNo}</td>
                    <td class="font-weight-bold text-dark" style="font-size: 11.5px;">${item.Topic || '-'}</td>
                    <td style="text-align: center;"><span class="badge" style="background:${badgeBg}; color:${badgeColor}; font-size:10px;">${item.Category}</span></td>
                    <td style="text-align: center; font-size: 11px; font-weight: 700; color: #dc2626;">${item.OjtCount > 0 ? item.OjtCount + ' OJT' : '<span class="text-muted">0</span>'}</td>
                    <td style="text-align: center;"><button type="button" class="btn btn-xs btn-primary py-0 px-2 font-weight-bold" onclick="selectTopicByCode('${item.TopicNo}')">Select</button></td>
                </tr>`;
            });
        } else {
            html = '<tr><td colspan="5" class="text-center text-muted py-2">No topics found matching search criteria.</td></tr>';
        }
        $('#tableTopicLookup tbody').html(html);
    }

    function filterTopicLookupTable() {
        clearTimeout(topicSearchDebounceTimer);
        topicSearchDebounceTimer = setTimeout(function() {
            const val = $('#topicSearchModalInput').val().trim();
            fetchTopicsForModal(val);
        }, 200);
    }

    function selectTopicByCode(topicNo) {
        if (!topicNo) return;
        $('#modalTopicLookup').modal('hide');
        $('#topicSuggestBox').hide();

        if (isEditMode) {
            showConfirmModal(`Load details for Topic '${topicNo}' and autofill the form? Any unsaved edits will be discarded.`, function(confirmed) {
                if (confirmed) {
                    disableEditMode();
                    selectedTopicNo = topicNo;
                    loadTopicDetails(topicNo);
                    syncSidebarTopicItem(topicNo);
                    try {
                        const u = new URL(window.location.href);
                        u.searchParams.set('topic', topicNo);
                        window.history.replaceState({}, '', u.toString());
                    } catch(e) {}
                }
            }, 'Autofill Topic Confirmation');
            return;
        }

        selectedTopicNo = topicNo;
        loadTopicDetails(topicNo);
        syncSidebarTopicItem(topicNo);
        try {
            const u = new URL(window.location.href);
            u.searchParams.set('topic', topicNo);
            window.history.replaceState({}, '', u.toString());
        } catch(e) {}
    }

    function syncSidebarTopicItem(topicNo) {
        $('.sap-list-item').removeClass('active');
        const $targetItem = $(`.sap-list-item[data-topic-no="${topicNo}"]`);
        if ($targetItem.length) {
            $targetItem.addClass('active');
            $targetItem[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    // Live Auto-Suggest on typing in #TopicNo
    $(document).on('input', '#TopicNo', function() {
        const query = $(this).val().trim();
        const $box = $('#topicSuggestBox');
        if (query.length < 1 || query === 'NEW') {
            $box.hide().empty();
            return;
        }

        clearTimeout(topicSuggestDebounceTimer);
        topicSuggestDebounceTimer = setTimeout(function() {
            $.ajax({
                url: "{{ route('api.training.topic_search') }}",
                type: 'GET',
                data: { q: query },
                dataType: 'json',
                success: function(res) {
                    const results = res.results || [];
                    if (results.length === 0) {
                        $box.html('<div class="p-2 text-muted text-center" style="font-size: 11px;">No matching topics found</div>').show();
                        return;
                    }
                    let html = '<div class="list-group list-group-flush">';
                    results.slice(0, 10).forEach(item => {
                        html += `<a href="javascript:void(0)" class="list-group-item list-group-item-action py-1.5 px-2 text-left" onclick="selectTopicByCode('${item.TopicNo}')" style="border-bottom: 1px solid #f1f5f9;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold text-primary">${item.TopicNo}</span>
                                <span class="badge badge-light border text-muted" style="font-size: 9px;">${item.Category}</span>
                            </div>
                            <div class="text-truncate text-dark font-weight-bold" style="font-size: 11px; max-width: 350px;">${item.Topic}</div>
                        </a>`;
                    });
                    html += '</div>';
                    $box.html(html).show();
                },
                error: function() {
                    $box.hide();
                }
            });
        }, 200);
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#TopicNo, #topicSuggestBox, #btnTopicLookup').length) {
            $('#topicSuggestBox').hide();
        }
    });

    $(document).on('keydown', '#TopicNo', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const firstItem = $('#topicSuggestBox a').first();
            if (firstItem.length) {
                firstItem.click();
            } else {
                openTopicLookupModal();
            }
        }
    });

    // ==========================================
    // POSITION & ORG SCOPE (IN_0150H) OJT LISTBOX
    // ==========================================
    window.currentTopicAllOjts = [];

    function filterAppOjtByScope(preferredSelectedVal = null) {
        const selectedDiv = ($('#app_div_select').val() || '-').trim();
        const selectedDept = ($('#app_dept_select').val() || '-').trim();
        const currentVal = (preferredSelectedVal !== null && preferredSelectedVal !== undefined)
            ? preferredSelectedVal
            : ($('#app_ojt_input').val() || '');

        populateTopicOjtListbox(window.currentTopicAllOjts || [], currentVal, selectedDiv, selectedDept);
    }
    window.filterAppOjtByScope = filterAppOjtByScope;

    function populateTopicOjtListbox(ojts, selectedOjt, selectedDiv = '-', selectedDept = '-') {
        const $select = $('#app_ojt_input');
        $select.empty();
        
        let allOjts = Array.isArray(ojts) ? ojts : [];
        allOjts = [...new Set(allOjts.map(o => (o || '').toString().trim()).filter(o => o && o !== '-'))];

        const hasDivFilter = selectedDiv && selectedDiv !== '-';
        const hasDeptFilter = selectedDept && selectedDept !== '-';

        // 1. Gather OJTs mapped in positionList (IN_0150H) for this topic matching selected scope
        let matchedFromPositions = new Set();
        if (Array.isArray(positionList)) {
            positionList.forEach(p => {
                const pDiv = (p.DivCode || '-').trim();
                const pDept = (p.DeptCode || '-').trim();
                const pOjt = (p.OJTCodeNo || '').trim();
                if (!pOjt || pOjt === '-') return;

                let matches = true;
                if (hasDivFilter && pDiv !== selectedDiv) {
                    matches = false;
                }
                if (hasDeptFilter && pDept !== selectedDept) {
                    matches = false;
                }
                if (matches) {
                    matchedFromPositions.add(pOjt);
                }
            });
        }

        // 2. Also pattern match by code name (e.g., OJT-IFS-001 or containing dept/div code)
        let matchedFromPattern = new Set();
        if (hasDeptFilter || hasDivFilter) {
            allOjts.forEach(o => {
                const upperO = o.toUpperCase();
                if (hasDeptFilter) {
                    const deptToken = selectedDept.toUpperCase();
                    if (upperO.includes('-' + deptToken + '-') || upperO.includes('-' + deptToken) || upperO.includes(deptToken)) {
                        matchedFromPattern.add(o);
                    }
                } else if (hasDivFilter) {
                    const divToken = selectedDiv.toUpperCase();
                    if (upperO.includes('-' + divToken + '-') || upperO.includes('-' + divToken) || upperO.includes(divToken)) {
                        matchedFromPattern.add(o);
                    }
                }
            });
        }

        let primaryList = [];
        let otherList = [];

        if (hasDivFilter || hasDeptFilter) {
            const combinedMatch = new Set([...matchedFromPositions, ...matchedFromPattern]);
            allOjts.forEach(o => {
                if (combinedMatch.has(o)) {
                    primaryList.push(o);
                } else {
                    otherList.push(o);
                }
            });
            // If any positionList mapped OJTs were not in allOjts, include them in primaryList
            matchedFromPositions.forEach(o => {
                if (!primaryList.includes(o)) {
                    primaryList.push(o);
                }
            });
        } else {
            primaryList = [...allOjts];
            otherList = [];
        }

        const filterLabel = (hasDivFilter && hasDeptFilter) 
            ? `${selectedDiv} / ${selectedDept}` 
            : (hasDeptFilter ? selectedDept : (hasDivFilter ? selectedDiv : ''));

        // Default unselected "-" placeholder option (matches Position & Org Scope default)
        $select.append('<option value="">-</option>');

        if (hasDivFilter || hasDeptFilter) {
            if (primaryList.length > 0) {
                let $group = $(`<optgroup label="Mapped to ${filterLabel} (${primaryList.length})"></optgroup>`);
                primaryList.forEach(o => {
                    $group.append(`<option value="${o}">${o}</option>`);
                });
                $select.append($group);
            }

            if (otherList.length > 0) {
                let $otherGroup = $(`<optgroup label="Other Topic OJTs (${otherList.length})"></optgroup>`);
                otherList.forEach(o => {
                    $otherGroup.append(`<option value="${o}">${o}</option>`);
                });
                $select.append($otherGroup);
            }
        } else {
            if (primaryList.length > 0) {
                primaryList.forEach(o => {
                    $select.append(`<option value="${o}">${o}</option>`);
                });
            }
        }

        $select.append('<option value="__custom__" style="color: #004085; font-weight: bold;">+ Enter New OJT CODE NO....</option>');

        // Restore or set selected value
        const targetVal = (selectedOjt || '').toString().trim();
        if (targetVal && targetVal !== '-') {
            if ($select.find(`option[value="${targetVal}"]`).length) {
                $select.val(targetVal);
            } else {
                $select.prepend(`<option value="${targetVal}">${targetVal}</option>`);
                $select.val(targetVal);
            }
        } else {
            $select.val('');
        }

        // Also update posOJTCode in modalAddPosition if present
        const $modalSelect = $('#posOJTCode');
        if ($modalSelect.length) {
            $modalSelect.empty();
            if (allOjts.length > 0) {
                $modalSelect.append(`<option value="">-- Select OJT CODE NO. (${allOjts.length}) --</option>`);
                allOjts.forEach(o => {
                    $modalSelect.append(`<option value="${o}">${o}</option>`);
                });
            } else {
                $modalSelect.append('<option value="">-- No OJT CODE NO. under this topic --</option>');
            }
            $modalSelect.append('<option value="__custom__">+ Enter New OJT CODE NO....</option>');
        }
    }

    // ==========================================
    // NEW OJT CODE MODAL HANDLERS (#modalNewOjtCode)
    // ==========================================
    let currentOjtTargetSelect = null;

    function openNewOjtModal(targetElement) {
        currentOjtTargetSelect = targetElement ? $(targetElement) : $('#app_ojt_input');
        
        const currentTopicNo = ($('#TopicNo').val() || '').trim();
        const currentTopicTitle = ($('#Topic').val() || '').trim();
        if (currentTopicNo && currentTopicNo !== 'NEW') {
            $('#newOjtTopicDisplay').text(currentTopicNo + (currentTopicTitle ? ' — ' + currentTopicTitle : ''));
        } else {
            $('#newOjtTopicDisplay').text('New Topic');
        }
        
        $('#inputNewOjtCode').val('');
        $('#modalNewOjtCode').modal('show');
        setTimeout(function() {
            $('#inputNewOjtCode').focus();
        }, 300);
    }

    function cancelNewOjtModal() {
        if (currentOjtTargetSelect && currentOjtTargetSelect.length) {
            currentOjtTargetSelect.val('');
        }
        $('#modalNewOjtCode').modal('hide');
    }

    function confirmNewOjtCode() {
        const rawCode = $('#inputNewOjtCode').val();
        if (!rawCode || !rawCode.trim()) {
            showAlertModal('Please enter a valid OJT CODE NO.', 'Validation', 'warning');
            $('#inputNewOjtCode').focus();
            return;
        }

        const trimmed = rawCode.trim().toUpperCase();

        if (!window.currentTopicAllOjts) {
            window.currentTopicAllOjts = [];
        }
        if (!window.currentTopicAllOjts.includes(trimmed)) {
            window.currentTopicAllOjts.push(trimmed);
        }

        // Add to #app_ojt_input if not present
        const $appSelect = $('#app_ojt_input');
        if ($appSelect.length && !$appSelect.find(`option[value="${trimmed}"]`).length) {
            $appSelect.find('option[value="__custom__"]').before(`<option value="${trimmed}">${trimmed}</option>`);
        }

        // Add to #posOJTCode (modalAddPosition) if not present
        const $modalSelect = $('#posOJTCode');
        if ($modalSelect.length && !$modalSelect.find(`option[value="${trimmed}"]`).length) {
            $modalSelect.find('option[value="__custom__"]').before(`<option value="${trimmed}">${trimmed}</option>`);
        }

        if (currentOjtTargetSelect && currentOjtTargetSelect.length) {
            currentOjtTargetSelect.val(trimmed);
        } else {
            $appSelect.val(trimmed);
        }

        $('#modalNewOjtCode').modal('hide');
    }

    // Make functions globally accessible for inline onclick handlers in modal
    window.openNewOjtModal = openNewOjtModal;
    window.cancelNewOjtModal = cancelNewOjtModal;
    window.confirmNewOjtCode = confirmNewOjtCode;

    $(document).on('change', '#app_ojt_input', function() {
        if ($(this).val() === '__custom__') {
            openNewOjtModal(this);
        }
    });

    $(document).on('change', '#posOJTCode', function() {
        if ($(this).val() === '__custom__') {
            openNewOjtModal(this);
        }
    });

    $(document).on('keydown', '#inputNewOjtCode', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            confirmNewOjtCode();
        }
    });

    function submitMainForm() {
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('SAVING TOPIC...', 'Updating topic master and synchronizing configurations...');
        }
        $('#mainTopicForm').submit();
    }

    function deleteActiveTopic() {
        if(!selectedTopicNo) return;
        showConfirmModal(`Are you sure you want to delete OJT Topic '${selectedTopicNo}'?`, function(confirmed) {
            if(confirmed) {
                try { sessionStorage.removeItem('hg03_active_topic'); } catch(e) {}
                if (typeof window.startProcessing === 'function') {
                    window.startProcessing('DELETING TOPIC...', 'Removing topic and archiving configurations...');
                }
                const topicBaseUrl = '{{ url("/training/topics") }}';
                const form = $('<form>', {
                    action: `${topicBaseUrl}/${encodeURIComponent(selectedTopicNo)}`,
                    method: 'POST'
                }).append($('<input>', {
                    type: 'hidden',
                    name: '_method',
                    value: 'DELETE'
                })).append($('<input>', {
                    type: 'hidden',
                    name: '_token',
                    value: '{{ csrf_token() }}'
                }));
                $('body').append(form);
                form.submit();
            }
        }, 'Delete Confirmation');
    }

    // Modal Triggers
    function showAddAppModal() { $('#modalApp').modal('show'); }
    function showAddSopModal() { $('#modalSop').modal('show'); }
    function showAddTrainerModal() { $('#modalTrainer').modal('show'); }


</script>
