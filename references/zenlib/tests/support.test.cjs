const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = widget => execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'support.test.php'), '--render', ...(widget === 'guilt-compass' ? ['--guilt'] : [])], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 30));
function setup(widget = 'self-compassion', user = 42) {
	const dom = new JSDOM(markup(widget), { url: 'https://zenlib.example/ex/listya-na-reke/', runScripts: 'dangerously', pretendToBeVisual: true });
	const w = dom.window, fixture = { user, offline: false, drop: false, quota: false };
	const rows = new Map(), pending = new Map(), calls = [];
	let frame, now = 0, hidden = false, sequence = 0;
	Object.defineProperty(w.document, 'hidden', { get: () => hidden });
	w.performance.now = () => now;
	w.Date.now = () => 1800000000000 + now;
	w.requestAnimationFrame = fn => { frame = fn; return 1; };
	w.Element.prototype.animate = function () { return { cancel() {} }; };
	w.Element.prototype.scrollIntoView = function () {}; w.confirm = () => true;
	w.EXW_HISTORY = { ajax: '/ajax', practice: widget === 'self-compassion' ? 2011 : 2009, login: '/login' };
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
		if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'nonce', practice: widget === 'self-compassion' ? 2011 : 2009, selected: false };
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
		tick(seconds) { for (let i = 0; i < seconds; i++) { now += 1000; frame(now); } },
		visible(value) { hidden = !value; w.document.dispatchEvent(new w.Event('visibilitychange')); },
		close() { w.dispatchEvent(new w.Event('pagehide')); dom.window.close(); }
	};
}
(async () => {
	let t = setup(); await wait(); await wait();
	assert.equal(t.q('[data-next]').disabled, true);
	assert.equal(t.q('.sp-scale [aria-pressed="true"]'), null);
	t.q('#sp-critic').value = '<img src=x onerror=alert(1)> Не справляюсь';
	t.q('#sp-critic').dispatchEvent(new t.w.Event('input', { bubbles: true }));
	t.q('.sp-scale button').click(); t.q('[data-next]').click();
	assert.equal(t.q('.critic-quote img'), null);
	t.q('[data-h="2"]').click(); assert.match(t.q('#sp-friend').value, /Устать/);
	t.q('[data-prev]').click(); assert.match(t.q('#sp-critic').value, /Не справляюсь/);
	t.q('[data-next]').click(); assert.match(t.q('#sp-friend').value, /Устать/);
	t.q('[data-next]').click(); assert.equal(t.q('[data-later]').hidden, true);
	t.tick(2); t.visible(false); t.tick(30); assert.equal(t.q('[data-later]').hidden, true);
	t.visible(true); await wait(); t.tick(2); assert.equal(t.q('[data-later]').hidden, false);
	t.q('[data-save]').click(); await wait(); await wait(); await wait();
	assert.equal(t.rows.size, 1); let record = Array.from(t.rows.values())[0];
	assert.equal(record.data.state.before, 0); assert.equal(record.data.state.after, null); assert.equal(record.data.state.savePhrase, true);
	assert.equal(record.data.duration, 4); assert.match(t.q('[data-sp-status]').textContent, /Сохранено/);
	assert.match(t.q('[data-sp-phrases]').textContent, /Устать/);
	t.q('[data-sp-phrases] button').click(); await wait(); await wait();
	assert.equal(Array.from(t.rows.values())[0].deleted, undefined); assert.equal(t.q('[data-sp-saved]').hidden, true);
	t.q('[data-sp-again]').click(); t.q('#sp-critic').value = 'Новая мысль'; t.q('#sp-critic').dispatchEvent(new t.w.Event('input', { bubbles: true }));
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: record }));
	assert.equal(t.q('[data-sp-work]').hidden, true); assert.equal(t.q('[data-sp-past-body] img'), null);
	t.tick(25); t.q('[data-sp-close]').click(); assert.equal(t.q('#sp-critic').value, 'Новая мысль');
	t.q('[data-history-list] .exw-history__delete').click(); t.q('[data-history-list] .exw-history__confirm button').click(); await wait(); await wait();
	assert.equal(Array.from(t.rows.values())[0].deleted, true);
	t.fixture.user = 43; t.w.dispatchEvent(new t.w.PageTransitionEvent('pageshow', { persisted: true })); await wait();
	assert.equal(t.q('#sp-critic').value, ''); assert.equal(t.q('[data-sp-work]').disabled, true);
	assert.match(t.q('[data-sp-status]').textContent, /Аккаунт изменился/); t.close();
	console.log('PASS voice: source flow, no score preselection, safe text, back/edit, active reveal, phrase removal preserves history, account privacy');
	for (const [answers, result] of [[[1], 'shame'], [[0, 1], 'other'], [[0, 0, 0, 0], 'fix'], [[0, 0, 1, 2], 'past']]) {
		t = setup('guilt-compass'); await wait(); await wait(); t.q('[data-next]').click();
		for (const answer of answers) { t.q('[data-a="' + answer + '"]').click(); t.tick(1); }
		assert.equal(t.q('h2').textContent, t.w.EXW_SUPPORT.results[result].title);
		if (t.q('#sp-step')) t.q('#sp-step').value = '<script>test</script>';
		t.q('[data-done]').click(); await wait(); await wait();
		record = Array.from(t.rows.values())[0]; assert.equal(record.data.state.result, result); assert.deepEqual(record.data.state.answers, answers);
		t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open', { detail: record }));
		assert.equal(t.q('[data-sp-past-body] script'), null); assert.equal(t.q('[data-sp-past-body]').querySelectorAll('h4').length, answers.length + (result === 'shame' ? 0 : 1)); t.close();
	}
	console.log('PASS compass: all four server-compatible routes, optional situation, full answer history and safe result');
	t = setup('guilt-compass'); await wait(); await wait();
	t.q('#sp-situation').value = 'Ситуация'; t.q('[data-next]').click(); t.q('[data-a="0"]').click(); t.tick(1);
	t.q('[data-prev]').click(); assert.match(t.q('h2').textContent, /О чём/); t.q('[data-a="1"]').click(); t.tick(1);
	assert.equal(t.q('h2').textContent, 'Стыд за себя'); t.q('[data-done]').click(); await wait(); await wait();
	assert.deepEqual(Array.from(t.rows.values())[0].data.state.answers, [1]); t.close();
	console.log('PASS changing a branch discards obsolete answers');
	t = setup('guilt-compass'); await wait(); await wait(); t.q('[data-next]').click(); t.q('[data-a="1"]').click(); t.tick(1);
	t.fixture.offline = true; t.q('[data-done]').click(); await wait(); await wait();
	assert.equal(t.rows.size, 0); assert.equal(t.pending.size, 1); t.fixture.offline = false; t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait(); await wait();
	assert.equal(t.rows.size, 1); assert.equal(t.pending.size, 0); t.close();
	console.log('PASS offline queue and same UUID retry');
	t = setup('guilt-compass', 0); await wait(); t.q('[data-next]').click(); t.q('[data-a="1"]').click(); t.tick(1); t.q('[data-done]').click(); await wait();
	assert.equal(t.rows.size, 0); assert.match(t.q('[data-sp-status]').textContent, /Войди/); t.close();
	console.log('PASS guest can practice without private save');
	console.log('support DOM: OK');
})().catch(error => { console.error(error); process.exitCode = 1; });
