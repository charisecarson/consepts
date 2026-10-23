const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const http = require('node:http');
const { JSDOM } = require('jsdom');
const root = path.join(__dirname, '..');
const fields = { state: 'Текущее состояние', tech_act: 'Желаемый результат', teh_type: 'Чем хочешь заняться' };
const choices = {};
function walk(value) {
  if (!value || typeof value !== 'object') return;
  if (value.name in fields && value.choices) choices[value.name] = value.choices;
  Object.values(value).forEach(walk);
}
walk(JSON.parse(fs.readFileSync(path.join(root, 'acf-export.json'), 'utf8')));
const escape = value => String(value).replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;');
let requests = [], failNext = false;
const records = Array.from({ length: 35 }, (_, i) => ({ id: i + 1, title: 'Упражнение ' + (i + 1), state: i < 5 ? 'mania' : 'insomnia', favorite: i % 2 === 0 }));
function card(row) { return `<a class="item ex zl-cardx small" data-id="${row.id}" href="/ex/practice-${row.id}/"><div class="content"><h3>${row.title}</h3><div class="text">Описание практики</div></div></a>`; }
function markup(params) {
  const selected = (name, value) => params.getAll('zl_' + name + '[]').concat(params.getAll('zl_' + name)).includes(value);
  return `<!doctype html><html lang="ru"><head><meta name="viewport" content="width=device-width,initial-scale=1">${['/style.css','/css/responsive.css','/css/zl.css','/css/zl-design.css','/css/zl-ex-filter.css'].map(href => `<link rel="stylesheet" href="${href}">`).join('')}</head><body><div class="container"><main class="zl-archive zl-ex-archive"><div class="zl-sec__head"><h1>Упражнения и тесты</h1></div><form class="zl-ex-filter" id="zl-ex-filter" method="get" action="/ex/"><div class="zl-ex-filter__toolbar"><label class="zl-ex-filter__search">Поиск<input type="search" name="zl_search" value="${escape(params.get('zl_search') || '')}" placeholder="Найти упражнение"></label><label class="zl-ex-filter__favorite"><input type="checkbox" name="zl_favorite" value="1" ${params.get('zl_favorite') === '1' ? 'checked' : ''}> Только избранные</label><a class="zl-btn" data-ex-reset href="/ex/">Сбросить</a><button type="submit" class="zl-btn zl-ex-filter__submit">Показать</button></div><div class="zl-ex-filter__groups">${Object.entries(fields).map(([name, title]) => `<section class="zl-ex-filter__group"><h2><button type="button" class="zl-ex-filter__toggle" aria-expanded="true" aria-controls="zl-filter-${name}">${title}<span>⌄</span></button></h2><div class="zl-ex-filter__body" id="zl-filter-${name}"><div class="zl-ex-filter__choices">${Object.entries(choices[name]).map(([value, label]) => `<label class="zl-ex-filter__choice"><input type="checkbox" name="zl_${name}[]" value="${value}" ${selected(name, value) ? 'checked' : ''}><span>${label} <small>(5)</small></span></label>`).join('')}</div></div></section>`).join('')}</div></form><div class="zl-ex-status" role="status"><span id="zl-ex-count">Найдено: 35</span><span id="zl-ex-loading" hidden>Обновляем…</span></div><div class="zl-ex-error" id="zl-ex-error" role="alert" hidden>Ошибка <button id="zl-ex-retry">Повторить</button></div><div class="post_list" id="zl-ex-results" aria-busy="false"><div class="zl-ex-cards">${records.slice(0,30).map(card).join('')}</div></div><nav class="zl-ex-pagination" id="zl-ex-pagination"><a class="zl-btn" data-ex-more="2" href="/ex/?zl_page=2">Показать ещё</a></nav></main></div><script>window.ZL_EX_FILTER={ajax:'/wp-admin/admin-ajax.php'};</script><script src="/js/zl-ex-filter.js"></script></body></html>`;
}
const server = http.createServer((req, res) => {
  const url = new URL(req.url, 'http://localhost');
  if (url.pathname === '/ex/') { res.setHeader('Content-Type','text/html; charset=utf-8'); return res.end(markup(url.searchParams)); }
  if (url.pathname === '/wp-admin/admin-ajax.php') {
    requests.push(url.searchParams);
    if (failNext) { failNext = false; res.statusCode = 503; return res.end('Failure'); }
    const selected = url.searchParams.getAll('zl_state[]');
    let rows = records.filter(row => !selected.length || selected.includes(row.state));
    if (url.searchParams.get('zl_favorite') === '1') rows = rows.filter(row => row.favorite);
    const search = url.searchParams.get('zl_search');
    if (search) rows = rows.filter(row => row.title.includes(search));
    const page = Number(url.searchParams.get('zl_page') || 1);
    const data = { cards: rows.slice((page-1)*30,page*30).map(card).join('') || '<p class="zl-ex-empty">Упражнения не найдены.</p>', total: rows.length, page, pagination: page*30 < rows.length ? `<a class="zl-btn" data-ex-more="${page+1}" href="/ex/?zl_page=${page+1}">Показать ещё</a>` : '' };
    return setTimeout(() => { res.setHeader('Content-Type','application/json'); res.end(JSON.stringify({ success: true, data })); }, selected.includes('mania') ? 180 : 20);
  }
  const file = path.join(root, url.pathname);
  if (file.startsWith(root + path.sep) && fs.existsSync(file) && fs.statSync(file).isFile()) {
    res.setHeader('Content-Type', file.endsWith('.css') ? 'text/css' : 'application/javascript'); return res.end(fs.readFileSync(file));
  }
  res.statusCode = 404; res.end();
});
(async () => {
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const base = 'http://127.0.0.1:' + server.address().port;
  let dom;
  function open(query = '', mobile = false) {
    if (dom) dom.window.close();
    dom = new JSDOM(markup(new URLSearchParams(query)), { url: base + '/ex/' + (query ? '?' + query : ''), runScripts: 'outside-only' });
    const win = dom.window;
    win.ZL_EX_FILTER = { ajax: '/wp-admin/admin-ajax.php' };
    win.fetch = fetch;
    win.AbortController = AbortController;
    win.matchMedia = () => ({ matches: mobile });
    win.eval(fs.readFileSync(path.join(root,'js/zl-ex-filter.js'),'utf8'));
    return win;
  }
  const delay = ms => new Promise(resolve => setTimeout(resolve,ms));
  const find = selector => dom.window.document.querySelector(selector);
  const all = selector => [...dom.window.document.querySelectorAll(selector)];
  async function settled() {
    for (let i=0; i<100 && find('#zl-ex-results').getAttribute('aria-busy') !== 'false'; i++) await delay(10);
    assert.equal(find('#zl-ex-results').getAttribute('aria-busy'),'false');
  }
  function toggle(value, checked) {
    const input = find('input[value="'+value+'"]');
    input.checked = checked;
    input.dispatchEvent(new dom.window.Event('change',{ bubbles: true }));
  }
  try {
    open();
    find('[data-ex-more]').click(); await settled();
    assert.equal(all('[data-id]').length,35);
    assert.equal(find('[data-ex-more]'),null);
    console.log('PASS load more appends without navigation');
    toggle('mania',true); await delay(30);
    toggle('mania',false); toggle('insomnia',true);
    await settled(); await delay(200);
    assert.equal(all('[data-id]').length,30);
    assert.equal(find('[data-id]').dataset.id,'6');
    assert.match(dom.window.location.search,/zl_state/);
    console.log('PASS latest filter wins over stale AJAX responses');
    find('[data-ex-reset]').click(); await settled();
    assert.equal(all('input:checked').length,0);
    assert.equal(dom.window.location.search,'');
    find('input[type="search"]').value='Упражнение 35';
    find('input[type="search"]').dispatchEvent(new dom.window.Event('input',{ bubbles: true }));
    await delay(330); await settled();
    assert.equal(all('[data-id]').length,1);
    assert.equal(find('[data-id]').dataset.id,'35');
    find('[data-ex-reset]').click(); await settled();
    failNext=true;
    toggle('1',true); await settled();
    assert.equal(find('#zl-ex-error').hidden,false);
    assert.equal(all('[data-id]').length,30);
    find('#zl-ex-retry').click(); await settled();
    assert.equal(all('[data-id]').length,18);
    assert.equal(find('#zl-ex-error').hidden,true);
    console.log('PASS debounced search, clear, favorites, failure preservation and retry');
    open('zl_state=mania',true);
    assert.equal(find('[aria-controls="zl-filter-state"]').getAttribute('aria-expanded'),'true');
    const toggleGroup=find('[aria-controls="zl-filter-tech_act"]');
    assert.equal(toggleGroup.getAttribute('aria-expanded'),'false');
    assert.equal(find('#zl-filter-tech_act').inert,true);
    toggleGroup.click();
    assert.equal(find('#zl-filter-tech_act').inert,false);
    assert.equal(find('#zl-filter-tech_act').classList.contains('is-collapsed'),false);
    find('[data-ex-reset]').click(); await settled();
    assert.equal(all('input:checked').length,0);
    assert.equal(dom.window.location.pathname,'/ex/');
    assert.equal(requests.every(params=>params.get('action')==='zl_ex_filter'),true);
    console.log('PASS initial selected filters, mobile accordion and reset of initial selection');
    console.log('AJAX requests checked:',requests.length);
  } finally { if (dom) dom.window.close(); server.close(); }
})().catch(e => { console.error(e); server.close(); process.exitCode = 1; });
