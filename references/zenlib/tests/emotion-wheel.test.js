'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
class Element {
 constructor(tag) { this.tagName = tag; this.children = []; this.dataset = {}; this.style = {}; this.attrs = {}; this.events = {}; this.hidden = false; this.disabled = false; this.textContent = ''; this.innerHTML = ''; this.classes = new Set(); this.classList = { add: x => this.classes.add(x), remove: x => this.classes.delete(x), contains: x => this.classes.has(x), toggle: (x, on) => on ? this.classes.add(x) : this.classes.delete(x) }; }
 setAttribute(k, v) { this.attrs[k] = v; if (k === 'class') v.split(' ').forEach(x => this.classes.add(x)); if (k.startsWith('data-')) this.dataset[k.slice(5).replace(/-([a-z])/g, (_, x) => x.toUpperCase())] = v; }
 getAttribute(k) { return this.attrs[k]; }
 appendChild(e) { this.children.push(e); return e; }
 addEventListener(k, fn) { this.events[k] = fn; }
 querySelectorAll(s) { return this.children.flatMap(e => [...(s === '.ew-cell' && e.classes.has('ew-cell') ? [e] : []), ...e.querySelectorAll(s)]); }
 closest(s) { return s === '.ew-cell' && this.classes.has('ew-cell') ? this : null; }
 getBoundingClientRect() { return {}; }
}
const selectors = ['.ew-wheel', '.ew-result', '[data-act="reset"]', '[data-ew-finish]', '[data-ew-recommendations]', '[data-sp-again]'];
const nodes = Object.fromEntries(selectors.map(s => [s, new Element('div')]));
const root = { querySelector: s => nodes[s] };
let frozen = false, saved, describe, past, restart;
const EXW = {
 init: (_, fn) => fn(root), vibrate: () => {}, esc: s => String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'),
 links: Object.fromEntries(['breath', 'grounding', 'self-compassion', 'pleasant-plan', 'guilt-compass', 'impulse-pause', 'action-start'].map(x => [x, '/ex/' + x + '/'])),
 supportSession: (_, d, p, r) => { describe = d; past = p; restart = r; return { frozen: () => frozen, begin: () => !frozen, finish: s => { saved = JSON.parse(JSON.stringify(s)); frozen = true; return Promise.resolve({}); } }; }
};
vm.runInNewContext(fs.readFileSync('inc/ex-widgets/emotion-wheel/exw-emotion-wheel.js', 'utf8'), { EXW, document: { createElementNS: (_, t) => new Element(t), createElement: t => new Element(t) } });
const svg = nodes['.ew-wheel'];
const cells = svg.querySelectorAll('.ew-cell');
assert.equal(cells.length, 24);
const click = (id, level) => svg.events.click({ target: cells.find(c => c.dataset.emo === id && +c.dataset.lvl === level) });
click('joy', 1); click('fear', 0);
assert.match(nodes['.ew-result'].innerHTML, /Вина/);
assert.match(nodes['[data-ew-recommendations]'].innerHTML, /Дыхание/);
assert.equal(cells.find(c => c.dataset.emo === 'fear' && c.dataset.lvl === 0).getAttribute('aria-pressed'), 'true');
click('fear', 2);
assert.match(nodes['.ew-result'].innerHTML, /Опасение/);
assert.doesNotMatch(nodes['.ew-result'].innerHTML, /<b>Ужас/);
click('fear', 2);
assert.doesNotMatch(nodes['.ew-result'].innerHTML, /Вина/);
click('fear', 1); click('anger', 1); click('sadness', 1);
assert.equal((nodes['[data-ew-recommendations]'].innerHTML.match(/class="ew-rec"/g) || []).length, 3);
nodes['[data-ew-finish]'].events.click();
assert.equal(saved.selected.joy, 1);
assert.equal(saved.order.length, 4);
assert.match(describe({ state: saved }), /Радость, Страх, Гнев, Грусть/);
click('trust', 1);
assert.doesNotMatch(nodes['.ew-result'].innerHTML, /<b>Доверие/);
const body = new Element('div'); past(body, { state: saved });
assert.match(body.innerHTML, /Вина/);
assert.equal(body.children.length, 1);
frozen = false; restart();
assert.equal(nodes['[data-ew-finish]'].disabled, true);
assert.equal(nodes['[data-ew-recommendations]'].hidden, true);
for (const a of ['joy','trust','fear','surprise','sadness','disgust','anger','anticipation']) for (let level = 0; level < 3; level++) { click(a, level); assert.match(nodes['.ew-result'].innerHTML, /ew-item/); click(a, level); }
console.log('emotion-wheel: selection, intensity, combinations, recommendation limit, snapshot, frozen input, history and restart passed');
