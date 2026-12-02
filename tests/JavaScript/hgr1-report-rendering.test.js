import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const scriptsDir = path.resolve(__dirname, '..', '..', 'resources', 'views', 'evaluations', 'reports', 'partials', 'scripts');

function createReportPage(hierarchy = {}) {
    const elements = new Map();
    const documentHandlers = {};
    const document = {
        getElementById: () => null,
        createElement: () => ({ value: '', textContent: '', selected: false })
    };

    function $(selector) {
        if (selector === document) {
            return {
                ready: callback => callback(),
                on(event, selector, handler) { documentHandlers[`${event}:${selector}`] = handler; return this; },
                click() { return this; }
            };
        }
        if (typeof selector === 'object') return selector;
        if (!elements.has(selector)) {
            const element = {
                length: 1,
                content: '',
                value: '',
                attributes: {},
                handlers: {},
                options: [],
                removedClasses: [],
                addedClasses: [],
                empty() { this.content = ''; this.options = []; this.value = ''; return this; },
                html(value) { if (value === undefined) return this.content; this.content = value; return this; },
                text(value) { if (value === undefined) return this.content; this.content = value; return this; },
                val(value) { if (value === undefined) return this.value; this.value = value; return this; },
                append(value) {
                    if (typeof value === 'object') {
                        this.options.push(value);
                        if (value.selected) this.value = value.value;
                    } else {
                        this.content += value;
                    }
                    return this;
                },
                addClass(value) { this.addedClasses.push(value); return this; },
                removeClass(value) { this.removedClasses.push(value); return this; },
                toggleClass(name, enabled) { this[name] = enabled; return this; },
                toggle(visible) { this.visible = visible; return this; },
                show() { this.visible = true; return this; },
                hide() { this.visible = false; return this; },
                fadeIn() { this.visible = true; return this; },
                attr(name, value) { if (value === undefined) return this.attributes[name]; this.attributes[name] = value; return this; },
                css() { return this; },
                focus() { this.focused = true; return this; },
                on(event, handler) { this.handlers[event] = handler; return this; },
                one(event, handler) {
                    this.handlers[event] = () => { delete this.handlers[event]; handler(); };
                    return this;
                },
                off(event) { delete this.handlers[event]; return this; },
                click(handler) { this.handlers.click = handler; return this; },
                appendTo() { return this; }
            };
            elements.set(selector, element);
        }
        return elements.get(selector);
    }

    const printEvents = new Map();
    const context = vm.createContext({
        $, document, console, setTimeout() {}, clearTimeout() {},
        addEventListener(event, handler) { printEvents.set(event, handler); }
    });
    context.window = context;
    for (const filename of ['reports_ojt.blade.php', 'reports_individual.blade.php', 'engine.blade.php']) {
        const source = fs.readFileSync(path.join(scriptsDir, filename), 'utf8')
            .replace(/<\/?script>/g, '')
            .replace(/@json\(\$(\w+)\s*\?\?\s*\[\]\)/g, (_, key) => JSON.stringify(hierarchy[key] ?? []))
            .replace(/@json\([^\n]*\)/g, '[]');
        vm.runInContext(source, context, { filename });
    }
    return { context, elements, printEvents, documentHandlers, $ };
}

test('TEE staff selection stays compact and clears when edited or reset', () => {
    const { elements, documentHandlers, $ } = createReportPage();
    const switchReport = elements.get('.report-nav-item').handlers.click;
    switchReport.call({ addClass() { return this; }, data() { return 'tee_records'; } });
    assert.equal($('#hgr1-standard-filters')['tee-filters'], true);

    const selectStaff = () => documentHandlers['click:.search-result-item'].call({
        data(key) { return { empno: 'C2535', name: 'Test Employee', dept: 'IFS', post: 'Officer' }[key]; }
    });
    selectStaff();
    assert.equal($('#input-emp-search').val(), 'C2535 - Test Employee');
    assert.equal($('#chip-dept').attr('title'), 'IFS • Officer');
    assert.equal($('#selected-emp-chip').visible, true);

    const search = $('#input-emp-search').val('Another');
    search.handlers['input keyup'].call(search, { key: 'r' });
    assert.equal($('#selected-empno').val(), '');
    assert.equal($('#selected-emp-chip').visible, false);

    selectStaff();
    $('#btn-reset-filters').handlers.click();
    assert.equal($('#input-emp-search').val(), '');
    assert.equal($('#selected-empno').val(), '');
    assert.equal($('#selected-emp-chip').visible, false);
    assert.equal($('#btn-clear-emp-wrap').visible, false);

    switchReport.call({ addClass() { return this; }, data() { return 'emp_history'; } });
    assert.equal($('#hgr1-standard-filters')['tee-filters'], false);
});

