const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../../sw.js'), 'utf8');
const version = Number(source.match(/vdoh-v(\d+)/)[1]);
function worker({ failedCore = false } = {}) {
  const events = {}, stores = new Map(), requested = [];
  let skip = false, online = true;
  const key = req => new URL(typeof req === 'string' ? req : req.url, 'https://vdoh.test').href;
  const caches = {
    async open(name) {
      if (!stores.has(name)) stores.set(name, new Map());
      const store = stores.get(name);
      return {
        async addAll(urls) { if (failedCore) throw new Error('missing core'); for (const url of urls) store.set(key(url), new Response(url)); },
        async add(url) { store.set(key(url), new Response(url)); },
        async put(req, res) { store.set(key(req), res); },
        async match(req) { return store.get(key(req))?.clone(); }
      };
    },
    async match(req) { for (const store of stores.values()) if (store.has(key(req))) return store.get(key(req)).clone(); },
    async keys() { return [...stores.keys()]; },
    async delete(name) { return stores.delete(name); }
  };
  const context = { URL, Response, Promise, caches, location: { origin: 'https://vdoh.test' },
    self: { addEventListener(type, fn) { events[type] = fn; }, async skipWaiting() { skip = true; }, clients: { async claim() {} } },
    async fetch(req) { requested.push(key(req)); if (!online) throw new Error('offline'); return new Response('network', { status: key(req).endsWith('/missing/') ? 404 : 200 }); }
  };
  vm.createContext(context); vm.runInContext(source, context);
  const event = async type => { let promise; events[type]({ waitUntil(p) { promise = p; } }); return promise; };
  const get = async (pathname, mode = 'navigate') => { let response; events.fetch({ request: { method: 'GET', url: key(pathname), mode }, respondWith(p) { response = p; } }); return response; };
  return { caches, stores, requested, event, get, offline() { online = false; }, get skipped() { return skip; } };
}
test('install precaches the entry script and generated nested pages', async () => {
  const w = worker(); await w.event('install');
  assert.equal(w.skipped, true);
  assert.ok(await w.caches.match(`/js/entry.js?v=${version}`));
  assert.ok(await w.caches.match('/p/dlinnyj-vydoh/'));
  assert.ok(await w.caches.match('/moe/'));
  w.offline();
  assert.equal(await (await w.get('/p/dlinnyj-vydoh/')).text(), '/p/dlinnyj-vydoh/');
});
test('failed required core download does not activate a partial new version', async () => {
  const w = worker({ failedCore: true });
  await assert.rejects(w.event('install'), /missing core/);
  assert.equal(w.skipped, false);
});
test('uncached known nested page falls back to the root shell; unknown URL never does', async () => {
  const w = worker(); await w.event('install');
  w.stores.get(`vdoh-v${version}`).delete('https://vdoh.test/p/dlinnyj-vydoh/');
  w.offline();
  assert.equal(await (await w.get('/p/dlinnyj-vydoh/')).text(), '/index.html');
  assert.equal((await w.get('/missing/')).type, 'error');
});
test('a server 404 stays 404 instead of becoming the home page', async () => {
  const w = worker(); await w.event('install');
  assert.equal((await w.get('/missing/')).status, 404);
});
test('activation keeps the previous app version and unrelated caches', async () => {
  const w = worker();
  for (const cacheName of ['other-app', `vdoh-v${version - 2}`, `vdoh-v${version - 1}`]) await w.caches.open(cacheName);
  await w.event('install'); await w.event('activate');
  assert.deepEqual(await w.caches.keys(), ['other-app', `vdoh-v${version - 1}`, `vdoh-v${version}`]);
});
test('versioned assets are exact cache matches and do not fall back across versions', async () => {
  const w = worker(); await w.event('install'); w.offline();
  assert.equal(await (await w.get(`/js/app.js?v=${version}`, 'cors')).text(), `/js/app.js?v=${version}`);
  await assert.rejects(w.get(`/js/app.js?v=${version + 1}`, 'cors'), /offline/);
  assert.equal(w.requested.length, 1);
});
test('a resource poisoned in an earlier version never overrides the freshly installed current copy', async () => {
  const w = worker(), old = await w.caches.open(`vdoh-v${version - 1}`);
  await old.put(`/js/app.js?v=${version}`, new Response('stale application'));
  await w.event('install'); await w.event('activate'); w.offline();
  assert.equal(await (await w.get(`/js/app.js?v=${version}`, 'cors')).text(), `/js/app.js?v=${version}`);
  assert.equal(w.requested.length, 0);
});
test('offline navigation and shell fallback prefer current pages over retained earlier pages', async () => {
  const w = worker(), old = await w.caches.open(`vdoh-v${version - 1}`);
  await old.put('/index.html', new Response('stale shell'));
  await old.put('/p/dlinnyj-vydoh/', new Response('stale practice'));
  await w.event('install'); w.offline();
  assert.equal(await (await w.get('/p/dlinnyj-vydoh/')).text(), '/p/dlinnyj-vydoh/');
  w.stores.get(`vdoh-v${version}`).delete('https://vdoh.test/p/dlinnyj-vydoh/');
  assert.equal(await (await w.get('/p/dlinnyj-vydoh/')).text(), '/index.html');
});
test('an existing page may still fetch its exact older assets without borrowing a third cache', async () => {
  const w = worker(), old = await w.caches.open(`vdoh-v${version - 1}`), other = await w.caches.open('other-app');
  await old.put(`/js/app.js?v=${version - 1}`, new Response('correct older application'));
  await other.put(`/js/app.js?v=${version - 1}`, new Response('unrelated cached copy'));
  await w.event('install'); w.offline();
  assert.equal(await (await w.get(`/js/app.js?v=${version - 1}`, 'cors')).text(), 'correct older application');
  assert.equal(w.requested.length, 0);
});
test('active shoulder and arm sprites are required, versioned and available offline after installation', async () => {
  const assets = JSON.parse(source.match(/const MOVEMENT_ASSETS = (\[[^;]*\]);/)[1]);
  const active = ['girl-shoulder-circle.webp', 'cat-shoulder-circle.webp', 'girl-arm-circle.webp', 'cat-arm-circle.webp'].map(file => `/img/movement-charge/${file}?v=${version}`);
  for (const asset of active) assert.ok(assets.includes(asset));
  const w = worker(); await w.event('install'); w.offline();
  for (const asset of active) {
    assert.ok(asset.endsWith(`?v=${version}`));
    const file = path.join(__dirname, '../..', asset.split('?')[0]);
    const bytes = fs.readFileSync(file);
    assert.equal(bytes.subarray(asset.includes('.webp?') ? 0 : 1, 4).toString(), asset.includes('.webp?') ? 'RIFF' : 'PNG');
    assert.equal(await (await w.get(asset, 'cors')).text(), asset);
  }
  assert.equal(w.requested.length, 0);
});



