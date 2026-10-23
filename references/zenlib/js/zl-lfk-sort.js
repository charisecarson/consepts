(function () {
  'use strict';
  var list = document.querySelector('[data-lfk-sort]');
  if (!list) return;
  var cfg = (function () { try { return JSON.parse(list.getAttribute('data-cfg') || '{}'); } catch (e) { return {}; } })();

  function save() {
    var fd = new FormData();
    fd.append('action', 'zl_lfk_order');
    fd.append('nonce', cfg.nonce);
    Array.prototype.forEach.call(list.children, function (row) { fd.append('order[]', row.getAttribute('data-id')); });
    fetch(cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' });
  }

  var drag = null;
  list.addEventListener('pointerdown', function (e) {
    var g = e.target.closest('.zn-grip');
    if (!g || e.button > 0) return;
    e.preventDefault();
    drag = { row: g.closest('.item'), y: e.clientY, id: e.pointerId, on: false };
    try { g.setPointerCapture(e.pointerId); } catch (x) {}
  });
  list.addEventListener('pointermove', function (e) {
    if (!drag || e.pointerId !== drag.id) return;
    if (!drag.on) {
      if (Math.abs(e.clientY - drag.y) < 6) return;
      drag.on = true;
      list.classList.add('is-sorting');
      drag.row.classList.add('is-drag');
      if (navigator.vibrate) try { navigator.vibrate(8); } catch (x) {}
    }
    var row = drag.row, dy = e.clientY - drag.y;
    var prev = row.previousElementSibling, next = row.nextElementSibling, before;
    if (prev && dy < -prev.offsetHeight / 2) {
      before = row.offsetTop; list.insertBefore(row, prev); drag.y += row.offsetTop - before;
    } else if (next && dy > next.offsetHeight / 2) {
      before = row.offsetTop; list.insertBefore(next, row); drag.y += row.offsetTop - before;
    }
    row.style.transform = 'translateY(' + (e.clientY - drag.y) + 'px)';
  });
  function drop() {
    if (!drag) return;
    var moved = drag.on;
    list.classList.remove('is-sorting');
    drag.row.classList.remove('is-drag');
    drag.row.style.transform = '';
    drag = null;
    if (moved) save();
  }
  list.addEventListener('pointerup', drop);
  list.addEventListener('pointercancel', drop);

  list.addEventListener('keydown', function (e) {
    if (!e.target.classList.contains('zn-grip') || (e.key !== 'ArrowUp' && e.key !== 'ArrowDown')) return;
    e.preventDefault();
    var row = e.target.closest('.item'), sib = e.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling;
    if (!sib) return;
    if (e.key === 'ArrowUp') list.insertBefore(row, sib); else list.insertBefore(sib, row);
    e.target.focus();
    save();
  });
})();