test('department matrix requests a division or department before generating', () => {
    const { elements, $ } = createReportPage();
    const switchReport = elements.get('.report-nav-item').handlers.click;
    switchReport.call({ addClass() { return this; }, data() { return 'ojt_matrix'; } });
    const division = $('#select-division').val('ALL');
    const department = $('#select-dept').val('');
    let request;
    $.ajax = options => { request = options; };

    elements.get('#btn-generate-report').handlers.click();
    assert.equal(request, undefined);
    assert.ok(elements.get('#ojt-scope-message').removedClasses.includes('d-none'));
    assert.equal(division.focused, true);

    division.val('IFT');
    elements.get('#btn-generate-report').handlers.click();
    assert.equal(request.data.division, 'IFT');
    assert.equal(request.data.dept, '');
    assert.ok(elements.get('#ojt-scope-message').addedClasses.includes('d-none'));

    division.val('ALL');
    department.val('IFS');
    elements.get('#btn-generate-report').handlers.click();
    assert.equal(request.data.dept, 'IFS');
});

test('department matrix cascades using the shared hierarchy and resets cleanly', () => {
    const { elements, $ } = createReportPage({
        divisions: [{ CODE: 'IFT', DESCRIPT: 'IFT - IT' }, { CODE: 'FIN', DESCRIPT: 'FIN - Finance' }],
        departments: [{ CODE: 'IFS', DESCRIPT: 'IFS - Software' }, { CODE: 'ACC', DESCRIPT: 'ACC - Accounts' }],
        divToDept: { IFT: ['DIG', 'IFS'], FIN: ['ACC'] },
        deptToSec: {}, divSecMap: {}
    });
    const switchReport = elements.get('.report-nav-item').handlers.click;
    switchReport.call({ addClass() { return this; }, data() { return 'ojt_matrix'; } });
    assert.ok(elements.get('#field-division').removedClasses.includes('d-none col-md-4'));

    const division = $('#select-division').val('IFT');
    const department = $('#select-dept').val('ACC');
    division.handlers.change.call(division);
    assert.deepEqual(department.options.map(option => option.value), ['DIG', 'IFS']);
    assert.deepEqual(department.options.map(option => option.textContent), ['DIG', 'IFS - Software']);
    assert.equal(department.val(), '');

    department.val('IFS');
    division.val('FIN');
    division.handlers.change.call(division);
    assert.deepEqual(department.options.map(option => option.value), ['ACC']);
    assert.equal(department.val(), '');

    division.val('ALL');
    division.handlers.change.call(division);
    assert.deepEqual(department.options.map(option => option.value), ['IFS', 'ACC']);

    division.val('IFT');
    division.handlers.change.call(division);
    department.val('IFS');
    let request;
    $.ajax = options => { request = options; };
    elements.get('#btn-generate-report').handlers.click();
    assert.equal(request.data.report_type, 'ojt_matrix');
    assert.equal(request.data.division, 'IFT');
    assert.equal(request.data.dept, 'IFS');

    switchReport.call({ addClass() { return this; }, data() { return 'manpower_matrix'; } });
    assert.equal(division.val(), 'ALL');
    assert.equal(department.val(), 'IFS');
    assert.deepEqual(department.options.map(option => option.value), ['IFS', 'ACC']);

    division.val('IFT');
    division.handlers.change.call(division);
    elements.get('#btn-reset-filters').handlers.click();
    assert.equal(division.val(), 'ALL');
    assert.equal(department.val(), '');
    assert.deepEqual(department.options.map(option => option.value), ['IFS', 'ACC']);
});

