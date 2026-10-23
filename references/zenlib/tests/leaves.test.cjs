const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'leaves.test.php'), '--render'], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 30));
function setup(user = 42) {
	const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/listya-na-reke/', runScripts: 'outside-only', pretendToBeVisual: true });
	const w = dom.window, fixture = { user, offline: false, drop: false, quota: false };
	const rows = new Map(), pending = new Map(), calls = [];
	let frame, now = 0, hidden = false, sequence = 0;
	Object.defineProperty(w.document, 'hidden', { get: () => hidden });
	w.performance.now = () => now;
	w.Date.now = () => 1800000000000 + now;
	w.requestAnimationFrame = fn => { frame = fn; return 1; };
	w.Element.prototype.animate = function () { return { cancel() {} }; };
	w.Element.prototype.scrollIntoView = function () {};
	w.EXW_HISTORY = { ajax: '/ajax', practice: 1962, login: '/login' };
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
		if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'nonce', practice: 1962, selected: false };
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
	for (const file of ['common.js', 'history.js', 'leaves/exw-leaves.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
	w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
	const root = w.document.querySelector('[data-exw="leaves"]'), q = s => root.querySelector(s);
	return {
		w, root, q, fixture, rows, pending, calls,
		tick(seconds) { for (let i = 0; i < seconds; i++) { now += 1000; frame(now); } },
		visible(value) { hidden = !value; w.document.dispatchEvent(new w.Event('visibilitychange')); },
		begin(retain = false) { q('[data-lv-retain]').checked = retain; q('[data-lv-retain]').dispatchEvent(new w.Event('change')); q('[data-lv-begin]').click(); },
		put(text) { q('[data-lv-input]').value = text; q('[data-lv-put]').click(); },
		finish() { q('[data-lv-end]').click(); q('[data-lv-save]').click(); },
		close() { w.dispatchEvent(new w.Event('pagehide')); dom.window.close(); }
	};
}
(async () => {
	let t = setup(); await wait(); t.begin();
	t.tick(5); t.put('<img src=x onerror=alert(1)> тревога'); t.q('[data-lv-empty]').click();
	assert.equal(t.q('.lv-leaf span').textContent, '<img src=x onerror=alert(1)> тревога');
	assert.equal(t.q('.lv-leaf img'), null);
	t.q('[data-lv-pause]').click(); t.tick(30); t.q('[data-lv-pause]').click(); t.tick(3);
	t.visible(false); t.tick(50); t.visible(true); await wait(); t.tick(20);
	assert.equal(t.q('[data-lv-pause]').textContent, 'Продолжить');
	t.q('[data-lv-pause]').click(); t.tick(2); t.finish(); t.q('[data-lv-save]').click(); await wait(); await wait();
	assert.equal(t.rows.size, 1);
	let record = Array.from(t.rows.values())[0];
	assert.equal(record.data.duration, 10);
	assert.equal(record.data.count, 2); assert.equal(record.data.empty, 1);
	assert.deepEqual(record.data.texts, []); assert.equal(record.data.saveText, false);
	assert.equal(record.data.change, 'skip');
	assert.match(t.q('[data-lv-status]').textContent, /сохранён/);
	console.log('PASS optional evaluation, no text by default, active duration, pause/hidden/manual resume and single save');
	t.q('[data-lv-again]').click(); t.begin(true); t.put('Первая мысль'); t.put('Вторая мысль'); t.q('[data-lv-empty]').click(); t.tick(4);
	t.q('[data-lv-input]').value = 'Неотправленная мысль';
	t.q('[data-lv-end]').click(); assert.equal(t.q('[data-lv-run]').hidden, false); assert.match(t.q('[data-lv-input-status]').textContent, /осталась/);
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: record }));
	assert.equal(t.q('[data-lv-run]').hidden, true); assert.equal(t.q('[data-lv-past]').hidden, false);
	t.tick(40); t.q('[data-lv-close]').click(); assert.equal(t.q('[data-lv-input]').value, 'Неотправленная мысль');
	t.put('Неотправленная мысль'); t.tick(2); t.q('[data-lv-end]').click();
	t.q('[data-lv-change="harder"]').click(); t.q('[data-lv-note]').value = '<script>alert(1)</script>';
	t.q('[data-lv-save]').click(); await wait(); await wait();
	record = Array.from(t.rows.values())[1];
	assert.equal(record.data.duration, 6); assert.equal(record.data.change, 'harder');
	assert.deepEqual(record.data.texts, ['Первая мысль', 'Вторая мысль', 'Неотправленная мысль']);
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: record }));
	assert.equal(t.q('[data-lv-past-note]').textContent, '<script>alert(1)</script>');
	assert.equal(t.q('[data-lv-past] script'), null);
	assert.equal(t.q('[data-lv-past-texts]').children.length, 3);
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-deleted', { detail: { id: record.id, sid: record.sid } }));
	assert.equal(t.q('[data-lv-past]').hidden, true); assert.equal(t.q('[data-lv-start]').hidden, false);
	console.log('PASS full retained texts, safe output, input preserved across history, history excluded from time and delete clears result');
	t.close();
	t = setup(); await wait(); t.begin(true);
	t.put('я'.repeat(201)); assert.match(t.q('[data-lv-input-status]').textContent, /200/); assert.equal(t.q('[data-lv-input]').value.length, 201);
	t.q('[data-lv-input]').value = '';
	for (let i = 0; i < 201; i++) t.q('[data-lv-empty]').click();
	assert.equal(t.q('[data-lv-count]').textContent, 'Листьев: 200');
	assert.match(t.q('[data-lv-input-status]').textContent, /200/);
	assert.ok(t.q('[data-lv-leaves]').children.length <= 12);
	t.tick(1); t.finish(); await wait(); await wait(); assert.equal(Array.from(t.rows.values())[0].data.count, 200);
	console.log('PASS explicit limits with no silent loss and bounded visual nodes'); t.close();
	t = setup(); await wait(); t.begin(true); t.put('Личный текст'); t.tick(1);
	t.fixture.offline = true; t.finish(); await wait();
	assert.equal(t.pending.size, 1); assert.equal(t.rows.size, 0);
	t.fixture.offline = false; t.fixture.drop = true; t.w.dispatchEvent(new t.w.Event('online')); await wait();
	assert.equal(t.rows.size, 1); assert.equal(t.pending.size, 1);
	t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait();
	assert.equal(t.rows.size, 1); assert.equal(t.pending.size, 0);
	assert.equal(new Set(t.calls.filter(c => c.action === 'exw_history_save').map(c => c.sid)).size, 1);
	console.log('PASS offline queue and lost-response retry without duplicate'); t.close();
	t = setup(); await wait(); t.begin(); t.put('Мысль'); t.tick(1); t.finish(); await wait(); await wait();
	t.q('[data-history]').open = true;
	t.q('.exw-history__delete').click();
	assert.equal(t.q('.exw-history__confirm').hidden, false);
	t.q('.exw-history__confirm button:last-child').click();
	assert.equal(t.q('.exw-history__confirm').hidden, true);
	assert.equal(Array.from(t.rows.values())[0].deleted, undefined);
	t.q('.exw-history__delete').click(); t.q('.exw-history__confirm button').click(); await wait(); await wait();
	assert.equal(Array.from(t.rows.values())[0].deleted, true);
	assert.equal(t.q('[data-history-list]').children.length, 0);
	assert.equal(t.q('[data-lv-start]').hidden, false);
	console.log('PASS real shared delete confirmation, cancellation and removal'); t.close();
	t = setup(); await wait(); t.begin(true); t.put('Не показывать другому аккаунту'); t.q('[data-lv-input]').value = 'Черновик';
	t.fixture.user = 43; t.w.dispatchEvent(new t.w.PageTransitionEvent('pageshow', { persisted: true })); await wait();
	assert.equal(t.q('[data-lv-input]').value, '');
	assert.equal(t.q('[data-lv-begin]').disabled, true);
	assert.equal(t.q('[data-lv-leaves]').children.length, 0);
	assert.equal(t.q('[data-history-list]').children.length, 0);
	assert.equal(t.q('[data-lv-past-texts]').children.length, 0);
	console.log('PASS bfcache account verification clears private inputs, leaf labels and history'); t.close();
	t = setup(0); await wait(); t.begin(); t.put('Можно пройти без входа'); t.tick(1); t.finish(); await wait();
	assert.equal(t.rows.size, 0); assert.equal(t.pending.size, 0); assert.match(t.q('[data-lv-status]').textContent, /войти|войди/);
	assert.equal(t.q('[data-lv-save]').disabled, false);
	console.log('PASS guest practice works without saving history'); t.close();
})().catch(error => { console.error(error); process.exit(1); });
