const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const crypto = require('node:crypto').webcrypto;

class Element {
  constructor() {
    this.listeners = {};
    this.attributes = {};
    this.dataset = {};
    this.children = [];
    this.hidden = false;
    this.disabled = false;
    this.checked = false;
    this.textContent = '';
    this.value = '';
    this.style = { setProperty: (key, value) => { this.styles[key] = value; } };
    this.styles = {};
    const classes = new Set();
    this.classList = {
      add: key => classes.add(key),
      remove: key => classes.delete(key),
      toggle: key => { if (classes.has(key)) { classes.delete(key); return false; } classes.add(key); return true; }
    };
  }
  addEventListener(type, callback) { this.listeners[type] = callback; }
  getAttribute(key) { return this.attributes[key]; }
  setAttribute(key, value) { this.attributes[key] = value; }
  querySelectorAll() { return []; }
  querySelector() { return null; }
  closest() { return null; }
  getBoundingClientRect() { return { width: 390, height: 400 }; }
  replaceChildren() { this.children = []; }
  append(...items) { this.children.push(...items); }
  focus() { this.focused = true; }
  fire(type, event = {}) { return this.listeners[type]?.({ target: this, ...event }); }
}

function run(file, context) {
  vm.runInContext(fs.readFileSync(path.join(__dirname, '..', file), 'utf8'), context, { filename: file });
}

function paletteFixture(value, blocked = false) {
  const root = new Element(), button = new Element(), metas = [new Element(), new Element()];
  const storage = new Map([['zl-pal', value]]);
  const context = vm.createContext({
    window: {},
    document: { documentElement: root, querySelectorAll: () => metas, querySelector: () => button },
    localStorage: {
      getItem: key => { if (blocked) throw Error('blocked'); return storage.get(key); },
      setItem: (key, val) => { if (blocked) throw Error('blocked'); storage.set(key, val); }
    }
  });
  run('js/zl-palette.js', context);
  return { root, button, metas, storage, api: context.window.ZLPalette };
}

function modeFixture(hash = '', internal = false, saved = null, blocked = false) {
  const root = new Element(), work = new Element(), me = new Element(), header = new Element(), dock = new Element();
  const tabs = ['work', 'me'].map(key => {
    const tab = new Element();
    tab.dataset.homeMode = key;
    tab.setAttribute('aria-controls', 'zl-' + key);
    return tab;
  });
  const listeners = {};
  const location = { hash, pathname: '/zenlib/', search: '?zl_search=breath' };
  const replacements = [];
  const storage = new Map(saved ? [['zl-home-mode', saved]] : []);
  const context = vm.createContext({
    localStorage: {
      getItem(key) { if (blocked) throw Error('blocked'); return storage.get(key); },
      setItem(key, value) { if (blocked) throw Error('blocked'); storage.set(key, value); }
    },
    window: {
      scrollY: 0, location,
      history: { state: { page: 1 }, replaceState(state, title, url) { replacements.push({ state, url }); location.hash = ''; } },
      addEventListener: (type, callback) => { listeners[type] = callback; }, scrollTo() {}
    },
    document: {
      documentElement: root,
      getElementById: id => ({ 'zl-work': work, 'zl-me': me, 'top-bar': header })[id] || null,
      querySelector: selector => selector === '.zl-dock' ? dock : null,
      querySelectorAll: selector => selector === '.zl-mode [data-home-mode]' && !internal ? tabs : [],
      activeElement: new Element()
    }
  });
  if (!internal) {
    const design = fs.readFileSync(path.join(__dirname, '..', 'inc/zl-design.php'), 'utf8');
    vm.runInContext(design.match(/<<<'JS'\n([\s\S]*?)\nJS,/)[1], context);
  }
  run('js/zl-shell.js', context);
  return { root, work, me, tabs, listeners, location, replacements, storage };
}

