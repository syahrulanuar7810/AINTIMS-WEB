<script>
$(document).ready(function() {
    let currentReport = 'emp_history';
    let reportQueryVersion = 0;
    let printFallback;
    const largeReportPageCount = 10;

    window.setHgr1PrintFallback = function(render) {
        const page = document.querySelector?.('#report-pages-container [data-page]');
        if (page) printFallback = { page, render };
    };

    window.addEventListener?.('beforeprint', () => {
        if (!printFallback?.page.isConnected || document.getElementById('hgr1-print-alternate')) return;

        const alternate = document.createElement('div');
        alternate.id = 'hgr1-print-alternate';
        alternate.innerHTML = printFallback.render(!window.isCurrentLandscape);
        document.getElementById('zoom-container').appendChild(alternate);
    });

    window.addEventListener?.('afterprint', () => {
        document.getElementById('hgr1-print-alternate')?.remove();
    });

    // 0. Ensure search inputs start blank without pre-set text
    $('#input-emp-search').val('');
    $('#selected-empno').val('');
    $('#input-topic-search').val('');
    $('#report-search-filter').val('');

    // Clear once after a brief tick if user hasn't started typing
    setTimeout(function() {
        if (!$('#selected-empno').val() && !$('#input-emp-search').is(':focus') && !$('#input-emp-search').data('humanTyped')) {
            $('#input-emp-search').val('');
            $('#selected-empno').val('');
        }
    }, 120);

    $('#input-emp-search, #input-topic-search, #report-search-filter').on('keydown input', function() {
        $(this).data('humanTyped', true);
    });

    // 1. Report Switcher from Left Catalog
    $('.report-nav-item').click(function() {
        $('.report-nav-item').removeClass('active');
        $(this).addClass('active');

        const nextReport = $(this).data('report');
        if (currentReport === 'ojt_matrix' && nextReport !== currentReport) {
            $('#select-division').val('ALL');
            updateDeptDropdown('ALL', $('#select-dept').val());
        }
        currentReport = nextReport;
        updateFilterInterface();
    });

    // 2. Filter report items via catalog search box
    $('#report-search-filter').on('input', function() {
        let val = $(this).val().toLowerCase();
        $('#report-menu-list .report-nav-item').each(function() {
            let text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(val) > -1);
        });
    });

    // ============================================================
    // ZOOM ENGINE (EXACT TEE SPECIFICATION)
    // ============================================================
    let currentZoom = 1.0;

    window.changeZoom = function(delta) {
        currentZoom = Math.min(Math.max(currentZoom + parseFloat(delta), 0.4), 2.0);
        applyZoom();
    };

    window.resetZoom = function() {
        currentZoom = 1.0;
        applyZoom();
    };

    function applyZoom() {
        currentZoom = Math.round(currentZoom * 10) / 10;
        const $container = $('#zoom-container');
        $container.css({
            'transform': `scale(${currentZoom})`,
            'transform-origin': 'top center'
        });
        $('#zoom-text').text(Math.round(currentZoom * 100) + '%');
    }

    // Ctrl + Mouse Wheel Zoom Listener
    $('#zoom-outer-wrapper').on('wheel', function(e) {
        if (e.ctrlKey) {
            e.preventDefault();
            if (e.originalEvent.deltaY < 0) {
                window.changeZoom(0.1);
            } else {
                window.changeZoom(-0.1);
            }
        }
    });

    // ============================================================
    // DYNAMIC PRINT ORIENTATION & A4 SMART ENGINE (@page Engine)
    // ============================================================
    window.isCurrentLandscape = false;

    window.fitToWidth = function() {
        const desk = document.getElementById('zoom-outer-wrapper');
        if (!desk) return;
        const availableWidth = desk.clientWidth - 48;
        // In px at standard 96 DPI: 21.0cm = 794px, 29.7cm = 1123px
        const targetPageWidth = window.isCurrentLandscape ? 1123 : 794;
        if (availableWidth > 0 && targetPageWidth > 0 && availableWidth < targetPageWidth) {
            currentZoom = Math.min(1.0, Math.max(0.4, Math.floor((availableWidth / targetPageWidth) * 100) / 100));
        } else {
            currentZoom = 1.0;
        }
        applyZoom();
    };

    window.setPrintOrientation = function(isLandscape) {
        window.isCurrentLandscape = Boolean(isLandscape);
        let $style = $('#dynamic-print-page-style');
        if (!$style.length) {
            $style = $('<style id="dynamic-print-page-style"></style>').appendTo('head');
        }

        if (window.isCurrentLandscape) {
            $('body').addClass('landscape-print');
            $('.a4-document-page').addClass('landscape-mode');
            // Strict W3C valid @page with exact 29.7cm x 21.0cm dimensions and 1.5cm margins
            $style.html(`
                @page {
                    size: 29.7cm 21.0cm;
                    margin: 1.5cm;
                }
            `);
            $('#btn-orient-toggle')
                .html('<i class="bi bi-file-earmark-landscape" aria-hidden="true"></i> LANDSCAPE');
            $('#paper-size-badge').html('<i class="bi bi-aspect-ratio mr-1"></i> A4 LANDSCAPE (29.7 × 21.0 cm)');
        } else {
            $('body').removeClass('landscape-print');
            $('.a4-document-page').removeClass('landscape-mode');
            // Strict W3C valid @page with exact 21.0cm x 29.7cm dimensions and 1.5cm margins
            $style.html(`
                @page {
                    size: 21.0cm 29.7cm;
                    margin: 1.5cm;
                }
            `);
            $('#btn-orient-toggle')
                .html('<i class="bi bi-file-earmark-text" aria-hidden="true"></i> PORTRAIT');
            $('#paper-size-badge').html('<i class="bi bi-aspect-ratio mr-1"></i> A4 PORTRAIT (21.0 × 29.7 cm)');
        }

        fitToWidth();
    };

    window.togglePrintOrientation = function() {
        setPrintOrientation(!window.isCurrentLandscape);
        // Dynamic re-render: immediately re-partition and re-render current report to fill the new orientation
        if (window.lastReportData && window.lastReportType) {
            renderReportOutput(window.lastReportType, window.lastReportData);
        }
    };

    // 3. Update Filter UI based on active report
    function updateFilterInterface() {
        $('#ojt-scope-message').addClass('d-none');
        reportQueryVersion++;
        window.lastReportData = null;
        const isGmpMatrix = currentReport === 'gmp_qualification_matrix';
        $('.sap-container').toggleClass('gmp-matrix-active', isGmpMatrix);
        $('#hgr1-standard-filters').toggleClass('tee-filters', currentReport === 'tee_records');
        const $matrixFrame = $('#gmp-matrix-frame');
        $matrixFrame.toggleClass('d-none', !isGmpMatrix);
        if (isGmpMatrix && !$matrixFrame.attr('src')) {
            $matrixFrame.attr('src', $matrixFrame.attr('data-src'));
        }
        $('.filter-field').addClass('d-none');
        $('#report-pages-container').empty();
        $('#report-loading').attr('style', 'display: none !important;').addClass('d-none');
        $('#initial-placeholder').attr('style', 'display: flex !important;').removeClass('d-none');
        $('#doc-pages-indicator').text('READY');

        if (isGmpMatrix) {
            $('#active-report-title').text('REPORT 12: GMP TRAINING QUALIFICATION MATRIX');
            $('#report-code-badge').text('CODE: HGR1-12');
        } else if (currentReport === 'emp_history') {
            $('#active-report-title').text('REPORT 1: EMPLOYEE TRAINING HISTORY');
            $('#report-code-badge').text('CODE: HGR1-01');
            $('#field-empno').removeClass('d-none col-md-3').addClass('col-md-5');
            $('#label-empno').text('Search Employee Number / Name');
            $('#badge-empno').html('Live Search &bull; e.g. 11147');
            $('#input-emp-search').attr('placeholder', 'Type staff number (e.g. 11147) or name...');
            setPrintOrientation(false);
        } else if (currentReport === 'by_topic') {
            $('#active-report-title').text('REPORT 2: TRAINING BY TOPIC');
            $('#report-code-badge').text('CODE: HGR1-02');
            $('#field-topic').removeClass('d-none col-md-3').addClass('col-md-5');
            $('#input-topic-search').attr('placeholder', 'Type or select topic from list...');
            $('#field-dates').removeClass('d-none col-md-3').addClass('col-md-4');
            setPrintOrientation(false);
        } else if (currentReport === 'by_date') {
            $('#active-report-title').text('REPORT 3: TRAINING BY DATE RANGE');
            $('#report-code-badge').text('CODE: HGR1-03');
            $('#field-dates').removeClass('d-none col-md-3').addClass('col-md-4');
            $('#field-category').removeClass('d-none');
            setPrintOrientation(false);
        } else if (currentReport === 'ojt_matrix') {
            $('#active-report-title').text('REPORT 4: OJT MATRIX BY DEPARTMENT');
            $('#report-code-badge').text('CODE: HGR1-04');
            $('#field-division').removeClass('d-none col-md-4').addClass('col-md-3');
            $('#label-dept').text('Target Department');
            $('#field-dept').removeClass('d-none col-md-4').addClass('col-md-3');
            setPrintOrientation(true);
        } else if (currentReport === 'emp_ojt_matrix') {
            $('#active-report-title').text('REPORT 5: ON-JOB TRAINING (OJT) MATRIX BY EMPLOYEE NO');
            $('#report-code-badge').text('CODE: HGR1-05');
            $('#field-empno').removeClass('d-none col-md-3').addClass('col-md-5');
            $('#label-empno').text('Search Employee Number / Name');
            $('#badge-empno').html('Live Search &bull; e.g. 11147');
            $('#input-emp-search').attr('placeholder', 'Type staff number (e.g. 11147) or name...');
            setPrintOrientation(true);
        } else if (currentReport === 'manpower_matrix') {
            $('#active-report-title').text('REPORT 6: MANPOWER vs GENERAL CORE TRAINING MATRIX');
            $('#report-code-badge').text('CODE: HGR1-06');
            $('#label-dept').text('Department Filter');
            $('#field-dept').removeClass('d-none col-md-4').addClass('col-md-3');
            setPrintOrientation(true);
        } else if (currentReport === 'transfer_gap') {
            $('#active-report-title').text('REPORT 7: STAFF TRANSFER GAP MATRIX');
            $('#report-code-badge').text('CODE: HGR1-07');
            $('#field-empno').removeClass('d-none col-md-3').addClass('col-md-5');
            $('#label-empno').text('Select Staff for Transfer Evaluation');
            $('#badge-empno').html('Live Search');
            $('#input-emp-search').attr('placeholder', 'Type staff number or name...');
            $('#label-dept').text('New Target Department');
            $('#field-dept').removeClass('d-none col-md-3').addClass('col-md-4');
            setPrintOrientation(false);
        } else if (currentReport === 'tee_records') {
            $('#active-report-title').text('REPORT 8: TRAINING EFFECTIVENESS EVALUATION (TEE) REGISTER');
            $('#report-code-badge').text('CODE: HGR1-08');
            $('#field-empno').removeClass('d-none col-md-5').addClass('col-md-3');
            $('#label-empno').text('Filter by Staff (Optional)');
            $('#badge-empno').html('Live Search');
            $('#input-emp-search').attr('placeholder', 'All staff or type Emp No / Name...');
            $('#field-topic').removeClass('d-none col-md-5').addClass('col-md-3');
            $('#input-topic-search').attr('placeholder', 'All topics or type keyword...');
            $('#field-tee-status').removeClass('d-none col-md-3').addClass('col-md-2');
            $('#field-dates').removeClass('d-none col-md-4').addClass('col-md-3');
            setPrintOrientation(true);
        } else if (currentReport === 'ojt_topics_division') {
            $('#active-report-title').text('REPORT 9: ON-JOB TRAINING (OJT) TOPICS BY DIVISION');
            $('#report-code-badge').text('CODE: HGR1-09');
            $('#field-division').removeClass('d-none col-md-4').addClass('col-md-3');
            $('#field-category').removeClass('d-none col-md-4').addClass('col-md-3');
            $('#field-topic').removeClass('d-none col-md-5').addClass('col-md-4');
            $('#input-topic-search').attr('placeholder', 'Optional keyword or topic filter...');
            setPrintOrientation(true);
        } else if (currentReport === 'ojt_topics_dept') {
            $('#active-report-title').text('REPORT 10: ON-JOB TRAINING (OJT) TOPICS BY DEPARTMENT');
            $('#report-code-badge').text('CODE: HGR1-10');
            $('#label-dept').text('Target Department');
            $('#field-dept').removeClass('d-none col-md-4').addClass('col-md-3');
            $('#field-category').removeClass('d-none col-md-4').addClass('col-md-3');
            $('#field-topic').removeClass('d-none col-md-5').addClass('col-md-4');
            $('#input-topic-search').attr('placeholder', 'Optional keyword or topic filter...');
            setPrintOrientation(true);
        } else if (currentReport === 'ojt_topics_sect') {
            $('#active-report-title').text('REPORT 11: ON-JOB TRAINING (OJT) TOPICS BY SECTION');
            $('#report-code-badge').text('CODE: HGR1-11');
            $('#field-sect').removeClass('d-none col-md-4').addClass('col-md-3');
            $('#label-dept').text('Department (Optional)');
            $('#field-dept').removeClass('d-none col-md-4').addClass('col-md-3');
            $('#field-category').removeClass('d-none col-md-4').addClass('col-md-2');
            $('#field-topic').removeClass('d-none col-md-5').addClass('col-md-3');
            $('#input-topic-search').attr('placeholder', 'Optional keyword or topic filter...');
            setPrintOrientation(true);
        }
    }

    // Standardized Corporate Organization Cascading (Matching HG03 Standard)
    const allDivisions   = @json($divisions ?? []);
    const allDepartments = @json($departments ?? []);
    const allSections    = @json($sections ?? []);
    const divToDept      = @json($divToDept ?? []);
    const deptToSec      = @json($deptToSec ?? []);
    const divSecMap      = @json($divSecMap ?? []);

    function updateDeptDropdown(selectedDiv, currentDeptVal) {
        const $dept = $('#select-dept');
        $dept.empty().append('<option value="">-- Select Department --</option>');
        const deptCodes = selectedDiv && selectedDiv !== 'ALL'
            ? (divToDept[selectedDiv] || [])
            : allDepartments.map(d => d.CODE);
        deptCodes.forEach(code => {
            const department = allDepartments.find(d => d.CODE === code);
            const option = document.createElement('option');
            option.value = code;
            option.textContent = department ? (department.DESCRIPT || code) : code;
            option.selected = currentDeptVal === code;
            $dept.append(option);
        });
    }

    function updateSectDropdown(selectedDept, selectedDiv, currentSectVal) {
        const $sect = $('#select-sect');
        $sect.empty().append('<option value="ALL">-- ALL SECTIONS --</option>');
        let secList = [];
        if (selectedDept && selectedDept !== '' && deptToSec[selectedDept]) {
            let allowed = deptToSec[selectedDept] || [];
            secList = allSections.filter(s => allowed.includes(s.CODE));
        } else if (selectedDiv && selectedDiv !== 'ALL' && divSecMap[selectedDiv]) {
            let allowed = divSecMap[selectedDiv] || [];
            secList = allSections.filter(s => allowed.includes(s.CODE));
        } else {
            secList = allSections;
        }
        secList.forEach(s => {
            let sel = (currentSectVal && currentSectVal === s.CODE) ? 'selected' : '';
            $sect.append(`<option value="${s.CODE}" ${sel}>${s.DESCRIPT || s.CODE}</option>`);
        });
    }

    $('#select-division').on('change', function() {
        $('#ojt-scope-message').addClass('d-none');
        const divVal = $(this).val();
        updateDeptDropdown(divVal, $('#select-dept').val());
        updateSectDropdown($('#select-dept').val(), divVal, $('#select-sect').val());
    });

    $('#select-dept').on('change', function() {
        $('#ojt-scope-message').addClass('d-none');
        const deptVal = $(this).val();
        updateSectDropdown(deptVal, $('#select-division').val(), $('#select-sect').val());
    });

    // 4. Dynamic Live Employee Filter
    let empTimeout;
    let currentResults = [];
    let activeItemIndex = -1;

    $('#input-emp-search').on('input keyup', function(e) {
        if (['ArrowDown', 'ArrowUp', 'Enter'].includes(e.key)) {
            return; // Handled in keydown
        }

        clearTimeout(empTimeout);
        let q = $(this).val().trim();

        if ($('#selected-empno').val() && q !== $(this).attr('title')) {
            $('#selected-empno').val('');
            $('#selected-emp-chip').hide();
            $(this).attr('title', '');
        }

        if (q.length === 0) {
            $('#selected-empno').val('');
            $('#btn-clear-emp-wrap').hide();
            $('#selected-emp-chip').hide();
            $('#search-results-box').hide().empty();
            return;
        }

        $('#btn-clear-emp-wrap').show();

        empTimeout = setTimeout(() => {
            $.ajax({
                url: '/employee/search',
                method: 'GET',
                data: { term: q },
                success: function(data) {
                    currentResults = data || [];
                    activeItemIndex = -1;
                    renderSearchResults(currentResults, q);
                },
                error: function() {
                    $('#search-results-box').hide();
                }
            });
        }, 150);
    });

    function renderSearchResults(data, q) {
        let $box = $('#search-results-box').empty();
        if (data && data.length > 0) {
            let header = `
                <div class="emp-search-header">
                    <span>MATCHING EMPLOYEES (${data.length} FOUND)</span>
                    <span style="font-size: 8.5px; opacity: 0.85;">PRESS &darr; &uarr; OR CLICK TO SELECT</span>
                </div>
            `;
            $box.append(header);

            data.forEach((item, index) => {
                let empno = (item.EmpNo || item.empno || '').trim();
                let empname = (item.EmpName || item.empname || '').trim();
                let dept = (item.Dept || item.dept || '').trim();
                let post = (item.Post || item.post || '').trim();
                let meta = [dept, post].filter(Boolean).join(' &bull; ');

                $box.append(`
                    <div class="search-result-item" data-index="${index}" data-empno="${empno}" data-name="${empname}" data-dept="${dept}" data-post="${post}">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <span class="emp-item-badge">${empno}</span>
                            <div>
                                <div class="emp-item-name">${empname}</div>
                                <div class="emp-item-sub">${meta || 'AIN MEDICARE STAFF'}</div>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </div>
                `);
            });
            $box.show();
        } else {
            $box.html(`
                <div class="p-3 text-center text-muted small">
                    <i class="bi bi-person-x mb-1 d-block" style="font-size: 1.5rem; opacity: 0.4;"></i>
                    No staff records found matching "<strong>${q}</strong>"
                </div>
            `).show();
        }
    }

    // Keyboard navigation in search results
    $('#input-emp-search').on('keydown', function(e) {
        let $items = $('#search-results-box .search-result-item');
        if ($items.length > 0 && $('#search-results-box').is(':visible')) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeItemIndex = Math.min(activeItemIndex + 1, $items.length - 1);
                $items.removeClass('active-item');
                let $target = $items.eq(activeItemIndex).addClass('active-item');
                if ($target.length) $target[0].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeItemIndex = Math.max(activeItemIndex - 1, 0);
                $items.removeClass('active-item');
                let $target = $items.eq(activeItemIndex).addClass('active-item');
                if ($target.length) $target[0].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeItemIndex >= 0 && activeItemIndex < $items.length) {
                    $items.eq(activeItemIndex).trigger('click');
                } else if ($items.length > 0) {
                    $items.first().trigger('click');
                } else {
                    $('#search-results-box').hide();
                    executeReportQuery();
                }
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            $('#search-results-box').hide();
            executeReportQuery();
        }
    });

    $(document).on('click', '.search-result-item', function() {
        let empno = $(this).data('empno');
        let name = $(this).data('name');
        let dept = $(this).data('dept');
        let post = $(this).data('post');

        $('#input-emp-search').val(empno + ' - ' + name).attr('title', empno + ' - ' + name);
        $('#selected-empno').val(empno);
        $('#search-results-box').hide();
        $('#btn-clear-emp-wrap').show();

        // Update confirmation chip
        $('#chip-empno').text(empno);
        $('#chip-empname').text(name);
        const departmentDetails = [dept, post].filter(Boolean).join(' • ');
        $('#chip-dept').text(departmentDetails).attr('title', departmentDetails);
        $('#selected-emp-chip').fadeIn(150);

        $('#btn-generate-report').focus();
    });

    $('#btn-clear-emp').click(function() {
        $('#input-emp-search').val('').attr('title', '').focus();
        $('#selected-empno').val('');
        $('#btn-clear-emp-wrap').hide();
        $('#selected-emp-chip').hide();
        $('#search-results-box').hide().empty();
    });

    $(document).click(function(e) {
        if (!$(e.target).closest('#field-empno').length) {
            $('#search-results-box').hide();
        }
    });

    // 5. Generate Report Handler
    $('#btn-generate-report').click(function() {
        executeReportQuery();
    });

    function executeReportQuery() {
        if (currentReport === 'ojt_matrix' &&
            (!$('#select-division').val() || $('#select-division').val() === 'ALL') &&
            !$('#select-dept').val()) {
            $('#ojt-scope-message').removeClass('d-none');
            $('#select-division').focus();
            return;
        }
        $('#ojt-scope-message').addClass('d-none');

        // Resolve target employee number for reports requiring an employee
        let targetEmpNo = $('#selected-empno').val();
        if (!targetEmpNo) {
            let typed = $('#input-emp-search').val().trim();
            if (typed.indexOf('(') !== -1 && typed.indexOf(')') !== -1) {
                let match = typed.match(/\(([^)]+)\)/);
                if (match) targetEmpNo = match[1].trim();
            } else if (typed.indexOf('-') !== -1) {
                targetEmpNo = typed.split('-')[0].trim();
            } else {
                targetEmpNo = typed;
            }
        }

        if ((currentReport === 'emp_history' || currentReport === 'emp_ojt_matrix') && !targetEmpNo) {
            $('#input-emp-search').focus().addClass('is-invalid');
            setTimeout(() => $('#input-emp-search').removeClass('is-invalid'), 2500);
            return;
        }

        $('#initial-placeholder').attr('style', 'display: none !important;').addClass('d-none');
        $('#report-pages-container').empty();
        window.lastReportData = null;
        $('#report-loading').attr('style', 'display: flex !important;').removeClass('d-none');
        $('#doc-pages-indicator').text('GENERATING...');

        let params = {
            report_type: currentReport,
            empno: targetEmpNo,
            topic: $('#input-topic-search').val(),
            division: $('#select-division').val(),
            dept: $('#select-dept').val(),
            sect: $('#select-sect').val(),
            target_dept: $('#select-dept').val(),
            date_from: $('#input-date-from').val(),
            date_to: $('#input-date-to').val(),
            category: $('#select-category').val(),
            status: $('#select-tee-status').val(),
            search: $('#input-topic-search').val()
        };

        const queryVersion = ++reportQueryVersion;
        $.ajax({
            url: '{{ route("api.training.reports.data") }}',
            method: 'GET',
            data: params,
            timeout: 15000,
            success: async function(response) {
                if (queryVersion !== reportQueryVersion) return;
                $('#report-loading').attr('style', 'display: none !important;').addClass('d-none');
                $('#initial-placeholder').attr('style', 'display: none !important;').addClass('d-none');
                try {
                    const rendered = await renderReportOutput(params.report_type, response, true);
                    if (queryVersion !== reportQueryVersion) return;
                    if (!rendered) {
                        $('#initial-placeholder').attr('style', 'display: flex !important;').removeClass('d-none');
                        $('#doc-pages-indicator').text('READY');
                        return;
                    }
                    window.lastReportType = params.report_type;
                    window.lastReportData = response;
                } catch (errRender) {
                    if (queryVersion !== reportQueryVersion) return;
                    console.error('Error rendering report output:', errRender);
                    $('#report-pages-container').html(`
                        <div class="a4-document-page d-flex flex-column align-items-center justify-content-center text-center py-5">
                            <i class="bi bi-exclamation-triangle-fill text-danger mb-3" style="font-size: 3rem;"></i>
                            <h6 class="font-weight-extrabold text-danger mb-2">Rendering Error</h6>
                            <p class="small text-muted mb-0" style="max-width: 450px;">${errRender.message || 'Error constructing report pages.'}</p>
                        </div>
                    `);
                    $('#doc-pages-indicator').text('ERROR');
                }
            },
            error: function(err) {
                if (queryVersion !== reportQueryVersion) return;
                $('#report-loading').attr('style', 'display: none !important;').addClass('d-none');
                $('#initial-placeholder').attr('style', 'display: none !important;').addClass('d-none');
                let errMsg = err.responseJSON && err.responseJSON.error ? err.responseJSON.error : 'Failed to fetch report data. Please check parameters.';
                if (err.statusText === 'timeout') {
                    errMsg = 'Query timed out while fetching report. Please verify database connectivity.';
                }
                $('#report-pages-container').html(`
                    <div class="a4-document-page d-flex flex-column align-items-center justify-content-center text-center py-5">
                        <i class="bi bi-exclamation-triangle-fill text-danger mb-3" style="font-size: 3rem;"></i>
                        <h6 class="font-weight-extrabold text-danger mb-2">Failed to Generate Report</h6>
                        <p class="small text-muted mb-0" style="max-width: 450px;">${errMsg}</p>
                    </div>
                `);
                $('#doc-pages-indicator').text('ERROR');
            }
        });
    }

    // ============================================================
    // A4 AUTOMATIC MULTI-PAGE DOCUMENT GENERATOR
    // ============================================================
    window.fitHgr1Pages = function(rows, renderPage, firstPageRows, continuationRows) {
        if (!rows.length) return [[]];

        const measure = document.createElement('div');
        measure.className = 'hgr1-page-measure';
        document.body?.appendChild(measure);

        const pages = [];
        let offset = 0;
        try {
            while (offset < rows.length) {
                const fallback = pages.length ? continuationRows : firstPageRows;
                const remaining = rows.length - offset;
                const fits = (count, isLast) => {
                    measure.innerHTML = renderPage(rows.slice(offset, offset + count), pages.length, isLast, offset);
                    const page = measure.firstElementChild;
                    if (!page?.offsetHeight) return null;

                    // Leave room for the browser to round the physical page margins.
                    const paperHeight = page.classList.contains('landscape-mode') ? 210 : 297;
                    return page.offsetHeight <= paperHeight * 96 / 25.4 - 3;
                };

                let count = Math.min(fallback, remaining);
                const initialFit = fits(count, count === remaining);
                if (initialFit !== null && !(count === remaining && initialFit)) {
                    // Test progressively larger prefixes, then find the last one that fits.
                    let low = 0;
                    let high = count;
                    while (high < remaining && fits(high, false)) {
                        low = high;
                        high = Math.min(high * 2, remaining);
                    }
                    if (high === remaining && fits(high, true)) {
                        count = remaining;
                    } else {
                        while (low + 1 < high) {
                            const mid = Math.floor((low + high) / 2);
                            if (fits(mid, false)) low = mid;
                            else high = mid;
                        }
                        count = Math.max(1, low);
                    }
                }

                pages.push(rows.slice(offset, offset + count));
                offset += count;
            }
        } finally {
            measure.remove?.();
        }
        return pages;
    };

    window.planHgr1MatrixPages = function(rows, renderParts, firstPageRows, continuationRows) {
        const parts = renderParts.map(render => fitHgr1Pages(rows, (chunk, index, isLast, offset) => render(chunk, {
            index, isLast, offset, partPages: rows.length, pageNumber: index + 1,
            totalPages: Math.max(1, rows.length) * renderParts.length
        }), firstPageRows, continuationRows));
        const totalPages = parts.reduce((total, part) => total + part.length, 0);
        return {
            totalPages,
            renderPages() {
                let pageNumber = 0;
                return parts.flatMap((part, partIndex) => {
                    let offset = 0;
                    return part.map((chunk, index) => {
                        const page = renderParts[partIndex](chunk, {
                            index, isLast: index === part.length - 1, offset,
                            partPages: part.length, pageNumber: ++pageNumber, totalPages
                        });
                        offset += chunk.length;
                        return page;
                    });
                });
            }
        };
    };

    function confirmLargeReportSize(totalPages) {
        const $modal = $('#hgr1-large-report-modal');
        const $ok = $('#hgr1-large-report-ok');
        $('#hgr1-large-report-page-count').text(totalPages);

        return new Promise(resolve => {
            let confirmed = false;
            $modal.one('shown.bs.modal', () => {
                $ok.one('click.hgr1LargeReport', () => { confirmed = true; });
                $('#hgr1-large-report-cancel').focus();
            });
            $modal.one('hidden.bs.modal', () => {
                $ok.off('click.hgr1LargeReport');
                $('#btn-generate-report').focus();
                resolve(confirmed);
            });
            $modal.modal('show');
        });
    }

    window.showHgr1ReportPages = async function(totalPages, renderPages, {
        isLandscape, paperLabel = 'A4', confirmLargeReport = false, printFallback
    }) {
        if (confirmLargeReport && totalPages >= largeReportPageCount) {
            const queryVersion = reportQueryVersion;
            const confirmed = await confirmLargeReportSize(totalPages);
            if (!confirmed || queryVersion !== reportQueryVersion) return false;
        }

        const html = renderPages().join('');
        setPrintOrientation(isLandscape);
        $('#report-pages-container').html(html);
        $('#doc-pages-indicator').text(`${totalPages} ${totalPages === 1 ? 'PAGE' : 'PAGES'} (${paperLabel})`);
        if (printFallback) setHgr1PrintFallback(printFallback);
        return true;
    };

    window.paginateAndRenderA4 = function(config, confirmLargeReport = false) {
        const currentDateStr = @json(now()->format(config('app.display_date_format') . ' H:i'));
        const currentUserStr = '{{ auth()->user()->EmpNo }} - {{ auth()->user()->EmpName }}';

        const renderPage = (chunk, idx, isLast, totalPages, offset, isLandscape) => {
            const pageNum = idx + 1;
            const isFirst = (pageNum === 1);

            let headerHtml = '';
            if (isFirst) {
                headerHtml = `
                    <div class="a4-header-box">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="d-flex align-items-center" style="gap: 14px;">
                                <img src="{{ asset('ain_logo.png') }}" class="a4-logo" alt="Ain Medicare Logo">
                                <div>
                                    <div class="a4-company-name">AIN MEDICARE SDN. BHD.</div>
                                    <div class="a4-dept-title">Training &amp; Development Department</div>
                                    <div class="a4-doc-title">${config.title}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="badge badge-dark px-2.5 py-1 font-monospace" style="font-size: 11px; background: #0f172a; color: #fff;">${config.formCode}</div>
                                <div class="text-muted font-weight-bold small mt-1" style="font-size: 9px; letter-spacing: 0.3px;">GAMP 5 VALIDATED SYSTEM</div>
                            </div>
                        </div>
                        <div class="a4-meta-bar">
                            <div><strong>GENERATED ON:</strong> ${currentDateStr}</div>
                            <div><strong>GENERATED BY:</strong> ${currentUserStr}</div>
                            <div><strong>SCOPE:</strong> ${config.metaScope}</div>
                        </div>
                    </div>
                    ${config.kpiHtml || ''}
                `;
            } else {
                headerHtml = `
                    <div class="a4-continuation-header">
                        <div>
                            <div class="a4-cont-title">AIN MEDICARE SDN. BHD. &bull; ${config.title} <span class="text-muted font-weight-bold">(CONTINUATION)</span></div>
                            <div class="a4-cont-meta"><strong>SCOPE:</strong> ${config.metaScope}</div>
                        </div>
                        <div class="badge badge-secondary font-monospace px-2 py-1" style="font-size: 10px;">PAGE ${pageNum} OF ${totalPages}</div>
                    </div>
                `;
            }

            let bodyHtml = '';
            if (config.renderBody) {
                bodyHtml = config.renderBody(chunk, offset, isLast);
            } else if (config.isCardLayout) {
                if (chunk.length === 0) {
                    bodyHtml = `<div class="text-center py-5 text-muted font-weight-bold">No training records found matching search criteria.</div>`;
                } else {
                    bodyHtml = `<div class="transcript-cards-container flex-grow-1">${chunk.join('')}</div>`;
                }
            } else {
                let tableBodyHtml = '';
                if (chunk.length === 0) {
                    tableBodyHtml = `<tr><td colspan="10" class="text-center py-4 text-muted font-weight-bold">No training records found matching search criteria.</td></tr>`;
                } else {
                    tableBodyHtml = chunk.join('');
                }

                bodyHtml = `
                    <div class="table-responsive flex-grow-1">
                        <table class="report-table">
                            <thead>${config.tableThead}</thead>
                            <tbody>${tableBodyHtml}</tbody>
                        </table>
                    </div>
                `;
            }

            let signoffHtml = '';
            if (isLast) {
                signoffHtml = `
                    <div class="a4-signoff-box">
                        <div class="row">
                            <div class="col-6">
                                <div style="font-size: 9px; font-weight: 800; color: #000000; text-transform: uppercase;">Verified By Supervisor / Evaluator:</div>
                                <div class="a4-sig-line"></div>
                                <div class="small font-weight-bold mt-0.5 text-dark" style="font-size: 8.5px;">Signature &amp; Date</div>
                            </div>
                            <div class="col-6 text-right">
                                <div style="font-size: 9px; font-weight: 800; color: #000000; text-transform: uppercase;">Approved By Training Dept (TnD):</div>
                                <div class="a4-sig-line ml-auto"></div>
                                <div class="small font-weight-bold mt-0.5 text-dark" style="font-size: 8.5px;">Head of TnD Signature &amp; Date</div>
                            </div>
                        </div>
                        <div class="text-center text-muted small mt-1.5" style="font-size: 8px; letter-spacing: 0.2px;">
                            This document is a certified computer-generated record in accordance with GAMP 5 and 21 CFR Part 11 requirements.
                        </div>
                    </div>
                `;
            }

            const footerHtml = `
                <div class="a4-page-footer">
                    <div>${config.formCode} &bull; OFFICIAL RECORD</div>
                    <div>STRICTLY CONFIDENTIAL &bull; AIN MEDICARE</div>
                    <div>PAGE ${pageNum} OF ${totalPages}</div>
                </div>
            `;

            return `
                <div class="a4-document-page ${isLandscape ? 'landscape-mode' : ''}" data-page="${pageNum}">
                    <div class="a4-page-content">
                        ${headerHtml}
                        ${bodyHtml}
                        ${signoffHtml}
                    </div>
                    ${footerHtml}
                </div>
            `;
        };

        const paginate = isLandscape => {
            const rows = config.rows || [];
            return fitHgr1Pages(rows,
                (chunk, idx, isLast, offset) => renderPage(chunk, idx, isLast, rows.length, offset, isLandscape),
                config.rowsFirstPage || 14, config.rowsContPage || 22);
        };
        const buildPages = (chunks, isLandscape) => {
            let offset = 0;
            return chunks.map((chunk, idx) => {
                const page = renderPage(chunk, idx, idx === chunks.length - 1, chunks.length, offset, isLandscape);
                offset += chunk.length;
                return page;
            });
        };

        const isLandscape = Boolean(config.isLandscape);
        const chunks = paginate(isLandscape);
        return showHgr1ReportPages(chunks.length, () => buildPages(chunks, isLandscape), {
            isLandscape,
            confirmLargeReport,
            printFallback: landscape => buildPages(paginate(landscape), landscape).join('')
        });
    };

    // 8. Export CSV Handler
    $('#btn-export-csv').click(function() {
        let empVal = $('#selected-empno').val() || $('#input-emp-search').val().split('(').pop().replace(')', '').trim();
        let topicVal = $('#input-topic-search').val();
        let divVal = $('#select-division').val();
        let deptVal = $('#select-dept').val();
        let sectVal = $('#select-sect').val();
        let dFrom = $('#input-date-from').val();
        let dTo = $('#input-date-to').val();
        let cat = $('#select-category').val();
        let status = $('#select-tee-status').val();

        let url = `{{ route('training.reports.export') }}?report_type=${currentReport}&empno=${encodeURIComponent(empVal)}&topic=${encodeURIComponent(topicVal)}&division=${encodeURIComponent(divVal)}&dept=${encodeURIComponent(deptVal)}&sect=${encodeURIComponent(sectVal)}&target_dept=${encodeURIComponent(deptVal)}&date_from=${encodeURIComponent(dFrom)}&date_to=${encodeURIComponent(dTo)}&category=${encodeURIComponent(cat)}&status=${encodeURIComponent(status)}`;
        window.location.href = url;
    });

    // 9. Reset Filters
    $('#btn-reset-filters').click(function() {
        reportQueryVersion++;
        window.lastReportData = null;
        $('#ojt-scope-message').addClass('d-none');
        $('#input-emp-search').val('').attr('title', '');
        $('#selected-empno').val('');
        $('#btn-clear-emp-wrap').hide();
        $('#selected-emp-chip').hide();
        $('#search-results-box').hide().empty();
        $('#input-topic-search').val('');
        $('#select-division').val('ALL');
        updateDeptDropdown('ALL', '');
        updateSectDropdown('', 'ALL', 'ALL');
        $('#report-pages-container').empty();
        $('#report-loading').attr('style', 'display: none !important;').addClass('d-none');
        $('#initial-placeholder').attr('style', 'display: flex !important;').removeClass('d-none');
        $('#doc-pages-indicator').text('READY');
        window.resetZoom();
    });

    // Initialize default paper size to A4 Portrait
    setPrintOrientation(false);
});
</script>
