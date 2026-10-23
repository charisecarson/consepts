const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'idea-bank.test.php'), '--', '--render'], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 45));

function setup(user = 42) {
	const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/banka-idej/', runScripts: 'outside-only', pretendToBeVisual: true });
	const w = dom.window, rows = [], calls = [];
	const fixture = { user, offline: false, drop: false };
	const timeout = w.setTimeout.bind(w);
	w.setTimeout = (fn, ms) => timeout(fn, ms === 1600 ? 15 : ms === 2000 ? 20 : ms);
	w.HTMLElement.prototype.scrollIntoView = function () {};
	w.EXW_HISTORY = { ajax: '/wp-admin/admin-ajax.php', practice: 23, login: '/login' };
	w.fetch = async (url, options) => {
		const form = options.body, action = form.get('action');
		calls.push({ action, user: fixture.user, sid: form.get('sid') });
		if (fixture.offline) throw Error('network');
		let data;
		if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'test', practice: 23, selected: false };
		else if (action === 'exw_history_list') {
			const own = rows.filter(item => item.user === fixture.user);
			data = { items: own, total: own.length, more: false };
		} else if (action === 'exw_history_save') {
			let item = rows.find(row => row.sid === form.get('sid') && row.user === fixture.user);
			if (!item) {
				const record = JSON.parse(form.get('data'));
				item = { id: rows.length + 1, sid: form.get('sid'), user: fixture.user, date: '8 октября 2026', data: { ...record, status: 'waiting', ready_at: record.ended + record.days * 86400 } };
				rows.unshift(item);
			}
			if (fixture.drop) { fixture.drop = false; throw Error('lost response'); }
			data = { id: item.id };
		} else if (action === 'exw_idea_bank_decide') {
			const item = rows.find(row => row.id === Number(form.get('id')) && row.user === fixture.user);
			assert.ok(item);
			item.data.status = form.get('status');
			data = { id: item.id, data: item.data };
		} else if (action === 'exw_history_select') data = { selected: form.get('selected') === '1' };
		else throw Error(action);
		return { ok: true, json: async () => ({ success: true, data }) };
	};
	for (const file of ['common.js', 'history.js', 'idea-bank/exw-idea-bank.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
	w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
	const root = w.document.querySelector('[data-exw]');
	const q = selector => root.querySelector(selector);
	const input = text => { q('[data-ib-text]').value = text; q('[data-ib-text]').dispatchEvent(new w.Event('input')); };
	const submit = () => q('[data-ib-form]').dispatchEvent(new w.Event('submit', { cancelable: true }));
	return { dom, w, root, q, rows, calls, fixture, input, submit };
}

(async () => {
	let t = setup(); await wait();
	assert.equal(t.q('[data-ib-place]').disabled, true);
	t.input('Идея <img src=x onerror=alert(1)>');
	t.q('[data-ib-note]').value = 'Своя заметка';
	t.q('input[value="7"]').checked = true;
	t.submit(); t.submit(); await wait();
	assert.equal(t.rows.length, 1);
	assert.equal(t.rows[0].data.days, 7);
	assert.equal(t.q('[data-ib-text]').value, '');
	assert.equal(t.q('[data-ib-count]').textContent, '· 1');
	assert.match(t.q('[data-ib-message]').textContent, /сохранена/);
	t.q('[data-ib-open]').click();
	assert.equal(t.q('[data-history]').open, true);
	t.q('[data-history-list] button').click();
	assert.equal(t.q('[data-ib-reading]').hidden, false);
	assert.equal(t.q('[data-ib-read-text]').textContent, t.rows[0].data.text);
	assert.equal(t.q('[data-ib-read-text] img'), null);
	assert.equal(t.q('[data-ib-read-note]').textContent, 'Своя заметка');
	t.q('[data-ib-status="active"]').click(); t.q('[data-ib-status="released"]').click(); await wait();
	assert.equal(t.rows[0].data.status, 'active');
	assert.equal(t.calls.filter(call => call.action === 'exw_idea_bank_decide').length, 1);
	t.q('[data-ib-status="released"]').click(); await wait();
	assert.equal(t.rows[0].data.status, 'released');
	assert.equal(t.rows[0].data.text, 'Идея <img src=x onerror=alert(1)>');
	t.fixture.drop = true; t.input('Повтор с тем же UUID'); t.submit(); await wait(); await wait();
	assert.equal(t.rows.length, 2);
	const retry = t.calls.filter(call => call.action === 'exw_history_save' && call.sid === t.rows[0].sid);
	assert.equal(retry.length, 2);
	t.q('[data-history-list] button').click();
	t.fixture.user = 43; t.q('[data-ib-status="active"]').click(); await wait();
	assert.equal(t.q('[data-ib-reading]').hidden, true);
	assert.equal(t.q('[data-ib-read-text]').textContent, '');
	assert.equal(t.q('[data-history-list]').children.length, 0);
	assert.equal(t.q('[data-ib-place]').disabled, true);
	assert.equal(t.q('[data-ib-count]').textContent, '');
	t.dom.window.close();
	t = setup(0); await wait(); t.input('Гость'); t.submit(); await wait();
	assert.equal(t.rows.length, 0);
	assert.equal(t.q('[data-ib-place]').disabled, true);
	t.dom.window.close();
	console.log('PASS idea-bank DOM: real PHP markup, one save, delays, jar count, private list, safe text, decisions, UUID retry, account switch and guests');
})().catch(error => { console.error(error); process.exitCode = 1; });
