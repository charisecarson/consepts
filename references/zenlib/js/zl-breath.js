/* ZenLib: дыхательный виджет (.zlb[data-zlb]). Визуалы: круг, линия, лёгкие. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };
  var clamp01 = function (x) { return Math.max(0, Math.min(1, x)); };
  var ease = function (k) { return k < 0.5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };

  var LABEL = { in: 'Вдох', in2: 'Ещё вдох', hold: 'Задержка', out: 'Выдох', rest: 'Пауза' };
  var PRESETS = {
    long: { name: 'Длинный выдох', count: '4-6', desc: 'снижает пульс', seq: [['in', 4, 1], ['out', 6, 0]],
      label: { in: 'Вдох носом', out: 'Выдох ртом' }, hint: { in: 'живот наполняется', out: 'живот сдувается' } },
    relax: { name: 'Релакс', count: '4-7-8', desc: 'помогает уснуть', seq: [['in', 4, 1], ['hold', 7, 1], ['out', 8, 0]],
      label: { in: 'Вдох носом', hold: 'Задержка', out: 'Выдох ртом' }, hint: { in: 'медленно и бесшумно', hold: 'не напрягайся, просто жди', out: 'как будто дуешь' } },
    sigh: { name: 'Двойной вдох', count: '2-1-7', desc: 'снимает тревогу', seq: [['in', 1.6, 0.65], ['in2', 1, 1], ['out', 6.5, 0]],
      label: { in: 'Вдох носом', in2: 'Ещё вдох', out: 'Выдох ртом' }, hint: { in: 'живот наполняется', in2: 'живот наполняется', out: 'медленно и спокойно' } }
  };
  var SOUNDS = [
    ['birds', 'Птицы', 'M3 14c4 0 6-5 10-5 2.5 0 4 1.5 4.5 3l3.5-1-3 3c-.5 3-3.5 5-7.5 5H6M15 11.5h.01'],
    ['relax', 'Релакс', 'M3 10c2-2 4-2 6 0s4 2 6 0 4-2 6 0M3 15c2-2 4-2 6 0s4 2 6 0 4-2 6 0'],
    ['forest', 'Лес', 'M12 3l5 7h-3l4 6H6l4-6H7zM12 16v5'],
    ['rain', 'Дождь', 'M7 13a4 4 0 0 1 .5-8 5.5 5.5 0 0 1 10.5 1.5 3.3 3.3 0 0 1-.5 6.5zM9 16l-1 3M13 16l-1 3M17 16l-1 3'],
    ['breath', 'Дыхание', 'M3 9h11a3 3 0 1 0-3-3M3 15h15a3 3 0 1 1-3 3M3 12h8']
  ];
  var VIZ = [
    ['circle', 'Круг', '<circle cx="12" cy="12" r="9" stroke-dasharray="1.6 2.6"/><circle cx="12" cy="12" r="5" fill="currentColor" stroke="none"/>'],
    ['wave', 'Линия', '<path d="M2 18L7 6h10l5 12"/>'],
    ['lungs', 'Лёгкие', '<path d="M11 6C8 5 4 9 4 15c0 4 2 5 4 5 2-1 3-2 3-5zM13 6c3-1 7 3 7 9 0 4-2 5-4 5-2-1-3-2-3-5z"/><path d="M12 2v7"/>']
  ];
  var LUNGS = 'M91 74C70 70 48 92 44 130c-4 32 8 46 26 42 16-4 22-16 22-32ZM109 74c21-4 43 18 47 56 4 32-8 46-26 42-16-4-22-16-22-32Z';
  var ICON = {
    pause: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="5.5" width="3.4" height="13" rx="1.2" fill="currentColor"/><rect x="13.6" y="5.5" width="3.4" height="13" rx="1.2" fill="currentColor"/></svg>',
    play: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.6 5.8v12.4l10.2-6.2z" fill="currentColor"/></svg>',
    again: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.4-5.7M4 4v4h4"/></svg>',
    sound: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.6 10v4h3l4.2 3.6V6.4L7.6 10z"/><path d="M15.2 9.8a3.2 3.2 0 0 1 0 4.4M17.8 7.6a6.4 6.4 0 0 1 0 8.8"/></svg>',
    vib: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><rect x="8" y="4" width="8" height="16" rx="2"/><path d="M4 9v6M20 9v6"/></svg>',
    set: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 8.5h8.6M17.4 8.5H20M4 15.5h2.6M11.4 15.5H20"/><circle cx="15" cy="8.5" r="2.4"/><circle cx="9" cy="15.5" r="2.4"/></svg>',
    full: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>',
    min: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>',
    close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>'
  };

  var Settings = {
    viz: ['circle', 'wave', 'lungs'].indexOf(store.get('zl-viz')) >= 0 ? store.get('zl-viz') : 'circle',
    snd: SOUNDS.some(function (s) { return s[0] === store.get('zl-snd'); }) ? store.get('zl-snd') : 'birds',
    vib: store.get('zl-vib') !== '0',
    set: function (k, v) { this[k] = v; store.set('zl-' + k, typeof v === 'boolean' ? (v ? '1' : '0') : v); Players.forEach(function (p) { p.sync(); }); }
  };
  var canVibrate = 'vibrate' in navigator;
  var vibrate = function (ms) {
    if (!Settings.vib || !canVibrate) return;
    if (navigator.userActivation && !navigator.userActivation.hasBeenActive) return;
    try { navigator.vibrate(ms); } catch (e) {}
  };

  function phaseAt(seq, total, tau) {
    tau = ((tau % total) + total) % total;
    var acc = 0;
    for (var i = 0; i < seq.length; i++) {
      var d = seq[i][1];
      if (tau < acc + d || i === seq.length - 1) {
        var startLevel = seq[(i - 1 + seq.length) % seq.length][2];
        var k = d <= 0 ? 1 : clamp01((tau - acc) / d);
        return { idx: i, ph: seq[i][0], level: startLevel + (seq[i][2] - startLevel) * ease(k), remain: Math.max(0, d - (tau - acc)) };
      }
      acc += d;
    }
    return { idx: 0, ph: seq[0][0], level: 0, remain: seq[0][1] };
  }

  var Players = [];
  var uid = 0;

  function Player(root) {
    var cfg = {};
    try { cfg = JSON.parse(root.getAttribute('data-zlb') || '{}'); } catch (e) {}
    var id = ++uid;
    var custom = cfg.custom || { name: 'Дыхание', count: '4-4-4-4', seq: [['in', 4, 1], ['hold', 4, 1], ['out', 4, 0], ['rest', 4, 0]], label: {}, hint: {} };
    var rhythms = { box: custom };
    if (cfg.hero) Object.keys(PRESETS).forEach(function (k) { rhythms[k] = PRESETS[k]; });
    var key = cfg.hero && rhythms[store.get('zl-rhythm')] ? store.get('zl-rhythm') : 'box';

    root.innerHTML =
      (cfg.bg ? '<div class="zlb__bg" style="background-image:url(\'' + esc(cfg.bg) + '\')"></div>' : '') +
      '<div class="zlb__in">' +
        '<div class="zlb__top">' +
          '<div class="zlb__title zlb__glass"><b data-name></b><span data-meta></span></div>' +
          '<div class="zlb__btns">' +
            '<button class="zlb__icon zlb__glass" type="button" data-full aria-label="Дышать на весь экран">' + ICON.full + '</button>' +
            '<button class="zlb__icon zlb__glass" type="button" data-set aria-haspopup="dialog" aria-label="Настройки дыхания">' + ICON.set + '</button>' +
          '</div>' +
        '</div>' +
        '<div class="zlb__stage"><svg viewBox="0 0 240 240" aria-hidden="true">' +
          '<defs><clipPath id="zlbl' + id + '"><path d="' + LUNGS + '" transform="translate(20 12)"/></clipPath></defs>' +
          '<g data-v="circle"><circle class="zlb__guide" cx="120" cy="120" r="112"/><circle class="zlb__disc" cx="120" cy="120" r="70"/></g>' +
          '<g data-v="wave" style="display:none"><path class="zlb__wbase" d="M14 196H226"/><path class="zlb__wpath" d=""/><circle class="zlb__wdot" r="10" cx="14" cy="196"/></g>' +
          '<g data-v="lungs" style="display:none"><g class="zlb__lungs"><path class="zlb__lbg" d="' + LUNGS + '" transform="translate(20 12)"/>' +
            '<g clip-path="url(#zlbl' + id + ')"><rect class="zlb__lfill" x="0" y="190" width="240" height="240"/></g>' +
            '<path class="zlb__lline" d="' + LUNGS + '" transform="translate(20 12)"/><path class="zlb__lline" d="M120 26v62M120 88l-12 16M120 88l12 16"/></g></g>' +
        '</svg></div>' +
        '<div class="zlb__text zlb__glass" aria-live="polite"><span class="zlb__phase"></span><span class="zlb__count" aria-hidden="true"></span><span class="zlb__hint"></span><span class="zlb__cycles"></span></div>' +
        '<div class="zlb__controls">' +
          '<button class="zlb__icon zlb__icon--lg zlb__glass" type="button" data-snd aria-pressed="false" aria-label="Включить звук">' + ICON.sound + '</button>' +
          '<button class="zlb__play" type="button" data-play aria-label="Начать">' + ICON.play + '</button>' +
          (canVibrate ? '<button class="zlb__icon zlb__icon--lg zlb__glass" type="button" data-vib aria-pressed="true" aria-label="Вибрация">' + ICON.vib + '</button>' : '<span class="zlb__icon zlb__icon--lg zlb__ghost"></span>') +
        '</div>' +
      '</div>';

    var disc = $('.zlb__disc', root), wpath = $('.zlb__wpath', root), wdot = $('.zlb__wdot', root);
    var lfill = $('.zlb__lfill', root), lungs = $('.zlb__lungs', root);
    var phaseEl = $('.zlb__phase', root), countEl = $('.zlb__count', root), hintEl = $('.zlb__hint', root), cyclesEl = $('.zlb__cycles', root);
    var playBtn = $('[data-play]', root), sndBtn = $('[data-snd]', root), vibBtn = $('[data-vib]', root), fullBtn = $('[data-full]', root);
    var W = { x0: 14, x1: 226, top: 50, bot: 196 };
    var st = { mode: 'idle', seq: null, total: 0, t: 0, lead: 0, lastIdx: -1, level: 0.3, visible: true, sound: false, amb: null, R: null };

    function setText(el, txt) {
      if (el.textContent === txt) return;
      el.textContent = txt;
      if (el.animate) el.animate([{ opacity: 0, transform: 'translateY(4px)' }, { opacity: 1, transform: 'none' }], { duration: 450, easing: 'ease-out' });
    }
    function lbl(ph) { return (st.R.label && st.R.label[ph]) || LABEL[ph] || ''; }
    function hint(ph) { return (st.R.hint && st.R.hint[ph]) || ''; }
    function cyclesText() {
      if (!cfg.cycles) { cyclesEl.textContent = ''; return; }
      var n = Math.min(cfg.cycles, Math.floor(st.t / st.total) + (st.mode === 'done' ? 0 : 1));
      cyclesEl.textContent = st.mode === 'idle' ? cfg.cycles + ' циклов' : 'цикл ' + n + ' из ' + cfg.cycles;
    }

    function setRhythm(k) {
      key = rhythms[k] ? k : 'box';
      st.R = rhythms[key]; st.seq = st.R.seq;
      st.total = st.seq.reduce(function (s, x) { return s + x[1]; }, 0);
      st.t = 0; st.lastIdx = -1;
      var d = '';
      for (var i = 0; i <= 96; i++) {
        var lv = phaseAt(st.seq, st.total, st.total * i / 96).level;
        d += (i ? 'L' : 'M') + (W.x0 + (W.x1 - W.x0) * i / 96).toFixed(1) + ' ' + (W.bot - (W.bot - W.top) * lv).toFixed(1);
      }
      wpath.setAttribute('d', d);
      $('[data-name]', root).textContent = st.R.name || 'Дыхание';
      $('[data-meta]', root).textContent = [st.R.count, st.R.desc].filter(Boolean).join(' · ');
      if (st.mode === 'run') { st.lead = 1.6; setText(phaseEl, 'Приготовься'); setText(hintEl, 'выпрями спину, расслабься'); countEl.textContent = ''; }
      cyclesText();
    }
    function showIdle() {
      setText(phaseEl, (cfg.pose && cfg.pose[0]) || 'Готова?');
      setText(hintEl, (cfg.pose && cfg.pose[1]) || 'нажми, чтобы начать');
      countEl.textContent = '';
      cyclesText();
    }
    function paintPlay() {
      var run = st.mode === 'run';
      playBtn.innerHTML = run ? ICON.pause : (st.mode === 'done' ? ICON.again : ICON.play);
      playBtn.setAttribute('aria-label', run ? 'Пауза' : (st.mode === 'done' ? 'Ещё раз' : (st.mode === 'pause' ? 'Продолжить' : 'Начать')));
      root.classList.toggle('is-running', run);
    }
    function sync() {
      $$('[data-v]', root).forEach(function (g) { g.style.display = g.getAttribute('data-v') === Settings.viz ? '' : 'none'; });
      if (st.amb) { st.amb.stop(); st.amb = null; }
      if (st.sound && st.mode === 'run' && window.ZLAudio) st.amb = ZLAudio.ambient(Settings.snd);
      sndBtn.setAttribute('aria-pressed', String(st.sound));
      sndBtn.setAttribute('aria-label', st.sound ? 'Выключить звук' : 'Включить звук');
      if (vibBtn) vibBtn.setAttribute('aria-pressed', String(Settings.vib));
    }
    function start() {
      if (st.mode === 'done' || st.mode === 'idle') { st.t = 0; st.lastIdx = -1; st.lead = 2; setText(phaseEl, 'Приготовься'); setText(hintEl, 'выпрями спину, расслабься'); countEl.textContent = ''; }
      st.mode = 'run'; st.lastIdx = -1;
      paintPlay(); sync(); cyclesText();
    }
    function pause() {
      st.mode = 'pause';
      setText(phaseEl, 'Пауза'); setText(hintEl, 'нажми, когда захочется продолжить'); countEl.textContent = '';
      paintPlay(); sync();
    }
    function finish() {
      st.mode = 'done';
      setText(phaseEl, 'Готово'); setText(hintEl, 'можно ещё раз'); countEl.textContent = '';
      paintPlay(); sync(); cyclesText();
    }

    playBtn.addEventListener('click', function () { if (st.mode === 'run') pause(); else start(); });
    sndBtn.addEventListener('click', function () {
      st.sound = !st.sound;
      if (st.sound && window.ZLAudio && !ZLAudio.ok) st.sound = false;
      if (st.sound && st.mode !== 'run') start(); else sync();
    });
    if (vibBtn) vibBtn.addEventListener('click', function () { Settings.set('vib', !Settings.vib); if (Settings.vib) vibrate(40); });
    $('[data-set]', root).addEventListener('click', function () { openSettings(cfg.hero ? { rhythms: rhythms, key: function () { return key; }, set: function (k) { store.set('zl-rhythm', k); setRhythm(k); } } : null); });
    fullBtn.addEventListener('click', function () { toggleFull(); });

    function toggleFull(force) {
      var on = typeof force === 'boolean' ? force : !root.classList.contains('zlb--full');
      root.classList.toggle('zlb--full', on);
      document.documentElement.classList.toggle('zl-lock', on);
      fullBtn.innerHTML = on ? ICON.min : ICON.full;
      fullBtn.setAttribute('aria-label', on ? 'Свернуть' : 'Дышать на весь экран');
      st.visible = true;
    }
    root.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('zlb--full') && !sheetOpen) toggleFull(false); });

    function render(level) {
      disc.setAttribute('r', (44 + level * 60).toFixed(1));
      var cyc = st.total ? ((st.t % st.total) / st.total) : 0;
      wdot.setAttribute('cx', (W.x0 + (W.x1 - W.x0) * cyc).toFixed(1));
      wdot.setAttribute('cy', (W.bot - (W.bot - W.top) * level).toFixed(1));
      lfill.setAttribute('y', (190 - 110 * (0.06 + level * 0.94)).toFixed(1));
      var sc = (0.95 + level * 0.07) * 1.28;
      lungs.setAttribute('transform', 'translate(' + (120 - 120 * sc).toFixed(2) + ' ' + (110 - 110 * sc).toFixed(2) + ') scale(' + sc.toFixed(4) + ')');
    }

    var last = performance.now();
    function frame(now) {
      var dt = Math.min(0.05, (now - last) / 1000); last = now;
      var active = st.mode === 'run' && st.visible && !document.hidden;
      if (active) {
        if (st.lead > 0) {
          st.lead -= dt;
          st.level += (0 - st.level) * Math.min(1, dt * 1.6);
          if (st.lead <= 0) st.lastIdx = -1;
        } else {
          st.t += dt;
          if (cfg.cycles && st.t >= cfg.cycles * st.total) { st.t = cfg.cycles * st.total; finish(); }
          else {
            var p = phaseAt(st.seq, st.total, st.t);
            st.level = p.level;
            if (p.idx !== st.lastIdx) {
              st.lastIdx = p.idx;
              setText(phaseEl, lbl(p.ph)); setText(hintEl, hint(p.ph));
              vibrate(p.ph === 'out' ? 22 : 38);
              if (p.idx === 0) cyclesText();
            }
            var c = String(Math.max(1, Math.ceil(p.remain)));
            if (countEl.textContent !== c) countEl.textContent = c;
          }
        }
      } else if (st.mode !== 'run') {
        st.level += (0.3 - st.level) * Math.min(1, dt * 1.2);
      }
      if (st.amb) st.amb.setBreath(st.level);
      render(st.level);
      requestAnimationFrame(frame);
    }

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (es) {
        es.forEach(function (e) { st.visible = e.isIntersecting || root.classList.contains('zlb--full'); });
      }, { threshold: 0.15 }).observe(root);
    }

    setRhythm(key);
    sync();
    render(0.3);
    if (cfg.autostart) start(); else { showIdle(); paintPlay(); }
    requestAnimationFrame(frame);

    var api = { sync: sync };
    Players.push(api);
    return api;
  }

  /* ---------- Нижняя панель настроек ---------- */
  var sheet = null, scrim = null, sheetOpen = false, lastFocus = null;
  function openSettings(rh) {
    if (!sheet) {
      scrim = document.createElement('div'); scrim.className = 'zl-sheet-scrim'; scrim.hidden = true;
      sheet = document.createElement('div'); sheet.className = 'zl-sheet'; sheet.hidden = true;
      sheet.setAttribute('role', 'dialog'); sheet.setAttribute('aria-modal', 'true'); sheet.setAttribute('aria-label', 'Настройки дыхания');
      document.body.appendChild(scrim); document.body.appendChild(sheet);
      scrim.addEventListener('click', closeSettings);
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && sheetOpen) { e.stopPropagation(); closeSettings(); } }, true);
    }
    var pressed = function (b) { return ' aria-pressed="' + (b ? 'true' : 'false') + '"'; };
    var h = '<div class="zl-sheet__head"><b>Настройки дыхания</b><button class="zlb__icon" type="button" data-close aria-label="Закрыть">' + ICON.close + '</button></div>';
    if (rh) {
      h += '<div class="zl-sheet__label">Ритм</div><div class="zl-sheet__grid zl-sheet__grid--2">';
      Object.keys(rh.rhythms).forEach(function (k) {
        var r = rh.rhythms[k];
        h += '<button class="zl-opt" type="button" data-r="' + k + '"' + pressed(k === rh.key()) + '><b>' + esc(r.name) + ' · ' + esc(r.count) + '</b><span>' + esc(r.desc || '') + '</span></button>';
      });
      h += '</div>';
    }
    h += '<div class="zl-sheet__label">Как показывать</div><div class="zl-sheet__grid zl-sheet__grid--3">';
    VIZ.forEach(function (v) { h += '<button class="zl-opt zl-opt--icon" type="button" data-z="' + v[0] + '"' + pressed(v[0] === Settings.viz) + '><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + v[2] + '</svg><span>' + v[1] + '</span></button>'; });
    h += '</div><div class="zl-sheet__label">Звук</div><div class="zl-sheet__grid zl-sheet__grid--5">';
    SOUNDS.forEach(function (s) { h += '<button class="zl-opt zl-opt--icon" type="button" data-s="' + s[0] + '"' + pressed(s[0] === Settings.snd) + '><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + s[2] + '"/></svg><span>' + s[1] + '</span></button>'; });
    h += '</div>';
    sheet.innerHTML = h;
    $('[data-close]', sheet).addEventListener('click', closeSettings);
    $$('[data-r]', sheet).forEach(function (b) { b.addEventListener('click', function () { $$('[data-r]', sheet).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); rh.set(b.getAttribute('data-r')); }); });
    $$('[data-z]', sheet).forEach(function (b) { b.addEventListener('click', function () { $$('[data-z]', sheet).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); Settings.set('viz', b.getAttribute('data-z')); }); });
    $$('[data-s]', sheet).forEach(function (b) { b.addEventListener('click', function () { $$('[data-s]', sheet).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); Settings.set('snd', b.getAttribute('data-s')); }); });
    lastFocus = document.activeElement;
    scrim.hidden = false; sheet.hidden = false; sheetOpen = true;
    requestAnimationFrame(function () { scrim.classList.add('open'); sheet.classList.add('open'); });
    $('[data-close]', sheet).focus();
  }
  function closeSettings() {
    if (!sheetOpen) return;
    sheetOpen = false;
    scrim.classList.remove('open'); sheet.classList.remove('open');
    setTimeout(function () { if (!sheetOpen) { scrim.hidden = true; sheet.hidden = true; } }, 300);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  function init() { $$('.zlb[data-zlb]').forEach(function (el) { if (!el.__zlb) el.__zlb = Player(el); }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
