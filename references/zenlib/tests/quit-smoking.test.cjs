const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = () => '<div class="exw exw--quit-smoking" data-exw="quit-smoking">' + fs.readFileSync(path.join(base, 'inc/ex-widgets/quit-smoking/exw-quit-smoking.php'), 'utf8') + '<details data-history><p data-history-status></p><ul data-history-list></ul><button data-history-more></button><button data-history-refresh></button><label data-history-selection><input data-history-selected type="checkbox"></label></details></div>';
const wait = () => new Promise(resolve => setTimeout(resolve, 30));
function setup(widget = 'quit-smoking', user = 42) {
	const dom = new JSDOM(markup(widget), { url: 'https://zenlib.example/ex/listya-na-reke/', runScripts: 'dangerously', pretendToBeVisual: true });
	const w = dom.window, fixture = { user, offline: false, drop: false, quota: false };
	const rows = new Map(), pending = new Map(), calls = [];
	let frames = [], now = 0, hidden = false, sequence = 0;
	Object.defineProperty(w.document, 'hidden', { get: () => hidden });
	w.performance.now = () => now;
	w.Date.now = () => 1800000000000 + now;
	w.requestAnimationFrame = fn => { frames.push(fn); return 1; };
	w.Element.prototype.animate = function () { return { cancel() {} }; };
	w.Element.prototype.scrollIntoView = function () {}; w.confirm = () => true;
	w.EXW_HISTORY = { ajax: '/ajax', practice: 2021, login: '/login' };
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
		if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'nonce', practice: 2021, selected: false };
		else if (action === 'exw_support_phrases') data = { phrases: Array.from(rows.values()).filter(row => row.user === fixture.user && !row.deleted && row.data.state.savePhrase && !row.unpinned).map(row => ({ id: row.id, text: row.data.state.friend })) };
		else if (action === 'exw_support_phrase_remove') { const row = Array.from(rows.values()).find(row => row.user === fixture.user && row.id === Number(p.get('id'))); row.unpinned = true; data = {}; }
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
	for (const file of ['common.js', 'history.js', 'support/session.js', widget + '/exw-' + widget + '.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
	w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
	const root = w.document.querySelector('[data-exw]'), q = s => root.querySelector(s);
	return {
		w, root, q, fixture, rows, pending, calls,
		tick(seconds) { for (let i = 0; i < seconds * 20; i++) { now += 50; frames.splice(0).forEach(fn => fn(now)); } },
		visible(value) { hidden = !value; w.document.dispatchEvent(new w.Event('visibilitychange')); },
		close() { w.dispatchEvent(new w.Event('pagehide')); dom.window.close(); }
	};
}
(async () => {
 let t = setup(); await wait(); await wait();
 assert.equal(t.q('.sp-scale [aria-pressed="true"]'), null);
 t.q('[data-qs-before] button').click();
 t.q('[data-qs-mode="breathe"]').click(); t.tick(4.1);
 assert.equal(t.q('[data-qs-phase]').textContent, 'Выдох');
 const transform = t.q('[data-qs-orb]').style.transform;
 t.visible(false); t.tick(20); assert.equal(t.q('[data-qs-orb]').style.transform, transform);
 t.visible(true); await wait(); t.tick(6.1); assert.equal(t.q('[data-qs-phase]').textContent, 'Вдох');
 t.q('[data-qs-mode="hands"]').click(); t.q('.qs-bubble').click();
 t.q('[data-qs-squeeze]').dispatchEvent(new t.w.KeyboardEvent('keydown', { key: ' ', bubbles: true }));
 assert.ok(t.q('[data-qs-squeeze]').classList.contains('is-down'));
 t.q('[data-qs-squeeze]').dispatchEvent(new t.w.KeyboardEvent('keyup', { key: ' ', bubbles: true }));
 t.q('[data-qs-end]').click(); t.q('[data-qs-after]').querySelectorAll('button')[3].click();
 assert.match(t.q('[data-qs-result]').textContent, /сильнее на 3/);
 const note = '<img src=x onerror=alert(1)>'; t.q('[data-qs-note]').value = note;
 t.tick(2); t.q('[data-qs-save]').click(); await wait(); await wait();
 assert.equal(t.rows.size, 1); const record = Array.from(t.rows.values())[0];
 assert.equal(record.data.state.before, 0); assert.equal(record.data.state.after, 3);
 assert.deepEqual(record.data.state.activities, ['breathe', 'hands', 'bubbles', 'squeeze']);
 assert.equal(record.data.state.note, note); assert.ok(record.data.duration >= 12 && record.data.duration <= 13);
 t.q('[data-qs-save]').click(); await wait(); assert.equal(t.rows.size, 1);
 t.q('[data-sp-again]').click(); t.q('[data-qs-mode="hands"]').click(); t.q('[data-qs-end]').click();
 t.q('[data-qs-note]').value = 'Черновик'; t.tick(2);
 t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: record }));
 assert.equal(t.q('[data-sp-past-body] img'), null); assert.match(t.q('[data-sp-past-body]').textContent, /<img/);
 t.tick(40); t.q('[data-sp-close]').click(); assert.equal(t.q('[data-qs-note]').value, 'Черновик');
 t.q('[data-qs-save]').click(); await wait(); await wait();
 const second = Array.from(t.rows.values())[1]; assert.equal(second.data.state.before, null); assert.equal(second.data.state.after, null); assert.equal(second.data.duration, 2);
 t.q('[data-history-list] .exw-history__delete').click(); t.q('[data-history-list] .exw-history__confirm button').click(); await wait(); await wait();
 assert.ok(Array.from(t.rows.values()).some(r => r.deleted));
 t.q('[data-sp-again]').click(); t.q('[data-qs-mode="hands"]').click(); t.q('[data-qs-end]').click(); t.q('[data-qs-note]').value = 'private';
 t.fixture.user = 43; t.w.dispatchEvent(new t.w.PageTransitionEvent('pageshow', { persisted: true })); await wait();
 assert.equal(t.q('[data-qs-note]').value, ''); assert.ok(t.q('[data-sp-work]').disabled); t.close();
 t = setup(); await wait(); await wait(); t.q('[data-qs-mode="hands"]').click();
 for (const b of t.root.querySelectorAll('.qs-bubble')) b.click(); t.tick(0.5);
 assert.equal(t.root.querySelectorAll('.qs-bubble[aria-pressed="false"]').length, 10);
 t.q('[data-qs-end]').click(); t.fixture.offline = true; t.q('[data-qs-save]').click(); await wait(); await wait(); assert.equal(t.pending.size, 1);
 t.fixture.offline = false; t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait(); assert.equal(t.rows.size, 1); assert.equal(t.pending.size, 0); t.close();
 t = setup(); await wait(); await wait(); t.q('[data-qs-mode="breathe"]').click(); t.q('[data-qs-end]').click(); t.fixture.drop = true;
 t.q('[data-qs-save]').click(); await wait(); await wait(); t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait(); assert.equal(t.rows.size, 1); t.close();
 console.log('quit-smoking DOM: phases, optional/zero scores, stronger urge, input preservation, safe history, duration, hands, queue/retry, deletion/account clearing passed');
})().catch(e => { console.error(e); process.exit(1); });
