<script>
// ============================================================
// REPORT OUTPUT ROUTER & INDIVIDUAL / TOPIC / TEE RENDERERS
// ============================================================
function renderReportOutput(type, data, confirmLargeReport = false) {
    if (type === 'emp_history') {
        const emp = data.employee;
        const metaScope = `${emp.EmpNo} - ${emp.EmpName} (${emp.Dept})`;

        const kpiHtml = `
            <div class="report-summary">
                <span><strong>Courses Completed:</strong> ${data.stats.total_courses}</span>
                <span><strong>Compulsory Trainings:</strong> ${data.stats.compulsory_count !== undefined ? data.stats.compulsory_count : (data.stats.gmp_count || 0)}</span>
                <span><strong>OJT Certified:</strong> ${data.stats.ojt_count}</span>
                <span><strong>Evaluated / Certified:</strong> ${data.stats.evaluated_count}</span>
            </div>
        `;

        let rowList = [];
        data.records.forEach((r, idx) => {
            // Category styling
            const catUpper = (r.Category || 'TRAINING').toUpperCase();
            let catClass = 'cat-general';
            if (catUpper.includes('COMPULSORY')) catClass = 'cat-compulsory';
            else if (catUpper.includes('ONLINE') || catUpper.includes('E-LEARNING') || catUpper.includes('AINEDU')) catClass = 'cat-elearning';
            else if (catUpper.includes('OJT')) catClass = 'cat-ojt';
            else if (catUpper.includes('EXT')) catClass = 'cat-external';
            else if (catUpper.includes('GENERAL') || catUpper.includes('INTERNAL')) catClass = 'cat-general';

            // Assessment Sub-Items based on training methods
            let subitemsHtml = '';
            let hasAssessment = false;

            // 1. QUIZ Marks and verdict (if exists)
            const hasQuizScore = Boolean(r.quiz_score && String(r.quiz_score).trim() !== '');
            const hasQuizRemarks = Boolean(r.quiz_remarks && String(r.quiz_remarks).trim() !== '');
            if (hasQuizScore || hasQuizRemarks || r.quiz_title) {
                hasAssessment = true;
                const verdictUpper = (r.quiz_remarks || 'COMPLETED').toUpperCase();
                const isFail = verdictUpper.includes('FAIL');
                const pillClass = isFail ? 'pill-quiz-fail' : 'pill-quiz';
                const icon = isFail ? 'fa-times-circle text-danger' : 'fa-clipboard-check text-success';
                
                let quizText = '';
                if (r.quiz_title && !r.quiz_title.toLowerCase().includes('module assessment')) {
                    quizText += `<span class="quiz-title-text">${r.quiz_title}</span> &bull; `;
                }
                if (hasQuizScore && hasQuizRemarks) {
                    quizText += `<strong class="text-success">${r.quiz_score}</strong> &bull; <strong>${r.quiz_remarks}</strong>`;
                } else if (hasQuizScore) {
                    quizText += `<strong class="text-success">${r.quiz_score}</strong>`;
                } else {
                    quizText += `<strong>${r.quiz_remarks}</strong>`;
                }

                subitemsHtml += `
                    <span class="subitem-pill ${pillClass}">
                        <i class="fas ${icon}"></i>
                        <strong>Quiz:</strong>
                        <span>${quizText}</span>
                    </span>
                `;
            }

            // Strict OJT Identification: MUST have a valid OJT / Topic Number. If no OJT number, it is NOT an OJT!
            const hasOjtNo = Boolean(r.OJTNo && String(r.OJTNo).trim() !== '' && String(r.OJTNo).trim() !== 'N/A' && String(r.OJTNo).trim() !== '-');
            const isOjt = hasOjtNo && ((catUpper.includes('OJT')) || Boolean(r.is_ojt) || (r.training_type_code === 'OJT_CERTIFICATION'));
            const ojtNum = isOjt ? r.OJTNo : null;

            // Category badge text
            let catBadgeText = r.Category;
            if (isOjt && ojtNum) {
                catBadgeText = `OJT &bull; ${ojtNum}`;
            }

            // 2. OJT Observe Compliance (only if actual observation score or non-generic status exists)
            const hasOjtScore = Boolean(r.OJT_Score && String(r.OJT_Score).trim() !== '');
            const rawOjtStatus = r.OJT_Status ? String(r.OJT_Status).trim() : '';
            const hasOjtStatus = Boolean(rawOjtStatus && !['COMPETENT', 'COMPETENCE', 'PASS', 'COMPLETED', '-', 'VERIFIED'].includes(rawOjtStatus.toUpperCase()));
            if (hasOjtScore || hasOjtStatus) {
                hasAssessment = true;
                let observeParts = [];
                if (hasOjtScore) {
                    observeParts.push(`Score: <strong>${r.OJT_Score}</strong>`);
                }
                if (hasOjtStatus) {
                    observeParts.push(`Status: <strong>${rawOjtStatus}</strong>`);
                }

                subitemsHtml += `
                    <span class="subitem-pill pill-ojt">
                        <i class="fas fa-eye text-primary"></i>
                        <strong>OJT Observe:</strong>
                        <span>${observeParts.join(' &bull; ')}</span>
                    </span>
                `;
            }

            // 3. TEE Evaluation (if exists)
            if (r.tee_ref || (r.tee_status && r.tee_status !== 'NO TEE')) {
                hasAssessment = true;
                const teeStatus = (r.tee_status || 'TO EVALUATE').toUpperCase();
                let teeIcon = 'fa-clock text-secondary';
                if (teeStatus.includes('VERIFIED') || teeStatus.includes('EVALUATED') || teeStatus.includes('PASS')) {
                    teeIcon = 'fa-star text-warning';
                } else if (teeStatus.includes('OVERDUE') || teeStatus.includes('FAIL')) {
                    teeIcon = 'fa-exclamation-circle text-danger';
                }

                let teeParts = [];
                if (r.tee_ref) teeParts.push(`REF: <strong>${r.tee_ref}</strong>`);
                if (r.tee_score) teeParts.push(`Score: <strong>${r.tee_score}/10</strong>`);
                teeParts.push(`<strong>${teeStatus}</strong>`);
                if (r.tee_evaluator) teeParts.push(`<em>${r.tee_evaluator}</em>`);

                subitemsHtml += `
                    <span class="subitem-pill pill-tee">
                        <i class="fas ${teeIcon}"></i>
                        <strong>TEE:</strong>
                        <span>${teeParts.join(' &bull; ')}</span>
                    </span>
                `;
            }

            // 4. Attendance / OJT Verification (if no other assessment subitem)
            if (!hasAssessment) {
                subitemsHtml = `
                    <span class="subitem-pill pill-attendance">
                        <i class="fas fa-check-circle text-success"></i>
                        <span>${isOjt ? 'OJT Verified &bull; Competent' : 'Attendance Verified'}</span>
                    </span>
                `;
            }

            // Metadata elements
            let metaParts = [];

            // Display OJT No for genuine OJT modules, or Topic No for other modules
            if (isOjt && ojtNum) {
                metaParts.push(`<span><i class="fas fa-barcode mr-1 text-primary"></i><strong>OJT CODE NO.:</strong> <span class="font-monospace font-weight-bold text-primary">${ojtNum}</span></span>`);
            } else if (r.TopicNo && r.TopicNo !== '-' && r.TopicNo !== 'N/A') {
                metaParts.push(`<span><i class="fas fa-hashtag mr-1 text-secondary"></i><strong>Topic No:</strong> <span class="font-monospace">${r.TopicNo}</span></span>`);
            }

            // SOP Number
            if (r.SOPNo && r.SOPNo !== '-' && r.SOPNo !== 'N/A') {
                metaParts.push(`<span><i class="fas fa-file-alt mr-1 text-secondary"></i><strong>SOP:</strong> <span class="font-monospace font-weight-bold text-dark">${r.SOPNo}</span></span>`);
            }

            if (r.delivery_mode) {
                const isOnline = r.delivery_mode.includes('Online');
                const icon = isOnline ? 'fa-laptop-code' : 'fa-users';
                const colorClass = isOnline ? 'text-primary' : 'text-success';
                metaParts.push(`<span><i class="fas ${icon} mr-1 ${colorClass}"></i><strong>Mode:</strong> ${r.delivery_mode}</span>`);
            }
            if (r.Trainer && r.Trainer !== '-' && !r.Trainer.toUpperCase().includes('AINEDU')) {
                metaParts.push(`<span><i class="fas fa-chalkboard-teacher mr-1 text-secondary"></i><strong>Trainer:</strong> ${r.Trainer}</span>`);
            }
            if (r.Venue && r.Venue !== '-' && !r.Venue.toUpperCase().includes('AINEDU') && !r.Venue.toUpperCase().includes('ONLINE')) {
                metaParts.push(`<span><i class="fas fa-map-marker-alt mr-1 text-secondary"></i><strong>Venue:</strong> ${r.Venue}</span>`);
            }
            if (r.Status) {
                metaParts.push(`<span><i class="fas fa-info-circle mr-1 text-secondary"></i><strong>Status:</strong> ${r.Status}</span>`);
            }
            const metaRowHtml = metaParts.length > 0 
                ? `<div class="transcript-meta-row">${metaParts.join('<span class="meta-sep">&bull;</span>')}</div>`
                : '';

            rowList.push(`
                <div class="transcript-card-item">
                    <div class="transcript-index-col">
                        <span class="transcript-index">${idx + 1}</span>
                    </div>
                    <div class="transcript-content-col">
                        <div class="transcript-header-row">
                            <div class="transcript-title"><strong>${r.Title}</strong></div>
                            <div class="transcript-right-header">
                                <span class="transcript-date">${r.TDateDisplay ?? '-'}</span>
                                <span class="transcript-cat-badge ${catClass}">${catBadgeText}</span>
                            </div>
                        </div>
                        ${metaRowHtml}
                        <div class="transcript-subitems-row">
                            <span class="subitem-lead"><i class="fas fa-tasks text-primary mr-0.5"></i> Assessment:</span>
                            ${subitemsHtml}
                        </div>
                    </div>
                </div>
            `);
        });

        // Dynamic pagination adapting to Portrait (29.7cm height) vs Landscape (21.0cm height)
        const isLand = Boolean(window.isCurrentLandscape);
        const rowsFirst = isLand ? 5 : 10;
        const rowsCont = isLand ? 7 : 12;

        return window.paginateAndRenderA4({
            title: 'EMPLOYEE TRAINING HISTORY TRANSCRIPT',
            formCode: 'FORM: HGR1-01',
            metaScope: metaScope,
            kpiHtml: kpiHtml,
            rows: rowList,
            rowsFirstPage: rowsFirst,
            rowsContPage: rowsCont,
            isLandscape: isLand,
            isCardLayout: true
        }, confirmLargeReport);

    } else if (type === 'by_topic') {
        const metaScope = `Topic: ${data.stats.topic_title} (${data.stats.total_participants} Attendees)`;

        const kpiHtml = `
            <div class="report-summary">
                <span><strong>Total Attendees:</strong> ${data.stats.total_participants}</span>
                <span><strong>Departments Covered:</strong> ${data.stats.distinct_depts}</span>
                <span><strong>Latest Session Date:</strong> ${data.stats.latest_date_display ?? '-'}</span>
            </div>
        `;

        const tableThead = `
            <tr>
                <th style="width: 35px;" class="text-center">#</th>
                <th style="width: 85px;">Staff No</th>
                <th>Participant Name</th>
                <th>Dept / Section</th>
                <th>Designation</th>
                <th style="width: 95px;">Training Date</th>
                <th style="width: 80px;" class="text-center">Status</th>
            </tr>
        `;

        let rowList = [];
        data.participants.forEach((p, idx) => {
            rowList.push(`
                <tr>
                    <td class="text-center font-weight-bold">${idx + 1}</td>
                    <td class="font-weight-bold text-primary font-monospace">${p.EmpNo}</td>
                    <td class="font-weight-bold" style="color: #000000 !important;">${p.EmpName}</td>
                    <td>${p.Dept} / ${p.Sec}</td>
                    <td>${p.Post}</td>
                    <td class="text-nowrap">${p.TDateDisplay ?? '-'}</td>
                    <td class="text-center"><span class="badge badge-success px-2 py-0.5" style="font-size: 9.5px;">${p.Status}</span></td>
                </tr>
            `);
        });

        const isLand2 = Boolean(window.isCurrentLandscape);
        return window.paginateAndRenderA4({
            title: 'TRAINING PARTICIPANT ATTENDANCE REGISTER',
            formCode: 'FORM: HGR1-02',
            metaScope: metaScope,
            kpiHtml: kpiHtml,
            tableThead: tableThead,
            rows: rowList,
            rowsFirstPage: isLand2 ? 10 : 20,
            rowsContPage: isLand2 ? 14 : 28,
            isLandscape: isLand2
        }, confirmLargeReport);

    } else if (type === 'by_date') {
        const metaScope = `Date Range: ${data.stats.date_from_display ?? '-'} to ${data.stats.date_to_display ?? '-'}`;

        const kpiHtml = `
            <div class="report-summary">
                <span><strong>Total Sessions:</strong> ${data.stats.total_sessions}</span>
                <span><strong>Total Attendees:</strong> ${data.stats.total_attendees}</span>
                <span><strong>Category Filter:</strong> ${data.stats.category_filter}</span>
            </div>
        `;

        const tableThead = `
            <tr>
                <th style="width: 35px;" class="text-center">#</th>
                <th style="width: 95px;">Session Date</th>
                <th>Course / Topic Title</th>
                <th style="width: 110px;">Category</th>
                <th style="width: 140px;">Trainer</th>
                <th style="width: 120px;">Venue</th>
                <th style="width: 80px;" class="text-center">Attendees</th>
            </tr>
        `;

        let rowList = [];
        data.sessions.forEach((s, idx) => {
            rowList.push(`
                <tr>
                    <td class="text-center font-weight-bold">${idx + 1}</td>
                    <td class="font-weight-bold text-nowrap">${s.TDateDisplay ?? '-'}</td>
                    <td class="font-weight-bold training-title" style="color: #000000 !important; font-weight: 800 !important;">${s.Title}</td>
                    <td><span class="badge badge-light border text-dark" style="font-size: 9.5px;">${s.Category}</span></td>
                    <td>${s.Trainer}</td>
                    <td>${s.Venue}</td>
                    <td class="text-center font-weight-bold text-primary font-monospace">${s.attendees}</td>
                </tr>
            `);
        });

        const isLand3 = Boolean(window.isCurrentLandscape);
        return window.paginateAndRenderA4({
            title: 'PERIODIC TRAINING ACTIVITY REGISTER',
            formCode: 'FORM: HGR1-03',
            metaScope: metaScope,
            kpiHtml: kpiHtml,
            tableThead: tableThead,
            rows: rowList,
            rowsFirstPage: isLand3 ? 9 : 18,
            rowsContPage: isLand3 ? 13 : 26,
            isLandscape: isLand3
        }, confirmLargeReport);

    } else if (type === 'ojt_matrix') {
        return renderOjtMatrixMultiPage(data, confirmLargeReport);

    } else if (type === 'transfer_gap') {
        const emp = data.employee;
        const metaScope = `Transfer: ${emp.EmpNo} (${emp.CurrentDept}) ➔ Target: ${emp.TargetDept}`;

        const kpiHtml = `
            <div class="report-summary">
                <span><strong>Readiness Score:</strong> ${data.stats.readiness_percentage}</span>
                <span><strong>Mandatory OJTs:</strong> ${data.stats.required_topics}</span>
                <span><strong>Qualified:</strong> ${data.stats.qualified_topics}</span>
                <span><strong>Actionable Gaps:</strong> ${data.stats.gap_count}</span>
            </div>
        `;

        const qualifiedRows = data.qualified.map((q, i) => `
                <tr>
                    <td class="text-center font-weight-bold">${i + 1}</td>
                    <td class="font-weight-bold" style="color: #000000 !important;">${q.topic}</td>
                    <td class="text-center"><span class="badge badge-success px-2 py-0.5" style="font-size: 9.5px;">CERTIFIED</span></td>
                    <td>Certified on ${q.date_completed_display ?? '-'}</td>
                </tr>
            `);
        const gapRows = data.gaps.map((g, i) => `
                <tr style="background-color: #fff1f2;">
                    <td class="text-center font-weight-bold text-danger">${i + 1}</td>
                    <td class="font-weight-bold text-danger">${g.topic}</td>
                    <td class="text-center"><span class="badge badge-danger px-2 py-0.5" style="font-size: 9.5px;">TRAINING GAP</span></td>
                    <td class="font-weight-bold text-dark">${g.action}</td>
                </tr>
            `);

        const renderBody = (chunk, offset, isLast) => {
            const gapsRemaining = Math.max(0, gapRows.length - offset);
            const pageGaps = chunk.slice(0, gapsRemaining);
            const pageQualifications = chunk.slice(gapsRemaining);
            let html = '';
            if (pageGaps.length || (offset === 0 && !gapRows.length)) {
                html += `
                    <h6 class="font-weight-extrabold text-danger mb-2 d-flex align-items-center" style="font-size: 11px;">
                        <i class="bi bi-exclamation-octagon-fill mr-1.5"></i> ACTIONABLE TRAINING GAPS FOR TRANSFER TO ${emp.TargetDept}
                    </h6>
                    <div class="table-responsive mb-3" style="overflow: visible;">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th style="width: 35px;" class="text-center">#</th>
                                    <th>Required OJT Topic</th>
                                    <th style="width: 120px;" class="text-center">Status</th>
                                    <th>Recommended Action</th>
                                </tr>
                            </thead>
                            <tbody>${pageGaps.length ? pageGaps.join('') : '<tr><td colspan="4" class="text-center py-3 text-success font-weight-bold">Zero gaps! Staff is 100% qualified for transfer.</td></tr>'}</tbody>
                        </table>
                    </div>
                        `;
            }
            if (pageQualifications.length || (isLast && !qualifiedRows.length)) {
                html += `
                    <h6 class="font-weight-extrabold text-success mb-2 d-flex align-items-center" style="font-size: 11px;">
                        <i class="bi bi-check-circle-fill mr-1.5"></i> TRANSFERRED QUALIFICATIONS (ALREADY COMPLETED)
                    </h6>
                    <div class="table-responsive mb-2" style="overflow: visible;">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th style="width: 35px;" class="text-center">#</th>
                                    <th>Certified OJT Topic</th>
                                    <th style="width: 120px;" class="text-center">Status</th>
                                    <th>Completion Record</th>
                                </tr>
                            </thead>
                            <tbody>${pageQualifications.length ? pageQualifications.join('') : '<tr><td colspan="4" class="text-center py-3 text-muted">No matching qualifications found.</td></tr>'}</tbody>
                        </table>
                    </div>
                        `;
            }
            return html;
        };

        return window.paginateAndRenderA4({
            title: 'STAFF INTERNAL TRANSFER COMPETENCY GAP REPORT',
            formCode: 'FORM: HGR1-07',
            metaScope: metaScope,
            kpiHtml: kpiHtml,
            rows: [...gapRows, ...qualifiedRows],
            renderBody,
            isLandscape: false
        }, confirmLargeReport);

    } else if (type === 'emp_ojt_matrix') {
        return renderEmpOjtMatrixMultiPage(data, confirmLargeReport);

    } else if (type === 'manpower_matrix') {
        return renderManpowerMatrixMultiPage(data, confirmLargeReport);

    } else if (type === 'tee_records') {
        let staffFilterText = '';
        let selectedEmp = $('#selected-empno').val() || $('#input-emp-search').val().trim();
        if (selectedEmp) {
            let chipName = $('#chip-empname').text().trim();
            staffFilterText = chipName ? ` &bull; Staff: ${selectedEmp} (${chipName})` : ` &bull; Staff: ${selectedEmp}`;
        }
        const metaScope = `TEE Register${staffFilterText} &bull; Total ${data.total} Evaluations Recorded`;

        const tableThead = `
            <tr>
                <th style="width: 30px;" class="text-center">#</th>
                <th style="width: 90px;">Ref No</th>
                <th style="width: 70px;">Staff No</th>
                <th>Trainee Name</th>
                <th style="width: 90px;">Department</th>
                <th>Training Topic</th>
                <th style="width: 110px;">Method</th>
                <th style="width: 60px;" class="text-center">Score</th>
                <th>Evaluator</th>
                <th style="width: 95px;" class="text-center">Status</th>
                <th style="width: 75px;" class="text-right">Action</th>
            </tr>
        `;

        let rowList = [];
        if (!data.records || data.records.length === 0) {
            rowList.push(`
                <tr>
                    <td colspan="11" class="text-center py-4 text-muted">
                        <i class="bi bi-inbox mb-1 d-block" style="font-size: 1.5rem; opacity: 0.4;"></i>
                        No TEE evaluation records found matching the specified criteria.
                    </td>
                </tr>
            `);
        } else {
            data.records.forEach((r, idx) => {
                let badgeClass = 'badge-success';
                let statusUpper = (r.status || '').toUpperCase();
                if (statusUpper.includes('OVERDUE') || statusUpper.includes('FAIL')) {
                    badgeClass = 'badge-danger';
                } else if (statusUpper.includes('TO EVALUATE') || statusUpper.includes('PENDING')) {
                    badgeClass = 'badge-warning text-dark';
                }

                rowList.push(`
                    <tr>
                        <td class="text-center font-weight-bold">${idx + 1}</td>
                        <td class="font-weight-bold font-monospace text-primary" style="font-size: 10px;">${r.refnum}</td>
                        <td class="font-weight-bold font-monospace">${r.empno}</td>
                        <td class="font-weight-bold" style="color: #000000 !important;">${r.trainee_name}</td>
                        <td>${r.trainee_dept}</td>
                        <td class="font-weight-bold training-title" style="color: #000000 !important; font-weight: 800 !important;">${r.topic}</td>
                        <td style="font-size: 9.5px;"><span class="badge badge-light border text-dark">${r.method}</span></td>
                        <td class="text-center font-weight-bold ${r.score !== '-' ? 'text-primary' : 'text-muted'}" style="font-size: 10px;">${r.score}</td>
                        <td style="font-size: 9.5px;">${r.evaluator_name}</td>
                        <td class="text-center"><span class="badge ${badgeClass} px-2 py-0.5" style="font-size: 9px;">${r.status}</span></td>
                        <td class="text-right">
                            <a href="${r.print_url}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 font-weight-bold" style="font-size: 9.5px;">
                                <i class="bi bi-printer"></i> FORM
                            </a>
                        </td>
                    </tr>
                `);
            });
        }

        const isLand8 = Boolean(window.isCurrentLandscape);
        return window.paginateAndRenderA4({
            title: 'TRAINING EFFECTIVENESS EVALUATION (TEE) REGISTER',
            formCode: 'FORM: HGR1-08',
            metaScope: metaScope,
            tableThead: tableThead,
            rows: rowList,
            rowsFirstPage: isLand8 ? 10 : 16,
            rowsContPage: isLand8 ? 14 : 22,
            isLandscape: isLand8
        }, confirmLargeReport);
    } else if (['ojt_topics_division', 'ojt_topics_dept', 'ojt_topics_sect'].includes(type)) {
        return renderOjtTopicsCatalogMultiPage(data, type, confirmLargeReport);
    }
}
</script>
