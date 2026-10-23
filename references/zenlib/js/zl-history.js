(function () {
	'use strict';
	var root = document.querySelector('[data-zl-history]');
	if (!root) return;
	var cfg = window.ZL_HISTORY || {}, owner = null, auth = null, blocked = false, version = 0, bootVersion = 0, page = 1, catalog = [], rows = [], loading = false, mutating = false, preferredPractice = '0';
	var node = function (name) { return root.querySelector('[data-h-' + name + ']'); };
	var status = node('status'), content = node('content'), feed = node('feed'), more = node('more'), practice = node('practice'), period = node('period');
	function say(message) { status.textContent = message; }
	function clearPrivate() { preferredPractice = practice.value || preferredPractice; version++; bootVersion++; auth = null; rows = []; catalog = []; feed.replaceChildren(); node('choices').replaceChildren(); practice.replaceChildren(); content.hidden = true; node('completed').textContent = '0'; node('duration').textContent = '0 мин'; node('days').textContent = '0'; }
	function request(action, values) {
		var body = new URLSearchParams(), controller = new AbortController();
		var timeout = setTimeout(function () { controller.abort(); }, 15000);
		body.set('action', action);
		Object.keys(values || {}).forEach(function (key) { body.set(key, values[key]); });
		return fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: body, signal: controller.signal }).then(function (response) {
			return response.json().then(function (json) { if (!response.ok || !json.success) throw new Error(json.data && json.data.code || 'network'); return json.data; });
		}).finally(function () { clearTimeout(timeout); });
	}
	function boot() {
		if (blocked) return Promise.reject(new Error('account'));
		var ticket = ++bootVersion;
		return request('zl_history_bootstrap', {}).then(function (data) {
			if (blocked || ticket !== bootVersion) throw new Error('stale');
			if (owner && (!data.auth || owner !== data.user)) { blocked = true; clearPrivate(); throw new Error('account'); }
			if (!data.auth) { clearPrivate(); say('Войди, чтобы просмотреть историю.'); var link = document.createElement('a'); link.href = cfg.login; link.textContent = 'Войти'; status.appendChild(document.createTextNode(' ')); status.appendChild(link); throw new Error('guest'); }
			owner = data.user; auth = data; catalog = data.practices; content.hidden = false; renderChoices();
			return data;
		});
	}
	function error(err) {
		if (err.message === 'guest' || err.message === 'stale') return;
		if (err.message === 'account' || blocked) { say('Аккаунт изменился. Обнови страницу для работы с историей.'); return; }
		if (err.message === 'auth' || err.message === 'nonce') { clearPrivate(); say('Обнови страницу, чтобы снова войти в историю.'); return; }
		say(err.message === 'dates' ? 'Укажи корректные даты: начало не позже окончания, окончание не позже сегодня.' : 'Не удалось загрузить или сохранить изменения. Подключись к сети и попробуй ещё раз.');
	}
	function duration(seconds) {
		if (seconds < 60) return seconds + ' сек';
		var minutes = Math.floor(seconds / 60), hours = Math.floor(minutes / 60);
		return hours ? hours + ' ч ' + minutes % 60 + ' мин' : minutes + ' мин';
	}
	function element(tag, text, className) { var el = document.createElement(tag); if (text !== undefined) el.textContent = text; if (className) el.className = className; return el; }
	function renderChoices() {
		var selectedId = practice.value || preferredPractice, choices = node('choices');
		choices.replaceChildren(); practice.replaceChildren();
		var all = element('option', 'Все выбранные'); all.value = '0'; practice.appendChild(all);
		catalog.forEach(function (item) {
			if (item.selected) { var option = element('option', item.title); option.value = item.id; practice.appendChild(option); }
			var label = element('label', undefined, 'zl-history__choice'), input = element('input'); input.type = 'checkbox'; input.checked = item.selected; input.disabled = mutating; input.setAttribute('aria-label', item.title);
			label.dataset.title = item.title.toLocaleLowerCase('ru'); label.appendChild(input); label.appendChild(element('span', item.title)); choices.appendChild(label);
			input.addEventListener('change', function () {
				if (mutating) { input.checked = item.selected; return; }
				var desired = input.checked; mutating = true; input.disabled = true; version++; more.hidden = true;
				boot().then(function () { return request('exw_history_select', { practice: item.id, selected: desired ? '1' : '0', nonce: auth.nonce }); }).then(function (reply) {
					if (blocked || !auth) throw new Error('account');
					item.selected = reply.selected; return load(true);
				}).catch(function (err) { input.checked = !desired; error(err); }).finally(function () { mutating = false; if (auth && !blocked) renderChoices(); });
			});
		});
		if (Array.from(practice.options).some(function (option) { return option.value === selectedId; })) practice.value = selectedId;
		preferredPractice = practice.value || '0';
		node('selected-count').textContent = '(' + catalog.filter(function (item) { return item.selected; }).length + ')';
		filterChoices();
	}
	function filterChoices() {
		var query = node('search').value.trim().toLocaleLowerCase('ru'), count = 0;
		Array.from(node('choices').children).forEach(function (label) { label.hidden = !label.dataset.title.includes(query); if (!label.hidden) count++; });
		node('search-empty').hidden = count > 0;
	}
	function icon(widget) {
		var paths = {
			breath: '<path d="M12 3v18M8 7C5 8 3 11 3 15s3 5 6 4V8m7-1c3 1 5 4 5 8s-3 5-6 4V8"/>',
			depression: '<circle cx="12" cy="12" r="9"/><path d="M8 10h.01M16 10h.01M8 16h8"/>',
			needs: '<path d="M9 5h10v16H5V5h4m0-2h6v4H9zM8 12l2 2 5-5M8 18h8"/>',
			'body-map': '<circle cx="12" cy="4" r="2"/><path d="M5 9h14M12 6v9m0 0-5 6m5-6 5 6"/>',
			'quit-smoking': '<path d="M4 17h16v4H4zM16 17v4M9 3c-4 4 4 5 0 9m6-9c-4 4 4 5 0 9"/>',
			default: '<path d="M12 20S3 14 3 8a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 6-9 12-9 12Z"/>'
		};
		var wrap = element('span', undefined, 'zl-history__icon');
		wrap.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true">' + (paths[widget] || paths.default) + '</svg>';
		return wrap;
	}
	function renderFeed() {
		feed.replaceChildren(); var day = null, list;
		rows.forEach(function (item) {
			if (day !== item.day) { day = item.day; var section = element('section', undefined, 'zl-history__day'); section.appendChild(element('h2', item.dayLabel)); list = element('ul'); section.appendChild(list); feed.appendChild(section); }
			var row = element('li', undefined, 'zl-history__row'), link = element('a', undefined, 'zl-history__item'); link.href = item.url; link.appendChild(icon(item.widget));
			var text = element('span', undefined, 'zl-history__item-text'); text.appendChild(element('strong', item.title)); text.appendChild(element('span', item.brief)); text.appendChild(element('small', item.time + ' · ' + duration(item.duration))); link.appendChild(text); row.appendChild(link);
			var remove = element('button', 'Удалить', 'zl-history__delete'); remove.type = 'button'; remove.setAttribute('aria-label', 'Удалить прохождение: ' + item.title + ', ' + item.dayLabel + ', ' + item.time);
			var confirmation = element('div', undefined, 'zl-history__confirm'); confirmation.hidden = true;
			var yes = element('button', 'Удалить запись'), no = element('button', 'Отмена'); yes.type = no.type = 'button';
			confirmation.appendChild(element('span', 'Удалить это прохождение?')); confirmation.appendChild(yes); confirmation.appendChild(no);
			remove.addEventListener('click', function () { remove.hidden = true; confirmation.hidden = false; no.focus(); });
			no.addEventListener('click', function () { confirmation.hidden = true; remove.hidden = false; remove.focus(); });
			yes.addEventListener('click', function () {
				if (mutating) return;
				mutating = true; yes.disabled = no.disabled = true; version++; more.hidden = true;
				boot().then(function () { return request('exw_history_delete', { practice: item.practice, id: item.id, nonce: auth.nonce }); }).then(function () {
					if (blocked || !auth) throw new Error('account');
					return load(true);
				}).then(function () { node('refresh').focus(); }).catch(error).finally(function () { mutating = false; yes.disabled = no.disabled = false; if (auth && !blocked) renderChoices(); });
			});
			row.appendChild(remove); row.appendChild(confirmation); list.appendChild(row);
		});
	}
	function load(reset) {
		if (blocked) return Promise.reject(new Error('account'));
		var ticket = ++version, requested = reset ? 1 : page + 1;
		loading = true; more.disabled = true; say('Загрузка истории…');
		if (reset) { rows = []; feed.replaceChildren(); more.hidden = true; }
		return boot().then(function () {
			if (ticket !== version) throw new Error('stale');
			return request('zl_history_list', { nonce: auth.nonce, practice: practice.value || '0', period: period.value, from: node('from').value, to: node('to').value, page: requested });
		}).then(function (data) {
			if (blocked || !auth || owner !== data.user) { blocked = true; clearPrivate(); throw new Error('account'); }
			if (ticket !== version) return;
			page = requested;
			rows = reset ? data.items : rows.concat(data.items.filter(function (item) { return !rows.some(function (row) { return row.id === item.id; }); }));
			renderFeed(); more.hidden = !data.more;
			node('completed').textContent = data.stats.completed; node('duration').textContent = duration(data.stats.duration); node('days').textContent = data.stats.days;
			if (!catalog.some(function (item) { return item.selected; })) { say('Выбери карточки в «Настроить сводку» — здесь появится их история.'); node('settings').open = true; }
			else say(rows.length ? '' : 'За выбранный период прохождений нет.');
		}).catch(function (err) { if (ticket === version || blocked) error(err); }).finally(function () { if (ticket === version) { loading = false; more.disabled = false; } });
	}
	node('filters').addEventListener('submit', function (event) { event.preventDefault(); load(true); });
	practice.addEventListener('change', function () { load(true); });
	period.addEventListener('change', function () { var custom = period.value === 'custom'; node('dates').hidden = !custom; node('from').required = node('to').required = custom; if (!custom) load(true); });
	node('search').addEventListener('input', filterChoices);
	more.addEventListener('click', function () { if (!loading) load(false); });
	node('refresh').addEventListener('click', function () { load(true); });
	window.addEventListener('pagehide', function () { clearPrivate(); });
	window.addEventListener('pageshow', function (event) { if (event.persisted) load(true); });
	document.addEventListener('visibilitychange', function () { if (document.hidden) { clearPrivate(); } else load(true); });
	window.addEventListener('online', function () { load(true); });
	load(true);
}());
