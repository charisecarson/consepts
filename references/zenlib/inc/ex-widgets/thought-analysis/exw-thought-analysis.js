EXW.init('thought-analysis', function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var form = q('[data-ta-form]'), screens = EXW.screens(root), dictionary = window.EXW_THOUGHT_ANALYSIS || { emotions: {}, distortions: {} };
	var fields = ['autoThought', 'event', 'body', 'behavior', 'adaptive', 'beliefInitial', 'beliefFinal'];
	var steps = ['thought', 'analysis', 'adaptive', 'result'];
	var state, step = 0, started, active = 0, last, result, sid, busy = false, saved = false, confirmed = false, generation = 0, hadAuth = false, pastShown = false, bodyValues = [], bodyCustom = '';
	var save = q('[data-ta-save]'), status = q('[data-ta-status]');
	function element(tag, text, className) { var node = document.createElement(tag); if (text !== undefined) node.textContent = text; if (className) node.className = className; return node; }
	function clock() { var now = performance.now(); if (last !== null && !document.hidden && step < 3 && !pastShown) active += Math.max(0, now - last) / 1000; last = document.hidden || step === 3 || pastShown ? null : now; }
	function label(key) { return dictionary.emotions[key] || key; }
	function syncFields() {
		fields.forEach(function (key) { var input = q('[data-ta-field="' + key + '"]'); input.value = key === 'body' ? bodyCustom : state[key]; if (key.indexOf('belief') === 0) q('[data-ta-output="' + key + '"]').textContent = state[key] * 10 + '%'; });
		root.querySelectorAll('[data-ta-recap]').forEach(function (node) { node.textContent = state.autoThought; });
	}
	function emotions() {
		var box = q('[data-ta-emotions]');
		box.replaceChildren();
		var values = Object.keys(dictionary.emotions).concat(state.emotions.filter(function (key) { return !Object.prototype.hasOwnProperty.call(dictionary.emotions, key); }));
		values.forEach(function (key) { var button = element('button', label(key), 'exw-chip'); button.type = 'button'; button.dataset.taEmotion = key; var on = state.emotions.indexOf(key) !== -1; button.classList.toggle('is-on', on); button.setAttribute('aria-pressed', on ? 'true' : 'false'); box.appendChild(button); });
		box.appendChild(plus('emotion', 'Добавить свою эмоцию'));
	}
	function plus(control, labelText) {
		var button = element('button', '+', 'exw-chip ta-plus'); button.type = 'button'; button.dataset.taToggle = control; button.setAttribute('aria-label', labelText); var target = q('[data-ta-' + control + '-custom]'); button.setAttribute('aria-controls', target.id); button.setAttribute('aria-expanded', target.hidden ? 'false' : 'true'); return button;
	}
	function bodyText() { state.body = bodyValues.concat(bodyCustom.trim() ? [bodyCustom] : []).join('\n'); }
	function body() {
		var values = ['Напряжение', 'Сжатие в груди', 'Ком в горле', 'Тяжесть', 'Дрожь', 'Жар', 'Холод', 'Учащённое сердцебиение', 'Дискомфорт в животе', 'Усталость', 'Лёгкость', 'Расслабление'];
		var box = q('[data-ta-body-options]'); box.replaceChildren();
		values.forEach(function (value) { var button = element('button', value, 'exw-chip'); button.type = 'button'; button.dataset.taBody = value; var on = bodyValues.indexOf(value) !== -1; button.classList.toggle('is-on', on); button.setAttribute('aria-pressed', on ? 'true' : 'false'); box.appendChild(button); });
		box.appendChild(plus('body', 'Добавить своё ощущение')); bodyText();
	}

	function argumentsFor(key) {
		var box = q('[data-ta-args="' + key + '"]'); box.replaceChildren();
		state[key].forEach(function (row, index) {
			var card = element('div', undefined, 'ta-argument'), field = element('div', undefined, 'ta-argument-input'), head = element('div', undefined, 'ta-argument-head');
			var id = form.querySelector('[data-ta-field="autoThought"]').id + '-' + key + '-' + index;
			var title = element('label', 'Аргумент ' + (index + 1)); title.htmlFor = id;
			var remove = element('button', '×', 'exw-btn exw-btn--ghost ta-remove'); remove.type = 'button'; remove.setAttribute('aria-label', 'Удалить аргумент ' + (index + 1));
			remove.addEventListener('click', function () { clock(); state[key].splice(index, 1); argumentsFor(key); var target = q('[data-ta-arg-text="' + key + '"]') || q('[data-ta-add="' + key + '"]'); target.focus(); });
			var add = element('button', '+', 'exw-btn exw-btn--ghost ta-inline-add'); add.type = 'button'; add.dataset.taAdd = key; add.setAttribute('aria-label', 'Добавить аргумент'); add.title = 'Добавить аргумент'; head.appendChild(title); head.appendChild(remove); head.appendChild(add); field.appendChild(head); card.appendChild(field);
			var text = element('textarea', undefined, 'exw-field'); text.id = id; text.rows = 2; text.maxLength = 1000; text.value = row.text; text.dataset.taArgText = key;
			text.addEventListener('input', function () { clock(); row.text = text.value; }); field.appendChild(text);
			var scaleLabel = element('label', 'Убедительность аргумента', 'exw-note'); scaleLabel.htmlFor = id + '-belief'; card.appendChild(scaleLabel);
			var range = element('input'); range.type = 'range'; range.id = id + '-belief'; range.min = '1'; range.max = '10'; range.step = '1'; range.value = row.belief; range.dataset.taArgBelief = key;
			var line = element('div', undefined, 'ta-scale'), output = element('output', row.belief * 10 + '%'); line.appendChild(element('span', 'Слабо')); line.appendChild(output); line.appendChild(element('span', 'Сильно'));
			range.addEventListener('input', function () { clock(); row.belief = Number(range.value); output.textContent = row.belief * 10 + '%'; }); card.appendChild(range); card.appendChild(line); box.appendChild(card);
		});
		root.querySelectorAll('[data-ta-add="' + key + '"]').forEach(function (button) { button.disabled = state[key].length >= 20; if (button.classList.contains('ta-add')) button.hidden = state[key].length > 0; });
	}
	function show(index, focus) {
		clock(); step = index; last = document.hidden || index === 3 ? null : performance.now();
		syncFields(); screens.show(steps[index]);
		q('[data-ta-nav]').hidden = index === 3; q('[data-ta-back]').hidden = index === 0;
		q('[data-ta-next]').textContent = index === 2 ? 'К результату' : 'Далее';
		q('[data-ta-progress]').style.width = Math.min(100, (index + 1) / 3 * 100) + '%';
		q('[role="progressbar"]').setAttribute('aria-valuenow', String(Math.min(3, index + 1)));
		if (focus) q('[data-screen="' + steps[index] + '"] h2').focus({ preventScroll: true });
	}
	function reset() {
		generation++; pastShown = false; form.hidden = false; bodyValues = []; bodyCustom = ''; q('[data-ta-body-custom]').hidden = true; q('[data-ta-emotion-custom]').hidden = true; state = { autoThought: '', event: '', beliefInitial: 5, argsFor: [{ text: '', belief: 5 }], argsAgainst: [{ text: '', belief: 5 }], body: '', behavior: '', emotions: [], distortions: [], adaptive: '', beliefFinal: 5 };
		started = Math.floor(Date.now() / 1000); active = 0; last = null; step = 0; sid = EXW.sessionId(); result = null; busy = saved = confirmed = false;
		status.textContent = ''; save.disabled = false; q('[data-ta-edit]').disabled = false; q('[data-ta-again]').disabled = false;
		q('[data-ta-error]').hidden = true; q('[data-ta-field="autoThought"]').removeAttribute('aria-invalid'); q('[data-ta-custom]').value = ''; q('[data-ta-custom-error]').hidden = true;
		q('[data-ta-result]').replaceChildren(); argumentsFor('argsFor'); argumentsFor('argsAgainst'); emotions(); body();
		root.querySelectorAll('[data-ta-distortion]').forEach(function (input) { input.checked = false; }); show(0, false);
	}
	function block(host, title, value) {
		var box = element('div', undefined, 'ta-result-detail'); box.appendChild(element('h3', title));
		if (Array.isArray(value)) { var ul = element('ul'); value.forEach(function (text) { ul.appendChild(element('li', text)); }); if (value.length) box.appendChild(ul); else box.appendChild(element('p', 'Без ответа')); }
		else box.appendChild(element('p', value || 'Без ответа'));
		host.appendChild(box);
	}
	function render(host, data) {
		host.replaceChildren(); var s = data.state, pair = element('div', undefined, 'ta-result-pair');
		[['Исходная мысль', s.autoThought], ['Адаптивная мысль', s.adaptive || 'Без записанного ответа']].forEach(function (item) { var card = element('div', undefined, 'ta-result-card'); card.appendChild(element('small', item[0])); card.appendChild(element('p', item[1])); pair.appendChild(card); }); host.appendChild(pair);
		var compare = element('div', undefined, 'ta-compare'); compare.appendChild(element('strong', s.beliefInitial * 10 + '%')); compare.appendChild(element('span', '→')); compare.appendChild(element('strong', s.beliefFinal * 10 + '%')); compare.setAttribute('aria-label', 'Вера в исходную мысль: до ' + s.beliefInitial * 10 + '%, после ' + s.beliefFinal * 10 + '%'); host.appendChild(compare);
		var difference = s.beliefInitial - s.beliefFinal;
		host.appendChild(element('p', difference > 0 ? 'Вера в исходную мысль стала слабее.' : difference < 0 ? 'Вера в исходную мысль стала сильнее. Это тоже результат наблюдения.' : 'Вера в исходную мысль не изменилась. Её снижение не является обязательным результатом.', 'exw-note'));
		block(host, 'Событие', s.event);
		[['argsFor', 'Аргументы за'], ['argsAgainst', 'Аргументы против']].forEach(function (item) { block(host, item[1], s[item[0]].filter(function (row) { return row.text.trim(); }).map(function (row) { return row.text + ' — убедительность ' + row.belief * 10 + '%'; })); });
		block(host, 'Ощущения в теле', s.body); block(host, 'Поведение', s.behavior); block(host, 'Эмоции', s.emotions.map(label).join(', '));
		block(host, 'Когнитивные искажения', s.distortions.map(function (key) { return dictionary.distortions[key] ? dictionary.distortions[key].title : key; }));
	}
	fields.forEach(function (key) { q('[data-ta-field="' + key + '"]').addEventListener('input', function (event) { clock(); if (key === 'body') { bodyCustom = event.target.value; bodyText(); } else state[key] = key.indexOf('belief') === 0 ? Number(event.target.value) : event.target.value; if (key.indexOf('belief') === 0) q('[data-ta-output="' + key + '"]').textContent = state[key] * 10 + '%'; if (key === 'autoThought') { q('[data-ta-error]').hidden = true; event.target.removeAttribute('aria-invalid'); } }); });
	form.addEventListener('submit', function (event) {
		event.preventDefault(); if (busy || step === 3) return;
		if (document.activeElement === q('[data-ta-custom]')) { customEmotion(); return; }
		if (!state.autoThought.trim()) { q('[data-ta-error]').hidden = false; q('[data-ta-field="autoThought"]').setAttribute('aria-invalid', 'true'); q('[data-ta-field="autoThought"]').focus(); return; }
		if (step === 2) { clock(); result = { schema: 1, widget: 'thought-analysis', mode: 'analysis', started: started, ended: Math.floor(Date.now() / 1000), duration: Math.floor(active), state: JSON.parse(JSON.stringify(state)) }; render(q('[data-ta-result]'), result); }
		show(step + 1, true);
	});
	q('[data-ta-back]').addEventListener('click', function () { if (step > 0 && step < 3) show(step - 1, true); });
	root.addEventListener('click', function (event) {
		var button = event.target.closest('[data-ta-add]');
		if (button) { var key = button.dataset.taAdd; if (state[key].length >= 20) return; clock(); state[key].push({ text: '', belief: 5 }); argumentsFor(key); var inputs = root.querySelectorAll('[data-ta-arg-text="' + key + '"]'); inputs[inputs.length - 1].focus(); return; }
		button = event.target.closest('[data-ta-toggle]');
		if (button) { var target = q('[data-ta-' + button.dataset.taToggle + '-custom]'); target.hidden = !target.hidden; button.setAttribute('aria-expanded', target.hidden ? 'false' : 'true'); if (!target.hidden) target.querySelector('input, textarea').focus(); }
	});
	q('[data-ta-body-options]').addEventListener('click', function (event) { var button = event.target.closest('[data-ta-body]'); if (!button) return; clock(); var index = bodyValues.indexOf(button.dataset.taBody); if (index < 0) bodyValues.push(button.dataset.taBody); else bodyValues.splice(index, 1); button.classList.toggle('is-on', bodyValues.indexOf(button.dataset.taBody) !== -1); button.setAttribute('aria-pressed', bodyValues.indexOf(button.dataset.taBody) !== -1 ? 'true' : 'false'); bodyText(); });
	q('[data-ta-emotions]').addEventListener('click', function (event) { var button = event.target.closest('[data-ta-emotion]'); if (!button) return; clock(); var key = button.dataset.taEmotion, index = state.emotions.indexOf(key); if (index >= 0) state.emotions.splice(index, 1); else if (state.emotions.length < 40) state.emotions.push(key); button.classList.toggle('is-on', state.emotions.indexOf(key) >= 0); button.setAttribute('aria-pressed', state.emotions.indexOf(key) >= 0 ? 'true' : 'false'); });
	function customEmotion() {
		var input = q('[data-ta-custom]'), value = input.value.trim(), error = q('[data-ta-custom-error]'); if (!value) return;
		if (state.emotions.length >= 40) { error.textContent = 'Можно выбрать до 40 эмоций.'; error.hidden = false; return; }
		clock(); if (state.emotions.indexOf(value) === -1) state.emotions.push(value); input.value = ''; error.hidden = true; q('[data-ta-emotion-custom]').hidden = true; emotions(); q('[data-ta-toggle="emotion"]').focus();
	}
	q('[data-ta-custom-add]').addEventListener('click', customEmotion);
	root.querySelectorAll('[data-ta-distortion]').forEach(function (input) { input.addEventListener('change', function () { clock(); state.distortions = Array.prototype.filter.call(root.querySelectorAll('[data-ta-distortion]'), function (node) { return node.checked; }).map(function (node) { return node.value; }); }); });
	q('[data-ta-edit]').addEventListener('click', function () { if (!busy && !saved) show(2, true); });
	q('[data-ta-again]').addEventListener('click', function () { if (!busy) reset(); });
	var history = EXW.history(root, function (data) { return data.state.autoThought + ' · вера ' + data.state.beliefInitial * 10 + '% → ' + data.state.beliefFinal * 10 + '%'; });
	save.addEventListener('click', function () {
		if (!result || busy || saved || step !== 3 || pastShown) return; var version = generation;
		busy = true; save.disabled = true; q('[data-ta-edit]').disabled = true; q('[data-ta-again]').disabled = true; result.ended = Math.floor(Date.now() / 1000);
		history.save(JSON.parse(JSON.stringify(result)), sid).then(function (answer) { if (version !== generation) return; saved = true; if (!confirmed) status.textContent = answer.durable ? 'Результат в очереди сохранения. Он появится в аккаунте при подключении к сети.' : 'Результат ждёт отправки. Не закрывай страницу до подтверждения сохранения.'; }).catch(function () { if (version === generation) status.textContent = 'Войди в аккаунт и подключись к сети, затем повтори сохранение. Ответы остались здесь.'; }).finally(function () { if (version !== generation) return; busy = false; save.disabled = saved; q('[data-ta-edit]').disabled = saved; q('[data-ta-again]').disabled = false; });
	});
	root.addEventListener('exw:history-saved', function (event) { if (event.detail.sid === sid) { confirmed = true; status.textContent = 'Результат сохранён в личной истории.'; } });
	root.addEventListener('exw:history-open', function (event) { var data = event.detail.data; if (data.widget !== 'thought-analysis') return; clock(); pastShown = true; last = null; form.hidden = true; q('[data-ta-past-date]').textContent = event.detail.date; render(q('[data-ta-past-result]'), data); q('[data-ta-past]').hidden = false; q('[data-ta-past]').scrollIntoView({ behavior: 'smooth', block: 'start' }); q('[data-ta-past] h3').focus({ preventScroll: true }); });
	q('[data-ta-past-close]').addEventListener('click', function () { pastShown = false; form.hidden = false; last = step < 3 && !document.hidden ? performance.now() : null; q('[data-screen="' + steps[step] + '"] h2').focus({ preventScroll: true }); q('[data-ta-past]').hidden = true; q('[data-ta-past-result]').replaceChildren(); q('[data-ta-past-date]').textContent = ''; });
	root.addEventListener('exw:history-auth', function (event) { if (event.detail.auth) { hadAuth = true; return; } q('[data-ta-past]').hidden = true; q('[data-ta-past-result]').replaceChildren(); q('[data-ta-past-date]').textContent = ''; if (hadAuth) { reset(); hadAuth = false; } });
	document.addEventListener('visibilitychange', function () { if (document.hidden) { var now = performance.now(); if (last !== null && step < 3 && !pastShown) active += Math.max(0, now - last) / 1000; last = null; } else last = step < 3 && !pastShown ? performance.now() : null; });
	window.addEventListener('pagehide', function () { clock(); last = null; form.hidden = true; q('[data-ta-past]').hidden = true; });
	window.addEventListener('pageshow', function (event) { if (!event.persisted) return; history.refresh().then(function () { form.hidden = pastShown; q('[data-ta-past]').hidden = !pastShown; last = step < 3 && !pastShown && !document.hidden ? performance.now() : null; }).catch(function () { if (!hadAuth) form.hidden = false; }); });
	reset();
});
