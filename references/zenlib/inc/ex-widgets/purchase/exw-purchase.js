EXW.init('purchase', function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var form = q('[data-pc-form]'), what = q('[data-pc-what]'), price = q('[data-pc-price]');
	var currency = q('[data-pc-currency]'), friend = q('[data-pc-friend]'), canvas = q('[data-pc-canvas]');
	var reading = q('[data-pc-reading]'), savedDrawing = q('[data-pc-read-drawing]');
	var colors = { ink: '#35435a', blue: '#47669d', pink: '#bb829f', green: '#658f7c' };
	var questions = {
		need: ['Через месяц это будет нужно?', ['Да, точно', 'Сложно сказать', 'Скорее нет']],
		similar: ['Есть ли уже что-то похожее?', ['Нет', 'Есть, но хочется новое', 'Да']],
		relief: ['Хочется купить, чтобы стало легче?', ['Нет, это просто нужно', 'Отчасти', 'Да, похоже на то']],
		budget: ['Покупка вписывается в твой бюджет?', ['Да', 'Нужно проверить', 'Сейчас нет']]
	};
	var statuses = { waiting: 'На паузе', later: 'Пауза продлена', bought: 'Куплено', refused: 'Отказалась от покупки' };
	var authorized = false, busy = false, deciding = false, stage = 0, started = 0, sid = null, draft = null;
	var drawing = [], stroke = null, pointer = null, color = 'ink', points = 0;
	var current = null, epoch = 0, readToken = 0, summaryToken = 0, page = 1, waiting = [], confirmed = {};

	function announce(text) { q('[data-pc-message]').textContent = text; }
	function money(value, code) {
		return value === null ? 'Цена не указана' : (value / 100).toLocaleString('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' ' + code;
	}
	function amount() {
		var value = price.value.trim().replace(',', '.');
		if (!value) return null;
		if (!/^\d{1,9}(\.\d{1,2})?$/.test(value)) return false;
		var parts = value.split('.');
		return Number(parts[0]) * 100 + Number((parts[1] || '').padEnd(2, '0'));
	}
	function answers() {
		var result = {};
		Object.keys(questions).forEach(function (key) {
			var checked = q('[data-pc-answer="' + key + '"]:checked');
			if (checked) result[key] = Number(checked.value);
		});
		return result;
	}
	function controls() {
		price.setAttribute('aria-invalid', amount() === false ? 'true' : 'false');
		q('[data-pc-price-error]').hidden = amount() !== false;
		root.querySelectorAll('[data-pc-next]').forEach(function (button, index) { button.disabled = busy || (index === 0 ? !what.value.trim() || amount() === false : Object.keys(answers()).length !== 4); });
		q('[data-pc-save]').disabled = !authorized || busy || stage !== 2;
		root.querySelectorAll('[data-pc-back]').forEach(function (button) { button.disabled = busy; });
		q('[data-pc-undo]').disabled = busy || !drawing.length;
		q('[data-pc-clear]').disabled = busy || !drawing.length;
		root.querySelectorAll('[data-pc-status]').forEach(function (button) {
			var same = current && current.data.status === button.dataset.pcStatus;
			button.disabled = !authorized || deciding || !current || (same && (button.dataset.pcStatus !== 'later' || Date.now() < current.data.ready_at * 1000));
			button.setAttribute('aria-pressed', same ? 'true' : 'false');
		});
	}
	function show(next, focus) {
		if (next < 0 || next > 2) return;
		stage = next;
		root.querySelectorAll('[data-pc-stage]').forEach(function (section) { section.hidden = Number(section.dataset.pcStage) !== stage; });
		q('[data-pc-step]').textContent = 'Шаг ' + (stage + 1) + ' из 3';
		q('[data-pc-progress]').style.width = ((stage + 1) / 3 * 100) + '%';
		q('[data-pc-review]').textContent = what.value.trim() + ' · ' + money(amount() === false ? null : amount(), currency.value);
		controls();
		if (focus) {
			var target = stage === 0 ? what : stage === 1 ? q('[data-pc-answer]') : q('[data-pc-stage="2"] h3');
			target.focus({ preventScroll: true });
			q('[data-pc-stage="' + stage + '"]').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}
	}
	function paint(target, strokes) {
		target.replaceChildren();
		strokes.forEach(function (line) {
			var node = document.createElementNS('http://www.w3.org/2000/svg', line.points.length === 1 ? 'circle' : 'polyline');
			if (line.points.length === 1) {
				node.setAttribute('cx', line.points[0][0]); node.setAttribute('cy', line.points[0][1]);
				node.setAttribute('r', line.width / 2); node.setAttribute('fill', colors[line.color]);
			} else {
				node.setAttribute('points', line.points.map(function (point) { return point.join(','); }).join(' '));
				node.setAttribute('fill', 'none'); node.setAttribute('stroke', colors[line.color]);
				node.setAttribute('stroke-width', line.width); node.setAttribute('stroke-linecap', 'round'); node.setAttribute('stroke-linejoin', 'round');
			}
			target.appendChild(node);
		});
	}
	function point(event) {
		var rect = canvas.getBoundingClientRect();
		return [Math.max(0, Math.min(1000, Math.round((event.clientX - rect.left) / rect.width * 1000))), Math.max(0, Math.min(600, Math.round((event.clientY - rect.top) / rect.height * 600)))];
	}
	function finishStroke() { stroke = null; pointer = null; controls(); }
	canvas.addEventListener('pointerdown', function (event) {
		if (busy || stage !== 0 || stroke || event.button !== 0) return;
		if (drawing.length >= 80 || points >= 1500) { q('[data-pc-draw-note]').textContent = 'Холст заполнен. Можно отменить линию или сохранить этот рисунок.'; return; }
		event.preventDefault();
		sid = null; draft = null;
		stroke = { color: color, width: Number(q('[data-pc-width]').value), points: [point(event)] };
		pointer = event.pointerId; drawing.push(stroke); points++;
		if (canvas.setPointerCapture) canvas.setPointerCapture(pointer);
		paint(canvas, drawing); controls();
	});
	canvas.addEventListener('pointermove', function (event) {
		if (!stroke || event.pointerId !== pointer || points >= 1500) return;
		var next = point(event), last = stroke.points[stroke.points.length - 1];
		if (Math.hypot(next[0] - last[0], next[1] - last[1]) < 5) return;
		stroke.points.push(next); points++;
		paint(canvas, drawing);
		if (points >= 1500) q('[data-pc-draw-note]').textContent = 'Холст заполнен. Можно отменить линию или сохранить этот рисунок.';
	});
	['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (name) { canvas.addEventListener(name, function (event) { if (event.pointerId === pointer) finishStroke(); }); });
	root.querySelectorAll('[data-pc-color]').forEach(function (button) {
		button.addEventListener('click', function () {
			color = button.dataset.pcColor;
			root.querySelectorAll('[data-pc-color]').forEach(function (item) { item.setAttribute('aria-pressed', item === button ? 'true' : 'false'); });
		});
	});
	q('[data-pc-undo]').addEventListener('click', function () { if (busy) return; sid = null; draft = null; finishStroke(); drawing.pop(); points = drawing.reduce(function (sum, line) { return sum + line.points.length; }, 0); paint(canvas, drawing); controls(); });
	q('[data-pc-clear]').addEventListener('click', function () { if (busy) return; sid = null; draft = null; finishStroke(); drawing = []; points = 0; paint(canvas, drawing); controls(); });
	function pauseLabel(at) {
		var left = at * 1000 - Date.now();
		return left <= 0 ? 'Можно вернуться к решению' : 'Осталось ' + Math.ceil(left / 3600000) + ' ч · до ' + new Date(at * 1000).toLocaleString('ru-RU', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
	}
	function state(data) { return (statuses[data.status] || statuses.waiting) + (data.status === 'waiting' || data.status === 'later' ? ' · ' + pauseLabel(data.ready_at) : ''); }
	function renderWaiting() {
		q('[data-pc-waiting]').replaceChildren();
		waiting.forEach(function (item) {
			var li = document.createElement('li'), button = document.createElement('button');
			button.type = 'button'; button.classList.toggle('is-ready', Date.now() >= item.ready_at * 1000);
			var title = document.createElement('strong'), detail = document.createElement('span');
			title.textContent = item.what; detail.textContent = money(item.price, item.currency) + ' · ' + pauseLabel(item.ready_at);
			button.append(title, detail); li.appendChild(button); q('[data-pc-waiting]').appendChild(li);
			button.addEventListener('click', function () {
				var token = ++readToken, owner = epoch;
				button.disabled = true;
				history.purchaseRead(item.id).then(function (record) { if (authorized && owner === epoch && token === readToken) read(record); }).catch(function () { if (authorized && owner === epoch) announce('Не удалось открыть покупку. Проверь подключение и попробуй ещё раз.'); }).finally(function () { button.disabled = false; });
			});
		});
		q('[data-pc-empty]').hidden = waiting.length > 0;
	}
	function summary(reset) {
		if (!authorized) return Promise.resolve();
		var token = ++summaryToken, owner = epoch, requested = reset ? 1 : page + 1;
		q('[data-pc-more]').disabled = true;
		return history.purchaseSummary(requested).then(function (data) {
			if (!authorized || owner !== epoch || token !== summaryToken) return;
			page = requested; waiting = reset ? data.items : waiting.concat(data.items);
			q('[data-pc-personal]').hidden = false;
			q('[data-pc-count]').textContent = data.total ? '· ' + data.total : '';
			q('[data-pc-more]').hidden = !data.more;
			q('[data-pc-fund]').textContent = Object.keys(data.fund).length ? Object.keys(data.fund).map(function (code) { return money(data.fund[code], code); }).join('\n') : 'Пока нет покупок, от которых ты отказалась.';
			renderWaiting();
		}).catch(function () { if (authorized && owner === epoch) announce('Не удалось обновить покупки и фонд. Проверь подключение и нажми «Обновить».'); }).finally(function () { if (token === summaryToken) q('[data-pc-more]').disabled = false; });
	}
	function clearReading() {
		++readToken; current = null; reading.hidden = true;
		['date', 'read-what', 'read-price', 'read-friend', 'state'].forEach(function (key) { q('[data-pc-' + key + ']').textContent = ''; });
		q('[data-pc-read-answers]').replaceChildren(); savedDrawing.replaceChildren(); savedDrawing.hidden = true;
	}
	function read(item) {
		current = item; reading.hidden = false;
		q('[data-pc-date]').textContent = item.date;
		q('[data-pc-read-what]').textContent = item.data.what;
		q('[data-pc-read-price]').textContent = money(item.data.price, item.data.currency);
		paint(savedDrawing, item.data.drawing); savedDrawing.hidden = !item.data.drawing.length;
		q('[data-pc-read-answers]').replaceChildren();
		Object.keys(questions).forEach(function (key) {
			var title = document.createElement('dt'), detail = document.createElement('dd');
			title.textContent = questions[key][0]; detail.textContent = questions[key][1][item.data.answers[key]];
			q('[data-pc-read-answers]').append(title, detail);
		});
		q('[data-pc-read-friend]').textContent = item.data.friend ? 'Совет другу: ' + item.data.friend : '';
		q('[data-pc-state]').textContent = state(item.data); controls();
		reading.querySelector('h3').focus({ preventScroll: true }); reading.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}
	function reset() {
		var chosen = currency.value;
		form.reset(); currency.value = chosen; started = 0; sid = null; draft = null;
		finishStroke(); drawing = []; points = 0; paint(canvas, drawing);
		q('[data-pc-draw-note]').textContent = 'Рисунок сохранится вместе с покупкой.';
		show(0, false);
	}
	root.addEventListener('exw:history-auth', function (event) {
		var wasAuthorized = authorized;
		authorized = event.detail.auth;
		if (!authorized) {
			++epoch; ++summaryToken; busy = false; deciding = false; confirmed = {};
			Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; });
			reset(); clearReading(); waiting = [];
			q('[data-pc-personal]').hidden = true; q('[data-pc-waiting]').replaceChildren();
			q('[data-pc-count]').textContent = ''; q('[data-pc-fund]').textContent = '';
			announce('Войди в свой аккаунт, чтобы сохранять и открывать покупки.');
		} else if (!wasAuthorized) announce('Покупки, ответы и рисунки видны только тебе.');
		controls();
	});
	root.addEventListener('exw:history-loaded', function () { summary(true); });
	root.addEventListener('exw:history-open', function (event) { ++readToken; read(event.detail); });
	root.addEventListener('exw:history-saved', function (event) { confirmed[event.detail.sid] = true; announce('Покупка сохранена. Она ждёт решения в начале карточки.'); });
	var history = EXW.history(root, function (data) { return data.what + ' · ' + money(data.price, data.currency) + ' · ' + state(data); });
	form.addEventListener('input', function () { if (!started) started = Math.floor(Date.now() / 1000); if (!busy) { sid = null; draft = null; } controls(); });
	form.addEventListener('change', function () { if (!busy) { sid = null; draft = null; } controls(); });
	root.querySelectorAll('[data-pc-next]').forEach(function (button) { button.addEventListener('click', function () { if (!button.disabled) show(stage + 1, true); }); });
	root.querySelectorAll('[data-pc-back]').forEach(function (button) { button.addEventListener('click', function () { if (!busy) show(stage - 1, true); }); });
	form.addEventListener('submit', function (event) {
		event.preventDefault();
		if (stage !== 2 || busy || !authorized || !what.value.trim() || amount() === false || Object.keys(answers()).length !== 4) return;
		finishStroke(); var now = Math.floor(Date.now() / 1000), owner = epoch;
		if (!sid) sid = EXW.sessionId();
		if (!draft) draft = { schema: 1, widget: 'purchase', started: Math.max(started || now, now - 86400), ended: now, what: what.value.trim(), price: amount(), currency: currency.value, answers: answers(), friend: friend.value.trim(), drawing: JSON.parse(JSON.stringify(drawing)) };
		var sentId = sid; busy = true;
		Array.prototype.forEach.call(form.elements, function (field) { field.disabled = true; }); controls();
		announce('Сохраняем покупку…');
		history.save(draft, sentId).then(function (result) {
			if (!authorized || owner !== epoch) return;
			busy = false; Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; }); reset(); EXW.vibrate(12);
			announce(confirmed[sentId] ? 'Покупка сохранена. Она ждёт решения в начале карточки.' : result.durable ? 'Покупка ждёт отправки. Она сохранится в аккаунте при подключении к сети.' : 'Покупка ждёт отправки в памяти страницы. Не закрывай её до подтверждения сохранения.');
		}).catch(function () {
			if (owner !== epoch) return;
			busy = false; Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; }); controls();
			announce('Не удалось сохранить. Запись осталась — попробуй ещё раз.');
		});
	});
	q('[data-pc-refresh]').addEventListener('click', function () { summary(true); });
	q('[data-pc-more]').addEventListener('click', function () { summary(false); });
	q('[data-pc-close]').addEventListener('click', clearReading);
	root.querySelectorAll('[data-pc-status]').forEach(function (button) {
		button.addEventListener('click', function () {
			if (!current || !authorized || deciding || button.disabled) return;
			var item = current, owner = epoch; deciding = true; controls();
			history.updatePurchase(item.id, button.dataset.pcStatus).then(function (data) {
				if (!authorized || owner !== epoch) return;
				item.data = data.data;
				if (current && current.id === item.id) q('[data-pc-state]').textContent = state(item.data);
				announce('Решение сохранено. Фонд пересчитан, запись остаётся в истории.');
			}).catch(function () { if (owner === epoch && authorized) announce('Не удалось сохранить решение. Подключись к сети и попробуй ещё раз.'); }).finally(function () { if (owner === epoch) { deciding = false; controls(); } });
		});
	});
	setInterval(function () { if (!document.hidden && authorized) { renderWaiting(); if (current) q('[data-pc-state]').textContent = state(current.data); controls(); } }, 60000);
	window.addEventListener('pagehide', function () { finishStroke(); clearReading(); ++summaryToken; waiting = []; q('[data-pc-waiting]').replaceChildren(); q('[data-pc-personal]').hidden = true; q('[data-pc-fund]').textContent = ''; root.querySelector('[data-history-list]').replaceChildren(); });
	window.addEventListener('pageshow', function (event) { if (event.persisted) history.refresh(); });
	show(0, false);
});
