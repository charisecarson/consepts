EXW.init('needs', function (root) {
	'use strict';
	var data = window.EXW_NEEDS, keys = Object.keys(data.items);
	var quiz = root.querySelector('[data-needs-quiz]'), result = root.querySelector('[data-needs-result]');
	var questions = root.querySelector('[data-needs-questions]'), svg = root.querySelector('.nd-chart');
	var answers = {}, done = [], page = 0, timer = null, session, archived = false, saving = false, saveText = '';
	var history = EXW.history(root, function (payload) {
		var count = Object.values(payload.state || {}).filter(function (value) { return value === 2; }).length;
		return 'Последние 1–2 дня · в порядке ' + count + ' из 12';
	});

	function element(tag, text, className) {
		var el = document.createElement(tag);
		if (text !== undefined) el.textContent = text;
		if (className) el.className = className;
		return el;
	}
	function action(name) { return root.querySelector('[data-act="' + name + '"]'); }
	function full() { return keys.every(function (key) { return answers[key] !== undefined; }); }
	function status(text) { saveText = text; if (!archived) root.querySelector('[data-needs-status]').textContent = text; }
	function fresh() {
		clearTimeout(timer);
		answers = {}; done = []; page = 0; archived = false; saving = false; saveText = '';
		session = { sid: EXW.sessionId(), started: Math.floor(Date.now() / 1000), closed: false, payload: null };
		renderPage(false);
	}
	function renderPage(focus) {
		clearTimeout(timer);
		archived = false; quiz.hidden = false; result.hidden = true;
		questions.replaceChildren();
		var part = keys.slice(page * 3, page * 3 + 3);
		root.querySelector('[data-needs-period]').textContent = (page * 3 + 1) + '–' + (page * 3 + 3) + ' из 12 · ' + part.map(function (key) { return data.items[key].name; }).join(' · ');
		root.querySelector('[data-needs-progress]').style.width = (Object.keys(answers).length / 12 * 100) + '%';
		part.forEach(function (key) {
			var item = data.items[key], box = element('div', undefined, 'nd-item');
			var title = element('h3', item.q); title.tabIndex = -1;
			box.appendChild(title);
			var group = element('div', undefined, 'nd-seg');
			group.setAttribute('role', 'group'); group.setAttribute('aria-label', item.q);
			item.options.forEach(function (label, value) {
				var button = element('button', label); button.type = 'button';
				button.dataset.key = key; button.dataset.v = value;
				button.setAttribute('aria-pressed', String(answers[key] === value));
				button.classList.toggle('is-on', answers[key] === value);
				group.appendChild(button);
			});
			box.appendChild(group); questions.appendChild(box);
		});
		action('back').hidden = page === 0;
		questions.classList.remove('is-in'); void questions.offsetWidth; questions.classList.add('is-in');
		if (focus) questions.querySelector('h3').focus({ preventScroll: true });
	}
	function svgElement(tag, attrs, text) {
		var el = document.createElementNS('http://www.w3.org/2000/svg', tag);
		Object.keys(attrs).forEach(function (key) { el.setAttribute(key, attrs[key]); });
		if (text) el.textContent = text;
		return el;
	}
	function chart(state) {
		svg.replaceChildren();
		var count = 0, colors = ['#c9daef', '#82a8d6', '#315c96'];
		keys.forEach(function (key, index) {
			var value = state[key], step = 2 * Math.PI / 12;
			var a0 = -Math.PI / 2 + index * step + .025, a1 = a0 + step - .05;
			var radius = [54, 72, 94][value], inner = 36;
			function pt(r, a) { return (120 + r * Math.cos(a)) + ',' + (120 + r * Math.sin(a)); }
			var path = svgElement('path', { d: 'M' + pt(radius, a0) + 'A' + radius + ',' + radius + ' 0 0 1 ' + pt(radius, a1) + 'L' + pt(inner, a1) + 'A' + inner + ',' + inner + ' 0 0 0 ' + pt(inner, a0) + 'Z', fill: colors[value], class: 'nd-sector', style: '--i:' + index });
			path.appendChild(svgElement('title', {}, data.items[key].name + ': ' + data.items[key].options[value]));
			svg.appendChild(path);
			var mid = (a0 + a1) / 2, x = 120 + 106 * Math.cos(mid), y = 123 + 106 * Math.sin(mid);
			svg.appendChild(svgElement('text', { x: x, y: y, 'text-anchor': x < 100 ? 'end' : x > 140 ? 'start' : 'middle' }, data.items[key].name));
			if (value === 2) count++;
		});
		root.querySelector('[data-needs-count]').textContent = count;
		svg.setAttribute('aria-label', 'В порядке ' + count + ' из 12 потребностей. Подробные ответы под картой.');
	}
	function showResult(state, marks, item) {
		clearTimeout(timer);
		archived = !!item; quiz.hidden = true; result.hidden = false;
		root.querySelector('[data-needs-title]').textContent = item ? 'Сохранённая карта потребностей' : 'Твоя карта потребностей';
		var date = root.querySelector('[data-needs-date]'); date.hidden = !item; date.textContent = item ? item.date : '';
		chart(state);
		var list = root.querySelector('[data-needs-list]'); list.replaceChildren();
		keys.forEach(function (key) { list.appendChild(element('li', data.items[key].name + ' — ' + data.items[key].options[state[key]])); });
		var need = keys.filter(function (key) { return state[key] < 2; }).sort(function (a, b) { return state[a] - state[b]; });
		var steps = root.querySelector('[data-needs-steps]'); steps.replaceChildren();
		need.slice(0, 3).forEach(function (key) {
			var li = element('li'); li.classList.toggle('is-done', marks.indexOf(key) !== -1);
			var button = element('button', undefined, 'nd-check'); button.type = 'button'; button.dataset.done = key;
			button.disabled = !!item || session.closed || saving;
			button.setAttribute('aria-label', 'Сделала: ' + data.items[key].name);
			button.setAttribute('aria-pressed', String(marks.indexOf(key) !== -1));
			var span = element('span'); span.appendChild(element('b', data.items[key].name)); span.appendChild(document.createTextNode(data.items[key].tip));
			li.appendChild(button); li.appendChild(span); steps.appendChild(li);
		});
		root.querySelector('[data-needs-later]').textContent = need.length > 3 ? 'Ещё требуют внимания: ' + need.slice(3).map(function (key) { return data.items[key].name.toLowerCase(); }).join(', ') + '.' : need.length ? '' : 'Базовые потребности в порядке. Можно просто заметить, что сейчас помогает.';
		action('done').hidden = !!item || session.closed; action('done').disabled = saving;
		action('edit').hidden = !!item || session.closed; action('edit').disabled = saving || !!session.payload;
		action('new').disabled = saving; action('resume').hidden = !item;
		root.querySelector('[data-needs-status]').textContent = item ? 'Просмотр истории не создаёт новое прохождение.' : saveText;
		root.querySelector('[data-needs-title]').focus({ preventScroll: true });
	}
	function finish() {
		if (archived || session.closed || saving || !full()) return;
		if (!session.payload) session.payload = { schema: data.version, widget: 'needs', mode: 'recent', started: session.started, ended: Math.floor(Date.now() / 1000), state: Object.assign({}, answers), done: done.slice() };
		var sid = session.sid; saving = true; action('done').disabled = true; action('edit').disabled = true; action('new').disabled = true;
		root.querySelectorAll('[data-done]').forEach(function (button) { button.disabled = true; });
		history.save(session.payload, sid).then(function (saved) {
			if (session.sid !== sid) return;
			session.closed = true;
			status(saved.durable ? 'Прохождение сохранено на устройстве и ожидает отправки в историю.' : 'Отправляем прохождение. До подтверждения оставь страницу открытой.');
		}).catch(function () {
			if (session.sid === sid) status('История не сохранена. Войди в аккаунт, подключись к сети и нажми «Готово» ещё раз.');
		}).finally(function () { if (session.sid === sid) { saving = false; if (!archived) showResult(answers, done); } });
	}
	root.addEventListener('click', function (event) {
		var answer = event.target.closest('[data-key]');
		if (answer && !quiz.hidden && !session.closed && !session.payload) {
			clearTimeout(timer); answers[answer.dataset.key] = Number(answer.dataset.v); EXW.vibrate(8);
			done = done.filter(function (key) { return answers[key] < 2; });
			answer.parentNode.querySelectorAll('button').forEach(function (button) {
				button.classList.toggle('is-on', button === answer); button.setAttribute('aria-pressed', String(button === answer));
			});
			root.querySelector('[data-needs-progress]').style.width = (Object.keys(answers).length / 12 * 100) + '%';
			if (keys.slice(page * 3, page * 3 + 3).every(function (key) { return answers[key] !== undefined; })) {
				timer = setTimeout(function () { if (page === 3) showResult(answers, done); else { page++; renderPage(true); } }, 450);
			}
			return;
		}
		var mark = event.target.closest('[data-done]');
		if (mark && !archived && !session.closed && !session.payload) {
			var key = mark.dataset.done, index = done.indexOf(key);
			if (index === -1) done.push(key); else done.splice(index, 1);
			mark.setAttribute('aria-pressed', String(index === -1)); mark.parentNode.classList.toggle('is-done', index === -1); EXW.vibrate(10); return;
		}
		var button = event.target.closest('[data-act]'); if (!button || button.disabled) return;
		switch (button.dataset.act) {
			case 'back': if (page > 0) { page--; renderPage(true); } break;
			case 'edit': if (!archived && !session.closed && !session.payload) { page = 0; renderPage(true); } break;
			case 'new': fresh(); break;
			case 'done': finish(); break;
			case 'resume': if (full()) showResult(answers, done); else renderPage(true); break;
		}
	});
	root.addEventListener('exw:history-open', function (event) {
		var item = event.detail;
		if (item.data.widget !== 'needs' || item.data.schema !== 1 || !keys.every(function (key) { return [0, 1, 2].indexOf(item.data.state[key]) !== -1; })) return;
		showResult(item.data.state, item.data.done || [], item);
	});
	root.addEventListener('exw:history-saved', function (event) { if (event.detail.sid === session.sid) status('Прохождение сохранено в личной истории.'); });
	fresh();
});
