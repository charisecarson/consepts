EXW.init('impulse-pause', function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var keys = ['emotion', 'body', 'impulse'];
	var titles = { emotion: 'Чувство', body: 'Ощущение в теле', impulse: 'Что хотелось сделать' };
	var tips = ['Заметь, где в теле ощущается импульс.', 'Желание можно заметить, не действуя сразу.', 'Почувствуй опору под ногами. Дыши свободно.', 'Можно просто наблюдать, не споря с собой.', 'Если появляются уговоры действовать — отметь: вот мысль.', 'Решение остаётся за тобой. Не обязательно принимать его сейчас.'];
	var mode = 'intro', minutes = 5, before = null, after = null, answers = {}, choices = {}, marks = [];
	var started = 0, elapsed = 0, freeze = 0, last = 0, frame = null, paused = false, asking = false, nextCheck = 120;
	var amplitude = 0, target = 0, visual = 0, result = null, sid = null, saved = false, busy = false, confirmed = false, generation = 0, hadAuth = false;
	var save = q('[data-ip-save]'), decision = q('[data-ip-decision]'), status = q('[data-ip-status]');

	function fmt(seconds) {
		seconds = Math.max(0, Math.ceil(seconds));
		return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
	}
	function show(name) {
		mode = name;
		root.querySelectorAll('[data-ip-screen]').forEach(function (screen) { screen.hidden = screen.dataset.ipScreen !== name; });
		var heading = q('[data-ip-screen="' + name + '"] h3');
		if (heading) heading.focus({ preventScroll: true });
	}
	function pressed(name, value) {
		root.querySelectorAll('[data-ip-scale="' + name + '"]').forEach(function (button) { button.setAttribute('aria-pressed', String(Number(button.dataset.ipValue) === value)); });
	}
	function controls() {
		q('[data-ip-pause]').textContent = paused ? 'Продолжить' : 'Пауза';
		q('[data-ip-pause]').disabled = asking;
		q('[data-ip-paused]').hidden = !paused;
		q('[data-ip-freeze-resume]').hidden = !paused;
	}
	function reset() {
		generation++;
		cancelAnimationFrame(frame); frame = null;
		before = null; after = null; answers = { emotion: '', body: '', impulse: '' }; choices = {}; marks = [];
		elapsed = 0; freeze = 0; paused = false; asking = false; nextCheck = 120; result = null; sid = null; saved = false; busy = false; confirmed = false;
		decision.value = ''; decision.disabled = false; status.textContent = ''; save.disabled = true;
		q('[data-ip-again]').disabled = false;
		q('[data-ip-past]').hidden = true; q('[data-ip-check]').hidden = true; q('[data-ip-comparison]').hidden = true;
		q('[data-ip-chart]').replaceChildren(); q('[data-ip-marks]').replaceChildren();
		q('[data-ip-duration]').textContent = ''; q('[data-ip-compare-text]').textContent = '';
		q('[data-ip-past-answers]').replaceChildren(); q('[data-ip-past-chart]').replaceChildren();
		q('[data-ip-past-marks]').replaceChildren(); q('[data-ip-past-decision]').textContent = ''; q('[data-ip-past-date]').textContent = '';
		root.querySelectorAll('[data-ip-own]').forEach(function (input) { input.value = ''; });
		root.querySelectorAll('[data-ip-own-box]').forEach(function (box) { box.hidden = true; });
		root.querySelectorAll('[data-ip-next]').forEach(function (button) { button.disabled = true; });
		root.querySelectorAll('[data-ip-answer]').forEach(function (button) { button.classList.remove('is-on'); button.setAttribute('aria-pressed', 'false'); });
		root.querySelectorAll('[data-ip-scale]').forEach(function (button) { button.disabled = false; button.setAttribute('aria-pressed', 'false'); });
		q('[data-ip-run]').disabled = true;
		controls();
	}
	function updateAnswer(key) {
		answers[key] = choices[key] === 'own' ? q('[data-ip-own="' + key + '"]').value.trim() : choices[key] || '';
		q('[data-ip-next="' + key + '"]').disabled = !answers[key];
	}
	function next(key) { show(keys[keys.indexOf(key) + 1] || 'prepare'); }
	function chart(container, list, points, duration) {
		container.replaceChildren(); list.replaceChildren();
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS(ns, 'svg');
		svg.setAttribute('viewBox', '0 0 320 170'); svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'Изменение силы импульса от 0 до 10');
		function element(type, values, text) {
			var el = document.createElementNS(ns, type);
			Object.keys(values).forEach(function (key) { el.setAttribute(key, values[key]); });
			if (text !== undefined) el.textContent = text;
			svg.appendChild(el); return el;
		}
		[0, 5, 10].forEach(function (value) { var y = 142 - value * 12; element('line', { x1: 25, y1: y, x2: 304, y2: y }); element('text', { x: 5, y: y + 4 }, value); });
		var coordinates = points.map(function (point, i) { return [25 + (duration ? point.at / duration : i / Math.max(1, points.length - 1)) * 279, 142 - point.value * 12]; });
		element('polyline', { points: coordinates.map(function (pair) { return pair.join(','); }).join(' ') });
		coordinates.forEach(function (pair) { element('circle', { cx: pair[0], cy: pair[1], r: 4 }); });
		element('text', { x: 25, y: 164 }, '0:00'); element('text', { x: 304, y: 164, 'text-anchor': 'end' }, fmt(duration));
		container.appendChild(svg);
		points.forEach(function (point, i) { var li = document.createElement('li'); li.textContent = (i === 0 ? 'До' : i === points.length - 1 ? 'После' : fmt(point.at)) + ' · ' + point.value; list.appendChild(li); });
	}
	function finalMarks() { return marks.concat([{ at: result.duration, value: after }]); }
	function comparison() {
		q('[data-ip-comparison]').hidden = false;
		chart(q('[data-ip-chart]'), q('[data-ip-marks]'), finalMarks(), result.duration);
		var text = after < before ? 'Было ' + before + ', сейчас ' + after + '. Импульс стал слабее.' : after > before ? 'Было ' + before + ', сейчас ' + after + '. Импульс усилился. Это тоже можно заметить; решение остаётся за тобой.' : 'Было ' + before + ', сейчас ' + after + '. Сила импульса не изменилась. Ты всё равно дала себе время перед решением.';
		q('[data-ip-compare-text]').textContent = text;
	}
	function finish(reason) {
		if (mode !== 'run') return;
		cancelAnimationFrame(frame); frame = null; asking = false; q('[data-ip-check]').hidden = true;
		result = { schema: 1, widget: 'impulse-pause', mode: 'sequence', started: started, ended: Math.floor(Date.now() / 1000), duration: Math.floor(elapsed + 0.000001), minutes: minutes, reason: reason, answers: Object.assign({}, answers), marks: [], decision: '' };
		sid = EXW.sessionId(); saved = false; busy = false; confirmed = false; after = null;
		show('result');
		q('[data-ip-duration]').textContent = 'Время наблюдения: ' + fmt(result.duration) + (reason === 'early' ? ' · завершено раньше' : ' · таймер завершён');
		EXW.vibrate([40, 60, 40]);
	}
	function draw(dt) {
		visual += dt;
		amplitude += (target - amplitude) * Math.min(1, dt * 2);
		function path(phase, rate) {
			var base = 118 - amplitude * 26, height = 12 + amplitude * 43;
			var d = 'M0 160 L0 ' + base;
			for (var x = 0; x <= 320; x += 8) {
				var y = base - Math.sin(x / 320 * Math.PI * 2 * rate + visual * .7 + phase) * height * .45 - Math.sin(x / 320 * Math.PI + visual * .2) * height * .3;
				d += ' L' + x + ' ' + y.toFixed(2);
			}
			return d + ' L320 160 Z';
		}
		q('[data-ip-wave-front]').setAttribute('d', path(0, 1.2));
		q('[data-ip-wave-back]').setAttribute('d', path(1.7, .8));
	}
	function advance(now) {
		var dt = Math.max(0, (now - last) / 1000); last = now;
		if (document.hidden) return;
		if (mode === 'freeze' && !paused) {
			freeze = Math.min(5, freeze + dt); q('[data-ip-freeze-time]').textContent = Math.ceil(5 - freeze);
			if (freeze >= 5) show('emotion');
		} else if (mode === 'run') {
			draw(Math.min(dt, 1));
			if (paused || asking) return;
			elapsed = Math.min(minutes * 60, nextCheck, elapsed + dt);
			q('[data-ip-time]').textContent = fmt(minutes * 60 - elapsed);
			var progress = Math.floor(elapsed / (minutes * 60) * 100);
			q('[data-ip-progress]').setAttribute('aria-valuenow', progress); q('[data-ip-progress] i').style.width = progress + '%';
			q('[data-ip-tip]').textContent = tips[Math.floor(elapsed / 40) % tips.length];
			if (elapsed >= minutes * 60) { finish('timer'); return; }
			if (elapsed >= nextCheck) {
				nextCheck += 120; asking = true; pressed('during', null);
				q('[data-ip-check]').hidden = false; controls();
				EXW.vibrate(20);
			}
		}
	}
	function tick(now) {
		advance(now);
		frame = mode === 'freeze' || mode === 'run' ? requestAnimationFrame(tick) : null;
	}
	function startFrames() { last = performance.now(); cancelAnimationFrame(frame); frame = requestAnimationFrame(tick); }
	function beginRun() {
		if (mode !== 'prepare' || before === null) return;
		elapsed = 0; marks = [{ at: 0, value: before }]; target = amplitude = before / 10; visual = 0; asking = false; paused = false; nextCheck = 120;
		q('[data-ip-time]').textContent = fmt(minutes * 60); q('[data-ip-progress]').setAttribute('aria-valuenow', '0'); q('[data-ip-progress] i').style.width = '0%';
		q('[data-ip-tip]').textContent = tips[0]; controls(); show('run'); draw(0); startFrames();
	}
	root.addEventListener('click', function (event) {
		var button = event.target.closest('button');
		if (!button || !root.contains(button) || button.disabled) return;
		if (button.hasAttribute('data-ip-begin')) { if (mode !== 'intro') return; reset(); started = Math.floor(Date.now() / 1000); show('freeze'); startFrames(); }
		else if (button.hasAttribute('data-ip-answer')) {
			var key = button.dataset.ipAnswer;
			if (mode !== key) return;
			choices[key] = button.dataset.ipChoice;
			root.querySelectorAll('[data-ip-answer="' + key + '"]').forEach(function (b) { b.classList.toggle('is-on', b === button); b.setAttribute('aria-pressed', String(b === button)); });
			q('[data-ip-own-box="' + key + '"]').hidden = choices[key] !== 'own'; updateAnswer(key);
			if (choices[key] === 'own') q('[data-ip-own="' + key + '"]').focus({ preventScroll: true });
		} else if (button.hasAttribute('data-ip-next')) { if (mode === button.dataset.ipNext && answers[mode]) next(mode); }
		else if (button.hasAttribute('data-ip-skip')) { if (mode === button.dataset.ipSkip) { answers[mode] = ''; next(mode); } }
		else if (button.hasAttribute('data-ip-minutes')) {
			if (mode !== 'prepare') return;
			minutes = Number(button.dataset.ipMinutes);
			root.querySelectorAll('[data-ip-minutes]').forEach(function (b) { b.classList.toggle('is-on', b === button); b.setAttribute('aria-pressed', String(b === button)); });
		} else if (button.hasAttribute('data-ip-scale')) {
			var name = button.dataset.ipScale, value = Number(button.dataset.ipValue);
			if (name === 'before' && mode === 'prepare') { before = value; pressed(name, value); q('[data-ip-run]').disabled = false; }
			else if (name === 'during' && mode === 'run' && asking) {
				marks.push({ at: Math.floor(elapsed + .000001), value: value }); target = value / 10;
				asking = false; q('[data-ip-check]').hidden = true; last = performance.now(); controls();
			} else if (name === 'after' && mode === 'result' && !saved && !busy) { after = value; pressed(name, value); save.disabled = false; comparison(); }
		} else if (button.hasAttribute('data-ip-run')) beginRun();
		else if (button.hasAttribute('data-ip-check-skip') && mode === 'run' && asking) { asking = false; q('[data-ip-check]').hidden = true; last = performance.now(); controls(); }
		else if (button.hasAttribute('data-ip-pause') && mode === 'run' && !asking) { advance(performance.now()); if (mode !== 'run') return; paused = !paused; controls(); }
		else if (button.hasAttribute('data-ip-freeze-resume') && mode === 'freeze') { paused = false; last = performance.now(); controls(); }
		else if (button.hasAttribute('data-ip-end') && mode === 'run') { advance(performance.now()); finish('early'); }
		else if (button.hasAttribute('data-ip-again') && !busy) { reset(); show('intro'); }
	});
	root.querySelectorAll('[data-ip-own]').forEach(function (input) { input.addEventListener('input', function () { updateAnswer(input.dataset.ipOwn); }); });
	var history = EXW.history(root, function (data) { return fmt(data.duration) + ' · импульс ' + data.marks[0].value + ' → ' + data.marks[data.marks.length - 1].value; });
	save.addEventListener('click', function () {
		if (!result || after === null || busy || saved || mode !== 'result') return;
		var version = generation;
		result.marks = finalMarks(); result.decision = decision.value.trim(); result.ended = Math.floor(Date.now() / 1000);
		busy = true; save.disabled = true; decision.disabled = true; q('[data-ip-again]').disabled = true;
		root.querySelectorAll('[data-ip-scale="after"]').forEach(function (button) { button.disabled = true; });
		history.save(JSON.parse(JSON.stringify(result)), sid).then(function (answer) {
			if (version !== generation) return;
			saved = true;
			if (!confirmed) status.textContent = answer.durable ? 'Результат в очереди сохранения. Он появится в аккаунте при подключении к сети.' : 'Результат ждёт отправки в памяти этой страницы. Не закрывай её до подтверждения сохранения.';
		}).catch(function () { if (version === generation) status.textContent = 'Для сохранения войди в аккаунт и подключись к сети. Затем повтори — результат остался здесь.'; }).finally(function () {
			if (version !== generation) return;
			busy = false; save.disabled = saved; decision.disabled = saved; q('[data-ip-again]').disabled = false;
			root.querySelectorAll('[data-ip-scale="after"]').forEach(function (button) { button.disabled = saved; });
		});
	});
	root.addEventListener('exw:history-saved', function (event) { if (event.detail.sid === sid) { confirmed = true; status.textContent = 'Результат сохранён в личной истории.'; } });
	root.addEventListener('exw:history-open', function (event) {
		var data = event.detail.data;
		if (data.widget !== 'impulse-pause') return;
		q('[data-ip-past-date]').textContent = event.detail.date + ' · ' + fmt(data.duration);
		var dl = q('[data-ip-past-answers]'); dl.replaceChildren();
		keys.forEach(function (key) { var dt = document.createElement('dt'), dd = document.createElement('dd'); dt.textContent = titles[key]; dd.textContent = data.answers[key] || 'Без ответа'; dl.appendChild(dt); dl.appendChild(dd); });
		chart(q('[data-ip-past-chart]'), q('[data-ip-past-marks]'), data.marks, data.duration);
		q('[data-ip-past-decision]').textContent = data.decision ? 'Решение: ' + data.decision : 'Без записанного решения';
		q('[data-ip-past]').hidden = false;
		q('[data-ip-past] h3').focus({ preventScroll: true });
	});
	q('[data-ip-past-close]').addEventListener('click', function () { q('[data-ip-past]').hidden = true; });
	function suspend() { if (mode === 'run' || mode === 'freeze') { paused = true; last = performance.now(); controls(); } }
	document.addEventListener('visibilitychange', function () { if (document.hidden) suspend(); else last = performance.now(); });
	window.addEventListener('pagehide', function () { suspend(); cancelAnimationFrame(frame); frame = null; q('[data-ip-past]').hidden = true; });
	window.addEventListener('pageshow', function (event) { if (event.persisted) { if (mode === 'run' || mode === 'freeze') startFrames(); history.refresh(); } });
	root.addEventListener('exw:history-auth', function (event) {
		if (event.detail.auth) { hadAuth = true; return; }
		q('[data-ip-past]').hidden = true; q('[data-ip-past-answers]').replaceChildren(); q('[data-ip-past-decision]').textContent = '';
		q('[data-ip-past-chart]').replaceChildren(); q('[data-ip-past-marks]').replaceChildren(); q('[data-ip-past-date]').textContent = '';
		if (hadAuth) { reset(); show('intro'); hadAuth = false; }
	});
	reset();
});
