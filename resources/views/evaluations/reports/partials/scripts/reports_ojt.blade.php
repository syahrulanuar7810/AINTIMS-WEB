<script>
// ============================================================
// DEDICATED CROSS-TAB OJT MATRIX MULTI-PAGE GENERATOR (REPORT 4)
// Slices up to 7 topics per part across A4 landscape pages
// ============================================================
function renderOjtMatrixMultiPage(data, confirmLargeReport) {
    const currentDateStr = @json(now()->format(config('app.display_date_format') . ' H:i'));
    const currentUserStr = '{{ auth()->user()->EmpNo }} - {{ auth()->user()->EmpName }}';
    const topicsMeta = (data.topics_meta && data.topics_meta.length > 0) 
        ? data.topics_meta 
        : (data.topics || []).map((t, idx) => ({ topic_no: 'TR' + String(idx+1).padStart(4, '0'), topic: t, frequency: 'General' }));
    
    const allEmployees = data.rows || [];
    const totalStaff = allEmployees.length;
    const totalTopics = topicsMeta.length;
    const scopeType = data.scope_type === 'division' ? 'Division' : 'Department';
    const scopeCode = data.scope_code || data.dept;
    const reportTitle = data.scope_type === 'division' ? 'DIVISIONAL OJT COMPETENCY MATRIX' : 'DEPARTMENTAL OJT COMPETENCY MATRIX';

    // 1. Column Slicing: Max 7 topics per horizontal landscape sheet (ensures columns fit without scrolling/cut-off)
    const TOPICS_PER_PAGE = 7;
    let topicChunks = [];
    for (let i = 0; i < totalTopics; i += TOPICS_PER_PAGE) {
        topicChunks.push(topicsMeta.slice(i, i + TOPICS_PER_PAGE));
    }
    if (topicChunks.length === 0) topicChunks.push([]);

    const totalParts = topicChunks.length;

    const parts = topicChunks.map((tChunk, partIdx) => {
        const partNum = partIdx + 1;
        const startTopicIdx = totalTopics ? partIdx * TOPICS_PER_PAGE + 1 : 0;
        const endTopicIdx = Math.min((partIdx + 1) * TOPICS_PER_PAGE, totalTopics);
        const partLabel = `PART ${partNum} OF ${totalParts} (TOPICS ${startTopicIdx} - ${endTopicIdx} OF ${totalTopics})`;

        return (rChunk, { index: rIdx, isLast: isLastPageOfPart, partPages: totalPagesInPart, pageNumber: pageNumInDoc, totalPages: totalPhysicalPages }) => {
            const isFirstPageOfPart = rIdx === 0;

            // Table Header for this topic chunk
            let theadHtml = `
                <tr>
                    <th style="width: 220px; vertical-align: middle;">EMPLOYEE NAME / POST</th>
                    <th style="width: 65px; vertical-align: middle;" class="text-center">COVERAGE</th>
            `;
            tChunk.forEach(m => {
                let freqBadgeColor = '#334155';
                let freqBg = '#f1f5f9';
                let freqText = m.frequency || 'General';
                if (freqText.toLowerCase().indexOf('annual') !== -1) {
                    freqBadgeColor = '#4338ca';
                    freqBg = '#e0e7ff';
                } else if (freqText.toLowerCase().indexOf('require') !== -1) {
                    freqBadgeColor = '#0369a1';
                    freqBg = '#e0f2fe';
                } else if (freqText.toLowerCase().indexOf('new') !== -1) {
                    freqBadgeColor = '#0f766e';
                    freqBg = '#ccfbf1';
                }

                theadHtml += `
                    <th style="width: calc((100% - 285px) / ${tChunk.length}); vertical-align: top;" class="text-center">
                        <div class="ojt-matrix-topic-code">${m.topic_no}</div>
                        <div style="overflow-wrap: anywhere;" title="${m.topic}">${m.topic}</div>
                        <span class="badge" style="background-color: ${freqBg}; color: ${freqBadgeColor}; border: 1px solid #cbd5e1; padding: 1px 4px;">${freqText}</span>
                    </th>
                `;
            });
            theadHtml += '</tr>';

            // Table Rows for this employee chunk
            let tbodyHtml = '';
            if (rChunk.length === 0) {
                tbodyHtml = `<tr><td colspan="${tChunk.length + 2}" class="text-center py-4 text-muted font-weight-bold">No employee records found in this ${scopeType.toLowerCase()}.</td></tr>`;
            } else {
                rChunk.forEach(r => {
                    tbodyHtml += `
                        <tr>
                            <td style="padding: 4px 8px; vertical-align: middle;">
                                <strong class="text-primary">${r.EmpNo}</strong> &bull; <strong>${r.EmpName}</strong>
                                <div class="ojt-dept-position">${r.Dept || '-'} &bull; ${r.Post || 'STAFF'}</div>
                            </td>
                            <td class="text-center font-weight-bold ${r.completion_pct > 0 ? 'text-success' : 'text-muted'}">${r.completion_pct}%</td>
                    `;
                    tChunk.forEach(m => {
                        let cell = r.cells[m.topic_no] || r.cells[m.topic] || { status: 'NOT_STARTED', label: 'PENDING', date: '-' };
                        if (cell.status === 'PASSED') {
                            tbodyHtml += `
                                <td class="text-center" style="padding: 3px 4px; vertical-align: middle;">
                                    <span class="badge badge-success" title="${cell.overdue_info || 'Valid'}">QUALIFIED</span>
                                    <div class="ojt-matrix-date">${cell.date_display ?? '-'}</div>
                                </td>
                            `;
                        } else if (cell.status === 'LAPSED') {
                            tbodyHtml += `
                                <td class="text-center" style="background-color: #fff1f2; padding: 3px 4px; vertical-align: middle;">
                                    <span class="badge badge-danger" title="${cell.overdue_info || 'Validity expired'}">LAPSED</span>
                                    <div class="ojt-matrix-date text-danger">Due: ${cell.date_display ?? '-'}</div>
                                </td>
                            `;
                        } else {
                            tbodyHtml += `
                                <td class="text-center" style="padding: 3px 4px; vertical-align: middle;">
                                    <span class="badge badge-light border text-muted">PENDING</span>
                                </td>
                            `;
                        }
                    });
                    tbodyHtml += '</tr>';
                });
            }

            // Header box
            let headerHtml = '';
            if (isFirstPageOfPart) {
                const summaryHtml = `
                    <div class="report-summary">
                        <span><strong>Staff Count:</strong> ${data.stats.total_staff}</span>
                        <span><strong>Active OJT Topics:</strong> ${data.stats.total_topics}</span>
                        <span><strong>Valid Competency:</strong> ${data.stats.overall_competency}</span>
                        <span><strong>Lapsed / Retrain Due:</strong> ${data.stats.lapsed_count || 0}</span>
                    </div>
                `;

                headerHtml = `
                    <div class="a4-header-box" style="padding-bottom: 6px; margin-bottom: 8px;">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="d-flex align-items-center" style="gap: 12px;">
                                <img src="{{ asset('ain_logo.png') }}" class="a4-logo" style="height: 38px;" alt="Ain Medicare Logo">
                                <div>
                                    <div class="a4-company-name" style="font-size: 14px;">AIN MEDICARE SDN. BHD.</div>
                                    <div class="a4-dept-title" style="font-size: 9px;">Training &amp; Development Department</div>
                                    <div class="a4-doc-title" style="font-size: 12px; margin-top: 2px;">${reportTitle}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="badge badge-dark px-2 py-0.5 font-monospace" style="font-size: 10px; background: #0f172a; color: #fff;">FORM: HGR1-04</div>
                                <div class="badge badge-primary px-2 py-0.5 mt-1 font-weight-bold" style="font-size: 9px; display: block;">${partLabel}</div>
                            </div>
                        </div>
                        <div class="a4-meta-bar" style="font-size: 9px; padding-top: 4px; margin-top: 4px;">
                            <div><strong>GENERATED ON:</strong> ${currentDateStr}</div>
                            <div><strong>GENERATED BY:</strong> ${currentUserStr}</div>
                            <div><strong>SCOPE:</strong> ${scopeType}: ${scopeCode} (${totalStaff} Staff, ${totalTopics} Topics)</div>
                        </div>
                    </div>
                    ${summaryHtml}
                `;
            } else {
                headerHtml = `
                    <div class="a4-continuation-header" style="padding-bottom: 6px; margin-bottom: 10px;">
                        <div>
                            <div class="a4-cont-title" style="font-size: 10.5px;">AIN MEDICARE SDN. BHD. &bull; ${reportTitle} <span class="badge badge-primary ml-2 px-2 py-0.5">${partLabel}</span></div>
                            <div class="a4-cont-meta" style="font-size: 9px; margin-top: 2px;"><strong>SCOPE:</strong> ${scopeType}: ${scopeCode} &bull; Page ${rIdx + 1} of ${totalPagesInPart} in this Section</div>
                        </div>
                        <div class="badge badge-secondary font-monospace px-2 py-1" style="font-size: 9.5px;">PAGE ${pageNumInDoc} OF ${totalPhysicalPages}</div>
                    </div>
                `;
            }

            // Sign-off box
            let signoffHtml = '';
            if (isLastPageOfPart) {
                signoffHtml = `
                    <div class="a4-signoff-box" style="margin-top: 14px; padding-top: 10px;">
                        <div class="row">
                            <div class="col-6">
                                <div style="font-size: 9px; font-weight: 800; color: #000000; text-transform: uppercase;">Verified By Supervisor / Evaluator:</div>
                                <div class="a4-sig-line" style="height: 35px;"></div>
                                <div class="small font-weight-bold mt-1 text-dark" style="font-size: 9px;">Signature &amp; Date</div>
                            </div>
                            <div class="col-6 text-right">
                                <div style="font-size: 9px; font-weight: 800; color: #000000; text-transform: uppercase;">Approved By Training Dept (TnD):</div>
                                <div class="a4-sig-line ml-auto" style="height: 35px;"></div>
                                <div class="small font-weight-bold mt-1 text-dark" style="font-size: 9px;">Head of TnD Signature &amp; Date</div>
                            </div>
                        </div>
                        <div class="text-center text-muted small mt-2" style="font-size: 8px; letter-spacing: 0.2px;">
                            This document is a certified computer-generated record in accordance with GAMP 5 and 21 CFR Part 11 requirements.
                        </div>
                    </div>
                `;
            }

            const footerHtml = `
                <div class="a4-page-footer" style="padding-top: 4px; margin-top: 10px; font-size: 8px;">
                    <div>FORM: HGR1-04 OFFICIAL RECORD &bull; ${partLabel}</div>
                    <div>STRICTLY CONFIDENTIAL &bull; AIN MEDICARE</div>
                    <div>PAGE ${pageNumInDoc} OF ${totalPhysicalPages}</div>
                </div>
            `;

            return `
                <div class="a4-document-page landscape-mode ojt-department-report" data-page="${pageNumInDoc}">
                    <div class="a4-page-content">
                        ${headerHtml}
                        <div class="w-100 flex-grow-1" style="overflow: visible;">
                            <table class="report-table matrix-table mb-0" style="width: 100%;">
                                <thead>${theadHtml}</thead>
                                <tbody>${tbodyHtml}</tbody>
                            </table>
                        </div>
                        ${signoffHtml}
                    </div>
                    ${footerHtml}
                </div>
            `;
        };
    });

    const pages = planHgr1MatrixPages(allEmployees, parts, 10, 14);
    return showHgr1ReportPages(pages.totalPages, pages.renderPages, {
        isLandscape: true, paperLabel: 'A4 LANDSCAPE', confirmLargeReport
    });
}

