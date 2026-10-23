(function () {
  'use strict';
  var header = document.getElementById('top-bar');
  var dock = document.querySelector('.zl-dock');
  var palette = document.querySelector('[data-palette-next]');
  if (palette && window.ZLPalette) {
    ZLPalette.apply(document.documentElement.dataset.palette, false);
    palette.addEventListener('click', function () {
      ZLPalette.next();
      palette.classList.remove('is-turning');
      void palette.offsetWidth;
      palette.classList.add('is-turning');
    });
  }
  var modeTabs = Array.from(document.querySelectorAll('.zl-mode [data-home-mode]'));
  function mode(value, scroll) {
    document.documentElement.dataset.homeMode = value;
    try { localStorage.setItem('zl-home-mode', value); } catch (e) {}
    modeTabs.forEach(function (tab) {
      var on = tab.dataset.homeMode === value;
      tab.setAttribute('aria-selected', String(on));
      tab.tabIndex = on ? 0 : -1;
      var panel = document.getElementById(tab.getAttribute('aria-controls'));
      if (panel) panel.hidden = !on;
    });
    if (scroll) window.scrollTo({ top: 0, behavior: 'smooth' });
    updateRail();
    if (window.dispatchEvent) window.dispatchEvent(new Event('resize'));
  }
  modeTabs.forEach(function (tab) {
    tab.addEventListener('click', function () { mode(tab.dataset.homeMode, true); });
    tab.addEventListener('keydown', function (e) {
      if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
      e.preventDefault();
      var next = e.key === 'Home' ? modeTabs[0] : e.key === 'End' ? modeTabs[1] : modeTabs[1 - modeTabs.indexOf(tab)];
      mode(next.dataset.homeMode, true);
      next.focus();
    });
  });
  window.addEventListener('pageshow', function (event) {
    if (!modeTabs.length) return;
    var hash = window.location.hash;
    if (event && event.persisted) {
      var selected = document.documentElement.dataset.homeMode;
      try { selected = localStorage.getItem('zl-home-mode') || selected; } catch (e) {}
      mode(selected === 'me' ? 'me' : 'work', false);
    }
    if (hash === '#zl-work' || hash === '#zl-me') {
      window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
    }
  });
  var home = document.querySelector('.zl-prototype-home');
  var start = null;
  if (home) {
    home.addEventListener('touchstart', function (e) {
      if (e.target.closest('a, button, input, textarea, select, [contenteditable], .zl-library-rail, .zl-mood__field, .zl-weather')) { start = null; return; }
      var touch = e.touches[0];
      start = { x: touch.clientX, y: touch.clientY };
    }, { passive: true });
    home.addEventListener('touchend', function (e) {
      if (!start) return;
      var touch = e.changedTouches[0], dx = touch.clientX - start.x, dy = touch.clientY - start.y;
      start = null;
      if (Math.abs(dx) > 70 && Math.abs(dx) > Math.abs(dy) * 1.6) mode(dx < 0 ? 'me' : 'work', true);
    }, { passive: true });
  }
  var library = document.querySelector('.zl-home-library');
  var libraryTabs = Array.from(document.querySelectorAll('[data-library-tab]'));
  function currentRail() { return library && library.querySelector('.zl-library-panel:not([hidden]) .zl-library-rail'); }
  function updateRail() {
    var rail = currentRail();
    if (!rail) return;
    var max = Math.max(0, rail.scrollWidth - rail.clientWidth);
    library.querySelector('[data-rail-step="-1"]').disabled = rail.scrollLeft <= 1;
    library.querySelector('[data-rail-step="1"]').disabled = rail.scrollLeft >= max - 1;
  }
  function selectLibrary(tab) {
    libraryTabs.forEach(function (item) {
      var on = item === tab;
      item.setAttribute('aria-selected', String(on));
      item.tabIndex = on ? 0 : -1;
      document.getElementById(item.dataset.libraryTab).hidden = !on;
    });
    updateRail();
  }
  libraryTabs.forEach(function (tab) {
    tab.addEventListener('click', function () { selectLibrary(tab); });
    tab.addEventListener('keydown', function (e) {
      if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
      e.preventDefault();
      var next = e.key === 'Home' ? libraryTabs[0] : e.key === 'End' ? libraryTabs[1] : libraryTabs[1 - libraryTabs.indexOf(tab)];
      selectLibrary(next); next.focus();
    });
  });
  if (library) {
    library.querySelectorAll('[data-rail-step]').forEach(function (button) {
      button.addEventListener('click', function () {
        var rail = currentRail(), card = rail.querySelector('.zl-library-card');
        if (card) rail.scrollBy({ left: Number(button.dataset.railStep) * (card.getBoundingClientRect().width + 12), behavior: 'smooth' });
      });
    });
    library.querySelectorAll('.zl-library-rail').forEach(function (rail) {
      rail.addEventListener('scroll', updateRail, { passive: true });
      if (window.ResizeObserver) new ResizeObserver(updateRail).observe(rail);
    });
    window.addEventListener('resize', updateRail);
  }
  var me = document.getElementById('zl-me');
  function weatherHeight() {
    if (!me || me.hidden || !window.matchMedia('(min-width: 1100px)').matches) return;
    var state = me.querySelector('.zl-state-col'), actions = me.querySelector('.zl-action-col');
    var height = Math.max(state.getBoundingClientRect().height, actions.getBoundingClientRect().height);
    var controls = me.querySelector('.note-weather').getBoundingClientRect().height;
    me.style.setProperty('--zl-weather-height', Math.max(340, height - controls) + 'px');
  }
  if (me && window.ResizeObserver) {
    var columns = new ResizeObserver(weatherHeight);
    columns.observe(me.querySelector('.zl-state-col'));
    columns.observe(me.querySelector('.zl-action-col'));
    window.addEventListener('resize', weatherHeight);
  }
  var nav = document.getElementById('navbar'), returnFocus = null, inertElements = [];
  function navOpen() { return nav && getComputedStyle(nav).display !== 'none'; }
  if (nav) {
    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('.show_menu');
      if (trigger) returnFocus = trigger;
    }, true);
    new MutationObserver(function () {
      if (navOpen() && !inertElements.length) {
        inertElements = Array.from(document.body.children).filter(function (el) { return el !== nav && !el.inert && !['SCRIPT', 'STYLE', 'LINK'].includes(el.tagName); });
        inertElements.forEach(function (el) { el.inert = true; });
      } else if (!navOpen() && inertElements.length) {
        inertElements.forEach(function (el) { el.inert = false; });
        inertElements = [];
        if (returnFocus) { returnFocus.focus({ preventScroll: true }); returnFocus = null; }
      }
    }).observe(nav, { attributes: true, attributeFilter: ['style'] });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Tab' || !navOpen()) return;
      var items = Array.from(nav.querySelectorAll('a[href], button, input, select, textarea, [tabindex="0"]')).filter(function (el) { return !el.disabled && el.getClientRects().length; });
      var first = items[0], last = items[items.length - 1];
      if (!first) return;
      if (e.shiftKey && (document.activeElement === first || !nav.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && (document.activeElement === last || !nav.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
    });
  }
  var previousY = Math.max(0, window.scrollY), distance = 0, direction = 0;
  function reveal() { if (header) header.classList.remove('is-hidden'); if (dock) dock.classList.remove('is-hidden'); }
  window.addEventListener('scroll', function () {
    var y = Math.max(0, window.scrollY), delta = y - previousY, nextDirection = Math.sign(delta);
    previousY = y;
    if (navOpen() || document.activeElement.closest('input, textarea, select, [contenteditable="true"]')) { reveal(); return; }
    if (nextDirection !== direction) { distance = 0; direction = nextDirection; }
    distance += delta;
    if (y <= 80) { reveal(); return; }
    if (Math.abs(distance) < 22) return;
    var hide = distance > 0 && y > 120;
    if (header) header.classList.toggle('is-hidden', hide);
    if (dock) dock.classList.toggle('is-hidden', hide);
    distance = 0;
  }, { passive: true });
  if (header) header.addEventListener('focusin', reveal);
  if (dock) dock.addEventListener('focusin', reveal);
  if (modeTabs.length) {
    mode(document.documentElement.dataset.homeMode === 'me' || window.location.hash === '#zl-me' ? 'me' : 'work', false);
  } else {
    updateRail();
  }
})();

