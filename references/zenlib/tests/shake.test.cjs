const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'shake.test.php'), '--render'], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 30));
function setup(user = 42) {
	const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/razryad-dlya-tela/', runScripts: 'outside-only', pretendToBeVisual: true });
	const w = dom.window, fixture = { user, offline: false, drop: false, quota: false };
	const rows = new Map(), pending = new Map(), calls = [];
	let frame, now = 0, hidden = false, sequence = 0;
	Object.defineProperty(w.document, 'hidden', { get: () => hidden });
	w.performance.now = () => now;
	w.Date.now = () => 1800000000000 + now;
	w.requestAnimationFrame = fn => { frame = fn; return 1; };
	w.Element.prototype.animate = function () { return { cancel() {} }; };
	w.Element.prototype.scrollIntoView = function () {};
	w.EXW_HISTORY = { ajax: '/ajax', practice: 2004, login: '/login' };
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
		if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'nonce', practice: 2004, selected: false };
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
	for (const file of ['common.js', 'history.js', 'shake/exw-shake.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
	w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
	const root = w.document.querySelector('[data-exw="shake"]'), q = s => root.querySelector(s);
	return {
		w, root, q, fixture, rows, pending, calls,
		tick(seconds) { for (let i = 0; i < seconds; i++) { now += 1000; frame(now); } },
		visible(value) { hidden = !value; w.document.dispatchEvent(new w.Event('visibilitychange')); },
		begin() { q('[data-sh-begin]').click(); },
		finish() { q('[data-sh-end]').click(); q('[data-sh-save]').click(); },
		close() { w.dispatchEvent(new w.Event('pagehide')); dom.window.close(); }
	};
}
(async () => {
	let t = setup(); await wait(); t.begin();
	assert.equal(t.q('[data-sh-title]').textContent, 'Встань');
	t.tick(8); assert.equal(t.q('[data-sh-title]').textContent, 'Встряхни кисти');
	t.tick(20); assert.equal(t.q('[data-sh-title]').textContent, 'Покрути плечами');
	t.q('[data-sh-prev]').click(); assert.equal(t.q('[data-sh-title]').textContent, 'Встряхни кисти');
	t.q('[data-sh-next]').click(); t.q('[data-sh-pause]').click(); t.tick(40);
	assert.equal(t.q('[data-sh-count]').textContent, '20');
	t.q('[data-sh-pause]').click(); t.tick(2);
	t.visible(false); t.tick(50); t.visible(true); await wait(); t.tick(10);
	assert.equal(t.q('[data-sh-pause]').getAttribute('aria-label'), 'Продолжить');
	t.q('[data-sh-pause]').click(); t.tick(3); t.finish(); t.q('[data-sh-save]').click(); await wait(); await wait();
	assert.equal(t.rows.size, 1);
	let record = Array.from(t.rows.values())[0];
	assert.equal(record.data.duration, 33); assert.equal(record.data.completed, false); assert.equal(record.data.step, 2);
	assert.match(t.q('[data-sh-status]').textContent, /сохранён/);
	console.log('PASS automatic/previous/next steps, pause/hidden/manual resume, active duration and single save');
	t.q('[data-sh-again]').click(); t.begin();
	t.tick(144); assert.equal(t.q('[data-sh-result]').hidden, false); assert.equal(t.q('[data-sh-run]').hidden, true);
	t.q('[data-sh-note]').value = '<img src=x onerror=alert(1)> Тепло';
	t.q('[data-sh-save]').click(); await wait(); await wait();
	let complete = Array.from(t.rows.values())[1];
	assert.equal(complete.data.duration, 144); assert.equal(complete.data.completed, true); assert.equal(complete.data.step, 10);
	t.q('[data-sh-again]').click(); t.begin(); t.tick(4);
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: complete }));
	assert.equal(t.q('[data-sh-past]').hidden, false);
	assert.equal(t.q('[data-sh-past-note]').textContent, '<img src=x onerror=alert(1)> Тепло'); assert.equal(t.q('[data-sh-past-note] img'), null);
	t.tick(30); t.q('[data-sh-close]').click(); assert.equal(t.q('[data-sh-pause]').getAttribute('aria-label'), 'Продолжить');
	t.q('[data-sh-pause]').click(); t.tick(2); t.finish(); await wait(); await wait();
	assert.equal(Array.from(t.rows.values())[2].data.duration, 6);
	console.log('PASS full 144-second sequence, literal note and non-destructive history view');
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: complete }));
	const row = t.q('[data-history-list]').children[1]; row.querySelector('.exw-history__delete').click();
	row.querySelector('.exw-history__confirm button:last-child').click(); assert.equal(complete.deleted, undefined);
	row.querySelector('.exw-history__delete').click(); row.querySelector('.exw-history__confirm button').click(); await wait(); await wait();
	assert.equal(t.q('[data-sh-past]').hidden, true); assert.equal(complete.deleted, true);
	console.log('PASS shared delete confirmation/cancel and removal of viewed record'); t.close();
	t = setup(); await wait(); t.begin(); t.tick(4); t.fixture.offline = true; t.finish(); await wait();
	assert.equal(t.pending.size, 1); assert.match(t.q('[data-sh-status]').textContent, /очереди/); assert.equal(t.rows.size, 0);
	t.fixture.offline = false; t.fixture.drop = true; t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait();
	assert.equal(t.rows.size, 1); const queuedSid = Array.from(t.rows.values())[0].sid;
	t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait(); assert.equal(t.rows.size, 1); assert.equal(t.pending.size, 0);
	assert.ok(t.calls.filter(p => p.action === 'exw_history_save').every(p => p.sid === queuedSid));
	console.log('PASS offline durable queue and lost-response retry without duplicate'); t.close();
	t = setup(); await wait(); t.begin(); t.tick(4); t.q('[data-sh-end]').click(); t.q('[data-sh-note]').value = 'Private draft';
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: complete }));
	t.fixture.user = 43; t.w.dispatchEvent(new t.w.PageTransitionEvent('pageshow', { persisted: true })); await wait(); await wait();
	assert.equal(t.q('[data-sh-note]').value, ''); assert.equal(t.q('[data-sh-past-note]').textContent, '');
	assert.equal(t.q('[data-sh-begin]').disabled, true); assert.equal(t.q('[data-sh-save]').disabled, true); assert.equal(t.rows.size, 0);
	console.log('PASS bfcache account change clears private input/view and blocks save'); t.close();
	t = setup(0); await wait(); t.begin(); t.tick(3); t.finish(); await wait(); assert.equal(t.rows.size, 0); assert.match(t.q('[data-sh-status]').textContent, /аккаунт/);
	t.q('[data-sh-sound]').click(); assert.equal(t.q('[data-sh-sound]').getAttribute('aria-pressed'), 'false');
	console.log('PASS guest practice, guarded save and missing audio fallback'); t.close();
})().catch(error => { console.error(error); process.exitCode = 1; });