test('employee history renders and repaginates when orientation changes', () => {
    const { context, elements } = createReportPage();
    const data = {
        employee: { EmpNo: '12345', EmpName: 'Test Employee', Dept: 'Test' },
        stats: { total_courses: 20, compulsory_count: 13, ojt_count: 2, evaluated_count: 7 },
        records: Array.from({ length: 20 }, (_, i) => ({ Title: `Course ${i + 1}`, Category: 'GENERAL' }))
    };
    context.lastReportType = 'emp_history';
    context.lastReportData = data;
    context.renderReportOutput('emp_history', data);

    const pages = elements.get('#report-pages-container');
    assert.equal(elements.get('#doc-pages-indicator').content, '2 PAGES (A4)');
    assert.match(pages.content, /EMPLOYEE TRAINING HISTORY TRANSCRIPT/);
    assert.match(pages.content, /Courses Completed:<\/strong> 20/);
    assert.match(pages.content, /Compulsory Trainings:<\/strong> 13/);
    assert.match(pages.content, /OJT Certified:<\/strong> 2/);
    assert.match(pages.content, /Evaluated \/ Certified:<\/strong> 7/);
    assert.doesNotMatch(pages.content, /class="kpi-card"/);
    assert.match(pages.content, /<strong>Course 20<\/strong>/);
    assert.doesNotMatch(pages.content, /a4-document-page landscape-mode/);

    context.togglePrintOrientation();
    assert.equal(elements.get('#doc-pages-indicator').content, '4 PAGES (A4)');
    assert.match(pages.content, /a4-document-page landscape-mode/);
    assert.match(pages.content, /Course 20/);

    context.togglePrintOrientation();
    assert.equal(elements.get('#doc-pages-indicator').content, '2 PAGES (A4)');
    assert.doesNotMatch(pages.content, /a4-document-page landscape-mode/);
});

test('pagination packs measured rows and leaves room for final sign-off', () => {
    const { context } = createReportPage();
    let removed = false;
    context.document.body = { appendChild() {} };
    context.document.createElement = () => ({
        set innerHTML(height) {
            this.firstElementChild = { offsetHeight: height, classList: { contains: () => false } };
        },
        remove() { removed = true; }
    });

    const rows = [80, 80, 240, 80, 200, 80, 240, 80];
    const pages = context.fitHgr1Pages(rows, (chunk, index, isLast) =>
        chunk.reduce((height, row) => height + row, index === 0 ? 200 : 110) + (isLast ? 130 : 0), 2, 3);

    assert.deepEqual(Array.from(pages), [rows.slice(0, 6), rows.slice(6)]);
    assert.equal(removed, true);

    const signoffRows = [350, 350, 350];
    const signoffPages = context.fitHgr1Pages(signoffRows, (chunk, index, isLast) =>
        chunk.reduce((height, row) => height + row, 50) + (isLast ? 100 : 0), 4, 4);
    assert.deepEqual(Array.from(signoffPages), [[350, 350], [350]]);
});

test('printing a landscape transcript prepares portrait pagination without changing the preview', () => {
    const { context, elements, printEvents } = createReportPage();
    const previewPage = { isConnected: true };
    let alternate = null;
    const zoom = { appendChild(node) { alternate = node; } };
    context.document.querySelector = () => previewPage;
    context.document.getElementById = id => id === 'zoom-container' ? zoom : alternate;
    context.document.createElement = () => ({
        set innerHTML(html) {
            this.markup = html;
            this.firstElementChild = {
                offsetHeight: 100 + 95 * (html.match(/class="transcript-card-item"/g) || []).length,
                classList: { contains: name => html.includes('a4-document-page ' + name) }
            };
        },
        get innerHTML() { return this.markup; },
        remove() { if (this === alternate) alternate = null; }
    });

    context.setPrintOrientation(true);
    context.renderReportOutput('emp_history', {
        employee: { EmpNo: '12345', EmpName: 'Test Employee', Dept: 'Test' },
        stats: { total_courses: 10 },
        records: Array.from({ length: 10 }, (_, i) => ({ Title: `Course ${i + 1}`, Category: 'GENERAL' }))
    });
    const original = elements.get('#report-pages-container').content;
    assert.match(original, /PAGE 1 OF 2/);

    printEvents.get('beforeprint')();
    assert.equal(alternate.id, 'hgr1-print-alternate');
    assert.match(alternate.innerHTML, /PAGE 1 OF 1/);
    assert.match(alternate.innerHTML, /Course 10/);
    assert.doesNotMatch(alternate.innerHTML, /a4-document-page landscape-mode/);
    assert.equal(elements.get('#report-pages-container').content, original);
    assert.equal(context.isCurrentLandscape, true);

    printEvents.get('afterprint')();
    assert.equal(alternate, null);
    previewPage.isConnected = false;
    printEvents.get('beforeprint')();
    assert.equal(alternate, null);
});

