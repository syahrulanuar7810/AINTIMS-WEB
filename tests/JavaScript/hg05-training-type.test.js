import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const folder = 'resources/views/training/session_partials/scripts/';

function setup() {
    const details = fs.readFileSync(folder + 'session_details.blade.php', 'utf8');
    const mode = details.slice(details.indexOf('    function handleTrainingTypeChange'), details.indexOf('    function handleTrainerTypeChange'));
    const dropdowns = fs.readFileSync(folder + 'dropdowns.blade.php', 'utf8');
    const catalog = dropdowns.slice(dropdowns.indexOf('    let hg05CatalogRequest'), dropdowns.indexOf('    function handleOjtNoFocus'))
        .replace("@json(route('api.training.available_topics'))", "'/api/training/available-topics'");
    const elements = new Map();
    function element(id) {
        if (!elements.has(id)) {
            elements.set(id, {
                value: '', disabled: false, readOnly: false, style: {}, children: [],
                classList: { add() {}, remove() {}, toggle() {} },
                replaceChildren() { this.children = []; },
                appendChild(child) { this.children.push(child); },
                addEventListener(_, handler) { this.select = handler; }
            });
        }
        return elements.get(id);
    }
    const searches = [];
    const lookups = [];
    const context = vm.createContext({
        isEditMode: true,
        document: { getElementById: element, createElement: element },
        clearTimeout, setTimeout, AbortController, URLSearchParams,
        fetch: async url => {
            searches.push(url);
            return { ok: true, json: async () => ({ data: [{ TopicNo: 'TR1000', Topic: 'Pump Maintenance', OJTCodeNo: null }] }) };
        },
        lookupOjtTopicWithNo(...args) { lookups.push(args); }
    });
    vm.runInContext(catalog + mode, context);
    return { context, element, searches, lookups };
}

test('SKILL clears catalog links while keeping the title and trainer type editable', async () => {
    const { context, element, searches } = setup();
    element('TrainingType').value = 'SKILL';
    element('TName').value = 'Free-text title';
    element('TrainerType').value = 'EXI';
    element('OJTNo').value = 'OJT-STALE';
    element('TopicNo').value = 'TR0001';

    context.handleTrainingTypeChange();
    await context.searchHg05Catalog();
    assert.equal(element('TName').value, 'Free-text title');
    assert.equal(element('TName').readOnly, false);
    assert.equal(element('OJTNo').value, '');
    assert.equal(element('TopicNo').value, '');
    assert.equal(element('TrainerType').value, 'EXI');
    assert.equal(searches.length, 0);
});

test('OJT SOP lookup fills the selected catalog topic without inventing an OJT code', async () => {
    const { context, element, searches, lookups } = setup();
    element('TrainingType').value = 'OJT';
    element('hg05CatalogSelection').value = 'SOPNO';
    element('hg05CatalogSop').value = 'SOP-700';
    element('hg05CatalogSearch').value = 'maintenance';

    context.handleTrainingTypeChange(true);
    await context.searchHg05Catalog();
    assert.match(searches[0], /selection=SOPNO&sop=SOP-700&search=maintenance/);
    element('hg05CatalogResults').children[0].select();
    assert.equal(element('TopicNo').value, 'TR1000');
    assert.equal(element('TName').readOnly, true);
    assert.deepEqual(lookups, [['TR1000', '', 'Pump Maintenance']]);
});
