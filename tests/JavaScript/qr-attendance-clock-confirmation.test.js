import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import test from 'node:test';
import vm from 'node:vm';

function setup(confirmed) {
    const source = fs.readFileSync(path.resolve('resources', 'views', 'public', 'qr_attendance.blade.php'), 'utf8');
    let script = source.slice(source.lastIndexOf('<script>') + 8, source.lastIndexOf('</script>'));
    script = script.replace(/@if\(\$dateMismatch\)[\s\S]*?@endif/, '').replace(/\{\{[^}]*\}\}/g, 'TRS1');
    const elements = new Map();
    const requests = [];
    const dialogs = [];
    const storage = new Map();
    function $(selector) {
        if (!elements.has(selector)) {
            elements.set(selector, {
                value: selector === '#txtEmpNo' ? 'E1' : '',
                classes: new Set(selector === '#stepRegister' ? ['hidden'] : []),
                val(value) { if (value === undefined) return this.value; this.value = value; return this; },
                text(value) { if (value === undefined) return this.value; this.value = value; return this; },
                prop() { return this; },
                html() { return this; },
                attr() { return 'csrf'; },
                addClass(value) { this.classes.add(value); return this; },
                removeClass(value) { this.classes.delete(value); return this; },
                toggleClass() { return this; },
                focus() { return this; },
            });
        }
        return elements.get(selector);
    }
    $.ajax = request => requests.push(request);
    $('#stepRegister');
    const context = vm.createContext({
        $,
        Swal: { fire(options) { dialogs.push(options); return Promise.resolve({ isConfirmed: confirmed }); } },
        sessionStorage: {
            getItem(key) { return storage.get(key) ?? null; },
            setItem(key, value) { storage.set(key, value); },
            removeItem(key) { storage.delete(key); },
        },
        Uint8Array,
        console,
    });
    context.window = context;
    context.crypto = { getRandomValues(bytes) { bytes.fill(1); } };
    vm.runInContext(script, context);
    return { context, elements, requests, dialogs, storage };
}

function response(clock) {
    return { success: true, registered: true, emp_no: 'E1', name: 'Employee', department: 'IT', clock };
}

test('clock-out confirmation shows the recorded time and cancellation records nothing', async () => {
    const { context, elements, requests, dialogs } = setup(false);
    context.verifyStaffRegistration();
    requests[0].success(response({ date: '2026-11-29', direction: 'OUT', last_event_id: '1', clock_in_time: '8:00 am' }));
    await Promise.resolve();
    assert.match(dialogs[0].text, /clocked in today at 8:00 am/i);
    assert.match(dialogs[0].text, /marked as Clock-Out/);
    assert.equal(dialogs[0].showCancelButton, true);
    assert.equal(elements.get('#stepRegister').classes.has('hidden'), true);
    assert.equal(requests.length, 1);
});

test('confirmation proceeds with the verified state and stale state returns to verification', async () => {
    const { context, elements, requests, storage } = setup(true);
    context.verifyStaffRegistration();
    requests[0].success(response({ date: '2026-11-29', direction: 'OUT', last_event_id: '42', clock_in_time: '8:00 am' }));
    await Promise.resolve();
    assert.equal(elements.get('#stepRegister').classes.has('hidden'), false);
    context.submitAttendanceCheckin();
    assert.equal(requests[1].data.expected_direction, 'OUT');
    assert.equal(requests[1].data.expected_last_event_id, '42');
    assert.equal(requests[1].data.clock_date, '2026-11-29');
    requests[1].error({ status: 409, responseJSON: { code: 'CLOCK_STATE_CHANGED', message: 'Please verify again.' } });
    assert.equal(elements.get('#stepRegister').classes.has('hidden'), true);
    assert.equal(storage.size, 0);
});

test('a lost response retries the original scan rather than confirming a different direction', async () => {
    const { context, elements, requests, dialogs } = setup(true);
    context.verifyStaffRegistration();
    requests[0].success(response({ date: '2026-11-29', direction: 'IN', last_event_id: null, clock_in_time: null }));
    context.submitAttendanceCheckin();
    const original = requests[1].data;
    requests[1].error({ status: 0 });
    context.resetForm();
    elements.get('#txtEmpNo').val('E1');
    context.verifyStaffRegistration();
    requests[2].success(response({ date: '2026-11-29', direction: 'OUT', last_event_id: '1', clock_in_time: '8:00 am' }));
    await Promise.resolve();
    assert.equal(dialogs.at(-1).title, 'Previous Scan Pending');
    context.submitAttendanceCheckin();
    assert.equal(requests[3].data.request_id, original.request_id);
    assert.equal(requests[3].data.expected_direction, 'IN');
});
