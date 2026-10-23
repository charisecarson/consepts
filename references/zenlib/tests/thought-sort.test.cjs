const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'thought-sort.test.php'), '--', '--render'], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 70));
function setup(owner = 42, drafts = {}) {
 const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/vygruzit-mysli/', runScripts: 'outside-only', pretendToBeVisual: true });
 const w = dom.window, rows = [], calls = [], plans = new Map();
 let now = 0, hidden = false, offline = false, lost = false, nextOwner = owner;
 w.performance.now = () => now; w.Date.now = () => Date.now() + now;
 Object.defineProperty(w.document, 'hidden', { get: () => hidden });
 w.HTMLElement.prototype.scrollIntoView = function () {};
 Object.entries(drafts).forEach(([key, value]) => w.localStorage.setItem(key, JSON.stringify(value)));
 w.document.queryCommandState = () => false; w.document.queryCommandValue = () => '';
 w.EXW_HISTORY = { ajax: '/ajax', practice: 2072, login: '/login' };
 w.eval(w.document.querySelector('script').textContent);
 w.fetch = async (url, options) => {
  const form = options.body, action = form.get('action'); calls.push({ action, sid: form.get('sid') });
  if (offline) throw Error('offline');
  let data;
  if (action === 'exw_history_bootstrap') data = { auth: !!nextOwner, user: nextOwner, nonce: 'nonce', practice: 2072, selected: false };
  else if (action === 'exw_history_list') { const own = rows.filter(item => item.user === nextOwner && !item.deleted); data = { items: own, total: own.length, more: false }; }
  else if (action === 'exw_history_save') {
   let item = rows.find(item => item.sid === form.get('sid') && item.user === nextOwner);
   if (!item) { item = { id: rows.length + 1, sid: form.get('sid'), user: nextOwner, date: '9 октября 2026', data: JSON.parse(form.get('data')) }; rows.push(item); }
   if (lost) { lost = false; throw Error('lost response'); } data = { id: item.id, deleted: !!item.deleted };
  } else if (action === 'exw_thought_sort_update') {
   const item = rows.find(item => item.sid === form.get('sid') && item.user === nextOwner && !item.deleted); assert.ok(item);
   const update = JSON.parse(form.get('data')); assert.equal(update.ended,item.data.ended); item.data=update;
   if (lost) { lost=false; throw Error('lost response'); } data={id:item.id,data:update};
  } else if (action === 'exw_history_delete') {
   const item=rows.find(item=>item.id===Number(form.get('id')) && item.user===nextOwner); assert.ok(item); item.deleted=true; data={id:item.id,sid:item.sid};
  } else if (action === 'exw_thought_sort_plan') {
   const sid = form.get('sid'); assert.ok(rows.find(item => item.sid === sid && item.user === nextOwner)); if (!plans.has(sid)) plans.set(sid, plans.size + 1); data = { id: plans.get(sid), url: '/checklist/' + plans.get(sid) };
  } else if (action === 'exw_history_select') data = { selected: form.get('selected') === '1' };
  else throw Error(action);
  return { ok: true, json: async () => ({ success: true, data }) };
 };
 for (const file of ['inc/ex-widgets/common.js', 'js/zl-rich.js', 'inc/ex-widgets/history.js', 'inc/ex-widgets/thought-sort/exw-thought-sort.js']) w.eval(fs.readFileSync(path.join(base, file), 'utf8'));
 w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
 const root = w.document.querySelector('[data-exw]'), q = selector => root.querySelector(selector);
 const click = selector => { assert.ok(q(selector), selector); q(selector).click(); };
 const input = text => { q('#th-input').value = text; q('#th-input').dispatchEvent(new w.Event('input', { bubbles: true })); };
 const choose = (key, value) => click('[data-group="' + key + '"] [data-v="' + value + '"]');
 const rate = (u, i, a) => { choose('u', u); choose('i', i); choose('a', a); };
 return { dom, w, root, q, click, input, choose, rate, rows, calls, plans, advance: sec => now += sec * 1000, visible: value => { hidden = !value; w.document.dispatchEvent(new w.Event('visibilitychange')); }, owner: value => nextOwner = value, offline: value => offline = value, lost: () => lost = true };
}
(async () => {
 const t = setup(); const { q, click, input, rate, choose, rows, calls, plans, w } = t;
 await wait();
 assert.equal(q('[data-act="start"]').disabled, true);
 for (const u of ['today', 'soon', 'week', 'later', 'none']) for (const i of ['high', 'mid', 'low']) for (const a of ['none', 'unknown', 'ways']) {
  click('[data-act="restart"]'); input('Проверка'); click('[data-act="start"]'); assert.equal(q('[data-act="next"]').disabled, true); rate(u, i, a);
  assert.equal(q('[data-th-steps]').hidden, a === 'none'); click('[data-act="next"]');
  const expected = a === 'none' ? 'out' : i === 'low' ? ['today','soon','week'].includes(u) ? 'quick' : 'drop' : ['today','soon','week'].includes(u) ? 'do' : 'plan';
  assert.ok(q('.th-num').classList.contains('th-q--' + expected), `${u}/${i}/${a}`);
  assert.equal(calls.filter(c => c.action === 'exw_history_save').length, 0);
 }
 click('[data-act="restart"]'); input(Array(16).fill('Мысль').join('\n')); assert.equal(q('[data-act="start"]').disabled, true); assert.match(q('[data-th-count]').textContent, /15/);
 input('Мысль <img src=x>\nНе в моей власти'); click('[data-act="start"]'); assert.equal(q('[data-th-thought] img'), null);
 rate('today','high','ways'); q('.zn-rich__area').innerHTML = '<p>Первый шаг</p><ul><li>Второй шаг</li></ul><p>Третий шаг</p>'; q('.zn-rich__area').dispatchEvent(new w.Event('input', { bubbles: true }));
 t.advance(10); t.visible(false); t.advance(100); t.visible(true); t.advance(5); click('[data-act="next"]'); rate('week','low','none'); t.advance(5); click('[data-act="next"]');
 assert.equal(q('[data-th-result] img'), null); assert.match(q('[data-th-result]').textContent,/Третий шаг/); assert.equal(q('[data-act="plan"]').disabled, true);
 click('[data-edit="0"]'); choose('u','soon'); click('[data-act="next"]'); t.advance(60); t.lost(); click('[data-act="finish"]'); click('[data-act="finish"]'); await wait();
 assert.equal(rows.length,1); assert.equal(rows[0].data.duration,20); assert.equal(rows[0].data.state.items[0].u,'soon'); assert.equal(rows[0].data.state.items.length,2); assert.equal(q('[data-edit]'),null); assert.equal(q('[data-act="plan"]').disabled,true);
 w.dispatchEvent(new w.Event('online')); await wait(); assert.equal(rows.length,1); assert.equal(q('[data-act="plan"]').disabled,false); assert.equal(calls.filter(c=>c.action==='exw_history_save').length,2);
 click('[data-act="plan"]'); await wait(); click('[data-act="plan"]'); await wait(); assert.equal(plans.size,1); assert.equal(q('[data-th-plan-link]').getAttribute('href'),'/checklist/1'); assert.equal(rows.length,1);
 assert.ok(q('[data-edit="0"]')); const originalTime=rows[0].data.ended;
 click('[data-edit="0"]'); choose('u','none'); click('[data-act="next"]'); assert.equal(q('[data-act="finish"]').disabled,false); assert.equal(q('[data-act="plan"]').disabled,true);
 t.offline(true); click('[data-act="finish"]'); await wait(); assert.equal(q('[data-act="finish"]').disabled,false); assert.equal(rows[0].data.state.items[0].u,'soon');
 t.offline(false); t.lost(); click('[data-act="finish"]'); await wait(); click('[data-act="finish"]'); await wait();
 assert.equal(rows.length,1); assert.equal(rows[0].data.state.items[0].u,'none'); assert.equal(rows[0].data.ended,originalTime); assert.equal(rows[0].data.duration,20); assert.ok(q('[data-edit="0"]')); assert.equal(plans.size,1);
 assert.match(q('[data-history-list]').textContent,/2 мысли/); assert.equal(q('[data-history-list] img'),null);
 click('[data-act="restart"]'); input('Новый черновик'); click('[data-act="start"]'); rate('later','mid','unknown');
 click('[data-history-list] button'); assert.equal(q('[data-th-form]').hidden,true); t.advance(50); assert.equal(q('[data-th-past-result] [data-edit]'),null); click('[data-act="past-plan"]'); await wait(); assert.equal(plans.size,1); click('[data-act="past-close"]');
 assert.equal(q('#th-input').value,'Новый черновик'); assert.ok(q('[data-screen="rate"]').classList.contains('is-active')); assert.equal(q('[data-group="a"] [data-v="unknown"]').getAttribute('aria-pressed'),'true');
 t.advance(7); click('[data-act="next"]'); click('[data-act="finish"]'); await wait(); assert.equal(rows[1].data.duration,7);
 const first=q('.exw-history__row'); first.querySelector('.exw-history__item').click(); assert.equal(q('[data-th-form]').hidden,true); first.querySelector('.exw-history__delete').click(); assert.equal(first.querySelector('.exw-history__confirm').hidden,false); first.querySelector('.exw-history__confirm button:last-child').click(); assert.equal(first.querySelector('.exw-history__confirm').hidden,true);
 first.querySelector('.exw-history__delete').click(); t.offline(true); first.querySelector('.exw-history__confirm button').click(); await wait(); assert.equal(rows[0].deleted,undefined); assert.equal(q('[data-history-list]').children.length,2);
 t.offline(false); first.querySelector('.exw-history__confirm button').click(); await wait(); assert.equal(rows[0].deleted,true); assert.equal(q('[data-history-list]').children.length,1); assert.equal(plans.size,1); assert.equal(q('[data-th-form]').hidden,false); assert.equal(q('[data-th-past]').hidden,true); assert.equal(q('#th-input').value,'Новый черновик');
 q('.exw-history__delete').click(); q('.exw-history__confirm button').click(); await wait(); assert.equal(rows[1].deleted,true); assert.equal(q('[data-history-list]').children.length,0); assert.equal(q('#th-input').value,'');
 click('[data-act="restart"]'); input('Секрет аккаунта'); t.owner(43); click('[data-history-refresh]'); await wait(); assert.equal(q('#th-input').value,''); assert.equal(q('[data-th-result]').children.length,0); assert.equal(q('[data-history-list]').children.length,0); assert.ok(w.localStorage.getItem('exw-draft:42:2072')); assert.equal(w.localStorage.getItem('exw-draft:43:2072'),null);
 t.dom.window.close();
 const restored=setup(43, { 'exw-draft:42:2072': { text: 'Секрет другого', ans: {} }, 'exw-draft:43:2072': { text: 'Мой черновик', ans: { '1|Мой черновик': { u:'week', i:'mid', a:'unknown', h:'<p>Шаг</p>' } } }, 'exw-thought-sort-v1': { text: 'Общий старый', ans: {} } }); await wait(); assert.equal(restored.q('#th-input').value,'Мой черновик'); restored.click('[data-act="start"]'); assert.ok(restored.q('[data-screen="result"]').classList.contains('is-active')); assert.match(restored.q('[data-th-result]').textContent,/Шаг/); restored.dom.window.close();
 const guest=setup(0, { 'exw-draft:42:2072': { text: 'Чужой секрет', ans:{} } }); await wait(); assert.equal(guest.q('#th-input').value,''); guest.input('Гостевая мысль'); guest.click('[data-act="start"]'); guest.rate('none','low','none'); guest.click('[data-act="next"]'); guest.click('[data-act="finish"]'); await wait(); assert.equal(guest.rows.length,0); assert.match(guest.q('[data-th-msg]').textContent,/Войди/); guest.dom.window.close();
 const offline=setup(); await wait(); offline.input('Офлайн'); offline.click('[data-act="start"]'); offline.rate('week','mid','unknown'); offline.click('[data-act="next"]'); offline.offline(true); offline.click('[data-act="finish"]'); await wait(); assert.equal(offline.rows.length,0); offline.offline(false); offline.w.dispatchEvent(new offline.w.Event('online')); await wait(); assert.equal(offline.rows.length,1);
 offline.click('[data-act="restart"]'); offline.input('До возврата'); offline.w.dispatchEvent(new offline.w.Event('pagehide')); assert.equal(offline.q('[data-th-form]').hidden,true); offline.owner(99); offline.w.dispatchEvent(new offline.w.PageTransitionEvent('pageshow',{persisted:true})); await wait(); assert.equal(offline.q('#th-input').value,''); offline.dom.window.close();
 console.log('PASS thought-sort DOM: matrix/full flow, correction/retry/offline without duplicate, delete/cancel/failure/current and past views, checklist separation, timing/privacy');
})().catch(e=>{console.error(e);process.exit(1)});

