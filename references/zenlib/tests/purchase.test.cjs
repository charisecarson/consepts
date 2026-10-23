const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const base = path.resolve(__dirname, '..');
const markup = execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'purchase.test.php'), '--', '--render'], { encoding: 'utf8' });
const wait = () => new Promise(resolve => setTimeout(resolve, 60));
function setup(user = 42) {
 const dom = new JSDOM(markup, { url: 'https://zenlib.example/ex/48-chasov/', runScripts: 'outside-only', pretendToBeVisual: true });
 const w = dom.window, rows = [], calls = [], fixture = { user, offline: false, drop: false, hold: false, held: [], now: Date.now() };
 w.Date.now = () => fixture.now;
 const timeout = w.setTimeout.bind(w);
 w.setTimeout = (fn, ms) => timeout(fn, ms === 2000 ? 25 : ms);
 w.HTMLElement.prototype.scrollIntoView = function () {};
 w.SVGElement.prototype.getBoundingClientRect = () => ({ left: 0, top: 0, width: 1000, height: 600 });
 w.EXW_HISTORY = { ajax: '/wp-admin/admin-ajax.php', practice: 18, login: '/login' };
 w.fetch = async (url, options) => {
  const form = options.body, action = form.get('action'), owner = fixture.user;
  calls.push({ action, user: owner, sid: form.get('sid') });
  if (fixture.offline) throw Error('network');
  let data;
  const own = rows.filter(item => item.user === owner);
  if (action === 'exw_history_bootstrap') data = { auth: !!owner, user: owner, nonce: 'test', practice: 18, selected: false };
  else if (action === 'exw_history_list') {
   const page = Number(form.get('page'));
   data = { items: own.slice((page - 1) * 10, page * 10), total: own.length, more: page * 10 < own.length };
   if (fixture.hold) await new Promise(resolve => fixture.held.push(resolve));
  } else if (action === 'exw_history_save') {
   let item = own.find(row => row.sid === form.get('sid'));
   if (!item) {
    const record = JSON.parse(form.get('data'));
    item = { id: rows.length + 1, sid: form.get('sid'), user: owner, date: '8 октября 2026', data: { ...record, status: 'waiting', ready_at: record.ended + 172800 } };
    rows.unshift(item);
   }
   if (fixture.drop) { fixture.drop = false; throw Error('lost response'); }
   data = { id: item.id };
  } else if (action === 'exw_purchase_summary') {
   const fund = {}, all = own.filter(item => ['waiting', 'later'].includes(item.data.status)).sort((a, b) => a.data.ready_at - b.data.ready_at);
   own.filter(item => item.data.status === 'refused' && item.data.price !== null).forEach(item => { fund[item.data.currency] = (fund[item.data.currency] || 0) + item.data.price; });
   const page = Number(form.get('page'));
   data = { fund, items: all.slice((page - 1) * 10, page * 10).map(item => ({ id: item.id, what: item.data.what, price: item.data.price, currency: item.data.currency, ready_at: item.data.ready_at })), total: all.length, more: page * 10 < all.length };
  } else if (action === 'exw_purchase_read') data = own.find(item => item.id === Number(form.get('id')));
  else if (action === 'exw_purchase_decide') {
   const item = own.find(row => row.id === Number(form.get('id'))); assert.ok(item);
   item.data.status = form.get('status'); if (item.data.status === 'later') item.data.ready_at = Math.floor(fixture.now / 1000) + 172800;
   data = { id: item.id, data: item.data };
  } else if (action === 'exw_history_select') data = { selected: form.get('selected') === '1' };
  else throw Error(action);
  return { ok: true, json: async () => ({ success: true, data: JSON.parse(JSON.stringify(data)) }) };
 };
 for (const file of ['common.js', 'history.js', 'purchase/exw-purchase.js']) w.eval(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'));
 w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
 const root = w.document.querySelector('[data-exw]'), q = selector => root.querySelector(selector);
 function input(key, value) { q('[data-pc-' + key + ']').value = value; q('[data-pc-' + key + ']').dispatchEvent(new w.Event('input', { bubbles: true })); }
 function choose(key, value) { const field = q('[data-pc-answer="' + key + '"][value="' + value + '"]'); field.checked = true; field.dispatchEvent(new w.Event('change', { bubbles: true })); }
 function prepare(text, value = '', currency = 'RUB') { input('what', text); input('price', value); q('[data-pc-currency]').value = currency; q('[data-pc-next]').click(); for (const key of ['need', 'similar', 'relief', 'budget']) choose(key, 1); root.querySelectorAll('[data-pc-next]')[1].click(); }
 function submit() { q('[data-pc-form]').dispatchEvent(new w.Event('submit', { cancelable: true })); }
 function pointer(type, x, y) { const e = new w.MouseEvent(type, { clientX: x, clientY: y, button: 0, bubbles: true, cancelable: true }); Object.defineProperty(e, 'pointerId', { value: 1 }); q('[data-pc-canvas]').dispatchEvent(e); }
 return { dom, w, rows, calls, fixture, root, q, input, choose, prepare, submit, pointer };
}
(async () => {
 let t = setup(); await wait();
 assert.equal(t.q('[data-pc-next]').disabled, true);
 t.input('what', 'Предмет <img src=x onerror=alert(1)>'); t.input('price', '-1'); assert.equal(t.q('[data-pc-next]').disabled, true);
 t.input('price', '1234,56');
 t.q('[data-pc-color="pink"]').click(); t.pointer('pointerdown', 10, 20); t.pointer('pointermove', 500, 400); t.pointer('pointerup', 500, 400);
 assert.equal(t.q('[data-pc-canvas] polyline').getAttribute('stroke'), '#bb829f');
 t.pointer('pointerdown', 800, 100); t.pointer('pointerup', 800, 100); assert.equal(t.q('[data-pc-canvas]').children.length, 2);
 t.q('[data-pc-undo]').click(); assert.equal(t.q('[data-pc-canvas]').children.length, 1);
 t.q('[data-pc-next]').click(); assert.equal(t.q('[data-pc-stage="1"]').hidden, false);
 assert.equal(t.root.querySelectorAll('[data-pc-next]')[1].disabled, true);
 for (const key of ['need', 'similar', 'relief', 'budget']) t.choose(key, 2);
 t.input('friend', 'Не спеши <script>alert(1)</script>'); t.root.querySelectorAll('[data-pc-next]')[1].click();
 assert.equal(t.q('[data-pc-stage="2"]').hidden, false);
 t.q('[data-pc-stage="2"] [data-pc-back]').click(); assert.equal(t.q('[data-pc-what]').value.includes('Предмет'), true);
 t.q('[data-pc-stage="1"] [data-pc-back]').click();
 t.q('[data-pc-next]').click();
 t.root.querySelectorAll('[data-pc-next]')[1].click();
 t.submit(); t.submit(); await wait();
 assert.equal(t.rows.length, 1); const record = t.rows[0], original = JSON.stringify(record.data.drawing);
 assert.equal(record.data.price, 123456); assert.equal(record.data.drawing.length, 1); assert.equal(record.data.answers.budget, 2);
 assert.equal(t.q('[data-pc-what]').value, ''); assert.equal(t.q('[data-pc-canvas]').children.length, 0);
 assert.equal(t.q('[data-pc-waiting]').children.length, 1);
 t.q('[data-pc-waiting] button').click(); await wait();
 assert.equal(t.q('[data-pc-reading]').hidden, false);
 assert.equal(t.q('[data-pc-read-what] img'), null); assert.equal(t.q('[data-pc-read-friend] script'), null);
 assert.equal(t.q('[data-pc-read-drawing]').children.length, 1);
 assert.match(t.q('[data-pc-state]').textContent, /Осталось 48 ч/);
 t.q('[data-pc-status="refused"]').click(); t.q('[data-pc-status="bought"]').click(); await wait();
 assert.equal(t.calls.filter(call => call.action === 'exw_purchase_decide').length, 1);
 assert.equal(t.q('[data-pc-status="refused"]').disabled, true);
 assert.match(t.q('[data-pc-fund]').textContent, /1.*234,56 RUB/); assert.equal(t.q('[data-pc-waiting]').children.length, 0);
 t.q('[data-pc-status="bought"]').click(); await wait(); assert.match(t.q('[data-pc-fund]').textContent, /Пока нет/);
 t.q('[data-pc-status="later"]').click(); await wait(); assert.equal(t.q('[data-pc-waiting]').children.length, 1);
 assert.equal(JSON.stringify(record.data.drawing), original);
 t.fixture.now += 172801000; t.q('[data-pc-refresh]').click(); await wait(); assert.match(t.q('[data-pc-waiting]').textContent, /Можно вернуться/);
 t.prepare('Без цены'); t.submit(); await wait(); assert.equal(t.rows[0].data.price, null); assert.deepEqual(t.rows[0].data.drawing, []);
 t.fixture.drop = true; t.prepare('Повтор с UUID', '10.10', 'SGD'); t.submit(); await wait(); await wait();
 assert.equal(t.rows.length, 3);
 const retries = t.calls.filter(call => call.action === 'exw_history_save' && call.sid === t.rows[0].sid); assert.equal(retries.length, 2);
 t.fixture.offline = true; t.prepare('Очередь офлайн'); t.submit(); await wait(); assert.match(t.q('[data-pc-message]').textContent, /ждёт отправки/);
 t.fixture.offline = false; t.w.dispatchEvent(new t.w.Event('online')); await wait(); await wait(); assert.equal(t.rows.length, 4);
 t.input('what', 'Незавершённая покупка');
 t.q('[data-history-list] button').click(); assert.equal(t.q('[data-pc-what]').value, 'Незавершённая покупка');
 t.w.dispatchEvent(new t.w.Event('pagehide')); assert.equal(t.q('[data-pc-reading]').hidden, true); assert.equal(t.q('[data-pc-read-drawing]').children.length, 0);
 const pageShow = new t.w.Event('pageshow'); Object.defineProperty(pageShow, 'persisted', { value: true }); t.w.dispatchEvent(pageShow); await wait();
 assert.equal(t.q('[data-pc-what]').value, 'Незавершённая покупка');
 t.fixture.hold = true; t.q('[data-history-refresh]').click(); await wait();
 assert.equal(t.fixture.held.length, 1);
 t.fixture.user = 43; t.q('[data-pc-refresh]').click(); await wait();
 assert.equal(t.q('[data-pc-personal]').hidden, true); assert.equal(t.q('[data-pc-what]').value, ''); assert.equal(t.q('[data-pc-fund]').textContent, '');
 t.fixture.held.splice(0).forEach(resolve => resolve()); await wait();
 assert.equal(t.q('[data-history-list]').children.length, 0); assert.equal(t.q('[data-pc-personal]').hidden, true);
 assert.equal(t.q('[data-pc-save]').disabled, true);
 t.dom.window.close();
 t = setup(0); await wait(); t.prepare('Гость'); t.submit(); await wait(); assert.equal(t.rows.length, 0); assert.equal(t.q('[data-pc-save]').disabled, true); t.dom.window.close();
 console.log('PASS purchase DOM: real PHP/history, step navigation, decimal prices, pointer drawing/undo, private read, decisions/fund, 48h, lost response/UUID, offline retry, separate draft, bfcache and late response/account switch');
})().catch(error => { console.error(error); process.exit(1); });
