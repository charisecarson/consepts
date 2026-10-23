/* ZenLib: редактор заметок (#zlNote) и форма идеи (#zlIdea) */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var cfgOf = function (el) { try { return JSON.parse(el.getAttribute('data-cfg') || '{}'); } catch (e) { return {}; } };
  var store = {
    get: function (k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var richEmpty = function (html) { var d = document.createElement('div'); d.innerHTML = html || ''; return !d.textContent.replace(/\u00a0/g, ' ').trim(); };
  var FIELD_SIZING = !!(window.CSS && CSS.supports && CSS.supports('field-sizing', 'content'));
  function autosize(t) { if (FIELD_SIZING || !t.offsetParent) return; t.style.height = 'auto'; t.style.height = t.scrollHeight + 'px'; }

  var CHEV = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
  var GRIP = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>';

  /* ================= Заметка ================= */
  var note = document.getElementById('zlNote');
  if (note) {
    var C = cfgOf(note);
    var state = C.state || { title: '', zametka: '', list: [] };
    var newTask = function () { return { text: '', done: false, prior: false }; };
    if (!state.list.length) state.list.push({ title: '', tasks: [newTask()] });
    var foldKey = 'zl-lfk-fold-' + (C.pid || 0);
    var folded = C.pid && !C.home_editor ? (store.get(foldKey) || []) : [];
    var wrap = $('[data-sections]', note), statusEl = $('[data-status]', note), titleEl = $('[data-title]', note);
    var dirty = false, timer = null, saving = false, revision = 0;

    titleEl.value = state.title || '';
    titleEl.addEventListener('input', function () { state.title = titleEl.value; changed(); });

    var homeEl = $('[data-home]', note);
    if (homeEl) {
      homeEl.checked = !!state.home;
      homeEl.addEventListener('change', function () { state.home = homeEl.checked; changed(); });
    }

    var mainEl = $('[data-home-main]', note);
    if (mainEl) {
      mainEl.checked = !!state.home_main;
      mainEl.addEventListener('change', function () { state.home_main = mainEl.checked; changed(); });
    }

    var zametkaArea = $('[data-zametka]', note);
    if (zametkaArea) {
      zametkaArea.innerHTML = state.zametka || '';
      ZLRich.bind(zametkaArea.closest('.zn-rich'), function () { state.zametka = zametkaArea.innerHTML; changed(); });
    }

    state.color = state.color || 'white';
    function paintColor() {
      $$('[data-color]', note).forEach(function (b) {
        var on = b.getAttribute('data-color') === state.color;
        b.setAttribute('aria-checked', String(on));
        b.classList.toggle('is-on', on);
      });
      $$('[data-color-dot]').forEach(function (d) { d.className = 'zn-dot zn-c--' + state.color; });
    }
    $$('[data-color]', note).forEach(function (b) {
      b.addEventListener('click', function () {
        if (state.color === b.getAttribute('data-color')) return;
        state.color = b.getAttribute('data-color');
        paintColor(); changed();
      });
    });
    paintColor();

    $$('[data-toggle-title]').forEach(function (btn) {
      var field = document.getElementById(btn.getAttribute('data-toggle-title'));
      if (!field) return;
      btn.addEventListener('click', function () {
        var show = field.hasAttribute('hidden');
        if (show) field.removeAttribute('hidden'); else field.setAttribute('hidden', '');
        btn.setAttribute('aria-expanded', String(show));
        btn.classList.toggle('is-on', show);
        if (show) { var f = field.querySelector('input, [contenteditable]'); if (f) f.focus(); }
      });
    });

    function setStatus(t) { statusEl.textContent = t; }
    function changed() {
      dirty = true;
      revision++;
      if (!C.pid) { setStatus('Не сохранено'); return; }
      setStatus('Сохраняю…');
      clearTimeout(timer);
      timer = setTimeout(save, 900);
    }
    function save() {
      if (saving) return;
      saving = true;
      var sentRevision = revision;
      var fd = new FormData();
      fd.append('action', 'zl_lfk_save'); fd.append('nonce', C.nonce); fd.append('pid', C.pid);
      fd.append('data', JSON.stringify(state));
      fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j.success) throw 0;
          saving = false;
          if (revision !== sentRevision) { save(); return; }
          dirty = false; setStatus('Сохранено в ' + j.data.at);
        })
        .catch(function () { saving = false; setStatus('Не сохранилось — нажми «Сохранить»'); });
    }
    window.addEventListener('beforeunload', function (e) { if (dirty && !note.__submitting) { e.preventDefault(); e.returnValue = ''; } });

    function saveFold() { if (C.pid) store.set(foldKey, folded); }
    function count(sec) {
      var all = sec.tasks.filter(function (t) { return t.text.trim(); });
      return all.filter(function (t) { return t.done; }).length + ' / ' + all.length;
    }
    function render(focus) {
      wrap.innerHTML = state.list.map(function (sec, si) {
        var isF = !C.home_editor && folded.indexOf(si) >= 0;
        return '<section class="zn-sec' + (isF ? ' is-folded' : '') + '" data-si="' + si + '">' +
          '<div class="zn-sec__head">' +
            '<button type="button" class="zn-grip zn-grip--sec" data-act="grip-sec" aria-label="Переместить раздел: стрелки вверх и вниз">' + GRIP + '</button>' +
            '<button type="button" class="zn-fold" data-act="fold" aria-expanded="' + (!isF) + '" aria-label="' + (isF ? 'Развернуть' : 'Свернуть') + ' раздел">' + CHEV + '</button>' +
            '<input type="text" class="zn-sec__title" placeholder="Раздел" value="' + esc(sec.title) + '">' +
            '<span class="zn-sec__count">' + count(sec) + '</span>' +
            '<button type="button" class="zn-x" data-act="del-section" aria-label="Удалить раздел"' + (state.list.length <= 1 ? ' disabled' : '') + '>×</button>' +
          '</div>' +
          '<div class="zn-sec__body"' + (isF ? ' hidden' : '') + '>' +
            '<div class="zn-tasks">' + sec.tasks.map(function (t, ti) {
              return '<div class="zn-task' + (t.done ? ' is-done' : '') + (t.prior ? ' is-prior' : '') + '" data-ti="' + ti + '">' +
                '<button type="button" class="zn-grip" data-act="grip" aria-label="Переместить: стрелки вверх и вниз">' + GRIP + '</button>' +
                '<label class="zn-check"><input type="checkbox" data-act="done"' + (t.done ? ' checked' : '') + ' aria-label="Выполнено"><span aria-hidden="true"></span></label>' +
                '<button type="button" class="zn-prior" data-act="prior" aria-pressed="' + (!!t.prior) + '" aria-label="Приоритет">!</button>' +
                '<textarea class="zn-task__text" rows="1" placeholder="Пункт">' + esc(t.text) + '</textarea>' +
                '<button type="button" class="zn-x" data-act="del-task" aria-label="Удалить пункт">×</button>' +
              '</div>';
            }).join('') + '</div>' +
            '<div class="zn-sec__foot">' +
              '<button type="button" class="zn-link" data-act="add-task">+ Пункт</button>' +
              '<button type="button" class="zn-link" data-act="done-down">Сделанное вниз</button>' +
            '</div>' +
          '</div>' +
        '</section>';
      }).join('');
      sizeAll();
      if (focus) { var f = $(focus, wrap); if (f) f.focus(); }
    }
    function sizeAll() { $$('.zn-task__text', wrap).forEach(autosize); }
    if (!FIELD_SIZING) {
      window.addEventListener('resize', sizeAll);
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(sizeAll);
    }
    var idx = function (el) {
      var s = el.closest('.zn-sec'), t = el.closest('.zn-task');
      return { si: s ? +s.dataset.si : -1, ti: t ? +t.dataset.ti : -1 };
    };
    var taskSel = function (si, ti) { return '.zn-sec[data-si="' + si + '"] .zn-task[data-ti="' + ti + '"] .zn-task__text'; };
    function updCount(si) { var el = $('.zn-sec[data-si="' + si + '"] .zn-sec__count', wrap); if (el) el.textContent = count(state.list[si]); }
    function reorderSections(order) {
      var old = state.list;
      state.list = order.map(function (k) { return old[k]; });
      folded = order.reduce(function (a, k, n) { if (folded.indexOf(k) >= 0) a.push(n); return a; }, []);
      saveFold();
      return order.some(function (v, k) { return v !== k; });
    }

    wrap.addEventListener('input', function (e) {
      var i = idx(e.target);
      if (i.si < 0) return;
      if (e.target.classList.contains('zn-sec__title')) state.list[i.si].title = e.target.value;
      else if (e.target.classList.contains('zn-task__text')) { state.list[i.si].tasks[i.ti].text = e.target.value; autosize(e.target); updCount(i.si); }
      changed();
    });
    wrap.addEventListener('change', function (e) {
      if (e.target.dataset.act !== 'done') return;
      var i = idx(e.target);
      state.list[i.si].tasks[i.ti].done = e.target.checked;
      e.target.closest('.zn-task').classList.toggle('is-done', e.target.checked);
      if (e.target.checked && navigator.vibrate) try { navigator.vibrate(12); } catch (x) {}
      updCount(i.si); changed();
    });
    wrap.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-act]');
      if (!b || b.classList.contains('zn-grip')) return;
      var i = idx(b), sec = state.list[i.si], a = b.dataset.act;
      if (a === 'fold') {
        if (C.home_editor) return;
        var p = folded.indexOf(i.si);
        if (p >= 0) folded.splice(p, 1); else folded.push(i.si);
        saveFold();
        render(); return;
      }
      if (a === 'del-section') { if (state.list.length > 1) { state.list.splice(i.si, 1); folded = folded.filter(function (x) { return x !== i.si; }).map(function (x) { return x > i.si ? x - 1 : x; }); saveFold(); } render(); }
      else if (a === 'del-task') { if (sec.tasks.length > 1) sec.tasks.splice(i.ti, 1); else sec.tasks[0] = newTask(); render(); }
      else if (a === 'prior') { var t = sec.tasks[i.ti]; t.prior = !t.prior; b.setAttribute('aria-pressed', String(t.prior)); b.closest('.zn-task').classList.toggle('is-prior', t.prior); }
      else if (a === 'add-task') { sec.tasks.push(newTask()); render(taskSel(i.si, sec.tasks.length - 1)); }
      else if (a === 'done-down') {
        sec.tasks = sec.tasks.filter(function (t) { return !t.done; }).concat(sec.tasks.filter(function (t) { return t.done; }));
        render();
      }
      changed();
    });
    wrap.addEventListener('keydown', function (e) {
      if (e.target.classList.contains('zn-grip') && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
        e.preventDefault();
        var i = idx(e.target), step = e.key === 'ArrowUp' ? -1 : 1;
        if (e.target.dataset.act === 'grip-sec') {
          var ts = i.si + step;
          if (ts < 0 || ts >= state.list.length) return;
          var order = state.list.map(function (s, k) { return k; });
          order.splice(ts, 0, order.splice(i.si, 1)[0]);
          reorderSections(order);
          render('.zn-sec[data-si="' + ts + '"] .zn-grip--sec');
          changed(); return;
        }
        var tasks = state.list[i.si].tasks, to = i.ti + step;
        if (to < 0 || to >= tasks.length) return;
        tasks.splice(to, 0, tasks.splice(i.ti, 1)[0]);
        render('.zn-sec[data-si="' + i.si + '"] .zn-task[data-ti="' + to + '"] .zn-grip');
        changed(); return;
      }
      if (e.key !== 'Enter' || e.shiftKey || !e.target.classList.contains('zn-task__text')) return;
      e.preventDefault();
      var j = idx(e.target);
      state.list[j.si].tasks.splice(j.ti + 1, 0, newTask());
      render(taskSel(j.si, j.ti + 1)); changed();
    });

    /* Перетаскивание пунктов и разделов */
    var drag = null;
    wrap.addEventListener('pointerdown', function (e) {
      var g = e.target.closest('.zn-grip');
      if (!g || e.button > 0) return;
      e.preventDefault();
      var isSec = g.dataset.act === 'grip-sec';
      var row = g.closest(isSec ? '.zn-sec' : '.zn-task');
      drag = { sec: isSec, on: !isSec, row: row, list: row.parentNode, y: e.clientY, id: e.pointerId, si: idx(g).si };
      if (!isSec) row.classList.add('is-drag');
      try { g.setPointerCapture(e.pointerId); } catch (x) {}
    });
    function startSec(d) {
      var t0 = d.row.getBoundingClientRect().top;
      wrap.classList.add('is-sorting');
      d.row.classList.add('is-drag');
      d.y += d.row.getBoundingClientRect().top - t0;
      d.on = true;
      if (navigator.vibrate) try { navigator.vibrate(8); } catch (x) {}
    }
    wrap.addEventListener('pointermove', function (e) {
      if (!drag || e.pointerId !== drag.id) return;
      if (!drag.on) { if (Math.abs(e.clientY - drag.y) < 6) return; startSec(drag); }
      var row = drag.row, dy = e.clientY - drag.y;
      var prev = row.previousElementSibling, next = row.nextElementSibling, before;
      if (prev && dy < -prev.offsetHeight / 2) {
        before = row.offsetTop; drag.list.insertBefore(row, prev); drag.y += row.offsetTop - before;
      } else if (next && dy > next.offsetHeight / 2) {
        before = row.offsetTop; drag.list.insertBefore(next, row); drag.y += row.offsetTop - before;
      }
      row.style.transform = 'translateY(' + (e.clientY - drag.y) + 'px)';
    });
    function drop() {
      if (!drag) return;
      var d = drag, moved = false; drag = null;
      wrap.classList.remove('is-sorting');
      d.row.classList.remove('is-drag'); d.row.style.transform = '';
      if (!d.on) return;
      if (d.sec) {
        moved = reorderSections($$('.zn-sec', wrap).map(function (r) { return +r.dataset.si; }));
      } else {
        var old = state.list[d.si].tasks, order = $$('.zn-task', d.list).map(function (r) { return +r.dataset.ti; });
        moved = order.some(function (v, k) { return v !== k; });
        state.list[d.si].tasks = order.map(function (k) { return old[k]; });
      }
      render();
      if (moved) changed();
    }
    wrap.addEventListener('pointerup', drop);
    wrap.addEventListener('pointercancel', drop);

    $('[data-add-section]', note).addEventListener('click', function () {
      state.list.push({ title: '', tasks: [newTask()] });
      render('.zn-sec[data-si="' + (state.list.length - 1) + '"] .zn-sec__title'); changed();
    });
    note.addEventListener('submit', function (e) {
      if (C.home_editor) { e.preventDefault(); clearTimeout(timer); save(); return; }
      note.__submitting = true;
      clearTimeout(timer);
      if (zametkaArea) state.zametka = richEmpty(zametkaArea.innerHTML) ? '' : zametkaArea.innerHTML;
      note.querySelector('[name="zl_lfk_data"]').value = JSON.stringify(state);
      var btn = note.querySelector('[type="submit"]'); btn.disabled = true; btn.textContent = 'Сохраняю…';
    });
    render();
  }

  /* ================= Идея ================= */
  var idea = document.getElementById('zlIdea');
  if (idea) {
    var IC = cfgOf(idea);
    var S = IC.state || { title: '', text: '', tema: [], note: 0 };
    var choices = IC.choices || {};
    S.tema.forEach(function (v) { if (!(v in choices)) choices[v] = v; });
    var chips = $('[data-chips]', idea), area = $('[data-text]', idea), custom = $('[data-custom]', idea), sel = $('[data-note]', idea), title = $('[data-title]', idea);

    title.value = S.title || '';
    area.innerHTML = S.text || '';
    sel.value = String(S.note || 0);
    if (sel.value !== String(S.note || 0)) sel.value = '0';

    function drawChips() {
      chips.innerHTML = Object.keys(choices).map(function (v) {
        var on = S.tema.indexOf(v) >= 0;
        return '<button type="button" class="zn-chip" data-v="' + esc(v) + '" aria-pressed="' + on + '">' + esc(choices[v]) + '</button>';
      }).join('') || '<span class="zn-empty">Добавь первую тему ниже</span>';
    }
    chips.addEventListener('click', function (e) {
      var b = e.target.closest('.zn-chip'); if (!b) return;
      var v = b.getAttribute('data-v'), p = S.tema.indexOf(v);
      if (p >= 0) S.tema.splice(p, 1); else S.tema.push(v);
      b.setAttribute('aria-pressed', String(p < 0));
    });
    function addCustom() {
      var v = custom.value.trim(); if (!v) return;
      if (!(v in choices)) choices[v] = v;
      if (S.tema.indexOf(v) < 0) S.tema.push(v);
      custom.value = ''; drawChips();
    }
    $('[data-add-custom]', idea).addEventListener('click', addCustom);
    custom.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); addCustom(); } });

    ZLRich.bind(area.closest('.zn-rich'));

    idea.addEventListener('submit', function () {
      if (custom.value.trim()) addCustom();
      var html = area.innerHTML.replace(/<br\s*\/?>/gi, '').replace(/&nbsp;/g, ' ').trim() ? area.innerHTML : '';
      idea.querySelector('[name="zl_idea_data"]').value = JSON.stringify({ title: title.value, text: html, tema: S.tema, note: +sel.value || 0 });
      var btn = idea.querySelector('[type="submit"]'); btn.disabled = true; btn.textContent = 'Сохраняю…';
    });
    drawChips();
  }
})();

