const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const harness = require('./helpers/app-dom.cjs');
const root = path.resolve(__dirname, '../..');
const app = fs.readFileSync(path.join(root, 'js/app.js'), 'utf8');
const context = { clamp01: x => Math.max(0, Math.min(1, x)) };
vm.createContext(context);
vm.runInContext(fs.readFileSync(path.join(root, 'js/data.js'), 'utf8') + ';this.breath = BREATH;', context);
vm.runInContext(app.slice(app.indexOf('  function breathGeometry('), app.indexOf('  function BreathPlayer(')), context);
const distance = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1]);
const near = (a, b) => assert(Math.abs(a - b) < 1e-8, `${a} != ${b}`);

test('square sides are equal and 4–7–8 triangle sides match phase durations', () => {
  for (const key of ['box', 'relax']) {
    const g = context.breathGeometry(key);
    const durations = context.breath[key].seq.map(p => p[1]);
    const scale = distance(g.at(0, 0), g.at(0, 1)) / durations[0];
    durations.forEach((d, i) => near(distance(g.at(i, 0), g.at(i, 1)) / d, scale));
  }
});

test('all figures close continuously across phase boundaries and stay inside the stage', () => {
  for (const [key, b] of Object.entries(context.breath)) {
    const g = context.breathGeometry(key);
    for (let i = 0; i < b.seq.length; i++) {
      near(distance(g.at(i, 1), g.at((i + 1) % b.seq.length, 0)), 0);
      for (let k = 0; k <= 20; k++) {
        const point = g.at(i, k / 20);
        assert(point.every(v => Number.isFinite(v) && v >= 15 && v <= 225));
      }
    }
  }
});

test('rectangle takes two sides per phase and double inhale retains its existing timings', () => {
  const g = context.breathGeometry('long');
  assert.equal((g.paths[0].match(/L/g) || []).length, 2);
  assert.equal((g.paths[1].match(/L/g) || []).length, 2);
  near(distance(g.at(0, 160 / 270), [200, 65]), 0);
  assert.equal(JSON.stringify(context.breath.sigh.seq.map(p => p[1])), '[1.6,1,6.5]');
});

test('hero shape follows rhythm changes and switching views does not move the marker', () => {
  const h = harness();
  for (let i = 0; i < 100; i++) h.frame();
  const dot = h.document.querySelector('#heroPlayer .bp-shape-dot');
  const before = dot.outerHTML;
  h.click('#heroPlayer [data-set]');
  h.click('[data-z="shape"]');
  assert.equal(h.store.get('vdoh-viz'), 'shape');
  assert.equal(dot.outerHTML, before);
  for (const [key, label] of [['box', 'Квадрат'], ['relax', 'Треугольник'], ['long', 'Прямоугольник'], ['sigh', 'Треугольник']]) {
    h.click(`[data-r="${key}"]`);
    assert.equal(h.document.querySelector('[data-z="shape"]').textContent, label);
    assert.equal(h.document.querySelector('#heroPlayer .bp-shape-rhythm').textContent, context.breath[key].count.replaceAll('-', '–'));
    assert.equal(h.document.querySelector('#heroPlayer [data-v="shape"]').hasAttribute('hidden'), false);
    assert(h.document.querySelector('#heroPlayer .bp-shape-guide').getAttribute('d').endsWith('Z'));
  }
  assert.equal(h.errors.length, 0);
});

test('pause freezes the shape marker and resuming continues it', () => {
  const h = harness({ storage: { 'vdoh-viz': 'shape' } });
  for (let i = 0; i < 100; i++) h.frame();
  h.click('#heroPlayer [data-play]');
  const dot = h.document.querySelector('#heroPlayer .bp-shape-dot'), before = dot.outerHTML;
  for (let i = 0; i < 30; i++) h.frame();
  assert.equal(dot.outerHTML, before);
  h.click('#heroPlayer [data-play]'); h.frame();
  assert.notEqual(dot.outerHTML, before);
});

test('all four breathing practices inherit the saved view and show the correct shape option', () => {
  const h = harness({ storage: { 'vdoh-viz': 'shape' } });
  for (const [id, label] of [['exhale', 'Прямоугольник'], ['box', 'Квадрат'], ['sigh', 'Треугольник'], ['relax', 'Треугольник']]) {
    h.context.appTest.openPractice(id, { start: true }); h.flush(); h.frame();
    assert.equal(h.document.querySelector('#sheetBody [data-v="shape"]').hasAttribute('hidden'), false);
    h.click('#sheetBody [data-set]');
    assert.equal(h.document.querySelector('[data-z="shape"]').textContent, label);
    assert.equal(h.document.querySelector('[data-r]'), null);
    h.click('[data-z="circle"]');
    assert.equal(h.document.querySelector('#sheetBody [data-v="circle"]').hasAttribute('hidden'), false);
    h.click('[data-z="shape"]');
    h.context.appTest.closeSheet(null, true); h.flush();
  }
  assert.equal(h.errors.length, 0);
});

test('four breathing cards have the widget descriptions and 4–7–8 is searchable and indexable', () => {
  const h = harness();
  const practices = h.context.appTest.practices.filter(p => p.type === 'breath');
  assert.equal(practices.length, 4);
  for (const p of practices) assert.equal(p.desc, context.breath[p.pattern].desc);
  const p = practices.find(p => p.id === 'relax');
  assert.equal(p.slug, 'dyhanie-4-7-8');
  assert(p.want.includes('sleep'));
  const html = fs.readFileSync(path.join(root, 'p/dyhanie-4-7-8/index.html'), 'utf8');
  assert(html.includes('Дыхание 4–7–8'));
  assert(html.includes('canonical" href="https://vdoh.greendiz.ru/p/dyhanie-4-7-8/'));
  assert(fs.readFileSync(path.join(root, 'sw.js'), 'utf8').includes('/p/dyhanie-4-7-8/'));
});