function weatherFixture(loggedIn = true) {
  const widget = new Element(), hero = new Element(), save = new Element(), feedback = new Element(), history = new Element();
  const front = new Element(), back = new Element(), nextFront = new Element(), nextBack = new Element();
  const canvas = new Element();
  canvas.getContext = () => null;
  front.querySelector = () => nextFront;
  back.querySelector = () => nextBack;
  const keys = ['fog', 'drizzle', 'storm', 'thunder', 'calm', 'sun', 'heat'];
  const buttons = keys.map(key => { const el = new Element(); el.dataset.weather = key; return el; });
  const nodes = {
    '.note': hero, canvas, '.note-save': save, '.weather-feedback': feedback,
    '.weather-history': history, '.weather-message': new Element(),
    '.weather-caption strong': new Element(), '.weather-caption small': new Element(),
    '.note-front': front, '.note-back': back
  };
  widget.querySelector = selector => nodes[selector] || buttons.find(button => selector.includes('"' + button.dataset.weather + '"'));
  widget.querySelectorAll = selector => selector === '[data-weather]' ? buttons : selector === '.note-next' ? [nextFront, nextBack] : [];
  const fixture = { fail: false, loseResponse: false, entries: [], calls: [] };
  const context = vm.createContext({
    window: {}, document: { querySelector: () => widget, createElement: tag => { const el = new Element(); if (tag === 'canvas') el.getContext = () => null; return el; } },
    ZL_WEATHER: { ajax: '/ajax' }, FormData, crypto, Uint8Array,
    fetch: async (url, options) => {
      const action = options.body.get('action');
      fixture.calls.push({ action, weather: options.body.get('weather'), sid: options.body.get('sid'), nonce: options.body.get('nonce'), cache: options.cache });
      if (action === 'zl_weather_bootstrap') return { ok: true, json: async () => ({ success: true, data: { auth: loggedIn, user: loggedIn ? 42 : 0, nonce: 'fresh', history: [] } }) };
      if (fixture.fail) throw Error('offline');
      const sid = options.body.get('sid');
      if (!fixture.entries.some(entry => entry.sid === sid)) fixture.entries.push({ sid, weather: options.body.get('weather'), time: '7 окт, 09:00', date: '2026-10-07T01:00:00Z' });
      if (fixture.loseResponse) { fixture.loseResponse = false; throw Error('lost response'); }
      return { ok: true, json: async () => ({ success: true, data: { history: [...fixture.entries].reverse() } }) };
    }
  });
  run('js/zl-weather.js', context);
  return { fixture, buttons, save, feedback, history, nextFront, nextBack, front, back };
}

function noteFixture(pid, homeEditor = false, delayed = false) {
  const note = new Element();
  const state = { title: 'Мой список', zametka: '', color: 'white', home: false, list: [{ title: 'Утро', tasks: [{ text: 'Вода', done: true, prior: false }] }] };
  note.setAttribute('data-cfg', JSON.stringify({ pid, ajax: '/ajax', nonce: 'note', state, home_editor: homeEditor }));
  const nodes = Object.fromEntries(['[data-sections]', '[data-status]', '[data-title]', '[data-home]', '[data-home-main]', '[data-add-section]', '[name="zl_lfk_data"]', '[type="submit"]'].map(key => [key, new Element()]));
  note.querySelector = selector => nodes[selector] || null;
  const calls = [], timers = [], releases = [];
  const context = vm.createContext({
    window: { addEventListener() {} },
    document: { getElementById: id => id === 'zlNote' ? note : null, querySelectorAll: () => [] },
    localStorage: { getItem: () => null, setItem() {} },
    FormData, navigator: {},
    setTimeout: callback => { timers.push(callback); return timers.length; }, clearTimeout() {},
    fetch: async (url, options) => { calls.push(JSON.parse(options.body.get('data'))); if (delayed) await new Promise(resolve => releases.push(resolve)); return { json: async () => ({ success: true, data: { at: '09:00' } }) }; }
  });
  run('js/zl-notes.js', context);
  return { note, nodes, calls, timers, releases };
}

function collapseFixture(values = {}, animated = false, blocked = false) {
  const storage = new Map(Object.entries(values));
  const buttons = ['daily', 'plan', 'checklist'].map(key => {
    const el = new Element();
    el.setAttribute('data-home-collapse', key);
    el.setAttribute('aria-controls', key);
    return el;
  });
  const bodies = Object.fromEntries(buttons.map(b => [b.getAttribute('aria-controls'), new Element()]));
  const animations = [];
  if (animated) Object.values(bodies).forEach(body => {
    body.animate = () => { const a = { cancel() { this.cancelled = true; } }; animations.push(a); return a; };
  });
  const context = vm.createContext({
    window: { dispatchEvent() {} }, Event: class {},
    document: {
      querySelector: () => null,
      querySelectorAll: selector => selector === '[data-home-collapse]' ? buttons : [],
      getElementById: id => bodies[id]
    },
    localStorage: {
      getItem(key) { if (blocked) throw Error('blocked'); return storage.get(key); },
      setItem(key, value) { if (blocked) throw Error('blocked'); storage.set(key, value); }
    }
  });
  run('js/zl-home.js', context);
  return { buttons, bodies, storage, animations };
}

const tick = () => new Promise(resolve => setImmediate(resolve));

