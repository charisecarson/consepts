(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const root = document.documentElement;
  const store = {
    get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };

  const isObj = v => !!v && typeof v === 'object' && !Array.isArray(v);
  const BASIC_NEEDS = [
    { k: 'water', n: 'Вода', q: 'Сколько воды сегодня?', a: ['Пью в течение дня', 'Пара глотков', 'Только кофе или энергетики'] },
    { k: 'food', n: 'Еда', q: 'Когда была нормальная еда, не перекус?', a: ['Меньше 4 часов назад', '4–8 часов назад', 'Больше 8 часов или не помню'] }
  ];
  const arrs = (o, ...ks) => { ks.forEach(k => { o[k] = Array.isArray(o[k]) ? o[k].filter(x => x !== null && x !== undefined) : []; }); return o; };
  const SHAPE = {
    'vdoh-plan': o => { arrs(o, 'items'); o.items = o.items.filter(isObj); return o; },
    'vdoh-plan-hard': o => arrs(o, 'signs', 'self', 'people', 'pros', 'safe'),
    'vdoh-support': o => arrs(o, 'people', 'places', 'acts', 'things'),
    'vdoh-values': l => l.filter(isObj).map(x => arrs(x, 'v')),
    'vdoh-good': l => l.filter(isObj).map(x => arrs(x, 'items')),
    'vdoh-voice': l => l.filter(x => typeof x === 'string'),
    'vdoh-fav': l => l.filter(x => typeof x === 'string'),
    'vdoh-hidden': l => l.filter(x => typeof x === 'string')
  };
  const jget = (k, d) => {
    let v;
    try { v = JSON.parse(store.get(k)); } catch (e) { return d; }
    if (v === null || v === undefined) return d;
    if (Array.isArray(d)) v = Array.isArray(v) ? v.filter(x => x !== null && x !== undefined) : null;
    else if (typeof d === 'number') v = Number.isFinite(+v) && typeof v !== 'object' ? +v : null;
    else if (d === null || typeof d === 'object') v = isObj(v) ? v : null;
    else if (typeof v !== typeof d) v = null;
    if (v === null) return d;
    try { return SHAPE[k] ? SHAPE[k](v) : v; } catch (e) { return d; }
  };
  const SAVE_LIMITS = { 'vdoh-voice': 20, 'vdoh-letters': 30, 'vdoh-bodymaps': 12, 'vdoh-values': 12, 'vdoh-worries': 30, 'vdoh-good': 90, 'vdoh-thoughts': 20 };
  const jset = (k, v) => {
    const limit = SAVE_LIMITS[k];
    if (limit && Array.isArray(v)) {
      const old = jget(k, []);
      if (old.length >= limit && v.length > old.length) {
        if (!confirm('Достигнут лимит записей. Заменить старейшую запись новой? Отмена сохранит прежние записи и текущий ввод.')) return false;
        const oldest = old.reduce((a, x, i) => isObj(x) && (+x.t || 0) < (+old[a]?.t || 0) ? i : a, isObj(old[0]) ? 0 : old.length - 1);
        const target = JSON.stringify(old[oldest]);
        const index = v.findIndex(x => JSON.stringify(x) === target);
        if (index >= 0) v = v.filter((_, i) => i !== index);
      }
    }
    if (Array.isArray(v) && ['vdoh-future','vdoh-worries','vdoh-good','vdoh-thoughts','vdoh-letters','vdoh-bodymaps','vdoh-values','vdoh-deferred'].includes(k)) {
      const old = jget(k, []);
      const identity = x => JSON.stringify(isObj(x) ? Object.fromEntries(Object.entries(x).filter(([k])=>k!=='seen')) : x);
      const identities = new Set(old.map(identity));
      v = v.map(x => isObj(x) && !x.id && !identities.has(identity(x)) ? { ...x, id: `m${Date.now()}-${Math.random().toString(36).slice(2,9)}`, v: 1, source: k, updated: Date.now() } : x);
    }
    return mineSave(k, v);
  };
  const safe = (f, d) => { try { return f(); } catch (e) { return d; } };
  const BROKEN = '<p class="sh-note">Эту запись не получилось прочитать — возможно, файл был повреждён. Её можно стереть в «Моём» или загрузить файл заново.</p>';
  const clamp01 = x => Math.min(1, Math.max(0, x));
  const ease = x => 0.5 - 0.5 * Math.cos(Math.PI * clamp01(x));
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const plural = (n, f) => { const a = n % 10, b = n % 100; return f[(b > 10 && b < 20) ? 2 : a === 1 ? 0 : (a >= 2 && a <= 4) ? 1 : 2]; };
  const minutesText = n => `${n} ${plural(n, ['минута', 'минуты', 'минут'])}`;
  const fmtTime = s => { s = Math.max(0, Math.ceil(s)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
  const practiceDuration = p => p.durationLabel || (p.durationSeconds ? `${fmtTime(p.durationSeconds)} движения` : minutesText(p.min));
  const assetVersion = () => ($('script[src*="js/data.js"]')?.getAttribute('src') || '').match(/[?&]v=(\d+)/)?.[1] || '';
  const fmtDate = t => new Date(t).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' });
  const ui = { sheetOpen: false };
  const minePage = $('#minePage');
  let mineOpen = false;

  const toastEl = $('#toast');
  let toastTimer;
  function toast(msg, action) {
    toastEl.textContent = msg;
    toastEl.classList.toggle('has-action', !!action);
    if (action) {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'toast-btn'; b.textContent = action.label;
      b.addEventListener('click', () => { clearTimeout(toastTimer); toastEl.classList.remove('show'); action.run(); });
      toastEl.appendChild(b);
    }
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), action ? 6000 : 4200);
  }

  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  const layers = [];
  let skipPops = 0;
  const afterPop = [];
  const baseURL = () => '/' + location.search;
  const sheetViews = new Map();
  let entryId = 0, sheetDepth = 0, restoringSheet = false;
  let practiceNavigation = null, sheetOriginY = 0;
  function restoreOriginScroll(y = sheetOriginY, originMine = mineOpen) {
    requestAnimationFrame(() => requestAnimationFrame(() => {
      if (!ui.sheetOpen && mineOpen === originMine && !menu.classList.contains('open')) window.scrollTo({ top: y, behavior: 'instant' });
    }));
  }
  function pushLayer(name, close, url) {
    layers.push({ name, close });
    try { history.pushState({ vdoh: name, vdohEntry: ++entryId, vdohDepth: name === 'sheet' ? 1 : 0 }, '', url || location.href); } catch (e) {}
  }
  function dropLayer(name, then) {
    const i = layers.map(l => l.name).lastIndexOf(name);
    if (i < 0) { if (then) then(); return; }
    layers.splice(i, 1);
    skipPops++;
    if (then) afterPop.push(then);
    if (name === 'sheet') history.go(-(history.state?.vdohDepth || 1));
    else history.back();
  }
  addEventListener('popstate', e => {
    if (diaryGuardPop(e)) return;
    savePracticeDraft();
    if (skipPops) {
      skipPops--;
      if (!skipPops) afterPop.splice(0).forEach(f => f());
      return;
    }
    const route = readRoute();
    if (route?.kind === 'mine' && e.state?.vdoh !== 'sheet') {
      const top = layers[layers.length - 1];
      if (top && top.name !== 'sheet') layers.pop().close();
      openMine(true); return;
    }
    if (e.state?.vdoh === 'sheet' || (location.hash && route && (route.item || route.kind === 'mine'))) {
      const top = layers[layers.length - 1];
      if (top && top.name !== 'sheet') { layers.pop().close(); if (ui.sheetOpen) return; }
      restoreSheet();
      return;
    }
    const top = layers.pop();
    if (top) top.close();
    if (!ui.sheetOpen) { showHome(); syncPageMeta(); restoreOriginScroll(e.state?.vdohScrollY ?? sheetOriginY); }
  });

  const themeBtn = $('#themeToggle');
  const themeMeta = $('meta[name="theme-color"]');
  function applyTheme(t) {
    root.dataset.theme = t;
    const dark = t === 'dark';
    themeBtn.setAttribute('aria-pressed', String(dark));
    themeBtn.setAttribute('aria-label', dark ? 'Включить дневной режим' : 'Включить ночной режим');
    themeMeta.setAttribute('content', dark ? '#161614' : '#F4EFE6');
    moodColors = null;
  }
  let moodColors = null;
  applyTheme(root.dataset.theme === 'dark' ? 'dark' : 'light');
  themeBtn.addEventListener('click', () => {
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    store.set('vdoh-theme', next);
    if (!document.startViewTransition) { applyTheme(next); return; }
    const r = themeBtn.getBoundingClientRect();
    const x = r.left + r.width / 2, y = r.top + r.height / 2;
    const end = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    root.classList.add('vt');
    const vt = document.startViewTransition(() => applyTheme(next));
    vt.ready.then(() => root.animate({ clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${end}px at ${x}px ${y}px)`] },
      { duration: 900, easing: 'cubic-bezier(.77,0,.18,1)', pseudoElement: '::view-transition-new(root)' })).catch(() => {});
    vt.finished.finally(() => root.classList.remove('vt'));
  });

  const header = $('.top');
  const onScroll = () => header.classList.toggle('scrolled', scrollY > 8);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  const menu = $('#menu'), burger = $('#burger');
  menu.inert = true;
  function setMenu(open, fromHistory) {
    if (open === menu.classList.contains('open')) return;
    if (open) pushLayer('menu', () => setMenu(false, true));
    else if (!fromHistory) dropLayer('menu');
    menu.classList.toggle('open', open);
    menu.inert = !open;
    if (ui.sheetOpen) sheet.inert = open;
    menu.setAttribute('aria-hidden', String(!open));
    document.body.classList.toggle('menu-open', open);
    root.classList.toggle('lock', open || ui.sheetOpen);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
  }
  function closeMenuThen(fn) {
    if (!menu.classList.contains('open')) { fn(); return; }
    menu.classList.remove('open'); menu.inert = true;
    if (ui.sheetOpen) sheet.inert = false; menu.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('menu-open'); if (!ui.sheetOpen) root.classList.remove('lock');
    burger.setAttribute('aria-expanded', 'false'); burger.setAttribute('aria-label', 'Открыть меню');
    dropLayer('menu', fn);
  }
  burger.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
  $$('a[href^="#"]', menu).forEach(a => a.addEventListener('click', e => {
    e.preventDefault();
    const id = a.getAttribute('href').slice(1);
    const go = () => id === 'tests' ? goTests() : scrollToId(id);
    closeMenuThen(() => ui.sheetOpen ? closeSheet(go) : go());
  }));
  addEventListener('keydown', e => { if (e.key === 'Escape' && menu.classList.contains('open')) setMenu(false); });

  function scrollToId(id, focusSel) {
    if (diaryEditor?.dirty) { diaryAskLeave(() => scrollToId(id, focusSel)); return; }
    diaryEditor = null;
    if (mineOpen) {
      showHome();
      history.pushState(null, '', baseURL() + '#' + id);
      syncPageMeta();
    }
    const el = document.getElementById(id);
    if (!el) return;
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    const f = focusSel ? $(focusSel) : null;
    if (f) { if (!f.hasAttribute('tabindex')) f.setAttribute('tabindex', '-1'); setTimeout(() => f.focus({ preventScroll: true }), 600); }
  }
  $$('main a[href^="#"]').forEach(a => a.addEventListener('click', e => {
    const id = a.getAttribute('href').slice(1);
    if (!document.getElementById(id)) return;
    e.preventDefault(); scrollToId(id);
  }));

  const pop = $('#pop'), popScrim = $('#popScrim');
  let popOnClose = null, popHideTimer = null;
  const CLOSE_ICO = '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  function openPop(title, html, bind, onClose, full = false) {
    clearTimeout(popHideTimer);
    const was = !pop.hidden && pop.classList.contains('open');
    pop.innerHTML = `<div class="pop-grip" aria-hidden="true"></div><div class="pop-head"><h2 id="popTitle">${esc(title)}</h2>
      <button class="icon-btn sm" type="button" data-pop-close aria-label="Закрыть">${CLOSE_ICO}</button></div>${html}`;
    popOnClose = onClose || null;
    pop.classList.toggle('full', !!full);
    pop.classList.remove('picker');
    if (!was) {
      pushLayer('pop', () => closePop(true));
      pop.hidden = false; popScrim.hidden = false;
      root.classList.add('lock');
      requestAnimationFrame(() => requestAnimationFrame(() => { pop.classList.add('open'); popScrim.classList.add('open'); }));
    }
    $('[data-pop-close]', pop).addEventListener('click', () => closePop());
    if (bind) bind(pop);
    setTimeout(() => { const f = $('[data-pop-close]', pop); if (f) f.focus({ preventScroll: true }); }, 60);
  }
  function closePop(fromHistory, then) {
    if (pop.hidden) { if (then) then(); return; }
    if (fromHistory !== true) dropLayer('pop', then);
    pop.classList.remove('open'); popScrim.classList.remove('open');
    if (!ui.sheetOpen && !menu.classList.contains('open')) root.classList.remove('lock');
    const f = popOnClose; popOnClose = null; if (f) f();
    popHideTimer = setTimeout(() => { pop.hidden = true; popScrim.hidden = true; pop.innerHTML = ''; }, 460);
    if (fromHistory === true && then) then();
  }
  popScrim.addEventListener('click', () => closePop());
  addEventListener('keydown', e => { if (e.key === 'Escape' && !pop.hidden && pop.classList.contains('open')) { e.stopPropagation(); closePop(); } }, true);

  const Settings = {
    viz: ['circle', 'wave', 'lungs', 'shape'].includes(store.get('vdoh-viz')) ? store.get('vdoh-viz') : 'circle',
    snd: ['birds', 'relax', 'rain', 'forest', 'breath'].includes(store.get('vdoh-snd')) ? store.get('vdoh-snd') : 'birds',
    vib: store.get('vdoh-vib') !== '0',
    set(k, v) { this[k] = v; store.set('vdoh-' + k, typeof v === 'boolean' ? (v ? '1' : '0') : v); Players.forEach(p => p.sync()); }
  };
  const canVibrate = 'vibrate' in navigator;
  const vib = ms => { if (Settings.vib && canVibrate && (!navigator.userActivation || navigator.userActivation.hasBeenActive)) try { navigator.vibrate(ms); } catch (e) {} };

  const Snd = {
    on: store.get('vdoh-psound') === '1',
    listener: null,
    set(v) {
      this.on = v;
      if (v && !AudioKit.ensure()) { this.on = false; toast('Звук недоступен в этом браузере.'); }
      store.set('vdoh-psound', this.on ? '1' : '0');
      Players.forEach(p => { if (!ui.sheetOpen || p !== heroPlayer) p.globalSound(this.on); });
      syncGlobalSound();
      if (this.listener) this.listener(this.on);
    }
  };

  const chargeVisual = () => { const v = store.get('vdoh-charge-visual'); return ['girl', 'cat', 'both'].includes(v) ? v : 'both'; };

  const globalSound = $('#globalSound');
  function syncGlobalSound() {
    if (!globalSound) return;
    globalSound.setAttribute('aria-pressed', String(Snd.on));
    globalSound.setAttribute('aria-label', Snd.on ? 'Выключить звук' : 'Включить звук');
  }
  if (globalSound) globalSound.addEventListener('click', () => Snd.set(!Snd.on));
  syncGlobalSound();

  function setLabel(el, txt) {
    if (!el || el.textContent === txt) return;
    el.textContent = txt;
    el.animate([{ opacity: 0, transform: 'translateY(4px)' }, { opacity: 1, transform: 'none' }], { duration: 500, easing: 'ease-out' });
  }

  const DEBUG = /[?&]debug\b/.test(location.search);
  let lastErr = 0;
  function reportError(e) { if (!DEBUG || Date.now() - lastErr < 3000) return; lastErr = Date.now(); toast('Ошибка: ' + (e && e.message ? e.message : e)); }
  addEventListener('error', e => reportError(e.error || e.message));
  addEventListener('unhandledrejection', e => reportError(e.reason));
  function loop(fn) {
    let stopped = false, last = performance.now();
    const f = now => {
      if (stopped) return;
      const dt = Math.max(0, Math.min(.05, (now - last) / 1000));
      last = Math.max(last, now);
      try { fn(dt, now / 1000); } catch (e) { console.error(e); reportError(e); }
      if (!stopped) requestAnimationFrame(f);
    };
    requestAnimationFrame(f);
    return () => { stopped = true; };
  }

  function phaseAt(seq, total, tau) {
    tau = ((tau % total) + total) % total;
    let acc = 0;
    for (let i = 0; i < seq.length; i++) {
      const [ph, d, target] = seq[i];
      if (tau < acc + d || i === seq.length - 1) {
        const startLevel = seq[(i - 1 + seq.length) % seq.length][2];
        const k = d <= 0 ? 1 : clamp01((tau - acc) / d);
        return { idx: i, ph, level: startLevel + (target - startLevel) * ease(k), remain: Math.max(0, d - (tau - acc)) };
      }
      acc += d;
    }
    return { idx: 0, ph: seq[0][0], level: 0, remain: seq[0][1] };
  }

  const ICON = {
    pause: '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="5.5" width="3.4" height="13" rx="1.2" fill="currentColor"/><rect x="13.6" y="5.5" width="3.4" height="13" rx="1.2" fill="currentColor"/></svg>',
    play: '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M8.6 5.8v12.4l10.2-6.2z" fill="currentColor"/></svg>',
    prev: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>',
    next: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>',
    sound: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><g class="ico-mute"><path d="M4.6 10v4h3l4.2 3.6V6.4L7.6 10z"/><path d="M15.6 10l4 4M19.6 10l-4 4"/></g><g class="ico-sound"><path d="M4.6 10v4h3l4.2 3.6V6.4L7.6 10z"/><path d="M15.2 9.8a3.2 3.2 0 0 1 0 4.4M17.8 7.6a6.4 6.4 0 0 1 0 8.8"/></g></svg>',
    sliders: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M4 8.5h8.6M17.4 8.5H20M4 15.5h2.6M11.4 15.5H20"/><circle cx="15" cy="8.5" r="2.4"/><circle cx="9" cy="15.5" r="2.4"/></svg>',
    share: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>',
    upload: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3M7 8l5-5 5 5M5 13v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/></svg>',
    edit: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497zM15 5l4 4"/></svg>',
    arrow: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>'
  };
  const HEART = '<svg class="heart" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.3s-7.6-4.6-7.6-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.6 2.5c0 5.6-7.6 10.2-7.6 10.2z"/></svg>';

  const CHARACTER = `
    <g class="bp-ch" fill="none" stroke="currentColor" stroke-width="2">
      <g transform="translate(-12 -30) scale(1.1)">
        <path class="f" d="M112 132v30h16v-30"/>
        <g class="ch-body">
          <path class="f" d="M34 250c0-44 14-74 44-86 12-5 26-7 42-7s30 2 42 7c30 12 44 42 44 86"/>
          <path d="M100 158c3 9 11 14 20 14s17-5 20-14"/>
          <path d="M58 186c7 3 12 9 14 18M52 202c7 3 12 9 14 18M64 174c6 3 10 8 12 15M182 186c-7 3-12 9-14 18M188 202c-7 3-12 9-14 18M176 174c-6 3-10 8-12 15" stroke-width="1.5"/>
          <path class="f" d="M66 176c-4 20 0 38 14 46 10 6 24 6 36 2"/>
          <path d="M78 228c10 4 24 4 38-2M112 222l4 6M106 224l4 6"/>
        </g>
        <g class="ch-head">
          <path class="k" d="M141 100c11 5 16 17 14 30-1 9-5 17-10 22 2-9 2-17-1-24-2-6-5-10-7-15z"/>
          <ellipse class="tie" cx="142" cy="103" rx="4" ry="5.5" transform="rotate(-25 142 103)"/>
          <path class="f" d="M96 104c0-20 10-33 24-33s24 13 24 33c0 23-11 40-24 40s-24-17-24-40z"/>
          <path class="f" d="M96 110c-6-2-9 3-7 8s6 7 9 5M144 110c6-2 9 3 7 8s-6 7-9 5"/>
          <path class="k" d="M92 118c-9-32 4-56 31-56 27 0 37 24 31 54-1-9-4-15-8-19-3 7-9 10-15 10 3-4 4-8 3-13-7 8-20 12-32 11-3 4-6 8-7 13z"/>
          <path d="M107 112q5 4 10 0M123 112q5 4 10 0" stroke-width="1.8"/>
          <path d="M120 116c-2 6-3 9 0 11" stroke-width="1.6"/>
          <path d="M114 132q6 4 12 0" stroke-width="1.8"/>
          <circle class="b" cx="105" cy="124" r="4.5" stroke="none"/><circle class="b" cx="135" cy="124" r="4.5" stroke="none"/>
        </g>
        <g class="ch-hand">
          <path class="f" d="M114 220c4-8 14-12 26-11 8 1 16 4 20 8 3 3 2 7-2 7l-10-1c4 2 5 5 2 7-10 3-24 2-32-1-4-2-5-6-4-9z"/>
          <path d="M138 212c6 1 12 3 16 6M136 218c6 1 11 2 14 4" stroke-width="1.4"/>
        </g>
      </g>
    </g>`;
  const LUNG = 'M108 75 C103 61 96 58 87 65 C64 82 47 109 40 140 C35 160 30 186 34 196 C39 204 55 204 71 198 L94 190 C108 183 114 165 115 146 L115 103 C115 91 111 83 108 75 Z';
  const LUNG_BRANCHES = 'M108 103 C94 115 84 137 74 169 M97 118 C85 114 76 114 64 121 M85 138 C71 136 61 142 52 151 M78 157 C88 162 91 174 90 181 M100 114 C91 103 86 91 76 86 M87 102 C77 100 71 104 66 108 M91 128 C103 136 106 150 106 160 M81 146 C70 153 65 166 63 180 M75 113 L71 119 M62 144 L60 152 M88 169 L84 177';

  const Players = new Set();
  let playerSeq = 0;
  function breathGeometry(key) {
    let points, phases;
    if (key === 'long') {
      points = [[40, 65], [200, 65], [200, 175], [40, 175]];
      phases = [[points[0], points[1], points[2]], [points[2], points[3], points[0]]];
    } else if (key === 'box') {
      points = [[32, 32], [208, 32], [208, 208], [32, 208]];
    } else if (key === 'relax') {
      const [a, b, c] = BREATH[key].seq.map(x => x[1]);
      const x = (a * a + c * c - b * b) / (2 * c), y = Math.sqrt(a * a - x * x);
      const scale = 184 / Math.max(c, y);
      points = [[28, 120 + y * scale / 2], [28 + x * scale, 120 - y * scale / 2], [212, 120 + y * scale / 2]];
    } else {
      points = [[120, 30], [218, 200], [22, 200]];
    }
    if (!phases) phases = points.map((p, i) => [p, points[(i + 1) % points.length]]);
    const path = ps => ps.map((p, i) => (i ? 'L' : 'M') + p.map(n => n.toFixed(3)).join(' ')).join('');
    const lengths = phases.map(ps => ps.slice(1).map((p, i) => Math.hypot(p[0] - ps[i][0], p[1] - ps[i][1])));
    const center = points.reduce((s, p) => [s[0] + p[0] / points.length, s[1] + p[1] / points.length], [0, 0]);
    return {
      outline: path(points) + 'Z', paths: phases.map(path), center,
      at(idx, fraction) {
        const ps = phases[idx], ls = lengths[idx];
        let distance = clamp01(fraction) * ls.reduce((s, n) => s + n, 0);
        for (let i = 0; i < ls.length; i++) {
          if (distance <= ls[i] || i === ls.length - 1) {
            const k = distance / ls[i];
            return [ps[i][0] + (ps[i + 1][0] - ps[i][0]) * k, ps[i][1] + (ps[i + 1][1] - ps[i][1]) * k];
          }
          distance -= ls[i];
        }
      }
    };
  }
  function BreathPlayer(host, { pattern = 'long', hero = false, duration = 0, onDone = null } = {}) {
    const id = ++playerSeq;
    host.innerHTML = `
      <div class="bp">
        <div class="bp-stage">
          <svg viewBox="0 0 240 240" aria-hidden="true">
            <defs><clipPath id="bpc${id}"><circle cx="120" cy="120" r="111"/></clipPath></defs>
            <g data-v="circle">
              <circle class="bp-disc" cx="120" cy="120" r="70"/>
              <circle class="bp-guide" cx="120" cy="120" r="112"/>
              ${hero ? `<g clip-path="url(#bpc${id})">${CHARACTER}</g>` : ''}
            </g>
            <g data-v="wave" hidden>
              <path class="bp-wave-base" d="M14 196H226"/>
              <path class="bp-wave-path" d=""/>
              <circle class="bp-wave-dot" r="9" cx="14" cy="196"/>
            </g>
            <g data-v="shape" hidden>
              <path class="bp-shape-guide"/>
              <path class="bp-shape-phase"/>
              <circle class="bp-shape-dot" r="6"/>
              <text class="bp-shape-rhythm" text-anchor="middle" dominant-baseline="middle"></text>
            </g>
            <g data-v="lungs" hidden>
              <g class="bp-lungs">
                ${[0, 1].map(side => `<g${side ? ' transform="translate(240 0) scale(-1 1)"' : ''}>
                  <g class="bp-lung">
                    <defs><clipPath id="bpf${id}-${side}"><rect class="bp-lung-fill-level" x="20" y="58" width="200" height="0"/></clipPath></defs>
                    <path class="bp-lung-bg" d="${LUNG}"/>
                    <path class="bp-lung-branches" d="${LUNG_BRANCHES}"/>
                    <g clip-path="url(#bpf${id}-${side})">
                      <path class="bp-lung-fill" d="${LUNG}"/>
                      <path class="bp-lung-in" d="${LUNG_BRANCHES}"/>
                    </g>
                    <path class="bp-lung-line" d="${LUNG}"/>
                  </g>
                </g>`).join('')}
              </g>
              <path class="bp-airway" d="M115 28 L125 28 L125 82 C125 89 131 94 138 99 L133 109 C126 105 123 102 120 98 C117 102 114 105 107 109 L102 99 C109 94 115 89 115 82 Z"/>
            </g>
          </svg>
        </div>
        <div class="bp-text"><span class="bp-phase" aria-live="polite"></span><span class="bp-count" aria-hidden="true"></span><span class="bp-hint"></span></div>
        <div class="bp-controls">
          <button class="icon-btn tog" type="button" data-snd aria-pressed="false" aria-label="Включить звук">${ICON.sound}</button>
          <button class="icon-btn big" type="button" data-play aria-label="Пауза">${ICON.pause}</button>
          <button class="icon-btn" type="button" data-set aria-haspopup="dialog" aria-label="Настройки дыхания">${ICON.sliders}</button>
        </div>
        ${duration ? '<p class="bp-left" data-left></p><button class="link-btn" type="button" data-finish>Завершить</button>' : ''}
      </div>`;
    const el = $('.bp', host);
    const disc = $('.bp-disc', el), wavePath = $('.bp-wave-path', el), waveDot = $('.bp-wave-dot', el);
    const lungFills = $$('.bp-lung-fill-level', el), lungs = $$('.bp-lung', el);
    const shapeGuide = $('.bp-shape-guide', el), shapePhase = $('.bp-shape-phase', el), shapeDot = $('.bp-shape-dot', el), shapeRhythm = $('.bp-shape-rhythm', el);
    let geometry;
    const chBody = $('.ch-body', el), chHand = $('.ch-hand', el), chHead = $('.ch-head', el);
    const phaseEl = $('.bp-phase', el), countEl = $('.bp-count', el), hintEl = $('.bp-hint', el);
    const playBtn = $('[data-play]', el), sndBtn = $('[data-snd]', el), leftEl = $('[data-left]', el);
    const st = { key: pattern, seq: null, total: 0, t: 0, lead: 2.4, lastIdx: -1, level: 0, running: true, visible: true, elapsed: 0, sound: hero ? false : Snd.on, amb: null };
    const W = { x0: 14, x1: 226, top: 50, bot: 196 };

    function setPattern(key) {
      st.key = key; st.seq = BREATH[key].seq; st.total = st.seq.reduce((s, x) => s + x[1], 0);
      st.t = 0; st.lead = 2.4; st.lastIdx = -1;
      geometry = breathGeometry(key);
      shapeGuide.setAttribute('d', geometry.outline);
      shapeRhythm.textContent = BREATH[key].count.replaceAll('-', '–');
      shapeRhythm.setAttribute('x', geometry.center[0].toFixed(3));
      shapeRhythm.setAttribute('y', geometry.center[1].toFixed(3));
      let d = '';
      for (let i = 0; i <= 96; i++) {
        const tau = st.total * i / 96, { level } = phaseAt(st.seq, st.total, tau);
        d += (i ? 'L' : 'M') + (W.x0 + (W.x1 - W.x0) * i / 96).toFixed(1) + ' ' + (W.bot - (W.bot - W.top) * level).toFixed(1);
      }
      wavePath.setAttribute('d', d);
      setLabel(phaseEl, BREATH[key].start); setLabel(hintEl, ''); countEl.textContent = '';
      render(st.level, 0);
    }
    function sync() {
      $$('[data-v]', el).forEach(g => g.toggleAttribute('hidden', g.getAttribute('data-v') !== Settings.viz));
      if (st.amb) { st.amb.stop(); st.amb = null; }
      if (st.sound && st.running) {
        if (AudioKit.ensure()) st.amb = (AudioKit[Settings.snd] || AudioKit.birds)();
      }
      sndBtn.setAttribute('aria-pressed', String(st.sound));
      sndBtn.setAttribute('aria-label', st.sound ? 'Выключить звук' : 'Включить звук');
    }
    function setRunning(run) {
      st.running = run;
      playBtn.innerHTML = run ? ICON.pause : ICON.play;
      playBtn.setAttribute('aria-label', run ? 'Пауза' : 'Продолжить');
      if (!run) { setLabel(phaseEl, 'Пауза'); setLabel(hintEl, 'нажми, когда захочется продолжить'); countEl.textContent = ''; }
      else { st.lastIdx = -1; }
      sync();
    }
    function setSound(on) {
      st.sound = on;
      Snd.set(on);
      if (on && !AudioKit.ensure()) { st.sound = false; toast('Звук недоступен в этом браузере.'); }
      sync();
    }
    playBtn.addEventListener('click', () => setRunning(!st.running));
    sndBtn.addEventListener('click', () => setSound(!st.sound));
    $('[data-set]', el).addEventListener('click', () => openBreathSettings({ key: st.key, set: hero ? k => { setPattern(k); } : null }));
    const fin = $('[data-finish]', el);
    if (fin) fin.addEventListener('click', () => onDone && onDone());

    function render(level, now) {
      const r = hero ? 66 + level * 45 : 44 + level * 60;
      disc.setAttribute('r', r.toFixed(1));
      if (chBody) {
        chBody.setAttribute('transform', `translate(0 ${(-4 * level).toFixed(2)})`);
        chHand.setAttribute('transform', `translate(${(1.5 * level).toFixed(2)} ${(-9 * level).toFixed(2)})`);
        chHead.setAttribute('transform', `translate(0 ${(4 - 3 * level).toFixed(2)})`);
      }
      const cyc = st.total ? ((st.t % st.total) / st.total) : 0;
      const phase = phaseAt(st.seq, st.total, st.t);
      const point = geometry.at(phase.idx, 1 - phase.remain / st.seq[phase.idx][1]);
      shapeDot.setAttribute('cx', point[0].toFixed(3));
      shapeDot.setAttribute('cy', point[1].toFixed(3));
      shapePhase.setAttribute('d', geometry.paths[phase.idx]);
      waveDot.setAttribute('cx', (W.x0 + (W.x1 - W.x0) * cyc).toFixed(1));
      waveDot.setAttribute('cy', (W.bot - (W.bot - W.top) * level).toFixed(1));
      lungFills.forEach(fill => fill.setAttribute('height', (146 * level).toFixed(2)));
      const sx = 1 + level * .22, sy = 1 + level * .10;
      lungs.forEach(lung => lung.setAttribute('transform', `translate(112 105) scale(${sx.toFixed(4)} ${sy.toFixed(4)}) translate(-112 -105)`));
    }

    setPattern(pattern);
    sync();
    render(.3, 0);

    const player = { el, sync, setRunning, setPattern, get running() { return st.running; }, stop: null };
    Players.add(player);
    const stop = loop((dt, now) => {
      const paused = !st.running || !st.visible || (hero && ui.sheetOpen);
      if (!paused) {
        if (st.lead > 0) {
          st.lead -= dt;
          st.level += (0 - st.level) * Math.min(1, dt * 1.6);
          if (st.lead <= 0) st.lastIdx = -1;
        } else {
          st.t += dt; st.elapsed += dt;
          const { idx, ph, level, remain } = phaseAt(st.seq, st.total, st.t);
          st.level = level;
          if (idx !== st.lastIdx) {
            st.lastIdx = idx;
            setLabel(phaseEl, PHASE_LABEL[ph]);
            setLabel(hintEl, BREATH[st.key].hint[ph] || '');
            vib(ph === 'out' ? 22 : 38);
            if (st.sound && !hero) AudioKit.tone({ in: 392, in2: 440, hold: 330, out: 293.66, rest: 330 }[ph] || 330);
          }
          const c = String(Math.max(1, Math.ceil(remain)));
          if (countEl.textContent !== c) countEl.textContent = c;
        }
        if (duration && leftEl) {
          leftEl.textContent = 'Осталось ' + fmtTime(duration - st.elapsed);
          if (st.elapsed >= duration && onDone) { onDone(); return; }
        }
      } else if (!st.running) {
        st.level += (.3 - st.level) * Math.min(1, dt * 1.2);
      }
      if (st.amb) st.amb.setBreath(st.level);
      render(st.level, now);
    });
    let io = null;
    if (hero && 'IntersectionObserver' in window) {
      io = new IntersectionObserver(es => es.forEach(e => { st.visible = e.isIntersecting; }), { threshold: .15 });
      io.observe(el);
    }
    player.stop = () => { stop(); if (io) io.disconnect(); if (st.amb) { st.amb.stop(); st.amb = null; } Players.delete(player); };
    player.globalSound = on => { st.sound = on; sync(); };
    player.pauseSound = () => { if (st.sound) { st.sound = false; sync(); } };
    return player;
  }

  const SND_ICON = {
    birds: ['Птицы', '<path d="M2 15c2.8-6 7-6 10-2 3-4 7.2-4 10 2"/>'],
    relax: ['Релакс', '<path d="M2 9c2-3 4-3 6 0s4 3 6 0 4-3 6 0M2 15c2-3 4-3 6 0s4 3 6 0 4-3 6 0"/>'],
    rain: ['Дождь', '<path d="M8 4c-2 4-3.4 6-3.4 7.6a3.4 3.4 0 0 0 6.8 0C11.4 10 10 8 8 4zM16.5 10.5c-1.8 3.4-3 5.2-3 6.6a3 3 0 0 0 6 0c0-1.4-1.2-3.2-3-6.6z"/>'],
    forest: ['Лес', '<path d="M8 3l-5 9h3l-3 6h10l-3-6h3zM8 18v3M18 8l-3 6h2l-2 4h6l-2-4h2zM18 18v3"/>'],
    breath: ['Дыхание', '<path d="M3 9h10a3 3 0 1 0-3-3M3 14h14a3 3 0 1 1-3 3M3 19h6"/>']
  };
  function openBreathSettings(rhythm) {
    const VIZ = {
      circle: ['Круг', '<circle cx="12" cy="12" r="9" stroke-dasharray="1.6 2.6"/><circle cx="12" cy="12" r="5" fill="currentColor"/>'],
      wave: ['Волна', '<path d="M2 17c3 0 4-10 7-10s4 10 7 10 3-5 6-5"/>'],
      lungs: ['Лёгкие', '<path d="M11 6C8 5 4 9 4 15c0 4 2 5 4 5 2-1 3-2 3-5zM13 6c3-1 7 3 7 9 0 4-2 5-4 5-2-1-3-2-3-5z"/><path d="M12 2v7"/>'],
      shape: rhythm.key === 'box' ? ['Квадрат', '<path d="M4 4h16v16H4z"/>'] : rhythm.key === 'long' ? ['Прямоугольник', '<path d="M2 6h20v12H2z"/>'] : ['Треугольник', '<path d="M12 3l10 18H2z"/>']
    };
    openPop('Настройки дыхания', `
      ${rhythm.set ? `<div class="pop-block"><span class="pop-label">Ритм</span><div class="rhythms">${Object.entries(BREATH).map(([k, b]) =>
        `<button class="rhythm" type="button" data-r="${k}" aria-pressed="${k === rhythm.key}"><b>${esc(b.name)}</b><span>${esc(b.desc)}</span><i>${b.count}</i></button>`).join('')}</div></div>` : ''}
      <div class="pop-block"><span class="pop-label">Как показывать</span><div class="vizes">${Object.entries(VIZ).map(([k, [n, ic]]) =>
        `<button class="viz" type="button" data-z="${k}" aria-pressed="${k === Settings.viz}"><svg viewBox="0 0 24 24" aria-hidden="true">${ic}</svg>${n}</button>`).join('')}</div></div>
      <div class="pop-block"><span class="pop-label">Звук</span><div class="vizes snds">${Object.entries(SND_ICON).map(([k, [n, ic]]) =>
        `<button class="viz" type="button" data-s="${k}" aria-pressed="${k === Settings.snd}"><svg viewBox="0 0 24 24" aria-hidden="true">${ic}</svg>${n}</button>`).join('')}</div>
        <p class="pop-note">Звук включается кнопкой с динамиком под визуализацией.</p></div>
      ${canVibrate ? `<div class="pop-block"><label class="switch"><input type="checkbox" data-vib ${Settings.vib ? 'checked' : ''}><span class="track" aria-hidden="true"></span>
        <span>Вибрация на смене вдоха и выдоха — можно закрыть глаза</span></label></div>` : ''}`,
      p => {
        $$('[data-r]', p).forEach(b => b.addEventListener('click', () => {
          $$('[data-r]', p).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
          rhythm.set(b.dataset.r); rhythm.key = b.dataset.r;
          const shape = $('[data-z="shape"]', p);
          const label = rhythm.key === 'box' ? 'Квадрат' : rhythm.key === 'long' ? 'Прямоугольник' : 'Треугольник';
          const icon = rhythm.key === 'box' ? '<path d="M4 4h16v16H4z"/>' : rhythm.key === 'long' ? '<path d="M2 6h20v12H2z"/>' : '<path d="M12 3l10 18H2z"/>';
          shape.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true">${icon}</svg>${label}`;
        }));
        $$('[data-z]', p).forEach(b => b.addEventListener('click', () => {
          $$('[data-z]', p).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
          Settings.set('viz', b.dataset.z);
        }));
        $$('[data-s]', p).forEach(b => b.addEventListener('click', () => {
          $$('[data-s]', p).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
          Settings.set('snd', b.dataset.s);
        }));
        const v = $('[data-vib]', p);
        if (v) v.addEventListener('change', () => { Settings.set('vib', v.checked); if (v.checked) vib(40); });
      }, null, true);
  }

  (() => {
    const a = $('.author'); if (!a || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) { a.classList.remove('waving'); void a.offsetWidth; a.classList.add('waving'); }
    }), { threshold: .6 }).observe(a);
  })();

  const heroPlayer = BreathPlayer($('#heroPlayer'), { pattern: 'long', hero: true });

  const sheet = $('#sheet'), sheetBody = $('#sheetBody'), sheetTitle = $('#sheetTitle');
  const sheetSound = $('#sheetSound'), sheetProg = $('#sheetProg'), sheetFav = $('#sheetFav');
  const behind = [$('#main'), minePage, $('.foot')];
  const sheetBack = $('#sheetBack');
  let practiceBack = null, practiceStepBack = null;
  function previousPracticeStep() {
    const view = sheetViews.get(history.state?.vdohEntry);
    if (practiceNavigation && view?.practice === practiceNavigation && view.previous) { history.back(); return; }
    const previous = $('[data-prev]:not([disabled]), [data-back]', sheetBody);
    if (previous) previous.click();
    else if (practiceStepBack) practiceStepBack();
    else if (practiceBack) practiceBack();
  }
  if (sheetBack) sheetBack.addEventListener('click', previousPracticeStep);
  let sheetCleanup = null, sheetReturn = null, sheetHideTimer = null, sheetKey = null, sheetFavId = null;
  function savePracticeDraft() {
    const view = sheetViews.get(practiceNavigation?.entry);
    if (!view || view.practice !== practiceNavigation) return;
    view.draft = [...sheetBody.querySelectorAll('input, textarea, select')].map(el => ({ value: el.value, checked: el.checked }));
  }
  function restorePracticeDraft(view) {
    const fields = [...sheetBody.querySelectorAll('input, textarea, select')];
    (view.draft || []).forEach((draft, i) => {
      const el = fields[i]; if (!el) return;
      el.value = draft.value; if (draft.checked !== undefined) el.checked = draft.checked;
      el.dispatchEvent(new Event('input', { bubbles: true }));
    });
  }
  function practiceCheckpoint(key, render) {
    const nav = practiceNavigation;
    if (!nav || restoringSheet) return;
    const current = sheetViews.get(nav.entry);
    if (current?.practice === nav && current.key === key && !nav.starting) return;
    savePracticeDraft();
    const reuse = !current?.practice || nav.starting || current.key === key;
    const previous = reuse ? current?.previous : nav.entry;
    if (!reuse) {
      history.pushState({ vdoh: 'sheet', vdohEntry: ++entryId, vdohDepth: (history.state?.vdohDepth || 1) + 1 }, '', location.href);
    }
    nav.entry = history.state?.vdohEntry;
    sheetDepth = history.state?.vdohDepth || 1;
    const view = { url: location.pathname + location.hash, mine: mineOpen, practice: nav, key, previous, render, depth: sheetDepth, draft: reuse ? current?.draft : null };
    view.restore = () => nav.restore(view);
    sheetViews.set(nav.entry, view);
    queueMicrotask(() => { if (practiceNavigation === nav && sheetViews.get(nav.entry) === view) view.cleanup = nav.cleanup(); });
  }

  function syncSheetSound() {
    sheetSound.setAttribute('aria-pressed', String(Snd.on));
    sheetSound.setAttribute('aria-label', Snd.on ? 'Выключить звук' : 'Включить звук');
  }
  sheetSound.addEventListener('click', () => { Snd.set(!Snd.on); syncSheetSound(); });
  function setProgress(p) { sheetProg.firstElementChild.style.width = (clamp01(p) * 100).toFixed(1) + '%'; }
  function runSheetCleanup() {
    if (sheetCleanup) { const f = sheetCleanup; sheetCleanup = null; try { f(); } catch (e) {} }
    Snd.listener = null; sheetKey = null; practiceBack = null; practiceStepBack = null; practiceNavigation = null;
    if (sheetBack) sheetBack.hidden = true;
  }
  function openSheet(title, build, { sound = false, progress = false, fav = null, url = null } = {}) {
    clearTimeout(sheetHideTimer);
    if (!ui.sheetOpen) {
      sheetReturn = document.activeElement;
      sheetOriginY = window.scrollY || 0;
      if (!restoringSheet) history.replaceState({ ...(history.state || {}), vdohScrollY: sheetOriginY }, '', location.href);
      ui.sheetOpen = true;
      root.classList.add('practice-open');
      if (restoringSheet) layers.push({ name: 'sheet', close: () => closeSheet(null, true) });
      else pushLayer('sheet', () => closeSheet(null, true), url);
      heroPlayer.pauseSound();
      sheet.hidden = false;
      root.classList.add('lock');
      behind.forEach(el => el && (el.inert = true));
      if (root.dataset.appLaunching === '1') sheet.classList.add('open');
      else requestAnimationFrame(() => requestAnimationFrame(() => sheet.classList.add('open')));
    } else if (url && !restoringSheet && new URL(url, location.href).href !== location.href) {
      try { history.pushState({ vdoh: 'sheet', vdohEntry: ++entryId, vdohDepth: (history.state?.vdohDepth || 1) + 1 }, '', url); } catch (e) {}
    }
    if (history.state?.vdohEntry && (!restoringSheet || !sheetViews.has(history.state.vdohEntry))) sheetViews.set(history.state.vdohEntry, { url: location.pathname + location.hash, mine: mineOpen, depth: history.state.vdohDepth || 1, restore: () => openSheet(title, build, { sound, progress, fav, url }) });
    sheetDepth = history.state?.vdohDepth || 1;
    syncPageMeta();
    runSheetCleanup();
    sheetTitle.textContent = title;
    sheetSound.hidden = !sound;
    syncSheetSound();
    sheetFavId = fav;
    sheetFav.hidden = !fav;
    syncSheetFav();
    sheetProg.hidden = !progress;
    setProgress(0);
    sheetBody.innerHTML = '';
    sheetBody.setAttribute('tabindex', '-1');
    sheet.scrollTop = 0;
    const c = build(sheetBody);
    sheetCleanup = typeof c === 'function' ? c : null;
    if (!sheet.contains(document.activeElement)) sheetBody.focus({ preventScroll: true });
  }
  function closeSheet(after, fromHistory) {
    if (!ui.sheetOpen) return;
    savePracticeDraft();
    worrySeed = null;
    if (fromHistory !== true) dropLayer('sheet');
    runSheetCleanup();
    ui.sheetOpen = false;
    root.classList.remove('practice-open');
    sheetDepth = 0;
    if (fromHistory !== true) syncPageMeta(mineOpen ? minePath : baseURL());
    sheet.classList.remove('open');
    if (!menu.classList.contains('open')) root.classList.remove('lock');
    behind.forEach(el => el && (el.inert = false));
    if (mineOpen) { $('#main').inert = true; renderMine(minePage); }
    sheetHideTimer = setTimeout(() => { sheet.hidden = true; sheetBody.innerHTML = ''; }, 480);
    if (typeof after === 'function') after();
    else {
      if (sheetReturn && document.contains(sheetReturn)) sheetReturn.focus({ preventScroll: true });
      restoreOriginScroll();
    }
  }
  function exitPractice() {
    const y = mineOpen ? 0 : sheetOriginY;
    dropLayer('sheet', () => closeSheet(() => {
      showHome();
      history.replaceState(null, '', baseURL());
      syncPageMeta();
      const logo = $('.top .logo');
      if (logo) logo.focus({ preventScroll: true });
      restoreOriginScroll(y, false);
    }, true));
  }
  function arrangePracticeBack(s) {
    if (!practiceBack || !sheetBack || sheetBack.hidden) return;
    s.querySelectorAll('[data-prev], [data-back]').forEach(b => { b.hidden = true; });
    const row = document.createElement('div');
    row.className = 'practice-back-row';
    s.appendChild(row);
    const back = document.createElement('button');
    back.type = 'button'; back.className = 'link-btn'; back.innerHTML = ICON.prev + 'Назад';
    back.setAttribute('data-practice-back', '');
    back.addEventListener('click', previousPracticeStep);
    row.appendChild(back);
    const exit = document.createElement('button');
    exit.type = 'button'; exit.className = 'link-btn'; exit.textContent = 'Выход';
    exit.setAttribute('data-practice-exit', '');
    exit.addEventListener('click', exitPractice);
    row.appendChild(exit);
  }
  function screen(host, html) {
    practiceStepBack = null;
    host.innerHTML = '';
    const s = document.createElement('div');
    s.className = 'screen';
    s.innerHTML = html;
    host.appendChild(s);
    queueMicrotask(() => { if (s.isConnected) arrangePracticeBack(s); });
    sheet.scrollTop = 0;
    const h = s.querySelector('[data-focus]') || s.querySelector('h2');
    if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
    return s;
  }
  $('#sheetClose').addEventListener('click', () => closeSheet());
  $('.top .logo').addEventListener('click', e => {
    if (ui.sheetOpen && useAppLink(e, e.currentTarget)) closeMenuThen(() => closeSheet());
  });
  function syncSheetFav() {
    if (!sheetFavId) return;
    const on = Fav.has(sheetFavId);
    sheetFav.setAttribute('aria-pressed', String(on));
    sheetFav.setAttribute('aria-label', on ? 'Убрать из избранного' : 'Добавить в избранное');
    const introFav = $('[data-intro-fav]', sheetBody);
    if (introFav) {
      introFav.setAttribute('aria-pressed', String(on));
      introFav.setAttribute('aria-label', on ? 'Убрать из избранного' : 'Добавить в избранное');
    }
  }
  sheetFav.addEventListener('click', () => { if (sheetFavId) Fav.toggle(sheetFavId); });
  addEventListener('keydown', e => {
    if (!ui.sheetOpen || !pop.hidden) return;
    if (e.key === 'Escape') { closeSheet(); return; }
    if (sheetKey) sheetKey(e);
  });

  const goPractices = () => scrollToId('practices', '#practices-title');
  const goHelp = () => scrollToId('help', '#help-title');

  function idList(key) {
    let list = jget(key, []);
    if (!Array.isArray(list)) list = [];
    list = list.filter(id => byId[id]);
    const subs = [];
    const commit = () => { jset(key, list); subs.forEach(f => f()); };
    return {
      has: id => list.includes(id),
      get list() { return list.slice(); },
      toggle(id) { list = list.includes(id) ? list.filter(x => x !== id) : [id, ...list]; commit(); },
      on(f) { subs.push(f); }
    };
  }
  const Fav = idList('vdoh-fav');
  const Hidden = idList('vdoh-hidden');
  Fav.on(syncSheetFav);
  function pauseToggle(btn, paused) {
    btn.innerHTML = paused ? ICON.play : ICON.pause;
    btn.setAttribute('aria-label', paused ? 'Продолжить' : 'Пауза');
  }

  function scaleHTML(label, val) {
    return `<div class="s10" role="group" aria-label="${esc(label)}">${Array.from({ length: 11 }, (_, i) =>
      `<button type="button" class="s10-b${val === i ? ' sel' : ''}" data-v="${i}" aria-pressed="${val === i}">${i}</button>`).join('')}</div>
      <div class="s10-legend" aria-hidden="true"><span>совсем нет</span><span>очень сильно</span></div>`;
  }
  function bindScale(root, cb) {
    const bs = $$('[data-v]', root);
    bs.forEach(b => b.addEventListener('click', () => {
      bs.forEach(x => { const on = x === b; x.classList.toggle('sel', on); x.setAttribute('aria-pressed', String(on)); });
      cb(+b.dataset.v);
    }));
  }

  const INTRO_EXTRA = {
    voice(p) {
      const list = jget('vdoh-voice', []);
      if (!list.length) return null;
      return {
        html: `<div class="saved"><h3 class="mini-h">Твои фразы поддержки</h3><ul class="saved-list">${list.slice(0, 6).map((x, i) =>
          `<li><p class="saved-quote">${esc(x)}</p><button class="link-btn" type="button" data-del="${i}">Удалить</button></li>`).join('')}</ul>
          <p class="privacy">Хранятся только на этом устройстве.</p></div>`,
        bind(s, redraw) { $$('[data-del]', s).forEach(b => b.addEventListener('click', () => { const l = jget('vdoh-voice', []); l.splice(+b.dataset.del, 1); jset('vdoh-voice', l); redraw(); })); }
      };
    },
    letter(p) {
      const list = jget('vdoh-letters', []);
      if (!list.length) return null;
      return {
        html: `<div class="saved"><h3 class="mini-h">Сохранённые письма</h3><ul class="saved-list">${list.map((x, i) =>
          `<li><details class="saved-letter"><summary><span>Кому: ${esc(x.to)}</span><span class="saved-date">${fmtDate(x.t)}</span></summary>
            <div class="paper paper-sm">${x.text.split(/\n+/).map(t => `<p>${esc(t)}</p>`).join('')}</div>
            <button class="link-btn" type="button" data-del="${i}">Удалить письмо</button></details></li>`).join('')}</ul>
          <p class="privacy">Письма хранятся только на этом устройстве.</p></div>`,
        bind(s, redraw) { $$('[data-del]', s).forEach(b => b.addEventListener('click', () => { const l = jget('vdoh-letters', []); l.splice(+b.dataset.del, 1); jset('vdoh-letters', l); redraw(); })); }
      };
    },
    wave(p) {
      const list = jget('vdoh-deferred', []), fund = jget('vdoh-fund', 0);
      if (!list.length && !fund) return null;
      const now = Date.now();
      return {
        html: `<div class="saved">
          ${list.length ? `<h3 class="mini-h">Отложенные покупки</h3><ul class="saved-list">${list.map((x, i) => {
            const left = x.until - now, ready = left <= 0;
            return `<li class="deferred"><p><b>${esc(x.what)}</b>${x.sum ? ` · ${x.sum.toLocaleString('ru-RU')} ₽` : ''}<br>
              <span class="saved-date">${ready ? '48 часов прошло — можно решать' : `можно решать через ${Math.ceil(left / 3600e3)} ч`}</span></p>
              ${ready ? `<span class="deferred-acts"><button class="btn btn-ghost" type="button" data-keep="${i}">Всё ещё нужно</button><button class="btn btn-primary" type="button" data-skip="${i}">Уже не нужно</button></span>` : ''}</li>`;
          }).join('')}</ul>` : ''}
          ${fund ? `<p class="fund">Фонд несделанных трат: <b>${fund.toLocaleString('ru-RU')} ₽</b></p>` : ''}
          <p class="privacy">Хранится только на этом устройстве.</p></div>`,
        bind(s, redraw) {
          $$('[data-keep]', s).forEach(b => b.addEventListener('click', () => { const l = jget('vdoh-deferred', []); l.splice(+b.dataset.keep, 1); jset('vdoh-deferred', l); toast('Хорошо. Раз нужно после паузы — значит, решение взвешенное.'); redraw(); }));
          $$('[data-skip]', s).forEach(b => b.addEventListener('click', () => { const l = jget('vdoh-deferred', []); const [x] = l.splice(+b.dataset.skip, 1); jset('vdoh-deferred', l); jset('vdoh-fund', jget('vdoh-fund', 0) + (x.sum || 0)); toast(x.sum ? `+${x.sum.toLocaleString('ru-RU')} ₽ в фонд несделанных трат.` : 'Отмечено.'); redraw(); }));
        }
      };
    },
    contact(p) {
      const n = jget('vdoh-contacts', 0);
      return n ? { html: `<p class="fund">Шагов навстречу уже: <b>${n}</b></p>`, bind() {} } : null;
    }
  };

  const RUNNERS = {
    breath(p, host, done) {
      const s = screen(host, '<div data-player></div>');
      const b = BREATH[p.pattern], cycles = Math.max(3, Math.round(p.min * 60 / b.seq.reduce((x, y) => x + y[1], 0)));
      const player = BreathPlayer($('[data-player]', s), { pattern: p.pattern, duration: cycles * b.seq.reduce((x, y) => x + y[1], 0), onDone: done });
      return () => player.stop();
    },

    steps(p, host, done, resume) {
      const steps = p.steps, C = 2 * Math.PI * 88;
      const s = screen(host, `
        <div class="stage">
          <div class="stage-bloom"></div>
          <svg viewBox="0 0 200 200" aria-hidden="true">
            <circle class="stage-guide" cx="100" cy="100" r="88"/>
            <circle class="stage-prog" cx="100" cy="100" r="88" stroke-dasharray="${C.toFixed(1)}" stroke-dashoffset="${C.toFixed(1)}"/>
            <circle class="stage-circle" cx="100" cy="100" r="56"/>
          </svg>
          <div class="stage-center"><span class="stage-count big" aria-hidden="true"></span></div>
        </div>
        <div class="run-text"><h2 class="run-title" data-focus aria-live="polite"></h2><p class="run-sub"></p></div>
        <p class="run-meta" data-n></p>
        <div class="run-controls">
          <button class="icon-btn" type="button" data-prev aria-label="Предыдущий шаг">${ICON.prev}</button>
          <button class="icon-btn primary" type="button" data-pause aria-label="Пауза">${ICON.pause}</button>
          <button class="icon-btn" type="button" data-next aria-label="Следующий шаг">${ICON.next}</button>
        </div>`);
      const stage = $('.stage', s), circle = $('.stage-circle', s), prog = $('.stage-prog', s), countEl = $('.stage-count', s);
      const titleEl = $('.run-title', s), subEl = $('.run-sub', s), nEl = $('[data-n]', s);
      const prevBtn = $('[data-prev]', s), pauseBtn = $('[data-pause]', s);
      let i = 0, t = 0, paused = false, r = 56, b = .3, finished = false, tapT = 0, tapS = false;
      function go(k) {
        if (k >= steps.length) { finished = true; done(); return; }
        i = Math.max(0, k); t = 0;
        const stepIndex = i;
        practiceCheckpoint('steps:' + i, () => practiceNavigation.run({ index: stepIndex }));
        const st = steps[i];
        stage.dataset.k = st.k || '';
        setLabel(titleEl, st.t);
        setLabel(subEl, st.d);
        nEl.textContent = `Шаг ${i + 1} из ${steps.length}`;
        prevBtn.disabled = i === 0;
        if (Snd.on) AudioKit.chime(st.k === 'release' ? 392 : st.k === 'tense' ? 587.33 : 523.25, { gain: .1 });
        vib(st.k === 'tense' ? 60 : 25);
      }
      prevBtn.addEventListener('click', () => go(i - 1));
      $('[data-next]', s).addEventListener('click', () => go(i + 1));
      pauseBtn.addEventListener('click', () => { paused = !paused; pauseToggle(pauseBtn, paused); });
      go(resume?.index || 0);
      const stop = loop((dt, now) => {
        if (finished) return;
        if (!paused) t += dt;
        if (t >= steps[i].s) { go(i + 1); if (finished) return; }
        const st = steps[i];
        const target = st.k === 'tense' ? 34 : st.k === 'release' ? 74 : st.k === 'move' ? 58 + Math.sin(now * 8) * 5 : 56;
        const tb = st.k === 'tense' ? .08 : st.k === 'release' ? .95 : .4;
        const rate = st.k === 'tense' ? 6 : st.k === 'move' ? 12 : 1.3;
        r += (target - r) * Math.min(1, dt * rate);
        b += (tb - b) * Math.min(1, dt * 1.4);
        circle.setAttribute('r', r.toFixed(1));
        stage.style.setProperty('--b', b.toFixed(3));
        prog.setAttribute('stroke-dashoffset', (C * (1 - clamp01(t / st.s))).toFixed(1));
        if (st.k === 'move' && Snd.on && !paused) { tapT = (tapT || 0) + dt; if (tapT > .5) { tapT = 0; tapS = !tapS; AudioKit.tap(tapS ? .6 : -.6); } }
        const left = String(Math.max(1, Math.ceil(st.s - t)));
        if (countEl.textContent !== left) countEl.textContent = left;
      });
      return () => stop();
    },

    ground(p, host, done, resume) {
      const SENSES = [
        { n: 5, t: 'Посмотри вокруг', d: 'Найди пять вещей, которые видишь. Назови про себя каждую: цвет, форма, где стоит.' },
        { n: 4, t: 'Прислушайся', d: 'Четыре звука: далёкие и близкие. Гул, шаги, собственное дыхание.' },
        { n: 3, t: 'Потрогай', d: 'Три ощущения: ткань одежды, опора под тобой, температура воздуха на коже.' },
        { n: 2, t: 'Принюхайся', d: 'Два запаха. Если ничего не чувствуется, вспомни два любимых.' },
        { n: 1, t: 'Вкус', d: 'Один вкус во рту. Или сделай глоток воды и заметь его.' }
      ];
      const s = screen(host, `
        <div class="stage">
          <div class="stage-bloom" style="--b:.35"></div>
          <svg viewBox="0 0 200 200" aria-hidden="true"><circle class="stage-guide" cx="100" cy="100" r="92"/><circle class="stage-circle ground-circle" cx="100" cy="100" r="88" vector-effect="non-scaling-stroke"/></svg>
          <div class="stage-center"><span class="ground-num" aria-hidden="true"></span></div>
        </div>
        <div class="dots" aria-hidden="true"></div>
        <div class="run-text"><h2 class="run-title" data-focus aria-live="polite"></h2><p class="run-sub"></p></div>
        <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-mark>Отметить</button><button class="link-btn" type="button" data-prev disabled>Назад</button></div>`);
      const numEl = $('.ground-num', s), dotsEl = $('.dots', s), circle = $('.ground-circle', s);
      const titleEl = $('.run-title', s), subEl = $('.run-sub', s), mark = $('[data-mark]', s);
      let i = resume?.index || 0, found = 0, timer = null, final = false;
      const previous = $('[data-prev]', s);
      previous.addEventListener('click', () => { clearTimeout(timer); i = final ? SENSES.length - 1 : Math.max(0, i - 1); final = false; show(); });
      function show() {
        const stepIndex = i;
        practiceCheckpoint('ground:' + i, () => practiceNavigation.run({ index: stepIndex }));
        previous.disabled = i === 0;
        const x = SENSES[i];
        found = 0;
        circle.style.transform = `scale(${(1 - i * .13).toFixed(2)})`;
        numEl.textContent = x.n;
        dotsEl.innerHTML = '<i></i>'.repeat(x.n);
        setLabel(titleEl, x.t);
        setLabel(subEl, x.d);
        mark.disabled = false;
        mark.textContent = 'Отметить';
      }
      function finale() {
        practiceCheckpoint('ground:final', () => practiceNavigation.run({ final: true }));
        previous.disabled = false;
        final = true;
        circle.style.transform = 'scale(.3)';
        numEl.textContent = '';
        dotsEl.innerHTML = '';
        setLabel(titleEl, 'Медленный выдох');
        setLabel(subEl, 'Ты здесь, в этом месте и в этой минуте. Сделай ещё один спокойный выдох.');
        mark.disabled = false;
        mark.textContent = 'Завершить';
      }
      mark.addEventListener('click', () => {
        if (final) { done(); return; }
        const x = SENSES[i];
        found++;
        const d = dotsEl.children[found - 1];
        if (d) d.classList.add('on');
        numEl.textContent = x.n - found;
        vib(15);
        if (Snd.on) AudioKit.chime(523.25 * Math.pow(2, found / 12 * 2), { gain: .07, dur: 1.4 });
        if (found >= x.n) {
          mark.disabled = true;
          timer = setTimeout(() => { i++; if (i >= SENSES.length) finale(); else show(); }, 700);
        }
      });
      if (resume?.final) finale(); else show();
      return () => clearTimeout(timer);
    },

    voice(p, host, done) {
      const st = { critic: '', before: null, friend: '', after: null };
      let timer = null;
      const PHRASES = [
        'Сейчас правда трудно — и это не делает тебя хуже.',
        'Одна ошибка не перечёркивает всё остальное.',
        'Устать — не слабость. Можно передохнуть.',
        'Ты делаешь, что можешь, в этих обстоятельствах.',
        'С этим можно разбираться постепенно, по шагу.',
        'Заботиться о себе можно и без идеального результата.'
      ];
      const critic = () => {
        practiceCheckpoint('voice:critic', () => critic());
        clearTimeout(timer);
        const s = screen(host, `
          <p class="q-period"><span>Шаг 1 из 3</span></p>
          <h2 class="sh-h sh-h-sm" data-focus>Что говорит внутренний критик?</h2>
          <p class="sh-lead">Запиши его словами, как есть. Например: «Ничего у тебя не выходит» или «Все справляются, а ты нет».</p>
          <label class="sr-only" for="criticField">Слова внутреннего критика</label>
          <textarea class="field" id="criticField" rows="4"></textarea>
          <p class="privacy">Текст остаётся только на этом устройстве.</p>
          <h3 class="mini-h">Насколько это задевает?</h3>
          ${scaleHTML('Насколько задевает', st.before)}
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next disabled>Дальше</button></div>`);
        const f = $('#criticField', s), next = $('[data-next]', s);
        f.value = st.critic;
        const upd = () => { next.disabled = !f.value.trim() || st.before === null; };
        f.addEventListener('input', upd);
        bindScale(s, v => { st.before = v; upd(); });
        upd();
        next.addEventListener('click', () => { st.critic = f.value.trim(); friend(); });
      };
      const friend = () => {
        practiceCheckpoint('voice:friend', () => friend());
        clearTimeout(timer);
        const s = screen(host, `
          <p class="q-period"><span>Шаг 2 из 3</span></p>
          <blockquote class="critic-quote">${esc(st.critic)}</blockquote>
          <h2 class="sh-h sh-h-sm" data-focus>Представь, что так о себе говорит близкий человек</h2>
          <p class="sh-lead">Что ты ему ответишь? Можно начать с подсказки — нажми, и она добавится.</p>
          <div class="hint-chips">${PHRASES.map((x, i) => `<button class="hint-chip" type="button" data-h="${i}">${esc(x)}</button>`).join('')}</div>
          <label class="sr-only" for="friendField">Ответ другу</label>
          <textarea class="field" id="friendField" rows="5"></textarea>
          <p class="privacy">Текст остаётся только на этом устройстве.</p>
          <div class="sh-actions">
            <button class="btn btn-primary btn-wide" type="button" data-next disabled>Дальше</button>
            <button class="link-btn" type="button" data-prev>Назад</button>
          </div>`);
        const f = $('#friendField', s), next = $('[data-next]', s);
        f.value = st.friend;
        const upd = () => { next.disabled = !f.value.trim(); };
        f.addEventListener('input', upd);
        $$('[data-h]', s).forEach(b => b.addEventListener('click', () => {
          const t = PHRASES[+b.dataset.h];
          f.value = (f.value.trim() ? f.value.trim() + ' ' : '') + t;
          b.classList.add('used');
          upd();
        }));
        upd();
        $('[data-prev]', s).addEventListener('click', () => { st.friend = f.value; critic(); });
        next.addEventListener('click', () => { st.friend = f.value.trim(); read(); });
      };
      const read = () => {
        practiceCheckpoint('voice:read', () => read());
        const s = screen(host, `
          <p class="q-period"><span>Шаг 3 из 3</span></p>
          <h2 class="sh-h sh-h-sm" data-focus>Прочитай это медленно. Теперь — себе.</h2>
          <div class="kind-card"><p>${esc(st.friend)}</p></div>
          <div class="later" data-later hidden>
            <h3 class="mini-h">Насколько задевает теперь?</h3>
            ${scaleHTML('Насколько задевает теперь', st.after)}
            <p class="sh-lead" data-diff aria-live="polite"></p>
            <div class="sh-actions">
              <button class="btn btn-ghost btn-wide" type="button" data-save>Сохранить фразу на устройстве</button>
              <button class="btn btn-primary btn-wide" type="button" data-done>Готово</button>
            </div>
          </div>`);
        practiceStepBack = friend;
        if (Snd.on) AudioKit.chime(523.25, { gain: .07 });
        timer = setTimeout(() => {
          const l = $('[data-later]', s); l.hidden = false; l.classList.add('rise');
        }, 3200);
        bindScale(s, v => {
          st.after = v;
          const d = st.before - v;
          setLabel($('[data-diff]', s), d > 0 ? `Было ${st.before}, стало ${v}. Разница есть — и её сделал твой собственный голос.`
            : `Было ${st.before}, стало ${v}. Так тоже бывает: иногда тёплые слова начинают действовать не сразу.`);
        });
        const save = $('[data-save]', s);
        save.addEventListener('click', () => {
          const list = jget('vdoh-voice', []);
          if (!jset('vdoh-voice', [st.friend, ...list.filter(x => x !== st.friend)])) return;
          save.disabled = true; save.textContent = 'Сохранено';
          toast('Фраза сохранена. Она будет в начале этой практики.');
        });
        $('[data-done]', s).addEventListener('click', done);
      };
      critic();
      return () => clearTimeout(timer);
    },

    compass(p, host, done) {
      let situation = '', timer = null;
      const Q = [
        { q: 'О чём это чувство?', a: [['О конкретном поступке — или о том, что не сделано', 1], ['Скорее о том, какой я вообще', 'shame']] },
        { q: 'Был ли тогда реальный выбор — с теми знаниями и силами, что были?', a: [['Да, выбор был', 2], ['Нет, выбора почти не было', 'other']] },
        { q: 'Чья это в основном ответственность?', a: [['Моя', 3], ['Общая', 3], ['Скорее чужая', 'other']] },
        { q: 'Можно ли сейчас что-то сделать: извиниться, исправить, возместить?', a: [['Да', 'fix'], ['Отчасти', 'fix'], ['Нет, уже нельзя', 'past']] }
      ];
      const T = {
        fix: { a: 0, title: 'Можно исправить', text: 'Похоже, эта вина по делу: она указывает на поступок, за который ты отвечаешь, и что-то ещё можно сделать. Это хорошая новость — значит, есть выход.', task: 'Какой один шаг можно сделать?', opts: ['Извиниться', 'Исправить то, что можно', 'Спросить, чем помочь'], ph: 'Мой шаг…' },
        other: { a: 90, title: 'Чужая ноша', text: 'Похоже, ты несёшь то, что не полностью зависело от тебя. Брать на себя чужую ответственность — частая ловушка у заботливых людей.', task: 'Допиши фразу — так ноша возвращается на своё место:', ph: 'Это не только моя ответственность, потому что…' },
        shame: { a: 180, title: 'Стыд за себя', text: 'Похоже, дело не в конкретном поступке, а в ощущении «со мной что-то не так». Это уже не вина, а стыд. Исправить его поступком нельзя — ему нужна поддержка, а не наказание.' },
        past: { a: 270, title: 'Уже не изменить', text: 'Похоже, ответственность правда была, но исправить уже ничего нельзя. Так бывает. Вина может стать опытом, а не бесконечным наказанием.', task: 'Что ты возьмёшь с собой на будущее?', ph: 'В следующий раз я…' }
      };
      const start = () => {
        practiceCheckpoint('compass:start', () => start());
        clearTimeout(timer);
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm" data-focus>Что случилось?</h2>
          <p class="sh-lead">Опиши ситуацию парой слов. Это необязательно — можно просто держать её в голове.</p>
          <label class="sr-only" for="guiltField">Ситуация</label>
          <textarea class="field" id="guiltField" rows="3"></textarea>
          <p class="privacy">Текст остаётся только на этом устройстве.</p>
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next>К вопросам</button></div>`);
        const f = $('#guiltField', s); f.value = situation;
        $('[data-next]', s).addEventListener('click', () => { situation = f.value.trim(); ask(0, []); });
      };
      const ask = (k, path) => {
        clearTimeout(timer);
        setProgress((k + 1) / (Q.length + 1));
        const it = Q[k];
        practiceCheckpoint('compass:ask' + ':' + k, () => ask(k, path));
        const s = screen(host, `
          <p class="q-period"><span>Вопрос ${k + 1}</span></p>
          <h2 class="q-text" data-focus>${esc(it.q)}</h2>
          <div class="opts">${it.a.map((o, j) => `<button class="opt" type="button" data-a="${j}"><span class="opt-key" aria-hidden="true">${j + 1}</span>${esc(o[0])}</button>`).join('')}</div>
          <div class="q-nav"><button class="link-btn" type="button" data-prev>Назад</button></div>`);
        $$('[data-a]', s).forEach(b => b.addEventListener('click', () => {
          b.classList.add('sel');
          const go = it.a[+b.dataset.a][1];
          clearTimeout(timer);
          timer = setTimeout(() => (typeof go === 'number' ? ask(go, [...path, k]) : result(go, k, path)), 260);
        }));
        $('[data-prev]', s).addEventListener('click', () => (path.length ? ask(path[path.length - 1], path.slice(0, -1)) : start()));
      };
      const result = (key, k, path) => {
        practiceCheckpoint('compass:result' + ':' + key, () => result(key, k, path));
        setProgress(1);
        const r = T[key];
        const s = screen(host, `
          <div class="compass" aria-hidden="true">
            <svg viewBox="0 0 200 200">
              <circle cx="100" cy="100" r="78" class="c-ring"/>
              <circle cx="100" cy="100" r="60" class="c-ring c-ring-in"/>
              ${[0, 90, 180, 270].map(d => `<path class="c-tick${d === r.a ? ' on' : ''}" d="M100 18v10" transform="rotate(${d} 100 100)"/>`).join('')}
              <text x="100" y="12" class="c-lab${r.a === 0 ? ' on' : ''}">исправить</text>
              <text x="196" y="104" class="c-lab end${r.a === 90 ? ' on' : ''}">чужое</text>
              <text x="100" y="198" class="c-lab${r.a === 180 ? ' on' : ''}">стыд</text>
              <text x="4" y="104" class="c-lab start${r.a === 270 ? ' on' : ''}">прошлое</text>
              <g class="c-needle" style="--a:${r.a}deg"><path d="M100 36l9 64-9 64-9-64z"/><path class="c-north" d="M100 36l9 64h-18z"/></g>
              <circle cx="100" cy="100" r="5" class="c-pin"/>
            </svg>
          </div>
          <h2 class="sh-h" data-focus>${esc(r.title)}</h2>
          ${situation ? `<p class="sit-line">${esc(situation)}</p>` : ''}
          <p class="sh-lead">${esc(r.text)}</p>
          ${r.task ? `<h3 class="mini-h">${esc(r.task)}</h3>
            ${r.opts ? `<div class="hint-chips">${r.opts.map((o, i) => `<button class="hint-chip" type="button" data-o="${i}">${esc(o)}</button>`).join('')}</div>` : ''}
            <label class="sr-only" for="stepField">${esc(r.task)}</label>
            <textarea class="field" id="stepField" rows="3" placeholder="${esc(r.ph)}"></textarea>
            <p class="privacy">Текст остаётся только на этом устройстве.</p>` : ''}
          <div class="sh-actions">
            ${key === 'shame' ? '<button class="btn btn-primary btn-wide" type="button" data-voice>Перейти к «Голосу поддержки»</button>' : ''}
            <button class="btn ${key === 'shame' ? 'btn-ghost' : 'btn-primary'} btn-wide" type="button" data-done>Готово</button>
            <button class="link-btn" type="button" data-again>Пройти заново</button>
          </div>`);
        practiceStepBack = () => ask(k, path);
        requestAnimationFrame(() => requestAnimationFrame(() => $('.compass', s).classList.add('set')));
        if (Snd.on) AudioKit.chime(440, { delay: .9, gain: .07 });
        const f = $('#stepField', s);
        if (f && r.ph.endsWith('…') && !r.opts) { f.value = r.ph.slice(0, -1) + ' '; f.placeholder = ''; }
        $$('[data-o]', s).forEach(b => b.addEventListener('click', () => { f.value = r.opts[+b.dataset.o]; f.focus(); }));
        const v = $('[data-voice]', s);
        if (v) v.addEventListener('click', () => openPractice('voice'));
        $('[data-done]', s).addEventListener('click', done);
        $('[data-again]', s).addEventListener('click', () => ask(0, []));
      };
      start();
      return () => clearTimeout(timer);
    },

    letter(p, host, done) {
      let to = '', kind = null, text = '', timer = null;
      const KINDS = ['Человеку', 'Себе в прошлом', 'Ситуации', 'Тому, кого больше нет'];
      const STARTS = ['Мне было больно, когда…', 'Мне так и не удалось сказать…', 'Я злюсь, потому что…', 'Мне жаль, что…', 'Мне хотелось бы…', 'Сейчас я понимаю, что…', 'Я отпускаю…'];
      const addressee = () => {
        practiceCheckpoint('letter:addressee', () => addressee());
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm" data-focus>Кому это письмо?</h2>
          <div class="opts">${KINDS.map((k, i) => `<button class="opt${kind === i ? ' sel' : ''}" type="button" data-k="${i}">${esc(k)}</button>`).join('')}</div>
          <label class="mini-h" for="toField">Имя или пара слов — необязательно</label>
          <input class="field field-line" id="toField" type="text" autocomplete="off">
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next disabled>Писать</button></div>`);
        const f = $('#toField', s), next = $('[data-next]', s);
        f.value = to;
        $$('[data-k]', s).forEach(b => b.addEventListener('click', () => {
          kind = +b.dataset.k;
          $$('[data-k]', s).forEach(x => x.classList.toggle('sel', x === b));
          next.disabled = false;
        }));
        next.disabled = kind === null;
        next.addEventListener('click', () => { to = f.value.trim(); write(); });
      };
      const write = () => {
        practiceCheckpoint('letter:write', () => write());
        clearTimeout(timer);
        const s = screen(host, `
          <p class="letter-to">Кому: ${esc(to || KINDS[kind].toLowerCase())}</p>
          <label class="sr-only" for="letterField">Текст письма</label>
          <textarea class="field letter-field" id="letterField" rows="12" placeholder="Пиши как пишется…"></textarea>
          <p class="field-hint" data-hint aria-live="polite"></p>
          <p class="mini-h">Если застрянешь — начни с фразы:</p>
          <div class="hint-chips hint-row">${STARTS.map((x, i) => `<button class="hint-chip" type="button" data-s="${i}">${esc(x)}</button>`).join('')}</div>
          <p class="privacy">Текст остаётся только на этом устройстве. Сохранить его или нет, решишь в конце.</p>
          <div class="sh-actions">
            <button class="btn btn-primary btn-wide" type="button" data-next disabled>Дописано</button>
            <button class="link-btn" type="button" data-prev>Назад</button>
          </div>`);
        const f = $('#letterField', s), next = $('[data-next]', s), hint = $('[data-hint]', s);
        f.value = text;
        const upd = () => {
          const n = f.value.trim() ? f.value.trim().split(/\s+/).length : 0;
          next.disabled = !n;
          hint.textContent = n ? `${n} ${plural(n, ['слово', 'слова', 'слов'])}` : '';
        };
        f.addEventListener('input', upd);
        $$('[data-s]', s).forEach(b => b.addEventListener('click', () => {
          const t = STARTS[+b.dataset.s].replace('…', ' ');
          f.value = f.value.trim() ? f.value.replace(/\s*$/, '') + '\n\n' + t : t;
          f.focus(); f.setSelectionRange(f.value.length, f.value.length);
          upd();
        }));
        upd();
        $('[data-prev]', s).addEventListener('click', () => { text = f.value; addressee(); });
        next.addEventListener('click', () => { text = f.value.trim(); finish(); });
      };
      const finish = () => {
        practiceCheckpoint('letter:finish', () => finish());
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm" data-focus>Что сделать с письмом?</h2>
          <div class="paper" data-paper><p class="letter-to">Кому: ${esc(to || KINDS[kind].toLowerCase())}</p>${text.split(/\n+/).map(x => `<p>${x.split(/\s+/).map(w => `<span>${esc(w)}</span>`).join(' ')}</p>`).join('')}</div>
          <div class="sh-actions" data-acts>
            <button class="btn btn-primary btn-wide" type="button" data-burn>Сжечь</button>
            <button class="btn btn-ghost btn-wide" type="button" data-save>Сохранить на устройстве</button>
            <button class="btn btn-ghost btn-wide" type="button" data-erase>Просто стереть</button>
          </div>`);
        practiceStepBack = write;
        const paper = $('[data-paper]', s), acts = $('[data-acts]', s);
        $('[data-save]', s).addEventListener('click', () => {
          const list = jget('vdoh-letters', []);
          list.unshift({ to: to || KINDS[kind].toLowerCase(), text, t: Date.now() });
          if (!jset('vdoh-letters', list)) return;
          toast('Письмо сохранено на этом устройстве.');
          done();
        });
        $('[data-erase]', s).addEventListener('click', () => { text = ''; done(); });
        $('[data-burn]', s).addEventListener('click', () => {
          acts.hidden = true;
          const words = $$('span', paper);
          paper.classList.add('burning');
          words.forEach((w, i) => {
            const dx = (Math.random() - .5) * 60, dy = -40 - Math.random() * 90, r = (Math.random() - .5) * 50;
            w.animate([
              { opacity: 1, transform: 'none', filter: 'blur(0)', color: 'inherit' },
              { opacity: .9, color: '#E08A3C', offset: .25 },
              { opacity: 0, transform: `translate(${dx}px, ${dy}px) rotate(${r}deg) scale(.6)`, filter: 'blur(6px)' }
            ], { duration: 1400 + Math.random() * 700, delay: Math.min(2200, i * 28) + Math.random() * 200, easing: 'cubic-bezier(.3,.6,.2,1)', fill: 'forwards' });
          });
          if (Snd.on) AudioKit.tone(180, { dur: 2.6, gain: .03 });
          vib(30);
          text = '';
          timer = setTimeout(done, Math.min(2200, words.length * 28) + 2300);
        });
      };
      addressee();
      return () => clearTimeout(timer);
    },

    contact(p, host, done) {
      let level = 0, timer = null;
      const L = [
        { name: 'Чуть-чуть', ideas: [
          { t: 'Ответить на сообщение, которое давно ждёт ответа' },
          { t: 'Поздороваться с соседом, курьером или кассиром и улыбнуться' },
          { t: 'Отправить кому-то смешную картинку или песню', m: ['Смотри, что попалось. Сразу вспомнилось о тебе.'] },
          { t: 'Написать в общий чат, а не только читать' } ] },
        { name: 'Средне', ideas: [
          { t: 'Написать тому, о ком давно не было вестей', m: ['Привет! Подумалось о тебе. Как ты?', 'Привет! Давно не общались — как у тебя дела?'] },
          { t: 'Позвонить близкому на пять минут' },
          { t: 'Спросить знакомого или коллегу, как прошла неделя' },
          { t: 'Поблагодарить кого-то за мелочь', m: ['Хочу сказать спасибо за то, что было тогда. Это правда помогло.'] } ] },
        { name: 'Смелее', ideas: [
          { t: 'Предложить встретиться: кофе или прогулка', m: ['Привет! Давно не виделись — может, прогуляемся на этой неделе?', 'Как насчёт кофе в выходные?'] },
          { t: 'Рассказать близкому, что сейчас нелегко', m: ['Мне сейчас непросто. Можно я тебе позвоню?', 'У меня сейчас трудный период. Можно иногда тебе писать?'] },
          { t: 'Сходить туда, где есть люди с похожими интересами: клуб, мастер-класс, пробежка' },
          { t: 'Позвать кого-то в гости' } ] }
      ];
      const choose = () => {
        practiceCheckpoint('contact:choose', () => choose());
        clearTimeout(timer);
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm" data-focus>Насколько смело сегодня?</h2>
          <div class="seg seg-wide" role="group" aria-label="Смелость">${L.map((l, i) => `<button type="button" data-l="${i}" aria-pressed="${i === level}">${esc(l.name)}</button>`).join('')}</div>
          <div class="opts" data-ideas></div>
          <label class="mini-h" for="ownIdea">Или своё</label>
          <div class="own-row"><input class="field field-line" id="ownIdea" type="text" autocomplete="off" placeholder="Своё действие"><button class="btn btn-ghost" type="button" data-own disabled>Выбрать</button></div>`);
        const box = $('[data-ideas]', s);
        const draw = () => {
          clearTimeout(timer);
          box.innerHTML = L[level].ideas.map((x, i) => `<button class="opt opt-in" type="button" data-i="${i}" style="--k:${i}">${esc(x.t)}</button>`).join('');
          $$('[data-l]', s).forEach(b => b.setAttribute('aria-pressed', String(+b.dataset.l === level)));
        };
        draw();
        $$('[data-l]', s).forEach(b => b.addEventListener('click', () => { level = +b.dataset.l; draw(); }));
        box.addEventListener('click', e => { const b = e.target.closest('[data-i]'); if (b) { b.classList.add('sel'); clearTimeout(timer); timer = setTimeout(() => act(L[level].ideas[+b.dataset.i]), 220); } });
        const own = $('#ownIdea', s), ob = $('[data-own]', s);
        own.addEventListener('input', () => { ob.disabled = !own.value.trim(); });
        ob.addEventListener('click', () => act({ t: own.value.trim() }));
      };
      const act = idea => {
        practiceCheckpoint('contact:act', () => act(idea));
        clearTimeout(timer);
        const n = jget('vdoh-contacts', 0);
        const s = screen(host, `
          <p class="q-period"><span>Твой шаг на сегодня</span></p>
          <h2 class="sh-h sh-h-sm" data-focus>${esc(idea.t)}</h2>
          ${idea.m ? `<p class="sh-lead">Можно взять готовую фразу и поправить под себя:</p>
            <ul class="msg-list">${idea.m.map((m, i) => `<li><p>${esc(m)}</p><button class="link-btn" type="button" data-c="${i}">Скопировать</button></li>`).join('')}</ul>`
            : '<p class="sh-lead">Не нужно, чтобы получилось идеально. Достаточно, чтобы получилось.</p>'}
          <div class="sh-actions">
            <button class="btn btn-primary btn-wide" type="button" data-did>Сделано</button>
            <button class="btn btn-ghost btn-wide" type="button" data-later>Сделаю позже сегодня</button>
            <button class="link-btn" type="button" data-prev>Выбрать другое</button>
          </div>
          ${n ? `<p class="sh-note">Шагов навстречу уже: ${n}.</p>` : ''}`);
        $$('[data-c]', s).forEach(b => b.addEventListener('click', async () => {
          try { await navigator.clipboard.writeText(idea.m[+b.dataset.c]); toast('Скопировано.'); }
          catch (e) { toast('Не получилось скопировать. Выдели текст и скопируй вручную.'); }
        }));
        $('[data-did]', s).addEventListener('click', () => { if (!jset('vdoh-contacts', n + 1)) return; vib(20); done(); });
        $('[data-later]', s).addEventListener('click', done);
        $('[data-prev]', s).addEventListener('click', choose);
      };
      choose();
      return () => clearTimeout(timer);
    },

    wave(p, host, done) {
      const WHAT = ['Купить', 'Съесть', 'Закурить или выпить', 'Сорваться на кого-то', 'Другое'];
      const TIPS = [
        'Заметь, где в теле ощущается желание: в руках, в груди, в животе.',
        'Желание — не приказ. Его можно просто наблюдать.',
        'Дыши медленно: выдох чуть длиннее вдоха.',
        'Волна поднимается и спадает сама. Задача — только переждать.',
        'Если мысли уговаривают «ну один раз можно» — просто отметь: вот мысль.',
        'Каждая выдержанная минута уже считается.'
      ];
      const TOTAL = 600, CHECK = 120;
      const st = { what: null, item: '', marks: [] };
      let stop = null, timer = null;
      const start = () => {
        practiceCheckpoint('wave:start', () => start());
        if (stop) { stop(); stop = null; }
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm" data-focus>Что тянет сделать?</h2>
          <div class="opts">${WHAT.map((w, i) => `<button class="opt${st.what === i ? ' sel' : ''}" type="button" data-w="${i}">${esc(w)}</button>`).join('')}</div>
          <div data-item hidden>
            <label class="mini-h" for="itemField">Что именно хочется купить?</label>
            <input class="field field-line" id="itemField" type="text" autocomplete="off">
          </div>
          <h3 class="mini-h">Насколько сильно сейчас?</h3>
          ${scaleHTML('Сила желания', st.marks[0] ?? null)}
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next disabled>Наблюдать 10 минут</button></div>`);
        $('#itemField', s).value = st.item;
        const next = $('[data-next]', s), itemBox = $('[data-item]', s);
        const upd = () => { next.disabled = st.what === null || st.marks[0] === undefined; itemBox.hidden = st.what !== 0; };
        $$('[data-w]', s).forEach(b => b.addEventListener('click', () => {
          st.what = +b.dataset.w;
          $$('[data-w]', s).forEach(x => x.classList.toggle('sel', x === b));
          upd();
        }));
        bindScale(s, v => { st.marks[0] = v; upd(); });
        upd();
        next.addEventListener('click', () => { st.item = $('#itemField', s).value.trim(); st.marks = [st.marks[0]]; ride(); });
      };
      const ride = () => {
        practiceCheckpoint('wave:ride', () => ride());
        const s = screen(host, `
          <div class="wave-box" aria-hidden="true">
            <svg viewBox="0 0 320 160" preserveAspectRatio="none">
              <path class="wave-b" d=""/><path class="wave-a" d=""/>
              <g class="wave-marks"></g>
            </svg>
          </div>
          <p class="wave-time" data-time>10:00</p>
          <p class="wave-tip" data-tip aria-live="polite">${esc(TIPS[0])}</p>
          <div class="wave-check" data-check hidden>
            <h3 class="mini-h">Как сейчас?</h3>
            ${scaleHTML('Сила желания сейчас', null)}
          </div>
          <div class="run-controls">
            <button class="icon-btn" type="button" data-pause aria-label="Пауза">${ICON.pause}</button>
            <button class="btn btn-ghost" type="button" data-end>Волна спала</button>
          </div>`);
        practiceStepBack = start;
        const pathA = $('.wave-a', s), pathB = $('.wave-b', s), marksG = $('.wave-marks', s);
        const tEl = $('[data-time]', s), tipEl = $('[data-tip]', s), check = $('[data-check]', s), pauseBtn = $('[data-pause]', s);
        let t = 0, paused = false, nextCheck = CHECK, tipIdx = 0, amp = st.marks[0] / 10, ampT = amp, asking = false;
        const drawMarks = () => {
          marksG.innerHTML = st.marks.map((m, i) => {
            const x = 12 + (296 * i) / (TOTAL / CHECK), y = 146 - m * 12.4;
            return `<circle cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="4"/>`;
          }).join('');
        };
        drawMarks();
        bindScale(check, v => {
          st.marks.push(v); ampT = v / 10; asking = false;
          drawMarks();
          check.hidden = true;
          vib(12);
          if (v <= 2) setLabel(tipEl, 'Похоже, волна спадает. Можно закончить или побыть ещё немного.');
        });
        pauseBtn.addEventListener('click', () => { paused = !paused; pauseToggle(pauseBtn, paused); });
        $('[data-end]', s).addEventListener('click', () => { if (stop) stop(); after(); });
        stop = loop((dt, now) => {
          amp += (ampT - amp) * Math.min(1, dt * 1.5);
          const A = 14 + amp * 52, base = 112 - amp * 30;
          const mk = (ph, k) => {
            let d = `M0 160 L0 ${base}`;
            for (let x = 0; x <= 320; x += 10) {
              const y = base - Math.sin(x / 320 * Math.PI * 2 * k + now * .6 + ph) * A * .35 - Math.sin(x / 320 * Math.PI + now * .15) * A * .4;
              d += ` L${x} ${y.toFixed(1)}`;
            }
            return d + ' L320 160 Z';
          };
          pathA.setAttribute('d', mk(0, 1.2));
          pathB.setAttribute('d', mk(1.7, .8));
          if (paused || asking) return;
          t += dt;
          tEl.textContent = fmtTime(TOTAL - t);
          setProgress(t / TOTAL);
          if (Math.floor(t / 40) % TIPS.length !== tipIdx) { tipIdx = Math.floor(t / 40) % TIPS.length; setLabel(tipEl, TIPS[tipIdx]); }
          if (t >= nextCheck) {
            nextCheck += CHECK;
            if (t >= TOTAL) { stop(); stop = null; after(); return; }
            asking = true;
            $$('[data-v]', check).forEach(b => { b.classList.remove('sel'); b.setAttribute('aria-pressed', 'false'); });
            check.hidden = false; check.classList.remove('rise'); void check.offsetWidth; check.classList.add('rise');
            if (Snd.on) AudioKit.chime(440, { gain: .06 });
            vib([20, 60, 20]);
          }
        });
      };
      const after = () => {
        practiceCheckpoint('wave:after', () => after());
        stop = null;
        setProgress(1);
        const first = st.marks[0], last = st.marks[st.marks.length - 1];
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm" data-focus>${last < first ? 'Волна спадает' : 'Волна ещё здесь'}</h2>
          <div class="marks-row" aria-label="Сила желания по ходу практики">${st.marks.map((m, i) => `<span style="--h:${m / 10}"><i></i><b>${m}</b></span>`).join('')}</div>
          <p class="sh-lead">${last < first ? `Было ${first}, стало ${last}. Желание правда менялось — и это видно.` : `Было ${first}, сейчас ${last}. Иногда волна длинная. Можно повторить или переключиться на дыхание.`}</p>
          ${st.what === 0 ? `<div class="defer">
            <h3 class="mini-h">Отложить покупку на 48 часов?</h3>
            <p class="sh-lead">Если через два дня она всё ещё будет нужна — значит, нужна. Если нет, сумма уйдёт в «фонд несделанных трат».</p>
            <label class="sr-only" for="deferWhat">Что</label>
            <input class="field field-line" id="deferWhat" type="text" placeholder="Что" value="${esc(st.item)}">
            <label class="sr-only" for="deferSum">Сколько стоит</label>
            <input class="field field-line" id="deferSum" type="number" inputmode="numeric" min="0" placeholder="Сколько стоит, ₽">
            <button class="btn btn-primary btn-wide" type="button" data-defer>Отложить на 48 часов</button>
          </div>` : ''}
          <div class="sh-actions"><button class="btn ${st.what === 0 ? 'btn-ghost' : 'btn-primary'} btn-wide" type="button" data-done>Завершить</button></div>`);
        practiceStepBack = ride;
        const d = $('[data-defer]', s);
        if (d) d.addEventListener('click', () => {
          const what = $('#deferWhat', s).value.trim() || 'Покупка', sum = Math.max(0, Math.round(+$('#deferSum', s).value || 0));
          const list = jget('vdoh-deferred', []);
          list.push({ what, sum, until: Date.now() + 48 * 3600e3 });
          if (!jset('vdoh-deferred', list)) return;
          toast('Отложено. Решение будет ждать в начале этой практики.');
          done();
        });
        $('[data-done]', s).addEventListener('click', done);
      };
      start();
      return () => { if (stop) stop(); clearTimeout(timer); };
    },

    dump(p, host, done) {
      let thoughts = [], can = [], rest = [], timer = null;
      const write = () => {
        practiceCheckpoint('dump:write', () => write());
        clearTimeout(timer);
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm">Что крутится в голове?</h2>
          <p class="sh-lead">Пиши как есть, по одной мысли на строку.</p>
          <label class="sr-only" for="dumpField">Мысли, по одной на строку</label>
          <textarea class="field" id="dumpField" rows="8" placeholder="Не успеваю с отчётом&#10;Неловко вышло вчера на встрече&#10;Записаться к врачу"></textarea>
          <p class="field-hint" data-hint aria-live="polite"></p>
          <p class="privacy">Текст остаётся только на этом устройстве и стирается, когда закроешь практику.</p>
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next disabled>Разобрать</button></div>`);
        const field = $('#dumpField', s), hint = $('[data-hint]', s), next = $('[data-next]', s);
        if (thoughts.length) field.value = thoughts.join('\n');
        const upd = () => {
          const n = field.value.split('\n').map(x => x.trim()).filter(Boolean).length;
          next.disabled = !n;
          hint.textContent = n ? `${n} ${plural(n, ['мысль', 'мысли', 'мыслей'])}` : '';
        };
        field.addEventListener('input', upd);
        upd();
        next.addEventListener('click', () => {
          thoughts = field.value.split('\n').map(x => x.trim()).filter(Boolean);
          can = []; rest = [];
          sort(0);
        });
      };
      const sort = k => {
        clearTimeout(timer);
        if (k >= thoughts.length) { summary(); return; }
        practiceCheckpoint('dump:sort' + ':' + k, () => sort(k));
        const s = screen(host, `
          <p class="q-period"><span>Мысль ${k + 1} из ${thoughts.length}</span></p>
          <h2 class="q-text" data-focus>${esc(thoughts[k])}</h2>
          <p class="sh-lead">Можно ли с этим что-то сделать в ближайшие дни — хотя бы маленький шаг?</p>
          <div class="opts">
            <button class="opt" type="button" data-a="can">Да, могу повлиять</button>
            <button class="opt" type="button" data-a="rest">Нет, это от меня не зависит</button>
          </div>
          <div class="q-nav"><button class="link-btn" type="button" data-back>${k ? 'Предыдущая мысль' : 'Изменить список'}</button></div>`);
        $$('[data-a]', s).forEach(b => b.addEventListener('click', () => {
          b.classList.add('sel');
          (b.dataset.a === 'can' ? can : rest)[k] = thoughts[k];
          (b.dataset.a === 'can' ? rest : can)[k] = undefined;
          clearTimeout(timer);
          timer = setTimeout(() => sort(k + 1), 240);
        }));
        $('[data-back]', s).addEventListener('click', () => (k ? sort(k - 1) : write()));
      };
      const summary = () => {
        practiceCheckpoint('dump:summary', () => summary());
        const C = can.filter(Boolean), R = rest.filter(Boolean);
        const s = screen(host, `
          ${C.length ? `<div class="dump-group">
            <h2 class="sh-h sh-h-sm">Можно сделать</h2>
            <ul class="tlist">${C.map(x => `<li>${esc(x)}</li>`).join('')}</ul>
            <p class="sh-lead">Выбери одно и придумай самый первый шаг — такой, чтобы хватило пяти минут. Остальное подождёт.</p>
            <button class="btn btn-ghost" type="button" data-copy>Скопировать список</button>
          </div>` : ''}
          ${R.length ? `<div class="dump-group">
            <h2 class="sh-h sh-h-sm">Не зависит от тебя</h2>
            <ul class="tlist" data-rest>${R.map(x => `<li>${esc(x)}</li>`).join('')}</ul>
            <p class="sh-lead" data-rest-text>Эти мысли можно отложить на сегодня. Если они важны, они никуда не денутся — просто не обязательно держать их в голове прямо сейчас.</p>
            <button class="btn btn-primary" type="button" data-release>Отпустить</button>
          </div>` : ''}
          <div class="sh-actions"><button class="btn btn-ghost btn-wide" type="button" data-done>Завершить</button></div>`);
        practiceStepBack = () => { clearTimeout(timer); sort(thoughts.length - 1); };
        const copy = $('[data-copy]', s);
        if (copy) copy.addEventListener('click', async () => {
          try { await navigator.clipboard.writeText(C.join('\n')); toast('Список скопирован.'); }
          catch (e) { toast('Не получилось скопировать. Выдели текст и скопируй вручную.'); }
        });
        const rel = $('[data-release]', s);
        if (rel) rel.addEventListener('click', () => {
          rel.disabled = true;
          const items = $$('[data-rest] li', s);
          items.forEach((li, k) => li.animate(
            [{ opacity: 1, transform: 'none', filter: 'blur(0px)' }, { opacity: 0, transform: 'translateY(-22px)', filter: 'blur(10px)' }],
            { duration: 1100, delay: k * 160, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'forwards' }
          ));
          if (Snd.on) [659.25, 523.25, 392].forEach((f, k) => AudioKit.chime(f, { delay: k * .3, gain: .08 }));
          timer = setTimeout(() => {
            $('[data-rest]', s).hidden = true;
            setLabel($('[data-rest-text]', s), 'Отпущено. Если снова начнут крутиться, можно вернуться сюда и выписать их ещё раз.');
            rel.hidden = true;
          }, 900 + items.length * 160);
        });
        $('[data-done]', s).addEventListener('click', done);
      };
      write();
      return () => clearTimeout(timer);
    },

    butterfly(p, host, done) {
      const SETS = 3, WORK = 30, REST = 10, BEAT = .9, CYCLE = WORK + REST, FULL = SETS * WORK + (SETS - 1) * REST;
      const s = screen(host, `
        <div class="stage">
          <div class="stage-bloom" style="--b:.4"></div>
          <svg viewBox="0 0 200 200" aria-hidden="true"><circle class="bf" cx="57" cy="100" r="37"/><circle class="bf" cx="143" cy="100" r="37"/></svg>
        </div>
        <div class="run-text"><h2 class="run-title" data-focus aria-live="polite"></h2><p class="run-sub"></p></div>
        <p class="run-meta" data-left></p>
        <div class="run-controls">
          <button class="icon-btn primary" type="button" data-pause aria-label="Пауза">${ICON.pause}</button>
          <button class="btn btn-ghost" type="button" data-finish>Завершить</button>
        </div>`);
      const [L, R] = $$('.bf', s);
      const titleEl = $('.run-title', s), subEl = $('.run-sub', s), leftEl = $('[data-left]', s), pauseBtn = $('[data-pause]', s);
      let t = 0, paused = false, lastBeat = -1, lastMode = '';
      pauseBtn.addEventListener('click', () => { paused = !paused; pauseToggle(pauseBtn, paused); if (paused) { L.classList.remove('on'); R.classList.remove('on'); } lastBeat = -1; });
      $('[data-finish]', s).addEventListener('click', done);
      const stop = loop(dt => {
        if (!paused) t += dt;
        if (t >= FULL) { done(); return; }
        const set = Math.floor(t / CYCLE), inSet = t - set * CYCLE, work = inSet < WORK;
        const mode = (work ? 'w' : 'r') + set;
        if (mode !== lastMode) {
          lastMode = mode;
          if (work) { setLabel(titleEl, `Подход ${set + 1} из ${SETS}`); setLabel(subEl, 'Левая, правая — медленно, в такт кругам.'); }
          else { setLabel(titleEl, 'Пауза'); setLabel(subEl, 'Опусти руки. Вдох — и медленный выдох.'); L.classList.remove('on'); R.classList.remove('on'); }
        }
        if (work && !paused) {
          const beat = Math.floor(inSet / BEAT);
          if (beat !== lastBeat) {
            lastBeat = beat;
            const side = beat % 2;
            L.classList.toggle('on', side === 0);
            R.classList.toggle('on', side === 1);
            if (Snd.on) AudioKit.tap(side ? .75 : -.75);
            vib(18);
          }
        }
        leftEl.textContent = 'Осталось ' + fmtTime(FULL - t);
      });
      return () => stop();
    },

    tiny(p, host, done) {
      const OPTS = ['Выпить стакан воды', 'Открыть окно и подышать у него', 'Умыться', 'Убрать на место пять вещей', 'Выйти на улицу, хотя бы до подъезда', 'Написать кому-нибудь пару слов', 'Съесть что-нибудь простое'];
      let stopRun = null;
      const choose = () => {
        practiceCheckpoint('tiny:choose', () => choose());
        if (stopRun) { stopRun(); stopRun = null; }
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm">Выбери одно дело</h2>
          <p class="sh-lead">Любое, на которое хватит сил прямо сейчас. Две минуты, и можно остановиться.</p>
          <div class="opts">
            ${OPTS.map((o, k) => `<button class="opt" type="button" data-o="${k}">${esc(o)}</button>`).join('')}
            <button class="opt" type="button" data-own>Своё дело</button>
          </div>
          <div class="own" hidden>
            <label class="sr-only" for="ownField">Своё дело</label>
            <input class="field" id="ownField" maxlength="80" placeholder="Например, полить цветок" autocomplete="off">
            <button class="btn btn-primary btn-wide" type="button" data-own-go disabled>Начать</button>
          </div>`);
        $$('[data-o]', s).forEach(b => b.addEventListener('click', () => run(OPTS[+b.dataset.o])));
        const own = $('.own', s), field = $('#ownField', s), go = $('[data-own-go]', s);
        $('[data-own]', s).addEventListener('click', e => { e.currentTarget.classList.add('sel'); own.hidden = false; field.focus(); });
        field.addEventListener('input', () => { go.disabled = !field.value.trim(); });
        field.addEventListener('keydown', e => { if (e.key === 'Enter' && field.value.trim()) run(field.value.trim()); });
        go.addEventListener('click', () => run(field.value.trim()));
      };
      const run = what => {
        practiceCheckpoint('tiny:run', () => run(what));
        const DUR = 120, C = 2 * Math.PI * 88;
        const s = screen(host, `
          <div class="stage">
            <div class="stage-bloom" style="--b:.5"></div>
            <svg viewBox="0 0 200 200" aria-hidden="true">
              <circle class="stage-guide" cx="100" cy="100" r="88"/>
              <circle class="stage-prog" cx="100" cy="100" r="88" stroke-dasharray="${C.toFixed(1)}" stroke-dashoffset="${C.toFixed(1)}"/>
            </svg>
            <div class="stage-center"><span class="stage-count big" data-time>2:00</span></div>
          </div>
          <div class="run-text"><h2 class="run-title" data-focus>${esc(what)}</h2><p class="run-sub">Делай в своём темпе. Закончить можно раньше.</p></div>
          <div class="run-controls">
            <button class="icon-btn primary" type="button" data-pause aria-label="Пауза">${ICON.pause}</button>
            <button class="btn btn-ghost" type="button" data-finish>Готово</button>
          </div>`);
        practiceStepBack = choose;
        const prog = $('.stage-prog', s), timeEl = $('[data-time]', s), pauseBtn = $('[data-pause]', s);
        let t = 0, paused = false;
        pauseBtn.addEventListener('click', () => { paused = !paused; pauseToggle(pauseBtn, paused); });
        $('[data-finish]', s).addEventListener('click', done);
        if (Snd.on) AudioKit.chime(523.25, { gain: .08 });
        stopRun = loop(dt => {
          if (!paused) t += dt;
          if (t >= DUR) { done(); return; }
          prog.setAttribute('stroke-dashoffset', (C * (1 - t / DUR)).toFixed(1));
          const txt = fmtTime(DUR - t);
          if (timeEl.textContent !== txt) timeEl.textContent = txt;
        });
      };
      choose();
      return () => { if (stopRun) stopRun(); };
    }
  };

  const ZONES = {
    head: { n: 'Голова', front: '<ellipse cx="100" cy="38" rx="27" ry="22"/>', back: '<ellipse cx="100" cy="42" rx="28" ry="26"/>' },
    jaw: { n: 'Челюсть и лицо', front: '<ellipse cx="100" cy="69" rx="19" ry="12"/>' },
    throat: { n: 'Горло', front: '<rect x="89" y="80" width="22" height="15" rx="7"/>' },
    nape: { n: 'Затылок и шея', back: '<rect x="86" y="70" width="28" height="26" rx="10"/>' },
    shoulders: { n: 'Плечи', front: '<ellipse cx="70" cy="104" rx="15" ry="10"/><ellipse cx="130" cy="104" rx="15" ry="10"/>', back: '<ellipse cx="70" cy="104" rx="15" ry="10"/><ellipse cx="130" cy="104" rx="15" ry="10"/>' },
    chest: { n: 'Грудь', front: '<ellipse cx="100" cy="138" rx="33" ry="22"/>' },
    upperback: { n: 'Лопатки', back: '<ellipse cx="100" cy="135" rx="35" ry="26"/>' },
    belly: { n: 'Живот', front: '<ellipse cx="100" cy="190" rx="31" ry="24"/>' },
    lowerback: { n: 'Поясница', back: '<ellipse cx="100" cy="196" rx="31" ry="21"/>' },
    arms: { n: 'Руки', front: '<path d="M44 118h18l-4 76H42zM138 118h18l2 76h-16z"/>', back: '<path d="M44 118h18l-4 76H42zM138 118h18l2 76h-16z"/>' },
    hands: { n: 'Кисти', front: '<ellipse cx="49" cy="228" rx="11" ry="14"/><ellipse cx="151" cy="228" rx="11" ry="14"/>', back: '<ellipse cx="49" cy="228" rx="11" ry="14"/><ellipse cx="151" cy="228" rx="11" ry="14"/>' },
    pelvis: { n: 'Таз', front: '<rect x="70" y="224" width="60" height="34" rx="12"/>', back: '<rect x="70" y="224" width="60" height="34" rx="12"/>' },
    legs: { n: 'Ноги', front: '<path d="M71 262h58l-2 96h-54z"/>', back: '<path d="M71 262h58l-2 96h-54z"/>' },
    feet: { n: 'Стопы', front: '<ellipse cx="80" cy="370" rx="20" ry="9"/><ellipse cx="120" cy="370" rx="20" ry="9"/>', back: '<ellipse cx="80" cy="370" rx="20" ry="9"/><ellipse cx="120" cy="370" rx="20" ry="9"/>' },
    face: { n: 'Лицо', front: '<ellipse cx="100" cy="56" rx="26" ry="28"/>' }
  };
  function figureSVG({ back = false, zones = [], cls = '' } = {}) {
    const zoneMarkup = zones.map(z => ZONES[z] && (back ? ZONES[z].back : ZONES[z].front) ? `<g class="zone" data-z="${z}" role="button" tabindex="0" aria-label="${esc(ZONES[z].n)}">${back ? ZONES[z].back : ZONES[z].front}</g>` : '').join('');
    return `<svg class="fig ${cls}" viewBox="0 0 200 400" aria-hidden="${zones.length ? 'false' : 'true'}">
      <g class="fig-art" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path class="t" d="M70 222c-2 40-2 86 0 140h26l3-118h2l3 118h26c2-54 2-100 0-140z"/>
        <path class="w" d="M70 362c-8 2-14 8-12 13h38v-13zM130 362c8 2 14 8 12 13h-38v-13z"/>
        <path class="w" d="M62 102c-14 6-20 22-22 50-2 26 0 50 2 70h14c0-22 2-44 6-64M138 102c14 6 20 22 22 50 2 26 0 50-2 70h-14c0-22-2-44-6-64"/>
        <path d="M42 196h14M144 196h14" stroke-width="1.5"/>
        <path class="w" d="M42 222c-2 8 0 16 7 17 6 0 8-8 7-17zM158 222c2 8 0 16-7 17-6 0-8-8-7-17z"/>
        <path class="w" d="M62 102c10-6 24-9 38-9s28 3 38 9c4 30 4 80 0 124H62c-4-44-4-94 0-124z"/>
        <path d="M64 214h72" stroke-width="1.5"/>
        ${back ? '<path d="M100 104v108" stroke-width="1.2" stroke-dasharray="3 4"/>' : '<path d="M88 94c3 7 7 10 12 10s9-3 12-10"/>'}
        <path d="M93 80v12M107 80v12"/>
        <path class="w" d="M76 50c0-17 10-28 24-28s24 11 24 28c0 20-11 34-24 34s-24-14-24-34z"/>
        <path class="w" d="M76 54c-5-1-7 3-5 7s5 5 7 3M124 54c5-1 7 3 5 7s-5 5-7 3"/>
        ${back ? '<path class="k" d="M74 60c-6-30 4-46 26-46s32 16 26 46c-4 10-8 16-26 18-18-2-22-8-26-18z"/>'
          : '<path class="k" d="M73 62c-8-28 3-48 28-48 25 0 34 21 29 46-1-8-4-13-7-16-3 6-8 9-13 9 3-4 3-7 3-11-6 7-18 10-28 9-3 4-6 7-7 11z"/><path d="M89 56q4 3 8 0M103 56q4 3 8 0M96 70q4 3 8 0" stroke-width="1.7"/>'}
      </g>
      <g class="zones">${zoneMarkup}</g>
    </svg>`;
  }
  const FRONT_ZONES = ['head', 'jaw', 'throat', 'shoulders', 'chest', 'arms', 'hands', 'belly', 'pelvis', 'legs', 'feet'];
  const BACK_ZONES = ['head', 'nape', 'shoulders', 'upperback', 'arms', 'hands', 'lowerback', 'pelvis', 'legs', 'feet'];
  const SENSES = ['сжато', 'тяжело', 'горячо', 'холодно', 'пусто', 'дрожит', 'покалывает', 'ноет'];

  const ZONE_HINT = {
    head: ['Тяжесть в голове часто бывает от перегрузки мыслями и недосыпа. Много ли сейчас в голове?', 'Помассируй кожу головы кончиками пальцев, как будто моешь волосы.'],
    jaw: ['Сжатую челюсть часто связывают со сдержанной злостью или словами, которые не удалось сказать. Есть что-то такое?', 'Приоткрой рот, подвигай челюстью влево-вправо, помассируй мышцы у ушей.'],
    throat: ['Ком в горле часто появляется, когда сдерживаешь слёзы или слова. Откликается?', 'Медленно сглотни и сделай длинный выдох со звуком «а-а-а».'],
    nape: ['Напряжение в затылке бывает, когда долго держишься и всё контролируешь. Похоже на правду?', 'Медленно наклони голову к одному плечу, потом к другому. По три вдоха в каждую сторону.'],
    shoulders: ['Поднятые плечи — частый спутник тревоги и ощущения, что несёшь слишком много. Что сейчас на плечах?', 'На вдохе подними плечи к ушам, на выдохе резко опусти. Три раза.'],
    chest: ['Сжатие в груди часто бывает при тревоге или грусти. Какое из них ближе?', 'Положи ладонь на грудь и подыши так, чтобы ладонь медленно поднималась.'],
    upperback: ['Напряжение между лопатками бывает, когда долго держишь оборону. От чего сейчас приходится защищаться?', 'Обними себя за плечи и потянись лопатками назад, как будто раскрываешь крылья.'],
    belly: ['Живот сжимается от волнения и страха — «узел» или «бабочки». Чего сейчас ждёшь?', 'Подыши животом: вдох на 4 счёта, выдох на 6.'],
    lowerback: ['Поясница часто отзывается на ощущение, что не хватает опоры. На что сейчас можно опереться?', 'Встань, упрись ладонями в поясницу и мягко прогнись назад.'],
    arms: ['Напряжённые руки бывают, когда хочется оттолкнуть или удержать. Что из этого ближе?', 'Встряхни руками, как будто стряхиваешь с них воду.'],
    hands: ['Сжатые кулаки — частый знак злости или решимости. Есть на что злиться?', 'Сожми кулаки на пять секунд — и медленно раскрой ладони.'],
    pelvis: ['Зажатость в тазу бывает при общем напряжении, когда телу небезопасно. Что сейчас могло бы помочь почувствовать себя спокойнее?', 'Покачай тазом вперёд-назад несколько раз, дыши медленно.'],
    legs: ['Беспокойные ноги бывают, когда хочется уйти или сдвинуться с места. Куда хочется?', 'Потопай на месте и почувствуй опору под стопами.'],
    feet: ['Холодные стопы и пустота в ногах бывают, когда всё будто издалека. Получается почувствовать пол?', 'Прижми стопы к полу и перенеси вес с пятки на носок и обратно.']
  };
  const SCAN_ORDER = [
    ['head', 'Макушка и лоб', 'Заметь, что ощущается в голове: тепло, тяжесть, ничего особенного.'],
    ['jaw', 'Лицо и челюсть', 'Лоб, глаза, челюсть. Пусть лицо станет немного мягче.'],
    ['throat', 'Горло', 'Как ощущается горло? Просто отметь.'],
    ['shoulders', 'Плечи', 'Здесь часто прячется напряжение. На выдохе позволь плечам опуститься.'],
    ['chest', 'Грудь', 'Как двигается грудная клетка? Как бьётся сердце?'],
    ['arms', 'Руки', 'От плеч до локтей. Где-то тяжесть, где-то лёгкость — всё как есть.'],
    ['hands', 'Кисти', 'Пальцы, ладони. Тепло или прохлада?'],
    ['belly', 'Живот', 'Живот поднимается и опускается вместе с дыханием.'],
    ['pelvis', 'Таз', 'Почувствуй, как тело опирается. Пусть опора держит.'],
    ['legs', 'Ноги', 'Бёдра, колени, голени. Если ничего не чувствуется — это тоже нормально.'],
    ['feet', 'Стопы', 'Пальцы, пятки, давление на пол или простыню.']
  ];

  Object.assign(RUNNERS, {

    bodymap(p, host, done) {
      const marks = {};
      let back = false, timer = null, stopSeq = null;
      const markList = () => Object.keys(marks);
      const map = () => {
        practiceCheckpoint('bodymap:map', () => map());
        const s = screen(host, `
          <div class="seg seg-wide fig-side" role="group" aria-label="Сторона"><button type="button" data-side="0" aria-pressed="${!back}">Спереди</button><button type="button" data-side="1" aria-pressed="${back}">Сзади</button></div>
          <div class="fig-wrap">${figureSVG({ back, zones: back ? BACK_ZONES : FRONT_ZONES, cls: 'fig-map' })}</div>
          <p class="fig-help" data-help>Коснись места, где сейчас что-то ощущается</p>
          <div class="sense" data-sense hidden></div>
          <div class="fig-marks" data-marks></div>
          <div class="sh-actions">
            <button class="btn btn-primary btn-wide" type="button" data-result ${markList().length ? '' : 'disabled'}>Что это может значить</button>
            <button class="btn btn-ghost btn-wide" type="button" data-seq>Пройти по порядку, сверху вниз</button>
          </div>`);
        const sense = $('[data-sense]', s), help = $('[data-help]', s);
        const paint = () => {
          $$('.zone', s).forEach(z => z.classList.toggle('on', !!marks[z.dataset.z]));
          $('[data-marks]', s).innerHTML = markList().map(z => `<span class="tag">${esc(ZONES[z].n)}: ${esc(marks[z])}</span>`).join('');
          $('[data-result]', s).disabled = !markList().length;
        };
        const pickZone = z => {
          $$('.zone', s).forEach(x => x.classList.toggle('cur', x.dataset.z === z));
          sense.hidden = false;
          sense.innerHTML = `<p class="mini-h">${esc(ZONES[z].n)} — что там?</p><div class="seg">${SENSES.map(x => `<button type="button" data-s="${x}" aria-pressed="${marks[z] === x}">${x}</button>`).join('')}
            ${marks[z] ? '<button type="button" data-s="">убрать</button>' : ''}</div>`;
          $$('[data-s]', sense).forEach(b => b.addEventListener('click', () => {
            if (b.dataset.s) marks[z] = b.dataset.s; else delete marks[z];
            vib(12); sense.hidden = true; help.textContent = 'Можно отметить ещё — или посмотреть, что это может значить';
            $$('.zone', s).forEach(x => x.classList.remove('cur')); paint();
          }));
          sense.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        };
        $$('.zone', s).forEach(z => {
          z.addEventListener('click', () => pickZone(z.dataset.z));
          z.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pickZone(z.dataset.z); } });
        });
        $$('[data-side]', s).forEach(b => b.addEventListener('click', () => { back = b.dataset.side === '1'; map(); }));
        $('[data-result]', s).addEventListener('click', result);
        $('[data-seq]', s).addEventListener('click', () => seq(0));
        paint();
      };
      const seq = k => {
        if (stopSeq) { stopSeq(); stopSeq = null; }
        if (k >= SCAN_ORDER.length) { back = false; markList().length ? result() : map(); return; }
        const [z, t, d] = SCAN_ORDER[k], DUR = 22;
        setProgress(k / SCAN_ORDER.length);
        practiceCheckpoint('bodymap:seq' + ':' + k, () => seq(k));
        const s = screen(host, `
          <div class="fig-wrap fig-seq">${figureSVG({ zones: FRONT_ZONES })}</div>
          <div class="run-text"><h2 class="run-title" data-focus aria-live="polite">${esc(t)}</h2><p class="run-sub">${esc(d)}</p></div>
          <div class="sense" data-sense hidden></div>
          <p class="run-meta" data-left></p>
          <div class="run-controls">
            <button class="btn btn-ghost" type="button" data-here>Здесь что-то есть</button>
            <button class="icon-btn" type="button" data-prev aria-label="Предыдущий шаг">${ICON.prev}</button><button class="icon-btn primary" type="button" data-next aria-label="Дальше">${ICON.next}</button>
          </div>`);
        $$('.zone', s).forEach(x => { x.classList.toggle('cur', x.dataset.z === z); x.classList.toggle('on', !!marks[x.dataset.z]); });
        if (Snd.on) AudioKit.chime(523.25, { gain: .06 });
        vib(20);
        let t0 = 0, hold = false;
        const sense = $('[data-sense]', s), left = $('[data-left]', s);
        $('[data-here]', s).addEventListener('click', () => {
          hold = true;
          sense.hidden = false;
          sense.innerHTML = `<p class="mini-h">Что там?</p><div class="seg">${SENSES.map(x => `<button type="button" data-s="${x}">${x}</button>`).join('')}</div>`;
          $$('[data-s]', sense).forEach(b => b.addEventListener('click', () => { marks[z] = b.dataset.s; vib(12); seq(k + 1); }));
        });
        $('[data-prev]', s).addEventListener('click', () => { if (stopSeq) { stopSeq(); stopSeq = null; } if (k > 0) seq(k - 1); else map(); });
        $('[data-next]', s).addEventListener('click', () => seq(k + 1));
        stopSeq = loop(dt => {
          if (hold) return;
          t0 += dt;
          left.textContent = `Зона ${k + 1} из ${SCAN_ORDER.length} · ${Math.max(1, Math.ceil(DUR - t0))}`;
          if (t0 >= DUR) seq(k + 1);
        });
      };
      const result = () => {
        practiceCheckpoint('bodymap:result', () => result());
        if (stopSeq) { stopSeq(); stopSeq = null; }
        setProgress(1);
        const list = markList();
        const s = screen(host, `
          <h2 class="sh-h sh-h-sm" data-focus>Твоя карта</h2>
          <div class="fig-pair">${figureSVG({ zones: FRONT_ZONES, cls: 'fig-static' })}${figureSVG({ back: true, zones: BACK_ZONES, cls: 'fig-static' })}</div>
          <p class="sh-lead">Это не расшифровка, а вопросы к себе. Если откликается — хорошо. Если нет — тоже нормально: тело не обязано что-то «значить».</p>
          <ul class="hint-list">${list.map(z => `<li><h3>${esc(ZONES[z].n)} <span>${esc(marks[z])}</span></h3>
            <p>${esc(ZONE_HINT[z][0])}</p><p class="hint-do"><b>Попробуй:</b> ${esc(ZONE_HINT[z][1])}</p></li>`).join('')}</ul>
          <p class="sh-note">Если боль или неприятное ощущение держится долго, это повод показаться врачу, а не только прислушаться к эмоциям.</p>
          <div class="sh-actions">
            <button class="btn btn-primary btn-wide" type="button" data-save>Сохранить карту на устройстве</button>
            <button class="btn btn-ghost btn-wide" type="button" data-done>Готово</button>
            <button class="link-btn" type="button" data-edit>Изменить отметки</button>
          </div>`);
        practiceStepBack = map;
        $$('.fig-static .zone', s).forEach(x => { x.classList.toggle('on', !!marks[x.dataset.z]); x.removeAttribute('tabindex'); x.removeAttribute('role'); });
        $('[data-save]', s).addEventListener('click', e => {
          if (!jset('vdoh-bodymaps', [{ t: Date.now(), m: { ...marks } }, ...jget('vdoh-bodymaps', [])])) return;
          e.currentTarget.disabled = true; e.currentTarget.textContent = 'Сохранено';
          toast('Карта сохранена. Прошлые карты будут в начале практики.');
        });
        $('[data-done]', s).addEventListener('click', done);
        $('[data-edit]', s).addEventListener('click', map);
      };
      map();
      return () => { if (stopSeq) stopSeq(); clearTimeout(timer); };
    },

    pmr(p, host, done, resume) {
      const G = [
        { z: 'hands', t: 'Кисти', d: 'Сожми кулаки' }, { z: 'arms', t: 'Руки', d: 'Согни руки в локтях и напряги их' },
        { z: 'shoulders', t: 'Плечи', d: 'Подними плечи к ушам' }, { z: 'face', t: 'Лицо', d: 'Зажмурься и сожми зубы' },
        { z: 'belly', t: 'Живот', d: 'Втяни и напряги живот' }, { z: 'legs', t: 'Бёдра', d: 'Напряги бёдра, прижми колени друг к другу' },
        { z: 'feet', t: 'Стопы', d: 'Потяни носки на себя' }
      ];
      const PREP = 3, TENSE = 5, REL = 10, STEP = PREP + TENSE + REL, FULL = G.length * STEP;
      const s = screen(host, `
        <div class="pmr-top">${figureSVG({ zones: ['hands', 'arms', 'shoulders', 'face', 'belly', 'legs', 'feet'], cls: 'fig-pmr' })}
          <div class="pmr-count"><span data-n aria-hidden="true"></span><small data-ph></small></div></div>
        <svg class="rope" viewBox="0 0 320 90" aria-hidden="true"><path d="M10 45 Q160 85 310 45"/><circle cx="10" cy="45" r="5"/><circle cx="310" cy="45" r="5"/></svg>
        <div class="run-text"><h2 class="run-title" data-focus aria-live="polite"></h2><p class="run-sub"></p></div>
        <p class="run-meta" data-left></p>
        <div class="run-controls">
          <button class="icon-btn" type="button" data-prev aria-label="Предыдущая группа">${ICON.prev}</button>
          <button class="icon-btn primary" type="button" data-pause aria-label="Пауза">${ICON.pause}</button>
          <button class="icon-btn" type="button" data-next aria-label="Следующая группа">${ICON.next}</button>
        </div>`);
      const rope = $('.rope path', s), rope$ = $('.rope', s), nEl = $('[data-n]', s), phEl = $('[data-ph]', s);
      const titleEl = $('.run-title', s), subEl = $('.run-sub', s), leftEl = $('[data-left]', s), pauseBtn = $('[data-pause]', s);
      let t = (resume?.index || 0) * STEP, paused = false, lastKey = '', lastSec = -1, sag = 40;
      const initialGroup = resume?.index || 0;
      practiceCheckpoint('pmr:' + initialGroup, () => practiceNavigation.run({ index: initialGroup }));
      const jump = g => { t = Math.max(0, Math.min(G.length - 1, g)) * STEP; lastKey = ''; };
      const previous = $('[data-prev]', s);
      previous.disabled = true;
      previous.addEventListener('click', () => jump(Math.floor(t / STEP) - 1));
      $('[data-next]', s).addEventListener('click', () => jump(Math.floor(t / STEP) + 1));
      pauseBtn.addEventListener('click', () => { paused = !paused; pauseToggle(pauseBtn, paused); });
      const stop = loop((dt, now) => {
        if (!paused) t += dt;
        if (t >= FULL) { done(); return; }
        const g = Math.min(G.length - 1, Math.max(0, Math.floor(t / STEP))), inG = Math.max(0, t - g * STEP), cur = G[g];
        practiceCheckpoint('pmr:' + g, () => practiceNavigation.run({ index: g }));
        previous.disabled = g === 0;
        const ph = inG < PREP ? 'prep' : inG < PREP + TENSE ? 'tense' : 'rel';
        const key = g + ph;
        if (key !== lastKey) {
          lastKey = key;
          $$('.fig-pmr .zone', s).forEach(z => { z.classList.toggle('cur', z.dataset.z === cur.z && ph !== 'rel'); z.classList.toggle('on', z.dataset.z === cur.z && ph === 'tense'); });
          rope$.dataset.ph = ph;
          if (ph === 'prep') { setLabel(titleEl, cur.d); setLabel(subEl, `${cur.t}. Приготовься — напряжение начнётся после отсчёта.`); phEl.textContent = 'приготовься'; }
          if (ph === 'tense') { setLabel(titleEl, 'Держи'); setLabel(subEl, cur.d + ' — примерно вполсилы, без боли.'); phEl.textContent = 'напряжение'; if (Snd.on) AudioKit.chime(587.33, { gain: .08 }); }
          if (ph === 'rel') { setLabel(titleEl, 'Отпусти'); setLabel(subEl, `Заметь, как уходит напряжение. ${g < G.length - 1 ? 'Дальше: ' + G[g + 1].t.toLowerCase() + '.' : 'Это последняя группа.'}`); phEl.textContent = 'расслабление'; vib(60); if (Snd.on) AudioKit.chime(392, { gain: .08 }); }
        }
        const left = ph === 'prep' ? PREP - inG : ph === 'tense' ? PREP + TENSE - inG : STEP - inG;
        const sec = Math.ceil(left);
        if (sec !== lastSec) { lastSec = sec; nEl.textContent = sec; if (!paused && ph !== 'rel') vib(ph === 'tense' ? 25 : 12); }
        const target = ph === 'tense' ? 0 : ph === 'prep' ? 30 : 42;
        sag += (target - sag) * Math.min(1, dt * (ph === 'tense' ? 9 : 1.6));
        const tr = ph === 'tense' && !paused ? Math.sin(now * 55) * 1.6 : 0;
        rope.setAttribute('d', `M10 ${45 + tr} Q160 ${(45 + sag + tr * -1).toFixed(1)} 310 ${45 - tr}`);
        leftEl.textContent = `Группа ${g + 1} из ${G.length}`;
        setProgress(t / FULL);
      });
      return () => stop();
    },

    ret(p, host, done) {
      const ST = [
        { t: 'Почувствуй стопы', d: 'Прижми стопы к полу. Почувствуй, как пол держит тебя.', b: 'Чувствую' },
        { t: 'Потри ладони', d: 'Потри ладони друг о друга, пока не станет тепло. Приложи их к щекам.', b: 'Тепло' },
        { t: 'Почувствуй опору', d: 'Заметь, как тело опирается на стул, кровать или пол. Позволь опоре держать.', b: 'Чувствую' },
        { t: 'Назови, где ты', d: 'Скажи про себя: где ты сейчас, какой сегодня день, какое время суток.', b: 'Готово' },
        { t: 'Найди глазами', d: 'Три предмета синего цвета — или любого другого, какой есть рядом. Задержи на каждом взгляд.', b: 'Нашлось' },
        { t: 'Медленный выдох', d: 'Вдох носом и длинный выдох ртом. Ещё раз.', b: 'Готово' }
      ];
      let k = 0, pulse = null;
      const step = () => {
        const stepIndex = k;
        practiceCheckpoint('ret:' + stepIndex, () => { k = stepIndex; step(); });
        setProgress(k / ST.length);
        if (pulse) clearInterval(pulse);
        if (k >= ST.length) {
          const s = screen(host, `<div class="ret-stage done" aria-hidden="true"><i></i><i></i><i></i><b></b></div>
            <h2 class="sh-h" data-focus style="text-align:center">Ты здесь</h2>
            <p class="sh-lead" style="text-align:center">Это твои руки. Это пол под ногами. Это сейчас.</p>
            <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-done>Готово</button></div>`);
          practiceStepBack = () => { k--; step(); };
          vib([30, 80, 30]);
          $('[data-done]', s).addEventListener('click', done);
          return;
        }
        const x = ST[k];
        const s = screen(host, `
          <div class="ret-stage" style="--k:${k}" aria-hidden="true"><i></i><i></i><i></i><b></b></div>
          <div class="dots" aria-hidden="true">${ST.map((_, i) => `<i class="${i < k ? 'on' : ''}"></i>`).join('')}</div>
          <div class="run-text"><h2 class="run-title" data-focus aria-live="polite">${esc(x.t)}</h2><p class="run-sub">${esc(x.d)}</p></div>
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-ok>${esc(x.b)}</button></div>`);
        if (k) practiceStepBack = () => { k--; step(); };
        pulse = setInterval(() => vib(14), 2000);
        $('[data-ok]', s).addEventListener('click', () => { if (Snd.on) AudioKit.chime(440 * Math.pow(2, k / 12 * 2), { gain: .07 }); k++; step(); });
      };
      step();
      return () => { if (pulse) clearInterval(pulse); };
    },

    wheel(p, host, done) {
      const F = WHEEL_EMOTIONS;
      const R = [[46, 92], [92, 136], [136, 178]], C = 180;
      const pt = (r, a) => [C + r * Math.cos(a), C + r * Math.sin(a)];
      const sector = (r0, r1, a0, a1) => {
        const [x0, y0] = pt(r1, a0), [x1, y1] = pt(r1, a1), [x2, y2] = pt(r0, a1), [x3, y3] = pt(r0, a0);
        return `M${x0.toFixed(1)} ${y0.toFixed(1)}A${r1} ${r1} 0 0 1 ${x1.toFixed(1)} ${y1.toFixed(1)}L${x2.toFixed(1)} ${y2.toFixed(1)}A${r0} ${r0} 0 0 0 ${x3.toFixed(1)} ${y3.toFixed(1)}Z`;
      };
      const sel = new Set();
      let cells = '';
      F.forEach((f, i) => {
        const a0 = -Math.PI + i * Math.PI / 4, a1 = a0 + Math.PI / 4, am = (a0 + a1) / 2;
        R.forEach(([r0, r1], j) => {
          const [tx, ty] = pt((r0 + r1) / 2, am);
          let deg = am * 180 / Math.PI + 90; if (am > 0) deg -= 180;
          const wrapped = { 'восхищение': ['восхи-', 'щение'], 'бдительность': ['бдитель-', 'ность'], 'задумчивость': ['задумчи-', 'вость'], 'раздражение': ['раздра-', 'жение'] };
          const lines = wrapped[f.w[j]] || [f.w[j]];
          cells += `<g class="wcell${f.good ? ' good' : ''}" data-f="${i}" data-j="${j}" role="button" tabindex="0" aria-pressed="false" aria-label="${esc(f.w[j])}">
            <path d="${sector(r0, r1, a0 + .012, a1 - .012)}"/><text x="${tx.toFixed(1)}" y="${ty.toFixed(1)}" transform="rotate(${deg.toFixed(1)} ${tx.toFixed(1)} ${ty.toFixed(1)})">${lines.map((line, k) => `<tspan x="${tx.toFixed(1)}" dy="${k ? 12 : lines.length > 1 ? -6 : 0}">${esc(line)}</tspan>`).join('')}</text></g>`;
        });
      });
      const pick = () => {
        practiceCheckpoint('wheel:pick', () => pick());
        const s = screen(host, `
          <p class="sh-lead" style="margin-top:6px">Коснись сектора. Ближе к центру — сильнее, к краю — мягче. Можно выбрать несколько чувств: они часто приходят вместе.</p>
          <div class="wheel-wrap"><svg class="wheel" viewBox="0 0 360 360">${cells}<circle cx="180" cy="180" r="42" class="wheel-hub"/><text x="180" y="176" class="wheel-hub-t">что</text><text x="180" y="192" class="wheel-hub-t">со мной?</text></svg></div>
          <div data-explanation aria-live="polite" aria-atomic="true"></div>
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-done disabled>Готово</button></div>`);
        const upd = () => {
          const fams = [...new Set([...sel].map(k => +k.split('-')[0]))];
          const strong = [...sel].some(k => k.endsWith('-0') && ['fear', 'sadness', 'disgust', 'anger'].includes(F[+k.split('-')[0]].id));
          const families = new Set(fams.map(i => F[i].id));
          const dyads = WHEEL_DYADS.filter(([a, b]) => families.has(a) && families.has(b));
          const familyName = id => F.find(f => f.id === id).n;
          const seen = new Set(), recs = [];
          fams.forEach(i => (F[i].rec || []).forEach(id => { if (recs.length < 3 && !seen.has(id) && byId[id] && !Hidden.has(id)) { seen.add(id); recs.push({ p: byId[id], why: F[i].why }); } }));
          $('[data-explanation]', s).innerHTML = sel.size ? `
            <div class="chat wheel-notes">${fams.map((i, n) => { const words = [...sel].filter(k => +k.split('-')[0] === i).map(k => F[i].w[+k.split('-')[1]]); return botMsg(`<b>${esc(words.join(', '))}</b><span class="wheel-family">${esc(F[i].n)}</span>${esc(F[i].note)}`, n > 0); }).join('')}</div>
            ${sel.size > 1 ? `<div class="wheel-combinations" data-combinations>${dyads.length ? `<h3>${esc(WHEEL_COPY.combinationTitle)}</h3><ul>${dyads.map(([a, b, name]) => `<li data-dyad="${a}-${b}"><b>${esc(name)}</b> — ${esc(familyName(a))} + ${esc(familyName(b))}</li>`).join('')}</ul><p>${esc(WHEEL_COPY.caveat)}</p>` : `<p>${esc(fams.length === 1 ? WHEEL_COPY.shades : WHEEL_COPY.mixed)}</p>`}</div>` : ''}
            ${strong ? `<div class="chat wheel-notes">${botMsg('Чувство сильное. Если сейчас трудно думать, начни с дыхания — разбираться можно потом.')}</div>` : ''}
            ${fams.every(i => F[i].good) ? `<div class="chat wheel-notes">${botMsg('Заметь, что именно даёт это чувство, — к этому можно возвращаться.')}</div>` : ''}
            ${recs.length ? `<h3 class="rec-h">Что может помочь</h3>${recListHTML(recs)}` : ''}` : '';
          $('[data-done]', s).disabled = !sel.size;
          $$('[data-rec]', s).forEach(b => b.addEventListener('click', () => openPractice(b.dataset.rec)));
        };
        $$('.wcell', s).forEach(c => {
          const key = c.dataset.f + '-' + c.dataset.j;
          const tog = () => { const on = !sel.has(key); if (on) sel.add(key); else sel.delete(key); c.classList.toggle('on', on); c.setAttribute('aria-pressed', String(on)); vib(10); upd(); };
          if (sel.has(key)) { c.classList.add('on'); c.setAttribute('aria-pressed', 'true'); }
          c.addEventListener('click', tog);
          c.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tog(); } });
        });
        upd();
        $('[data-done]', s).addEventListener('click', done);
      };
      pick();
      return () => {};
    },

    values(p, host, done) {
      const SP = [
        { n: 'Близкие', d: 'отношения, семья, друзья', ideas: ['Написать близкому пару тёплых слов', 'Позвонить без повода', 'Полчаса вместе — без телефона'] },
        { n: 'Работа и учёба', d: 'дело, которым занимаешься', ideas: ['Сделать один шаг по важной задаче', 'Навести порядок на рабочем месте', 'Попросить помощи'] },
        { n: 'Здоровье', d: 'тело, сон, движение', ideas: ['Лечь сегодня на полчаса раньше', 'Выйти на десятиминутную прогулку', 'Нормально поесть и выпить воды'] },
        { n: 'Отдых и радость', d: 'то, что наполняет', ideas: ['Сделать что-то приятное просто так', 'Полчаса любимого занятия', 'Побыть в тишине'] },
        { n: 'Рост и смыслы', d: 'развитие, то, во что веришь', ideas: ['Прочитать десять страниц', 'Записать, что для меня сейчас важно', 'Попробовать что-то новое, совсем маленькое'] }
      ];
      const v = [];
      let timer = null;
      const radar = (vals, cls = '') => {
        const P = (i, r) => { const a = -Math.PI / 2 + i * 2 * Math.PI / 5; return [100 + r * Math.cos(a), 100 + r * Math.sin(a)]; };
        const poly = r => SP.map((_, i) => P(i, r).map(x => x.toFixed(1)).join(',')).join(' ');
        const val = SP.map((_, i) => P(i, 8 + (vals[i] ?? 0) * 7).map(x => x.toFixed(1)).join(',')).join(' ');
        return `<svg class="radar ${cls}" viewBox="-30 -18 260 236" aria-hidden="true">
          ${[1, .66, .33].map(k => `<polygon class="r-grid" points="${poly(78 * k)}"/>`).join('')}
          ${SP.map((_, i) => { const [x, y] = P(i, 78); return `<line class="r-axis" x1="100" y1="100" x2="${x.toFixed(1)}" y2="${y.toFixed(1)}"/>`; }).join('')}
          <polygon class="r-val" points="${val}"/>
          ${SP.map((sp, i) => { const [x, y] = P(i, 96); return `<text class="r-lab${vals.length === i ? ' cur' : ''}" x="${x.toFixed(1)}" y="${(y + 4).toFixed(1)}">${esc(sp.n)}</text>`; }).join('')}
        </svg>`;
      };
      const ask = k => {
        clearTimeout(timer);
        if (k >= SP.length) { final(); return; }
        setProgress(k / SP.length);
        practiceCheckpoint('values:ask' + ':' + k, () => ask(k));
        const s = screen(host, `
          ${radar(v)}
          <p class="q-period"><span>Сфера ${k + 1} из ${SP.length}</span></p>
          <h2 class="q-text" style="min-height:0" data-focus>${esc(SP[k].n)}</h2>
          <p class="sh-lead">${esc(SP[k].d)}. Насколько сегодня получается жить здесь так, как для тебя важно?</p>
          <div style="margin-top:18px">${scaleHTML('Согласие с ценностями', v[k] ?? null).replace('совсем нет', 'совсем далеко').replace('очень сильно', 'полностью')}</div>
          <div class="q-nav">${k ? '<button class="link-btn" type="button" data-prev>Назад</button>' : ''}</div>`);
        bindScale(s, x => { v[k] = x; vib(10); clearTimeout(timer); timer = setTimeout(() => ask(k + 1), 380); });
        const pr = $('[data-prev]', s); if (pr) pr.addEventListener('click', () => ask(k - 1));
      };
      const final = () => {
        practiceCheckpoint('values:final', () => final());
        setProgress(1);
        const min = Math.min(...v), i = v.indexOf(min), sp = SP[i];
        const s = screen(host, `
          ${radar(v, 'done')}
          <h2 class="sh-h sh-h-sm" data-focus>Дальше всего — «${esc(sp.n)}»</h2>
          <p class="sh-lead">Не для того, чтобы винить себя, а чтобы увидеть, куда стоит посмотреть.</p>
          <h3 class="mini-h">Какой один маленький шаг сегодня приблизил бы тебя к этому?</h3>
          <div class="hint-chips">${sp.ideas.map((x, n) => `<button class="hint-chip" type="button" data-i="${n}">${esc(x)}</button>`).join('')}</div>
          <label class="sr-only" for="valStep">Мой шаг</label>
          <input class="field field-line" id="valStep" type="text" autocomplete="off" placeholder="Мой шаг…">
          <p class="privacy">Шаг сохранится только на этом устройстве.</p>
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-save>Сделаю сегодня</button>
          <button class="link-btn" type="button" data-again>Пройти заново</button></div>`);
        practiceStepBack = () => ask(SP.length - 1);
        const f = $('#valStep', s);
        $$('[data-i]', s).forEach(b => b.addEventListener('click', () => { f.value = sp.ideas[+b.dataset.i]; f.focus(); }));
        $('[data-save]', s).addEventListener('click', () => {
          if (!jset('vdoh-values', [{ t: Date.now(), v: v.slice(), sphere: sp.n, step: f.value.trim() }, ...jget('vdoh-values', [])])) return;
          if (f.value.trim()) toast('Шаг сохранён. Он будет ждать в начале этой практики.');
          done();
        });
        $('[data-again]', s).addEventListener('click', () => { v.length = 0; ask(0); });
      };
      ask(0);
      return () => clearTimeout(timer);
    },

    needs(p, host, done) {
      const Q = [
        ...BASIC_NEEDS.map(x => ({ ...x, tip: NEEDS[x.k] })),
        { k: 'sleep', n: 'Сон', q: 'Как спалось последней ночью?', a: ['Выспалось', 'Так себе', 'Почти не спалось'], tip: NEEDS.sleep },
        { k: 'move', n: 'Движение', q: 'Сегодня удалось подвигаться?', a: ['Да', 'Немного', 'Почти весь день сижу или лежу'], tip: NEEDS.walk },
        { k: 'air', n: 'Свет и воздух', q: 'Был ли сегодня дневной свет и свежий воздух?', a: ['Да, на улице', 'Только у окна', 'Нет'], tip: NEEDS.window },
        { k: 'body', n: 'Тело', q: 'Что-то болит или мешает телу?', a: ['Нет', 'Немного', 'Да, сильно'], tip: 'Если что-то болит, позаботься об этом: удобная поза, лекарство, врач. Боль отнимает очень много сил.' },
        { k: 'comfort', n: 'Уют', q: 'Телу сейчас удобно: тепло, одежда не жмёт?', a: ['Да', 'Не очень', 'Нет'], tip: 'Сделай телу удобно: переоденься, укутайся или, наоборот, проветри.' },
        { k: 'quiet', n: 'Тишина', q: 'Было сегодня время побыть в тишине, без экрана?', a: ['Да', 'Чуть-чуть', 'Нет'], tip: 'Выключи звук на телефоне и побудь пять минут в тишине.' },
        { k: 'talk', n: 'Общение', q: 'Был разговор, после которого стало теплее?', a: ['Сегодня', 'На этой неделе', 'Давно'], tip: NEEDS.talk },
        { k: 'rest', n: 'Отдых', q: 'Была пауза, когда можно было ничего не делать?', a: ['Да', 'Совсем короткая', 'Нет'], tip: 'Устрой короткую паузу: десять минут ничего не делать — это тоже дело.' },
        { k: 'joy', n: 'Приятное', q: 'Было что-то приятное просто так?', a: ['Да', 'Мелочь', 'Нет'], tip: 'Сделай одну приятную мелочь: чай, любимая песня, тёплый душ.' },
        { k: 'order', n: 'Порядок', q: 'Вокруг сейчас скорее порядок или хаос?', a: ['Порядок', 'Так себе', 'Хаос'], tip: 'Убери на место пять вещей вокруг — хаос снаружи добавляет хаоса внутри.' }
      ];
      const ans = [];
      let timer = null;
      const page = g => {
        clearTimeout(timer);
        if (g * 3 >= Q.length) { result(); return; }
        setProgress(g * 3 / Q.length);
        const part = Q.slice(g * 3, g * 3 + 3);
        practiceCheckpoint('needs:page' + ':' + g, () => page(g));
        const s = screen(host, `
          <p class="q-period"><span>${g * 3 + 1}–${g * 3 + part.length} из ${Q.length}</span><span>${esc(part.map(x => x.n).join(' · '))}</span></p>
          <div class="nq-list">${part.map((x, i) => `<div class="nq"><h3 class="nq-q">${esc(x.q)}</h3><div class="seg" role="group" aria-label="${esc(x.q)}">
            ${x.a.map((a, j) => `<button type="button" data-q="${g * 3 + i}" data-a="${2 - j}" aria-pressed="${ans[g * 3 + i] === 2 - j}">${esc(a)}</button>`).join('')}</div></div>`).join('')}</div>
          <div class="q-nav">${g ? '<button class="link-btn" type="button" data-prev>Назад</button>' : ''}</div>`);
        s.querySelector('.nq-q').setAttribute('data-focus', '');
        $$('[data-q]', s).forEach(b => b.addEventListener('click', () => {
          const qi = +b.dataset.q;
          ans[qi] = +b.dataset.a;
          $$(`[data-q="${qi}"]`, s).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
          vib(8);
          clearTimeout(timer);
          if (part.every((_, i) => ans[g * 3 + i] !== undefined)) timer = setTimeout(() => page(g + 1), 450);
        }));
        const pr = $('[data-prev]', s); if (pr) pr.addEventListener('click', () => page(g - 1));
      };
      const result = () => {
        practiceCheckpoint('needs:result', () => result());
        setProgress(1);
        const ok = ans.filter(x => x === 2).length;
        const prev = Results.last('needs');
        if (!restoringSheet) Results.add('needs', ok);
        renderTests();
        practiceStepBack = () => page(Math.ceil(Q.length / 3) - 1);
        const N = Q.length, seg = 2 * Math.PI / N;
        const wedge = (i, r1) => {
          const a0 = -Math.PI / 2 + i * seg + .03, a1 = a0 + seg - .06, r0 = 44;
          const p = (r, a) => `${(120 + r * Math.cos(a)).toFixed(1)} ${(120 + r * Math.sin(a)).toFixed(1)}`;
          return `M${p(r1, a0)}A${r1} ${r1} 0 0 1 ${p(r1, a1)}L${p(r0, a1)}A${r0} ${r0} 0 0 0 ${p(r0, a0)}Z`;
        };
        const lack = Q.map((x, i) => ({ ...x, v: ans[i] })).filter(x => x.v < 2).sort((a, b) => a.v - b.v);
        const s = screen(host, `
          <div class="needs-map" role="img" aria-label="В порядке ${ok} из ${N}">
            <svg viewBox="-16 -8 272 256">${Q.map((x, i) => {
              const v = ans[i], r1 = v === 2 ? 94 : v === 1 ? 74 : 56;
              const am = -Math.PI / 2 + (i + .5) * seg;
              return `<path class="nw v${v}" d="${wedge(i, r1)}" style="--k:${i}"/><text class="nw-t" x="${(120 + 116 * Math.cos(am)).toFixed(1)}" y="${(123 + 112 * Math.sin(am)).toFixed(1)}">${esc(x.n)}</text>`;
            }).join('')}</svg>
            <div class="needs-c"><b>${ok}</b><span>из ${N} в порядке</span></div>
          </div>
          ${prev ? `<p class="res-hist">В прошлый раз, ${fmtDate(prev.t)}: ${prev.v} из ${N}.</p>` : ''}
          ${lack.length ? `<div class="needs"><h3>Сначала о простом</h3><ul>${lack.map(x => `<li><button class="need" type="button" aria-pressed="false"><span class="need-box" aria-hidden="true"></span><span><b>${esc(x.n)}.</b> ${esc(x.tip)}</span></button></li>`).join('')}</ul></div>`
            : '<p class="sh-lead">Похоже, с базовым всё в порядке. Значит, дело в чём-то другом — можно отметить состояние на поле «Как ты сейчас?» или назвать чувство в «Колесе эмоций».</p>'}
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-done>Готово</button>
          <button class="link-btn" type="button" data-again>Пройти заново</button></div>`);
        $$('.need', s).forEach(b => b.addEventListener('click', () => { const on = b.getAttribute('aria-pressed') !== 'true'; b.setAttribute('aria-pressed', String(on)); if (on) vib(12); }));
        $('[data-done]', s).addEventListener('click', done);
        $('[data-again]', s).addEventListener('click', () => { ans.length = 0; page(0); });
      };
      page(0);
      return () => clearTimeout(timer);
    }
  });

  Object.assign(INTRO_EXTRA, {
    values() {
      const l = jget('vdoh-values', []);
      if (!l.length || !l[0].step) return null;
      return { html: `<div class="saved"><h3 class="mini-h">Твой последний шаг</h3><ul class="saved-list"><li><p class="saved-quote">${esc(l[0].step)}</p><p class="saved-date">${fmtDate(l[0].t)} · ${esc(l[0].sphere)}</p></li></ul></div>`, bind() {} };
    },
    bodymap() {
      const l = jget('vdoh-bodymaps', []);
      if (!l.length) return null;
      return { html: `<div class="saved"><h3 class="mini-h">Сохранённые карты</h3><ul class="saved-list">${l.slice(0, 4).map((x, i) => `<li><p>${esc(Object.entries(x.m).map(([z, s]) => `${ZONES[z] ? ZONES[z].n.toLowerCase() : z} — ${s}`).join(', '))}</p><p class="saved-date">${fmtDate(x.t)}</p><button class="link-btn" type="button" data-del="${i}">Удалить</button></li>`).join('')}</ul><p class="privacy">Хранятся только на этом устройстве.</p></div>`,
        bind(s, redraw) { $$('[data-del]', s).forEach(b => b.addEventListener('click', () => { const l2 = jget('vdoh-bodymaps', []); l2.splice(+b.dataset.del, 1); jset('vdoh-bodymaps', l2); redraw(); })); } };
    }
  });

  function tpl(str, st) {
    return String(str || '').replace(/\{\{(\w+)(?:\|(\w+))?\}\}/g, (_, k, mod) => {
      let v = st[k];
      if (Array.isArray(v)) v = v.filter(Boolean).join(', ');
      v = v === undefined || v === null ? '' : String(v).trim().replace(/[.!…]+$/, '');
      if (mod === 'lc' && v) v = v[0].toLowerCase() + v.slice(1);
      if (mod === 'plus') v = v ? ', ' + v : '';
      return v;
    }).replace(/(\. ){2,}/g, '. ').replace(/\s+\./g, '.').replace(/:\s*\./g, ':').trim();
  }
  const POSE = {
    cat: `<path class="limb" d="M56 66L52 103M64 66l-2 37M140 66v38h38"/>
      <g class="pose-a"><path class="spine" d="M58 64C84 36 118 36 140 64"/></g><g class="pose-b"><path class="spine" d="M58 64C84 84 118 84 140 64"/></g>
      <g transform="rotate(55 42 70)"><circle class="w" cx="42" cy="70" r="10"/><path class="k" d="M32 70a10 10 0 0 1 20 0c-4-3-8-4-10-4s-6 1-10 4z"/></g>`,
    child: `<path class="limb" d="M120 103h40M146 90l-24 13"/><path class="spine" d="M148 88C134 66 100 70 76 94"/><path class="limb" d="M78 94L22 102"/>
      <g transform="rotate(80 64 94)"><circle class="w" cx="64" cy="94" r="10"/><path class="k" d="M54 94a10 10 0 0 1 20 0c-4-3-8-4-10-4s-6 1-10 4z"/></g>`,
    lie: `<path class="spine" d="M42 94h70"/><path class="limb" d="M112 94h64M176 94v-12M48 101h56"/>
      <g transform="rotate(-90 28 92)"><circle class="w" cx="28" cy="92" r="10"/><path class="k" d="M18 92a10 10 0 0 1 20 0c-4-3-8-4-10-4s-6 1-10 4z"/></g>`
  };
  const FLOW_HOOK = {
    worry(st) {
      const d = new Date(), at = new Date();
      if (st.when === 'Через час') at.setTime(d.getTime() + 3600e3);
      else if (st.when === 'Завтра в 10:00') { at.setDate(d.getDate() + 1); at.setHours(10, 0, 0, 0); }
      else { const h = st.when.includes('18') ? 18 : 20; at.setHours(h, 0, 0, 0); if (at <= d) at.setDate(at.getDate() + 1); }
      if (!jset('vdoh-worries', [...jget('vdoh-worries', []), { text: st.text, at: at.getTime(), t: Date.now() }])) return false;
      toast(`Мысль в коробке до ${at.toLocaleString('ru-RU', { weekday: 'short', hour: '2-digit', minute: '2-digit' })}.`); return true;
    },
    purchase(st) {
      const list = jget('vdoh-deferred', []);
      list.push({ what: st.what || 'Покупка', sum: Math.max(0, Math.round(+st.sum || 0)), until: Date.now() + 48 * 3600e3 });
      if (!jset('vdoh-deferred', list)) return false;
      toast('Отложено на 48 часов. Решение будет ждать в начале практики.'); return true;
    },
    good3(st) { return jset('vdoh-good', [{ t: Date.now(), items: (st.g || []).filter(Boolean) }, ...jget('vdoh-good', [])]); },
    support(st) { return jset('vdoh-support', { t: Date.now(), people: st.people || [], places: st.places || [], acts: st.acts || [], things: st.things || [] }); },
    pleasant(st) {
      const items = [...(st.ideas || []), ...(st.own ? [st.own] : [])].map(t => ({ t, done: false }));
      return jset('vdoh-plan', { t: Date.now(), items, mood: st.mood });
    }
  };
  function supportMapHTML(m) {
    const groups = [['people', 'Люди'], ['places', 'Места'], ['acts', 'Занятия'], ['things', 'Вещи']];
    const all = groups.flatMap(([k, n]) => (m[k] || []).filter(Boolean).map(t => ({ t, g: n })));
    const R = [70, 118];
    const nodes = all.map((x, i) => {
      const a = -Math.PI / 2 + i * 2 * Math.PI / Math.max(1, all.length), r = R[i % 2];
      return { ...x, x: 150 + r * Math.cos(a), y: 150 + r * Math.sin(a) };
    });
    return `<div class="smap"><svg viewBox="0 0 300 300" aria-hidden="true">
      <circle cx="150" cy="150" r="70" class="sm-ring"/><circle cx="150" cy="150" r="118" class="sm-ring"/>
      ${nodes.map(n => `<line x1="150" y1="150" x2="${n.x.toFixed(1)}" y2="${n.y.toFixed(1)}" class="sm-line"/>`).join('')}
      <circle cx="150" cy="150" r="24" class="sm-me"/><text x="150" y="156" class="sm-me-t">я</text>
      ${nodes.map(n => `<circle cx="${n.x.toFixed(1)}" cy="${n.y.toFixed(1)}" r="6" class="sm-dot"/>`).join('')}
    </svg></div>
    <div class="sm-groups">${groups.map(([k, n]) => (m[k] || []).filter(Boolean).length ? `<div><h3 class="mini-h">${n}</h3><div class="fig-marks">${m[k].filter(Boolean).map(t => `<span class="tag">${esc(t)}</span>`).join('')}</div></div>` : '').join('')}</div>`;
  }

  Object.assign(RUNNERS, {

    flow(p, host, done) {
      const F = p.flow, st = p.id === 'thought' && worrySeed ? { th: worrySeed.text } : {}, hist = [], ownDraft = {};
      const tracked = p.id === 'stretch' || p.id === 'move10';
      const visual = p.id === 'move10' ? chargeVisual() : 'both';
      const characters = visual === 'both' ? ['girl', 'cat'] : [visual];
      const session = { id: `movement-${Date.now()}-${Math.random().toString(36).slice(2)}`, finished: new Set(), saved: false };
      const movementTrace = (stage, error = '') => {
        if (!tracked) return;
        const required = F.map((x, n) => x.k === 'timer' ? n : -1).filter(n => n >= 0);
        store.set('vdoh-movement-debug', JSON.stringify({ v: 1, code: '89', session: session.id, practice: p.id, stage, t: Date.now(), path: location.pathname, asset: assetVersion(), required, finished: [...session.finished], saved: session.saved, error }));
      };
      movementTrace('started');
      let stopT = null, timer = null, amb = null;
      const T = s => esc(tpl(s, st));
      const at = key => F.findIndex(x => x.key === key);
      if (p.dim) sheet.classList.add('night');
      const syncAmb = on => { if (!p.ambient) return; if (on && !amb && AudioKit.ensure()) amb = AudioKit.relax(); else if (!on && amb) { amb.stop(); amb = null; } };
      Snd.listener = syncAmb; syncAmb(Snd.on);
      const clear = () => { if (stopT) { stopT(); stopT = null; } clearTimeout(timer); };
      const next = (i, opt) => {
        const x = F[i];
        const n = opt && opt.go ? at(opt.go) : x.next ? at(x.next) : i + 1;
        go(n, true);
      };
      const backBtn = () => hist.length > 1 ? '<button class="link-btn" type="button" data-back>Назад</button>' : '';
      const bindBack = s => { const b = $('[data-back]', s); if (b) b.addEventListener('click', () => { hist.pop(); go(hist.pop(), true); }); };
      function go(i, push) {
        clear();
        if (i < 0 || i >= F.length) {
          if (tracked && !session.saved) {
            const required = F.map((x, n) => x.k === 'timer' ? n : -1).filter(n => n >= 0);
            if (required.length && required.every(n => session.finished.has(n))) {
              movementTrace('saving');
              try { session.saved = MovementSessions.complete(p.id, session.id); }
              catch (e) { movementTrace('error', String(e?.message || e)); throw e; }
              movementTrace(session.saved ? 'saved' : 'save-failed');
            } else movementTrace('incomplete');
          }
          done(); return;
        }
        const x = F[i];
        if (x.skipIf && !st[x.skipIf]) { next(i); return; }
        if (push) hist.push(i);
        const path = [...hist];
        practiceCheckpoint('flow:' + i, () => { hist.splice(0, hist.length, ...path); go(i, false); });
        if (restoringSheet) { if (p.dim) sheet.classList.add('night'); Snd.listener = syncAmb; syncAmb(Snd.on); }
        setProgress(i / F.length);
        const K = RENDER[x.k] || RENDER.info;
        K(x, i);
      }
      const RENDER = {
        movement(x, i) {
          const s = screen(host, `<p class="movement-step">${i + 1} из ${F.length}</p>
            <h2 class="run-title movement-title" data-focus data-movement-title aria-live="polite"></h2>
            <div class="movement-art" aria-hidden="true"><div class="movement-person" data-person></div><div class="movement-cat" data-cat></div></div>
            <div class="movement-timer" role="timer" aria-label="Осталось в блоке"><b data-movement-left>${fmtTime(x.s)}</b></div>
            <p class="run-sub movement-hint" data-sub aria-live="polite"></p>
            <div class="run-controls"><button class="icon-btn" type="button" data-movement-prev aria-label="Предыдущий шаг">${ICON.prev}</button><button class="icon-btn" type="button" data-pause aria-label="Пауза">${ICON.pause}</button><button class="icon-btn" type="button" data-next aria-label="Дальше">${ICON.next}</button></div>`);
          s.classList.add('movement-screen', 'movement-visual-' + visual);
          if (p.id === 'move10') s.classList.add('movement-layout-preview');
          const title = $('[data-movement-title]', s), sub = $('[data-sub]', s), left = $('[data-movement-left]', s), pb = $('[data-pause]', s);
          const art = $('.movement-art', s);
          let elapsed = 0, paused = false, phaseIndex = -1, lastPose = -1, lastHint = '', lastBreath = -1;
          const before = F.slice(0, i).reduce((n, row) => n + row.s, 0);
          const update = () => {
            let offset = 0, n = 0;
            while (n < x.movement.length - 1 && elapsed + 1e-7 >= offset + x.movement[n].s) offset += x.movement[n++].s;
            const phase = x.movement[n], local = elapsed - offset;
            const animation = phase.animation && MOVEMENT_ANIMATIONS[phase.animation];
            if (phaseIndex !== n) {
              phaseIndex = n; lastPose = -1; lastBreath = -1;
              title.textContent = phase.t;
              art.classList.toggle('movement-frame-art', !!animation);
              if (animation) {
                art.innerHTML = `<svg class="movement-frame-scene" viewBox="120 30 660 600" aria-hidden="true">${characters.map(character => {
                  const sprite = animation.sprites[character];
                  return `<svg data-${character === 'girl' ? 'person' : 'cat'} data-sprite="${character}" overflow="hidden" preserveAspectRatio="none"><image href="/img/movement-charge/${sprite.file}?v=${assetVersion()}" width="${sprite.width}" height="${sprite.height}"></image></svg>`;
                }).join('')}</svg>`;
              } else {
                art.innerHTML = '<div class="movement-person" data-person></div><div class="movement-cat" data-cat></div>';
                for (const [character, target] of [['girl', $('[data-person]', s)], ['cat', $('[data-cat]', s)]]) {
                  if (!characters.includes(character)) { target.remove(); continue; }
                  const count = character === 'cat' && ['13', '17'].includes(phase.asset) || phase.mode === 'steady' ? 1 : 2;
                  target.innerHTML = Array.from({ length: count }, (_, pose) => `<img src="/img/movement-charge/${character}-${phase.asset}-${pose}.png?v=${assetVersion()}" width="720" height="720" alt="" data-pose="${pose}" decoding="async">`).join('');
                }
              }
            }
            const switched = local + 1e-7 >= phase.s / 2;
            const breath = local % 6 < 2 ? 0 : 1;
            const frameTime = animation?.reverseHalfway && switched ? phase.s - local : local;
            const pose = animation ? Math.floor((frameTime + 1e-7) / animation.frameSeconds) % 8 : phase.mode === 'steady' ? 0 : phase.mode === 'side' ? Number(switched) : phase.mode === 'breath' ? breath : Math.floor(local / 3) % 2;
            if (pose !== lastPose) {
              if (animation) {
                for (const character of characters) {
                  const target = $(`[data-sprite="${character}"]`, s), index = animation.order[character][pose];
                  const frame = animation.sprites[character].frames[index], crop = frame.crop, layout = animation.layout?.[character];
                  const scale = frame.scale * (layout ? visual === 'both' ? layout.pairScale : layout.soloScale : character === 'girl' ? 1 : visual === 'cat' ? 1.24 : .48);
                  const axis = visual === 'both' ? layout?.x ?? (character === 'girl' ? 340 : 560) : 450;
                  const ground = layout?.ground ?? (character === 'girl' ? 530 : 610);
                  target.dataset.pose = String(index);
                  target.setAttribute('viewBox', crop.join(' '));
                  for (const [key, value] of Object.entries({ x: axis + (crop[0] - frame.anchor[0]) * scale, y: ground + (crop[1] - frame.anchor[1]) * scale, width: crop[2] * scale, height: crop[3] * scale })) target.setAttribute(key, String(value));
                }
                art.dataset.frame = String(pose);
              } else {
                for (const target of ['[data-person]', '[data-cat]']) {
                  const element = $(target, s); if (!element) continue;
                  const imgs = $$('img', element); imgs.forEach((img, k) => img.classList.toggle('on', k === (imgs.length === 1 ? 0 : pose)));
                }
              }
              lastPose = pose;
            }
            const hint = phase.mode === 'breath' ? `${breath ? 'Плавный выдох · 4 с' : 'Спокойный вдох · 2 с'}. Без задержек и усилия.` : switched && phase.other ? phase.other : phase.d;
            if (hint !== lastHint) { sub.textContent = hint; lastHint = hint; }
            if (phase.mode === 'breath' && breath !== lastBreath) { if (Snd.on && !paused) AudioKit.chime(breath ? 392 : 523.25, { gain: .04 }); lastBreath = breath; }
            const label = fmtTime(x.s - elapsed); if (left.textContent !== label) left.textContent = label;
            setProgress((before + elapsed) / p.durationSeconds);
          };
          pb.addEventListener('click', () => { paused = !paused; pauseToggle(pb, paused); s.classList.toggle('movement-paused', paused); });
          $('[data-movement-prev]', s).addEventListener('click', previousPracticeStep);
          $('[data-next]', s).addEventListener('click', () => next(i));
          update(); vib(25); if (Snd.on && x.movement[0].mode !== 'breath') AudioKit.chime(523.25, { gain: .06 });
          stopT = loop(dt => {
            if (paused || document.hidden) return;
            elapsed = Math.min(x.s, elapsed + dt);
            if (elapsed + 1e-7 >= x.s) { session.finished.add(i); movementTrace('step'); vib([20, 60, 20]); next(i); return; }
            update();
          });
        },
        info(x, i) {
          const s = screen(host, `<h2 class="${x.big ? 'q-text flow-big' : 'sh-h sh-h-sm'}" data-focus>${T(x.t)}</h2>
            ${x.d ? `<p class="sh-lead">${T(x.d)}</p>` : ''}
            <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next>${esc(x.b || 'Дальше')}</button>${backBtn()}</div>`);
          $('[data-next]', s).addEventListener('click', () => next(i)); bindBack(s);
        },
        field(x, i) {
          const multi = (x.rows || 3) > 1;
          const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>${T(x.t)}</h2>${x.d ? `<p class="sh-lead">${T(x.d)}</p>` : ''}
            ${x.chips ? `<div class="hint-chips" style="margin-top:14px">${x.chips.map((c, n) => `<button class="hint-chip" type="button" data-c="${n}">${esc(c)}</button>`).join('')}</div>` : ''}
            <label class="sr-only" for="ff${i}">${T(x.t)}</label>
            ${multi ? `<textarea class="field" id="ff${i}" rows="${x.rows || 3}" placeholder="${T(x.ph || '')}"></textarea>`
              : `<input class="field field-line" id="ff${i}" ${x.num ? 'type="number" inputmode="numeric" min="0"' : 'type="text"'} autocomplete="off" placeholder="${T(x.ph || '')}">`}
            <p class="privacy">Текст остаётся только на этом устройстве.</p>
            ${x.copyable ? '<button class="link-btn" type="button" data-copy>Скопировать</button>' : ''}
            <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next>Дальше</button>
              ${x.optional ? `<button class="btn btn-ghost btn-wide" type="button" data-skip>${esc(x.optional)}</button>` : ''}${backBtn()}</div>`);
          const f = $(`#ff${i}`, s), nx = $('[data-next]', s);
          f.value = st[x.id] || '';
          const upd = () => { st[x.id] = f.value; nx.disabled = !f.value.trim(); };
          f.addEventListener('input', upd); upd();
          if (!multi) f.addEventListener('keydown', e => { if (e.key === 'Enter' && f.value.trim()) nx.click(); });
          $$('[data-c]', s).forEach(b => b.addEventListener('click', () => { f.value = x.chips[+b.dataset.c]; upd(); f.focus(); }));
          const cp = $('[data-copy]', s);
          if (cp) cp.addEventListener('click', async () => { try { await navigator.clipboard.writeText(f.value); toast('Скопировано.'); } catch (e) { toast('Выдели текст и скопируй вручную.'); } });
          nx.addEventListener('click', () => { st[x.id] = f.value.trim(); next(i); });
          const sk = $('[data-skip]', s); if (sk) sk.addEventListener('click', () => { st[x.id] = ''; next(i); });
          bindBack(s);
        },
        choice(x, i) {
          const opts = (x.from ? (st[x.from] || []).filter(Boolean) : x.opts).map(o => typeof o === 'string' ? { t: o } : o);
          const sel = new Set([].concat(st[x.id] || []));
          const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>${T(x.t)}</h2>${x.d ? `<p class="sh-lead">${T(x.d)}</p>` : ''}
            <div class="opts${x.grid ? ' opts-grid' : ''}">${opts.map((o, n) => `<button class="opt opt-in${sel.has(o.t) ? ' sel' : ''}" type="button" data-o="${n}" style="--k:${n}" ${x.multi ? `aria-pressed="${sel.has(o.t)}"` : ''}>
              <span>${esc(o.t)}${o.d ? `<small class="opt-d">${esc(o.d)}</small>` : ''}</span></button>`).join('')}
              ${x.own ? `<button class="opt opt-in opt-own" type="button" data-own style="--k:${opts.length}"><span>${esc(x.own)}…</span></button>` : ''}</div>
            ${x.own ? `<div class="own-row" data-own-row ${ownDraft[i] !== undefined ? '' : 'hidden'} style="margin-top:10px"><label class="sr-only" for="own${i}">${esc(x.own)}</label><input class="field field-line" id="own${i}" type="text" autocomplete="off" placeholder="Своими словами"><button class="btn btn-primary" type="button" data-own-ok disabled>Готово</button></div>` : ''}
            <div class="sh-actions">${x.multi ? '<button class="btn btn-primary btn-wide" type="button" data-next>Дальше</button>' : ''}${backBtn()}</div>`);
          const nx = $('[data-next]', s);
          const upd = () => { if (nx) nx.disabled = !sel.size; };
          $$('[data-o]', s).forEach(b => b.addEventListener('click', () => {
            const o = opts[+b.dataset.o];
            if (x.multi) {
              if (sel.has(o.t)) sel.delete(o.t); else { if (x.max && sel.size >= x.max) { toast(`Можно выбрать до ${x.max}.`); return; } sel.add(o.t); }
              b.classList.toggle('sel', sel.has(o.t)); b.setAttribute('aria-pressed', String(sel.has(o.t))); st[x.id] = [...sel]; upd(); return;
            }
            b.classList.add('sel'); vib(10);
            st[x.id] = o.t; if (o.set) Object.assign(st, o.set);
            clearTimeout(timer); timer = setTimeout(() => next(i, o), 240);
          }));
          if (nx) nx.addEventListener('click', () => { st[x.id] = [...sel]; next(i); });
          const ob = $('[data-own]', s);
          if (ob) {
            const row = $('[data-own-row]', s), inp = $('input', row), ok = $('[data-own-ok]', row);
            inp.value = ownDraft[i] || ''; ok.disabled = !inp.value.trim();
            ob.addEventListener('click', () => { ownDraft[i] = inp.value; ob.classList.add('sel'); row.hidden = false; inp.focus(); });
            inp.addEventListener('input', () => { ownDraft[i] = inp.value; ok.disabled = !inp.value.trim(); });
            const go = () => { if (!inp.value.trim()) return; st[x.id] = inp.value.trim(); if (x.multi) st[x.id] = [...sel, inp.value.trim()]; next(i); };
            ok.addEventListener('click', go);
            inp.addEventListener('keydown', e => { if (e.key === 'Enter') go(); });
          }
          upd(); bindBack(s);
        },
        scale(x, i) {
          const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>${T(x.t)}</h2>${x.d ? `<p class="sh-lead">${T(x.d)}</p>` : ''}
            <div style="margin-top:22px">${scaleHTML(tpl(x.t, st), st[x.id] ?? null).replace('совсем нет', esc(x.lo || 'совсем нет')).replace('очень сильно', esc(x.hi || 'очень сильно'))}</div>
            <div class="sh-actions">${backBtn()}</div>`);
          bindScale(s, v => { st[x.id] = v; vib(10); clearTimeout(timer); timer = setTimeout(() => next(i), 360); });
          bindBack(s);
        },
        lines(x, i) {
          const v = st[x.id] || [];
          const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>${T(x.t)}</h2>${x.d ? `<p class="sh-lead">${T(x.d)}</p>` : ''}
            <div class="lines">${Array.from({ length: x.n }, (_, n) => `<label class="line-row"><span>${n + 1}</span><input class="field field-line" type="text" autocomplete="off" data-l="${n}" placeholder="${esc((x.ph || [])[n] || '')}"></label>`).join('')}</div>
            <p class="privacy">Текст остаётся только на этом устройстве.</p>
            <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next>Дальше</button>${backBtn()}</div>`);
          const ins = $$('[data-l]', s), nx = $('[data-next]', s);
          ins.forEach((f, n) => { f.value = v[n] || ''; });
          const upd = () => { nx.disabled = ins.filter(f => f.value.trim()).length < (x.min ?? 1); };
          ins.forEach((f, n) => { f.addEventListener('input', () => { st[x.id] = ins.map(f => f.value); upd(); }); f.addEventListener('keydown', e => { if (e.key === 'Enter') (ins[n + 1] || nx).focus(); }); });
          upd();
          nx.addEventListener('click', () => { st[x.id] = ins.map(f => f.value.trim()); next(i); });
          bindBack(s);
        },
        proscons(x, i) {
          const list = (st[x.from] || []).filter(Boolean), v = st[x.id] || {};
          const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>${T(x.t)}</h2>${x.d ? `<p class="sh-lead">${T(x.d)}</p>` : ''}
            <div class="pc-list">${list.map((o, n) => `<div class="pc"><h3>${esc(o)}</h3>
              <input class="field field-line" data-p="${n}" placeholder="плюсы" autocomplete="off"><input class="field field-line" data-m="${n}" placeholder="минусы" autocomplete="off"></div>`).join('')}</div>
            <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next>Дальше</button>${backBtn()}</div>`);
          list.forEach((o, n) => { $(`[data-p="${n}"]`, s).value = (v[o] || {}).p || ''; $(`[data-m="${n}"]`, s).value = (v[o] || {}).m || ''; });
          const save = () => { const r = {}; list.forEach((o, n) => { r[o] = { p: $(`[data-p="${n}"]`, s).value, m: $(`[data-m="${n}"]`, s).value }; }); st[x.id] = r; };
          $$('[data-p], [data-m]', s).forEach(f => f.addEventListener('input', save));
          $('[data-next]', s).addEventListener('click', () => { save(); next(i); });
          bindBack(s);
        },
        timer(x, i) {
          if (x.movement) { RENDER.movement(x, i); return; }
          let art = '';
          if (x.fig) art = `<div class="fig-wrap fig-flow">${figureSVG({ zones: FRONT_ZONES })}</div>`;
          else if (x.pose) art = `<svg class="pose${x.breathe ? ' breathe' : ''}" viewBox="0 0 200 120" aria-hidden="true"><path class="floor" d="M8 104h184"/>${POSE[x.pose]}</svg>`;
          else if (x.countdown) art = '<div class="cd-num" data-cd aria-hidden="true"></div>';
          else if (x.pulse && x.t.includes('{{')) art = `<div class="pulse-word" aria-hidden="true">${T(x.t)}</div>`;
          else art = `<div class="flow-orb${x.breathe ? ' breathe' : ''}${x.glow ? ' glow' : ''}${x.pulse ? ' pulse' : ''}${x.freeze ? ' freeze' : ''}" aria-hidden="true"><i></i><b></b></div>`;
          const C = 2 * Math.PI * 22;
          const s = screen(host, `${art}
            <div class="run-text"><h2 class="run-title" data-focus aria-live="polite">${T(x.t)}</h2><p class="run-sub" data-sub>${T(x.d)}</p></div>
            <div class="run-controls">
              <button class="icon-btn" type="button" data-pause aria-label="Пауза">${ICON.pause}</button>
              <span class="mini-ring" aria-hidden="true"><svg viewBox="0 0 50 50"><circle cx="25" cy="25" r="22" class="bg"/><circle cx="25" cy="25" r="22" class="fg" stroke-dasharray="${C.toFixed(1)}" stroke-dashoffset="0"/></svg><b data-left></b></span>
              <button class="icon-btn" type="button" data-next aria-label="Дальше">${ICON.next}</button>
            </div>
            <div class="sh-actions" style="padding-top:12px">${backBtn()}</div>`);
          if (x.fig) $$('.fig-flow .zone', s).forEach(z => { z.removeAttribute('tabindex'); z.removeAttribute('role'); z.classList.toggle('on', x.fig === 'all' || z.dataset.z === x.fig || (x.fig === 'arms' && z.dataset.z === 'hands')); });
          const left = $('[data-left]', s), ring = $('.mini-ring .fg', s), sub = $('[data-sub]', s), cd = $('[data-cd]', s), pb = $('[data-pause]', s);
          let t = 0, paused = false, tipK = -1, beat = 0, side = 0;
          pb.addEventListener('click', () => { paused = !paused; pauseToggle(pb, paused); });
          $('[data-next]', s).addEventListener('click', () => next(i));
          bindBack(s);
          vib(25); if (Snd.on) AudioKit.chime(523.25, { gain: .06 });
          stopT = loop(dt => {
            if (paused) return;
            t += dt;
            const rem = x.s - t;
            if (rem <= 1e-7) { if (tracked) { session.finished.add(i); movementTrace('step'); } vib([20, 60, 20]); next(i); return; }
            const txt = x.s >= 60 ? fmtTime(rem) : String(Math.ceil(rem));
            if (left.textContent !== txt) left.textContent = txt;
            if (cd && cd.textContent !== String(Math.ceil(rem))) { cd.textContent = Math.ceil(rem); cd.animate([{ transform: 'scale(1.3)', opacity: .3 }, { transform: 'none', opacity: 1 }], { duration: 500, easing: 'ease-out' }); vib(30); }
            ring.setAttribute('stroke-dashoffset', (C * t / x.s).toFixed(1));
            if (x.tips) { const k = Math.floor(t / (x.s / x.tips.length)); if (k !== tipK && k < x.tips.length) { tipK = k; if (k) setLabel(sub, x.tips[k]); } }
            if (x.metro && Snd.on) { beat += dt; if (beat >= x.metro) { beat = 0; side ^= 1; AudioKit.tap(side ? .6 : -.6); } }
          });
        },
        candle(x, i) {
          const s = screen(host, `<div class="candle" aria-hidden="true"><div class="flame"><i></i></div><div class="wax"></div></div>
            <div class="run-text"><h2 class="run-title" data-focus>${T(x.t)}</h2><p class="run-sub">${T(x.d)}</p></div>
            <div class="sh-actions"><button class="btn btn-ghost btn-wide" type="button" data-next>Дальше, когда захочется</button>${backBtn()}</div>`);
          if (Snd.on) AudioKit.chime(392, { gain: .05, dur: 3 });
          $('[data-next]', s).addEventListener('click', () => next(i)); bindBack(s);
        },
        summary(x, i) {
          const fingerprint = JSON.stringify(st);
          if (!restoringSheet && ownDraft.savedSummary !== fingerprint) {
            let saved = true;
            if (x.hook && FLOW_HOOK[x.hook]) saved = FLOW_HOOK[x.hook](st) !== false;
            if (saved && x.save) saved = jset(x.save, [{ t: Date.now(), ...st }, ...jget(x.save, [])]);
            if (!saved) {
              const retry = screen(host, '<h2 class="sh-h" data-focus>Запись не сохранена</h2><p class="sh-lead">Текущий ввод оставлен. Можно вернуться и изменить его или попробовать сохранить ещё раз.</p><div class="sh-actions"><button class="btn btn-primary btn-wide" data-retry>Попробовать снова</button>' + backBtn() + '</div>');
              $('[data-retry]', retry).addEventListener('click', () => summary(x, i)); bindBack(retry); return;
            }
            ownDraft.savedSummary = fingerprint;
          }
          setProgress(1);
          const diff = x.diff ? st[x.diff[0]] - st[x.diff[1]] : null;
          const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>${T(x.t)}</h2>
            ${x.quote ? `<div class="kind-card"><p>${T(x.quote)}</p></div>` : ''}
            ${x.render && RENDERERS[x.render] ? RENDERERS[x.render](st) : ''}
            ${x.d ? `<p class="sh-lead">${T(x.d)}</p>` : ''}
            ${diff !== null ? `<p class="res-hist">${diff > 0 ? 'Разница есть — и её сделал твой собственный разбор.' : 'Иногда разница приходит не сразу. Можно вернуться к этому позже.'}</p>` : ''}
            <div class="sh-actions">
              ${x.copy ? '<button class="btn btn-ghost btn-wide" type="button" data-copy>Скопировать текст</button>' : ''}
              ${x.help ? '<button class="btn btn-ghost btn-wide" type="button" data-help>Где получить помощь</button>' : ''}
              <button class="btn btn-primary btn-wide" type="button" data-done>Готово</button>${backBtn()}</div>`);

          const cp = $('[data-copy]', s);
          if (cp) cp.addEventListener('click', async () => { try { await navigator.clipboard.writeText(tpl(x.copy, st)); toast('Скопировано.'); } catch (e) { toast('Выдели текст и скопируй вручную.'); } });
          const h = $('[data-help]', s); if (h) h.addEventListener('click', () => closeSheet(goHelp));
          $('[data-done]', s).addEventListener('click', done);
          bindBack(s);
        }
      };
      go(0, true);
      return () => { clear(); if (amb) { amb.stop(); amb = null; } sheet.classList.remove('night'); };
    },

    jar(p, host, done) {
      const s = screen(host, `<div class="jar"><canvas></canvas><p class="jar-st" data-st aria-live="polite">Кружатся…</p></div>
        <p class="sh-lead" style="text-align:center">Поводи пальцем по аквариуму или встряхни телефон.</p>
        <div class="sh-actions">${window.DeviceMotionEvent && DeviceMotionEvent.requestPermission ? '<button class="btn btn-ghost btn-wide" type="button" data-motion>Разрешить встряхивание</button>' : ''}
          <button class="btn btn-primary btn-wide" type="button" data-done>Готово</button></div>`);
      const box = $('.jar', s), cv = $('canvas', s), ctx = cv.getContext('2d'), stEl = $('[data-st]', s);
      let W = 0, H = 0, dpr = 1, calm = 0, state = '';
      const B = Array.from({ length: 80 }, () => ({ x: Math.random(), y: Math.random(), vx: 0, vy: 0, r: 2 + Math.random() * Math.random() * 11, a: Math.random() < .22 }));
      const stir = k => B.forEach(b => { b.vx += (Math.random() - .5) * k; b.vy += (Math.random() - .5) * k - k * .2; });
      const rs = () => { const r = box.getBoundingClientRect(); dpr = Math.min(2, devicePixelRatio || 1); W = r.width; H = r.height; cv.width = W * dpr; cv.height = H * dpr; };
      rs(); const ro = new ResizeObserver(rs); ro.observe(box);
      stir(1.4);
      let last = null;
      box.addEventListener('pointermove', e => {
        const r = box.getBoundingClientRect(), x = (e.clientX - r.left) / W, y = (e.clientY - r.top) / H;
        if (last) { const dx = x - last[0], dy = y - last[1]; B.forEach(b => { const d = Math.hypot(b.x - x, b.y - y); if (d < .25) { b.vx += dx * 6; b.vy += dy * 6; } }); }
        last = [x, y];
      });
      box.addEventListener('pointerleave', () => { last = null; });
      const onMotion = e => { const a = e.accelerationIncludingGravity || e.acceleration; if (!a) return; const m = Math.hypot(a.x || 0, a.y || 0, a.z || 0); if (m > 17) stir(Math.min(2, (m - 15) / 8)); };
      addEventListener('devicemotion', onMotion);
      const mb = $('[data-motion]', s);
      if (mb) mb.addEventListener('click', async () => { try { const r = await DeviceMotionEvent.requestPermission(); mb.hidden = r === 'granted'; } catch (e) {} });
      $('[data-done]', s).addEventListener('click', done);
      const cs = getComputedStyle(root), ink = cs.getPropertyValue('--ink').trim(), ul = cs.getPropertyValue('--ultra').trim();
      const stop = loop(dt => {
        let E = 0;
        B.forEach(b => {
          b.vy += .05 * dt * (b.r / 6);
          b.vx *= Math.pow(.55, dt); b.vy *= Math.pow(.62, dt);
          b.x += b.vx * dt; b.y += b.vy * dt;
          if (b.x < .04) { b.x = .04; b.vx *= -.5; } if (b.x > .96) { b.x = .96; b.vx *= -.5; }
          if (b.y < .04) { b.y = .04; b.vy *= -.4; } if (b.y > .96 - b.r / H) { b.y = .96 - b.r / H; b.vy = 0; b.vx *= .8; }
          E += Math.abs(b.vx) + Math.abs(b.vy);
        });
        const nst = E > 3 ? 'Кружатся…' : E > .6 ? 'Оседают…' : 'Улеглось';
        calm = nst === 'Улеглось' ? calm + dt : 0;
        if (nst !== state && (nst !== 'Улеглось' || calm > 1.5)) { state = nst; setLabel(stEl, nst); if (nst === 'Улеглось') vib(20); }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0); ctx.clearRect(0, 0, W, H);
        B.forEach(b => {
          ctx.beginPath(); ctx.arc(b.x * W, b.y * H, b.r, 0, 6.283);
          if (b.a) { ctx.fillStyle = ul; ctx.globalAlpha = .85; ctx.fill(); }
          else { ctx.strokeStyle = ink; ctx.globalAlpha = .7; ctx.lineWidth = 1.3; ctx.stroke(); }
        });
        ctx.globalAlpha = 1;
      });
      return () => { stop(); ro.disconnect(); removeEventListener('devicemotion', onMotion); };
    },

    cocoon(p, host, done) {
      let src = null, gain = null, stop = null;
      let kind = 'pink', mins = 20;
      const checked = new Set();
      const kill = () => { if (stop) { stop(); stop = null; } try { if (src) src.forEach(n => n.stop && n.stop()); } catch (e) {} src = null; };
      const check = () => {
        practiceCheckpoint('cocoon:check', () => check());
        const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>Сначала убавь лишнее</h2>
          <div class="needs" style="margin-top:18px"><ul>${['Приглуши свет или задёрни шторы', 'Выключи звук уведомлений', 'Укутайся или сделай телу тепло и удобно', 'Надень наушники, если они есть'].map((x, i) => `<li><button class="need" type="button" aria-pressed="${checked.has(i)}"><span class="need-box" aria-hidden="true"></span><span>${x}</span></button></li>`).join('')}</ul></div>
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next>Дальше — к шуму</button></div>`);
        $$('.need', s).forEach((b, i) => b.addEventListener('click', () => { if (checked.has(i)) checked.delete(i); else checked.add(i); b.setAttribute('aria-pressed', String(checked.has(i))); }));
        $('[data-next]', s).addEventListener('click', play);
      };
      const makeNoise = (ctx, kind) => {
        const len = ctx.sampleRate * 4, buf = ctx.createBuffer(1, len, ctx.sampleRate), d = buf.getChannelData(0);
        let b0 = 0, b1 = 0, b2 = 0, last = 0;
        for (let i = 0; i < len; i++) {
          const w = Math.random() * 2 - 1;
          if (kind === 'white') d[i] = w * .35;
          else if (kind === 'brown') { last = (last + .02 * w) / 1.02; d[i] = last * 3.2; }
          else { b0 = .99765 * b0 + w * .099; b1 = .963 * b1 + w * .2965; b2 = .57 * b2 + w * 1.0527; d[i] = (b0 + b1 + b2 + w * .1848) * .11; }
        }
        const n = ctx.createBufferSource(); n.buffer = buf; n.loop = true;
        let out = n;
        if (kind === 'rain') { const hp = ctx.createBiquadFilter(); hp.type = 'highpass'; hp.frequency.value = 700; const lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 7000; n.connect(hp); hp.connect(lp); out = lp; }
        return { n, out };
      };
      const play = () => {
        practiceCheckpoint('cocoon:play', () => play());
        let on = false, t = 0;
        const s = screen(host, `<div class="flow-orb glow cocoon-orb" aria-hidden="true"><i></i><b></b></div>
          <h2 class="sh-h sh-h-sm" data-focus style="text-align:center">Ровный шум</h2>
          <p class="pop-label" style="margin-top:16px">Какой</p>
          <div class="seg" data-k>${[['white', 'Белый'], ['pink', 'Розовый'], ['brown', 'Коричневый'], ['rain', 'Дождь']].map(([k, n]) => `<button type="button" data-v="${k}" aria-pressed="${k === kind}">${n}</button>`).join('')}</div>
          <p class="pop-label" style="margin-top:16px">Сколько</p>
          <div class="seg" data-m>${[10, 20, 30].map(m => `<button type="button" data-v="${m}" aria-pressed="${m === mins}">${m} минут</button>`).join('')}</div>
          <p class="bp-left" data-left style="text-align:center"></p>
          <div class="run-controls"><button class="icon-btn primary" type="button" data-play aria-label="Включить">${ICON.play}</button></div>
          <div class="sh-actions"><button class="btn btn-ghost btn-wide" type="button" data-done>Завершить</button></div>`);
        practiceStepBack = () => { kill(); Snd.listener = null; check(); };
        const left = $('[data-left]', s), pb = $('[data-play]', s);
        const start = () => {
          const ctx = AudioKit.ensure(); if (!ctx) { toast('Звук недоступен в этом браузере.'); return; }
          kill();
          const { n, out } = makeNoise(ctx, kind === 'rain' ? 'pink' : kind);
          if (kind === 'rain') { const r = makeNoise(ctx, 'rain'); gain = ctx.createGain(); gain.gain.value = 0; r.out.connect(gain); r.n.start(); src = [r.n]; }
          else { gain = ctx.createGain(); gain.gain.value = 0; out.connect(gain); n.start(); src = [n]; }
          gain.connect(ctx.destination);
          gain.gain.linearRampToValueAtTime(.5, ctx.currentTime + 3);
          on = true; t = 0; pb.innerHTML = ICON.pause; pb.setAttribute('aria-label', 'Выключить');
          Snd.set(true);
          stop = loop(dt => {
            t += dt; const rem = mins * 60 - t;
            left.textContent = 'Затихнет через ' + fmtTime(rem);
            if (rem < 60 && gain) gain.gain.value = .5 * Math.max(0, rem / 60);
            if (rem <= 0) { kill(); on = false; done(); }
          });
        };
        const off = () => { kill(); on = false; pb.innerHTML = ICON.play; pb.setAttribute('aria-label', 'Включить'); left.textContent = ''; Snd.set(false); };
        Snd.listener = enabled => { if (enabled && !on) start(); else if (!enabled && on) off(); };
        pb.addEventListener('click', () => (on ? off() : start()));
        $$('[data-k] [data-v]', s).forEach(b => b.addEventListener('click', () => { kind = b.dataset.v; $$('[data-k] [data-v]', s).forEach(x => x.setAttribute('aria-pressed', String(x === b))); if (on) start(); }));
        $$('[data-m] [data-v]', s).forEach(b => b.addEventListener('click', () => { mins = +b.dataset.v; $$('[data-m] [data-v]', s).forEach(x => x.setAttribute('aria-pressed', String(x === b))); if (on) start(); }));
        $('[data-done]', s).addEventListener('click', () => { kill(); done(); });
      };
      check();
      return kill;
    },

    leaves(p, host, done) {
      let n = 0;
      const s = screen(host, `<div class="river" aria-hidden="true"><svg viewBox="0 0 400 200" preserveAspectRatio="none">
          ${[40, 80, 120, 160].map((y, k) => `<path class="rw rw${k % 2}" d="M-400 ${y}c50-10 100 10 150 0s100-10 150 0 100 10 150 0 100-10 150 0 100 10 150 0 100-10 150 0"/>`).join('')}</svg><div class="leaves" data-l></div></div>
        <p class="sh-lead" style="text-align:center" data-cnt>Появилась мысль — положи её на лист.</p>
        <label class="sr-only" for="leafTxt">Мысль</label>
        <div class="own-row" style="margin-top:12px"><input class="field field-line" id="leafTxt" type="text" autocomplete="off" placeholder="Мысль… или просто «ещё мысль»"><button class="btn btn-primary" type="button" data-put>Отпустить</button></div>
        <p class="privacy">Слова не сохраняются — они уплывают вместе с листом.</p>
        <div class="sh-actions"><button class="btn btn-ghost btn-wide" type="button" data-more>Ещё мысль — без слов</button><button class="btn btn-ghost btn-wide" type="button" data-done>Готово</button></div>`);
      const L = $('[data-l]', s), f = $('#leafTxt', s), cnt = $('[data-cnt]', s);
      const put = txt => {
        const el = document.createElement('div');
        el.className = 'leaf';
        el.innerHTML = `<svg viewBox="0 0 120 60" aria-hidden="true"><path d="M6 32C30 4 86 2 114 30 86 58 30 58 6 32z"/><path d="M10 31c34 0 70-1 102-1" class="vein"/></svg>${txt ? `<span>${esc(txt)}</span>` : ''}`;
        el.style.top = (20 + Math.random() * 45) + '%';
        L.appendChild(el);
        const dur = 9000 + Math.random() * 3000, amp = 6 + Math.random() * 8;
        el.animate([{ transform: `translateX(-40%) translateY(0) rotate(-6deg)` }, { transform: `translateX(45vw) translateY(${amp}px) rotate(4deg)`, offset: .45 }, { transform: `translateX(110vw) translateY(-${amp}px) rotate(-3deg)` }], { duration: dur, easing: 'linear' }).onfinish = () => el.remove();
        n++; setLabel(cnt, `Отпущено мыслей: ${n}. Можно ещё — или просто смотреть на реку.`);
        vib(12); if (Snd.on) AudioKit.chime(392 + Math.random() * 120, { gain: .04, dur: 2 });
      };
      $('[data-put]', s).addEventListener('click', () => { put(f.value.trim()); f.value = ''; f.focus(); });
      f.addEventListener('keydown', e => { if (e.key === 'Enter') { put(f.value.trim()); f.value = ''; } });
      $('[data-more]', s).addEventListener('click', () => put(''));
      $('[data-done]', s).addEventListener('click', done);
      return () => {};
    },

    shuffle(p, host, done) {
      const WORDS = 'яблоко лодка лампа облако ключ свеча кот ёлка мост зонт чашка перо луна камень поезд шарф окно птица пирог гитара парус ромашка кресло компас маяк снег арбуз тетрадь колокол жёлудь фонарь олень варежка мельница лист кувшин улитка часы вишня холм корзина дельфин пуговица костёр ракушка карандаш глобус сова корабль берёза подушка чайник мёд радуга ёж лестница бабочка гриб платок рыба остров шишка скамейка корона орех барабан плед мяч кит веер слон подсолнух туча санки кактус баржа бусы лиса сундук якорь гнездо палатка ваза ананас носок коньки роза черепаха дверь самовар'.split(' ');
      const DUR = 600, EACH = 11;
      sheet.classList.add('night');
      const s = screen(host, `<div class="shuf"><p class="shuf-w" data-w aria-live="off"></p><p class="shuf-hint" data-h>Представь предмет — просто картинку, без истории.</p></div>
        <div class="run-controls"><button class="icon-btn" type="button" data-pause aria-label="Пауза">${ICON.pause}</button><button class="btn btn-ghost" type="button" data-done>Завершить</button></div>`);
      const w = $('[data-w]', s), h = $('[data-h]', s), pb = $('[data-pause]', s);
      let t = 0, k = -1, paused = false;
      const bag = WORDS.slice().sort(() => Math.random() - .5);
      pb.addEventListener('click', () => { paused = !paused; pauseToggle(pb, paused); });
      $('[data-done]', s).addEventListener('click', done);
      const stop = loop(dt => {
        if (paused) return;
        t += dt;
        if (t >= DUR) { done(); return; }
        const nk = Math.floor(t / EACH);
        if (nk !== k) {
          k = nk; w.textContent = bag[k % bag.length];
          w.animate([{ opacity: 0, filter: 'blur(8px)' }, { opacity: 1, filter: 'blur(0)', offset: .25 }, { opacity: 1, offset: .75 }, { opacity: 0, filter: 'blur(6px)' }], { duration: EACH * 1000, easing: 'ease-in-out' });
          if (k === 3) h.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 3000, fill: 'forwards' });
        }
        s.style.setProperty('--fade', (1 - .65 * t / DUR).toFixed(3));
      });
      return () => { stop(); sheet.classList.remove('night'); };
    },

    circle(p, host, done) {
      let items = [], zone = {}, timer = null;
      const Z = [['in', 'Влияю'], ['part', 'Влияю частично'], ['out', 'Не влияю']];
      const write = () => {
        practiceCheckpoint('circle:write', () => write());
        clearTimeout(timer);
        const s = screen(host, `<h2 class="sh-h sh-h-sm" data-focus>О чём беспокоишься?</h2>
          <p class="sh-lead">Всё, что приходит в голову, — по заботе на строку.</p>
          <label class="sr-only" for="cf">Заботы</label><textarea class="field" id="cf" rows="7" placeholder="Здоровье мамы&#10;Дедлайн в пятницу&#10;Цены растут"></textarea>
          <p class="privacy">Текст остаётся только на этом устройстве.</p>
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-next disabled>Разложить по кругам</button></div>`);
        const f = $('#cf', s), nx = $('[data-next]', s);
        f.value = items.join('\n');
        const upd = () => { nx.disabled = !f.value.trim(); }; f.addEventListener('input', upd); upd();
        nx.addEventListener('click', () => { items = f.value.split('\n').map(x => x.trim()).filter(Boolean); zone = {}; sort(0); });
      };
      const rings = () => `<svg class="cinf" viewBox="0 0 300 300" aria-hidden="true">
        <circle cx="150" cy="150" r="140" class="ci-out"/><circle cx="150" cy="150" r="92" class="ci-part"/><circle cx="150" cy="150" r="46" class="ci-in"/>
        ${items.map((t, k) => { const z = zone[k]; if (!z) return ''; const r = z === 'in' ? 22 : z === 'part' ? 70 : 118; const a = k * 2.4; return `<circle class="ci-dot ${z}" cx="${(150 + r * Math.cos(a)).toFixed(1)}" cy="${(150 + r * Math.sin(a)).toFixed(1)}" r="7"/>`; }).join('')}
        <text x="150" y="154" class="ci-t in">влияю</text><text x="150" y="72" class="ci-t">частично</text><text x="150" y="26" class="ci-t">не влияю</text></svg>`;
      const sort = k => {
        clearTimeout(timer);
        setProgress(k / items.length);
        if (k >= items.length) { result(); return; }
        practiceCheckpoint('circle:sort' + ':' + k, () => sort(k));
        const s = screen(host, `${rings()}<p class="q-period"><span>Забота ${k + 1} из ${items.length}</span></p>
          <h2 class="q-text" style="min-height:0" data-focus>${esc(items[k])}</h2>
          <div class="opts">${Z.map(([z, n]) => `<button class="opt" type="button" data-z="${z}">${n}</button>`).join('')}</div>
          <div class="q-nav"><button class="link-btn" type="button" data-back>${k ? 'Назад' : 'Изменить список'}</button></div>`);
        $$('[data-z]', s).forEach(b => b.addEventListener('click', () => { b.classList.add('sel'); zone[k] = b.dataset.z; vib(10); clearTimeout(timer); timer = setTimeout(() => sort(k + 1), 260); }));
        $('[data-back]', s).addEventListener('click', () => (k ? sort(k - 1) : write()));
      };
      const result = () => {
        practiceCheckpoint('circle:result', () => result());
        const g = z => items.filter((_, k) => zone[k] === z);
        const mine = [...g('in'), ...g('part')], out = g('out');
        const s = screen(host, `${rings()}
          <h2 class="sh-h sh-h-sm" data-focus>Моё</h2>
          ${mine.length ? `<ul class="tlist">${mine.map(x => `<li>${esc(x)}</li>`).join('')}</ul><p class="sh-lead">Сюда стоит вкладывать силы. Выбери одно и подумай о маленьком шаге.</p>` : '<p class="sh-lead">Похоже, почти всё сейчас вне твоих рук. Тогда лучшее, что можно сделать, — позаботиться о себе, пока это так.</p>'}
          ${out.length ? `<h3 class="mini-h">Не зависит от меня</h3><ul class="tlist" data-out>${out.map(x => `<li>${esc(x)}</li>`).join('')}</ul>
            <p class="sh-lead" data-out-t>На это уходят силы, но изменить это нельзя. Можно разрешить себе отпустить — хотя бы на сегодня.</p>
            <button class="btn btn-ink" type="button" data-rel style="margin-top:12px">Отпустить</button>` : ''}
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-done>Готово</button></div>`);
        practiceStepBack = () => { clearTimeout(timer); sort(items.length - 1); };
        const rel = $('[data-rel]', s);
        if (rel) rel.addEventListener('click', () => {
          rel.disabled = true;
          $$('[data-out] li', s).forEach((li, k) => li.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateY(-18px)', filter: 'blur(8px)' }], { duration: 1000, delay: k * 150, fill: 'forwards' }));
          timer = setTimeout(() => { $('[data-out]', s).hidden = true; rel.hidden = true; setLabel($('[data-out-t]', s), 'Отпущено. Если снова начнёт тянуть — можно вернуться сюда.'); }, 1000 + out.length * 150);
        });
        $('[data-done]', s).addEventListener('click', done);
      };
      write();
      return () => clearTimeout(timer);
    },

    focus(p, host, done) {
      let work = 25, rest = 5, stop = null, task = '';
      const plant = () => `<svg class="plant" viewBox="0 0 120 170" aria-hidden="true">
        <path class="pot" d="M34 132h52l-6 32H40z"/><path class="pot" d="M30 126h60v8H30z"/>
        <path class="stem" d="M60 126C60 100 56 80 60 30" pathLength="1"/>
        <path class="lf lf1" d="M59 110c-14 0-22-8-24-16 14-2 22 6 24 16z"/><path class="lf lf2" d="M60 92c12-2 22-10 22-20-12 0-20 8-22 20z"/>
        <path class="lf lf3" d="M59 70c-12 0-20-8-20-18 12 0 18 8 20 18z"/><path class="lf lf4" d="M60 54c10-2 16-8 18-16-10 0-16 6-18 16z"/>
        <g class="bloom"><circle cx="60" cy="26" r="7"/>${[0, 72, 144, 216, 288].map(a => `<ellipse cx="60" cy="14" rx="5" ry="9" transform="rotate(${a} 60 26)"/>`).join('')}<circle class="core" cx="60" cy="26" r="5"/></g></svg>`;
      const setup = () => {
        practiceCheckpoint('focus:setup', () => setup());
        if (stop) { stop(); stop = null; }
        const grown = jget('vdoh-plants', 0);
        const s = screen(host, `<div class="plant-wrap">${plant()}</div>
          <h2 class="sh-h sh-h-sm" data-focus style="text-align:center">Одна задача, один отрезок</h2>
          <label class="mini-h" for="fTask">Над чем работаешь? Необязательно</label><input class="field field-line" id="fTask" type="text" autocomplete="off">
          <p class="pop-label" style="margin-top:16px">Длина сессии</p>
          <div class="seg">${[[25, 5], [15, 3], [45, 10]].map(([w, r]) => `<button type="button" data-w="${w}" data-r="${r}" aria-pressed="${w === work}">${w} + ${r} мин</button>`).join('')}</div>
          ${grown ? `<p class="sh-note">Выращено растений: ${grown}.</p>` : ''}
          <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-go>Начать</button></div>`);
        $$('[data-w]', s).forEach(b => b.addEventListener('click', () => { work = +b.dataset.w; rest = +b.dataset.r; $$('[data-w]', s).forEach(x => x.setAttribute('aria-pressed', String(x === b))); }));
        const field = $('#fTask', s); field.value = task;
        field.addEventListener('input', () => { task = field.value; });
        $('[data-go]', s).addEventListener('click', () => run(task.trim()));
      };
      const run = task => {
        practiceCheckpoint('focus:run', () => run(task));
        let t = 0, phase = 'work', paused = false;
        const s = screen(host, `<div class="plant-wrap grow" style="--g:0">${plant()}</div>
          <p class="focus-time" data-time>${work}:00</p>
          <div class="run-text"><h2 class="run-title" data-focus aria-live="polite">${esc(task || 'Работаем')}</h2><p class="run-sub" data-sub>Растение растёт, пока идёт сессия.</p></div>
          <div class="run-controls"><button class="icon-btn primary" type="button" data-pause aria-label="Пауза">${ICON.pause}</button><button class="btn btn-ghost" type="button" data-end>Закончить</button></div>`);
        practiceStepBack = setup;
        const pw = $('.plant-wrap', s), tm = $('[data-time]', s), ti = $('.run-title', s), sub = $('[data-sub]', s), pb = $('[data-pause]', s);
        pb.addEventListener('click', () => { paused = !paused; pauseToggle(pb, paused); });
        $('[data-end]', s).addEventListener('click', done);
        if (Snd.on) AudioKit.chime(523.25, { gain: .07 });
        stop = loop(dt => {
          if (paused) return;
          t += dt;
          const D = (phase === 'work' ? work : rest) * 60;
          if (phase === 'work') { pw.style.setProperty('--g', clamp01(t / D).toFixed(4)); setProgress(t / D); }
          tm.textContent = fmtTime(D - t);
          if (t >= D) {
            if (phase === 'work') {
              phase = 'rest'; t = 0; pw.classList.add('done'); jset('vdoh-plants', jget('vdoh-plants', 0) + 1);
              setLabel(ti, 'Отдых'); setLabel(sub, 'Встань, подвигайся, посмотри вдаль. Растение выросло.');
              vib([30, 80, 30]); if (Snd.on) [523.25, 659.25, 783.99].forEach((f, k) => AudioKit.chime(f, { delay: k * .2, gain: .08 }));
            } else { done(); }
          }
        });
      };
      setup();
      return () => { if (stop) stop(); };
    },

    draw(p, host, done) {
      const COLORS = [['--ink', 'Графит'], ['--ultra', 'Ультрамарин'], ['#8C9BFF', 'Светло-синий'], ['#B7B0A4', 'Серый'], ['erase', 'Ластик']];
      const s = screen(host, `<div class="draw-box"><canvas></canvas></div>
        <div class="draw-bar">
          <div class="draw-colors">${COLORS.map(([c, n], k) => `<button type="button" class="dc${c === 'erase' ? ' er' : ''}" data-c="${c}" aria-label="${n}" aria-pressed="${k === 0}" style="--c:${c.startsWith('--') ? `var(${c})` : c}"></button>`).join('')}</div>
          <div class="seg">${[3, 9, 22].map((w, k) => `<button type="button" data-w="${w}" aria-pressed="${k === 1}" aria-label="Толщина ${w}"><i style="width:${Math.min(18, w)}px;height:${Math.min(18, w)}px"></i></button>`).join('')}</div>
        </div>
        <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-save>Сохранить на устройстве</button>
          <button class="btn btn-ghost btn-wide" type="button" data-clear>Очистить</button><button class="link-btn" type="button" data-done>Готово</button></div>`);
      const box = $('.draw-box', s), cv = $('canvas', s), ctx = cv.getContext('2d');
      let color = '--ink', width = 9, drawing = false, pts = [], dpr = 1, W = 0;
      const col = c => c === 'erase' ? '#FFFDF9' : c.startsWith('--') ? getComputedStyle(root).getPropertyValue(c).trim() : c;
      const fit = () => {
        const r = box.getBoundingClientRect(); dpr = Math.min(2, devicePixelRatio || 1);
        const old = W ? cv.toDataURL() : null;
        W = r.width; cv.width = W * dpr; cv.height = W * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.fillStyle = '#FFFDF9'; ctx.fillRect(0, 0, W, W);
        if (old) { const im = new Image(); im.onload = () => ctx.drawImage(im, 0, 0, W, W); im.src = old; }
      };
      fit();
      const pos = e => { const r = cv.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
      cv.addEventListener('pointerdown', e => { drawing = true; pts = [pos(e)]; cv.setPointerCapture(e.pointerId); ctx.beginPath(); ctx.arc(pts[0][0], pts[0][1], width / 2, 0, 6.283); ctx.fillStyle = col(color); ctx.fill(); });
      cv.addEventListener('pointermove', e => {
        if (!drawing) return;
        pts.push(pos(e));
        if (pts.length < 3) return;
        const [a, b, c] = pts.slice(-3);
        ctx.strokeStyle = col(color); ctx.lineWidth = width * (e.pressure && e.pointerType === 'pen' ? .5 + e.pressure : 1); ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath(); ctx.moveTo((a[0] + b[0]) / 2, (a[1] + b[1]) / 2); ctx.quadraticCurveTo(b[0], b[1], (b[0] + c[0]) / 2, (b[1] + c[1]) / 2); ctx.stroke();
      });
      const end = () => { drawing = false; };
      cv.addEventListener('pointerup', end); cv.addEventListener('pointercancel', end);
      $$('[data-c]', s).forEach(b => b.addEventListener('click', () => { color = b.dataset.c; $$('[data-c]', s).forEach(x => x.setAttribute('aria-pressed', String(x === b))); }));
      $$('[data-w]', s).forEach(b => b.addEventListener('click', () => { width = +b.dataset.w; $$('[data-w]', s).forEach(x => x.setAttribute('aria-pressed', String(x === b))); }));
      $('[data-clear]', s).addEventListener('click', () => { ctx.fillStyle = '#FFFDF9'; ctx.fillRect(0, 0, W, W); });
      $('[data-save]', s).addEventListener('click', e => {
        const c2 = document.createElement('canvas'); c2.width = c2.height = 420; c2.getContext('2d').drawImage(cv, 0, 0, 420, 420);
        const button = e.currentTarget;
        const commit = () => {
          const existing = jget('vdoh-drawings', []);
          if (existing.length >= 8) {
            openPop('Выбери рисунок для удаления', '<p class="sh-note">Текущий рисунок остаётся на холсте. Удали один прежний рисунок, чтобы сохранить новый.</p><div class="mine-gallery">' + existing.map((x,i) => '<button type="button" data-drawing-remove="' + i + '">' + mineDrawing(x) + '<small>' + mineDate(x.t) + '</small></button>').join('') + '</div>', box => {
              $$('[data-drawing-remove]', box).forEach(b => b.addEventListener('click', () => {
                if (!confirm('Удалить выбранный рисунок и сохранить текущий?')) return;
                const current = jget('vdoh-drawings', []); current.splice(+b.dataset.drawingRemove, 1);
                if (!mineSave('vdoh-drawings', [{ t: Date.now(), img: c2.toDataURL('image/jpeg', .72) }, ...current])) return;
                closePop(); button.textContent = 'Сохранено'; button.disabled = true; toast('Рисунок сохранён.');
              }));
            }); return;
          }
          if (!mineSave('vdoh-drawings', [{ t: Date.now(), img: c2.toDataURL('image/jpeg', .72) }, ...existing])) return;
          button.textContent = 'Сохранено'; button.disabled = true; toast('Рисунок сохранён.');
        };
        commit();
      });
      $('[data-done]', s).addEventListener('click', done);
      return () => {};
    }
  });

  Object.assign(INTRO_EXTRA, {
    worry_(p) {
      const l = jget('vdoh-worries', []);
      if (!l.length) return null;
      const now = Date.now();
      return { html: `<div class="saved"><h3 class="mini-h">Коробка тревог</h3><ul class="saved-list">${l.map((x, i) => `<li><p class="saved-quote">${esc(x.text)}</p>
          ${x.at <= now ? `<p class="saved-date">Время пришло. Всё ещё важно?</p><div class="deferred-acts"><button class="btn btn-ghost" type="button" data-wk="${i}">Разобрать</button><button class="btn btn-ghost" type="button" data-wd="${i}">Уже не тревожит</button></div>`
            : `<p class="saved-date">Откроется ${new Date(x.at).toLocaleString('ru-RU', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' })}</p>`}</li>`).join('')}</ul></div>`,
        bind(s, redraw) {
          $$('[data-wd]', s).forEach(b => b.addEventListener('click', () => { const l2 = jget('vdoh-worries', []); l2.splice(+b.dataset.wd, 1); jset('vdoh-worries', l2); toast('Отпущено. Многие тревоги к назначенному времени теряют остроту.'); redraw(); }));
          $$('[data-wk]', s).forEach(b => b.addEventListener('click', () => { const l2 = jget('vdoh-worries', []); l2.splice(+b.dataset.wk, 1); jset('vdoh-worries', l2); openPractice('thought'); }));
        } };
    },
    purchase_(p) { return INTRO_EXTRA.wave(p); },
    good3_() {
      const l = jget('vdoh-good', []);
      if (!l.length) return null;
      return { html: `<div class="saved"><h3 class="mini-h">Лента хорошего</h3><ul class="saved-list">${l.slice(0, 7).map(x => `<li><p class="saved-date">${fmtDate(x.t)}</p><p>${esc(x.items.join(' · '))}</p></li>`).join('')}</ul><p class="privacy">Хранится только на этом устройстве.</p></div>`, bind() {} };
    },
    support_() {
      const m = jget('vdoh-support', null);
      if (!m) return null;
      return { html: `<div class="saved"><h3 class="mini-h">Твоя карта опоры, ${fmtDate(m.t)}</h3>${supportMapHTML(m)}</div>`, bind() {} };
    },
    pleasant_() {
      const m = jget('vdoh-plan', null);
      if (!m || !m.items.length) return null;
      return { html: `<div class="saved needs" style="margin-top:18px"><h3>План от ${fmtDate(m.t)}</h3><ul>${m.items.map((x, i) => `<li><button class="need" type="button" data-pi="${i}" aria-pressed="${x.done}"><span class="need-box" aria-hidden="true"></span><span>${esc(x.t)}</span></button></li>`).join('')}</ul></div>`,
        bind(s) { $$('[data-pi]', s).forEach(b => b.addEventListener('click', () => { const m2 = jget('vdoh-plan', null); const it = m2.items[+b.dataset.pi]; it.done = !it.done; jset('vdoh-plan', m2); b.setAttribute('aria-pressed', String(it.done)); if (it.done) { vib(15); toast(m2.items.every(x => x.done) ? 'Весь план сделан! Заметь, как изменилось настроение.' : 'Отмечено. Это считается.'); } })); } };
    },
    focus_() { const n = jget('vdoh-plants', 0); return n ? { html: `<p class="fund">Выращено растений: <b>${n}</b></p>`, bind() {} } : null; },
    draw_() {
      const l = jget('vdoh-drawings', []);
      if (!l.length) return null;
      return { html: `<div class="saved"><h3 class="mini-h">Галерея</h3><div class="gallery">${l.map((x, i) => `<figure><img src="${x.img}" alt="Рисунок от ${fmtDate(x.t)}"><figcaption>${fmtDate(x.t)} <button class="link-btn" type="button" data-gd="${i}">Удалить</button></figcaption></figure>`).join('')}</div><p class="privacy">Хранится только на этом устройстве.</p></div>`,
        bind(s, redraw) { $$('[data-gd]', s).forEach(b => b.addEventListener('click', () => { const l2 = jget('vdoh-drawings', []); l2.splice(+b.dataset.gd, 1); jset('vdoh-drawings', l2); redraw(); })); } };
    }
  });

  setTimeout(() => {
    const due = jget('vdoh-worries', []).filter(x => x.at <= Date.now());
    if (due.length && !ui.sheetOpen) toast(`Пришло время вернуться к ${due.length === 1 ? 'отложенной тревоге' : 'отложенным тревогам'}.`, { label: 'Открыть', run: () => openPractice('worry') });
  }, 2500);

  const KIND_NAME = Object.fromEntries(DO.map(d => [d[0], d[1]]));
  const glyphSVG = (inner, vb = '0 0 56 56', cls = 'glyph') => `<svg class="${cls}" viewBox="${vb}" aria-hidden="true">${inner}</svg>`;
  const practiceURL = p => `/p/${p.slug}/`;

  async function shareLink(url, text) {
    const data = { title: 'Вдох', text, url };
    if (navigator.share) { try { await navigator.share(data); } catch (e) {} return; }
    try { await navigator.clipboard.writeText(url); toast('Ссылка скопирована. Её можно вставить в любой мессенджер.'); }
    catch (e) { toast('Скопируй ссылку из адресной строки: ' + url); }
  }
  const siteBase = () => location.origin + '/';

  function openPractice(id, opts = {}) {
    const p = byId[id];
    if (!p) return;
    const returnEntry = opts.back ? history.state?.vdohEntry : null;
    if (returnEntry && sheetViews.has(returnEntry)) sheetViews.get(returnEntry).restore = opts.back;
    openSheet(p.title, host => {
      let stopRun = null;
      const setRun = fn => { if (stopRun) { const f = stopRun; stopRun = null; f(); } stopRun = fn || null; };
      const backBtn = opts.back ? `<button class="btn btn-ghost btn-wide" type="button" data-back>${esc(opts.backLabel || 'Вернуться к результату')}</button>` : '';
      const bindBack = s => { const b = $('[data-back]', s); if (b) b.addEventListener('click', () => { setRun(null); if (returnEntry && sheetViews.has(returnEntry)) history.go(-(history.state.vdohDepth - sheetViews.get(returnEntry).depth)); else opts.back(); }); };
      const intro = () => {
        practiceCheckpoint('intro', intro);
        if (sheetBack) sheetBack.hidden = true;
        setRun(null);
        Snd.listener = null;
        sheetSound.hidden = p.type === 'breath';
        const ex = INTRO_EXTRA[p.id + '_'] || INTRO_EXTRA[p.type];
        const extra = ex ? safe(() => ex(p), { html: BROKEN, bind() {} }) : null;
        const s = screen(host, `
          <div class="cover" aria-hidden="true"><span class="cover-kind">${esc(KIND_NAME[p.kind] || '')}</span>${glyphSVG(GLYPH[p.id] || GLYPH.exhale)}</div>
          <div class="cover-card">
            <h2 class="sh-h" data-focus>${esc(p.title)}</h2>
            <p class="sh-lead">${esc(p.desc)}</p>
            <div class="p-facts"><span class="tag">${practiceDuration(p)}</span>${p.quiet ? '<span class="tag">можно незаметно</span>' : '<span class="tag">лучше без свидетелей</span>'}</div>
            ${p.id === 'move10' ? `<div class="charge-settings">
              <fieldset><legend>Визуализация</legend><p class="charge-settings-note">Кто будет показывать движения</p>
                <div class="charge-choices charge-visual-choices">${[['girl', 'Человек'], ['cat', 'Кот'], ['both', 'Человек и кот']].map(([v, label]) => `<button type="button" data-charge-visual="${v}" aria-pressed="${chargeVisual() === v}">${label}</button>`).join('')}</div>
                <p class="charge-settings-note">Кот подойдёт, если движения уже знакомы</p>
              </fieldset>
              <fieldset><legend>Звук</legend><div class="charge-choices">${[['1', 'Со звуком'], ['0', 'Без звука']].map(([v, label]) => `<button type="button" data-charge-sound="${v}" aria-pressed="${Snd.on === (v === '1')}">${label}</button>`).join('')}</div></fieldset>
            </div>` : ''}
            <div class="cover-go practice-start">
              <button class="btn btn-primary btn-wide" type="button" data-go>Начать</button>
              <button class="icon-btn" type="button" data-intro-fav aria-pressed="${Fav.has(p.id)}" aria-label="${Fav.has(p.id) ? 'Убрать из избранного' : 'Добавить в избранное'}">${HEART}</button>
              <button class="icon-btn" type="button" data-share aria-label="Поделиться практикой">${ICON.share}</button>
            </div>
            <ul class="howto">${p.how.map(x => `<li>${esc(x)}</li>`).join('')}</ul>
            ${p.why ? `<details class="why"><summary>Как и почему это работает</summary><p>${esc(p.why)}</p></details>` : ''}
            ${extra ? extra.html : ''}
            <div class="p-actions">
              <button class="link-btn" type="button" data-hide>${Hidden.has(p.id) ? 'Вернуть в подборки' : 'Не моё — не показывать в подборках'}</button>
            </div>
            ${backBtn ? `<div class="sh-actions">${backBtn}</div>` : ''}
          </div>`);
        if (p.id === 'move10') {
          const syncSound = () => { $$('[data-charge-sound]', s).forEach(b => b.setAttribute('aria-pressed', String(Snd.on === (b.dataset.chargeSound === '1')))); syncSheetSound(); };
          Snd.listener = syncSound;
          $$('[data-charge-visual]', s).forEach(b => b.addEventListener('click', () => {
            store.set('vdoh-charge-visual', b.dataset.chargeVisual);
            $$('[data-charge-visual]', s).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
          }));
          $$('[data-charge-sound]', s).forEach(b => b.addEventListener('click', () => Snd.set(b.dataset.chargeSound === '1')));
        }
        $('[data-go]', s).addEventListener('click', () => { if (Snd.on) AudioKit.ensure(); run(); });
        $('[data-intro-fav]', s).addEventListener('click', () => Fav.toggle(p.id));
        $('[data-share]', s).addEventListener('click', () => shareLink(`${siteBase()}p/${p.slug}/`, `${p.title} — практика на «Вдохе».`));
        $('[data-hide]', s).addEventListener('click', e => {
          const was = Hidden.has(p.id);
          Hidden.toggle(p.id);
          e.currentTarget.textContent = was ? 'Не моё — не показывать в подборках' : 'Вернуть в подборки';
          toast(was ? 'Практика снова в подборках.' : 'Больше не покажем её в подборках. Вернуть можно внизу раздела «Практики».',
            was ? null : { label: 'Отменить', run: () => { Hidden.toggle(p.id); intro(); } });
        });
        if (extra) safe(() => extra.bind(s, intro));
        bindBack(s);
      };
      const done = () => {
        if (p.id === 'thought' && worrySeed) { const list = jget('vdoh-worries', []); const index = list.findIndex(x => JSON.stringify(x) === worrySeed.record); if (index >= 0) { list.splice(index, 1); if (!mineSave('vdoh-worries', list)) return; } worrySeed = null; }
        practiceCheckpoint('done', done);
        setRun(null);
        Snd.listener = null;
        setProgress(1);
        if (Snd.on) [392, 523.25, 659.25].forEach((f, k) => AudioKit.chime(f, { delay: k * .22, gain: .09 }));
        const s = screen(host, `
          <div class="cover${p.id === 'move10' ? ' movement-finish' : ''}" aria-hidden="true">${p.id === 'move10' ? `<img src="/img/movement-charge/cat-finish-0.png?v=${assetVersion()}" width="720" height="720" alt="">` : `<span class="cover-kind">готово</span>${glyphSVG(GLYPH[p.id] || GLYPH.exhale)}`}</div>
          <div class="cover-card">
            <h2 class="sh-h" data-focus>Готово</h2>
            <p class="sh-lead">${esc(p.outro || 'Заметь, что изменилось — в теле, в дыхании, в мыслях. Даже небольшая разница считается.')}</p>
            ${p.id === 'stretch' || p.id === 'move10' ? `<div class="movement-counts"><b>${p.id === 'stretch' ? 'Растяжка' : 'Зарядка'}: ${MovementSessions.count(p.id === 'stretch' ? 'stretching' : 'charge', dayKey())}</b></div>` : ''}
            <div class="sh-actions">
              ${backBtn}
              <button class="btn ${opts.back ? 'btn-ghost' : 'btn-primary'} btn-wide" type="button" data-again>Повторить</button>
              <button class="btn btn-ghost btn-wide" type="button" data-fav>${Fav.has(p.id) ? 'Уже в избранном' : 'Сохранить в избранное'}</button>
              <button class="link-btn" type="button" data-more>Выбрать другую практику</button>
            </div>
          </div>`);
        $('[data-again]', s).addEventListener('click', run);
        const fb = $('[data-fav]', s);
        fb.addEventListener('click', () => { if (!Fav.has(p.id)) Fav.toggle(p.id); fb.textContent = 'Уже в избранном'; fb.disabled = true; });
        if (Fav.has(p.id)) fb.disabled = true;
        $('[data-more]', s).addEventListener('click', () => closeSheet(goPractices));
        bindBack(s);
      };
      const run = resume => {
        practiceCheckpoint('run', () => run(resume));
        if (sheetBack) sheetBack.hidden = false;
        if (!RUNNERS[p.type]) { toast('Загрузилась старая версия сайта. Обновляю…'); setTimeout(() => location.reload(), 1200); return; }
        setProgress(0);
        nav.starting = true;
        try { setRun(RUNNERS[p.type](p, host, done, resume)); }
        finally { nav.starting = false; }
      };
      const nav = {
        entry: history.state?.vdohEntry, starting: false, originY: sheetOriginY,
        run,
        cleanup: () => stopRun,
        restore(view) {
          openSheet(p.title, () => {
            practiceNavigation = nav; nav.entry = history.state?.vdohEntry;
            sheetOriginY = nav.originY;
            practiceBack = intro;
            if (sheetBack) sheetBack.hidden = view.key === 'intro';
            sheetSound.hidden = p.type === 'breath';
            stopRun = view.cleanup || null;
            view.render();
            restorePracticeDraft(view);
            return () => setRun(null);
          }, { sound: p.type !== 'breath', fav: id, url: practiceURL(p) });
        }
      };
      practiceNavigation = nav;
      practiceBack = intro;
      practiceCheckpoint('intro', intro);
      if (opts.start && p.id !== 'move10') run();
      else intro();
      return () => setRun(null);
    }, { sound: p.type !== 'breath', fav: id, url: practiceURL(p) });
  }

  const shelvesEl = $('#shelves'), pickResult = $('#pickResult'), hiddenList = $('#hiddenList');
  function cardHTML(p, k = 0) {
    return `<li style="position:relative;--k:${k}">
      <a class="pcard" href="${practiceURL(p)}" data-open="${p.id}">
        ${glyphSVG(GLYPH[p.id] || GLYPH.exhale)}
        <span class="pcard-title">${esc(p.title)}</span>
        <span class="pcard-desc">${esc(p.desc)}</span>
        <span class="pcard-meta"><span>${p.durationLabel || (p.durationSeconds ? fmtTime(p.durationSeconds) : p.min + ' мин')}</span>${p.quiet ? '<span class="q">незаметно</span>' : ''}</span>
      </a>
      <button class="pcard-fav" type="button" data-fav="${p.id}" aria-pressed="${Fav.has(p.id)}" aria-label="${Fav.has(p.id) ? 'Убрать из избранного' : 'В избранное'}: ${esc(p.title)}">${HEART}</button>
    </li>`;
  }

  let shelfKey = 'all';
  let allVisibleCount = ALL_PREVIEW_COUNT;
  let testTab = 'all';
  function shelfList() {
    const vis = sortPractices(PRACTICES.filter(p => !Hidden.has(p.id)));
    const out = [{ key: 'all', title: 'Все', sub: '', list: vis }];
    const favs = sortPractices(Fav.list.map(id => byId[id]).filter(p => p && !Hidden.has(p.id)));
    if (favs.length) out.push({ key: 'fav', title: 'Избранное', sub: 'Сохранено на этом устройстве', list: favs });
    out.push({ key: 'tests', title: 'Тесты', sub: '', list: [...CHECKUPS, ...TEST_ORDER] });
    out.push({ key: 'sleep', title: 'Перед сном', sub: '', list: sortPractices(BEDTIME.map(id => byId[id]).filter(p => p && !Hidden.has(p.id))) });
    DO.forEach(([k, name]) => {
      const list = vis.filter(p => p.kind === k || (p.shelves || []).includes(k));
      if (list.length) out.push({ key: k, title: name, sub: SHELF_INFO[k] || '', list });
    });
    return out;
  }
  function renderShelves(keepScroll) {
    const shelves = shelfList();
    if (!shelves.some(s => s.key === shelfKey)) shelfKey = 'all';
    const cur = shelves.find(s => s.key === shelfKey);
    const limited = cur?.key === 'all' && cur.list.length > allVisibleCount;
    const visible = limited ? cur.list.slice(0, allVisibleCount) : cur?.list;
        const prevY = window.scrollY;
    shelvesEl.innerHTML = `
      <div class="tabs" role="tablist" aria-label="Полки с практиками">${shelves.map(s => `<button class="tab" type="button" role="tab" id="tab-${s.key}"
        aria-selected="${s.key === shelfKey}" aria-controls="shelfPanel" data-shelf="${s.key}">${glyphSVG(SHELF_GLYPH[s.key] || SHELF_GLYPH.start)}<span>${esc(s.title)}</span><i>${s.list.length}</i></button>`).join('')}</div>
      ${cur ? `<div class="folder" id="shelfPanel" role="tabpanel" aria-labelledby="tab-${cur.key}">
        ${cur.key === 'tests' ? testShelfHTML() : `${cur.sub ? `<p class="folder-sub">${esc(cur.sub)}</p>` : ''}<ul class="grid-res">${visible.map(cardHTML).join('')}</ul>${limited ? '<div class="shelf-more"><button class="btn btn-ghost" type="button" data-all-more>Загрузить ещё</button></div>' : ''}`}
      </div>` : ''}`;

    if (cur?.key === 'tests') renderTests();
    $$('.grid-res .pcard, .grid-res .pcard-fav', shelvesEl).forEach((el, i) => el.closest('li').style.setProperty('--k', i >> 1));
    if (keepScroll) {
      if (window.scrollY !== prevY) window.scrollTo({ top: prevY, behavior: 'instant' });
    }
    const hid = Hidden.list.map(id => byId[id]).filter(Boolean);
    hiddenList.hidden = !hid.length;
    if (hid.length) {
      $('summary', hiddenList).textContent = `Скрытые практики: ${hid.length}`;
      $('ul', hiddenList).innerHTML = hid.map(p => `<li><span>${esc(p.title)}</span><button class="link-btn" type="button" data-unhide="${p.id}">Вернуть</button></li>`).join('');
    }
  }
  shelvesEl.addEventListener('click', e => {
    const more = e.target.closest('[data-all-more]');
    if (more) {
      const list = shelfList().find(s => s.key === 'all').list;
      const grid = $('#shelfPanel .grid-res');
      const count = grid.children.length;
      allVisibleCount = count + ALL_PREVIEW_COUNT;
      grid.insertAdjacentHTML('beforeend', list.slice(count, allVisibleCount).map((p, i) => cardHTML(p, count + i)).join(''));
      const first = grid.children[count]?.querySelector('[data-open]');
      if (first) first.focus({ preventScroll: true });
      if (grid.children.length >= list.length) more.closest('.shelf-more').remove();
      return;
    }
    const filter = e.target.closest('[data-ttab]');
    if (filter) { testTab = filter.dataset.ttab; renderTests(); return; }
    const t = e.target.closest('[data-shelf]'); if (!t) return;
    shelfKey = t.dataset.shelf; renderShelves(false);
    const panel = $('#shelfPanel'); if (panel) panel.animate([{ opacity: .3, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 380, easing: 'ease-out' });
  });
  shelvesEl.addEventListener('keydown', e => {
    if (!e.target.matches('[role="tab"]') || !['ArrowRight', 'ArrowLeft'].includes(e.key)) return;
    e.preventDefault();
    const tabs = $$('[role="tab"]', shelvesEl), i = tabs.indexOf(e.target);
    const n = tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
    shelfKey = n.dataset.shelf; renderShelves(false); $(`#tab-${shelfKey}`).focus();
  });
  document.addEventListener('click', e => {
    const o = e.target.closest('[data-open]');
    if (o) { if (!useAppLink(e, o)) return; openPractice(o.dataset.open); return; }
    const f = e.target.closest('[data-fav]');
    if (f && byId[f.dataset.fav]) {
      Fav.toggle(f.dataset.fav);
      if (Fav.has(f.dataset.fav)) vib(12);
      return;
    }
    const u = e.target.closest('[data-unhide]');
    if (u) { Hidden.toggle(u.dataset.unhide); toast('Практика снова в подборках.'); }
    const sos = e.target.closest('[data-sos]');
    if (sos && useAppLink(e, sos)) { closeMenuThen(() => openSOS()); }
  });
  Fav.on(() => { renderShelves(true); if (pick.active) renderPick(); });
  Hidden.on(() => { renderShelves(true); if (pick.active) renderPick(); });

  const pick = { feel: [], want: [], kinds: [], time: 99, quiet: false, fav: false, active: false, include: [] };
  function matchPractices(q = pick) {
    return sortPractices(PRACTICES.filter(p => {
      if (Hidden.has(p.id)) return false;
      if (q.include?.includes(p.id)) return true;

      if ((q.feel.length || q.want.length) && !q.feel.some(f => p.feel[f]) && !q.want.some(w => p.want.includes(w))) return false;
      if (q.kinds.length && !q.kinds.includes(p.kind)) return false;
      if (p.min > q.time) return false;
      if (q.quiet && !p.quiet) return false;
      if (q.fav && !Fav.has(p.id)) return false;
      return true;
    }));
  }
  function renderPick() {
    if (!pick.active) { pickResult.innerHTML = ''; shelvesEl.hidden = false; return; }
    const list = matchPractices();
    const n = list.length;
    shelvesEl.hidden = true;
    pickResult.innerHTML = `<div class="res-head"><p>${n ? `Подходит ${n} ${plural(n, ['практика', 'практики', 'практик'])}` : 'Под такой выбор пока ничего нет'}</p>
      <div style="display:flex;gap:14px"><button class="link-btn" type="button" data-pick-edit>Изменить</button><button class="link-btn" type="button" data-pick-reset>Показать все полки</button></div></div>
      ${n ? `<ul class="grid-res">${list.map(cardHTML).join('')}</ul>` : '<div class="res-empty">Попробуй убрать пару условий — например, время или «незаметно».</div>'}`;
    $('[data-pick-reset]', pickResult).addEventListener('click', () => { Object.assign(pick, { feel: [], want: [], kinds: [], time: 99, quiet: false, fav: false, active: false, include: [] }); renderPick(); });
    $('[data-pick-edit]', pickResult).addEventListener('click', openPicker);
  }
  function goTests() {
    pick.active = false; renderPick();
    shelfKey = 'tests'; renderShelves();
    scrollToId('practices', '#tab-tests');
  }
  function applyPick(q) { Object.assign(pick, { feel: [], want: [], kinds: [], time: 99, quiet: false, fav: false, include: [] }, q, { active: true }); renderPick(); scrollToId('practices'); }
  function openPicker() {
    const draft = { feel: pick.feel.slice(), want: pick.want.slice(), kinds: pick.kinds.slice(), time: pick.time, quiet: pick.quiet, fav: pick.fav };
    const has = (arr, key) => PRACTICES.some(p => arr(p, key));
    const feel = FEEL.filter(([k]) => has((p, x) => p.feel[x], k));
    const want = WANT.filter(([k]) => has((p, x) => p.want.includes(x), k));
    const kinds = DO.filter(([k]) => has((p, x) => p.kind === x, k));
    const chips = (list, grp) => list.map(([k, n]) => `<button class="chip" type="button" data-g="${grp}" data-k="${k}" aria-pressed="${draft[grp].includes(k)}">${esc(n)}</button>`).join('');
    const groups = (list, grp) => PICKER_GROUPS[grp].map(([title, keys]) => {
      const options = keys.map(k => list.find(x => x[0] === k)).filter(Boolean);
      return options.length ? `<div class="picker-group"><h3>${esc(title)}</h3><div class="seg">${chips(options, grp)}</div></div>` : '';
    }).join('');
    const section = (title, list, grp, note = '') => `<section class="picker-section${grp === 'feel' ? ' expanded' : ''}" data-picker-section="${grp}">
      <h3 class="picker-heading"><button class="picker-toggle" type="button" id="picker-${grp}-toggle" aria-expanded="${grp === 'feel'}" aria-controls="picker-${grp}-panel">
        <span>${esc(title)}<span class="picker-selected" data-picker-selected="${grp}" hidden></span></span><span class="picker-chevron" aria-hidden="true">${ICON.next}</span>
      </button></h3>
      <div class="picker-panel" id="picker-${grp}-panel" role="region" aria-labelledby="picker-${grp}-toggle"${grp === 'feel' ? '' : ' inert aria-hidden="true"'}><div class="picker-panel-inner">
        ${note ? `<p class="picker-note">${esc(note)}</p>` : ''}${groups(list, grp)}
      </div></div></section>`;
    let sectionFrame = null;
    let pickerKeydown = null, stopSectionScroll = null;
    const returnFocus = document.activeElement;
    openPop('Подобрать практику', `
      <div class="picker-scroll">
      <p class="picker-hint">Можно выбрать несколько вариантов.</p>
      ${section('Что ты чувствуешь сейчас?', feel, 'feel')}
      ${section('Чего сейчас хочется?', want, 'want')}
      ${section('Чем хочешь заняться?', kinds, 'kinds', 'Если нет предпочтений, можно ничего не выбирать')}
      <div class="pop-block picker-time"><span class="pop-label">Сколько есть времени</span><div class="seg">
        ${[[2, 'Пара минут'], [5, 'Минут пять'], [99, 'Не спешу']].map(([v, n]) => `<button type="button" data-t="${v}" aria-pressed="${draft.time === v}">${n}</button>`).join('')}</div></div>
      <div class="pop-block">
        <label class="switch"><input type="checkbox" data-quiet ${draft.quiet ? 'checked' : ''}><span class="track" aria-hidden="true"></span><span>Я среди людей, нужно незаметно</span></label>
        ${Fav.list.length ? `<label class="switch"><input type="checkbox" data-onlyfav ${draft.fav ? 'checked' : ''}><span class="track" aria-hidden="true"></span><span>Только избранное</span></label>` : ''}
      </div></div>
      <div class="pop-foot"><button class="btn btn-primary btn-wide" type="button" data-show></button></div>`,
      p => {
        p.classList.add('picker');
        const scroller = $('.picker-scroll', p);
        const head = $('.pop-head', p), close = $('[data-pop-close]', head);
        p.prepend(close);
        scroller.prepend(head);
        scroller.scrollTop = 0;
        stopSectionScroll = () => { cancelAnimationFrame(sectionFrame); sectionFrame = null; };
        scroller.addEventListener('wheel', stopSectionScroll, { passive: true });
        scroller.addEventListener('touchstart', stopSectionScroll, { passive: true });
        pickerKeydown = e => {
          if (e.key !== 'Tab') return;
          stopSectionScroll();
          const controls = [close, ...$$('button:not(:disabled), input:not(:disabled)', p).filter(el => el !== close && !el.closest('[inert]'))];
          const first = controls[0], last = controls[controls.length - 1];
          if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus({ preventScroll: true }); }
          else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus({ preventScroll: true }); }
        };
        p.addEventListener('keydown', pickerKeydown);
        const updateSelected = () => {
          for (const [grp, list] of [['feel', feel], ['want', want], ['kinds', kinds]]) {
            const summary = $(`[data-picker-selected="${grp}"]`, p);
            summary.textContent = list.filter(([k]) => draft[grp].includes(k)).map(([, n]) => n).join(' · ');
            summary.hidden = !summary.textContent;
          }
        };
        $$('.picker-toggle', p).forEach(b => b.addEventListener('click', () => {
          cancelAnimationFrame(sectionFrame);
          const opening = b.getAttribute('aria-expanded') !== 'true';
          const anchor = b.getBoundingClientRect().top - scroller.getBoundingClientRect().top;
          $$('.picker-section', p).forEach(s => {
            const toggle = $('.picker-toggle', s), panel = $('.picker-panel', s);
            const expanded = opening && toggle === b;
            toggle.setAttribute('aria-expanded', String(expanded));
            panel.toggleAttribute('inert', !expanded);
            panel.setAttribute('aria-hidden', String(!expanded));
            s.classList.toggle('expanded', expanded);
          });
          const start = performance.now();
          const holdPosition = now => {
            if (!p.classList.contains('picker') || !p.classList.contains('open')) return;
            const delta = b.getBoundingClientRect().top - scroller.getBoundingClientRect().top - anchor;
            if (Math.abs(delta) > .5) scroller.scrollTop += delta;
            if (now - start < 360) sectionFrame = requestAnimationFrame(holdPosition);
            else sectionFrame = null;
          };
          sectionFrame = requestAnimationFrame(holdPosition);
        }));
        const show = $('[data-show]', p);
        const upd = () => { const n = matchPractices(draft).length; show.textContent = n ? `Показать ${n}` : 'Ничего не нашлось'; show.disabled = !n; };
        $$('[data-g]', p).forEach(b => b.addEventListener('click', () => {
          const arr = draft[b.dataset.g], k = b.dataset.k, i = arr.indexOf(k);
          if (i < 0) arr.push(k); else arr.splice(i, 1);
          b.setAttribute('aria-pressed', String(i < 0)); updateSelected(); upd();
        }));
        $$('[data-t]', p).forEach(b => b.addEventListener('click', () => { draft.time = +b.dataset.t; $$('[data-t]', p).forEach(x => x.setAttribute('aria-pressed', String(x === b))); upd(); }));
        $('[data-quiet]', p).addEventListener('change', e => { draft.quiet = e.target.checked; upd(); });
        const of = $('[data-onlyfav]', p); if (of) of.addEventListener('change', e => { draft.fav = e.target.checked; upd(); });
        show.addEventListener('click', () => closePop(false, () => applyPick(draft)));
        updateSelected(); upd();
      }, () => {
        cancelAnimationFrame(sectionFrame);
        if (pickerKeydown) pop.removeEventListener('keydown', pickerKeydown);
        if (returnFocus?.isConnected) returnFocus.focus({ preventScroll: true });
      }, true);
  }
  $('#pickerBtn').addEventListener('click', openPicker);
  renderShelves();

  if (matchMedia('(pointer: fine)').matches) {
    let drag = null;
    document.addEventListener('pointerdown', e => {
      const el = e.target.closest('.tabs, .row');
      if (!el || e.pointerType !== 'mouse' || e.button !== 0 || el.scrollWidth <= el.clientWidth) return;
      drag = { el, x: e.clientX, left: el.scrollLeft, moved: false };
    });
    addEventListener('pointermove', e => {
      if (!drag) return;
      const dx = e.clientX - drag.x;
      if (Math.abs(dx) > 5 && !drag.moved) { drag.moved = true; drag.el.classList.add('dragging'); }
      if (drag.moved) drag.el.scrollLeft = drag.left - dx;
    });
    addEventListener('pointerup', () => {
      if (!drag) return;
      const d = drag; drag = null; d.el.classList.remove('dragging');
      if (d.moved) { const stop = ev => { ev.stopPropagation(); ev.preventDefault(); }; addEventListener('click', stop, { capture: true, once: true }); setTimeout(() => removeEventListener('click', stop, { capture: true }), 50); }
    });
    document.addEventListener('wheel', e => {
      const el = e.target.closest('.tabs, .row');
      if (!el || Math.abs(e.deltaX) > Math.abs(e.deltaY) || el.scrollWidth <= el.clientWidth) return;
      const max = el.scrollWidth - el.clientWidth;
      if ((e.deltaY < 0 && el.scrollLeft <= 0) || (e.deltaY > 0 && el.scrollLeft >= max - 1)) return;
      e.preventDefault(); el.scrollLeft += e.deltaY;
    }, { passive: false });
  }

  const moodEl = $('#mood'), moodCanvas = $('#moodCanvas'), moodPt = $('#moodPt'), moodWords = $('#moodWords'), moodOut = $('#moodOut');
  const M = { pt: null, committed: false, words: new Set(), long: false, shown: false, dragging: false };
  const quadOf = (x, y) => (y < .5 ? 't' : 'b') + (x < .5 ? 'l' : 'r');

  (function particles() {
    const ctx = moodCanvas.getContext('2d');
    let W = 0, H = 0, dpr = 1, visible = true;
    const N = 110;
    const P = Array.from({ length: N }, () => ({ x: Math.random(), y: Math.random(), a: Math.random() * 6.28, s: Math.random() }));
    const resize = () => {
      const r = moodEl.getBoundingClientRect();
      dpr = Math.min(2, devicePixelRatio || 1); W = r.width; H = r.height;
      moodCanvas.width = Math.round(W * dpr); moodCanvas.height = Math.round(H * dpr);
    };
    new ResizeObserver(resize).observe(moodEl);
    if ('IntersectionObserver' in window) new IntersectionObserver(es => es.forEach(e => { visible = e.isIntersecting; }), { threshold: 0 }).observe(moodEl);
    const colors = () => {
      if (!moodColors) { const cs = getComputedStyle(root); moodColors = { ink: cs.getPropertyValue('--ink').trim(), ultra: cs.getPropertyValue('--ultra').trim() }; }
      return moodColors;
    };
    loop((dt, now) => {
      if (!visible || !W) return;
      const c = colors();
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, W, H);
      for (const p of P) {
        const e = 1 - p.y, pl = p.x;
        const speed = .012 + .11 * e * e;
        const jitter = .6 + (1 - pl) * e * 16;
        p.a += (Math.random() - .5) * jitter * dt + (pl > .5 ? Math.sin(now * .4 + p.s * 9) * .6 * dt : 0);
        let vx = Math.cos(p.a) * speed, vy = Math.sin(p.a) * speed;
        vy += (1 - pl) * (1 - e) * .018;
        if (M.pt && M.committed) {
          const dx = M.pt.x - p.x, dy = M.pt.y - p.y, d = Math.hypot(dx, dy);
          if (d < .22 && d > .02) { vx += dx / d * .012; vy += dy / d * .012; }
        }
        p.x += vx * dt; p.y += vy * dt;
        if (p.x < 0) p.x += 1; if (p.x > 1) p.x -= 1; if (p.y < 0) p.y += 1; if (p.y > 1) p.y -= 1;
        const near = M.pt && Math.hypot(M.pt.x - p.x, M.pt.y - p.y) < .2;
        const tw = pl > .5 && e > .5 ? .6 + .6 * Math.abs(Math.sin(now * 3 + p.s * 20)) : 1;
        ctx.globalAlpha = near ? .9 : .32 + .2 * p.s;
        ctx.fillStyle = near ? c.ultra : c.ink;
        ctx.beginPath();
        ctx.arc(p.x * W, p.y * H, (1.3 + p.s * 1.6 + pl * .6) * tw, 0, 6.2832);
        ctx.fill();
      }
      ctx.globalAlpha = 1;
    });
  })();

  function placePoint(x, y) {
    M.pt = { x: clamp01(x), y: clamp01(y) };
    moodEl.classList.add('picked');
    moodPt.style.transform = '';
    moodPt.style.left = (M.pt.x * 100) + '%';
    moodPt.style.top = (M.pt.y * 100) + '%';
    const q = quadOf(M.pt.x, M.pt.y);
    $$('.mood-q', moodEl).forEach(el => el.classList.toggle('on', el.classList.contains(q)));
  }
  function spawnWords() {
    const q = quadOf(M.pt.x, M.pt.y);
    M.words = new Set([...M.words].filter(w => MOOD[q].words.some(x => x[0] === w)));
    const list = MOOD[q].words;
    moodWords.innerHTML = list.map((w, k) => `<button class="word" type="button" data-w="${esc(w[0])}" aria-pressed="${M.words.has(w[0])}" style="--r:${(Math.random() * 14 - 7).toFixed(1)}deg;--k:${k}">${esc(w[0])}</button>`).join('');

    const W = moodEl.clientWidth, H = moodEl.clientHeight, px = M.pt.x * W, py = M.pt.y * H;
    const taken = [{ x: px - 22, y: py - 22, w: 44, h: 44 }];
    $$('.mood-q', moodEl).forEach(l => taken.push({ x: l.offsetLeft - 4, y: l.offsetTop - 4, w: l.offsetWidth + 8, h: l.offsetHeight + 8 }));
    const hit = r => taken.some(t => r.x < t.x + t.w + 6 && r.x + r.w + 6 > t.x && r.y < t.y + t.h + 5 && r.y + r.h + 5 > t.y);
    $$('.word', moodWords).forEach(b => {
      const w = b.offsetWidth + 4, h = b.offsetHeight + 4;
      let spot = null;
      const a0 = Math.random() * 6.283;
      for (let r = 34; r < Math.max(W, H) && !spot; r += 10) {
        for (let i = 0; i < 28; i++) {
          const a = a0 + i / 28 * 6.283;
          const cx = px + Math.cos(a) * r * 1.25, cy = py + Math.sin(a) * r * .8;
          const rect = { x: cx - w / 2, y: cy - h / 2, w, h };
          if (rect.x < 8 || rect.y < 8 || rect.x + w > W - 8 || rect.y + h > H - 8) continue;
          if (!hit(rect)) { spot = rect; break; }
        }
      }
      if (!spot) { b.remove(); return; }
      taken.push(spot);
      b.style.left = (spot.x + spot.w / 2) + 'px';
      b.style.top = (spot.y + spot.h / 2) + 'px';
    });
    requestAnimationFrame(() => requestAnimationFrame(() => $$('.word', moodWords).forEach(b => b.classList.add('in'))));
  }
  moodWords.addEventListener('pointerdown', e => { if (e.target.closest('.word')) e.stopPropagation(); });
  moodWords.addEventListener('click', e => {
    const b = e.target.closest('.word'); if (!b) return;
    const w = b.dataset.w, on = !M.words.has(w);
    if (on) M.words.add(w); else M.words.delete(w);
    b.setAttribute('aria-pressed', String(on));
    if (on) vib(10);
    hideWordTip(true);
    renderMoodOut();
  });

  const posFromEvent = e => { const r = moodEl.getBoundingClientRect(); return [(e.clientX - r.left) / r.width, (e.clientY - r.top) / r.height]; };
  moodEl.addEventListener('pointerdown', e => {
    if (e.target.closest('.word')) return;
    M.dragging = true;
    try { moodEl.setPointerCapture(e.pointerId); } catch (x) {}
    moodWords.innerHTML = '';
    placePoint(...posFromEvent(e));
  });
  moodEl.addEventListener('pointermove', e => { if (M.dragging) placePoint(...posFromEvent(e)); });
  const commit = () => {
    if (!M.pt) return;
    M.committed = true;
    vib(18);
    spawnWords();
    renderMoodOut();
    setTimeout(showWordTip, 700);
  };
  moodEl.addEventListener('pointerup', () => { if (!M.dragging) return; M.dragging = false; commit(); });

  const wordTip = $('#wordTip');
  const showWordTip = () => {
    if (store.get('vdoh-tip-words') === '1' || !wordTip) return;
    wordTip.hidden = false; wordTip.classList.remove('in'); void wordTip.offsetWidth; wordTip.classList.add('in');
  };
  const hideWordTip = remember => { if (!wordTip || wordTip.hidden) return; wordTip.hidden = true; if (remember) store.set('vdoh-tip-words', '1'); };
  if (wordTip) $('[data-tip-ok]', wordTip).addEventListener('click', () => hideWordTip(true));
  moodEl.addEventListener('pointercancel', () => { M.dragging = false; });
  moodEl.addEventListener('keydown', e => {
    const d = { ArrowLeft: [-.06, 0], ArrowRight: [.06, 0], ArrowUp: [0, -.06], ArrowDown: [0, .06] }[e.key];
    if (d) { e.preventDefault(); const p = M.pt || { x: .5, y: .5 }; moodWords.innerHTML = ''; placePoint(p.x + d[0], p.y + d[1]); }
    if ((e.key === 'Enter' || e.key === ' ') && M.pt) { e.preventDefault(); commit(); }
  });

  function moodWeights() {
    const { x, y } = M.pt;
    const w = { tl: (1 - x) * (1 - y), tr: x * (1 - y), bl: (1 - x) * y, br: x * y };
    const k = Math.min(1, Math.hypot(x - .5, y - .5) * 2.4);
    const feel = {};
    Object.entries(w).forEach(([q, a]) => Object.entries(MOOD[q].feel).forEach(([f, v]) => { feel[f] = (feel[f] || 0) + a * v * (.4 + k); }));
    const q = quadOf(x, y);
    const picked = [];
    M.words.forEach(word => { const hit = MOOD[q].words.find(z => z[0] === word); if (hit && hit[1]) { feel[hit[1]] = (feel[hit[1]] || 0) + 2; picked.push(hit[1]); } });
    return { feel, q, k, picked };
  }
  function moodSay({ q, k, picked }) {
    if (picked.includes('lonely')) return MOOD_SAY.lonely;
    if (picked.includes('fog')) return MOOD_SAY.fog;
    if (picked.some(f => f === 'thoughts' || f === 'overload')) return MOOD_SAY.head;
    if (k < .3) return MOOD_SAY.mid;
    return MOOD_SAY[{ tl: 'tense', bl: 'low', tr: 'up', br: 'calm' }[q]];
  }
  function recommend(feel, wants, n = 3) {
    return PRACTICES.filter(p => !Hidden.has(p.id)).map(p => {
      let s = 0, top = null, topV = 0;
      Object.entries(feel).forEach(([f, v]) => { const c = v * (p.feel[f] || 0); s += c; if (c > topV) { topV = c; top = f; } });
      const wm = wants.filter(w => p.want.includes(w));
      s += wm.length * .5 + (p.popular ? .2 : 0);
      return { p, s, why: top ? FEEL_WHY[top] : (wm[0] ? WANT_WHY[wm[0]] : 'чтобы попробовать') };
    }).sort((a, b) => b.s - a.s).slice(0, n);
  }
  const AVA = '<span class="msg-ava" aria-hidden="true"><svg><use href="#ava"/></svg></span>';
  const botMsg = (html, cont, cls = '') => `<div class="msg${cont ? ' cont' : ''}">${AVA}<div class="bubble ${cls}">${html}</div></div>`;
  function recListHTML(recs, back) {
    return `<ul class="rec-list">${recs.map(({ p, why }) => `<li><button class="rec" type="button" data-rec="${p.id}">
      <svg class="rec-glyph glyph" viewBox="0 0 56 56" aria-hidden="true">${GLYPH[p.id]}</svg>
      <span><span class="rec-name">${esc(p.title)}</span><span class="rec-why">Помогает, ${esc(why)}</span></span>
      <span class="rec-time">${p.durationLabel || (p.durationSeconds ? fmtTime(p.durationSeconds) : p.min + ' мин')}</span></button></li>`).join('')}</ul>`;
  }
  function renderMoodOut() {
    if (!M.pt) return;
    const W = moodWeights();
    const say = moodSay(W);
    const sos = M.pt.x < .2 && M.pt.y < .2;
    const longTest = W.q === 'tl' ? 'anxiety' : W.q === 'bl' ? 'depression' : 'stress';
    const topFeel = Object.entries(W.feel).sort((a, b) => b[1] - a[1]).slice(0, 2).map(x => x[0]);
    moodOut.hidden = false;
    moodOut.classList.toggle('still', M.shown);
    moodOut.innerHTML = `<div class="chat">
      ${botMsg(esc(say.title), false, 'big')}
      ${botMsg(esc(say.phrase), true)}
      ${sos ? botMsg('Если сейчас накрывает очень сильно — начни с этого: <button class="link-btn" type="button" data-sos>Если накрыло</button>', true) : ''}
    </div>
    <div class="mood-more">
      <button class="btn btn-ghost" type="button" data-all>Показать подходящие практики</button>
      <button class="chip" type="button" data-long aria-pressed="${M.long}">Так уже больше двух недель</button>
      <button class="chip" type="button" data-to-diary>Записать в дневник</button>
    </div>
    ${M.long ? `<div class="chat" style="margin-top:12px">${botMsg(`Когда состояние держится неделями, полезно посмотреть на него внимательнее. Можно пройти тест «${esc(TESTS[longTest].title)}» — он займёт пару минут. И стоит рассказать об этом психологу или психотерапевту: с этим не нужно оставаться один на один.`)}
      <div style="margin-left:42px"><button class="btn btn-ink" type="button" data-test="${longTest}">Пройти тест</button></div></div>` : ''}`;
    M.shown = true;
    $('[data-all]', moodOut).addEventListener('click', () => applyPick({ feel: topFeel }));
    $('[data-long]', moodOut).addEventListener('click', () => { M.long = !M.long; renderMoodOut(); });
    $('[data-to-diary]', moodOut).addEventListener('click', () => { diarySeed = { m: Math.max(-3, Math.min(3, Math.round((M.pt.x - .5) * 7))), ownFeeling: [...M.words].join(', ') }; mineGo(diaryURL(dayKey()) + 'edit/'); });
  }

  const Results = {
    all() {
      const r = jget('vdoh-results', {}), out = {};
      for (const k in r) if (Array.isArray(r[k])) out[k] = r[k].filter(isObj).map(x => ({ t: +x.t || 0, v: +x.v })).filter(x => Number.isFinite(x.v));
      return out;
    },
    last(key) { const l = this.all()[key]; return Array.isArray(l) && l.length ? l[l.length - 1] : null; },
    add(key, v) {
      const a = this.all(), list = Array.isArray(a[key]) ? a[key].slice() : [];
      if (list.length >= 12) {
        if (!confirm('Достигнут лимит результатов этого теста. Заменить старейший результат новым?')) return false;
        const oldest = list.reduce((a,x,i)=>x.t<list[a].t?i:a,0); list.splice(oldest,1);
      }
      list.push({t:Date.now(),v});a[key]=list;return jset('vdoh-results',a);
    }
  };
  function testShelfHTML() {
    return `<div class="seg ttabs" role="group" aria-label="Что проверить">
      <button type="button" data-ttab="all" aria-pressed="${testTab === 'all'}">Все тесты</button>
      <button type="button" data-ttab="now" aria-pressed="${testTab === 'now'}">Прямо сейчас</button>
      <button type="button" data-ttab="weeks" aria-pressed="${testTab === 'weeks'}">Последние дни</button>
    </div><p class="sec-lead" id="testsLead"></p><ul class="tests" id="testList"></ul>
    <p class="tests-note">Тесты не ставят диагноз и не заменяют специалиста. Ответы считаются прямо в браузере и никуда не отправляются.</p>`;
  }
  function renderTests() {
    const testList = $('#testList');
    if (!testList) return;
    $$('[data-ttab]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.ttab === testTab)));
    const lead = $('#testsLead');
    const nowLead = 'Быстрые чекапы о том, что происходит сейчас: без баллов и оценок, только чтобы разобраться.';
    const weeksLead = 'Короткие тесты о последних неделях — в формате переписки. В конце результат и практики под твои ответы.';
    lead.textContent = testTab === 'now' ? nowLead : testTab === 'weeks' ? weeksLead : nowLead + ' ' + weeksLead;
    const checkups = testTab === 'weeks' ? '' : CHECKUPS.map(id => {
      const p = byId[id], last = id === 'needs' ? Results.last('needs') : null;
      return `<li><a class="tcard" href="${practiceURL(p)}" data-open="${id}">
        <svg class="glyph" viewBox="0 0 56 56" aria-hidden="true">${GLYPH[id]}</svg>
        <h3>${esc(p.title)}</h3><p>${esc(p.desc)}</p>
        <span class="tcard-meta">${minutesText(p.min)}</span>
        ${last ? `<span class="tag last">было ${last.v} из 12, ${fmtDate(last.t)}</span>` : ''}</a></li>`;
    }).join('');
    const tests = testTab === 'now' ? '' : TEST_ORDER.map(k => {
      const T = TESTS[k], last = Results.last(k);
      return `<li><a class="tcard" href="/t/${T.slug}/" data-test="${k}">
        <svg class="glyph" viewBox="0 0 76 76" aria-hidden="true">${TEST_GLYPH[k]}</svg>
        <h3>${esc(T.title)}</h3><p>${esc(T.blurb)}</p>
        <span class="tcard-meta">${esc(T.meta)}</span>
        ${last ? `<span class="tag last">было ${last.v}, ${fmtDate(last.t)}</span>` : ''}</a></li>`;
    }).join('');
    testList.innerHTML = checkups + tests;
  }
  document.addEventListener('click', e => { const b = e.target.closest('[data-test]'); if (b && TESTS[b.dataset.test] && useAppLink(e, b)) openTest(b.dataset.test); });

  function openTest(key) {
    const T = TESTS[key];
    openSheet(T.title, host => runTest(host, key), { progress: true, url: `/t/${T.slug}/` });
  }
  function runTest(host, key) {
    const T = TESTS[key];
    const ctx = {};
    let answers = [], timer = null, items = T.items || T.personal;
    const steps = () => (T.pre ? 1 : 0) + (T.itemsFor ? T.itemsFor(ctx) : T.items).length;
    const s = screen(host, `<div class="chat-screen"><h2 class="sr-only" data-focus>${esc(T.title)}</h2><div class="chat" data-log></div>
      <div class="chat-dock"><div class="answers" data-ans></div><p class="chat-tip">Передумалось? Нажми на свой ответ, чтобы вернуться к вопросу.</p></div></div>`);
    const log = $('[data-log]', s), ans = $('[data-ans]', s);
    const scrollEnd = () => requestAnimationFrame(() => sheet.scrollTo({ top: sheet.scrollHeight, behavior: 'smooth' }));
    const bot = (html, cls = '') => {
      const cont = log.lastElementChild && log.lastElementChild.classList.contains('msg') && !log.lastElementChild.classList.contains('me');
      log.insertAdjacentHTML('beforeend', botMsg(html, cont, cls));
    };
    const question = k => {
      if (T.pre && k === 0) return { q: T.pre.q, opts: T.pre.a };
      const list = T.itemsFor ? T.itemsFor(ctx) : T.items;
      const it = list[k - (T.pre ? 1 : 0)];
      return { q: it.q, opts: T.scale };
    };
    function ask(k) {
      clearTimeout(timer);
      ans.innerHTML = '';
      if (k >= steps()) { finish(); return; }
      setProgress(k / steps());
      log.insertAdjacentHTML('beforeend', `<div class="msg cont" data-typing>${AVA}<div class="bubble typing" aria-label="печатает"><i></i><i></i><i></i></div></div>`);
      const prev = log.querySelector('[data-typing]').previousElementSibling;
      if (!prev || prev.classList.contains('me')) log.querySelector('[data-typing]').classList.remove('cont');
      scrollEnd();
      timer = setTimeout(() => {
        const t = log.querySelector('[data-typing]'); if (t) t.remove();
        const { q, opts } = question(k);
        bot(`${esc(q)}`);
        ans.innerHTML = opts.map(([label, v], i) => `<button class="pill" type="button" data-v="${i}" style="--k:${i}">${esc(label)}</button>`).join('');
        $$('[data-v]', ans).forEach(b => b.addEventListener('click', () => answer(k, +b.dataset.v)));
        scrollEnd();
      }, 480);
    }
    function answer(k, i) {
      const { opts } = question(k);
      const [label, v] = opts[i];
      if (T.pre && k === 0) ctx.pre = v; else answers[k - (T.pre ? 1 : 0)] = v;
      ans.innerHTML = '';
      log.insertAdjacentHTML('beforeend', `<div class="msg me" data-k="${k}"><button class="bubble" type="button" aria-label="Изменить ответ: ${esc(label)}">${esc(label)}</button></div>`);
      vib(10);
      ask(k + 1);
    }
    log.addEventListener('click', e => {
      const m = e.target.closest('.msg.me'); if (!m) return;
      const k = +m.dataset.k;
      clearTimeout(timer);

      const nodes = [...log.children];
      const idx = nodes.indexOf(m);
      nodes.slice(idx - 1).forEach(n => n.remove());
      if (T.pre && k === 0) { answers = []; delete ctx.pre; } else answers = answers.slice(0, k - (T.pre ? 1 : 0));
      const { q, opts } = question(k);
      bot(esc(q));
      ans.innerHTML = opts.map(([label], i) => `<button class="pill" type="button" data-v="${i}" style="--k:${i}">${esc(label)}</button>`).join('');
      $$('[data-v]', ans).forEach(b => b.addEventListener('click', () => answer(k, +b.dataset.v)));
      setProgress(k / steps());
      scrollEnd();
    });
    function finish() {
      setProgress(1);
      bot('Спасибо. Смотрим, что получилось.');
      scrollEnd();
      timer = setTimeout(() => testResult(host, key, answers.slice(), { ...ctx }), 900);
    }
    bot(esc(T.hello));
    ask(0);
    return () => clearTimeout(timer);
  }

  function testResult(host, key, vals, ctx) {
    const T = TESTS[key];
    const R = T.result(vals, ctx);
    const prev = Results.last(key);
    const resultSaved = Results.add(key, R.value);
    renderTests();
    const items = T.itemsFor ? T.itemsFor(ctx) : T.items;
    const maxV = Math.max(...T.scale.map(x => x[1]));
    const bad = vals.map((v, k) => {
      const it = items[k];
      let b = v / maxV;
      if (T.good) b = 1 - b;
      if (it.rev) b = 1 - b;
      return { k, b, it };
    }).filter(x => x.b >= .5).sort((a, b) => b.b - a.b);
    const seen = new Set(), recs = [];
    bad.forEach(({ it }) => it.rec.forEach(id => { if (recs.length < 3 && !seen.has(id) && byId[id] && !Hidden.has(id)) { seen.add(id); recs.push({ p: byId[id], why: it.why }); } }));
    if (!recs.length) ['exhale', 'ground', 'dump'].forEach(id => { if (!Hidden.has(id)) recs.push({ p: byId[id], why: 'чтобы навык был под рукой' }); });
    const C = 2 * Math.PI * 80;
    const lvl = R.level;
    const delta = prev ? R.value - prev.v : null;
    const histTxt = prev ? `В прошлый раз, ${fmtDate(prev.t)}: <b>${prev.v}</b>, сейчас <b>${R.value}</b>. ${delta === 0 ? 'Без изменений.' : (T.good ? delta > 0 : delta < 0) ? 'Стало легче.' : 'Стало тяжелее — это важно заметить.'}` : '';
    const s = screen(host, `
      <p class="q-period"><span>Результат</span><span>${esc({ 'две недели': 'за последние две недели', 'месяц': 'за последний месяц', 'в целом': 'в целом' }[T.horizon] || '')}</span></p>
      <div class="res-ring" role="img" aria-label="${R.big} ${esc(R.unit)}">
        <svg viewBox="0 0 200 200"><circle class="bg" cx="100" cy="100" r="80"/><circle class="fg" cx="100" cy="100" r="80" stroke-dasharray="${C.toFixed(1)}" stroke-dashoffset="${C.toFixed(1)}"/></svg>
        <div class="res-num"><b>${R.big}</b><span>${esc(R.unit)}</span></div>
      </div>
      <h2 class="sh-h res-title" data-focus>${esc(lvl.title)}</h2>
      <p class="sh-lead">${esc(lvl.text)}</p>
      ${R.parts && R.parts.length > 1 ? `<div class="res-parts">${R.parts.map(p => `<div class="res-part" style="--v:${p.value}"><span>${esc(p.label)}</span><b>${p.value}</b><i></i></div>`).join('')}</div>` : ''}
      ${histTxt ? `<p class="res-hist">${histTxt}</p>` : ''}
      ${lvl.care ? `<div class="care"><h3>Что стоит сделать</h3><p>${esc(lvl.care)}</p><button class="btn btn-primary btn-wide" type="button" data-help>Где получить помощь</button></div>` : ''}
      <h3 class="rec-h">${bad.length ? 'Что может помочь в моменте' : 'Пригодятся про запас'}</h3>
      ${recListHTML(recs)}
      ${!resultSaved ? '<p class="sh-note">Этот результат не сохранён в историю.</p>' : ''}<p class="res-source">${esc(T.source)} Это не диагноз, а срез того, как проходят дни. Ответы сохранены только на этом устройстве.</p>
      <div class="sh-actions">
        <button class="btn btn-ghost btn-wide" type="button" data-again>Пройти заново</button>
        <button class="link-btn" type="button" data-tests>Другие тесты</button>
      </div>`);
    requestAnimationFrame(() => requestAnimationFrame(() => $('.fg', s).setAttribute('stroke-dashoffset', (C * (1 - clamp01(R.ring))).toFixed(1))));
    if (Snd.on) AudioKit.chime(523.25, { gain: .07 });
    const back = () => openSheet(T.title, h => testResultStatic(h, key, vals, ctx, R, prev, recs, bad.length), { progress: true, url: `/t/${T.slug}/` });
    rememberSheet(back);
    $$('[data-rec]', s).forEach(b => b.addEventListener('click', () => openPractice(b.dataset.rec, { back, backLabel: 'Вернуться к результату' })));
    const h = $('[data-help]', s); if (h) h.addEventListener('click', () => closeSheet(goHelp));
    $('[data-again]', s).addEventListener('click', () => openTest(key));
    $('[data-tests]', s).addEventListener('click', () => closeSheet(goTests));
  }

  function testResultStatic(host, key, vals, ctx, R, prev, recs, hasBad) {
    const T = TESTS[key], lvl = R.level, C = 2 * Math.PI * 80;
    const s = screen(host, `
      <div class="res-ring" role="img" aria-label="${R.big} ${esc(R.unit)}">
        <svg viewBox="0 0 200 200"><circle class="bg" cx="100" cy="100" r="80"/><circle class="fg" cx="100" cy="100" r="80" stroke-dasharray="${C.toFixed(1)}" stroke-dashoffset="${(C * (1 - clamp01(R.ring))).toFixed(1)}"/></svg>
        <div class="res-num"><b>${R.big}</b><span>${esc(R.unit)}</span></div>
      </div>
      <h2 class="sh-h res-title" data-focus>${esc(lvl.title)}</h2>
      <p class="sh-lead">${esc(lvl.text)}</p>
      ${lvl.care ? `<div class="care"><h3>Что стоит сделать</h3><p>${esc(lvl.care)}</p><button class="btn btn-primary btn-wide" type="button" data-help>Где получить помощь</button></div>` : ''}
      <h3 class="rec-h">${hasBad ? 'Что может помочь в моменте' : 'Пригодятся про запас'}</h3>
      ${recListHTML(recs)}
      <div class="sh-actions"><button class="btn btn-ghost btn-wide" type="button" data-again>Пройти заново</button></div>`);
    const back = () => openSheet(T.title, h => testResultStatic(h, key, vals, ctx, R, prev, recs, hasBad), { progress: true, url: `/t/${T.slug}/` });
    rememberSheet(back);
    $$('[data-rec]', s).forEach(b => b.addEventListener('click', () => openPractice(b.dataset.rec, { back, backLabel: 'Вернуться к результату' })));
    const h = $('[data-help]', s); if (h) h.addEventListener('click', () => closeSheet(goHelp));
    $('[data-again]', s).addEventListener('click', () => openTest(key));
  }

  function openSOS() { openSheet(SOS.title, host => renderSOS(host), {}); }
  function renderSOS(host) {
    const s = screen(host, `
      <h2 class="sh-h" data-focus>${esc(SOS.title)}</h2>
      <p class="sh-lead">${esc(SOS.lead)}</p>
      <ol class="sos-steps">
        ${SOS.steps.map((st, i) => `<li style="--k:${i}">
          <span class="sos-n" aria-hidden="true">${i + 1}</span>
          <div><h3>${esc(st.t)}</h3><p>${esc(st.d)}</p>
          <button class="btn ${i ? 'btn-ghost' : 'btn-primary'}" type="button" data-step="${i}">${esc(st.b)}</button></div>
        </li>`).join('')}
      </ol>
      ${jget('vdoh-plan-hard', null) ? '<button class="btn btn-ink btn-wide" type="button" data-myplan style="margin-top:14px">Открыть мой план на трудные дни</button>' : ''}
      <p class="sos-note">${esc(SOS.note)}</p>
      <p class="quiz-phrase">${esc(SOS.outro)}</p>`);
    const mp = $('[data-myplan]', s); if (mp) mp.addEventListener('click', () => openPractice('plan', { back: openSOS, backLabel: 'Вернуться к «Если накрыло»' }));
    $$('[data-step]', s).forEach(b => b.addEventListener('click', () => {
      const st = SOS.steps[+b.dataset.step];
      if (st.help) closeSheet(goHelp);
      else openPractice(st.p, { back: openSOS, backLabel: 'Вернуться к «Если накрыло»' });
    }));
  }

  $('#shareBtn').addEventListener('click', () => shareLink(siteBase(), 'Здесь можно остановиться и подышать. Подумалось о тебе.'));
  let deferredPrompt = null;
  let installPending = false;
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferredPrompt = e; });
  addEventListener('appinstalled', () => { deferredPrompt = null; toast('«Вдох» установлен. Его можно открыть с главного экрана.'); });
  async function installApp() {
    if (installPending) return;
    if (matchMedia('(display-mode: standalone)').matches || navigator.standalone) { toast('«Вдох» уже открыт как приложение.'); return; }
    if (deferredPrompt) {
      const prompt = deferredPrompt;
      deferredPrompt = null;
      installPending = true;
      try { await prompt.prompt(); await prompt.userChoice; return; }
      catch (e) {}
      finally { installPending = false; }
    }
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    toast(ios ? 'В Safari нажми «Поделиться», затем «На экран „Домой“».' : 'Открой меню браузера и выбери «Установить приложение» или «Добавить на главный экран».');
  }
  $$('.js-install').forEach(b => b.addEventListener('click', installApp));
  if ('serviceWorker' in navigator && /^https?:$/.test(location.protocol)) {
    const register = () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    if (document.readyState === 'complete') register();
    else addEventListener('load', register, { once: true });
  }

  const MINE_BLOCKS = [
    { key: 'voice', pid: 'voice', t: 'Фразы поддержки', n: () => jget('vdoh-voice', []).length },
    { key: 'letter', pid: 'letter', t: 'Письма', n: () => jget('vdoh-letters', []).length },
    { key: 'bodymap', pid: 'scan', t: 'Карты тела', n: () => jget('vdoh-bodymaps', []).length },
    { key: 'values', pid: 'values', t: 'Компас ценностей', n: () => jget('vdoh-values', []).filter(x => x.step).length },
    { key: 'worry_', pid: 'worry', t: 'Коробка тревог', n: () => jget('vdoh-worries', []).length },
    { key: 'good3_', pid: 'good3', t: 'Лента хорошего', n: () => jget('vdoh-good', []).length },
    { key: 'thoughts', pid: 'thought', t: 'Разборы мыслей', n: () => jget('vdoh-thoughts', []).length },
    { key: 'support_', pid: 'support', t: 'Карта опоры', n: () => (jget('vdoh-support', null) ? 1 : 0) },
    { key: 'pleasant_', pid: 'pleasant', t: 'План приятных дел', n: () => ((jget('vdoh-plan', null) || { items: [] }).items.length) },
    { key: 'draw_', pid: 'draw', t: 'Рисунки', n: () => jget('vdoh-drawings', []).length },
    { key: 'wave', pid: 'wave', t: 'Отложенные покупки и фонд', n: () => jget('vdoh-deferred', []).length + (jget('vdoh-fund', 0) ? 1 : 0) },
    { key: 'focus_', pid: 'focus', t: 'Выращенные растения', n: () => jget('vdoh-plants', 0) },
    { key: 'contact', pid: 'contact', t: 'Шаги навстречу людям', n: () => jget('vdoh-contacts', 0) }
  ];
  INTRO_EXTRA.thoughts = () => {
    const l = jget('vdoh-thoughts', []);
    if (!l.length) return null;
    return { html: `<ul class="saved-list">${l.map((x, i) => `<li><p class="saved-date">${fmtDate(x.t)} · было ${x.before}, стало ${x.after}</p>
      <p><b>${esc(x.th || '')}</b></p><p>${esc(x.bal || '')}</p><button class="link-btn" type="button" data-del="${i}">Удалить</button></li>`).join('')}</ul>`,
      bind(s, redraw) { $$('[data-del]', s).forEach(b => b.addEventListener('click', () => { const l2 = jget('vdoh-thoughts', []); l2.splice(+b.dataset.del, 1); jset('vdoh-thoughts', l2); redraw(); })); } };
  };
  const vdohKeys = () => { const k = []; try { for (let i = 0; i < localStorage.length; i++) { const x = localStorage.key(i); if (x && x.startsWith('vdoh-')) k.push(x); } } catch (e) {} return k; };

  function sparkHTML(list, good) {
    const W = 260, H = 64, pad = 8;
    const vs = list.map(x => x.v), max = Math.max(...vs), min = Math.min(...vs);
    const span = max - min || 1;
    const pts = list.map((x, i) => [pad + (list.length === 1 ? (W - 2 * pad) / 2 : i * (W - 2 * pad) / (list.length - 1)), H - pad - (x.v - min) / span * (H - 2 * pad)]);
    return `<svg class="spark${good ? ' good' : ''}" viewBox="0 0 ${W} ${H}" aria-hidden="true">
      <path class="sp-line" d="${pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join('')}"/>
      ${pts.map((p, i) => `<circle class="sp-dot${i === pts.length - 1 ? ' last' : ''}" cx="${p[0].toFixed(1)}" cy="${p[1].toFixed(1)}" r="${i === pts.length - 1 ? 5 : 3.2}"/>`).join('')}</svg>`;
  }

  function showHome() {
    mineOpen = false;
    root.classList.remove('mine-open');
    minePage.hidden = true;
    $('#main').hidden = false;
    $('#main').inert = false;
    $$('[data-mine]').forEach(b => b.removeAttribute('aria-current'));
    const skip = $('.skip'); if (skip) skip.setAttribute('href', '#main');
  }
  function openMine(fromHistory = false) {
    if (!fromHistory && diaryEditor?.dirty) { diaryAskLeave(() => openMine()); return; }
    if (!fromHistory) diaryEditor = null;
    const was = mineOpen;
    if (ui.sheetOpen) {
      closeSheet(null, true);
      const i = layers.findIndex(l => l.name === 'sheet');
      if (i >= 0) layers.splice(i, 1);
    }
    if (!fromHistory) { mineSnapshot(); minePath = '/moe/'; if (location.pathname !== minePath) history.pushState({ vdoh: 'mine', moeId: ++mineSequence }, '', minePath); }
    else minePath = readRoute()?.url || '/moe/';
    if (!history.state?.moeId) history.replaceState({ ...(history.state || {}), vdoh: 'mine', moeId: ++mineSequence }, '', minePath);
    showMine();
    syncPageMeta();
    if (!was && !fromHistory) window.scrollTo({ top: 0, behavior: 'instant' });
    const h = $('[data-focus]', minePage);
    if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
  }
  function showMine() {
    mineOpen = true;
    root.classList.add('mine-open');
    $('#main').hidden = true;
    $('#main').inert = true;
    minePage.hidden = false;
    minePage.inert = false;
    heroPlayer.pauseSound();
    $$('[data-mine]').forEach(b => b.setAttribute('aria-current', 'page'));
    const skip = $('.skip'); if (skip) skip.setAttribute('href', '#minePage');
    renderMine(minePage);
  }
  let minePath = '/moe/';
  const mineViews = new Map();
  let mineSequence = +history.state?.moeId || 0, worrySeed = null;
  const mineDate = t => Number.isFinite(+t) && +t > 0 ? new Date(+t).toLocaleString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : 'Дата не сохранена';
  const mineText = t => `<p class="mine-text">${esc(t || '')}</p>`;
  const mineButton = (attr, text, primary = false) => `<button type="button" class="btn ${primary ? 'btn-primary' : 'btn-ghost'} btn-wide" ${attr}>${text}</button>`;
  const MINE_GLYPH = {
    diary: '<path d="M12 9h15v38H12a5 5 0 0 1-5-5V14a5 5 0 0 1 5-5zM27 9h17a5 5 0 0 1 5 5v28a5 5 0 0 1-5 5H27M34 19h8M34 27h8M34 35h5"/><circle class="dot" cx="16" cy="20" r="2.6"/>',
    favorites: '<path d="M4.667 22.167a12.833 12.833 0 0 1 22.379-8.577 1.307 1.307 0 0 0 1.908 0A12.81 12.81 0 0 1 51.333 22.167c0 5.343-3.5 9.333-7 12.833L31.52 47.397a4.667 4.667 0 0 1-7 .044L11.667 35c-3.5-3.5-7-7.467-7-12.833"/><circle class="dot" cx="28" cy="21" r="2.6"/>',
    history: '<path d="M10 19a20 20 0 1 1-1 17M6 9v13h13M28 15v13l9 6"/><circle class="dot" cx="28" cy="28" r="2.6"/>',
    saved: '<path d="M8 18h40v29H8zM5 9h46v9H5zM22 29h12"/><circle class="dot" cx="28" cy="13.5" r="2.6"/>',
    notes: '<path d="M31 9H12v38h32V28M21 34l2-9L41 7l8 8-18 18zM37 11l8 8"/><circle class="dot" cx="21" cy="41" r="2.6"/>',
    data: '<path d="M8 14h40M8 28h40M8 42h40"/><circle cx="18" cy="14" r="4" class="mine-knob"/><circle cx="38" cy="28" r="4" class="mine-knob"/><circle cx="24" cy="42" r="4" class="mine-knob"/><circle class="dot" cx="38" cy="28" r="2.6"/>'
  };
  const mineLink = (url, title, sub = '', pid = 'support', count = '') => `<a class="mine-nav" href="${url}" data-focus-key="${url}" data-moe="${url}"><span class="mine-icon" aria-hidden="true">${glyphSVG(MINE_GLYPH[pid] || GLYPH[pid] || GLYPH.support)}</span><span><b>${esc(title)}</b>${sub ? `<small>${esc(sub)}</small>` : ''}</span>${count !== '' ? `<i>${esc(count)}</i>` : ''}${ICON.next}</a>`;
  const mineKey = { future_: 'vdoh-future', plan_: 'vdoh-plan-hard', worry_: 'vdoh-worries', pleasant_: 'vdoh-plan', draw_: 'vdoh-drawings', good3_: 'vdoh-good', thoughts: 'vdoh-thoughts', support_: 'vdoh-support', voice: 'vdoh-voice', letter: 'vdoh-letters', bodymap: 'vdoh-bodymaps', values: 'vdoh-values', wave: 'vdoh-deferred', focus_: 'vdoh-plants', contact: 'vdoh-contacts', evening_: 'vdoh-evenings' };
  const mineGroups = { signs: 'Мои ранние сигналы', self: 'Что помогает самостоятельно', people: 'Кому позвонить или написать', pros: 'Специалисты и службы', safe: 'Как сделать обстановку безопаснее', why: 'Ради чего держаться' };
  const supportGroups = { people: 'Люди', places: 'Места', acts: 'Занятия', things: 'Вещи' };
  const mineCount = b => b.key === 'pleasant_' ? +(!!jget('vdoh-plan', null)) : b.key === 'values' ? jget('vdoh-values', []).length : b.key === 'wave' ? jget('vdoh-deferred', []).filter(x => +x.sum > 0).length : safe(b.n, 0);
  function mineSave(k, v) {
    const raw = JSON.stringify(v);
    try { localStorage.setItem(k, raw); if (localStorage.getItem(k) !== raw) throw Error(); return true; }
    catch (e) { toast('Не удалось сохранить. Текущий ввод оставлен — освободи место на устройстве и попробуй ещё раз.'); return false; }
  }
  function mineTransaction(items) {
    const before = Object.fromEntries(Object.keys(items).map(k => [k, store.get(k)]));
    try {
      for (const [k, v] of Object.entries(items)) { localStorage.setItem(k, v); if (localStorage.getItem(k) !== v) throw Error(); }
      return true;
    } catch (e) {
      for (const [k, v] of Object.entries(before)) { try { if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (ignore) {} }
      toast('Не удалось записать данные. Прежние данные оставлены.'); return false;
    }
  }
  function mineSnapshot() {
    if (!mineOpen) return;
    const id = history.state?.moeId;
    if (id) mineViews.set(id, { y: window.scrollY || 0, focus: document.activeElement?.getAttribute('data-focus-key'), open: $$('details[open]', minePage).map(x => x.dataset.history), more: $('[data-good-more]', minePage)?.dataset.limit || 10, diaryLimit: $('[data-diary-history]', minePage)?.dataset.limit || 10 });
  }
  function mineGo(path, replace = false) {
    if (diaryEditor?.dirty) { diaryAskLeave(() => mineGo(path, replace)); return; }
    diaryEditor = null;
    mineSnapshot();
    const state = { vdoh: 'mine', moeId: ++mineSequence, moeParent: minePath, moePosition: (+history.state?.moePosition || 0) + (replace ? 0 : 1) };
    history[replace ? 'replaceState' : 'pushState'](state, '', path);
    minePath = path; showMine(); syncPageMeta();
    window.scrollTo({ top: 0, behavior: 'instant' });
    const h = $('[data-focus]', minePage); if (h) { h.tabIndex = -1; h.focus({ preventScroll: true }); }
  }
  function mineBack(path) {
    if (diaryEditor?.dirty) { diaryAskLeave(() => mineBack(path)); return; }
    diaryEditor = null;
    if (history.state?.moeParent === path) history.back();
    else mineGo(path);
  }
  function mineLaunch(pid) {
    mineSnapshot();
    const path = minePath;
    openPractice(pid, { back: () => { closeSheet(); minePath = path; renderMine(minePage); }, backLabel: 'Вернуться в «Моё»' });
  }
  function mineDelete(k, index, confirmDelete = false, after) {
    if (confirmDelete && !confirm('Удалить эту запись?')) return;
    const list = jget(k, []), item = list[index]; if (item === undefined) return;
    let restored = false; list.splice(index, 1);
    if (!mineSave(k, list)) return;
    if (after) after(); else renderMine(minePage);
    toast('Запись удалена.', { label: 'Отменить', run: () => { if (restored) return; const current = jget(k, []); current.splice(Math.min(index, current.length), 0, item); if (mineSave(k, current)) { restored = true; renderMine(minePage); } } });
  }
  function renderMine(host) {
    const parts = minePath.replace(/^\/moe\//, '').split('/').filter(Boolean);
    const page = parts[0] || '', group = parts[1], ref = parts[2], mode = parts[3];
    const view = mineViews.get(history.state?.moeId) || {};
    let title = 'Моё', lead = '', html = '', back = page ? '/moe/' : '';
    const actions = [];
    const bind = (selector, fn) => actions.push([selector, fn]);
    const empty = (t, d, attr, action) => `<div class="mine-empty"><h2>${t}</h2><p class="sh-lead">${d}</p>${mineButton(attr, action, true)}</div>`;
    const dated = x => `<p class="saved-date">${mineDate(x.t)}</p>`;
    const add = (pid, text) => mineButton(`data-launch="${pid}"`, text, true);
    if (!page) {
      html = `<p class="mine-private"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/></svg>Хранится только на этом устройстве</p><nav aria-label="Личные разделы">` +
        mineLink('/moe/diary/', 'Дневник настроения', 'Записи о твоём состоянии', 'diary') +
        mineLink('/moe/history/', 'История', 'Результаты тестов', 'history') +
        mineLink('/moe/saved/', 'Сохранённое', 'Письма, планы и находки из практик', 'saved') +
        mineLink('/moe/notes/', 'Заметки', 'Твои личные записи', 'notes') +
        mineLink('/#practices', 'Избранное', 'Перейти к практикам на главной', 'favorites') +
        mineLink('/moe/data/', 'Управление данными', 'Перенос и удаление данных', 'data') + '</nav>';
    } else if (page === 'diary') {
      title = group === 'history' ? 'Все записи' : group === 'new' ? 'Новая запись' : ref === 'edit' ? (Diary.all()[group] ? 'Редактирование записи' : 'Новая запись') : group ? 'Запись' : 'Дневник';
      back = group ? '/moe/diary/' : '/moe/';
      html = `<div data-diary${!group ? ' class="diary-home"' : ''}>${safe(() => diaryHTML(group, ref, view), BROKEN)}</div>`;
    } else if (page === 'history') {
      title = 'История';
      const all = Results.all(), keys = Object.keys(all).filter(k => all[k].length && (TESTS[k] || k === 'needs')).sort((a, b) => Math.max(...all[b].map(x => x.t)) - Math.max(...all[a].map(x => x.t)));
      const testTitle = k => TESTS[k]?.title || 'Чекап потребностей';
      const interpretation = (k, x) => TESTS[k] ? levelBy(TESTS[k].levels, x.v) : { title: `${x.v} из 12 в порядке`, text: 'Сохранён итоговый балл чекапа потребностей.' };
      const result = (k, x) => { const level = interpretation(k, x); return `<p class="sh-note">${esc(TESTS[k]?.horizon || 'На момент прохождения')}</p>${dated(x)}<p class="mine-score">${esc(x.v)} <span>балл</span></p><h2>${esc(level.title)}</h2>${mineText(level.text)}${level.care ? mineText(level.care) : ''}`; };
      if (group && all[group]?.length) {
        title = testTitle(group); back = '/moe/history/';
        const list = all[group];
        if (ref === 'compare' && list.length > 1) {
          title = 'Сравнение'; lead = testTitle(group);
          html = `<p class="sh-note">Сравниваются результаты одного теста. Дата и балл сохранены; расшифровка восстановлена по текущему тексту теста.</p><div class="mine-compare">${[0, 1].map((n) => `<label>${n ? 'Позже' : 'Раньше'}<select class="field" data-compare="${n}">${list.map((x, i) => `<option value="${i}" ${i === list.length - 2 + n ? 'selected' : ''}>${mineDate(x.t)} · ${x.v}</option>`).join('')}</select></label>`).join('')}</div><div data-comparison></div>`;
          bind('[data-compare]', () => {
            const selects = $$('[data-compare]', host), a = +selects[0].value, b = +selects[1].value;
            selects.forEach((s, i) => $$('option', s).forEach(o => { o.disabled = +o.value === +(selects[1 - i].value); }));
            if (a === b) { $('[data-comparison]', host).textContent = 'Выбери разные результаты.'; return; }
            const [early, late] = [list[a], list[b]].sort((x, y) => x.t - y.t), diff = late.v - early.v;
            $('[data-comparison]', host).innerHTML = `<div class="mine-compare"><section>${result(group, early)}</section><section>${result(group, late)}</section></div><p class="mine-delta">${diff ? `Балл ${diff > 0 ? 'вырос' : 'снизился'} на ${Math.abs(diff)}` : 'Балл не изменился'}</p><p class="sh-note">Это изменение результатов теста. Оно само по себе не говорит об улучшении или ухудшении здоровья.</p>`;
          });
        } else {
          const x = list.find((x, i) => mineRecordRef(x, i) === ref);
          html = x ? result(group, x) + '<p class="sh-note">Расшифровка восстановлена по текущему тексту теста. Ответы на вопросы не сохранены.</p>' + (TESTS[group] ? mineButton(`data-retest="${group}"`, 'Пройти ещё раз', true) : add('needs', 'Пройти ещё раз')) : empty('Результат не найден', 'Возможно, он был удалён.', 'data-history-home', 'В историю');
          bind('[data-retest]', b => { mineSnapshot(); openTest(b.dataset.retest); });
        }
      } else if (keys.length) {
        html = keys.map(k => { const list = all[k].map((x, i) => ({ x, i })).sort((a, b) => b.x.t - a.x.t); return `<section class="mine-history-group"><h2>${esc(testTitle(k))}</h2>${list.slice(0, 3).map(({x, i}) => mineLink(`/moe/history/${k}/${mineRecordRef(x, i)}/`, interpretation(k, x).title, `${mineDate(x.t)} · ${x.v} балл`, 'needs')).join('')}${list.length > 3 ? `<details data-history="${k}" ${view.open?.includes(k) ? 'open' : ''}><summary>Все результаты (${list.length})</summary>${list.slice(3).map(({x, i}) => mineLink(`/moe/history/${k}/${mineRecordRef(x, i)}/`, interpretation(k, x).title, `${mineDate(x.t)} · ${x.v} балл`, 'needs')).join('')}</details>` : ''}${list.length > 1 ? mineLink(`/moe/history/${k}/compare/`, 'Сравнить результаты', '', 'needs') : ''}</section>`; }).join('');
      } else html = empty('Пока нет результатов', 'Здесь появятся результаты пройденных тестов.', 'data-tests-home', 'Перейти к тестам');
    } else if (page === 'saved') {
      title = 'Сохранённое';
      const block = MINE_BLOCKS.find(b => b.key === group);
      if (!group) {
        const blocks = MINE_BLOCKS.filter(b => mineCount(b) > 0 || (b.key === 'wave' && jget('vdoh-fund', 0)));
        html = blocks.map(b => mineLink(`/moe/saved/${b.key}/`, b.key === 'letter' ? 'Сохранённые письма' : b.key === 'plan_' ? 'План на трудные дни' : b.t, '', b.pid, mineCount(b))).join('');
        if (jget('vdoh-deferred', []).some(x => !+x.sum)) html += mineLink('/moe/saved/tasks/', 'Отложенные дела', '', 'one', jget('vdoh-deferred', []).filter(x => !+x.sum).length);
        if (!html) html = empty('Пока нет сохранённого', 'Материалы из практик будут ждать тебя здесь.', 'data-go-practices', 'К практикам');
      } else if (block || group === 'tasks') {
        const b = block ? { ...block, pid: group === 'wave' ? 'purchase' : block.pid } : { key: 'tasks', pid: 'wave', t: 'Отложенные дела' }, key = mineKey[group] || 'vdoh-deferred';
        title = group === 'letter' ? 'Сохранённые письма' : group === 'plan_' ? 'План на трудные дни' : b.t;
        back = '/moe/saved/';
        if (['plan_', 'pleasant_', 'support_'].includes(group)) {
          const material = jget(key, null), draft = jget('vdoh-drafts', {})[group];
          if (ref === 'edit') {
            title = group === 'support_' ? 'Изменить карту' : 'Изменить план'; back = `/moe/saved/${group}/`;
            html = mineEditor(group, key, material || {}, draft, actions);
          } else if (material) {
            lead = `Сохранено ${mineDate(material.t)}`;
            if (group === 'plan_') html = planHTML(material).replace(/<div class="plan-part"><h3>Если совсем тяжело[\s\S]*?<\/div>/, '') + mineButton('data-share-plan', 'Поделиться планом');
            else if (group === 'support_') html = Object.entries(supportGroups).map(([k, t]) => material[k]?.filter(Boolean).length ? `<section class="mine-part"><h2>${t}</h2><ul>${material[k].filter(Boolean).map(x => `<li>${esc(x)}</li>`).join('')}</ul></section>` : '').join('');
            else html = `<div class="mine-plan-items">${material.items.map((x, i) => `<button class="mine-check" type="button" data-plan-check="${i}" aria-pressed="${!!x.done}"><span aria-hidden="true">${x.done ? '✓' : ''}</span>${esc(x.t)}</button>`).join('')}</div>${material.mood !== undefined ? `<p class="sh-note">Настроение при составлении: ${esc(material.mood)}</p>` : ''}`;
            html += mineLink(`/moe/saved/${group}/edit/`, group === 'support_' ? 'Изменить карту' : 'Изменить план', '', b.pid);
            if (draft) html += mineDraftBanner(group, `/moe/saved/${group}/edit/`);
            bind('[data-share-plan]', () => sharePlan(material));
            bind('[data-plan-check]', el => { const m = jget(key, null); if (!m?.items[+el.dataset.planCheck]) return; m.items[+el.dataset.planCheck].done = !m.items[+el.dataset.planCheck].done; if (mineSave(key, m)) renderMine(host); });
          } else html = empty('Пока нет записи', 'Создай материал в практике.', `data-launch="${b.pid}"`, 'Открыть практику');
        } else if (['focus_', 'contact'].includes(group)) {
          html = `${group === 'focus_' ? `<div class="mine-plant" aria-hidden="true">${glyphSVG(GLYPH.focus)}</div>` : ''}<p class="mine-score">${jget(key, 0)}</p><p class="sh-lead">${group === 'focus_' ? 'Завершённые фокус-сессии' : 'Шаги, которые ты отметила как сделанные'}</p>${add(b.pid, group === 'focus_' ? 'Начать фокус-сессию' : 'Выбрать новый шаг')}`;
        } else {
          const list = jget(key, []), entries = list.map((x, i) => ({x, i})).filter(({x}) => group === 'wave' ? +x.sum > 0 : group === 'tasks' ? !+x.sum : true);
          entries.sort((a, c) => ['future_', 'worry_', 'wave', 'tasks'].includes(group) ? ((+(a.x.at || a.x.until) > Date.now()) - (+(c.x.at || c.x.until) > Date.now()) || +(a.x.at || a.x.until) - +(c.x.at || c.x.until)) : +(c.x.t || 0) - +(a.x.t || 0));
          const selected = entries.find(({x, i}) => mineRecordRef(x, i) === ref);
          if (ref) {
            back = `/moe/saved/${group}/`;
            if (!selected) html = '<p class="sh-lead">Запись не найдена.</p>';
            else {
              const {x, i} = selected; lead = typeof x === 'object' ? mineDate(x.t) : '';
              if (group === 'future_') {
                title = x.at <= Date.now() ? 'Письмо себе' : 'Запечатанное письмо';
                html = `<p class="sh-lead">Открытие ${mineDate(x.at)}</p>${x.at <= Date.now() ? mineText(x.text) + mineButton(`data-delete="${i}"`, 'Удалить письмо') : '<p class="sh-note">До даты открытия текст письма скрыт.</p>'}`;
              } else if (group === 'worry_') {
                title = 'Отложенная мысль'; html = mineText(x.text) + `<h2>Вернуться ${x.at <= Date.now() ? 'сейчас' : 'позже'}</h2><p class="saved-date">${mineDate(x.at)}</p>` + (x.at <= Date.now() ? mineButton(`data-analyse="${i}"`, 'Разобрать', true) + mineButton(`data-release="${i}"`, 'Уже не тревожит') : '<p class="sh-note">Ты выбрала время для этой мысли. Пока можно оставить её здесь.</p>');
                bind('[data-analyse]', () => { worrySeed = { text: x.text, record: JSON.stringify(x) }; mineLaunch('thought'); });
                bind('[data-release]', () => mineDelete(key, i, false, () => mineBack(back)));
              } else if (group === 'draw_') html = mineDrawing(x) + `<a class="btn btn-primary btn-wide" href="${mineImage(x.img)}" download="vdoh-drawing-${+x.t || 0}.jpg">Сохранить на устройство</a>` + mineButton(`data-delete="${i}"`, 'Удалить рисунок');
              else if (group === 'letter') { title = x.to || 'Письмо'; html = mineText(x.text) + mineButton(`data-delete="${i}"`, 'Удалить письмо'); }
              else if (group === 'thoughts') html = [['sit','Ситуация'],['th','Мысль'],['feel','Чувство'],['before','Сила чувства до'],['after','Сила чувства после'],['pro','Факты за'],['con','Факты против'],['bal','Взвешенный взгляд']].map(([k,t]) => x[k] !== undefined && x[k] !== '' ? `<section class="mine-part"><h2>${t}</h2>${mineText(Array.isArray(x[k]) ? x[k].join('\n') : x[k])}</section>` : '').join('') + mineButton(`data-delete="${i}"`, 'Удалить');
              else if (group === 'bodymap') html = `<div class="mine-bodymaps">${[false,true].map(back => figureSVG({back,zones:Object.keys(x.m || {})}).replace(/class="zone"/g, 'class="zone marked"').replace(/ role="button" tabindex="0"/g,'')).join('')}</div>` + Object.entries(x.m || {}).map(([z,t]) => mineText(`${ZONES[z]?.n || z} — ${t}`)).join('') + mineButton(`data-delete="${i}"`, 'Удалить');
              else if (group === 'values') html = `<h2>${esc(x.sphere || '')}</h2>${mineText(x.step || 'Шаг не указан')}${mineRadar(x.v || [])}` + mineButton(`data-delete="${i}"`, 'Удалить');
              else html = mineText(JSON.stringify(x));
              bind('[data-delete]', () => mineDelete(key, i, true, () => mineBack(back)));
            }
          } else {
            if (group === 'future_') lead = 'Твои письма себе. До даты открытия текст письма скрыт.';
            if (group === 'wave') html += `<p class="mine-score">${jget('vdoh-fund', 0).toLocaleString('ru-RU')} ₽</p><p class="sh-note">Сумма покупок, от которых ты отказалась</p>`;
            if (group === 'draw_') html += `<div class="mine-gallery">${entries.map(({x,i}) => `<a href="/moe/saved/${group}/${mineRecordRef(x,i)}/" data-moe="/moe/saved/${group}/${mineRecordRef(x,i)}/">${mineDrawing(x)}<small>${mineDate(x.t)}</small></a>`).join('')}</div>`;
            else if (['voice','good3_','wave','tasks','evening_'].includes(group)) {
              const limit = group === 'good3_' ? +(view.more || 10) : entries.length;
              html += `<div data-good-list>${entries.slice(0,limit).map(({x,i}) => {
                if (group === 'voice') return `<section class="mine-part">${mineText(x)}<button class="link-btn" data-copy-phrase="${i}">Скопировать</button> <button class="link-btn" data-remove="${i}">Удалить</button></section>`;
                if (group === 'good3_') return `<section class="mine-part">${dated(x)}${(x.items || []).map(mineText).join('')}<button class="link-btn" data-remove="${i}">Удалить запись</button></section>`;
                if (group === 'evening_') return `<section class="mine-part">${dated(x)}${(x.done || []).map(mineText).join('')}${x.tomorrow ? `<h2>Завтра</h2>${mineText(x.tomorrow)}` : ''}</section>`;
                return `<section class="mine-part"><h2>${esc(x.what || 'Отложенное дело')}</h2>${group === 'wave' ? `<p>${+x.sum} ₽</p>` : ''}<p class="saved-date">Окончание паузы ${mineDate(x.until)}</p>${x.until <= Date.now() ? `<div class="mine-equal">${mineButton(`data-purchase="${i}" data-skip="0"`, 'Всё ещё нужно')}${mineButton(`data-purchase="${i}" data-skip="1"`, 'Уже не нужно')}</div>` : ''}</section>`;
              }).join('')}</div>`;
              if (group === 'good3_' && limit < entries.length) html += `<button class="link-btn" data-good-more data-limit="${limit}">Показать ещё</button>`;
              bind('[data-good-more]', el => { view.more = +el.dataset.limit + 10; mineViews.set(history.state?.moeId, view); renderMine(host); });
              bind('[data-copy-phrase]', el => { navigator.clipboard?.writeText(list[+el.dataset.copyPhrase]).then(() => toast('Скопировано.'), () => toast('Не получилось скопировать.')); });
              bind('[data-remove]', el => mineDelete(key, +el.dataset.remove));
              bind('[data-purchase]', el => {
                const current = jget(key, []), index = +el.dataset.purchase, item = current[index], fund = jget('vdoh-fund',0); if (!item) return;
                current.splice(index,1); const change = el.dataset.skip === '1' ? (+item.sum || 0) : 0;
                if (!mineTransaction({[key]:JSON.stringify(current),'vdoh-fund':JSON.stringify(fund+change)})) return;
                renderMine(host); toast('Отмечено.', {label:'Отменить',run:()=>{ const now=jget(key,[]); now.splice(Math.min(index,now.length),0,item); if(mineTransaction({[key]:JSON.stringify(now),'vdoh-fund':JSON.stringify(jget('vdoh-fund',0)-change)})) renderMine(host); }});
              });
            } else html += entries.map(({x,i}) => mineLink(`/moe/saved/${group}/${mineRecordRef(x,i)}/`, group === 'future_' ? `Написано ${mineDate(x.t)}` : group === 'letter' ? x.to || 'Письмо' : group === 'worry_' ? x.text : group === 'thoughts' ? x.th : group === 'values' ? `${x.sphere || ''} · ${x.step || 'Шаг не указан'}` : group === 'bodymap' ? Object.entries(x.m || {}).map(([z,t]) => `${ZONES[z]?.n || z} — ${t}`).join(', ') : 'Запись', ['future_','worry_'].includes(group) ? `${x.at <= Date.now() ? 'Можно вернуться' : 'Открытие'} · ${mineDate(x.at)}` : mineDate(x.t), b.pid)).join('');
            if (!entries.length && group !== 'wave') html += '<p class="sh-lead">Пока нет записей. Новая запись появится после сохранения в практике.</p>';
            html += add(b.pid, ({future_:'Написать ещё письмо',worry_:'Отложить ещё мысль',draw_:'Нарисовать ещё',good3_:'Добавить запись',thoughts:'Разобрать новую мысль',voice:'Добавить фразу',letter:'Написать ещё письмо',bodymap:'Создать новую карту',values:'Пройти ещё раз',wave:'Отложить ещё покупку'})[group] || 'Открыть практику');
          }
        }
      } else html = '<p>Такого раздела нет.</p>';
    } else if (page === 'notes') {
      title = 'Заметки'; const list = jget('vdoh-notes', []), note = list.find(x => x.id === group), draftId = `note-${group || 'new'}`;
      if (group === 'new' || ref === 'edit') {
        title = group === 'new' ? 'Новая заметка' : 'Изменить заметку'; back = note ? `/moe/notes/${note.id}/` : '/moe/notes/';
        html = mineEditor(draftId, 'vdoh-notes', note || {}, jget('vdoh-drafts',{})[draftId], actions);
      } else if (note) {
        title = 'Заметка'; lead = `Изменено ${mineDate(note.updated || note.t)}`; back='/moe/notes/';
        html = mineText(note.text) + `<div class="mine-note-actions">${mineButton(`data-moe="/moe/notes/${note.id}/edit/" data-focus-key="/moe/notes/${note.id}/edit/"`, ICON.edit + 'Изменить')}${mineButton('data-delete-note', CLOSE_ICO + 'Удалить')}</div>`;
        const draft=jget('vdoh-drafts',{})[draftId]; if(draft) html+=mineDraftBanner(draftId,`/moe/notes/${note.id}/edit/`);
        bind('[data-delete-note]',()=>mineDelete('vdoh-notes',list.indexOf(note),true,()=>mineBack('/moe/notes/')));
      } else {
        html = list.length ? '<div class="mine-notes-list">' + list.slice().sort((a,b)=>(b.updated || b.t)-(a.updated || a.t)).map(x=>mineLink(`/moe/notes/${x.id}/`,x.text,mineDate(x.updated || x.t),'notes')).join('') + '</div>' : empty('Пока нет заметок','Здесь можно записать то, что хочется сохранить.','data-new-note','Новая заметка');
        if(list.length) html+=mineButton('data-new-note','Новая заметка',true);
        if(jget('vdoh-drafts',{})['note-new']) html+=mineDraftBanner('note-new','/moe/notes/new/');
        bind('[data-new-note]',()=>mineGo('/moe/notes/new/'));
      }
    } else if (page === 'data') {
      title='Управление данными';
      html=`<p class="sh-lead">Данные хранятся в этом браузере на этом устройстве. Для переноса сохрани копию в файл. Другой человек с доступом к устройству может увидеть записи. Локальные данные не зашифрованы.</p>${mineButton('data-export','Сохранить в файл')}${mineButton('data-import','Загрузить из файла')}<input type="file" accept="application/json,.json" data-file hidden><section class="mine-part"><h2>Скрытые практики</h2>${Hidden.list.map(id=>byId[id] ? `<p>${esc(byId[id].title)} <button class="link-btn" data-unhide="${id}">Вернуть</button></p>` : '').join('') || '<p>Скрытых практик нет.</p>'}</section><section class="mine-part"><h2>Удалить все данные</h2><p class="sh-note">Удалятся записи, черновики, избранное и настройки «Вдоха». Можно сначала сохранить копию. История браузера останется.</p>${mineButton('data-wipe','Стереть все данные «Вдоха»')}</section>`;
      bind('[data-export]',mineExport); bind('[data-import]',()=>$('[data-file]',host).click()); bind('[data-unhide]',el=>Hidden.toggle(el.dataset.unhide));
      bind('[data-wipe]',async()=>{if(!confirm('Стереть все данные «Вдоха» навсегда? Если нужна копия, нажми «Отмена» и сохрани в файл.'))return;
        try {for(const k of vdohKeys()) {localStorage.removeItem(k);if(localStorage.getItem(k)!==null)throw Error();} if(typeof sessionStorage!=='undefined')for(let i=sessionStorage.length-1;i>=0;i--){const k=sessionStorage.key(i);if(k?.startsWith('vdoh-'))sessionStorage.removeItem(k);} if(window.caches) for(const k of await caches.keys())if(/^vdoh-/.test(k))await caches.delete(k); if(navigator.serviceWorker)for(const r of await navigator.serviceWorker.getRegistrations())if(new URL(r.active?.scriptURL || r.waiting?.scriptURL || r.installing?.scriptURL || location.origin).pathname==='/sw.js')await r.unregister(); toast('Данные «Вдоха» удалены.'); location.replace('/moe/');}catch(e){toast('Не удалось полностью удалить данные. Попробуй ещё раз.');}});
    } else html='<p class="sh-lead">Такого раздела нет.</p>';
    const diarySurface = page === 'diary' && group && group !== 'history';
    host.innerHTML=`<div class="screen mine-screen">${back ? `<button type="button" class="mine-back" data-mine-back="${back}">${ICON.prev}Назад</button>` : ''}${diarySurface ? '<section class="diary-entry-screen">' : ''}<h1 class="sh-h" data-focus>${esc(title)}</h1>${lead ? `<p class="${page === 'notes' ? 'saved-date' : 'sh-lead'}">${esc(lead)}</p>` : ''}${html}${diarySurface ? '</section>' : ''}</div>`;
    $$('[data-moe]',host).forEach(el=>el.addEventListener('click',e=>{if(!useAppLink(e,el))return; if(el.dataset.moe==='/#practices'){mineSnapshot();pick.active=false;renderPick();shelfKey='fav';renderShelves();scrollToId('practices');}else mineGo(el.dataset.moe);}));
    $$('[data-launch]',host).forEach(el=>el.addEventListener('click',()=>mineLaunch(el.dataset.launch)));
    $$('[data-mine-back]',host).forEach(el=>el.addEventListener('click',()=>mineBack(el.dataset.mineBack)));
    $$('[data-discard-draft]',host).forEach(el=>el.addEventListener('click',()=>{const drafts=jget('vdoh-drafts',{});delete drafts[el.dataset.discardDraft];if(mineSave('vdoh-drafts',drafts))renderMine(host);}));
    $$('[data-tests-home]',host).forEach(el=>el.addEventListener('click',()=>{mineSnapshot();goTests();}));
    $$('[data-history-home]',host).forEach(el=>el.addEventListener('click',()=>mineGo('/moe/history/')));
    $$('[data-go-practices]',host).forEach(el=>el.addEventListener('click',()=>{mineSnapshot();goPractices();}));
    for(const [selector,fn] of actions) $$(selector,host).forEach(el=>el.addEventListener(selector==='[data-compare]'?'change':'click',()=>fn(el)));
    const diary=$('[data-diary]',host);if(diary)bindDiary(diary,group,ref,view);
    if(page==='data') $('[data-file]',host).addEventListener('change',mineImport);
    if($('[data-compare]',host)) actions.find(([s])=>s==='[data-compare]')[1]();
    if($('[data-editor]',host)) mineBindEditor(host);
    if(view.y!==undefined) requestAnimationFrame(()=>{window.scrollTo({top:view.y,behavior:'instant'});if(view.focus)$$('[data-focus-key]',host).find(x=>x.dataset.focusKey===view.focus)?.focus({preventScroll:true});});
  }
  const mineRecordRef = (x,i) => {
    if (isObj(x) && typeof x.id === 'string' && /^[a-zA-Z0-9_-]+$/.test(x.id)) return x.id;
    let hash = 2166136261;
    for (const c of JSON.stringify(isObj(x) ? Object.fromEntries(Object.entries(x).filter(([k])=>k!=='seen')) : x)) { hash ^= c.charCodeAt(0); hash = Math.imul(hash, 16777619); }
    return `r${isObj(x) ? +x.t || +x.at || +x.until || 0 : 0}-${(hash >>> 0).toString(36)}`;
  };
  const mineImage = src => typeof src==='string' && /^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(src) ? src : '';
  const mineDrawing = x => mineImage(x.img) ? `<img class="mine-drawing" src="${mineImage(x.img)}" alt="Сохранённый рисунок">` : '<p>Не удалось прочитать рисунок.</p>';
  function mineRadar(v) {
    const names=['Близкие','Работа и учёба','Здоровье','Отдых и радость','Рост и смыслы'],point=(i,r)=>{const a=-Math.PI/2+i*2*Math.PI/5;return `${(100+r*Math.cos(a)).toFixed(1)},${(100+r*Math.sin(a)).toFixed(1)}`;};
    return `<svg class="radar done" viewBox="0 0 200 200" role="img" aria-label="Оценки пяти сфер">${[26,52,78].map(r=>`<polygon class="r-grid" points="${names.map((_,i)=>point(i,r)).join(' ')}"/>`).join('')}<polygon class="r-val" points="${names.map((_,i)=>point(i,8+Math.max(0,Math.min(10,+v[i] || 0))*7)).join(' ')}"/></svg><ul>${names.map((n,i)=>`<li>${n}: ${v[i]===undefined?'Не указано':esc(v[i])}</li>`).join('')}</ul>`;
  }
  const mineDraftBanner=(id,path)=>`<aside class="mine-draft"><p>Есть незавершённое редактирование.</p>${mineLink(path,'Продолжить редактирование','','letter')}<button class="link-btn" data-discard-draft="${id}">Удалить черновик</button></aside>`;
  function mineEditor(id,key,material,draft,actions) {
    const value=draft?.value || JSON.parse(JSON.stringify(material));
    let fields='';
    if(key==='vdoh-notes')fields=`<textarea id="mineNote" class="field" aria-label="Текст заметки" data-note-text rows="10">${esc(value.text || '')}</textarea>`;
    else {
      const groups=id==='plan_' ? mineGroups : id==='support_' ? supportGroups : {items:'Дела'};
      fields=Object.entries(groups).map(([k,t])=>`<section class="mine-part"><h2>${t}</h2>${k==='why' ? `<textarea class="field" data-editor-why rows="4">${esc(value.why || '')}</textarea>` : `<div data-editor-list="${k}">${(value[k] || []).map((x,i)=>mineEditorRow(k,x,i)).join('')}</div><button class="link-btn" data-editor-add="${k}">Добавить ${k==='items'?'дело':'пункт'}</button>`}</section>`).join('');
    }
    return `<div data-editor data-draft-id="${id}" data-save-key="${key}" data-material-id="${esc(material.id || '')}">${fields}<p class="sh-note" data-draft-status>Материал обновится только после сохранения.</p>${mineButton('data-editor-save',key==='vdoh-notes'?'Сохранить':'Сохранить изменения',true)}</div>`;
  }
  const mineEditorRow=(k,x,i)=>`<div class="mine-edit-row" data-editor-row data-done="${!!x?.done}" data-original="${i}"><input class="field" aria-label="${esc(k==='items'?'Дело':mineGroups[k] || supportGroups[k])}" value="${esc(isObj(x)?x.t:x)}"><button type="button" class="icon-btn" data-editor-remove aria-label="Удалить пункт">${CLOSE_ICO}</button></div>`;
  function mineBindEditor(host) {
    const editor=$('[data-editor]',host),id=editor.dataset.draftId,key=editor.dataset.saveKey;
    const initial = jget('vdoh-drafts',{})[id]?.value || (key==='vdoh-notes' ? jget(key,[]).find(x=>x.id===editor.dataset.materialId) || {} : jget(key,{}));
    const noteField=$('[data-note-text]',editor), whyField=$('[data-editor-why]',editor);
    if(noteField)noteField.value=initial.text || '';if(whyField)whyField.value=initial.why || '';
    const read=()=>{if(key==='vdoh-notes')return {id:editor.dataset.materialId || '',text:$('[data-note-text]',editor).value};const material=jget(key,{}),v={...material};$$('[data-editor-list]',editor).forEach(box=>{v[box.dataset.editorList]=$$('[data-editor-row]',box).map(row=>box.dataset.editorList==='items'?{t:$('input',row).value,done:row.dataset.done==='true'}:$('input',row).value);});if($('[data-editor-why]',editor))v.why=$('[data-editor-why]',editor).value;return v;};
    const saveDraft=()=>{const drafts=jget('vdoh-drafts',{});drafts[id]={v:1,t:Date.now(),value:read()};const ok=mineSave('vdoh-drafts',drafts);$('[data-draft-status]',editor).textContent=ok?'Черновик сохранён на этом устройстве. Материал ещё не изменён.':'Черновик не сохранён. Оставь этот экран открытым и попробуй ещё раз.';return ok;};
    editor.addEventListener('input',saveDraft);
    editor.addEventListener('click',e=>{const add=e.target.closest('[data-editor-add]'),remove=e.target.closest('[data-editor-remove]');if(add){const box=$$('[data-editor-list]',editor).find(x=>x.dataset.editorList===add.dataset.editorAdd);box.insertAdjacentHTML('beforeend',mineEditorRow(add.dataset.editorAdd,'',-1));$('input',box.lastElementChild).focus();saveDraft();}else if(remove){remove.closest('[data-editor-row]').remove();saveDraft();}});
    $('[data-editor-save]',editor).addEventListener('click',()=>{let v=read();if(key==='vdoh-notes'){if(!v.text.trim()){toast('Добавь текст. Пустая заметка не сохранена.');return;}const notes=jget(key,[]),i=notes.findIndex(x=>x.id===v.id),now=Date.now();v={...(i>=0?notes[i]:{}),...v,id:v.id || `n${now}-${Math.random().toString(36).slice(2,9)}`,v:1,source:'note',t:i>=0?notes[i].t:now,updated:now};if(i>=0)notes[i]=v;else notes.unshift(v);const drafts=jget('vdoh-drafts',{});delete drafts[id];if(!mineTransaction({[key]:JSON.stringify(notes),'vdoh-drafts':JSON.stringify(drafts)}))return;mineGo(`/moe/notes/${v.id}/`);}
      else {Object.keys(v).forEach(k=>{if(Array.isArray(v[k]))v[k]=v[k].filter(x=>isObj(x)?String(x.t).trim():String(x).trim());});v.t=Date.now();v.v=1;v.source=id;const drafts=jget('vdoh-drafts',{});delete drafts[id];if(!mineTransaction({[key]:JSON.stringify(v),'vdoh-drafts':JSON.stringify(drafts)}))return;mineBack(`/moe/saved/${id}/`);}toast('Сохранено.');});
  }
  async function mineExport() {
    const data={app:'vdoh',v:1,t:Date.now(),items:{}};vdohKeys().forEach(k=>data.items[k]=store.get(k));
    const blob=new Blob([JSON.stringify(data)],{type:'application/json'}),name=`vdoh-moe-${new Date().toISOString().slice(0,10)}.json`;
    try {if(window.showSaveFilePicker){const handle=await window.showSaveFilePicker({suggestedName:name,types:[{description:'JSON',accept:{'application/json':['.json']}}]});const writable=await handle.createWritable();await writable.write(blob);await writable.close();toast('Файл сохранён.');return;}
      const file=typeof File==='function'?new File([blob],name,{type:'application/json'}):null;
      if(file && navigator.canShare?.({files:[file]}) && /android|iphone|ipad/i.test(navigator.userAgent)){await navigator.share({files:[file],title:'Вдох — мои данные'});return;}
      const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=name;document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),2000);toast('Запрошено скачивание. Проверь файл в загрузках браузера.');
    }catch(e){if(e.name!=='AbortError')toast('Не получилось сохранить файл. Попробуй ещё раз.');}
  }
  async function mineImport(e) {
    const input=e.currentTarget,file=input.files[0];input.value='';if(!file)return;
    try {if(file.size>32*1024*1024)throw Error();const data=JSON.parse(await file.text());if(!isObj(data)||data.app!=='vdoh'||![1].includes(data.v)||!isObj(data.items))throw Error();const entries=Object.entries(data.items);if(!entries.length || entries.some(([k,v])=>!/^vdoh-[a-z0-9-]+$/.test(k)||typeof v!=='string'))throw Error();
      const jsonKeys=['vdoh-notes','vdoh-drafts','vdoh-results','vdoh-diary','vdoh-fund',...Object.values(mineKey),'vdoh-fav','vdoh-hidden','vdoh-movement-sessions'];
      for(const [k,v] of entries)if(jsonKeys.includes(k)){const parsed=JSON.parse(v);if(k==='vdoh-notes' && (!Array.isArray(parsed)||parsed.some(x=>!isObj(x)||typeof x.id!=='string'||typeof x.text!=='string')))throw Error();if(['vdoh-drafts','vdoh-diary','vdoh-results','vdoh-support','vdoh-plan','vdoh-plan-hard'].includes(k)&&!isObj(parsed))throw Error();if(['vdoh-fav','vdoh-hidden','vdoh-notes','vdoh-future','vdoh-worries','vdoh-drawings','vdoh-good','vdoh-voice','vdoh-letters','vdoh-bodymaps','vdoh-thoughts','vdoh-values','vdoh-deferred','vdoh-evenings'].includes(k)&&!Array.isArray(parsed))throw Error();}
      for (const [k, raw] of entries) {
        if (!jsonKeys.includes(k)) continue;
        const value = JSON.parse(raw);
        const strings = a => Array.isArray(a) && a.every(x => typeof x === 'string');
        const number = x => (typeof x === 'number' || typeof x === 'string') && Number.isFinite(+x);
        const objects = a => Array.isArray(a) && a.every(isObj);
        let valid = true;
        if (['vdoh-fav','vdoh-hidden','vdoh-voice'].includes(k)) valid = strings(value);
        else if (k === 'vdoh-notes') valid = objects(value) && value.every(x => /^[a-zA-Z0-9_-]+$/.test(x.id) && typeof x.text === 'string') && new Set(value.map(x=>x.id)).size === value.length;
        else if (k === 'vdoh-drafts') valid = isObj(value) && Object.values(value).every(x => isObj(x) && isObj(x.value));
        else if (k === 'vdoh-results') valid = isObj(value) && Object.values(value).every(a => objects(a) && a.every(x => number(x.t) && number(x.v)));
        else if (k === 'vdoh-movement-sessions') valid = objects(value) && value.every(x => typeof x.id === 'string' && ['stretching', 'charge'].includes(x.type) && diaryValidDate(x.date) && Number.isFinite(x.t)) && new Set(value.map(x => x.id)).size === value.length;
        else if (k === 'vdoh-diary') valid = isObj(value) && Object.values(value).every(isObj);
        else if (k === 'vdoh-plan') valid = isObj(value) && objects(value.items) && value.items.every(x=>typeof x.t==='string');
        else if (k === 'vdoh-plan-hard') valid = isObj(value) && ['signs','self','people','pros','safe'].every(k=>value[k]===undefined || strings(value[k]));
        else if (k === 'vdoh-support') valid = isObj(value) && ['people','places','acts','things'].every(k=>value[k]===undefined || strings(value[k]));
        else if (['vdoh-plants','vdoh-contacts','vdoh-fund'].includes(k)) valid = number(value) && +value>=0;
        else if (k === 'vdoh-future' || k === 'vdoh-worries') valid = objects(value) && value.every(x=>typeof x.text==='string' && number(x.at) && number(x.t));
        else if (k === 'vdoh-drawings') valid = objects(value) && value.every(x=>number(x.t) && !!mineImage(x.img));
        else if (k === 'vdoh-good') valid = objects(value) && value.every(x=>number(x.t) && strings(x.items));
        else if (k === 'vdoh-deferred') valid = objects(value) && value.every(x=>typeof x.what==='string' && number(x.until) && (x.sum===undefined || number(x.sum)));
        else if (k === 'vdoh-letters') valid = objects(value) && value.every(x=>typeof x.text==='string' && typeof x.to==='string' && number(x.t));
        else if (k === 'vdoh-bodymaps') valid = objects(value) && value.every(x=>number(x.t) && isObj(x.m) && Object.values(x.m).every(x=>typeof x==='string'));
        else if (k === 'vdoh-values') valid = objects(value) && value.every(x=>number(x.t) && Array.isArray(x.v) && x.v.every(number));
        else if (k === 'vdoh-thoughts' || k === 'vdoh-evenings') valid = objects(value) && value.every(x=>number(x.t));
        if (!valid) throw Error('shape');
      }
      if(!confirm(`Будут заменены данные следующих ключей:\n${entries.map(([k])=>k).join('\n')}\n\nЗаписи не объединяются. Ключи, которых нет в файле, останутся. Продолжить?`))return;
      if(!mineTransaction(Object.fromEntries(entries)))return;toast('Данные загружены. Обновляю страницу…');setTimeout(()=>location.replace('/moe/'),1200);
    }catch(error){toast('Не удалось прочитать файл «Вдоха». Данные не изменены.');}
  }

  $$('[data-mine]').forEach(b => b.addEventListener('click', e => { if (useAppLink(e, b)) closeMenuThen(openMine); }));
  const mineRefresh = () => { if (mineOpen && !ui.sheetOpen) renderMine(minePage); };
  Fav.on(mineRefresh); Hidden.on(mineRefresh);

  const telify = s => esc(s).replace(/(\+?\d[\d\s()-]{5,}\d)/g, m => `<a href="tel:${m.replace(/[^\d+]/g, '')}">${m}</a>`);
  function planHTML(m) {
    const part = (t, l) => (l && l.filter(Boolean).length) ? `<div class="plan-part"><h3>${t}</h3><ul>${l.filter(Boolean).map(x => `<li>${telify(x)}</li>`).join('')}</ul></div>` : '';
    return `<div class="plan">${part('Мои ранние сигналы', m.signs)}${part('Что помогает самостоятельно', m.self)}${part('Кому позвонить или написать', m.people)}${part('Специалисты и службы', m.pros)}${part('Как сделать обстановку безопаснее', m.safe)}
      ${m.why ? `<div class="plan-part plan-why"><h3>Ради чего держаться</h3><p>${esc(m.why)}</p></div>` : ''}
      <div class="plan-part"><h3>Если совсем тяжело</h3><ul><li>Позвони: <a href="tel:112">112</a>, если есть угроза жизни.</li><li>Телефоны, где выслушают прямо сейчас, — внизу страницы «Вдоха».</li></ul></div></div>`;
  }
  Object.assign(FLOW_HOOK, {
    plan(st) { if (!jset('vdoh-plan-hard', { t: Date.now(), signs: st.signs || [], self: st.self || [], people: st.people || [], pros: st.pros || [], safe: st.safe || [], why: st.why || '' })) return false; toast('План сохранён. Он в «Моём» и на экране «Если накрыло».'); return true; },
    future(st) {
      const add = { 'Через месяц': 30, 'Через три месяца': 91, 'Через полгода': 182, 'Через год': 365 }[st.when] || 30;
      return jset('vdoh-future', [...jget('vdoh-future', []), { t: Date.now(), at: Date.now() + add * 864e5, text: st.text }]);
    }
  });
  const RENDERERS = { support: supportMapHTML, plan: planHTML };
  Object.assign(INTRO_EXTRA, {
    plan_() {
      const m = jget('vdoh-plan-hard', null);
      if (!m) return null;
      return { html: `<div class="saved"><h3 class="mini-h">Твой план от ${fmtDate(m.t)}</h3>${planHTML(m)}<button class="link-btn" type="button" data-share-plan>Поделиться планом</button></div>`,
        bind(s) { const b = $('[data-share-plan]', s); if (b) b.addEventListener('click', () => sharePlan(m)); } };
    },
    future_() {
      const l = jget('vdoh-future', []);
      if (!l.length) return null;
      const now = Date.now();
      return { html: `<div class="saved"><h3 class="mini-h">Письма в будущее</h3><ul class="saved-list">${l.map((x, i) => x.at <= now
          ? `<li><p class="saved-date">Написано ${fmtDate(x.t)}</p><details class="letter-open"><summary>Открыть письмо</summary><p class="saved-quote">${esc(x.text)}</p></details><button class="link-btn" type="button" data-fdel="${i}">Удалить</button></li>`
          : `<li class="sealed"><p>Запечатано до ${new Date(x.at).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' })}</p><p class="saved-date">Написано ${fmtDate(x.t)}</p></li>`).join('')}</ul></div>`,
        bind(s, redraw) { $$('[data-fdel]', s).forEach(b => b.addEventListener('click', () => { const l2 = jget('vdoh-future', []); l2.splice(+b.dataset.fdel, 1); jset('vdoh-future', l2); redraw(); })); } };
    },
    evening_() {
      const l = jget('vdoh-evenings', []);
      if (!l.length) return null;
      return { html: `<div class="saved"><h3 class="mini-h">Закрытые дни</h3><ul class="saved-list">${l.slice(0, 7).map(x => `<li><p class="saved-date">${fmtDate(x.t)}</p><p>${esc((x.done || []).join(' · '))}</p>${x.tomorrow ? `<p class="saved-date">Завтра: ${esc(x.tomorrow)}</p>` : ''}</li>`).join('')}</ul></div>`, bind() {} };
    }
  });
  function sharePlan(m) {
    const t = (h, l) => l && l.filter(Boolean).length ? `${h}:\n${l.filter(Boolean).map(x => '— ' + x).join('\n')}\n\n` : '';
    const text = `Мой план на трудные дни\n\n${t('Мои ранние сигналы', m.signs)}${t('Что помогает', m.self)}${t('Кому позвонить', m.people)}${t('Специалисты', m.pros)}${t('Безопасность', m.safe)}${m.why ? 'Ради чего держаться:\n' + m.why : ''}`;
    if (navigator.share) navigator.share({ title: 'Мой план на трудные дни', text }).catch(() => {});
    else navigator.clipboard.writeText(text).then(() => toast('План скопирован — его можно отправить близкому или врачу.'), () => toast('Не получилось скопировать.'));
  }
  MINE_BLOCKS.unshift(
    { key: 'plan_', pid: 'plan', t: 'Мой план на трудные дни', n: () => (jget('vdoh-plan-hard', null) ? 1 : 0) },
    { key: 'future_', pid: 'future', t: 'Письма в будущее', n: () => jget('vdoh-future', []).length }
  );
  MINE_BLOCKS.push({ key: 'evening_', pid: 'evening', t: 'Закрытые дни', n: () => jget('vdoh-evenings', []).length });
  setTimeout(() => {
    const due = jget('vdoh-future', []).filter(x => x.at <= Date.now() && !x.seen);
    if (due.length && !ui.sheetOpen) {
      jset('vdoh-future', jget('vdoh-future', []).map(x => x.at <= Date.now() ? { ...x, seen: true } : x));
      toast('Пришло письмо из прошлого — от тебя же.', { label: 'Прочитать', run: () => openPractice('future') });
    }
  }, 4200);

  for (const b of MINE_BLOCKS) {
    const introKey = b.key.endsWith('_') ? b.key : b.key;
    INTRO_EXTRA[introKey] = () => {
      if (!mineCount(b) && !(b.key === 'wave' && (jget('vdoh-fund',0) || jget('vdoh-deferred',[]).length))) return null;
      return { html: '<div class="saved"><h3 class="mini-h">' + esc(b.key === 'letter' ? 'Сохранённые письма' : b.t) + '</h3><button class="link-btn" type="button" data-view-saved>Открыть в «Моём»</button></div>', bind(s) { $('[data-view-saved]',s).addEventListener('click',()=>closeSheet(()=>mineGo('/moe/saved/' + b.key + '/'))); } };
    };
  }

  const MOOD7 = [[-3, 'тяжело'], [-2, 'плохо'], [-1, 'так себе'], [0, 'нормально'], [1, 'хорошо'], [2, 'очень хорошо'], [3, 'через край']];
  const SLEEP = ['меньше 5 ч', '5–6 ч', '7–8 ч', '9 ч и больше'];
  const ENERGY = ['Мало', 'Достаточно', 'Много'];
  const DIARY_FEEL = [['calm', 'Спокойствие'], ['joy', 'Радость'], ['anxious', 'Тревога'], ['sad', 'Грусть'], ['angry', 'Раздражение'], ['tired', 'Усталость'], ['unclear', 'Не понимаю, что чувствую'], ['overload', 'Перегрузка']];
  const dayKey = (d = new Date()) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const diaryDate = k => new Date(+k.slice(0, 4), +k.slice(5, 7) - 1, +k.slice(8, 10), 12);
  const diaryValidDate = k => /^\d{4}-\d{2}-\d{2}$/.test(k || '') && dayKey(diaryDate(k)) === k;
  const diaryLabel = (k, full = false) => diaryDate(k).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', ...(full ? { year: 'numeric', weekday: 'long' } : {}) });
  const diaryNumber = (v, min, max) => v !== null && v !== undefined && v !== '' && typeof v !== 'boolean' && Number.isFinite(+v) && +v >= min && +v <= max;
  const diaryMood = e => diaryNumber(e?.m, -3, 3) && Number.isInteger(+e.m) ? +e.m : null;
  const diaryEnergy = e => diaryNumber(e?.energy, 0, 2) && Number.isInteger(+e.energy) ? +e.energy : null;
  const diaryHours = e => diaryNumber(e?.sleepHours, 0, 24) ? +e.sleepHours : null;
  const diaryAnswer = (e, k) => diaryNumber(e?.[k], 0, 2) && Number.isInteger(+e[k]) ? +e[k] : null;
  const diaryAnswerText = (e, question) => diaryAnswer(e, question.k + 'Answer') !== null ? question.a[2 - diaryAnswer(e, question.k + 'Answer')] : '';
  const diaryLegacySleep = e => diaryNumber(e?.s, 0, 3) && Number.isInteger(+e.s) ? SLEEP[+e.s] : '';
  const diarySleepText = e => diaryHours(e) !== null ? `${diaryHours(e).toLocaleString('ru-RU')} ч` : diaryLegacySleep(e);
  const diaryFeelings = e => Array.isArray(e?.feelings) ? e.feelings.filter(k => DIARY_FEEL.some(([id]) => id === k)) : [];
  const diaryString = (e, k) => typeof e?.[k] === 'string' ? e[k] : '';
  const diaryDraftId = k => 'diary-' + k;
  const diaryURL = k => '/moe/diary/' + k + '/';
  const Diary = {
    all() { return Object.fromEntries(Object.entries(this.raw()).filter(([k, v]) => diaryValidDate(k) && isObj(v))); },
    raw() { return jget('vdoh-diary', {}); }
  };
  const MovementSessions = {
    all() {
      const seen = new Set();
      return jget('vdoh-movement-sessions', []).filter(x => {
        if (!isObj(x) || typeof x.id !== 'string' || !['stretching', 'charge'].includes(x.type) || !diaryValidDate(x.date) || !Number.isFinite(x.t) || seen.has(x.id)) return false;
        seen.add(x.id); return true;
      });
    },
    complete(practice, id) {
      const all = this.all();
      if (all.some(x => x.id === id)) return true;
      return jset('vdoh-movement-sessions', [...all, { v: 1, id, type: practice === 'stretch' ? 'stretching' : 'charge', date: dayKey(), t: Date.now() }]);
    },
    count(type, date) { return this.all().filter(x => x.type === type && (!date || x.date === date)).length; }
  };
  const diaryStats = { tab: 'records', days: 7, visible: { mood: true, energy: true, sleep: true }, date: dayKey() };
  let diaryEditor = null, diarySeed = null, diaryExit = null, diaryRestoringPop = false;
  function diaryAskLeave(run) {
    if (!diaryEditor?.dirty) { diaryEditor = null; run(); return; }
    if (diaryExit) return;
    const focus = document.activeElement, box = document.createElement('div');
    box.className = 'diary-exit'; box.innerHTML = '<section role="dialog" aria-modal="true" aria-labelledby="diaryExitTitle"><h2 id="diaryExitTitle">Запись ещё не сохранена</h2><p>Можно продолжить редактирование или выйти без сохранения.</p><button class="btn btn-primary btn-wide" type="button" data-diary-stay>Продолжить редактирование</button><button class="btn btn-ghost btn-wide" type="button" data-diary-leave>Выйти без сохранения</button></section>';
    document.body.appendChild(box);
    const surfaces = [$('.top'), $('#menu'), minePage, $('#main')].filter(Boolean), before = surfaces.map(x => x.inert);
    surfaces.forEach(x => x.inert = true);
    const close = () => { box.remove(); surfaces.forEach((x, i) => x.inert = before[i]); document.removeEventListener('keydown', key, true); diaryExit = null; focus?.focus({ preventScroll: true }); };
    const key = e => {
      if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); close(); }
      if (e.key === 'Tab') { const buttons = $$('button', box); e.preventDefault(); (document.activeElement === buttons[0] ? buttons[1] : buttons[0]).focus(); }
    };
    document.addEventListener('keydown', key, true); diaryExit = box;
    $('[data-diary-stay]', box).addEventListener('click', close);
    $('[data-diary-leave]', box).addEventListener('click', () => {
      const drafts = jget('vdoh-drafts', {}); delete drafts[diaryDraftId(diaryEditor.date)];
      if (!mineSave('vdoh-drafts', drafts)) return;
      diaryEditor = null; close(); run();
    });
    $('[data-diary-stay]', box).focus();
  }
  function diaryGuardPop(e) {
    if (diaryRestoringPop) { diaryRestoringPop = false; return true; }
    if (!diaryEditor?.dirty || skipPops || layers.length || location.pathname === diaryEditor.path) return false;
    const target = e.state?.moeId, distance = (+diaryEditor.state?.moePosition || 0) - (+e.state?.moePosition || 0);
    const direction = distance || (target && target > diaryEditor.state?.moeId ? -1 : 1);
    diaryRestoringPop = true; history.go(direction);
    diaryAskLeave(() => history.go(-direction));
    return true;
  }
  document.addEventListener('click', e => {
    if (!diaryEditor?.dirty || diaryExit || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    const el = e.target.closest('a[href], [data-mine], [data-sos], [data-article]');
    if (!el || $('[data-diary-form]', minePage)?.contains(el)) return;
    e.preventDefault(); e.stopImmediatePropagation(); diaryAskLeave(() => el.click());
  }, true);
  addEventListener('beforeunload', e => { if (diaryEditor?.dirty) { e.preventDefault(); e.returnValue = ''; } });
  function diarySummary(e, brief = false) {
    const mood = diaryMood(e), energy = diaryEnergy(e), words = diaryFeelings(e).map(k => DIARY_FEEL.find(([id]) => id === k)[1]);
    if (diaryString(e, 'ownFeeling').trim()) words.push(diaryString(e, 'ownFeeling'));
    const rows = [
      ['Настроение', mood !== null ? `${MOOD7.find(([v]) => v === mood)[1]} · ${mood > 0 ? '+' : ''}${mood}` : ''],
      ['Энергия', energy !== null ? ENERGY[energy] : ''],
      ['Чувства', words.join(', ')],
      ['Сон', diaryHours(e) !== null ? `${diaryHours(e).toLocaleString('ru-RU')} часов` : diaryLegacySleep(e)],
      ...BASIC_NEEDS.slice().reverse().map(q => [q.n, diaryAnswerText(e, q)])
    ];
    const legacy = diaryString(e, 'foodWater').trim() ? `<section class="diary-entry-note"><h2>Еда и вода</h2>${mineText(diaryString(e, 'foodWater'))}</section>` : '';
    const note = diaryString(e, 'n').trim() ? `<section class="diary-entry-note"><h2>Заметка</h2><p class="mine-text${brief ? ' diary-preview' : ''}">${esc(diaryString(e, 'n'))}</p></section>` : '';
    return `<dl class="diary-summary">${rows.filter(([, value]) => value).map(([label, value]) => `<div><dt>${label}<span class="sr-only">: </span></dt><dd${label === 'Настроение' ? ' class="diary-mood-value"' : ''}>${esc(value)}</dd></div>`).join('')}</dl>${legacy}${note}`;
  }
  const diaryEditButton = (date, label = 'Изменить запись') => `<button type="button" class="diary-edit" data-diary-edit="${date}" aria-label="${label}" title="${label}">${ICON.edit}</button>`;
  function diaryRow(k, e) {
    return `<article class="diary-entry-card"><a class="diary-entry-link" href="${diaryURL(k)}" data-moe="${diaryURL(k)}" data-focus-key="${diaryURL(k)}" aria-label="Запись за ${esc(diaryLabel(k))}"><h3>${esc(diaryLabel(k))}</h3>${diarySummary(e, true)}</a>${diaryEditButton(k)}</article>`;
  }
  function diaryHTML(group, ref, view) {
    const all = Diary.all(), today = dayKey(), entry = all[group], draft = jget('vdoh-drafts', {})[diaryDraftId(group)];
    if (group === 'history') {
      const keys = Object.keys(all).sort().reverse(), limit = +(view.diaryLimit || 10);
      let month = '';
      return `<section data-diary-history data-limit="${limit}">${keys.length ? keys.slice(0, limit).map(k => { const m = k.slice(0, 7), heading = m !== month ? `<h2 class="diary-month">${diaryDate(k).toLocaleDateString('ru-RU', { month: 'long', year: 'numeric' })}</h2>` : ''; month = m; return heading + diaryRow(k, all[k]); }).join('') : '<p>Здесь будут твои записи. Можно писать время от времени.</p>'}${keys.length > limit ? mineButton('data-diary-more', 'Показать ещё') : ''}</section>`;
    }
    if (group === 'new') return `<div data-diary-date-picker><label for="diaryPickDate">Дата записи</label><input class="field" id="diaryPickDate" type="date" value="${today}" max="${today}"><p class="sh-note">Можно выбрать сегодняшнюю или прошедшую дату. Если запись уже есть, откроется её редактирование.</p>${mineButton('data-diary-open-date', 'Продолжить', true)}</div>`;
    if (diaryValidDate(group) && group <= today && ref === 'edit') {
      const date = group === 'new' ? today : group, saved = all[date], pending = jget('vdoh-drafts', {})[diaryDraftId(date)];
      const value = pending?.value && isObj(pending.value) ? pending.value : saved || diarySeed || {};
      diarySeed = null;
      if (!diaryEditor || diaryEditor.date !== date) diaryEditor = { date, path: minePath, state: history.state, value: { ...value }, sleepInput: pending?.sleepInput, clearSleep: pending?.clearSleep, dirty: !!pending, saved: !!saved };
      return diaryFormHTML(date, diaryEditor.value, !!saved);
    }
    if (diaryValidDate(group)) {
      if (!entry) return `<p>Записи за эту дату нет.</p>${group <= today ? mineButton(`data-diary-edit="${group}"`, 'Добавить запись', true) : ''}`;
      return `<article class="diary-entry-view">${diaryEditButton(group)}<p class="saved-date">${esc(diaryDate(group).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' }))}</p>${diarySummary(entry)}${draft ? mineDraftBanner(diaryDraftId(group), diaryURL(group) + 'edit/') : ''}<div class="diary-view-actions">${group === today ? '<button type="button" class="link-btn" data-diary-recommend>Подходящие практики</button>' : ''}<button type="button" class="link-btn" data-diary-delete="${group}">Удалить запись</button></div></article>`;
    }
    if (group) return '<p>Такой страницы дневника нет.</p>';
    const previous = Object.keys(all).filter(k => k < today).sort().reverse();
    const drafts = Object.entries(jget('vdoh-drafts', {})).filter(([id, v]) => id.startsWith('diary-') && diaryValidDate(id.slice(6)) && id.slice(6) <= today && isObj(v?.value));
    return `<p class="mine-private">Хранится только на этом устройстве</p><div class="seg diary-tabs" role="group" aria-label="Раздел дневника"><button type="button" data-diary-tab="records" aria-pressed="${diaryStats.tab === 'records'}">Записи</button><button type="button" data-diary-tab="stats" aria-pressed="${diaryStats.tab === 'stats'}">Статистика</button></div><div data-diary-panel="records"${diaryStats.tab !== 'records' ? ' hidden' : ''}><section class="diary-today diary-entry-card"><h2>Сегодня, ${esc(diaryLabel(today))}</h2>${all[today] ? `${diaryEditButton(today, jget('vdoh-drafts', {})[diaryDraftId(today)] ? 'Продолжить запись' : 'Изменить запись')}<a class="diary-entry-link" href="${diaryURL(today)}" data-moe="${diaryURL(today)}" aria-label="Сегодняшняя запись">${diarySummary(all[today], true)}</a><button type="button" class="link-btn diary-recommend" data-diary-recommend>Подходящие практики</button>` : `<p class="sh-lead">Можно отметить состояние или просто написать пару строк.</p>${mineButton(`data-diary-edit="${today}"`, jget('vdoh-drafts', {})[diaryDraftId(today)] ? 'Продолжить запись' : 'Добавить запись', true)}`}</section>${drafts.filter(([id]) => id !== diaryDraftId(today)).map(([id]) => mineDraftBanner(id, diaryURL(id.slice(6)) + 'edit/')).join('')}<section class="diary-previous"><h2>Предыдущие записи</h2>${previous.length ? previous.slice(0, 3).map(k => diaryRow(k, all[k])).join('') : '<p class="sh-note">Здесь будут твои записи. Можно писать время от времени.</p>'}${Object.keys(all).length ? mineLink('/moe/diary/history/', 'Все записи', '', 'history') : ''}${mineButton('data-diary-new', 'Записать за другую дату')}</section></div><section data-diary-panel="stats"${diaryStats.tab !== 'stats' ? ' hidden' : ''} class="diary-statistics" aria-labelledby="diaryStatistics"><h2 id="diaryStatistics">Статистика</h2><div data-diary-stats></div></section>`;
  }
  function diaryFormHTML(date, e, saved) {
    const mood = diaryMood(e), energy = diaryEnergy(e), feelings = diaryFeelings(e);
    const feelingsOpen = feelings.length || diaryString(e, 'ownFeeling').trim(), sleepOpen = diaryHours(e) !== null || diaryLegacySleep(e), basicOpen = BASIC_NEEDS.some(q => diaryAnswerText(e, q)) || diaryString(e, 'foodWater').trim();
    return `<form data-diary-form novalidate>
      <div class="diary-date-field"><label for="diaryDate">Дата записи</label><input class="field" id="diaryDate" type="date" value="${date}" max="${dayKey()}"${saved ? ' disabled' : ''}>${saved ? '<p class="sh-note">Изменения относятся к этой дате.</p>' : ''}</div>
      <section class="diary-form-state" aria-labelledby="diaryStateTitle"><h2 id="diaryStateTitle">Состояние</h2>
        <fieldset><legend>Как ты сейчас?</legend><div class="diary-mood">${MOOD7.map(([v, l]) => `<button type="button" data-dm="${v}" aria-pressed="${mood === v}" aria-label="${v}: ${esc(l)}"><b>${v > 0 ? '+' + v : v < 0 ? '−' + Math.abs(v) : '0'}</b></button>`).join('')}</div><p class="diary-lab" data-dl aria-live="polite">${mood !== null ? esc(MOOD7.find(([v]) => v === mood)[1]) : 'От «тяжело» до «через край»'}</p></fieldset>
        <fieldset><legend>Сколько сил?</legend><div class="seg">${ENERGY.map((label, i) => `<button type="button" data-de="${i}" aria-pressed="${energy === i}">${label}</button>`).join('')}</div></fieldset>
      </section>
      <details class="diary-extra"${feelingsOpen ? ' open' : ''}><summary>Чувства${ICON.next}<span>Необязательно</span></summary><fieldset><legend>Что ты чувствуешь?</legend><div class="seg">${DIARY_FEEL.map(([k, l]) => `<button type="button" class="chip" data-df="${k}" aria-pressed="${feelings.includes(k)}">${l}</button>`).join('')}</div></fieldset><label for="diaryOwn">Своё слово</label><input class="field" id="diaryOwn" value="${esc(diaryString(e, 'ownFeeling'))}"></details>
      <details class="diary-extra"${sleepOpen ? ' open' : ''}><summary>Сон${ICON.next}<span>Необязательно</span></summary><label for="diarySleep">Сон прошлой ночью</label><div class="diary-hours"><input class="field" id="diarySleep" type="text" inputmode="decimal" value="${diaryHours(e) !== null ? diaryHours(e) : ''}" aria-describedby="diarySleepHelp"><span>часов</span></div><p id="diarySleepHelp" class="sh-note">От 0 до 24 часов, шаг 0,5. Можно использовать запятую или точку.</p>${diaryLegacySleep(e) && diaryHours(e) === null ? `<p data-diary-old-sleep class="sh-note">Раньше отмечено: ${esc(diaryLegacySleep(e))}. Диапазон останется, пока ты не заменишь его точным числом. <button type="button" class="link-btn" data-diary-clear-sleep>Убрать отметку</button></p>` : ''}</details>
      <details class="diary-extra"${basicOpen ? ' open' : ''}><summary>Еда и вода${ICON.next}<span>Необязательно</span></summary>${BASIC_NEEDS.slice().reverse().map(q => `<fieldset><legend>${esc(q.q)}</legend><div class="seg" role="group" aria-label="${esc(q.q)}">${q.a.map((label, i) => `<button type="button" data-db="${q.k}Answer" data-da="${2 - i}" aria-pressed="${diaryAnswer(e, q.k + 'Answer') === 2 - i}">${esc(label)}</button>`).join('')}</div></fieldset>`).join('')}${diaryString(e, 'foodWater').trim() ? `<div class="diary-legacy"><p class="sh-note">Прежняя заметка</p>${mineText(diaryString(e, 'foodWater'))}</div>` : ''}<p class="sh-note">Эти ответы не учитываются в статистике.</p></details>
      <label class="diary-note-title" for="diaryNote">Заметка</label><textarea class="field" id="diaryNote" rows="5" placeholder="Что происходит? Что помогает или мешает?">${esc(diaryString(e, 'n'))}</textarea>
      <p class="sh-note" data-diary-draft role="status">${diaryEditor?.dirty ? 'Черновик сохранён на этом устройстве. Запись ещё не изменена.' : 'Запись сохранится после нажатия кнопки.'}</p><p class="diary-error" data-diary-error role="alert"></p><div class="diary-actions">${mineButton('data-diary-save', saved ? 'Сохранить изменения' : 'Сохранить запись', true)}<button type="button" class="link-btn" data-diary-cancel>Отмена</button></div>
    </form>`;
  }
  function bindDiary(host, group, ref, view) {
    $('[data-diary-open-date]', host)?.addEventListener('click', () => {
      const date = $('#diaryPickDate', host).value;
      if (!diaryValidDate(date) || date > dayKey()) { toast('Выбери сегодняшнюю или прошедшую дату.'); return; }
      mineGo(diaryURL(date) + 'edit/');
    });
    $$('[data-diary-tab]', host).forEach(b => b.addEventListener('click', () => {
      diaryStats.tab = b.dataset.diaryTab;
      $$('[data-diary-tab]', host).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
      $$('[data-diary-panel]', host).forEach(x => x.hidden = x.dataset.diaryPanel !== diaryStats.tab);
      if (diaryStats.tab === 'stats' && $('[data-diary-stats]', host)) diaryRenderStats(host);
    }));
    $$('[data-diary-edit]', host).forEach(b => b.addEventListener('click', () => mineGo(diaryURL(b.dataset.diaryEdit) + 'edit/')));
    $('[data-diary-new]', host)?.addEventListener('click', () => mineGo('/moe/diary/new/'));
    $('[data-diary-more]', host)?.addEventListener('click', () => {
      const list = $('[data-diary-history]', host), limit = +list.dataset.limit + 10, y = window.scrollY || 0;
      mineViews.set(history.state?.moeId, { ...view, y, diaryLimit: limit }); renderMine(minePage);
    });
    $('[data-diary-recommend]', host)?.addEventListener('click', diaryRecommend);
    $('[data-diary-delete]', host)?.addEventListener('click', e => {
      const date = e.currentTarget.dataset.diaryDelete;
      if (!confirm('Удалить эту запись?')) return;
      const all = Diary.raw(), entry = all[date], drafts = jget('vdoh-drafts', {}), draft = drafts[diaryDraftId(date)];
      delete all[date]; delete drafts[diaryDraftId(date)];
      if (!mineTransaction({ 'vdoh-diary': JSON.stringify(all), 'vdoh-drafts': JSON.stringify(drafts) })) return;
      mineBack('/moe/diary/history/');
      let restored = false;
      toast('Запись удалена.', { label: 'Отменить', run: () => {
        if (restored) return;
        const current = Diary.raw(), pending = jget('vdoh-drafts', {});
        if (current[date] || pending[diaryDraftId(date)]) { toast('За эту дату уже есть новая запись или черновик. Отмена не заменит их.'); return; }
        current[date] = entry; if (draft) pending[diaryDraftId(date)] = draft;
        if (mineTransaction({ 'vdoh-diary': JSON.stringify(current), 'vdoh-drafts': JSON.stringify(pending) })) { restored = true; if (mineOpen) renderMine(minePage); }
      } });
    });
    const form = $('[data-diary-form]', host);
    if (form) {
      const session = diaryEditor;
      $('#diaryNote', form).value = diaryString(session.value, 'n');
      $('#diaryOwn', form).value = diaryString(session.value, 'ownFeeling');
      const saveDraft = () => {
        session.value.n = $('#diaryNote', form).value; session.value.ownFeeling = $('#diaryOwn', form).value;
        session.sleepInput = $('#diarySleep', form).value; session.dirty = true;
        const drafts = jget('vdoh-drafts', {}); drafts[diaryDraftId(session.date)] = { v: 1, t: Date.now(), value: session.value, sleepInput: session.sleepInput, clearSleep: session.clearSleep };
        const ok = mineSave('vdoh-drafts', drafts);
        $('[data-diary-draft]', form).textContent = ok ? 'Черновик сохранён на этом устройстве. Запись ещё не изменена.' : 'Черновик не сохранён. Оставь этот экран открытым и попробуй ещё раз.';
        return ok;
      };
      if (typeof session.sleepInput === 'string') $('#diarySleep', form).value = session.sleepInput;
      form.addEventListener('submit', e => { e.preventDefault(); $('[data-diary-save]', form).click(); });
      form.addEventListener('input', e => { if (e.target.id !== 'diaryDate') saveDraft(); });
      const select = (attr, field, numeric = false) => $$(attr, form).forEach(b => b.addEventListener('click', () => {
        const value = numeric ? +b.dataset[field === 'm' ? 'dm' : 'de'] : b.dataset.df;
        if (field === 'feelings') {
          const list = diaryFeelings(session.value); session.value.feelings = list.includes(value) ? list.filter(x => x !== value) : [...list, value];
          b.setAttribute('aria-pressed', String(session.value.feelings.includes(value)));
        } else {
          session.value[field] = session.value[field] === value ? null : value;
          $$(attr, form).forEach(x => x.setAttribute('aria-pressed', String(+x.dataset[field === 'm' ? 'dm' : 'de'] === session.value[field])));
          if (field === 'm') $('[data-dl]', form).textContent = diaryMood(session.value) !== null ? MOOD7.find(([v]) => v === session.value.m)[1] : 'От «тяжело» до «через край»';
        }
        saveDraft();
      }));
      select('[data-dm]', 'm', true); select('[data-de]', 'energy', true); select('[data-df]', 'feelings');
      $$('[data-db]', form).forEach(b => b.addEventListener('click', () => {
        const field = b.dataset.db, value = +b.dataset.da;
        session.value[field] = diaryAnswer(session.value, field) === value ? null : value;
        $$('[data-db]', form).filter(x => x.dataset.db === field).forEach(x => x.setAttribute('aria-pressed', String(+x.dataset.da === session.value[field])));
        saveDraft();
      }));
      $('[data-diary-clear-sleep]', form)?.addEventListener('click', () => { delete session.value.s; session.clearSleep = true; $('[data-diary-old-sleep]', form).remove(); saveDraft(); });
      $('#diaryDate', form).addEventListener('change', () => {
        const date = $('#diaryDate', form).value;
        if (!diaryValidDate(date) || date > dayKey()) { $('#diaryDate', form).value = session.date; toast('Выбери сегодняшнюю или прошедшую дату.'); return; }
        if (date === session.date) return;
        if (session.dirty && !saveDraft()) { $('#diaryDate', form).value = session.date; return; }
        if (jget('vdoh-drafts', {})[diaryDraftId(date)] && !confirm('За эту дату есть черновик. Продолжить его редактирование?')) { $('#diaryDate', form).value = session.date; return; }
        diaryEditor = null; mineGo(diaryURL(date) + 'edit/');
      });
      $('[data-diary-cancel]', form).addEventListener('click', () => mineBack(session.saved ? diaryURL(session.date) : '/moe/diary/'));
      $('[data-diary-save]', form).addEventListener('click', () => {
        const input = $('#diarySleep', form).value.trim().replace(',', '.'), error = $('[data-diary-error]', form);
        if (input && (!/^\d{1,2}(?:\.\d+)?$/.test(input) || !diaryNumber(input, 0, 24) || (+input * 2) % 1 !== 0)) { error.textContent = 'Укажи сон от 0 до 24 часов с шагом 0,5.'; $('#diarySleep', form).focus(); return; }
        const v = { ...session.value, n: $('#diaryNote', form).value, ownFeeling: $('#diaryOwn', form).value };
        if (input) { v.sleepHours = +input; delete v.s; }
        else { delete v.sleepHours; if (session.clearSleep) delete v.s; }
        if (diaryMood(v) === null && diaryEnergy(v) === null && !diaryFeelings(v).length && !v.n.trim() && !v.ownFeeling.trim() && diaryHours(v) === null && !diaryLegacySleep(v) && !diaryString(v, 'foodWater').trim() && diaryAnswer(v, 'foodAnswer') === null && diaryAnswer(v, 'waterAnswer') === null) { error.textContent = 'Отметь состояние или добавь пару слов.'; return; }
        const all = Diary.raw(), drafts = jget('vdoh-drafts', {}); all[session.date] = { ...(all[session.date] || {}), ...v, t: Date.now(), v: 2 };
        if (!input) delete all[session.date].sleepHours;
        if (input || session.clearSleep) delete all[session.date].s;
        delete drafts[diaryDraftId(session.date)];
        if (!mineTransaction({ 'vdoh-diary': JSON.stringify(all), 'vdoh-drafts': JSON.stringify(drafts) })) { error.textContent = 'Не удалось сохранить. Ввод и прежняя запись оставлены.'; return; }
        diaryEditor = null; mineGo(diaryURL(session.date), true); toast('Запись сохранена.');
      });
    }
    if ($('[data-diary-stats]', host)) diaryRenderStats(host);
  }
  function diaryChartData() {
    const all = Diary.all(), now = new Date(), days = [];
    for (let i = diaryStats.days - 1; i >= 0; i--) { const d = new Date(now); d.setDate(now.getDate() - i); const key = dayKey(d); days.push({ key, e: all[key] }); }
    const max = Object.values(all).reduce((v, e) => Math.max(v, diaryHours(e) || 0), 12);
    return { days, max: Math.ceil(max / 2) * 2 };
  }
  function diaryChartHTML(days, max, width) {
    const W = Math.max(280, Math.round(width || 400)), left = diaryStats.visible.mood ? 36 : diaryStats.visible.energy ? 88 : 12, right = W - (diaryStats.visible.sleep ? 36 : 12), top = 30, bottom = 232, x = i => left + i * (right - left) / (days.length - 1), y = (v, lo, hi) => bottom - (v - lo) / (hi - lo) * (bottom - top);
    const axes = [3, 0, -3].map(v => `<line x1="${left}" x2="${right}" y1="${y(v, -3, 3)}" y2="${y(v, -3, 3)}" class="dchart-grid"/>${diaryStats.visible.mood ? `<text x="${left - 10}" y="${y(v, -3, 3) + 4}" text-anchor="end">${v > 0 ? '+' + v : v < 0 ? '−' + -v : 0}</text>` : diaryStats.visible.energy ? `<text x="${left - 6}" y="${y(v, -3, 3) + 4}" text-anchor="end">${ENERGY[(v + 3) / 3].toLowerCase()}</text>` : ''}${diaryStats.visible.sleep ? `<text x="${right + 10}" y="${y(v, -3, 3) + 4}">${(v + 3) / 6 * max}</text>` : ''}`).join('');
    const series = [['mood', e => diaryMood(e), v => y(v, -3, 3)], ['energy', e => diaryEnergy(e), v => y(v, 0, 2)], ['sleep', e => diaryHours(e), v => y(v, 0, max)]].filter(([key]) => diaryStats.visible[key]).map(([key, read, yy]) => {
      let connected = false, path = '', marks = '';
      days.forEach((d, i) => {
        const value = read(d.e);
        if (value === null) { connected = false; return; }
        const px = x(i).toFixed(2), py = yy(value).toFixed(2);
        path += (connected ? 'L' : 'M') + px + ' ' + py; connected = true;
        marks += key === 'mood' ? `<circle cx="${px}" cy="${py}" r="4"/>` : key === 'energy' ? `<rect x="${x(i) - 3.5}" y="${yy(value) - 3.5}" width="7" height="7"/>` : `<path d="M${px} ${yy(value) - 5}l5 5-5 5-5-5Z"/>`;
      });
      return `<g class="dchart-series dchart-${key}" data-chart-series="${key}"><path class="dchart-line" d="${path}"/>${marks}</g>`;
    }).join('');
    const selected = Math.max(0, days.findIndex(d => d.key === diaryStats.date));
    return `<svg class="dchart" viewBox="0 0 ${W} 280" role="img" aria-label="Настроение, силы и сон по датам. Подробности выбранного дня под графиком." data-chart-sleep-max="${max}" data-chart-width="${W}">${axes}${diaryStats.visible.mood ? `<text x="${left}" y="15">Настроение</text>` : diaryStats.visible.energy ? `<text x="${left}" y="15">Силы</text>` : ''}${diaryStats.visible.sleep ? `<text x="${right}" y="15" text-anchor="end">Сон, ч</text>` : ''}${series}<line class="dchart-guide" x1="${x(selected)}" x2="${x(selected)}" y1="${top}" y2="${bottom}"/>${days.map((d, i) => i === 0 || i === days.length - 1 || (days.length === 7 ? i % 2 === 0 : i % 7 === 0) ? `<text x="${x(i)}" y="261" text-anchor="${i === 0 ? 'start' : i === days.length - 1 ? 'end' : 'middle'}">${d.key.slice(8)}.${d.key.slice(5, 7)}</text>` : '').join('')}<rect data-chart-hit x="${left}" y="${top}" width="${right - left}" height="${bottom - top}" fill="transparent"/></svg>`;
  }
  window.addEventListener('resize', () => {
    const host = $('[data-diary]', minePage);
    if (mineOpen && host && $('[data-diary-panel="stats"]', host)?.hidden === false && $('[data-diary-stats]', host)) diaryRenderStats(host);
  });
  function diaryDayHTML(e, active) {
    return `<h3>${esc(diaryLabel(diaryStats.date, true))}</h3>${!e ? '<p>Нет записи</p>' : active ? `<dl>${diaryStats.visible.mood ? `<div><dt>Настроение</dt><dd>${diaryMood(e) !== null ? esc(MOOD7.find(([v]) => v === diaryMood(e))[1]) : 'Не отмечено'}</dd></div>` : ''}${diaryStats.visible.energy ? `<div><dt>Силы</dt><dd>${diaryEnergy(e) !== null ? ENERGY[diaryEnergy(e)] : 'Не отмечено'}</dd></div>` : ''}${diaryStats.visible.sleep ? `<div><dt>Сон</dt><dd>${esc(diarySleepText(e) || 'Не отмечено')}${diaryLegacySleep(e) && diaryHours(e) === null ? ' (ранняя отметка диапазоном)' : ''}</dd></div>` : ''}</dl>` : ''}<dl class="movement-day-counts">${[['stretching', 'Растяжка'], ['charge', 'Зарядка']].map(([type, label]) => `<div><dt>${label}</dt><dd>${MovementSessions.count(type, diaryStats.date)} ${plural(MovementSessions.count(type, diaryStats.date), ['занятие', 'занятия', 'занятий'])}</dd></div>`).join('')}</dl>`;
  }
  function diaryMovementHTML(days) {
    const all = MovementSessions.all(), types = [['stretching', 'Растяжка'], ['charge', 'Зарядка']];
    return `<section class="movement-statistics" aria-labelledby="movementStats"><h3 id="movementStats">Завершённые занятия</h3><div class="movement-counts">${types.map(([type, label]) => { const total = all.filter(x => x.type === type).length, count = all.filter(x => x.type === type && days.some(d => d.key === x.date)).length; return `<div data-movement-count="${type}"><b>${label}: ${count}</b><span>за выбранный период · всего ${total}</span></div>`; }).join('')}</div><table class="movement-days"><caption class="sr-only">Отметки занятий по дням</caption><thead><tr><th scope="col">День</th>${types.map(([, label]) => `<th scope="col">${label}</th>`).join('')}</tr></thead><tbody>${days.map(d => `<tr><th scope="row">${esc(diaryLabel(d.key))}</th>${types.map(([type]) => { const n = all.filter(x => x.type === type && x.date === d.key).length; return `<td data-movement-day="${d.key}" data-movement-type="${type}">${n ? `<span aria-label="${n} ${plural(n, ['занятие', 'занятия', 'занятий'])}">✓ ${n}</span>` : '<span aria-label="Нет занятий">—</span>'}</td>`; }).join('')}</tr>`).join('')}</tbody></table></section>`;
  }
  function diaryRenderStats(host) {
    const target = $('[data-diary-stats]', host), { days, max } = diaryChartData();
    if (!days.some(d => d.key === diaryStats.date)) diaryStats.date = days[days.length - 1].key;
    const active = Object.values(diaryStats.visible).some(Boolean), e = days.find(d => d.key === diaryStats.date)?.e;
    const legends = [['mood', 'Настроение', 'От −3 до +3; 0 — нормально'], ['energy', 'Силы', 'Мало — низ, достаточно — середина, много — верх'], ['sleep', 'Сон', 'Продолжительность в часах; шкала справа']];
    target.innerHTML = `<div class="seg diary-period" role="group" aria-label="Период статистики">${[[7, '7 дней'], [30, 'Месяц']].map(([n, label]) => `<button type="button" data-diary-period="${n}" aria-pressed="${diaryStats.days === n}">${label}</button>`).join('')}</div><p class="sh-note">${esc(diaryLabel(days[0].key))} — ${esc(diaryLabel(days[days.length - 1].key))}</p>${active && days.some(d => d.e) ? diaryChartHTML(days, max, target.getBoundingClientRect().width) : active ? '<p class="sh-note">График появится после записей.</p>' : '<p class="diary-chart-empty">Включи линии в легенде</p>'}<div class="diary-legend">${legends.map(([k, title, note]) => `<label class="switch"><span class="diary-legend-copy"><b><svg class="dchart-${k}" viewBox="0 0 46 14" aria-hidden="true"><path class="dchart-line" d="M2 7H44"/>${k === 'mood' ? '<circle cx="23" cy="7" r="4"/>' : k === 'energy' ? '<rect x="19.5" y="3.5" width="7" height="7"/>' : '<path d="M23 2l5 5-5 5-5-5Z"/>'}</svg>${title}</b><small>${note}</small></span><input type="checkbox" data-diary-line="${k}"${diaryStats.visible[k] ? ' checked' : ''}><span class="track" aria-hidden="true"></span></label>`).join('')}</div><p class="sh-note">У линий разные шкалы. Совпадение по высоте не означает одинаковые значения.</p><label for="diaryDay">Выбрать день</label><input id="diaryDay" class="diary-day-slider" type="range" min="0" max="${days.length - 1}" value="${days.findIndex(d => d.key === diaryStats.date)}" step="1" aria-valuetext="${esc(diaryLabel(diaryStats.date, true))}"><section class="diary-day-values" aria-live="polite">${diaryDayHTML(e, active)}</section>${!days.some(d => d.e) ? '<p class="sh-note">За этот период записей нет.</p>' : ''}${diaryMovementHTML(days)}`;
    const focusRender = (selector, update) => { update(); diaryRenderStats(host); $(selector, host)?.focus({ preventScroll: true }); };
    $$('[data-diary-period]', target).forEach(b => b.addEventListener('click', () => focusRender(`[data-diary-period="${b.dataset.diaryPeriod}"]`, () => diaryStats.days = +b.dataset.diaryPeriod)));
    $$('[data-diary-line]', target).forEach(b => { b.checked = diaryStats.visible[b.dataset.diaryLine]; b.addEventListener('change', () => focusRender(`[data-diary-line="${b.dataset.diaryLine}"]`, () => diaryStats.visible[b.dataset.diaryLine] = b.checked)); });
    const choose = index => {
      const day = days[Math.max(0, Math.min(days.length - 1, index))]; diaryStats.date = day.key;
      const slider = $('#diaryDay', target); slider.value = String(days.indexOf(day)); slider.setAttribute('aria-valuetext', diaryLabel(day.key, true));
      $('.diary-day-values', target).innerHTML = diaryDayHTML(day.e, active);
      const svg = $('.dchart', target);
      if (svg) {
        const guide = $('.dchart-guide', svg), hit = $('[data-chart-hit]', svg), x = +hit.getAttribute('x') + days.indexOf(day) * +hit.getAttribute('width') / (days.length - 1);
        guide.setAttribute('x1', x); guide.setAttribute('x2', x);
      }
    };
    $('#diaryDay', target).addEventListener('input', e => choose(+e.target.value));
    $('[data-chart-hit]', target)?.addEventListener('click', e => { const svg = $('.dchart', target), rect = svg.getBoundingClientRect(), hit = $('[data-chart-hit]', svg), px = (e.clientX - rect.left) / rect.width * +svg.dataset.chartWidth; choose(Math.round((px - +hit.getAttribute('x')) / +hit.getAttribute('width') * (days.length - 1))); });
  }
  function diaryRecommendationFilter(e, extra = []) {
    const mapping = { anxious: 'anxiety', angry: 'anger' };
    const feel = [...new Set([...diaryFeelings(e).map(k => mapping[k] || k), ...extra].filter(k => FEEL.some(([id]) => id === k)))];
    if (diaryEnergy(e) === 0 && !feel.includes('tired')) feel.push('tired');
    const needs = diaryHours(e) === null && !diaryLegacySleep(e) || diaryAnswer(e, 'foodAnswer') === null || diaryAnswer(e, 'waterAnswer') === null;
    return { feel, want: diaryFeelings(e).includes('calm') ? ['calm'] : [], include: needs ? ['needs'] : [] };
  }
  function diaryRecommend() {
    const e = Diary.all()[dayKey()]; if (!e) return;
    const filter = diaryRecommendationFilter(e), go = q => { mineSnapshot(); applyPick(q); };
    if (filter.feel.length || filter.want.length) { go(filter); return; }
    openPop('Что сейчас ближе?', `<p class="sh-note">Выбери состояние для подбора практик. Запись дневника не изменится.</p><div class="seg">${FEEL.map(([k, label]) => `<button type="button" class="chip" data-diary-rec="${k}" aria-pressed="false">${esc(label)}</button>`).join('')}</div><div class="pop-foot">${mineButton('data-diary-rec-show', 'Показать подходящие практики', true)}</div>`, host => {
      const chosen = new Set();
      $$('[data-diary-rec]', host).forEach(b => b.addEventListener('click', () => { const k = b.dataset.diaryRec; if (chosen.has(k)) chosen.delete(k); else chosen.add(k); b.setAttribute('aria-pressed', chosen.has(k)); }));
      $('[data-diary-rec-show]', host).addEventListener('click', () => closePop(false, () => go(diaryRecommendationFilter(e, [...chosen]))));
    });
  }

  const articlesEl = $('#articleList');
  if (articlesEl) articlesEl.innerHTML = ARTICLES.map(a => `<li><a class="acard" href="/a/${a.slug}/" data-article="${a.slug}">
      ${glyphSVG(a.glyph)}<span class="acard-t">${esc(a.title)}</span><span class="acard-l">${esc(a.lead)}</span><span class="pcard-meta"><span>${a.min} мин чтения</span></span></a></li>`).join('');
  document.addEventListener('click', e => { const b = e.target.closest('[data-article]'); if (b && useAppLink(e, b)) openArticle(b.dataset.article); });
  function articleBody(a) {
    return a.body.map(([k, v]) => k === 'h' ? `<h3 class="art-h">${esc(v)}</h3>` : k === 'ul' ? `<ul class="art-ul">${v.map(x => `<li>${esc(x)}</li>`).join('')}</ul>` : k === 'note' ? `<p class="art-note">${esc(v)}</p>` : `<p>${esc(v)}</p>`).join('');
  }
  function openArticle(slug) {
    const a = articleBySlug[slug]; if (!a) return;
    openSheet('Почитать', host => {
      const others = ARTICLES.filter(x => x !== a);
      const s = screen(host, `<article class="art">
        <div class="cover" aria-hidden="true"><span class="cover-kind">${a.min} мин чтения</span>${glyphSVG(a.glyph)}</div>
        <div class="cover-card"><h2 class="sh-h" data-focus>${esc(a.title)}</h2><p class="sh-lead">${esc(a.lead)}</p>
        <div class="art-body">${articleBody(a)}</div>
        <div class="sh-actions"><button class="btn btn-primary btn-wide" type="button" data-to-tests>Проверить себя</button>
          <button class="btn btn-ghost btn-wide" type="button" data-to-help>Телефоны помощи</button>
          <button class="link-btn" type="button" data-art-share>Поделиться статьёй</button></div>
        <h3 class="mini-h">Ещё почитать</h3><ul class="rec-list">${others.map(o => `<li><button class="rec" type="button" data-article="${o.slug}">${glyphSVG(o.glyph, '0 0 56 56', 'rec-glyph glyph')}<span><span class="rec-name">${esc(o.title)}</span></span><span class="rec-time">${o.min} мин</span></button></li>`).join('')}</ul>
        </div></article>`);
      $('[data-to-tests]', s).addEventListener('click', () => closeSheet(goTests));
      $('[data-to-help]', s).addEventListener('click', () => closeSheet(goHelp));
      $('[data-art-share]', s).addEventListener('click', () => shareLink(`${siteBase()}a/${a.slug}/`, a.title));
    }, { url: `/a/${a.slug}/` });
  }

  function useAppLink(e, el) {
    if (el.tagName !== 'A') return true;
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || el.target === '_blank' || el.hasAttribute('download')) return false;
    e.preventDefault();
    return true;
  }
  function readRoute(url = location.href) {
    const u = new URL(url, location.origin);
    if (u.hash === '#moe') return { kind: 'mine', url: '/moe/' };
    if (!u.hash && /^\/moe\/(?:[a-zA-Z0-9_-]+\/)*(?:index\.html)?$/.test(u.pathname)) return { kind: 'mine', url: u.pathname.replace(/index\.html$/, '') };
    const m = u.hash.match(/^#(p|t|a)\/([\w-]+)\/?$/) || (!u.hash && u.pathname.match(/^\/(p|t|a)\/([\w-]+)\/(?:index\.html)?$/));
    if (!m) return null;
    const item = m[1] === 'p' ? bySlug[m[2]] : m[1] === 't' ? TESTS[testBySlug[m[2]]] : articleBySlug[m[2]];
    return { kind: m[1], item, slug: item?.slug || m[2], url: `/${m[1]}/${item?.slug || m[2]}/` };
  }
  function syncPageMeta(url = location.href) {
    const route = readRoute(url);
    const item = route?.item;
    const mine = route?.kind === 'mine';
    const title = mine ? 'Моё — Вдох' : item ? `${item.title} — Вдох` : 'Вдох — практики саморегуляции и тесты состояния';
    const desc = mine ? 'Сохранено на этом устройстве' : item ? item.desc || item.blurb || item.lead : 'Бесплатная подборка практик саморегуляции и коротких тестов состояния: дыхание, телесные техники, КПТ, поддержка себя. Без регистрации, ответы остаются на твоём устройстве.';
    const canonical = location.origin + (mine || item ? route.url : '/');
    let robots = $('meta[name="robots"]');
    if (mine && !robots) { robots = document.createElement('meta'); robots.setAttribute('name', 'robots'); document.head.appendChild(robots); }
    if (mine) robots.setAttribute('content', 'noindex,follow');
    else if (robots) robots.remove();
    const link = $('link[rel="canonical"]');
    if (link?.href === canonical) return;
    document.title = title;
    if (link) link.href = canonical;
    const metadata = { 'description': desc, 'og:title': title, 'og:description': desc, 'og:url': canonical, 'og:image': location.origin + (item ? `/img/og/${route.slug}.png` : '/img/og.png') };
    Object.entries(metadata).forEach(([key, value]) => { const el = $(`meta[name="${key}"], meta[property="${key}"]`); if (el) el.content = value; });
    $$('script[type="application/ld+json"]').forEach(el => el.remove());
  }
  function rememberSheet(restore) {
    const view = sheetViews.get(history.state?.vdohEntry);
    if (view) view.restore = restore;
  }
  function restoreSheet() {
    savePracticeDraft();
    const view = sheetViews.get(history.state?.vdohEntry);
    if (!view || view.url !== location.pathname + location.hash) { openFromURL(); return; }
    if (view.mine && !mineOpen) showMine();
    else if (!view.mine && mineOpen) showHome();
    restoringSheet = true;
    try { view.restore(); } finally { restoringSheet = false; }
  }
  function openFromURL(initial = false) {
    if (location.hash === '#tests') {
      if (ui.sheetOpen) closeSheet(goTests, true);
      else goTests();
      return;
    }
    if (location.hash === '#sos') {
      if (initial) history.replaceState(null, '', baseURL());
      openSOS();
      return;
    }
    const route = readRoute();
    if (!route) return;
    if (route.kind === 'mine') { openMine(initial || restoringSheet); return; }
    if (route.kind !== 'mine' && !route.item) { toast('Такой страницы нет'); return; }
    const current = sheetViews.get(history.state?.vdohEntry);
    if (!initial && ui.sheetOpen && current?.url === location.pathname + location.hash) return;
    if (initial) history.replaceState(null, '', baseURL());
    else {
      const depth = ui.sheetOpen ? sheetDepth + 1 : 1;
      history.replaceState({ vdoh: 'sheet', vdohEntry: ++entryId, vdohDepth: depth }, '', route.url);
      restoringSheet = true;
    }
    const start = initial && root.dataset.launchPractice === '1';
    delete root.dataset.launchPractice;
    try {
      if (route.kind === 'p') openPractice(route.item.id, { start });
      if (route.kind === 't') openTest(testBySlug[route.slug]);
      if (route.kind === 'a') openArticle(route.slug);
    } finally { restoringSheet = false; }
  }
  openFromURL(true);
  addEventListener('hashchange', () => openFromURL());
})();