test('department matrix renders a formal summary and consistently styled positions on each topic section', () => {
    const { context, elements } = createReportPage();
    const data = {
        dept: 'IFS',
        stats: { total_staff: 18, total_topics: 34, overall_competency: '11.6%', lapsed_count: 13 },
        topics_meta: Array.from({ length: 34 }, (_, i) => ({
            topic_no: `TR${String(i + 1).padStart(4, '0')}`,
            topic: `Topic ${i + 1}`,
            frequency: 'Lifetime'
        })),
        rows: Array.from({ length: 18 }, (_, i) => ({
            EmpNo: String(10000 + i),
            EmpName: `Employee ${i + 1}`,
            Dept: 'IFS',
            Post: 'ADMINISTRATIVE COORDINATOR (ACTING)',
            completion_pct: 0,
            cells: {}
        }))
    };

    context.renderReportOutput('ojt_matrix', data);
    const html = elements.get('#report-pages-container').content;
    assert.equal(elements.get('#doc-pages-indicator').content, '10 PAGES (A4 LANDSCAPE)');
    assert.equal((html.match(/class="report-summary"/g) || []).length, 5);
    assert.match(html, /<strong>Staff Count:<\/strong> 18/);
    assert.match(html, /<strong>Active OJT Topics:<\/strong> 34/);
    assert.match(html, /<strong>Valid Competency:<\/strong> 11\.6%/);
    assert.match(html, /<strong>Lapsed \/ Retrain Due:<\/strong> 13/);
    assert.doesNotMatch(html, /class="kpi-card"/);
    assert.match(html, /class="ojt-dept-position">IFS &bull; ADMINISTRATIVE COORDINATOR \(ACTING\)/);
    assert.match(html, /Employee 18/);
    assert.match(html, /Topic 34/);
});

test('individual OJT report presents its summary as labelled text', () => {
    const { context, elements } = createReportPage();
    context.setPrintOrientation(true);
    context.renderReportOutput('emp_ojt_matrix', {
        employee: { EmpNo: '123', EmpName: 'Test', Dept: 'IFS', Div: 'IFT', Post: 'Officer', Grade: '4', Sec: 'SDM', JoinDate: '2022-01-01' },
        stats: { total_modules: 34, qualified_count: 18, lapsed_count: 3, pending_count: 13, competency_rate: '52.9%' },
        general_topics: [], dept_topics: []
    });
    const html = elements.get('#report-pages-container').content;
    for (const [label, value] of [
        ['Total OJT Modules', '34'],
        ['Certified / Qualified', '18'],
        ['Lapsed / Recert Due', '3'],
        ['Pending / Not Trained', '13']
    ]) {
        assert.ok(html.includes(`<strong>${label}:</strong> ${value}`));
    }
    assert.doesNotMatch(html, /kpi-card|kpi-val|kpi-label/);
    assert.doesNotMatch(html, /progress-bar/);
    assert.match(html, /Competency Compliance<\/span>\s*<div[^>]*>52\.9%<\/div>/);
    assert.match(html, /SECTION B: DEPARTMENTAL/);
});

