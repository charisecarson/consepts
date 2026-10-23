const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const render = widget => execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'evening.test.php'), '--render', widget], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 30));
function setup(widget, user = 42) {
	const markup = render(widget), practice = { pmr: 34, heavy: 1820, shuffle: 1822, evening: 2001 }[widget];
	const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/razryad-dlya-tela/', runScripts: 'outside-only', pretendToBeVisual: true });
	const w = dom.window, fixture = { user, offline: false, drop: false, quota: false };
	const rows = new Map(), pending = new Map(), calls = [];
	let frame, now = 0, hidden = false, sequence = 0;
	Object.defineProperty(w.document, 'hidden', { get: () => hidden });
	w.performance.now = () => now;
	w.Date.now = () => 1800000000000 + now;
	w.requestAnimationFrame = fn => { frame = fn; return 1; };
	w.Element.prototype.animate = function () { return { cancel() {}, pause() {}, play() {} }; };
	w.Element.prototype.scrollIntoView = function () {};
	w.EXW_HISTORY = { ajax: '/ajax', practice: practice, login: '/login' };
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
		if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'nonce', practice: practice, selected: false };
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
	for (const file of ['common.js', 'history.js', 'evening/session.js', widget + '/exw-' + widget + '.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
	w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
	const root = w.document.querySelector('[data-exw="' + widget + '"]'), q = s => root.querySelector(s);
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
	for (const [widget, duration] of [['pmr',126], ['heavy',295], ['shuffle',600]]) {
		let t = setup(widget); await wait(); t.begin();
		const initial = t.q('[data-sh-title]').textContent;
		t.tick(widget === 'pmr' ? 3 : widget === 'heavy' ? 30 : 11);
		assert.notEqual(t.q('[data-sh-title]').textContent, initial);
		if (widget === 'pmr') assert.equal(t.q('.zone[data-z="hands"]').classList.contains('on'), true);
		t.q('[data-sh-pause]').click(); const count = t.q('[data-sh-count]').textContent;
		t.tick(20); assert.equal(t.q('[data-sh-count]').textContent,count);
		t.q('[data-sh-pause]').click();
		t.visible(false);t.tick(20);t.visible(true);await wait();assert.equal(t.q('[data-sh-pause]').getAttribute('aria-label'),'Продолжить');
		t.q('[data-sh-pause]').click();t.tick(duration);assert.equal(t.q('[data-sh-result]').hidden,false);
		t.q('[data-sh-note]').value='<img src=x onerror=alert(1)>';t.q('[data-sh-save]').click();await wait();await wait();
		assert.equal(t.rows.size,1); const row=Array.from(t.rows.values())[0];assert.equal(row.data.duration,duration);assert.equal(row.data.widget,widget);assert.equal(row.data.completed,true);
		t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open',{detail:row}));assert.equal(t.q('[data-sh-past-note]').textContent,row.data.note);assert.equal(t.q('[data-sh-past-note] img'),null);
		t.q('[data-sh-close]').click();t.q('[data-sh-again]').click();t.begin();t.tick(4);t.finish();await wait();await wait();assert.equal(t.rows.size,2);assert.equal(Array.from(t.rows.values())[1].data.completed,false);
		t.close();
	}
	let nav=setup('pmr'); await wait(); nav.begin(); nav.q('[data-sh-next]').click(); assert.ok(nav.q('[data-sh-description]').textContent.startsWith('Руки.')); nav.q('[data-sh-prev]').click(); assert.ok(nav.q('[data-sh-description]').textContent.startsWith('Кисти.')); for(let i=0;i<7;i++) nav.q('[data-sh-next]').click(); nav.q('[data-sh-save]').click(); await wait(); await wait(); assert.equal(Array.from(nav.rows.values())[0].data.step,20); nav.close();
	let t=setup('evening');await wait();t.begin();t.tick(4);t.q('[data-ev-next]').click();assert.equal(t.q('[data-sh-title]').textContent,'Что сегодня получилось?');
	const fields=t.root.querySelectorAll('[data-ev-done-input]'); fields[0].value='<script>alert(1)</script>';fields[1].value='Поела';
	t.q('[data-ev-next]').click();assert.equal(t.q('[data-sh-title]').textContent,'Что отпускаю?');t.q('[data-ev-release-input]').value='Несделанное';t.q('[data-ev-next]').click();
	t.q('[data-ev-tomorrow-input]').value='Прогулка';t.q('[data-sh-prev]').click();assert.equal(t.q('[data-ev-release-input]').value,'Несделанное');t.q('[data-ev-next]').click();assert.equal(t.q('[data-ev-tomorrow-input]').value,'Прогулка');
	t.q('[data-ev-next]').click();assert.equal(t.q('[data-sh-title]').textContent,'Выдохни день');t.tick(30);assert.equal(t.q('[data-sh-result-title]').textContent,'День закрыт');assert.equal(t.q('[data-ev-summary] script'),null);assert.ok(t.q('[data-ev-summary]').textContent.includes('<script>'));
	t.fixture.drop=true;t.q('[data-sh-save]').click();await wait();await wait();assert.equal(t.rows.size,1);const row=Array.from(t.rows.values())[0];assert.deepEqual(row.data.done,['<script>alert(1)</script>','Поела']);assert.equal(row.data.release,'Несделанное');assert.equal(row.data.tomorrow,'Прогулка');
	t.w.dispatchEvent(new t.w.Event('online'));await wait();await wait();assert.equal(t.rows.size,1);assert.ok(t.calls.filter(c=>c.action==='exw_history_save').every(c=>c.sid===row.sid));
	t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open',{detail:row}));assert.ok(t.q('[data-ev-past-summary]').textContent.includes('Прогулка'));assert.equal(t.q('[data-ev-past-summary] script'),null);t.q('[data-sh-close]').click();
	t.q('[data-sh-again]').click();t.begin();t.root.querySelector('[data-ev-done-input]').value='Текущее';t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open',{detail:row}));t.tick(20);t.q('[data-sh-close]').click();assert.equal(t.root.querySelector('[data-ev-done-input]').value,'Текущее');t.q('[data-sh-pause]').click();t.q('[data-ev-next]').click();t.q('[data-ev-skip]').click();t.q('[data-ev-skip]').click();t.tick(30);t.q('[data-sh-save]').click();await wait();await wait();assert.equal(t.rows.size,2);assert.equal(Array.from(t.rows.values())[1].data.release,'');
	t.fixture.user=43;t.w.dispatchEvent(new t.w.PageTransitionEvent('pageshow',{persisted:true}));await wait();assert.equal(t.q('[data-sh-begin]').disabled,true);assert.equal(t.root.querySelector('[data-ev-done-input]').value,'');assert.equal(t.q('[data-ev-past-summary]').textContent,'');t.close();
	t=setup('heavy');await wait();t.fixture.offline=true;t.begin();t.tick(5);t.finish();await wait();await wait();assert.equal(t.rows.size,0);assert.equal(t.pending.size,1);t.fixture.offline=false;t.w.dispatchEvent(new t.w.Event('online'));await wait();await wait();assert.equal(t.rows.size,1);assert.equal(t.pending.size,0);t.close();
	t=setup('shuffle',0);await wait();t.begin();t.tick(12);t.finish();await wait();assert.equal(t.rows.size,0);assert.equal(t.pending.size,0);t.close();
	console.log('Evening DOM: reference phases, timers, pause, visibility, ritual navigation, safe rendering, history, queue, UUID, account and guest passed.');
})().catch(error=>{console.error(error);process.exitCode=1;});
