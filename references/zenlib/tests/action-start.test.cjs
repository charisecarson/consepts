const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'action-start.test.php'), '--render'], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 30));
function setup(user = 42) {
	const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/mikroshagi/', runScripts: 'outside-only', pretendToBeVisual: true });
	const w = dom.window, fixture = { user, offline: false, drop: false, quota: false };
	const rows = new Map(), pending = new Map(), calls = [];
	let frame, now = 0, hidden = false, sequence = 0;
	Object.defineProperty(w.document, 'hidden', { get: () => hidden });
	w.performance.now = () => now;
	w.Date.now = () => 1800000000000 + now;
	w.requestAnimationFrame = fn => { frame = fn; return 1; };
	w.Element.prototype.animate = function () { return { cancel() {} }; };
	w.Element.prototype.scrollIntoView = function () {};
	w.SVGElement.prototype.getTotalLength = () => 160;
	w.confirm = () => true;
	w.EXW_HISTORY = { ajax: '/ajax', practice: 56, login: '/login' };
	w.indexedDB = { open() {
		const request = { result: { transaction() {
			const tx = { objectStore() { return new Proxy({}, { get(_, method) { return value => {
				const request = {};
				setTimeout(() => {
					if (fixture.quota) { tx.error = Error('quota'); tx.onerror?.(); return; }
					if (method === 'put') pending.set(value.key, JSON.parse(JSON.stringify(value)));
					if (method === 'delete') pending.delete(value);
					if (method === 'getAll') request.result = Array.from(pending.values());
					tx.oncomplete?.();
				}, 0);
				return request;
			}; } }); } };
			return tx;
		} } };
		setTimeout(() => request.onsuccess(), 0);
		return request;
	} };
	w.fetch = async (_url, options) => {
		const p = options.body, action = p.get('action');
		calls.push({ action, user: fixture.user, sid: p.get('sid') });
		if (fixture.offline) throw Error('offline');
		let data;
		if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'nonce', practice: 56, selected: false };
		else if (action === 'exw_history_list') {
			const items = Array.from(rows.values()).filter(row => row.user === fixture.user && !row.deleted);
			data = { items, total: items.length, more: false };
		} else if (action === 'exw_history_save') {
			const key = fixture.user + ':' + p.get('sid');
			if (!rows.has(key)) rows.set(key, { id: ++sequence, user: fixture.user, sid: p.get('sid'), date: '9 октября', data: JSON.parse(p.get('data')) });
			if (fixture.drop) { fixture.drop = false; throw Error('lost response'); }
			data = { id: rows.get(key).id, deleted: !!rows.get(key).deleted };
		} else if (action === 'exw_history_delete') {
			const row = Array.from(rows.values()).find(row => row.id === Number(p.get('id')) && row.user === fixture.user);
			row.deleted = true; data = { id: row.id, sid: row.sid };
		} else if (action === 'exw_history_select') data = { selected: p.get('selected') === '1' };
		else throw Error(action);
		return { ok: true, json: async () => ({ success: true, data }) };
	};
	for (const file of ['common.js', 'history.js', 'action-start/exw-action-start.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
	w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
	const root = w.document.querySelector('[data-exw="action-start"]'), q = s => root.querySelector(s);
	return {
		w, root, q, fixture, rows, pending, calls,
		tick(seconds) { for (let i = 0; i < seconds; i++) { now += 1000; frame(now); } },
		visible(value) { hidden = !value; w.document.dispatchEvent(new w.Event('visibilitychange')); },
		begin(method = 'tiny', timed = false) {
			q('[data-as-mode="start"]').click();
			q('#as-task').value = '<img src=x onerror=alert(1)> Работа'; q('[data-as-act="task-next"]').click();
			q('[data-as-reason="work"]').click(); q('[data-as-reason="health"]').click(); q('[data-as-act="own"]').click(); q('#as-own').value = 'Мой смысл';
			q('[data-as-act="reason-next"]').click(); q('[data-as-method="' + method + '"]').click();
			if (method === 'tiny') { q('#as-step').value = 'Открыть файл'; q('[data-as-act="' + (timed ? 'tiny-timer' : 'tiny-free') + '"]').click(); }
		},
		finish() { q('[data-as-act="finish-run"]').click(); q('[data-as-outcome="begun"]').click(); q('#as-note').value = '<script>alert(1)</script>'; q('[data-as-act="save"]').click(); },
		close() { w.dispatchEvent(new w.Event('pagehide')); dom.window.close(); }
	};
}

(async () => {
	let t = setup(); await wait();
	assert.equal(t.q('[data-as-screen="choose"]').hidden, false);
	assert.equal(t.q('[data-as-mode] .as-choice__art svg').getAttribute('viewBox'), '0 0 64 64');
	assert.equal(t.q('[data-as-mode="focus"]').textContent.includes('растение'), true);
	assert.equal(t.q('.as-walker').parentElement.tagName.toLowerCase(), 'svg');
	assert.equal(t.q('.as-walker').style.transform, 'translate(12px, 40px)');
	t.q('[data-as-mode="start"]').click(); t.q('[data-as-act="task-next"]').click(); assert.match(t.q('[data-as-status]').textContent, /Запиши/);
	t.begin(); assert.equal(t.q('[data-as-task-label] img'), null);
	assert.equal(t.q('.as-walker').style.transform, 'translate(235px, 49.6px)');
	assert.equal(t.q('[data-as-act="finish-run"]').textContent, 'Начала');
	assert.equal(t.q('[data-as-method="ten"] .as-choice__text').textContent.includes('десять'), true);
	t.tick(5); t.q('[data-as-act="pause"]').click(); t.tick(30); t.q('[data-as-act="pause"]').click(); t.tick(3);
	t.visible(false); t.tick(50); t.visible(true); await wait(); t.tick(20);
	assert.equal(t.q('[data-as-act="pause"]').textContent, 'Продолжить');
	t.q('[data-as-act="pause"]').click(); t.tick(2); t.finish(); await wait(); await wait();
	assert.equal(t.rows.size, 1); let record = Array.from(t.rows.values())[0];
	assert.equal(record.data.work, 10); assert.equal(record.data.duration, 10);
	assert.deepEqual(record.data.reasons, ['work', 'health']); assert.equal(record.data.ownReason, 'Мой смысл');
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: record }));
	assert.equal(t.q('[data-as-past-content] img'), null); assert.equal(t.q('[data-as-past-content] script'), null);
	assert.match(t.q('[data-as-past-content]').textContent, /<script>/); t.q('[data-as-act="close-past"]').click();
	console.log('PASS reasons, custom meaning, free step, safe history, pause/hidden/manual resume'); t.close();
	for (const method of ['tiny', 'ten', 'count']) {
		t = setup(); await wait(); t.begin(method, true);
		t.tick(method === 'tiny' ? 120 : method === 'ten' ? 600 : 5);
		if (method === 'count') { assert.equal(t.q('[data-as-time]').textContent, 'Начинай'); t.tick(2); t.q('[data-as-act="finish-run"]').click(); }
		assert.equal(t.q('[data-as-screen="result"]').hidden, false);
		t.q('[data-as-outcome="done"]').click(); t.q('[data-as-act="save"]').click(); await wait(); await wait();
		record = Array.from(t.rows.values())[0]; assert.equal(record.data.method, method); assert.equal(record.data.outcome, 'done');
		assert.equal(record.data.work, method === 'tiny' ? 120 : method === 'ten' ? 600 : 2); t.close();
	}
	console.log('PASS all three methods, timer completion and countdown');
	t = setup(); await wait(); t.q('[data-as-mode="focus"]').click(); t.q('#as-task').value = 'Писать'; t.q('[data-as-min="2"]').click(); t.q('[data-as-act="task-next"]').click(); t.tick(120);
	assert.ok(t.q('.fp-plant').classList.contains('is-bloom')); t.q('[data-as-outcome="done"]').click(); t.q('[data-as-act="save"]').click(); await wait(); await wait();
	record = Array.from(t.rows.values())[0]; assert.equal(record.data.mode, 'focus'); assert.equal(record.data.work, 120); assert.deepEqual(record.data.reasons, []);
	t.q('[data-as-act="break"]').click(); t.tick(300); assert.equal(t.q('[data-as-screen="saved"]').hidden, false); assert.equal(t.rows.size, 1);
	console.log('PASS plant growth, focus history and separate break'); t.close();
	t = setup(); await wait(); t.begin(); t.tick(2);
	t.q('[data-as-act="edit"]').click(); t.q('#as-task').value = 'Изменённое дело'; t.q('[data-as-act="task-next"]').click(); t.q('[data-as-act="reason-skip"]').click(); t.q('[data-as-method="tiny"]').click(); t.q('[data-as-act="tiny-free"]').click();
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: record })); t.tick(40); t.q('[data-as-act="close-past"]').click();
	assert.equal(t.q('#as-task').value, 'Изменённое дело'); t.tick(3); t.finish(); await wait(); await wait();
	record = Array.from(t.rows.values())[0]; assert.deepEqual(record.data.reasons, []); assert.equal(record.data.ownReason, ''); assert.equal(record.data.work, 3); assert.equal(record.data.duration, 5);
	console.log('PASS edit, skip removes choices and history preserves input/excludes time'); t.close();
	t = setup(); await wait(); t.begin(); t.tick(1); t.fixture.offline = true; t.finish(); await wait(); assert.equal(t.pending.size, 1);
	t.fixture.offline = false; t.fixture.drop = true; t.w.dispatchEvent(new t.w.Event('online')); await wait(); assert.equal(t.rows.size, 1);
	t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait(); assert.equal(t.rows.size, 1); assert.equal(t.pending.size, 0);
	console.log('PASS offline queue and lost response UUID'); t.close();
	t = setup(); await wait(); t.begin(); t.fixture.user = 43; t.w.dispatchEvent(new t.w.PageTransitionEvent('pageshow', { persisted: true })); await wait();
	assert.equal(t.q('#as-task').value, ''); assert.equal(t.q('#as-own').value, ''); assert.equal(t.q('#as-step').value, ''); assert.equal(t.q('[data-as-current]').inert, true);
	console.log('PASS account change clears private input and blocks practice'); t.close();
	t = setup(0); await wait(); t.begin(); t.tick(1); t.finish(); await wait(); assert.equal(t.rows.size, 0); assert.match(t.q('[data-as-status]').textContent, /войди/);
	console.log('PASS guest practice with no history write'); t.close();
})().catch(error => { console.error(error); process.exit(1); });
