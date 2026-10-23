const assert = require('node:assert/strict'), fs = require('node:fs'), path = require('node:path');
const { JSDOM } = require('jsdom');
const wait = () => new Promise(resolve => setTimeout(resolve, 35));
function setup(user = 42) {
 const template = fs.readFileSync(path.join(__dirname, '../page-history.php'), 'utf8').replace(/<\?php[\s\S]*?\?>/g, '');
 const dom = new JSDOM(template, { url: 'https://fixture.test/history/', runScripts: 'outside-only' });
 const w = dom.window, d = w.document, calls = [];
 const catalog = [{ id: 693, title: 'Дыхание', widget: 'breath', selected: true }, { id: 56, title: '<img src=x onerror=alert(1)> Начать дело', widget: 'action-start', selected: false }];
 const fixture = { user, offline: false, failSelect: false, held: null, hold: false };
 const rows = Array.from({ length: 25 }, (_, i) => ({ id: 25 - i, practice: 693, title: 'Дыхание', widget: 'breath', url: '/ex/breath/?ex_session=' + (25 - i), day: '2026-10-09', dayLabel: '9 октября 2026', time: '12:00', duration: 60, brief: '<script>alert(1)</script>' }));
 w.ZL_HISTORY = { ajax: '/ajax', login: '/login' };
 w.fetch = async (url, opts) => {
  const p = opts.body, action = p.get('action'); calls.push({ action, values: Object.fromEntries(p.entries()) });
  if (fixture.offline) throw Error('offline');
  let data;
  if (action === 'zl_history_bootstrap') data = { auth: !!fixture.user, user: fixture.user, nonce: 'fresh', practices: structuredClone(catalog) };
  else if (action === 'zl_history_list') {
   const selected = catalog.filter(x => x.selected);
   data = { user: fixture.user, items: selected.length ? structuredClone(rows.slice((+p.get('page') - 1) * 20, +p.get('page') * 20)) : [], more: selected.length && +p.get('page') === 1 && rows.length > 20, stats: { completed: selected.length ? rows.length : 0, duration: selected.length ? rows.length * 60 : 0, days: selected.length ? 1 : 0 } };
   if (fixture.hold) { fixture.hold = false; await new Promise(resolve => { fixture.held = resolve; }); }
  } else if (action === 'exw_history_select') {
   if (fixture.failSelect) return { ok: false, json: async () => ({ success: false, data: { code: 'save' } }) };
   catalog.find(x => x.id === +p.get('practice')).selected = p.get('selected') === '1'; data = { selected: p.get('selected') === '1' };
  } else if (action === 'exw_history_delete') { rows.splice(rows.findIndex(x => x.id === +p.get('id')), 1); data = { id: +p.get('id') }; }
  else throw Error(action);
  return { ok: true, json: async () => ({ success: true, data }) };
 };
 w.eval(fs.readFileSync(path.join(__dirname, '../js/zl-history.js'), 'utf8'));
 const node = name => d.querySelector('[data-h-' + name + ']');
 return { w, d, node, fixture, catalog, rows, calls, close: () => w.close() };
}
(async () => {
 let t = setup(); await wait();
 assert.equal(t.d.querySelectorAll('.zl-history__row').length, 20); assert.equal(t.node('completed').textContent, '25'); assert.equal(t.node('duration').textContent, '25 мин'); assert.equal(t.node('days').textContent, '1');
 assert.equal(t.node('feed').querySelector('script'), null); assert.equal(t.node('choices').querySelector('img'), null); assert.equal(t.node('content').hidden, false); assert.equal(t.calls.find(x => x.action === 'zl_history_list').values.period, 'month');
 t.node('more').click(); await wait(); assert.equal(t.d.querySelectorAll('.zl-history__row').length, 25); assert.equal(t.d.querySelectorAll('.zl-history__day').length, 1); assert.equal(t.node('more').hidden, true);
 assert.match(t.d.querySelector('.zl-history__item').href, /ex_session=25/); console.log('PASS pagination, all-period statistics, grouping, deep link and safe output');
 t.node('search').value = 'НАЧАТЬ'; t.node('search').dispatchEvent(new t.w.Event('input')); assert.equal([...t.node('choices').children].filter(x => !x.hidden).length, 1);
 let input = t.node('choices').querySelector('input'); input.checked = false; input.dispatchEvent(new t.w.Event('change')); await wait(); assert.equal(t.rows.length, 25); assert.equal(t.d.querySelectorAll('.zl-history__row').length, 0); assert.equal(t.node('settings').open, true); assert.equal(t.node('completed').textContent, '0');
 input = t.node('choices').querySelector('input'); t.fixture.failSelect = true; input.checked = true; input.dispatchEvent(new t.w.Event('change')); await wait(); assert.equal(t.node('choices').querySelector('input').checked, false); assert.match(t.node('status').textContent, /Не удалось/); t.fixture.failSelect = false;
 input = t.node('choices').querySelector('input'); input.checked = true; input.dispatchEvent(new t.w.Event('change')); await wait(); console.log('PASS search, selection preserves history, empty state and save failure');
 let remove = t.d.querySelector('.zl-history__delete'); remove.click(); t.d.querySelector('.zl-history__confirm button:last-child').click(); assert.equal(t.rows.length, 25);
 remove.click(); t.d.querySelector('.zl-history__confirm button').click(); await wait(); assert.equal(t.rows.length, 24); assert.equal(t.node('completed').textContent, '24'); console.log('PASS delete cancellation, delete and statistics update');
 t.node('period').value = 'custom'; t.node('period').dispatchEvent(new t.w.Event('change')); assert.equal(t.node('dates').hidden, false); assert.equal(t.node('from').required, true);
 t.node('from').value = '2026-10-01'; t.node('to').value = '2026-10-09'; t.node('filters').dispatchEvent(new t.w.Event('submit', { cancelable: true })); await wait(); assert.equal(t.calls.at(-1).values.from, '2026-10-01'); assert.equal(t.calls.at(-1).values.to, '2026-10-09');
 t.node('practice').value = '693'; t.node('practice').dispatchEvent(new t.w.Event('change')); await wait(); assert.equal(t.calls.at(-1).values.practice, '693');
 t.fixture.hold = true; t.node('refresh').click(); await wait(); t.node('period').value = 'week'; t.node('period').dispatchEvent(new t.w.Event('change')); await wait(); t.fixture.held(); await wait(); assert.equal(t.node('period').value, 'week'); assert.equal(t.d.querySelectorAll('.zl-history__row').length, 20); console.log('PASS custom dates, card filter and overlapping responses');
 t.fixture.offline = true; t.node('refresh').click(); await wait(); assert.match(t.node('status').textContent, /Подключись/); t.fixture.offline = false; t.w.dispatchEvent(new t.w.Event('online')); await wait(); assert.equal(t.d.querySelectorAll('.zl-history__row').length, 20);
 t.w.dispatchEvent(new t.w.Event('pagehide')); assert.equal(t.node('content').hidden, true); assert.equal(t.node('feed').children.length, 0);
 const event = new t.w.Event('pageshow'); Object.defineProperty(event, 'persisted', { value: true }); t.w.dispatchEvent(event); await wait(); assert.equal(t.node('content').hidden, false); assert.equal(t.node('practice').value, '693');
 t.fixture.hold = true; t.node('refresh').click(); await wait(); t.fixture.user = 43; t.node('refresh').click(); await wait(); t.fixture.held(); await wait(); assert.equal(t.node('content').hidden, true); assert.equal(t.node('feed').children.length, 0); assert.match(t.node('status').textContent, /Аккаунт изменился/); console.log('PASS offline recovery, bfcache, preserved filter and account switch with delayed reply'); t.close();
 t = setup(0); await wait(); assert.equal(t.node('content').hidden, true); assert.equal(t.node('status').querySelector('a').textContent, 'Войти'); assert.equal(t.calls.filter(x => x.action === 'zl_history_list').length, 0); console.log('PASS guest privacy'); t.close();
})().catch(error => { console.error(error); process.exit(1); });
