const vm = require('node:vm');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const handlers = {};
const attrs = { 'aria-pressed': 'false' };
const button = { dataset: { exFavorite: '693' }, hidden: true, disabled: true,
 setAttribute(k, v) { attrs[k] = v; }, getAttribute(k) { return attrs[k]; },
 addEventListener(k, f) { handlers[k] = f; } };
const status = { textContent: '' };
const pending = [];
const document = { readyState: 'complete', hidden: false,
 querySelector(s) { return s.includes('-status') ? status : button; },
 querySelectorAll() { return []; }, addEventListener(k, f) { handlers[k] = f; } };
const window = { ZL_EX_PAGE: { ajax: '/ajax' }, addEventListener(k, f) { handlers[k] = f; } };
const requests = [];
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname, '../js/zl-ex-page.js'), 'utf8'), {
 document, window, URLSearchParams,
 fetch(url, options) { requests.push(options); return new Promise(resolve => pending.push(resolve)); }
});
async function reply(data, ok = true) {
 pending.shift()({ ok, json: async () => ({ success: ok, data }) });
 await new Promise(resolve => setImmediate(resolve));
}
(async () => {
 assert.equal(button.hidden, true);
 assert.equal(requests[0].body.has('nonce'), false);
 await reply({ favorite: true, nonce: 'n1' });
 assert.equal(attrs['aria-pressed'], 'true');
 assert.equal(button.hidden, false);
 handlers.click(); handlers.click();
 assert.equal(requests.length, 2);
 assert.equal(requests[1].body.get('favorite'), '4');
 assert.equal(requests[1].body.get('nonce'), 'n1');
 await reply({ message: 'Ошибка сети' }, false);
 assert.equal(attrs['aria-pressed'], 'true');
 assert.equal(status.textContent, 'Ошибка сети');
 assert.equal(button.disabled, false);
 handlers.click();
 await reply({ favorite: false, nonce: 'n2' });
 assert.equal(attrs['aria-pressed'], 'false');
 assert.equal(attrs['aria-label'], 'Добавить в избранное');
 handlers.click();
 assert.equal(requests[3].body.get('favorite'), '1');
 handlers.pageshow({ persisted: true });
 await reply({ favorite: true, nonce: 'old' });
 assert.equal(button.hidden, true);
 await reply({ message: 'Нет доступа' }, false);
 assert.equal(button.hidden, true);
 assert.equal(button.disabled, true);
 console.log('Favorite: bootstrap, add/remove, double click, error, bfcache and stale response passed');
})().catch(error => { console.error(error); process.exitCode = 1; });
