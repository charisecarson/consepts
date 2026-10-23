(function () {
  'use strict';
  var form = document.getElementById('zl-ex-filter');
  if (!form || !window.ZL_EX_FILTER || !window.fetch || !window.AbortController) return;
  var results = document.getElementById('zl-ex-results');
  var cards = results.querySelector('.zl-ex-cards');
  var pagination = document.getElementById('zl-ex-pagination');
  var count = document.getElementById('zl-ex-count');
  var loading = document.getElementById('zl-ex-loading');
  var error = document.getElementById('zl-ex-error');
  var controller, timer, sequence = 0, retryPage = 1, retryAppend = false;
  var names = ['zl_state[]', 'zl_tech_act[]', 'zl_teh_type[]', 'zl_favorite', 'zl_search', 'zl_shelf'];
  var panelToggle = form.querySelector('[data-ex-panel-toggle]');
  var panel = document.getElementById('zl-ex-filter-panel');
  var selected = form.querySelector('[data-ex-selected]');
  var reset = form.querySelector('[data-ex-reset]');
  var heading = document.getElementById('zl-ex-shelf-title');
  var description = document.getElementById('zl-ex-shelf-description');
  function selection() {
    var inputs = Array.from(form.querySelectorAll('input[type="checkbox"]:checked, input[type="search"]')).filter(function (input) { return input.type !== 'search' || input.value.trim(); });
    var number = form.querySelector('[data-ex-filter-number]');
    if (number) number.textContent = inputs.length ? '(' + inputs.length + ')' : '';
    var shelf = form.querySelector('input[name="zl_shelf"]:checked');
    reset.hidden = !inputs.length && (!shelf || shelf.value === 'all');
    if (!selected) return;
    selected.replaceChildren();
    inputs.forEach(function (input) {
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'zl-ex-selected__chip';
      var label = input.type === 'search' ? 'Поиск: ' + input.value : input.closest('label').textContent.trim();
      button.textContent = label + ' ×';
      button.setAttribute('aria-label', 'Снять фильтр: ' + label);
      button.addEventListener('click', function () {
        if (input.type === 'search') input.value = '';
        else input.checked = false;
        selection();
        request(1, false);
      });
      selected.appendChild(button);
    });
  }
  function parameters() {
    var params = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      if (names.indexOf(key) !== -1 && String(value).trim() && !(key === 'zl_shelf' && value === 'all')) params.append(key, value);
    });
    return params;
  }
  function busy(value) {
    results.setAttribute('aria-busy', String(value));
    loading.hidden = !value;
    var more = pagination.querySelector('[data-ex-more]');
    if (more) more.setAttribute('aria-disabled', String(value));
  }
  function cancel() {
    clearTimeout(timer);
    sequence++;
    if (controller) controller.abort();
    busy(false);
  }
  async function request(page, append) {
    cancel();
    var ticket = sequence;
    controller = new AbortController();
    var params = parameters();
    params.set('zl_page', String(page));
    params.set('action', 'zl_ex_filter');
    var url = new URL(window.ZL_EX_FILTER.ajax, location.href);
    params.forEach(function (value, key) { url.searchParams.append(key, value); });
    error.hidden = true;
    retryPage = page;
    retryAppend = append;
    busy(true);
    try {
      var response = await fetch(url.href, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
      if (!response.ok) throw new Error('HTTP');
      var payload = await response.json();
      if (!payload.success || !payload.data || typeof payload.data.cards !== 'string' || typeof payload.data.pagination !== 'string') throw new Error('Response');
      if (ticket !== sequence) return;
      if (append) cards.insertAdjacentHTML('beforeend', payload.data.cards);
      else cards.innerHTML = payload.data.cards;
      pagination.innerHTML = payload.data.pagination;
      count.textContent = 'Найдено: ' + payload.data.total;
      if (heading && typeof payload.data.shelf_title === 'string') heading.textContent = payload.data.shelf_title;
      if (description && typeof payload.data.shelf_description === 'string') description.textContent = payload.data.shelf_description;
      if (!append) {
        var archive = new URL(form.action, location.href);
        parameters().forEach(function (value, key) { archive.searchParams.append(key, value); });
        history.replaceState(null, '', archive.href);
      }
    } catch (e) {
      if (ticket === sequence && e.name !== 'AbortError') error.hidden = false;
    } finally {
      if (ticket === sequence) busy(false);
    }
  }
  form.classList.add('is-enhanced');
  if (panelToggle && panel) {
    function panelOpen(open) {
      panelToggle.setAttribute('aria-expanded', String(open));
      panel.classList.toggle('is-collapsed', !open);
      panel.inert = !open;
    }
    panelOpen(panelToggle.getAttribute('aria-expanded') === 'true');
    panelToggle.addEventListener('click', function () { panelOpen(panelToggle.getAttribute('aria-expanded') !== 'true'); });
  }
  selection();
  form.addEventListener('submit', function (e) { e.preventDefault(); request(1, false); });
  form.addEventListener('change', function (e) {
    selection();
    if (e.target.type !== 'search') request(1, false);
  });
  form.addEventListener('input', function (e) {
    if (e.target.type !== 'search') return;
    selection();
    cancel();
    timer = setTimeout(function () { request(1, false); }, 300);
  });
  reset.addEventListener('click', function (e) {
    e.preventDefault();
    form.querySelectorAll('input').forEach(function (input) {
      if (input.type === 'checkbox') input.checked = false;
      else if (input.type === 'radio') input.checked = input.value === 'all';
      else if (input.type === 'search') input.value = '';
    });
    selection();
    request(1, false);
  });
  pagination.addEventListener('click', function (e) {
    var more = e.target.closest('[data-ex-more]');
    if (!more) return;
    e.preventDefault();
    if (results.getAttribute('aria-busy') === 'true') return;
    request(Number(more.getAttribute('data-ex-more')), true);
  });
  document.getElementById('zl-ex-retry').addEventListener('click', function () { request(retryPage, retryAppend); });
  form.querySelectorAll('.zl-ex-filter__toggle').forEach(function (toggle) {
    var body = document.getElementById(toggle.getAttribute('aria-controls'));
    function expand(open) {
      toggle.setAttribute('aria-expanded', String(open));
      body.classList.toggle('is-collapsed', !open);
      body.inert = !open;
    }
    if (window.matchMedia('(max-width: 767px)').matches) {
      expand(Boolean(body.querySelector('input:checked')));
    }
    toggle.addEventListener('click', function () { expand(toggle.getAttribute('aria-expanded') !== 'true'); });
  });
})();

