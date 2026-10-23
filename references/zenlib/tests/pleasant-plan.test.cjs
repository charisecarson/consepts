const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'pleasant-plan.test.php'), '--', '--render'], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 70));
const fresh = () => ({ status: 'planned', before: null, after: null, pleasure: null, achievement: null, note: '', revision: 0, changed: 0 });
function setup(user = 42) {
 const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/plan/', runScripts: 'outside-only', pretendToBeVisual: true });
 const w = dom.window, rows = [], calls = [], fixture = { user, offline: false, drop: false, hold: null };
 const timeout = w.setTimeout.bind(w); w.setTimeout = (fn, ms) => timeout(fn, ms === 2000 ? 20 : ms);
 w.HTMLElement.prototype.scrollIntoView = function () {}; w.confirm = () => true;
 w.EXW_HISTORY = { ajax: '/wp-admin/admin-ajax.php', practice: 1121, login: '/login' };
 w.fetch = async (url, options) => {
  const form = options.body, action = form.get('action'); calls.push({ action, user: fixture.user, sid: form.get('sid') });
  if (fixture.offline) throw Error('network');
  let data;
  if (action === 'exw_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'test', practice: 1121, selected: false };
  else if (action === 'exw_history_list') { const own = rows.filter(row => row.user === fixture.user && !row.deleted); data = { items: JSON.parse(JSON.stringify(own)), total: own.length, more: false }; }
  else if (action === 'exw_history_save') {
   let item = rows.find(row => row.sid === form.get('sid') && row.user === fixture.user);
   if (!item) { const record = JSON.parse(form.get('data')); item = { id: rows.length + 1, sid: form.get('sid'), user: fixture.user, date: '9 октября', data: { ...record, progress: record.items.map(fresh) } }; rows.unshift(item); }
   if (fixture.drop) { fixture.drop = false; throw Error('lost response'); }
   data = { id: item.id, deleted: !!item.deleted };
  } else if (action === 'exw_pleasant_plan_update') {
   const item = rows.find(row => row.id === Number(form.get('id')) && row.user === fixture.user && !row.deleted); assert.ok(item);
   const update = JSON.parse(form.get('data')); if (item.data.progress[update.index].revision !== update.revision) return { ok: false, json: async () => ({ success: false, data: { code: 'conflict' } }) };
   item.data.progress[update.index] = { ...update.value, revision: update.revision + 1, changed: 100 };
   if (fixture.hold) await fixture.hold;
   data = { id: item.id, data: JSON.parse(JSON.stringify(item.data)) };
  } else if (action === 'exw_history_delete') { const item = rows.find(row => row.id === Number(form.get('id')) && row.user === fixture.user); assert.ok(item); item.deleted = true; data = { id: item.id, sid: item.sid }; }
  else if (action === 'exw_history_select') data = { selected: form.get('selected') === '1' };
  else throw Error(action);
  return { ok: true, json: async () => ({ success: true, data }) };
 };
 for (const file of ['common.js', 'history.js', 'pleasant-plan/exw-pleasant-plan.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
 w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
 const root = w.document.querySelector('[data-exw]'), q = selector => root.querySelector(selector);
 const submit = () => q('[data-pp-form]').dispatchEvent(new w.Event('submit', { cancelable: true }));
 const own = text => { q('[data-pp-own]').value = text; q('[data-pp-add]').click(); };
 const clickText = (host, text) => { const button = [...q(host).querySelectorAll('button')].find(button => button.textContent === text); assert.ok(button, text); button.click(); };
 const rate = () => q('[data-pp-rating-form]').dispatchEvent(new w.Event('submit', { cancelable: true }));
 return { dom, w, root, q, rows, calls, fixture, submit, own, clickText, rate };
}
(async () => {
 let t = setup(); await wait();
 t.q('[data-pp-idea]').click(); t.own('Дело <img src=x onerror=alert(1)>'); t.own('Третье'); t.own('Четвёртое');
 assert.equal(t.q('[data-pp-selected]').children.length, 3); assert.equal(t.q('[data-pp-selected] img'), null);
 t.q('[data-pp-next]').click(); t.q('[data-pp-detail="when"]').value = 'Завтра'; t.q('[data-pp-detail="when"]').dispatchEvent(new t.w.Event('input'));
 t.q('[data-pp-back]').click(); t.q('[data-pp-next]').click(); assert.equal(t.q('[data-pp-detail="when"]').value, 'Завтра');
 t.submit(); t.submit(); await wait(); assert.equal(t.rows.length, 1); assert.equal(t.q('[data-pp-form]').hidden, true); assert.equal(t.q('[data-pp-current]').hidden, false);
 assert.equal(t.q('[data-pp-current-items] img'), null); assert.equal(t.q('[data-pp-current-items]').children.length, 3);
 t.clickText('[data-pp-current-items]', 'Перед делом'); assert.equal(t.q('[data-pp-scale="before"]').value, ''); t.q('[data-pp-scale="before"]').value = 0; t.rate(); t.rate(); await wait();
 assert.equal(t.rows[0].data.progress[0].before, 0); assert.equal(t.rows[0].data.progress[0].status, 'started');
 t.clickText('[data-pp-current-items]', 'Отметить выполнение'); assert.equal(t.q('[data-pp-scale="before"]').value, '0'); t.q('[data-pp-scale="after"]').value = 11; t.rate(); await wait(); assert.equal(t.rows[0].data.progress[0].status, 'started');
 t.q('[data-pp-scale="after"]').value = 2; t.q('[data-pp-note]').value = '<b>Свет</b>'; t.rate(); await wait();
 assert.equal(t.rows[0].data.progress[0].after, 2); assert.equal(t.rows[0].data.progress[0].pleasure, null); assert.equal(t.q('[data-pp-current-items] b'), null);
 t.clickText('[data-pp-current-items]', 'Изменить оценки'); t.q('[data-pp-scale="achievement"]').value = 10; t.rate(); await wait(); assert.equal(t.rows[0].data.progress[0].achievement, 10);
 t.clickText('[data-pp-current-items]', 'Снять отметку'); await wait(); assert.equal(t.rows[0].data.progress[0].status, 'planned');
 t.q('[data-pp-new]').click(); t.own('Новый черновик'); t.q('[data-history-list] button').click(); assert.equal(t.q('[data-pp-reading]').hidden, false); assert.match(t.q('[data-pp-selected]').textContent, /Новый черновик/);
 t.q('[data-pp-close]').click(); t.q('[data-pp-next]').click(); t.fixture.drop = true; t.submit(); await wait(); await wait(); assert.equal(t.rows.length, 2); assert.equal(t.calls.filter(call => call.action === 'exw_history_save' && call.sid === t.rows[0].sid).length, 2);
 t.q('[data-pp-new]').click(); t.own('Офлайн'); t.q('[data-pp-next]').click(); t.fixture.offline = true; t.submit(); await wait(); assert.match(t.q('[data-pp-message]').textContent, /памяти|отправки/); assert.equal(t.rows.length, 2); t.fixture.offline = false; t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait(); assert.equal(t.rows.length, 3);
 t.q('[data-history-list] .exw-history__delete').click(); t.q('[data-history-list] .exw-history__confirm button').click(); await wait(); assert.equal(t.rows[0].deleted, true); assert.equal(t.q('[data-pp-current-items] h4').textContent, 'Новый черновик');
 t.w.dispatchEvent(new t.w.Event('pagehide')); assert.equal(t.q('[data-pp-current]').hidden, true); const event = new t.w.Event('pageshow'); Object.defineProperty(event, 'persisted', { value: true }); t.w.dispatchEvent(event); await wait(); assert.equal(t.q('[data-pp-current]').hidden, false);
 t.clickText('[data-pp-current-items]', 'Перед делом'); t.rows[1].data.progress[0].revision++; t.rate(); await wait(); assert.match(t.q('[data-pp-message]').textContent, /другой вкладке/); assert.equal(t.q('[data-pp-rating]').hidden, false); t.q('[data-pp-rating-close]').click();
 t.fixture.user = 43; t.clickText('[data-pp-current-items]', 'Перед делом'); t.rate(); await wait(); assert.equal(t.q('[data-pp-current]').hidden, true); assert.equal(t.q('[data-pp-rating]').hidden, true); assert.equal(t.q('[data-pp-selected]').children.length, 0);
 t.dom.window.close();
 t = setup(); await wait(); t.own('Личные данные'); t.q('[data-pp-next]').click(); t.submit(); await wait();
 let release; t.fixture.hold = new Promise(resolve => { release = resolve; }); t.clickText('[data-pp-current-items]', 'Перед делом'); t.rate(); await wait(); t.fixture.user = 43; t.q('[data-history-refresh]').click(); await wait(); release(); await wait(); assert.equal(t.q('[data-pp-current-items]').children.length, 0); assert.equal(t.q('[data-pp-rating]').hidden, true); t.dom.window.close();
 t = setup(0); await wait(); t.own('Гость'); t.q('[data-pp-next]').click(); t.submit(); await wait(); assert.equal(t.rows.length, 0); assert.equal(t.q('[data-pp-save]').disabled, true); t.dom.window.close();
 console.log('PASS pleasant-plan DOM: 1–3 items, own/XSS, edits, blank/zero scores, completion/undo, original drafts, queue/retry, deletion, bfcache, accounts and guests');
})().catch(error => { console.error(error); process.exitCode = 1; });