test('other report summaries retain their values without cards', () => {
    const { context, elements } = createReportPage();
    const fixtures = [
        ['by_topic', { stats: { topic_title: 'Course', total_participants: 7, distinct_depts: 2, latest_date: '2026-01-01' }, participants: [] }, ['Total Attendees', '7', 'Departments Covered', '2']],
        ['by_date', { stats: { date_from: '2026-01-01', date_to: '2026-02-01', total_sessions: 3, total_attendees: 9, category_filter: 'OJT' }, sessions: [] }, ['Total Sessions', '3', 'Category Filter', 'OJT']],
        ['transfer_gap', { employee: { EmpNo: '123', CurrentDept: 'IFS', TargetDept: 'ITO' }, stats: { readiness_percentage: '50%', required_topics: 4, qualified_topics: 2, gap_count: 2 }, qualified: [], gaps: [] }, ['Readiness Score', '50%', 'Mandatory OJTs', '4']],
        ['manpower_matrix', { stats: { total_manpower: 2, total_core_topics: 0, average_compliance: '50%', fully_compliant_count: 1 }, rows: [], core_topics: [] }, ['Active Manpower', '2', 'Average Core Compliance', '50%']],
        ...['ojt_topics_division', 'ojt_topics_dept', 'ojt_topics_sect'].map(type => [
            type, { scope_label: 'IFT', kpis: { total_topics: 4, newcomer_count: 1, observation_count: 2, quiz_count: 3 }, topics: [] },
            ['Total Topics', '4', 'Written Test / Quiz', '3']
        ])
    ];
    for (const [type, data, [label1, value1, label2, value2]] of fixtures) {
        context.renderReportOutput(type, data);
        const html = elements.get('#report-pages-container').content;
        assert.ok(html.includes(`<strong>${label1}:</strong> ${value1}`), type);
        assert.ok(html.includes(`<strong>${label2}:</strong> ${value2}`), type);
        assert.doesNotMatch(html, /kpi-card|kpi-val|kpi-label/, type);
        assert.match(html, /class="report-summary"/, type);
    }
});

test('division matrix labels its scope on all pages including an empty result', () => {
    const { context, elements } = createReportPage();
    const rows = Array.from({ length: 11 }, (_, i) => ({
        EmpNo: String(i), EmpName: `Employee ${i}`, Dept: 'IFS', Post: 'STAFF',
        completion_pct: 0, cells: {}
    }));
    const data = {
        dept: '', scope_type: 'division', scope_code: 'IFT',
        stats: { total_staff: 11, total_topics: 0, overall_competency: '0%', lapsed_count: 0 },
        topics: [], rows
    };
    context.renderReportOutput('ojt_matrix', data);
    let html = elements.get('#report-pages-container').content;
    assert.equal((html.match(/SCOPE:<\/strong> Division: IFT/g) || []).length, 2);
    assert.match(html, /DIVISIONAL OJT COMPETENCY MATRIX/);

    data.rows = [];
    context.renderReportOutput('ojt_matrix', data);
    html = elements.get('#report-pages-container').content;
    assert.match(html, /No employee records found in this division/);
    assert.match(html, /TOPICS 0 - 0 OF 0/);
});

test('topic report displays formatted dates in the summary and each training row', () => {
    const { context, elements } = createReportPage();
    context.renderReportOutput('by_topic', {
        stats: { topic_title: 'Test topic', total_participants: 2, distinct_depts: 1, latest_date: '2026-07-19', latest_date_display: '19-Jul-2026' },
        participants: [
            { EmpNo: '001', EmpName: 'Test Employee', TDate: '2026-07-19', TDateDisplay: '19-Jul-2026', Status: 'COMPETENCE' },
            { EmpNo: '002', EmpName: 'Another Employee', TDate: '', TDateDisplay: '-', Status: 'OBSERVATION' }
        ]
    });

    const html = elements.get('#report-pages-container').content;
    assert.match(html, /Latest Session Date:<\/strong> 19-Jul-2026/);
    assert.match(html, /<td class="text-nowrap">19-Jul-2026<\/td>/);
    assert.match(html, /<td class="text-nowrap">-<\/td>/);
    assert.doesNotMatch(html, /2026-07-19/);
});

