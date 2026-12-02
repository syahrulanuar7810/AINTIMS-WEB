import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import test from 'node:test';
import vm from 'node:vm';

function setup(fetch) {
    const source = fs.readFileSync(path.resolve('resources', 'views', 'training', 'attendance_partials', 'scripts', 'session_details.blade.php'), 'utf8');
    const script = source.slice(source.indexOf('<script>') + 8, source.indexOf('    function updateAttendanceRoster'));
    const elements = {};
    for (const id of ['attendanceClockView', 'attendanceAssessmentView', 'attendanceViewTab', 'assessmentViewTab', 'clockViewNotes', 'clockEventsMessage', 'clockInEvents', 'clockOutEvents']) {
        elements[id] = {
            style: {},
            attributes: {},
            classList: { toggle() {} },
            setAttribute(name, value) { this.attributes[name] = value; },
            rows: [],
            replaceChildren() { this.rows = []; },
            insertRow() {
                const row = { cells: [], insertCell() { const cell = {}; this.cells.push(cell); return cell; } };
                this.rows.push(row);
                return row;
            },
        };
    }
    const context = vm.createContext({
        document: { getElementById: id => elements[id] },
        participants: [{ emp_no: 'E1', emp_name: 'Employee One' }],
        appUrl: value => value,
        fetch,
        console,
    });
    context.window = context;
    vm.runInContext(script, context);
    return { context, elements };
}

test('switches views without changing clocking and renders separate IN and OUT history', async () => {
    const urls = [];
    const { context, elements } = setup(async url => {
        urls.push(url);
        return { ok: true, json: async () => ({ events: [
            { emp_no: 'E1', direction: 'IN', time: '29/11/2026 09:00:00' },
            { emp_no: 'E1', direction: 'OUT', time: '29/11/2026 17:00:00' },
        ] }) };
    });
    vm.runInContext("activeRosterSession = 'TRS1'", context);
    context.setAttendanceView('clock');
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(elements.attendanceClockView.style.display, 'block');
    assert.equal(elements.attendanceAssessmentView.style.display, 'none');
    assert.equal(elements.clockViewNotes.style.display, 'block');
    assert.equal(elements.attendanceViewTab.attributes['aria-selected'], 'true');
    assert.deepEqual(urls, ['/training/attendance/TRS1/clock-events']);
    assert.deepEqual(elements.clockInEvents.rows[0].cells.map(cell => cell.textContent), ['E1', 'Employee One', '29/11/2026 09:00:00']);
    assert.equal(elements.clockOutEvents.rows[0].cells[2].textContent, '29/11/2026 17:00:00');
    context.setAttendanceView('assessment');
    assert.equal(elements.attendanceClockView.style.display, 'none');
    assert.equal(elements.attendanceAssessmentView.style.display, 'flex');
    assert.equal(elements.clockViewNotes.style.display, 'none');
    assert.equal(urls.length, 1);
});

test('ignores a late response after leaving the attendance view', async () => {
    let resolveFetch;
    const { context, elements } = setup(() => new Promise(resolve => { resolveFetch = resolve; }));
    vm.runInContext("activeRosterSession = 'TRS1'", context);
    context.setAttendanceView('clock');
    context.setAttendanceView('assessment');
    resolveFetch({ ok: true, json: async () => ({ events: [{ emp_no: 'E1', direction: 'IN', time: 'old' }] }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(elements.clockInEvents.rows.length, 0);
});

test('shows a clear clock history error when its migration is missing', async () => {
    const { context, elements } = setup(async () => ({
        ok: false,
        json: async () => ({ error: 'Attendance clock migrations have not been applied.' }),
    }));
    vm.runInContext("activeRosterSession = 'TRS1'", context);
    context.setAttendanceView('clock');
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(elements.clockEventsMessage.textContent, 'Attendance clock migrations have not been applied.');
});

test('polling refreshes both the session roster and attendance clock view', async () => {
    const source = fs.readFileSync(path.resolve('resources', 'views', 'training', 'attendance_partials', 'scripts', 'session_details.blade.php'), 'utf8');
    const script = source.slice(source.indexOf('<script>') + 8, source.indexOf('    // Select specific training'));
    const elements = {};
    for (const id of ['attendanceClockView', 'attendanceAssessmentView', 'attendanceViewTab', 'assessmentViewTab', 'clockViewNotes', 'clockEventsMessage', 'clockInEvents', 'clockOutEvents', 'attendanceSyncMessage', 'lblRegistered']) {
        elements[id] = {
            style: {}, classList: { toggle() {} }, setAttribute() {},
            rows: [], replaceChildren() { this.rows = []; },
            insertRow() {
                const row = { cells: [], insertCell() { const cell = {}; this.cells.push(cell); return cell; } };
                this.rows.push(row);
                return row;
            },
        };
    }
    let tick;
    let interval;
    let rosterApply;
    let attended = false;
    let renders = 0;
    const context = vm.createContext({
        document: { getElementById: id => elements[id] || null },
        participants: [],
        appUrl: value => value,
        fetch: async () => ({ ok: true, json: async () => ({
            events: attended ? [{ emp_no: 'E1', direction: 'IN', time: '29/11/2026 09:00:00' }] : [],
        }) }),
        trainingRosterUpdates: { watch: (_getSession, apply) => {
            rosterApply = apply;
            return async () => apply({ participants: [{ empno: 'E1', name: 'Employee One', is_attended: attended }] });
        } },
        renderParticipants: () => { renders++; },
        setInterval: (callback, ms) => { tick = callback; interval = ms; return 1; },
        clearInterval() {},
        $: () => ({ hasClass: () => false }),
        console,
    });
    context.window = context;
    vm.runInContext(script, context);
    rosterApply({ participants: [{ empno: 'E1', name: 'Employee One', is_attended: false }] });
    context.startAttendancePolling('TRS1');
    context.setAttendanceView('clock');
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(interval, 2500);
    assert.equal(elements.clockInEvents.rows.length, 0);

    attended = true;
    tick();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(vm.runInContext('participants[0].is_attended', context), true);
    assert.ok(renders >= 2);
    assert.deepEqual(elements.clockInEvents.rows[0].cells.map(cell => cell.textContent),
        ['E1', 'EMPLOYEE ONE', '29/11/2026 09:00:00']);
});