// ============================================================
// DEDICATED INDIVIDUAL OJT MATRIX MULTI-PAGE GENERATOR (REPORT 5)
// Keeps General topics before Departmental topics across A4 pages
// ============================================================
function renderEmpOjtMatrixMultiPage(data, confirmLargeReport) {
    const currentDateStr = @json(now()->format(config('app.display_date_format') . ' H:i'));
    const currentUserStr = '{{ auth()->user()->EmpNo }} - {{ auth()->user()->EmpName }}';
    
    // Dynamic orientation: respect user choice
    const isLand = Boolean(window.isCurrentLandscape);

    const emp = data.employee || {};
    const stats = data.stats || {};
    const generalTopics = data.general_topics || [];
    const deptTopics = data.dept_topics || [];
    const formCode = 'FORM: HGR1-05';
    const reportTitle = 'INDIVIDUAL ON-JOB TRAINING (OJT) COMPETENCY MATRIX';
    const metaScope = `Employee: ${emp.EmpNo} - ${emp.EmpName} (${emp.Dept} &bull; ${emp.Post}) &bull; Overall Competency: ${stats.competency_rate}`;

    // Helper to format topic rows
    function buildTopicRows(topics, startIdx = 0) {
        if (!topics || topics.length === 0) {
            return `<tr><td colspan="8" class="text-center py-3 text-muted font-weight-bold">No topics registered under this section.</td></tr>`;
        }
        return topics.map((t, idx) => {
            let badgeColor = 'badge-secondary';
            let rowBg = '';
            if (t.status === 'QUALIFIED') {
                badgeColor = 'badge-success';
            } else if (t.status === 'LAPSED') {
                badgeColor = 'badge-danger';
                rowBg = 'style="background-color: #fff1f2;"';
            } else {
                badgeColor = 'badge-warning text-dark';
            }

            let extraChips = '';
            if (t.quiz_score) {
                extraChips += `<span class="badge badge-light border text-dark ml-1" style="font-size: 8.5px;"><i class="bi bi-patch-question"></i> Quiz: ${t.quiz_score}</span>`;
            }
            if (t.ojt_status) {
                extraChips += `<span class="badge badge-info ml-1" style="font-size: 8.5px;"><i class="bi bi-eye"></i> ${t.ojt_status}</span>`;
            }

            return `
                <tr ${rowBg}>
                    <td class="text-center font-weight-bold">${startIdx + idx + 1}</td>
                    <td class="font-weight-extrabold font-monospace text-primary" style="font-size: 10px;">${t.topic_no}</td>
                    <td class="font-weight-bold" style="color: #000000 !important; font-size: 10.5px;">
                        ${t.title}
                        ${extraChips}
                    </td>
                    <td class="font-monospace text-dark" style="font-size: 9.5px;">${t.sop_no}</td>
                    <td class="text-center" style="font-size: 9.5px;"><span class="badge badge-light border text-muted">${t.frequency}</span></td>
                    <td class="text-center font-monospace" style="font-size: 9.5px;">${t.completion_date_display ?? '-'}</td>
                    <td class="text-center">
                        <span class="badge ${badgeColor} px-2 py-0.5" style="font-size: 9px; font-weight: 800;">${t.status_label}</span>
                    </td>
                    <td style="font-size: 9.5px;">
                        <div class="font-weight-bold text-dark">${t.trainer !== '-' ? t.trainer : 'Pending'}</div>
                        <div class="text-muted small" style="font-size: 8.5px;">${t.validity_note}</div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    const theadHtml = `
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 10%;">Topic No</th>
                <th>Module / Topic Title</th>
                <th style="width: 10%;">SOP No</th>
                <th style="width: 11%;" class="text-center">Periodicity</th>
                <th style="width: 11%;" class="text-center">Completed</th>
                <th style="width: 13%;" class="text-center">Qualification</th>
                <th style="width: 16%;">Trainer / Validity</th>
            </tr>
        </thead>
    `;

    const signoffHtml = `
        <div class="a4-signoff-box" style="margin-top: 10px; padding-top: 6px;">
            <div class="row">
                <div class="col-6">
                    <div style="font-size: 8.5px; font-weight: 800; color: #000000; text-transform: uppercase;">Verified By Supervisor / Evaluator:</div>
                    <div class="a4-sig-line" style="height: 28px;"></div>
                    <div class="small font-weight-bold mt-0.5 text-dark" style="font-size: 8.5px;">Signature &amp; Date</div>
                </div>
                <div class="col-6 text-right">
                    <div style="font-size: 8.5px; font-weight: 800; color: #000000; text-transform: uppercase;">Approved By Training Dept (TnD):</div>
                    <div class="a4-sig-line ml-auto" style="height: 28px;"></div>
                    <div class="small font-weight-bold mt-0.5 text-dark" style="font-size: 8.5px;">Head of TnD Signature &amp; Date</div>
                </div>
            </div>
            <div class="text-center text-muted small mt-1.5" style="font-size: 8px; letter-spacing: 0.2px;">
                This document is a certified computer-generated record in accordance with GAMP 5 and 21 CFR Part 11 requirements.
            </div>
        </div>
    `;

    const renderPage = (gen, dept, pIdx, isLast, totalPages, genStart, deptStart) => {
        const pageNum = pIdx + 1;
        const isFirst = pIdx === 0;

        let headerHtml = '';
        if (isFirst) {
            headerHtml = `
                <!-- Official Letterhead Header (Page 1) -->
                <div class="a4-header-box">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="d-flex align-items-center" style="gap: 14px;">
                            <img src="{{ asset('ain_logo.png') }}" class="a4-logo" alt="Ain Medicare Logo">
                            <div>
                                <div class="a4-company-name">AIN MEDICARE SDN. BHD.</div>
                                <div class="a4-dept-title">Training &amp; Development Department</div>
                                <div class="a4-doc-title">${reportTitle}</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="badge badge-dark px-2.5 py-1 font-monospace" style="font-size: 11px; background: #0f172a; color: #fff;">${formCode}</div>
                            <div class="text-muted font-weight-bold small mt-1" style="font-size: 9px; letter-spacing: 0.3px;">GAMP 5 VALIDATED SYSTEM</div>
                        </div>
                    </div>
                    <div class="a4-meta-bar">
                        <div><strong>GENERATED ON:</strong> ${currentDateStr}</div>
                        <div><strong>GENERATED BY:</strong> ${currentUserStr}</div>
                        <div><strong>SCOPE:</strong> ${metaScope}</div>
                    </div>
                </div>

                <!-- Employee Bio Header Card (Compact Executive 2-Row HUD) -->
                <div class="p-2 px-2.5 mb-1.5" style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 4px;">
                    <div class="row" style="font-size: 9.5px; margin-left: -4px; margin-right: -4px;">
                        <div class="col-2 px-1 mb-1">
                            <span class="text-muted text-uppercase" style="font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">Employee No</span>
                            <div class="font-weight-extrabold text-primary font-monospace" style="font-size: 11.5px; line-height: 1.1;">${emp.EmpNo}</div>
                        </div>
                        <div class="col-4 px-1 mb-1">
                            <span class="text-muted text-uppercase" style="font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">Full Name</span>
                            <div class="font-weight-extrabold text-dark text-uppercase text-truncate" style="font-size: 11px; line-height: 1.1;">${emp.EmpName}</div>
                        </div>
                        <div class="col-2 px-1 mb-1">
                            <span class="text-muted text-uppercase" style="font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">Dept / Division</span>
                            <div class="font-weight-bold text-dark text-truncate" style="line-height: 1.1;">${emp.Dept} (${emp.Div})</div>
                        </div>
                        <div class="col-2 px-1 mb-1">
                            <span class="text-muted text-uppercase" style="font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">Job Grade</span>
                            <div class="font-weight-bold text-dark" style="line-height: 1.1;"><span class="badge badge-light border text-dark font-monospace" style="font-size: 8.5px; padding: 1px 4px;">${emp.Grade}</span></div>
                        </div>
                        <div class="col-2 px-1 mb-1">
                            <span class="text-muted text-uppercase" style="font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">Date Joined</span>
                            <div class="font-weight-bold text-dark" style="line-height: 1.1;">${emp.JoinDate}</div>
                        </div>
                        <div class="col-6 px-1">
                            <span class="text-muted text-uppercase" style="font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">Designation &bull; Section</span>
                            <div class="font-weight-bold text-dark text-truncate" style="line-height: 1.1;">${emp.Post} &bull; ${emp.Sec}</div>
                        </div>
                        <div class="col-6 px-1">
                            <span class="text-muted text-uppercase" style="font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">Competency Compliance</span>
                            <div class="font-weight-bold text-dark" style="line-height: 1.1;">${stats.competency_rate}</div>
                        </div>
                    </div>
                </div>

                <div class="report-summary">
                    <span><strong>Total OJT Modules:</strong> ${stats.total_modules}</span>
                    <span><strong>Certified / Qualified:</strong> ${stats.qualified_count}</span>
                    <span><strong>Lapsed / Recert Due:</strong> ${stats.lapsed_count}</span>
                    <span><strong>Pending / Not Trained:</strong> ${stats.pending_count}</span>
                </div>
            `;
        } else {
            headerHtml = `
                <!-- Continuation Header -->
                <div class="a4-continuation-header">
                    <div>
                        <div class="a4-cont-title">AIN MEDICARE SDN. BHD. &bull; ${reportTitle} <span class="text-muted font-weight-bold">(CONTINUATION)</span></div>
                        <div class="a4-cont-meta"><strong>STAFF:</strong> ${emp.EmpNo} - ${emp.EmpName} &bull; <strong>DEPT:</strong> ${emp.Dept} (${emp.Div}) &bull; <strong>GRADE:</strong> ${emp.Grade}</div>
                    </div>
                    <div class="badge badge-secondary font-monospace px-2 py-1" style="font-size: 10px;">PAGE ${pageNum} OF ${totalPages}</div>
                </div>
            `;
        }

        // Body Content for this page: Gen topics and/or Dept topics
        let contentBodyHtml = '';

        // 1. Render General Topics on this page (if any)
        if (gen.length > 0) {
            const genTitle = isFirst 
                ? `SECTION A: GENERAL &amp; MANDATORY OJT CURRICULUM (${generalTopics.length} MODULES)`
                : `SECTION A: GENERAL &amp; MANDATORY OJT CURRICULUM (CONTINUATION &bull; ROWS ${genStart + 1} - ${genStart + gen.length})`;

            contentBodyHtml += `
                <div class="d-flex justify-content-between align-items-center mb-1 ${!isFirst ? 'mt-1' : ''}">
                    <h6 class="font-weight-extrabold text-dark mb-0 d-flex align-items-center" style="font-size: 9.5px; letter-spacing: 0.2px;">
                        <i class="bi bi-shield-check text-primary mr-1" style="font-size: 11px;"></i>
                        ${genTitle}
                    </h6>
                    <span class="badge badge-light border text-muted font-weight-bold" style="font-size: 8px; padding: 1px 4px;">COMPANY-WIDE CORE REQUIREMENT</span>
                </div>
                <div class="table-responsive ${dept.length > 0 ? 'mb-2' : 'flex-grow-1'}" style="overflow: visible;">
                    <table class="report-table employee-ojt-table">
                        ${theadHtml}
                        <tbody>${buildTopicRows(gen, genStart)}</tbody>
                    </table>
                </div>
            `;
        }

        // 2. Render Departmental Topics on this page (if any)
        if (dept.length > 0) {
            const deptTitle = (deptStart === 0)
                ? `SECTION B: DEPARTMENTAL &amp; TECHNICAL OJT CURRICULUM (${deptTopics.length} MODULES)`
                : `SECTION B: DEPARTMENTAL &amp; TECHNICAL OJT CURRICULUM (CONTINUATION &bull; ROWS ${deptStart + 1} - ${deptStart + dept.length})`;

            contentBodyHtml += `
                <div class="d-flex justify-content-between align-items-center mb-1 ${gen.length > 0 ? 'mt-1.5' : 'mt-1'}">
                    <h6 class="font-weight-extrabold text-dark mb-0 d-flex align-items-center" style="font-size: 9.5px; letter-spacing: 0.2px;">
                        <i class="bi bi-cpu text-info mr-1" style="font-size: 11px;"></i>
                        ${deptTitle}
                    </h6>
                    <span class="badge badge-light border text-dark font-weight-bold font-monospace" style="font-size: 8px; padding: 1px 4px;">${emp.Dept} &bull; GRADE: ${emp.Grade}</span>
                </div>
                <div class="table-responsive flex-grow-1" style="overflow: visible;">
                    <table class="report-table employee-ojt-table">
                        ${theadHtml}
                        <tbody>${buildTopicRows(dept, deptStart)}</tbody>
                    </table>
                </div>
            `;
        } else if (isLast && deptTopics.length === 0) {
            // Empty Section B notice on final page if employee has no departmental topics
            contentBodyHtml += `
                <div class="d-flex justify-content-between align-items-center mt-2 mb-1">
                    <h6 class="font-weight-extrabold text-dark mb-0 d-flex align-items-center" style="font-size: 9.5px; letter-spacing: 0.2px;">
                        <i class="bi bi-cpu text-info mr-1" style="font-size: 11px;"></i>
                        SECTION B: DEPARTMENTAL &amp; TECHNICAL OJT CURRICULUM (0 MODULES)
                    </h6>
                    <span class="badge badge-light border text-dark font-weight-bold font-monospace" style="font-size: 8px; padding: 1px 4px;">${emp.Dept} &bull; GRADE: ${emp.Grade}</span>
                </div>
                <div class="text-muted small py-1 font-weight-bold" style="font-size: 9px;">No departmental topics assigned for this position/grade.</div>
            `;
        }

        const pageSignoff = isLast ? signoffHtml : '';

        return `
            <div class="a4-document-page ${isLand ? 'landscape-mode' : ''}" data-page="${pageNum}">
                <div class="a4-page-content">
                    ${headerHtml}
                    ${contentBodyHtml}
                    ${pageSignoff}
                </div>

                <!-- Running Page Footer -->
                <div class="a4-page-footer">
                    <div>${formCode} &bull; OFFICIAL RECORD</div>
                    <div>STRICTLY CONFIDENTIAL &bull; AIN MEDICARE</div>
                    <div>PAGE ${pageNum} OF ${totalPages}</div>
                </div>
            </div>
        `;
    };

    const topics = [...generalTopics, ...deptTopics];
    const renderTopics = (chunk, index, isLast, offset, totalPages) => {
        const generalCount = Math.max(0, generalTopics.length - offset);
        const deptStart = Math.max(0, offset - generalTopics.length);
        return renderPage(chunk.slice(0, generalCount), chunk.slice(generalCount), index, isLast,
            totalPages, offset, deptStart);
    };

    const pages = fitHgr1Pages(topics,
        (chunk, index, isLast, offset) => renderTopics(chunk, index, isLast, offset, topics.length),
        isLand ? 8 : 14, isLand ? 14 : 22);
    const totalPages = pages.length;
    return showHgr1ReportPages(totalPages, () => {
        let offset = 0;
        return pages.map((chunk, index) => {
            const page = renderTopics(chunk, index, index === totalPages - 1, offset, totalPages);
            offset += chunk.length;
            return page;
        });
    }, { isLandscape: isLand, paperLabel: isLand ? 'A4 LANDSCAPE' : 'A4 PORTRAIT', confirmLargeReport });
}

// ============================================================
// DEDICATED MANPOWER vs GENERAL CORE MATRIX MULTI-PAGE GENERATOR (REPORT 6)
// Slices up to 9 topics across A4 landscape pages
// Standard 1.5 cm margins on all 4 corners
// ============================================================
function renderManpowerMatrixMultiPage(data, confirmLargeReport) {
    const currentDateStr = @json(now()->format(config('app.display_date_format') . ' H:i'));
    const currentUserStr = '{{ auth()->user()->EmpNo }} - {{ auth()->user()->EmpName }}';
    const formCode = 'FORM: HGR1-06';
    const reportTitle = 'MANPOWER vs GENERAL CORE TRAINING MATRIX';
    const deptLabel = data.dept_label || data.department || 'ALL DEPARTMENTS';
    const stats = data.stats || {};
    const allEmployees = data.rows || [];
    const coreTopics = data.core_topics || [];
    const totalStaff = allEmployees.length;
    const totalTopics = coreTopics.length;

    // 2. Horizontal Slicing: If topics <= 9, show all on single sheet; else slice into max 7 topics per part
    const TOPICS_PER_PAGE = (totalTopics <= 9) ? totalTopics : 7;
    let topicChunks = [];
    for (let i = 0; i < totalTopics; i += TOPICS_PER_PAGE) {
        topicChunks.push(coreTopics.slice(i, i + TOPICS_PER_PAGE));
    }
    if (topicChunks.length === 0) topicChunks.push([]);

    const totalParts = topicChunks.length;

    const signoffHtml = `
        <div class="a4-signoff-box" style="margin-top: 8px; padding-top: 5px;">
            <div class="row">
                <div class="col-6">
                    <div style="font-size: 8px; font-weight: 800; color: #000000; text-transform: uppercase;">Verified By Supervisor / Evaluator:</div>
                    <div class="a4-sig-line" style="height: 24px;"></div>
                    <div class="small font-weight-bold mt-0.5 text-dark" style="font-size: 8px;">Signature &amp; Date</div>
                </div>
                <div class="col-6 text-right">
                    <div style="font-size: 8px; font-weight: 800; color: #000000; text-transform: uppercase;">Approved By Training Dept (TnD):</div>
                    <div class="a4-sig-line ml-auto" style="height: 24px;"></div>
                    <div class="small font-weight-bold mt-0.5 text-dark" style="font-size: 8px;">Head of TnD Signature &amp; Date</div>
                </div>
            </div>
            <div class="text-center text-muted small mt-1" style="font-size: 7.5px; letter-spacing: 0.2px;">
                This document is a certified computer-generated record in accordance with GAMP 5 and 21 CFR Part 11 requirements.
            </div>
        </div>
    `;

    const parts = topicChunks.map((tChunk, partIdx) => {
        const partNum = partIdx + 1;
        const startTopicIdx = partIdx * TOPICS_PER_PAGE + 1;
        const endTopicIdx = Math.min((partIdx + 1) * TOPICS_PER_PAGE, totalTopics);
        const partLabel = (totalParts > 1) 
            ? `PART ${partNum} OF ${totalParts} (TOPICS ${startTopicIdx} - ${endTopicIdx} OF ${totalTopics})`
            : `ALL ${totalTopics} GENERAL CORE MODULES`;

        return (rChunk, { index: rIdx, isLast: isLastPageOfPart, pageNumber: pageNumInDoc, totalPages: totalPhysicalPages, offset: staffStartIdx }) => {
            const isFirstPageOfPart = rIdx === 0;

            // Table Header for this topic chunk
            let theadHtml = `
                <thead>
                    <tr>
                        <th style="width: 28px;" class="text-center">#</th>
                        <th style="width: 210px;">EMPLOYEE NAME / DESIGNATION / GRADE</th>
                        <th style="width: 70px;" class="text-center">COMPLIANCE</th>
            `;
            tChunk.forEach(m => {
                theadHtml += `
                    <th style="font-size: 8px; vertical-align: top; padding: 3px 4px; text-align: center;">
                        <div class="font-mono text-primary font-weight-extrabold" style="font-size: 8.5px;">${m.topic_no}</div>
                        <div style="line-height: 1.15; font-weight: 800; color: #000000 !important; font-size: 8px; margin-top: 1px;" title="${m.title}">${m.title}</div>
                        <span class="badge badge-light border text-muted mt-0.5" style="font-size: 7px; padding: 0 3px;">${m.sop_no}</span>
                    </th>
                `;
            });
            theadHtml += `
                    </tr>
                </thead>
            `;

            // Table Body for this staff chunk
            let tbodyHtml = '';
            if (rChunk.length === 0) {
                tbodyHtml = `<tr><td colspan="${tChunk.length + 3}" class="text-center py-4 text-muted font-weight-bold">No employee records found matching criteria.</td></tr>`;
            } else {
                rChunk.forEach((r, idx) => {
                    let pctClass = 'text-muted';
                    if (r.compliance_pct >= 100) pctClass = 'text-success';
                    else if (r.compliance_pct >= 50) pctClass = 'text-primary';
                    else if (r.compliance_pct > 0) pctClass = 'text-warning text-dark';

                    tbodyHtml += `
                        <tr>
                            <td class="text-center font-weight-bold text-muted" style="width: 28px; font-size: 9px;">${staffStartIdx + idx + 1}</td>
                            <td style="padding: 2.5px 6px; vertical-align: middle;">
                                <div>
                                    <span class="font-mono font-weight-extrabold text-primary" style="font-size: 10px;">${r.EmpNo}</span>
                                    &bull; <strong style="color: #000000; font-size: 9.5px;">${r.EmpName}</strong>
                                </div>
                                <div class="text-muted" style="font-size: 8px; line-height: 1.1;">
                                    ${r.Dept} &bull; ${r.Post} &bull; <span class="badge badge-light border text-dark font-monospace" style="font-size: 7.5px; padding: 0 3px;">${r.Grade}</span>
                                </div>
                            </td>
                            <td class="text-center" style="padding: 2px 4px; vertical-align: middle;">
                                <div class="font-weight-extrabold ${pctClass}" style="font-size: 10px; line-height: 1;">${r.compliance_pct}%</div>
                                <div class="text-muted font-mono" style="font-size: 7.5px; margin-top: 1px;">${r.completed_count}/${stats.total_core_topics}</div>
                            </td>
                    `;

                    tChunk.forEach(m => {
                        let cell = r.cells[m.topic_no] || { status: 'PENDING', label: 'PENDING', date: '-' };
                        if (cell.status === 'QUALIFIED') {
                            tbodyHtml += `
                                <td class="text-center" style="padding: 2px 3px; vertical-align: middle; background-color: #f0fdf4;">
                                    <span class="badge badge-success px-1 py-0.5 font-weight-bold" style="font-size: 7.5px;">QUALIFIED</span>
                                    <div class="text-dark font-weight-bold mt-0.5 font-monospace" style="font-size: 7.5px;">${cell.date_display ?? '-'}</div>
                                </td>
                            `;
                        } else if (cell.status === 'LAPSED') {
                            tbodyHtml += `
                                <td class="text-center" style="background-color: #fff1f2; padding: 2px 3px; vertical-align: middle;">
                                    <span class="badge badge-danger px-1 py-0.5 font-weight-bold" style="font-size: 7.5px;">LAPSED</span>
                                    <div class="text-danger font-weight-bold mt-0.5 font-monospace" style="font-size: 7.5px;">${cell.date_display ?? '-'}</div>
                                </td>
                            `;
                        } else {
                            tbodyHtml += `
                                <td class="text-center" style="padding: 2px 3px; vertical-align: middle;">
                                    <span class="badge badge-light border text-muted" style="font-size: 7.5px;">PENDING</span>
                                </td>
                            `;
                        }
                    });

                    tbodyHtml += '</tr>';
                });
            }

            // Page Header
            let pageHeaderHtml = '';
            if (isFirstPageOfPart) {
                const metaScope = `Scope: ${deptLabel} &bull; Headcount: ${stats.total_manpower} Active Staff &bull; Core Modules: ${stats.total_core_topics} &bull; Avg Compliance: ${stats.average_compliance}`;
                pageHeaderHtml = `
                    <!-- Official Letterhead Header (Page 1) -->
                    <div class="a4-header-box">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="d-flex align-items-center" style="gap: 14px;">
                                <img src="{{ asset('ain_logo.png') }}" class="a4-logo" alt="Ain Medicare Logo">
                                <div>
                                    <div class="a4-company-name">AIN MEDICARE SDN. BHD.</div>
                                    <div class="a4-dept-title">Training &amp; Development Department</div>
                                    <div class="a4-doc-title">${reportTitle}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="badge badge-dark px-2.5 py-1 font-monospace" style="font-size: 11px; background: #0f172a; color: #fff;">${formCode}</div>
                                <div class="text-muted font-weight-bold small mt-1" style="font-size: 9px; letter-spacing: 0.3px;">GAMP 5 VALIDATED SYSTEM</div>
                            </div>
                        </div>
                        <div class="a4-meta-bar">
                            <div><strong>GENERATED ON:</strong> ${currentDateStr}</div>
                            <div><strong>GENERATED BY:</strong> ${currentUserStr}</div>
                            <div><strong>SCOPE:</strong> ${metaScope}</div>
                        </div>
                    </div>

                    <div class="report-summary">
                        <span><strong>Active Manpower:</strong> ${stats.total_manpower}</span>
                        <span><strong>Core Modules Tracked:</strong> ${stats.total_core_topics}</span>
                        <span><strong>Average Core Compliance:</strong> ${stats.average_compliance}</span>
                        <span><strong>100% Certified Staff:</strong> ${stats.fully_compliant_count}</span>
                    </div>

                    <!-- Subheader Banner -->
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="font-weight-extrabold text-dark mb-0 d-flex align-items-center" style="font-size: 9.5px; letter-spacing: 0.2px;">
                            <i class="bi bi-diagram-3-fill text-primary mr-1" style="font-size: 11px;"></i>
                            DEPARTMENT CORE OJT MATRIX &bull; ${partLabel}
                        </h6>
                        <span class="badge badge-light border text-dark font-weight-bold font-monospace" style="font-size: 8px; padding: 1px 4px;">DEPARTMENT: ${deptLabel}</span>
                    </div>
                `;
            } else {
                pageHeaderHtml = `
                    <!-- Continuation Header -->
                    <div class="a4-continuation-header">
                        <div>
                            <div class="a4-cont-title">AIN MEDICARE SDN. BHD. &bull; ${reportTitle} <span class="text-muted font-weight-bold">(CONTINUATION)</span></div>
                            <div class="a4-cont-meta"><strong>DEPT:</strong> ${deptLabel} &bull; ${partLabel} &bull; <strong>ROWS ${staffStartIdx + 1} - ${staffStartIdx + rChunk.length} OF ${totalStaff}</strong></div>
                        </div>
                        <div class="badge badge-secondary font-monospace px-2 py-1" style="font-size: 10px;">PAGE ${pageNumInDoc} OF ${totalPhysicalPages}</div>
                    </div>
                `;
            }

            const pageSignoff = (isLastPageOfPart && partNum === totalParts) ? signoffHtml : '';

            return `
                <div class="a4-document-page landscape-mode" data-page="${pageNumInDoc}">
                    <div class="a4-page-content">
                        ${pageHeaderHtml}
                        <div class="table-responsive flex-grow-1" style="overflow: visible;">
                            <table class="report-table">
                                ${theadHtml}
                                <tbody>${tbodyHtml}</tbody>
                            </table>
                        </div>
                        ${pageSignoff}
                    </div>

                    <!-- Running Page Footer -->
                    <div class="a4-page-footer">
                        <div>${formCode} &bull; OFFICIAL RECORD</div>
                        <div>STRICTLY CONFIDENTIAL &bull; AIN MEDICARE</div>
                        <div>PAGE ${pageNumInDoc} OF ${totalPhysicalPages}</div>
                    </div>
                </div>
            `;
        };
    });

    const pages = planHgr1MatrixPages(allEmployees, parts, 10, 14);
    return showHgr1ReportPages(pages.totalPages, pages.renderPages, {
        isLandscape: true, paperLabel: 'A4 LANDSCAPE', confirmLargeReport
    });
}

// ============================================================
// REPORTS 9, 10, 11: ON-JOB TRAINING (OJT) TOPICS CATALOG RENDERER
// ============================================================
function renderOjtTopicsCatalogMultiPage(data, type, confirmLargeReport) {
    // Respect the current report orientation and user toggle.
    const isLand = Boolean(window.isCurrentLandscape);

    let formCode = 'FORM: HGR1-09';
    let reportTitle = 'ON-JOB TRAINING (OJT) TOPICS CATALOG BY DIVISION';
    if (type === 'ojt_topics_dept') {
        formCode = 'FORM: HGR1-10';
        reportTitle = 'ON-JOB TRAINING (OJT) TOPICS CATALOG BY DEPARTMENT';
    } else if (type === 'ojt_topics_sect') {
        formCode = 'FORM: HGR1-11';
        reportTitle = 'ON-JOB TRAINING (OJT) TOPICS CATALOG BY SECTION';
    }

    const metaScope = `${data.scope_label || 'ALL'} &bull; Total ${data.kpis ? data.kpis.total_topics : 0} Curriculum Topics Registered`;

    const kpiHtml = `
        <div class="report-summary">
            <span><strong>Total Topics:</strong> ${data.kpis ? data.kpis.total_topics : 0}</span>
            <span><strong>Newcomer Induction:</strong> ${data.kpis ? data.kpis.newcomer_count : 0}</span>
            <span><strong>Observation / Practical:</strong> ${data.kpis ? data.kpis.observation_count : 0}</span>
            <span><strong>Written Test / Quiz:</strong> ${data.kpis ? data.kpis.quiz_count : 0}</span>
        </div>
    `;

    const tableThead = `
        <tr>
            <th style="width: 25px;" class="text-center">#</th>
            <th style="width: 125px;">Topic Code</th>
            <th>Topic Title / Description</th>
            <th style="width: 85px;">Scope</th>
            <th style="width: 90px;">Frequency</th>
            <th style="width: 95px;">Evaluation</th>
            <th style="width: 70px;" class="text-center">Grades</th>
            <th style="width: 215px;">SOP / Trainer</th>
        </tr>
    `;

    let rowList = [];
    if (!data.topics || data.topics.length === 0) {
        rowList.push(`
            <tr>
                <td colspan="8" class="text-center py-4 text-muted">
                    <i class="bi bi-inbox mb-1 d-block" style="font-size: 1.5rem; opacity: 0.4;"></i>
                    No OJT curriculum topics found matching the selected scope criteria.
                </td>
            </tr>
        `);
    } else {
        data.topics.forEach((t, idx) => {
            let freqBadgesHtml = (t.frequency_badges || []).map(f => {
                let cls = f === 'NEWCOMER' ? 'badge-success' : (f === 'ANNUAL' ? 'badge-info' : 'badge-light border text-dark');
                return `<span class="badge ${cls} mr-0.5" style="font-size: 8px;">${f}</span>`;
            }).join(' ');

            let topicNoVal = t.raw_topic_no || t.topic_no || '-';
            let ojtCodeVal = t.ojt_code || '-';

            rowList.push(`
                <tr>
                    <td class="text-center font-weight-bold" style="vertical-align: middle;">${idx + 1}</td>
                    <td class="font-monospace" style="vertical-align: middle; white-space: nowrap;">
                        <div style="color: #dc2626; font-weight: 800; font-size: 10px; line-height: 1.2;">${topicNoVal}</div>
                        <div style="color: #004085; font-weight: 800; font-size: 8.5px; line-height: 1.2; margin-top: 2px;">${ojtCodeVal}</div>
                    </td>
                    <td class="font-weight-bold" style="color: #000000 !important; font-size: 9.5px; vertical-align: middle;">${t.topic_title}</td>
                    <td style="font-size: 8.5px; vertical-align: middle;"><span class="badge badge-light border text-dark font-monospace">${t.scope}</span></td>
                    <td style="vertical-align: middle;">${freqBadgesHtml}</td>
                    <td style="font-size: 8.5px; vertical-align: middle;"><span class="badge badge-secondary px-1 py-0.5" style="font-size: 8px;">${t.eval_method_text}</span></td>
                    <td class="text-center font-weight-bold font-monospace" style="font-size: 8.5px; vertical-align: middle;">${t.grades_text}</td>
                    <td style="font-size: 8.5px; vertical-align: middle; line-height: 1.3;">
                        ${t.provider_sop && t.provider_sop !== '-' ? `<div class="font-weight-bold text-dark font-monospace mb-1"><span class="badge badge-light border text-dark px-1 py-0.5 font-weight-bold mr-1" style="font-size: 7.5px;">SOP</span><span class="text-primary font-weight-bold">${t.provider_sop}</span></div>` : ''}
                        <div style="color: #334155;">
                            <span class="font-weight-bold text-dark" style="font-size: 7.5px; text-transform: uppercase;"><i class="bi bi-person-fill mr-0.5 text-secondary"></i>Trainer:</span>
                            <span style="font-size: 8px;">${t.trainer_display}</span>
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    // Adaptive pagination: 7 rows on Page 1 (with Letterhead + KPI box), 10 rows on continuation pages
    // In Portrait: 10 rows on Page 1, 15 rows on continuation pages
    const rowsP1 = isLand ? 7 : 10;
    const rowsCont = isLand ? 10 : 15;

    return window.paginateAndRenderA4({
        title: reportTitle,
        formCode: formCode,
        metaScope: metaScope,
        kpiHtml: kpiHtml,
        tableThead: tableThead,
        rows: rowList,
        rowsFirstPage: rowsP1,
        rowsContPage: rowsCont,
        isLandscape: isLand
    }, confirmLargeReport);
}
</script>