test('topic report uses the shared paginator for empty results', () => {
    const { context, elements } = createReportPage();
    context.setPrintOrientation(true);
    context.renderReportOutput('by_topic', {
        stats: { topic_title: 'Test topic', total_participants: 0, distinct_depts: 0, latest_date: '-' },
        participants: []
    });

    const html = elements.get('#report-pages-container').content;
    assert.equal(elements.get('#doc-pages-indicator').content, '1 PAGE (A4)');
    assert.match(html, /TRAINING PARTICIPANT ATTENDANCE REGISTER/);
    assert.match(html, /No training records found/);
    assert.match(html, /a4-document-page landscape-mode/);
});

test('the large report modal opens at ten pages and keeps filters when cancelled', async () => {
    const { context, elements, $ } = createReportPage();
    elements.get('.report-nav-item').handlers.click.call({ addClass() { return this; }, data() { return 'by_date'; } });
    $('#input-date-from').val('2026-01-01');
    $('#input-date-to').val('2026-12-01');
    $('#select-category').val('ALL');

    let request;
    $.ajax = options => { request = options; };
    const pages = $('#report-pages-container');
    const modal = $('#hgr1-large-report-modal');
    let modalOpenCount = 0;
    modal.modal = function (action) {
        if (action === 'show') {
            assert.equal(pages.content, '');
            modalOpenCount++;
            this.handlers['shown.bs.modal']();
        } else {
            this.handlers['hidden.bs.modal']();
        }
    };

    function generate(sessionCount) {
        $('#btn-generate-report').handlers.click();
        return request.success({
            stats: { total_sessions: sessionCount, total_attendees: sessionCount, category_filter: 'ALL' },
            sessions: Array.from({ length: sessionCount }, (_, index) => ({ Title: `Training ${index + 1}` }))
        });
    }

    await generate(226);
    assert.equal($('#doc-pages-indicator').content, '9 PAGES (A4)');
    assert.equal(modalOpenCount, 0);

    const cancelled = generate(227);
    assert.equal(modalOpenCount, 1);
    assert.equal($('#hgr1-large-report-page-count').content, 10);
    assert.equal($('#hgr1-large-report-cancel').focused, true);
    modal.modal('hide');
    await cancelled;
    assert.equal(pages.content, '');
    assert.equal(context.lastReportData, null);
    assert.equal($('#doc-pages-indicator').content, 'READY');
    assert.equal($('#input-date-from').val(), '2026-01-01');
    assert.equal($('#input-date-to').val(), '2026-12-01');
    assert.equal($('#select-category').val(), 'ALL');

    const approved = generate(227);
    assert.equal(modalOpenCount, 2);
    $('#hgr1-large-report-ok').handlers['click.hgr1LargeReport']();
    modal.modal('hide');
    await approved;
    assert.equal($('#doc-pages-indicator').content, '10 PAGES (A4)');
    assert.match(pages.content, /Training 227/);
    assert.equal(context.lastReportData.sessions.length, 227);

    context.togglePrintOrientation();
    assert.equal(modalOpenCount, 2);
    assert.match(pages.content, /a4-document-page landscape-mode/);
});

test('switching to the GMP matrix preserves its workbench and ignores an earlier report response', () => {
    const { context, elements, $ } = createReportPage();
    let request;
    $.ajax = options => { request = options; };
    elements.get('#selected-empno').val('12345');
    elements.get('#btn-generate-report').handlers.click();

    const frame = $('#gmp-matrix-frame').attr('data-src', '/training/gmp-matrix?embedded=1');
    const switchReport = elements.get('.report-nav-item').handlers.click;
    switchReport.call({ addClass() { return this; }, data() { return 'gmp_qualification_matrix'; } });
    assert.equal(frame.attr('src'), '/training/gmp-matrix?embedded=1');
    assert.equal(frame['d-none'], false);
    assert.equal(elements.get('.sap-container')['gmp-matrix-active'], true);

    request.success({});
    assert.equal(context.lastReportData, null);
    assert.equal(elements.get('#active-report-title').content, 'REPORT 12: GMP TRAINING QUALIFICATION MATRIX');

    switchReport.call({ addClass() { return this; }, data() { return 'emp_history'; } });
    assert.equal(frame['d-none'], true);
    assert.equal(elements.get('.sap-container')['gmp-matrix-active'], false);
    assert.equal(elements.get('#active-report-title').content, 'REPORT 1: EMPLOYEE TRAINING HISTORY');
});
