/* ZenLib: главная — панель дня и «Как ты сейчас?» */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var Z = window.ZL || {};

  $$('[data-home-collapse]').forEach(function (button) {
    var body = document.getElementById(button.getAttribute('aria-controls'));
    if (!body) return;
    var key = 'zl-' + button.getAttribute('data-home-collapse') + '-open';
    var animation = null;
    var open = true;
    try { open = localStorage.getItem(key) !== '0'; } catch (e) {}
    button.setAttribute('aria-expanded', String(open));
    body.hidden = !open;
    button.addEventListener('click', function () {
      var height = body.hidden ? 0 : body.getBoundingClientRect().height;
      if (animation) { animation.cancel(); animation = null; }
      var next = button.getAttribute('aria-expanded') !== 'true';
      button.setAttribute('aria-expanded', String(next));
      try { localStorage.setItem(key, next ? '1' : '0'); } catch (e) {}
      body.hidden = false;
      if (!body.animate) { body.hidden = !next; return; }
      var target = next ? body.getBoundingClientRect().height : 0;
      animation = body.animate([
        { height: height + 'px', opacity: next ? 0 : 1, overflow: 'hidden' },
        { height: target + 'px', opacity: next ? 1 : 0, overflow: 'hidden' }
      ], { duration: 220, easing: 'ease', fill: 'both' });
      var current = animation;
      current.onfinish = function () {
        if (animation !== current) return;
        body.hidden = !next;
        current.cancel(); animation = null;
        if (next) window.dispatchEvent(new Event('resize'));
      };
    });
  });


  function post(action, data) {
    var fd = new FormData();
    fd.append('action', action); fd.append('nonce', Z.nonce || '');
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(Z.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (!j || !j.success) throw new Error('fail'); return j.data; });
  }
  function flash(el) { el.classList.add('is-err'); setTimeout(function () { el.classList.remove('is-err'); }, 900); }

  /* ---------- Обязательное ---------- */
  var day = $('.zl-day[data-pid]');
  if (day) {
    var pid = day.getAttribute('data-pid');
    var countDaily = function () {
      var all = $$('.zl-check', day), on = all.filter(function (b) { return b.getAttribute('aria-pressed') === 'true'; }).length;
      var c = $('[data-daily-count]', day), bar = $('[data-daily-bar]', day);
      if (c) c.textContent = on + ' / ' + all.length;
      if (bar) bar.style.width = (all.length ? Math.round(on / all.length * 100) : 0) + '%';
      $$('[data-part-tab]', day).forEach(function (t) {
        var p = t.getAttribute('data-part-tab'), items = $$('.zl-check[data-part="' + p + '"]', day);
        var n = items.filter(function (b) { return b.getAttribute('aria-pressed') === 'true'; }).length;
        var s = $('small', t); if (s) s.textContent = n + ' / ' + items.length;
      });
    };
    $$('[data-part-tab]', day).forEach(function (t) {
      t.addEventListener('click', function () {
        var p = t.getAttribute('data-part-tab');
        $$('[data-part-tab]', day).forEach(function (x) { x.setAttribute('aria-selected', String(x === t)); });
        $$('[data-part-panel]', day).forEach(function (x) { x.hidden = x.getAttribute('data-part-panel') !== p; });
      });
    });
    day.addEventListener('click', function (e) {
      var b = e.target.closest('.zl-check');
      if (!b) return;
      var on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', String(on)); countDaily();
      if (on && navigator.vibrate) try { navigator.vibrate(12); } catch (x) {}
      post('zl_daily', { pid: pid, part: b.getAttribute('data-part'), val: b.getAttribute('data-val'), on: on ? 1 : 0 })
        .catch(function () { b.setAttribute('aria-pressed', String(!on)); countDaily(); flash(b); });
    });

    /* ---------- План дня ---------- */
    var plan = $('.zl-plan', day);
    if (plan) {
      var countPlan = function (pct) {
        var all = $$('.zl-task', plan), on = all.filter(function (b) { return b.getAttribute('aria-pressed') === 'true'; }).length;
        var c = $('[data-plan-count]', plan), p = $('[data-plan-pct]', plan);
        if (c) c.textContent = on + ' / ' + all.length;
        if (p) p.textContent = (pct != null ? pct : (all.length ? Math.round(on / all.length * 100) : 0)) + '%';
      };
      plan.addEventListener('click', function (e) {
        var b = e.target.closest('.zl-task');
        if (!b) return;
        var on = b.getAttribute('aria-pressed') !== 'true';
        b.setAttribute('aria-pressed', String(on)); countPlan();
        post('zl_plan', { pid: pid, s: b.getAttribute('data-s'), t: b.getAttribute('data-t'), on: on ? 1 : 0 })
          .then(function (d) { countPlan(d.pct); })
          .catch(function () { b.setAttribute('aria-pressed', String(!on)); countPlan(); flash(b); });
      });
    }
  }

  /* ---------- Как ты сейчас? ---------- */
  var mood = $('.zl-mood[data-mood]');
  if (mood) {
    var field = $('.zl-mood__field', mood), dots = $('.zl-mood__dots', mood), out = $('[data-mood-out]', mood);
    var data = {};
    try { data = JSON.parse(mood.getAttribute('data-mood') || '{}'); } catch (e) {}
    var sg = function (n) { n = Math.round(n); return n > 0 ? '+' + n : (n < 0 ? '−' + Math.abs(n) : '0'); };
    var pos = function (t) { return { x: (t.v / 10 + 0.5) * 100, y: (0.5 - t.e / 10) * 100 }; };
    var GLYPH = '<svg class="zl-glyph" width="30" height="30" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="14" stroke-dasharray="2 4"/><circle class="dot" cx="20" cy="20" r="6"/></svg>';
    var ARROW = '<svg class="zl-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

    function draw() {
      var taps = data.taps || [];
      if (taps.length) {
        var mv = 0, me = 0;
        taps.forEach(function (t) { mv += +t.v; me += +t.e; });
        data.mean = [mv / taps.length, me / taps.length];
      } else data.mean = null;
      var h = '';
      taps.forEach(function (t) {
        var p = pos(t);
        h += '<span class="zl-mood__dot" style="left:' + p.x.toFixed(1) + '%;top:' + p.y.toFixed(1) + '%"></span>' +
             '<span class="zl-mood__time" style="left:' + p.x.toFixed(1) + '%;top:' + p.y.toFixed(1) + '%">' + esc(t.h) + '</span>';
      });
      if (data.mean) {
        var m = pos({ v: data.mean[0], e: data.mean[1] });
        h += '<span class="zl-mood__mean" style="left:' + m.x.toFixed(1) + '%;top:' + m.y.toFixed(1) + '%"></span>';
      }
      dots.innerHTML = h;
      mood.classList.toggle('has-taps', taps.length > 0);
      if (!taps.length) { out.hidden = true; out.innerHTML = ''; return; }
      var L = data.last;
      var r = '<div class="zl-mood__head"><div class="zl-mood__sum"><b>' + (data.word ? 'Сегодня в основном ' + esc(data.word) : 'Сохраняю…') + '</b><span>настр. ' + sg(data.mean[0]) + ' · энергия ' + sg(data.mean[1]) + ' · отметок: ' + taps.length + '</span></div>' + chart(taps) + '</div>';
      if (L && L.say) r += '<p class="zl-mood__say"><span class="zl-mood__last">Последняя отметка в ' + esc(L.h) + ' — ' + esc(L.word) + '</span>' + esc(L.say) + '</p>';
      if (L && L.recs && L.recs.length) {
        r += '<div class="zl-mood__label">' + (data.part === 'night' ? 'Чтобы уснуть' : 'Попробуй сейчас') + '</div><div class="zl-recs">';
        L.recs.forEach(function (x) {
          r += '<a class="zl-rec" href="' + esc(x.u) + '">' + GLYPH + '<span class="zl-rec__t"><b>' + esc(x.t) + '</b>' + (x.m ? '<small>' + esc(x.m) + '</small>' : '') + '</span>' + ARROW + '</a>';
        });
        r += '</div>';
      }
      r += '<div class="zl-mood__actions">' + (L && L.link ? '<a class="zl-btn zl-btn--line" href="' + esc(L.link) + '">Все техники для этого</a>' : '') +
           '<button class="zl-btn zl-btn--line" type="button" data-undo>Убрать последнюю отметку</button></div>';
      out.innerHTML = r; out.hidden = false;
    }

    function chart(taps) {
      var W = 112, H = 40, P = 5;
      var min = function (t) { var p = String(t.h || '').split(':'); return (+p[0] || 0) * 60 + (+p[1] || 0); };
      var ms = taps.map(min), a = Math.min.apply(null, ms), b = Math.max.apply(null, ms), n = taps.length;
      var X = function (i) { return n < 2 ? W / 2 : (b - a >= 5 ? P + (ms[i] - a) / (b - a) * (W - 2 * P) : P + i / (n - 1) * (W - 2 * P)); };
      var Y = function (v) { return (H / 2 - (+v) / 5 * (H / 2 - P)).toFixed(1); };
      var line = function (k) { return taps.map(function (t, i) { return X(i).toFixed(1) + ',' + Y(t[k]); }).join(' '); };
      var s = '<svg class="zl-mood__chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Настроение за день: ' + taps.map(function (t) { return t.h + ' ' + sg(t.v); }).join(', ') + '">' +
        '<line class="zl-mood__zero" x1="0" y1="' + H / 2 + '" x2="' + W + '" y2="' + H / 2 + '"/>';
      if (n > 1) s += '<polyline class="zl-mood__en" points="' + line('e') + '"/><polyline class="zl-mood__ln" points="' + line('v') + '"/>';
      taps.forEach(function (t, i) { s += '<circle class="zl-mood__pt' + (i === n - 1 ? ' is-last' : '') + '" cx="' + X(i).toFixed(1) + '" cy="' + Y(t.v) + '" r="' + (i === n - 1 ? 3.2 : 2) + '"/>'; });
      return s + '</svg>';
    }

    field.addEventListener('click', function (e) {
      var rc = field.getBoundingClientRect();
      var x = Math.min(0.96, Math.max(0.04, (e.clientX - rc.left) / rc.width));
      var y = Math.min(0.94, Math.max(0.06, (e.clientY - rc.top) / rc.height));
      if (!e.clientX && !e.clientY) { x = 0.5; y = 0.5; }
      var v = Math.round((x - 0.5) * 100) / 10, en = Math.round((0.5 - y) * 100) / 10;
      var now = new Date();
      data.last = null; data.word = null;
      data.taps = (data.taps || []).concat([{ h: ('0' + now.getHours()).slice(-2) + ':' + ('0' + now.getMinutes()).slice(-2), v: v, e: en }]);
      draw();
      mood.classList.add('is-busy');
      post('zl_mood_add', { v: v, e: en })
        .then(function (d) { data = d; draw(); })
        .catch(function () { data.taps.pop(); draw(); flash(field); })
        .then(function () { mood.classList.remove('is-busy'); });
    });
    out.addEventListener('click', function (e) {
      if (!e.target.closest('[data-undo]')) return;
      mood.classList.add('is-busy');
      post('zl_mood_undo', {})
        .then(function (d) { data = d; draw(); })
        .catch(function () {})
        .then(function () { mood.classList.remove('is-busy'); });
    });
    draw();
  }
})();

