EXW.init('pleasant-plan', function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var form = q('[data-pp-form]'), message = q('[data-pp-message]');
	var kinds = { pleasant: 'Приятное', useful: 'Полезное', meaningful: 'Значимое' };
	var labels = { before: 'Настроение до', after: 'Настроение после', pleasure: 'Удовольствие', achievement: 'Достижение' };
	var draft = [], current = null, reading = null, rating = null, auth = false, busy = false, updateBusy = false, epoch = 0, sid = null, payload = null, pending = false, started = 0;
	var screens = root.querySelectorAll('[data-pp-screen]');
	function announce(text) { message.textContent = text; }
	function button(text, action, ghost) {
		var node = document.createElement('button'); node.type = 'button'; node.className = 'exw-btn' + (ghost ? ' exw-btn--link' : ''); node.textContent = text; node.addEventListener('click', action); node.dataset.ppAction = '1'; node.disabled = !auth || updateBusy; return node;
	}
	function controls() {
		q('[data-pp-save]').disabled = !auth || busy || pending;
		q('[data-pp-next]').disabled = !draft.length || busy || pending;
		q('[data-pp-add]').disabled = draft.length >= 3 || busy || pending;
		q('[data-pp-new]').disabled = !auth || busy || pending;
		q('[data-pp-rating-save]').disabled = !auth || updateBusy;
		q('[data-pp-rating-close]').disabled = updateBusy;
		root.querySelectorAll('[data-pp-action]').forEach(function (node) { node.disabled = !auth || updateBusy; });
		root.querySelectorAll('[data-pp-idea]').forEach(function (node) {
			node.setAttribute('aria-pressed', String(draft.some(function (item) { return item.title === node.dataset.title; })));
			node.disabled = busy || pending || (draft.length >= 3 && node.getAttribute('aria-pressed') !== 'true');
		});
	}
	function calendar(items, progress) {
		root.querySelectorAll('.pp-calendar__tiles i').forEach(function (tile, index) {
			var done = progress && progress[index] && progress[index].status === 'done';
			tile.classList.toggle('is-chosen', index < items.length); tile.classList.toggle('is-done', !!done); tile.textContent = done ? '✓' : index + 1;
		});
	}
	function selectList() {
		var list = q('[data-pp-selected]'); list.replaceChildren();
		draft.forEach(function (item, index) {
			var row = document.createElement('li'), text = document.createElement('span'); text.textContent = (index + 1) + '. ' + item.title;
			row.appendChild(text); var remove = button('Убрать', function () { draft.splice(index, 1); sid = null; payload = null; selectList(); }, true); remove.disabled = busy || pending; remove.removeAttribute('data-pp-action'); row.appendChild(remove); list.appendChild(row);
		});
		calendar(draft); controls();
	}
	function add(title, kind) {
		title = title.trim();
		if (!title || draft.length >= 3 || busy || pending) return;
		if (!started) started = Math.floor(Date.now() / 1000);
		draft.push({ title: title, kind: kind, when: '', step: '', obstacle: '' }); sid = null; payload = null; selectList();
	}
	function show(name) {
		screens.forEach(function (screen) { screen.hidden = screen.dataset.ppScreen !== name; });
		var title = q('[data-pp-screen="' + name + '"] h3'); title.focus({ preventScroll: true });
	}
	function details() {
		var host = q('[data-pp-details]'); host.replaceChildren();
		draft.forEach(function (item, index) {
			var card = document.createElement('div'); card.className = 'pp-card';
			[['title', 'Дело', 200], ['when', 'Когда?', 100], ['step', 'Небольшой первый шаг', 300], ['obstacle', 'Что может помешать и что поможет?', 300]].forEach(function (field) {
				var label = document.createElement('label'); label.className = 'pp-field'; label.textContent = field[1];
				var input = document.createElement('input'); input.className = 'exw-field'; input.maxLength = field[2]; input.value = item[field[0]]; input.required = field[0] === 'title'; input.dataset.ppDetail = field[0]; input.dataset.ppIndex = index;
				input.addEventListener('input', function () { item[field[0]] = input.value; sid = null; payload = null; }); label.appendChild(input); card.appendChild(label);
			});
			var kindLabel = document.createElement('label'); kindLabel.className = 'pp-field'; kindLabel.textContent = 'Что это дело даёт?';
			var select = document.createElement('select'); select.className = 'exw-field'; select.dataset.ppKind = index;
			Object.keys(kinds).forEach(function (key) { var option = document.createElement('option'); option.value = key; option.textContent = kinds[key]; select.appendChild(option); });
			select.value = item.kind; select.addEventListener('change', function () { item.kind = select.value; sid = null; payload = null; }); kindLabel.appendChild(select); card.appendChild(kindLabel); host.appendChild(card);
		}); show('details'); controls();
	}
	function line(host, text) { var p = document.createElement('p'); p.textContent = text; host.appendChild(p); }
	function cards(host, item) {
		host.replaceChildren();
		item.data.items.forEach(function (task, index) {
			var progress = item.data.progress[index];
			var card = document.createElement('article'); card.className = 'pp-card' + (progress.status === 'done' ? ' is-done' : '');
			var kind = document.createElement('span'); kind.className = 'pp-kind'; kind.textContent = kinds[task.kind]; card.appendChild(kind);
			var title = document.createElement('h4'); title.textContent = task.title; card.appendChild(title);
			if (task.when) line(card, 'Когда: ' + task.when);
			if (task.step) line(card, 'Первый шаг: ' + task.step);
			if (task.obstacle) line(card, 'Что поможет: ' + task.obstacle);
			line(card, progress.status === 'done' ? '✓ Сделала' : progress.status === 'started' ? 'Начала' : 'Запланировано');
			Object.keys(labels).forEach(function (key) { if (progress[key] !== null) line(card, labels[key] + ': ' + progress[key] + '/10'); });
			if (progress.note) line(card, progress.note);
			var actions = document.createElement('div'); actions.className = 'exw-actions';
			if (progress.status !== 'done') actions.appendChild(button(progress.status === 'started' ? 'Изменить оценку до' : 'Перед делом', function () { openRating(item, index, 'started'); }, true));
			actions.appendChild(button(progress.status === 'done' ? 'Изменить оценки' : 'Отметить выполнение', function () { openRating(item, index, 'done'); }, progress.status === 'done'));
			if (progress.status !== 'planned') actions.appendChild(button('Снять отметку', function () {
				if (!window.confirm('Снять отметку и оценки этого дела? Сам план останется.')) return;
				update(item, index, { status: 'planned', before: null, after: null, pleasure: null, achievement: null, note: '' }, progress.revision);
			}, true));
			card.appendChild(actions); host.appendChild(card);
		});
	}
	function render() {
		q('[data-pp-current]').hidden = !current || !auth;
		if (current && auth) cards(q('[data-pp-current-items]'), current); else q('[data-pp-current-items]').replaceChildren();
		q('[data-pp-reading]').hidden = !reading || !auth;
		if (reading && auth) { q('[data-pp-read-date]').textContent = reading.date; cards(q('[data-pp-read-items]'), reading); } else q('[data-pp-read-items]').replaceChildren();
		q('[data-pp-new]').hidden = !current || !form.hidden;
		if (form.hidden && current) calendar(current.data.items, current.data.progress);
		controls();
	}
	function openRating(item, index, mode) {
		if (!auth || updateBusy) return;
		var progress = item.data.progress[index];
		rating = { item: item, index: index, mode: mode, revision: progress.revision };
		q('[data-pp-rating]').hidden = false;
		q('[data-pp-rating-title]').textContent = mode === 'done' ? 'После дела' : 'Перед делом'; q('[data-pp-rating-task]').textContent = item.data.items[index].title;
		Object.keys(labels).forEach(function (key) {
			q('[data-pp-scale="' + key + '"]').value = progress[key] === null ? '' : progress[key];
			q('[data-pp-scale-wrap="' + key + '"]').hidden = mode !== 'done' && key !== 'before';
		});
		q('[data-pp-note]').value = progress.note; q('[data-pp-note-wrap]').hidden = mode !== 'done'; q('[data-pp-rating-title]').focus({ preventScroll: true });
		q('[data-pp-rating]').scrollIntoView({ behavior: 'smooth', block: 'nearest' }); controls();
	}
	function closeRating() { rating = null; q('[data-pp-rating]').hidden = true; q('[data-pp-rating-task]').textContent = ''; q('[data-pp-rating-form]').reset(); }
	function update(item, index, value, revision) {
		if (!auth || updateBusy) return;
		var version = epoch; updateBusy = true; controls();
		history.updatePleasant(item.id, { index: index, revision: revision, value: value }).then(function (response) {
			if (!auth || version !== epoch) return;
			item.data = response.data;
			if (current && current.id === item.id) current.data = response.data;
			if (reading && reading.id === item.id) reading.data = response.data;
			closeRating(); render(); announce('Отметка сохранена.');
		}).catch(function (error) {
			if (version !== epoch) return;
			announce(error.code === 'conflict' ? 'Это дело изменено в другой вкладке. Обнови историю и открой оценки заново.' : 'Не удалось сохранить отметку. Подключись к сети и попробуй ещё раз.');
		}).finally(function () { if (version === epoch) { updateBusy = false; controls(); } });
	}
	root.querySelectorAll('[data-pp-idea]').forEach(function (node) { node.addEventListener('click', function () {
		var index = draft.findIndex(function (item) { return item.title === node.dataset.title; });
		if (index >= 0) { draft.splice(index, 1); sid = null; payload = null; selectList(); } else add(node.dataset.title, node.dataset.kind);
	}); });
	q('[data-pp-add]').addEventListener('click', function () { var input = q('[data-pp-own]'); if (input.value.trim() && draft.length < 3) { add(input.value, 'pleasant'); input.value = ''; } });
	q('[data-pp-own]').addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); q('[data-pp-add]').click(); } });
	q('[data-pp-next]').addEventListener('click', function () { if (draft.length) details(); });
	q('[data-pp-back]').addEventListener('click', function () { selectList(); show('choose'); });
	q('[data-pp-new]').addEventListener('click', function () { form.hidden = false; show('choose'); selectList(); render(); });
	form.addEventListener('submit', function (event) {
		event.preventDefault();
		if (!auth || busy || pending || !draft.length || draft.some(function (item) { return !item.title.trim(); })) return;
		var now = Math.floor(Date.now() / 1000), version = epoch;
		if (!sid) sid = EXW.sessionId();
		if (!payload) payload = { schema: 1, widget: 'pleasant-plan', started: Math.max(started || now, now - 86400), ended: now, items: draft.map(function (item) { return Object.assign({}, item); }) };
		busy = true; controls(); Array.prototype.forEach.call(form.elements, function (field) { field.disabled = true; });
		history.save(payload, sid).then(function (result) {
			if (!auth || version !== epoch) return;
			if (!sid) return;
			pending = true; form.hidden = true;
			announce(result.durable ? 'План ждёт отправки. При подключении к сети он сохранится в аккаунте.' : 'План ждёт отправки в памяти страницы. Не закрывай её до подтверждения.'); render();
		}).catch(function () { if (version === epoch) announce('Не удалось сохранить план. Введённые дела остались — попробуй ещё раз.'); }).finally(function () {
			if (version !== epoch) return;
			busy = false; Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; }); controls();
		});
	});
	q('[data-pp-rating-form]').addEventListener('submit', function (event) {
		event.preventDefault(); if (!rating || updateBusy || !auth) return;
		var value = { status: rating.mode, before: null, after: null, pleasure: null, achievement: null, note: rating.mode === 'done' ? q('[data-pp-note]').value.trim() : '' }, valid = true;
		Object.keys(labels).forEach(function (key) {
			if (rating.mode !== 'done' && key !== 'before') return;
			var input = q('[data-pp-scale="' + key + '"]'), number = input.value.trim() === '' ? null : Number(input.value);
			if (input.validity.badInput || (number !== null && (!Number.isInteger(number) || number < 0 || number > 10))) { valid = false; input.focus(); }
			value[key] = number;
		});
		if (valid) update(rating.item, rating.index, value, rating.revision); else announce('Выбери целую оценку от 0 до 10 или оставь поле пустым.');
	});
	q('[data-pp-rating-close]').addEventListener('click', closeRating);
	q('[data-pp-close]').addEventListener('click', function () { reading = null; render(); });
	root.addEventListener('exw:history-auth', function (event) {
		auth = event.detail.auth;
		if (!auth) {
			epoch++; busy = updateBusy = pending = false; current = reading = null; draft = []; started = 0; sid = payload = null; closeRating(); form.reset(); form.hidden = false;
			Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; });
			q('[data-pp-details]').replaceChildren(); selectList(); screens.forEach(function (screen) { screen.hidden = screen.dataset.ppScreen !== 'choose'; }); announce('Войди в свой аккаунт, чтобы сохранять и открывать планы.');
		} else if (!pending && (draft.length || !current)) { form.hidden = false; } render();
	});
	root.addEventListener('exw:history-loaded', function (event) {
		if (!auth) return;
		var items = event.detail.items;
		if (sid && items.some(function (item) { return item.sid === sid; })) { pending = busy = false; draft = []; sid = payload = null; started = 0; form.reset(); form.hidden = true; selectList(); announce('План сохранён.'); }
		current = items.length ? items[0] : null;
		if (reading) { var found = items.find(function (item) { return item.id === reading.id; }); if (found) reading = found; }
		if (current && !draft.length && !pending) form.hidden = true;
		render();
	});
	root.addEventListener('exw:history-open', function (event) { if (!auth) return; reading = event.detail; render(); q('[data-pp-reading] h3').focus({ preventScroll: true }); q('[data-pp-reading]').scrollIntoView({ behavior: 'smooth', block: 'nearest' }); });
	root.addEventListener('exw:history-saved', function (event) {
		if (event.detail.sid !== sid || !auth) return;
		pending = busy = false; draft = []; sid = payload = null; started = 0; form.reset(); form.hidden = true; selectList(); render(); announce('План сохранён. Возвращайся сюда, чтобы отмечать дела.');
	});
	root.addEventListener('exw:history-deleted', function (event) {
		if (current && current.id === event.detail.id) current = null;
		if (reading && reading.id === event.detail.id) reading = null;
		if (rating && rating.item.id === event.detail.id) closeRating(); render();
	});
	var history = EXW.history(root, function (data) { return data.items.map(function (item) { return item.title; }).join(' · ') + ' · сделано ' + data.progress.filter(function (item) { return item.status === 'done'; }).length + '/' + data.items.length; });
	function verify() { history.refresh().catch(function () { announce('Для проверки аккаунта и отметок подключись к сети.'); }); }
	window.addEventListener('pagehide', function () {
		auth = false; epoch++; busy = updateBusy = false; Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; }); closeRating(); q('[data-pp-current]').hidden = q('[data-pp-reading]').hidden = form.hidden = true;
		q('[data-pp-current-items]').replaceChildren(); q('[data-pp-read-items]').replaceChildren(); q('[data-history-list]').replaceChildren(); controls();
	});
	window.addEventListener('pageshow', function (event) { if (event.persisted) verify(); });
	document.addEventListener('visibilitychange', function () { if (!document.hidden) verify(); });
});
