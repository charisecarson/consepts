/* ZenLib: вкладки меню «Библиотека / Моё» */
(function () {
  'use strict';
  var nav = document.getElementById('navbar');
  if (!nav) return;
  var tabs = Array.prototype.slice.call(nav.querySelectorAll('[data-menu-tab]'));
  var panels = Array.prototype.slice.call(nav.querySelectorAll('[data-menu-panel]'));
  function get() { try { return localStorage.getItem('zl-menu-tab'); } catch (e) { return null; } }
  function select(k, save) {
    if (!panels.some(function (p) { return p.getAttribute('data-menu-panel') === k; })) k = 'lib';
    tabs.forEach(function (t) { t.setAttribute('aria-selected', String(t.getAttribute('data-menu-tab') === k)); });
    panels.forEach(function (p) { p.hidden = p.getAttribute('data-menu-panel') !== k; });
    if (save) try { localStorage.setItem('zl-menu-tab', k); } catch (e) {}
  }
  tabs.forEach(function (t) {
    t.addEventListener('click', function () { select(t.getAttribute('data-menu-tab'), true); });
    t.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      var i = tabs.indexOf(t), n = tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
      select(n.getAttribute('data-menu-tab'), true); n.focus();
    });
  });
  select(get() || 'lib', false);

  document.addEventListener('click', function (e) {
    var o = e.target.closest('.show_menu');
    if (o) {
      if (o.getAttribute('data-menu-open')) select(o.getAttribute('data-menu-open'), false);
      document.querySelectorAll('#show_menu_icon').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
      setTimeout(function () { var c = document.getElementById('close_menu'); if (c) c.focus(); }, 150);
    }
    if (e.target.closest('.mobile_menu_close')) {
      document.querySelectorAll('#show_menu_icon').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && getComputedStyle(nav).display !== 'none') {
      var c = document.getElementById('close_menu'); if (c) c.click();
    }
  });
})();

