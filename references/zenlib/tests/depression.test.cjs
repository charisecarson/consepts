const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const render = widget => execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'depression.test.php'), '--render', widget], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 30));
function setup(widget, user = 42, draft = null) {
	const markup = render(widget), practice = 3000;
	const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/test-na-depressiyu/', runScripts: 'outside-only', pretendToBeVisual: true });
	const w = dom.window, fixture = { user, offline: false, drop: false, quota: false };
	if (draft) w.localStorage.setItem('exw-draft:42:3000', JSON.stringify(draft));
 const errors=[]; w.addEventListener('error', e=>errors.push(e.error));
 const rows = new Map(), pending = new Map(), calls = [];
	let frame, now = 0, hidden = false, sequence = 0;
 const config = JSON.parse(execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'depression.test.php'), '--data'], {encoding:'utf8'}));
 let plan = {revision:0,items:[],source:null,mutation:''};
 w.EXW_SUPPORT = {ajax:'/ajax'}; w.EXW_DEPRESSION=config;
	Object.defineProperty(w.document, 'hidden', { get: () => hidden });
	w.performance.now = () => now;
	w.Date.now = () => Date.now() + now;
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
 if (action === 'exw_support_plan_bootstrap') data={auth:!!fixture.user,user:fixture.user,nonce:'nonce',plan,actions:config.actions};
 else if (action === 'exw_support_plan_save') { const change=JSON.parse(p.get('data')); if(change.revision!==plan.revision && change.mutation!==plan.mutation) return {ok:false,json:async()=>({success:false,data:{code:'conflict'}})}; if(change.mutation!==plan.mutation) { const row=Array.from(rows.values()).find(x=>x.sid===change.sid); plan={revision:plan.revision+1,mutation:change.mutation,source:plan.source,items:change.mode==='from-test'?row.data.selected.map(key=>({key,done:false})):change.mode==='remove'?[]:change.items}; } data={plan}; }
 else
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
	for (const file of widget === 'home' ? ['depression/support-plan.js'] : ['common.js','history.js','depression/support-plan.js','depression/exw-depression.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
	w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
	const root = w.document.querySelector(widget === 'home' ? '[data-support-plan]' : '[data-exw="depression"]'), q = s => root.querySelector(s);
	return {
		w, root, q, fixture, rows, pending, calls, errors, getPlan:()=>plan, setPlan:p=>{plan=p;},
		close() { assert.equal(errors.length,0,errors[0]?.stack); w.dispatchEvent(new w.Event('pagehide')); dom.window.close(); }
	};
}

const answer = async (t, n) => { t.q('[data-dp-options]').querySelectorAll('button')[n].click(); await new Promise(r=>setTimeout(r,370)); };
(async () => {
 let t=setup('depression'); await wait(); await wait();
 assert.ok(t.q('[data-dp-chat]').textContent.includes('Снижение интереса'));
 await answer(t,2); await answer(t,1); await answer(t,3);
 const replies=t.root.querySelectorAll('.dp-reply'); replies[0].click(); await answer(t,0);
 assert.ok(t.q('[data-dp-step]').textContent.includes('2 из 9')); await answer(t,1); await answer(t,0);
 for(let i=3;i<9;i++) await answer(t,0); await answer(t,1);
 assert.equal(t.q('[data-dp-result]').hidden,false); assert.equal(t.q('[data-dp-score]').textContent,'1');
 assert.equal(t.q('[data-dp-title]').textContent,'Минимальная выраженность симптомов');
 assert.equal(t.q('[data-dp-recs]').children.length,4);
 const pick=t.root.querySelector('[data-dp-select]'); pick.click(); const key=pick.dataset.dpSelect;
 t.q('[data-dp-save]').click(); await wait();await wait();await wait();
 assert.equal(t.rows.size,1); assert.deepEqual(Array.from(t.rows.values())[0].data.selected,[key]);
 assert.equal(t.q('[data-dp-plan]').disabled,false);t.q('[data-dp-plan]').click();await wait();await wait();
 assert.equal(t.getPlan().items[0].key,key);
 t.setPlan({...t.getPlan(),items:[{key:'water',done:true}]}); t.root.dispatchEvent(new t.w.CustomEvent('exw:history-open',{detail:Array.from(t.rows.values())[0]})); await wait();
 t.q('[data-dp-plan]').click();assert.equal(t.q('[data-dp-confirm]').hidden,false);assert.equal(t.getPlan().items[0].key,'water');t.q('[data-dp-cancel]').click();
 t.q('[data-dp-new]').click(); for(let i=0;i<9;i++) await answer(t,3); await answer(t,3);await answer(t,1);await answer(t,1);
 assert.equal(t.q('[data-dp-score]').textContent,'27');assert.equal(t.q('[data-dp-recs]').children.length,3);assert.ok(t.q('[data-dp-title]').textContent.startsWith('Тяжёлая'));
 t.w.dispatchEvent(new t.w.Event('pagehide'));t.w.dispatchEvent(new t.w.Event('pageshow'));await wait();await wait();assert.equal(t.q('[data-dp-result]').hidden,false);
 t.fixture.user=43;t.w.dispatchEvent(new t.w.Event('pagehide'));t.w.dispatchEvent(new t.w.Event('pageshow'));await wait();await wait();assert.equal(t.q('[data-dp-result]').hidden,true);assert.equal(t.q('[data-dp-answers]').textContent,'');t.close();
 t=setup('home'); t.setPlan({revision:2,items:[{key:'water',done:false}],source:null,mutation:''}); t.w.dispatchEvent(new t.w.Event('pageshow')); await wait();await wait();
 assert.equal(t.root.hidden,false);t.q('[data-support-items] input').click();await wait();await wait();assert.equal(t.getPlan().items[0].done,true);
 t.q('[data-support-edit]').click(); const buttons=Array.from(t.q('[data-support-editor]').querySelectorAll('button'));buttons.find(b=>b.textContent.includes('Своё')).click();
 const input=t.q('[data-support-editor] input[type=text]');input.value='<img src=x onerror=alert(1)>';input.dispatchEvent(new t.w.Event('input'));
 Array.from(t.q('[data-support-editor]').querySelectorAll('button')).find(b=>b.textContent==='Сохранить').click();await wait();await wait();assert.equal(t.q('[data-support-items] img'),null);assert.ok(t.q('[data-support-items]').textContent.includes('<img'));
 t.q('[data-support-remove]').click();assert.equal(t.getPlan().items.length,2);t.q('[data-support-remove-yes]').click();await wait();await wait();assert.equal(t.root.hidden,true);t.close();
 t=setup('depression');await wait();await wait();await answer(t,2);await answer(t,1);
 const draft=JSON.parse(t.w.localStorage.getItem('exw-draft:42:3000')); t.close();t=setup('depression',42,draft);await wait();await wait();assert.ok(t.q('[data-dp-step]').textContent.includes('3 из 9'));assert.equal(t.root.querySelectorAll('.dp-reply').length,2);t.close();
 console.log('Depression DOM: dialogue, changed answers, conditional questions, score extremes, recommendations, snapshot, publish confirmation, home edits, account change and safe text passed.');
})().catch(error=>{console.error(error);process.exitCode=1;});
