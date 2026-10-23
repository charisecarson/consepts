EXW.init('idea-bank', function (root) {
	'use strict';
	var form = root.querySelector('[data-ib-form]');
	var input = root.querySelector('[data-ib-text]');
	var note = root.querySelector('[data-ib-note]');
	var place = root.querySelector('[data-ib-place]');
	var message = root.querySelector('[data-ib-message]');
	var flight = root.querySelector('[data-ib-flight]');
	var papers = root.querySelector('[data-ib-papers]');
	var panel = root.querySelector('[data-history]');
	var reading = root.querySelector('[data-ib-reading]');
	var opens = root.querySelectorAll('[data-ib-open]');
	var statuses = { waiting: 'Ждёт своего времени', active: 'Взята в работу', later: 'Оставлена на потом', released: 'Отпущена' };
	var authorized = false, busy = false, decisionBusy = false, current = null;
	var started = 0, sid = null, draft = null, timer = null, total = 0, items = [], pending = {}, confirmed = {};

	function announce(text) { message.textContent = text; }
	function controls() {
		place.disabled = !authorized || busy || !input.value.trim();
		opens.forEach(function (button) { button.disabled = !authorized; });
		root.querySelectorAll('[data-ib-status]').forEach(function (button) { button.disabled = !authorized || decisionBusy; });
	}
	function state(data) {
		var label = statuses[data.status] || statuses.waiting;
		if (!data.status || data.status === 'waiting' || data.status === 'later') {
			label += Date.now() >= data.ready_at * 1000 ? ' · можно вернуться к идее' : ' · вернуться ' + new Date(data.ready_at * 1000).toLocaleDateString('ru-RU');
		}
		return label;
	}
	function jar() {
		papers.replaceChildren();
		var count = total + Object.keys(pending).length;
		for (var i = 0; i < Math.min(count, 9); i++) {
			var paper = document.createElement('i');
			paper.style.setProperty('--x', (12 + (i * 29) % 62) + '%');
			paper.style.setProperty('--y', (10 + Math.floor(i / 3) * 20) + '%');
			paper.style.setProperty('--r', (-22 + (i * 19) % 45) + 'deg');
			paper.style.setProperty('--delay', (-i * 0.7) + 's');
			papers.appendChild(paper);
		}
		root.querySelector('[data-ib-count]').textContent = count ? '· ' + count : '';
	}
	function read(item) {
		current = item;
		reading.hidden = false;
		root.querySelector('[data-ib-date]').textContent = item.date;
		root.querySelector('[data-ib-read-text]').textContent = item.data.text;
		root.querySelector('[data-ib-read-note]').textContent = item.data.note;
		root.querySelector('[data-ib-read-note]').hidden = !item.data.note;
		root.querySelector('[data-ib-state]').textContent = state(item.data);
		controls();
		reading.querySelector('h3').focus({ preventScroll: true });
		reading.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}
	root.addEventListener('exw:history-auth', function (event) {
		authorized = event.detail.auth;
		if (!authorized) {
			clearTimeout(timer); busy = false;
			input.value = ''; note.value = ''; started = 0; sid = null; draft = null;
			flight.classList.remove('is-flying');
			Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; });
			current = null; items = []; total = 0; pending = {}; confirmed = {};
			reading.hidden = true;
			root.querySelector('[data-ib-read-text]').textContent = '';
			root.querySelector('[data-ib-read-note]').textContent = '';
			flight.textContent = ''; jar();
			announce('Войди в свой аккаунт, чтобы сохранять и открывать идеи.');
		} else if (!busy && !Object.keys(pending).length) {
			announce('Твои идеи видны только тебе.');
		}
		controls();
	});
	root.addEventListener('exw:history-loaded', function (event) {
		items = event.detail.items;
		total = event.detail.total;
		items.forEach(function (item) { delete pending[item.sid]; });
		jar();
		if (current) {
			var updated = items.find(function (item) { return item.id === current.id; });
			if (updated) {
				current = updated;
				root.querySelector('[data-ib-state]').textContent = state(updated.data);
			}
		}
	});
	root.addEventListener('exw:history-open', function (event) { read(event.detail); });
	root.addEventListener('exw:history-saved', function (event) {
		confirmed[event.detail.sid] = true;
		delete pending[event.detail.sid];
		announce('Идея сохранена в твоей банке. Можно вернуться к ней позже.');
	});
	var history = EXW.history(root, function (data) { return data.text.slice(0, 90) + (data.text.length > 90 ? '…' : '') + ' · ' + state(data); });
	opens.forEach(function (button) {
		button.addEventListener('click', function () {
			panel.open = true;
			panel.querySelector('summary').focus({ preventScroll: true });
			panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		});
	});
	input.addEventListener('input', function () {
		if (!started) started = Math.floor(Date.now() / 1000);
		if (!busy) { sid = null; draft = null; }
		controls();
	});
	note.addEventListener('input', function () { if (!busy) { sid = null; draft = null; } });
	form.addEventListener('change', function () { if (!busy) { sid = null; draft = null; } });
	form.addEventListener('submit', function (event) {
		event.preventDefault();
		if (busy || !authorized || !input.value.trim()) return;
		var now = Math.floor(Date.now() / 1000);
		if (!sid) sid = EXW.sessionId();
		if (!draft) draft = { schema: 1, widget: 'idea-bank', text: input.value.trim(), note: note.value.trim(), days: Number(form.querySelector('input[type="radio"]:checked').value), started: Math.max(started || now, now - 86400), ended: now };
		var sentId = sid, sent = draft;
		busy = true; controls();
		Array.prototype.forEach.call(form.elements, function (field) { field.disabled = true; });
		announce('Кладём идею в банку…');
		history.save(sent, sentId).then(function (result) {
			if (!authorized) { busy = false; controls(); return; }
			if (!confirmed[sentId]) pending[sentId] = sent;
			flight.textContent = sent.text.slice(0, 70);
			flight.classList.remove('is-flying');
			void flight.offsetWidth;
			flight.classList.add('is-flying');
			EXW.vibrate(12);
			clearTimeout(timer);
			timer = setTimeout(function () {
				flight.classList.remove('is-flying'); flight.textContent = ''; jar();
				input.value = ''; note.value = ''; started = 0; sid = null; draft = null;
				busy = false;
				Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; });
				controls();
				announce(confirmed[sentId] ? 'Идея сохранена в твоей банке.' : result.durable ? 'Записка ждёт отправки. Она сохранится в аккаунте при подключении к сети.' : 'Записка ждёт отправки в памяти этой страницы. Не закрывай её до подтверждения сохранения.');
			}, 1600);
		}).catch(function () {
			busy = false;
			Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; });
			controls();
			announce('Не удалось сохранить идею. Текст остался — проверь подключение и попробуй ещё раз.');
		});
	});
	root.querySelector('[data-ib-close]').addEventListener('click', function () { reading.hidden = true; current = null; opens[0].focus({ preventScroll: true }); });
	root.querySelectorAll('[data-ib-status]').forEach(function (button) {
		button.addEventListener('click', function () {
			if (!current || !authorized || decisionBusy) return;
			var item = current;
			decisionBusy = true; controls();
			history.updateIdea(item.id, button.dataset.ibStatus).then(function (response) {
				item.data = response.data;
				if (current && current.id === item.id) root.querySelector('[data-ib-state]').textContent = state(item.data);
				announce('Решение сохранено. Записка остаётся в банке.');
			}).catch(function () { announce('Не удалось сохранить решение. Подключись к сети и попробуй ещё раз.'); }).finally(function () { decisionBusy = false; controls(); });
		});
	});
	window.addEventListener('pagehide', function () {
		reading.hidden = true; current = null;
		root.querySelector('[data-ib-read-text]').textContent = '';
		root.querySelector('[data-ib-read-note]').textContent = '';
		panel.querySelector('[data-history-list]').replaceChildren();
		papers.replaceChildren();
	});
	window.addEventListener('pageshow', function (event) { if (event.persisted) history.refresh(); });
});