(async () => {
  let palette = paletteFixture('"dusk"');
  assert.equal(palette.root.dataset.palette, 'dusk');
  assert.equal(palette.metas[0].content, '#F1F4FB');
  assert.equal(palette.metas[1].content, '#F1F4FB');
  assert.equal(palette.api.next(), 'mono');
  assert.equal(palette.storage.get('zl-pal'), '"mono"');
  const seen = new Set();
  for (let i = 0; i < 7; i++) seen.add(palette.api.next());
  assert.equal(seen.size, 7);
  assert.equal(paletteFixture('"unknown"').root.dataset.palette, 'sage');
  assert.equal(paletteFixture('bad-json', true).root.dataset.palette, 'sage');
  console.log('PASS palette restoration, seven schemes, invalid and blocked storage');

  const mode = modeFixture();
  assert.equal(mode.work.hidden, false);
  assert.equal(mode.me.hidden, true);
  assert.equal(mode.root.dataset.homeMode, 'work');
  mode.listeners.pageshow({ persisted: false });
  mode.tabs[1].fire('click');
  assert.equal(mode.me.hidden, false);
  assert.equal(mode.work.hidden, true);
  assert.equal(mode.root.dataset.homeMode, 'me');
  mode.listeners.pageshow({ persisted: true });
  assert.equal(mode.me.hidden, false);
  assert.equal(mode.work.hidden, true);
  assert.equal(mode.tabs[1].getAttribute('aria-selected'), 'true');
  mode.tabs[0].fire('keydown', { key: 'ArrowRight', preventDefault() {} });
  assert.equal(mode.me.hidden, false);
  assert.equal(mode.tabs[1].focused, true);
  console.log('PASS explicit mode switching and remembered mode after page restoration');

  const linkedMe = modeFixture('#zl-me');
  assert.equal(linkedMe.root.dataset.homeMode, 'me');
  assert.equal(linkedMe.location.hash, '');
  assert.equal(linkedMe.me.hidden, false);
  assert.equal(linkedMe.work.hidden, true);
  assert.equal(linkedMe.tabs[1].getAttribute('aria-selected'), 'true');
  linkedMe.listeners.pageshow({ persisted: false });
  assert.equal(linkedMe.me.hidden, false);
  assert.equal(linkedMe.work.hidden, true);
  assert.equal(linkedMe.replacements[0].url, '/zenlib/?zl_search=breath');
  assert.equal(linkedMe.replacements[0].state.page, 1);
  linkedMe.listeners.pageshow({ persisted: false });
  assert.equal(linkedMe.work.hidden, true);
  assert.equal(linkedMe.me.hidden, false);
  const reloaded = modeFixture(linkedMe.location.hash, false, linkedMe.storage.get('zl-home-mode'));
  assert.equal(reloaded.work.hidden, true);
  assert.equal(reloaded.me.hidden, false);
  const linkedWork = modeFixture('#zl-work');
  linkedWork.listeners.pageshow({ persisted: false });
  assert.equal(linkedWork.work.hidden, false);
  assert.equal(linkedWork.location.hash, '');
  const restored = modeFixture('#zl-me');
  restored.listeners.pageshow({ persisted: true });
  assert.equal(restored.work.hidden, true);
  assert.equal(restored.me.hidden, false);
  const unrelated = modeFixture('#other');
  unrelated.listeners.pageshow({ persisted: false });
  assert.equal(unrelated.work.hidden, false);
  assert.equal(unrelated.location.hash, '#other');
  assert.equal(unrelated.replacements.length, 0);
  const internal = modeFixture('#zl-me', true);
  internal.listeners.pageshow({ persisted: false });
  assert.equal(internal.location.hash, '#zl-me');
  assert.equal(internal.replacements.length, 0);
  assert.equal(modeFixture('#zl-work', false, 'me').root.dataset.homeMode, 'work');
  assert.equal(modeFixture('', false, 'me').root.dataset.homeMode, 'me');
  assert.equal(modeFixture('', false, 'invalid').root.dataset.homeMode, 'work');
  const blockedMode = modeFixture('', false, 'me', true);
  blockedMode.tabs[1].fire('click');
  assert.equal(blockedMode.root.dataset.homeMode, 'me');
  reloaded.storage.set('zl-home-mode', 'work');
  reloaded.listeners.pageshow({ persisted: true });
  assert.equal(reloaded.work.hidden, false);
  console.log('PASS remembered mode before display, hash priority, bfcache, invalid and blocked storage');

  const folds = collapseFixture({ 'zl-plan-open': '0' });
  assert.equal(folds.bodies.plan.hidden, true);
  folds.buttons[0].fire('click');
  assert.equal(folds.bodies.daily.hidden, true);
  assert.equal(folds.bodies.checklist.hidden, false);
  folds.buttons[1].fire('click');
  assert.equal(folds.bodies.plan.hidden, false);
  const foldsReloaded = collapseFixture(Object.fromEntries(folds.storage));
  assert.equal(foldsReloaded.bodies.daily.hidden, true);
  assert.equal(foldsReloaded.bodies.plan.hidden, false);
  const animatedFold = collapseFixture({}, true);
  animatedFold.buttons[2].fire('click');
  const interrupted = animatedFold.animations[0];
  animatedFold.buttons[2].fire('click');
  assert.equal(interrupted.cancelled, true);
  interrupted.onfinish();
  assert.equal(animatedFold.bodies.checklist.hidden, false);
  animatedFold.animations[1].onfinish();
  assert.equal(animatedFold.buttons[2].getAttribute('aria-expanded'), 'true');
  assert.equal(animatedFold.bodies.checklist.hidden, false);
  const blockedFolds = collapseFixture({}, false, true);
  blockedFolds.buttons[0].fire('click');
  assert.equal(blockedFolds.bodies.daily.hidden, true);
  console.log('PASS independent collapsible blocks, restoration, interrupted animation and blocked storage');

  let weather = weatherFixture();
  await tick();
  assert.equal(weather.save.disabled, false);
  weather.buttons[0].fire('click');
  await weather.save.fire('click');
  assert.equal(weather.fixture.entries[0].weather, 'fog');
  assert.equal(weather.fixture.calls[1].nonce, 'fresh');
  assert.equal(weather.fixture.calls[1].cache, 'no-store');
  assert.match(weather.fixture.calls[1].sid, /^[a-f0-9-]{36}$/);
  assert.equal(weather.history.children[0].children[0].textContent, 'Туман');
  weather.fixture.loseResponse = true;
  weather.buttons[1].fire('click');
  await weather.save.fire('click');
  assert.match(weather.feedback.textContent, /Не сохранилось/);
  const lostSid = weather.fixture.calls.at(-1).sid;
  await weather.save.fire('click');
  assert.equal(weather.fixture.calls.at(-1).sid, lostSid);
  assert.equal(weather.fixture.entries.length, 2);
  assert.match(weather.feedback.textContent, /Сохранено: Морось/);
  weather.fixture.fail = true;
  await weather.save.fire('click');
  assert.match(weather.feedback.textContent, /Не сохранилось/);
  assert.equal(weather.fixture.entries.length, 2);
  assert.equal(weather.save.disabled, false);
  weather.nextFront.fire('click');
  assert.equal(weather.front.inert, true);
  assert.equal(weather.back.inert, false);
  weather.nextBack.fire('click');
  assert.equal(weather.front.inert, false);
  console.log('PASS weather persistence, lost-response retry, offline feedback and flip focus');

  weather = weatherFixture(false);
  await tick();
  await weather.save.fire('click');
  assert.equal(weather.save.disabled, true);
  assert.equal(weather.fixture.calls.length, 1);
  assert.equal(weather.fixture.entries.length, 0);
  console.log('PASS guest weather remains unsaved');

  for (const pid of [0, 42]) {
    const note = noteFixture(pid);
    note.nodes['[data-home]'].checked = true;
    note.nodes['[data-home]'].fire('change');
    if (pid) { note.timers.at(-1)(); await tick(); assert.equal(note.calls[0].home, true); }
    note.note.fire('submit');
    const payload = JSON.parse(note.nodes['[name="zl_lfk_data"]'].value);
    assert.equal(payload.home, true);
    assert.equal(payload.list[0].tasks[0].text, 'Вода');
    assert.equal(payload.list[0].tasks[0].done, true);
  }
  console.log('PASS selected checklist flag in creation, editing and autosave');
  const main = noteFixture(42, true, true);
  main.nodes['[data-home-main]'].checked = true;
  main.nodes['[data-home-main]'].fire('change');
  main.timers.at(-1)();
  await tick();
  assert.equal(main.calls[0].home_main, true);
  main.nodes['[data-title]'].value = 'Новое название';
  main.nodes['[data-title]'].fire('input');
  main.timers.at(-1)();
  assert.equal(main.calls.length, 1);
  main.releases.shift()();
  await tick();
  assert.equal(main.calls.length, 2);
  assert.equal(main.calls[1].title, 'Новое название');
  main.releases.shift()();
  await tick();
  let prevented = false;
  main.note.fire('submit', { preventDefault() { prevented = true; } });
  assert.equal(prevented, true);
  assert.equal(main.note.__submitting, undefined);
  main.releases.shift()();
  await tick();
  main.nodes['[data-add-section]'].fire('click');
  assert.match(main.nodes['[data-sections]'].innerHTML, /data-si="1"/);
  assert.match(main.nodes['[data-sections]'].innerHTML, /data-act="add-task"/);
  console.log('PASS main checklist flag, inline save without redirect, adding sections and serialized latest-state autosave');

})().catch(error => { console.error(error); process.exitCode = 1; });



