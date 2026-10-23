const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { JSDOM } = require('jsdom');
const root = path.resolve(__dirname, '..');
const php = process.argv.slice(2);
if (!php.length) php.push('php');
function render(query = '') {
  const result = spawnSync(php[0], php.slice(1).concat(path.join(__dirname, 'ex-archive.fixture.php'), query), { encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /<!doctype html>/);
  assert.doesNotMatch(result.stdout, /Fatal error|Warning:/);
  return result.stdout;
}
const requests = [];
let failNext = false;
const titles = { all: 'Все', breath: 'Дыхание', favorite: 'Избранное', tests: 'Тесты', body: 'Тело и движение' };
let dom;
function open(query = '') {
  if (dom) dom.window.close();
  dom = new JSDOM(render(query), { url: 'https://example.test/ex/' + (query ? '?' + query : ''), runScripts: 'outside-only' });
  const win = dom.window;
  win.ZL_EX_FILTER = { ajax: '/wp-admin/admin-ajax.php' };
  win.AbortController = AbortController;
  win.matchMedia = () => ({ matches: true });
  win.fetch = async (url, options) => {
    const params = new URL(url).searchParams;
    requests.push(params);
    const fail = failNext;
    failNext = false;
    await new Promise(resolve => setTimeout(resolve, params.get('zl_shelf') === 'body' ? 100 : 10));
    if (options.signal.aborted) throw Object.assign(new Error('Aborted'), { name: 'AbortError' });
    if (fail) return { ok: false };
    const shelf = params.get('zl_shelf') || 'all';
    const empty = params.get('zl_search') === 'нет совпадений';
    const page = Number(params.get('zl_page'));
    return { ok: true, json: async () => ({ success: true, data: {
      cards: empty ? '<p class="zl-ex-empty">Упражнения не найдены.</p>' : `<a class="item zl-ex-card" data-result="${shelf}-${page}">Практика</a>`,
      pagination: !empty && page === 1 ? '<a href="?zl_page=2" data-ex-more="2">Показать ещё</a>' : '',
      total: empty ? 0 : 2, page, shelf_title: titles[shelf], shelf_description: 'Описание ' + shelf
    } }) };
  };
  win.eval(fs.readFileSync(path.join(root, 'js/zl-ex-filter.js'), 'utf8'));
}
const find = selector => dom.window.document.querySelector(selector);
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
async function settled() {
  for (let i = 0; i < 100 && find('#zl-ex-results').getAttribute('aria-busy') === 'true'; i++) await pause(10);
  assert.equal(find('#zl-ex-results').getAttribute('aria-busy'), 'false');
}
function choose(shelf) {
  const input = find(`input[name="zl_shelf"][value="${shelf}"]`);
  input.checked = true;
  input.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
}
(async () => {
  try {
    open();
    assert.equal(dom.window.document.querySelectorAll('.zl-ex-shelf').length, 12);
    assert.equal(find('[data-ex-panel-toggle]').getAttribute('aria-expanded'), 'false');
    assert.equal(find('#zl-ex-filter-panel').inert, true);
    assert.equal(find('[data-ex-reset]').hidden, true);
    assert.equal(find('input[name="zl_favorite"]'), null);
    assert.equal(find('.zl-ex-card .zl-ex-illustration').getAttribute('width'), '76');
    assert.equal(find('.zl-ex-card__meta').textContent.includes('Практика'), true);
    choose('favorite'); await settled();
    assert.equal(find('#zl-ex-shelf-title').textContent, 'Избранное');
    assert.match(dom.window.location.search, /zl_shelf=favorite/);
    choose('body'); choose('tests'); await settled(); await pause(120);
    assert.equal(find('[data-result]').dataset.result, 'tests-1');
    find('[data-ex-more]').click(); await settled();
    assert.equal(dom.window.document.querySelectorAll('[data-result]').length, 2);
    assert.equal(requests.at(-1).get('zl_shelf'), 'tests');
    console.log('PASS shelves, hidden search panel, AJAX races and pagination within shelf');
    find('[data-ex-panel-toggle]').click();
    assert.equal(find('#zl-ex-filter-panel').inert, false);
    const state = find('input[name="zl_state[]"][value="mania"]');
    state.checked = true;
    state.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
    await settled();
    assert.equal(requests.at(-1).get('zl_shelf'), 'tests');
    assert.equal(requests.at(-1).get('zl_state[]'), 'mania');
    assert.equal(find('[data-ex-filter-number]').textContent, '(1)');
    find('.zl-ex-selected__chip').click(); await settled();
    assert.equal(state.checked, false);
    assert.equal(find('[data-ex-selected]').children.length, 0);
    const search = find('input[type="search"]');
    search.value = 'нет совпадений'; search.dispatchEvent(new dom.window.Event('input', { bubbles: true }));
    await pause(330); await settled();
    assert.equal(find('#zl-ex-count').textContent, 'Найдено: 0');
    assert.ok(find('.zl-ex-empty'));
    find('[data-ex-reset]').click(); await settled();
    assert.equal(find('input[name="zl_shelf"][value="all"]').checked, true);
    assert.equal(search.value, '');
    assert.equal(dom.window.location.search, '');
    failNext = true; choose('breath'); await settled();
    assert.equal(find('#zl-ex-error').hidden, false);
    assert.equal(find('[data-result]').dataset.result, 'all-1');
    find('#zl-ex-retry').click(); await settled();
    assert.equal(find('[data-result]').dataset.result, 'breath-1');
    console.log('PASS detailed filter intersections, removable chips, empty search, reset and retry');
    open('zl_shelf=tests&zl_state=mania&zl_search=дыхание');
    assert.equal(find('input[name="zl_shelf"][value="tests"]').checked, true);
    assert.equal(find('#zl-ex-filter-panel').inert, false);
    assert.equal(find('[data-ex-selected]').children.length, 2);
    const plain = new JSDOM(render('zl_shelf=body'));
    assert.equal(plain.window.document.querySelector('form').method, 'get');
    assert.ok(plain.window.document.querySelector('button[type="submit"]'));
    assert.equal(plain.window.document.querySelector('input[name="zl_shelf"][value="body"]').checked, true);
    plain.window.close();
    console.log('PASS initial GET selections and usable form without JavaScript');
  } finally { if (dom) dom.window.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
