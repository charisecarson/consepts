EXW.evening = function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var config = JSON.parse(q('[data-sh-sequence]').dataset.shSequence), steps = config.steps, widget = root.dataset.exw;
	var shell = q('.exw-evening'), visual = q('[data-ev-visual]'), word = q('[data-ev-word]'), rope = q('.ev-rope path');
	var answers = { done: [], release: '', tomorrow: '' }, wordAnimation = null, lastSecond = -1;
	var stage = q('.sh-stage'), circle = q('.sh-circle'), progress = q('.sh-progress');
	var start = q('[data-sh-start]'), run = q('[data-sh-run]'), result = q('[data-sh-result]'), past = q('[data-sh-past]');
	var note = q('[data-sh-note]'), save = q('[data-sh-save]'), status = q('[data-sh-status]');
	var screen = 'start', active = false, paused = false, viewing = null, blocked = false, verifying = false, hadAccount = false;
	var index = 0, elapsed = 0, duration = 0, started = 0, last = performance.now(), radius = 56, bloom = .3;
	var data = null, sid = null, busy = false, queued = false, confirmed = false, durable = false, generation = 0;
	var sound = false, vibration = false, audio = null, nodes = new Set();
	var playSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l12-7z"/></svg>';
	var pauseSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>';
	var circumference = 2 * Math.PI * 88;
	progress.setAttribute('stroke-dasharray', circumference.toFixed(1));
	progress.setAttribute('stroke-dashoffset', circumference.toFixed(1));

	function updateVisual(current) {
		root.querySelectorAll('.zone').forEach(function (zone) {
			var matches = current.z === 'all' || zone.dataset.z === current.z || (current.z === 'arms' && zone.dataset.z === 'hands');
			zone.classList.toggle('cur', matches && current.k === 'prep');
			zone.classList.toggle('on', matches && current.k !== 'prep' && current.k !== 'rel');
		});
	}
	function collectFields() {
		if (widget !== 'evening' || screen !== 'run') return;
		var kind = steps[index].k;
		if (kind === 'done') answers.done = Array.from(root.querySelectorAll('[data-ev-done-input]')).map(function (field) { return field.value.trim(); }).filter(Boolean);
		if (kind === 'release') answers.release = q('[data-ev-release-input]').value.trim();
		if (kind === 'tomorrow') answers.tomorrow = q('[data-ev-tomorrow-input]').value.trim();
	}
	function updateFields() {
		var current = steps[index], isField = widget === 'evening' && !current.s;
		q('[data-ev-fields]').hidden = !isField;
		q('[data-ev-done]').hidden = current.k !== 'done';
		q('[data-ev-release]').hidden = current.k !== 'release';
		q('[data-ev-tomorrow]').hidden = current.k !== 'tomorrow';
		q('[data-ev-skip]').hidden = !isField || current.k === 'done';
		q('[data-sh-next]').hidden = isField;
	}
	function advanceFields(skip) {
		if (!active || viewing !== null || paused || blocked || verifying || steps[index].s) return;
		collectFields();
		if (skip) {
			if (steps[index].k === 'release') { answers.release = ''; q('[data-ev-release-input]').value = ''; }
			if (steps[index].k === 'tomorrow') { answers.tomorrow = ''; q('[data-ev-tomorrow-input]').value = ''; }
		}
		if (index === 0 && !answers.done.length) { q('[data-sh-hint]').textContent = 'Запиши хотя бы одну вещь, которая получилась.'; root.querySelector('[data-ev-done-input]').focus(); return; }
		if (answers.done.some(function (text) { return Array.from(text).length > 500; }) || Array.from(answers.release).length > 2000 || Array.from(answers.tomorrow).length > 500) { q('[data-sh-hint]').textContent = 'Сократи ответ до указанного ограничения.'; return; }
		last = performance.now(); step(index + 1); q('[data-sh-title]').focus({ preventScroll: true });
	}
	q('[data-ev-next]').addEventListener('click', function () { advanceFields(false); });
	q('[data-ev-skip]').addEventListener('click', function () { advanceFields(true); });
	function renderSummary(container, record) {
		container.replaceChildren();
		if (widget !== 'evening') return;
		[['Получилось', record.done.join('\n')], ['Отпускаю', record.release], ['Завтра', record.tomorrow]].forEach(function (entry) {
			if (!entry[1]) return;
			var paragraph = document.createElement('p'), label = document.createElement('strong');
			label.textContent = entry[0] + ': '; paragraph.appendChild(label); paragraph.appendChild(document.createTextNode(entry[1])); container.appendChild(paragraph);
		});
	}

	function detail(record) {
		return Math.floor(record.duration / 60) + ' мин ' + record.duration % 60 + ' сек · ' + (record.completed ? 'Все шаги пройдены' : 'Закончила на шаге ' + (record.step + 1) + ' из ' + steps.length);
	}
	function show() {
		start.hidden = viewing !== null || screen !== 'start';
		run.hidden = viewing !== null || screen !== 'run';
		result.hidden = viewing !== null || screen !== 'result';
		past.hidden = viewing === null;
		stage.hidden = viewing !== null || screen !== 'run';
		q('.sh-options').hidden = viewing !== null || screen === 'result';
		visual.hidden = viewing !== null || screen === 'result' || widget === 'evening';
		shell.classList.toggle('is-running', screen === 'run' && viewing === null);
		if (screen === 'run' && viewing === null) stage.hidden = !steps[index].s;
	}
	function stopSound() {
		nodes.forEach(function (node) { try { node.stop(); } catch (error) {} });
		nodes.clear();
	}
	function tone(frequency, gain) {
		if (!sound || !audio || audio.state !== 'running' || document.hidden || paused || viewing !== null || blocked || verifying) return;
		try {
			var oscillator = audio.createOscillator(), volume = audio.createGain(), now = audio.currentTime;
			oscillator.frequency.value = frequency; volume.gain.setValueAtTime(0, now);
			volume.gain.linearRampToValueAtTime(gain, now + .015); volume.gain.exponentialRampToValueAtTime(.001, now + .22);
			oscillator.connect(volume); volume.connect(audio.destination); nodes.add(oscillator);
			oscillator.onended = function () { nodes.delete(oscillator); oscillator.disconnect(); volume.disconnect(); };
			oscillator.start(now); oscillator.stop(now + .24);
		} catch (error) {}
	}
	function soundToggle() {
		q('[data-sh-sound]').setAttribute('aria-pressed', String(sound));
		q('[data-sh-sound]').setAttribute('aria-label', sound ? 'Выключить звук' : 'Включить звук');
	}
	q('[data-sh-sound]').addEventListener('click', function () {
		if (blocked || verifying) return;
		sound = !sound; soundToggle();
		if (!sound) { stopSound(); return; }
		try {
			var Audio = window.AudioContext || window.webkitAudioContext;
			if (!Audio) throw new Error('audio');
			audio = audio || new Audio();
			var version = generation;
			audio.resume().then(function () { if (version === generation) tone(523.25, .05); }).catch(function () {
				if (version !== generation || blocked) return;
				sound = false; soundToggle(); q('[data-sh-auth]').textContent = 'Звук недоступен в этом браузере.';
			});
		} catch (error) { sound = false; soundToggle(); q('[data-sh-auth]').textContent = 'Звук недоступен в этом браузере.'; }
	});
	q('[data-sh-vibrate]').addEventListener('click', function () {
		if (blocked || verifying) return;
		vibration = !vibration;
		q('[data-sh-vibrate]').setAttribute('aria-pressed', String(vibration));
		q('[data-sh-vibrate]').setAttribute('aria-label', vibration ? 'Выключить вибрацию' : 'Включить вибрацию');
		if (vibration) EXW.vibrate(25);
	});
	function controls() {
		q('[data-sh-prev]').disabled = index === 0 || blocked || verifying;
		q('[data-sh-next]').disabled = blocked || verifying || !steps[index].s;
		q('[data-ev-next]').disabled = blocked || verifying || paused;
		q('[data-ev-skip]').disabled = blocked || verifying || paused;
		q('[data-sh-pause]').disabled = blocked || verifying;
		q('[data-sh-end]').disabled = blocked || verifying;
		q('[data-sh-pause]').setAttribute('aria-label', paused ? 'Продолжить' : 'Пауза');
		q('[data-sh-pause]').innerHTML = paused ? playSvg : pauseSvg;
		q('[data-sh-hint]').textContent = paused ? 'Практика на паузе. Нажми «Продолжить», когда будешь готова.' : '';
	}
	function setPaused(value) {
		paused = value; last = performance.now(); stopSound(); controls();
		if (wordAnimation) { if (value) wordAnimation.pause(); else wordAnimation.play(); }
	}
	function step(next) {
		stopSound();
		if (next >= steps.length) { index = steps.length - 1; finish(true); return; }
		index = Math.max(0, next); elapsed = 0;
		var current = steps[index]; stage.dataset.k = current.k; shell.dataset.phase = current.k;
		lastSecond = -1; updateFields(); updateVisual(current);
		q('[data-sh-result-title]').textContent = config.title;
		if (widget === 'shuffle') {
			word.textContent = current.t;
			if (wordAnimation) wordAnimation.cancel();
			if (word.animate) wordAnimation = word.animate([{ opacity: 0, filter: 'blur(8px)' }, { opacity: 1, filter: 'blur(0)', offset: .25 }, { opacity: 1, offset: .75 }, { opacity: 0, filter: 'blur(6px)' }], { duration: current.s * 1000, easing: 'ease-in-out' });
			if (paused && wordAnimation) wordAnimation.pause();
		}
		q('[data-sh-title]').textContent = current.t; q('[data-sh-description]').textContent = current.d;
		q('[data-sh-step]').textContent = widget === 'pmr' ? 'Группа ' + (Math.floor(index / 3) + 1) + ' из 7 · ' + { prep: 'приготовься', tense: 'напряжение', rel: 'расслабление' }[current.k] : 'Шаг ' + (index + 1) + ' из ' + steps.length;
		q('[data-sh-count]').textContent = current.s || '';
		stage.hidden = !current.s;
		progress.setAttribute('stroke-dashoffset', circumference.toFixed(1)); controls();
		if (!paused && !verifying && !document.hidden) { if (widget !== 'shuffle') { tone(current.k === 'rel' ? 392 : 523.25, .06); if (vibration) EXW.vibrate(current.k === 'rel' ? 60 : 25); } }
	}
	function freeze(value) {
		save.disabled = value || blocked || verifying; note.disabled = value || blocked;
		q('[data-sh-again]').disabled = blocked || busy || (queued && !durable && !confirmed);
	}
	function reset() {
		if (wordAnimation) { wordAnimation.cancel(); wordAnimation = null; }
		answers = { done: [], release: '', tomorrow: '' };
		root.querySelectorAll('[data-ev-fields] input, [data-ev-fields] textarea').forEach(function (field) { field.value = ''; });
		q('[data-ev-summary]').replaceChildren(); q('[data-ev-past-summary]').replaceChildren(); word.textContent = '';
		updateVisual({ k: '', z: '' });
		generation++; active = false; viewing = null; screen = 'start'; paused = false; index = 0; elapsed = 0; duration = 0;
		data = null; sid = null; busy = queued = confirmed = durable = false; last = performance.now(); stopSound();
		note.value = ''; q('[data-sh-past-note]').textContent = ''; q('[data-sh-past-detail]').textContent = '';
		q('[data-sh-detail]').textContent = ''; q('[data-sh-past-note]').hidden = true; q('[data-sh-title]').textContent = ''; q('[data-sh-description]').textContent = '';
		q('[data-sh-count]').textContent = ''; shell.style.setProperty('--ev-fade', '1'); progress.setAttribute('stroke-dashoffset', circumference.toFixed(1)); stage.dataset.k = '';
		status.textContent = 'Завершение сохранит прохождение в личной истории.'; freeze(false); controls(); show();
	}
	function finish(completed) {
		if (!active || blocked || verifying || viewing !== null) return;
		if (widget === 'evening') collectFields();
		active = false; screen = 'result'; stopSound(); sid = EXW.sessionId();
		if (wordAnimation) { wordAnimation.cancel(); wordAnimation = null; }
		var ended = Math.floor(Date.now() / 1000);
		data = { schema: 1, widget: widget, started: started, ended: ended, duration: Math.min(ended - started, Math.floor(duration)), step: index, completed: completed, note: '', done: answers.done.slice(), release: answers.release, tomorrow: answers.tomorrow };
		q('[data-sh-detail]').textContent = detail(data); renderSummary(q('[data-ev-summary]'), data);
		q('[data-sh-result-title]').textContent = completed ? (widget === 'evening' ? 'День закрыт' : widget === 'shuffle' ? 'Спокойной ночи' : 'Практика закончена') : 'Практика закончена раньше'; show(); q('[data-sh-result-title]').focus({ preventScroll: true });
	}
	root.addEventListener('exw:history-auth', function (event) {
		if (event.detail.auth) { hadAccount = true; return; }
		if (!hadAccount) return;
		blocked = true; reset(); sound = vibration = false; soundToggle();
		q('[data-sh-vibrate]').setAttribute('aria-pressed', 'false');
		q('[data-sh-vibrate]').setAttribute('aria-label', 'Включить вибрацию');
		q('[data-sh-begin]').disabled = true;
		q('[data-sh-auth]').textContent = 'Аккаунт изменился. Обнови страницу, чтобы продолжить.';
	});
	var history = EXW.history(root, detail);
	q('[data-sh-begin]').addEventListener('click', function () {
		if (blocked || verifying || document.hidden) return;
		generation++; screen = 'run'; active = true; paused = false; duration = 0; started = Math.floor(Date.now() / 1000); last = performance.now();
		if (widget === 'shuffle') {
			var bag = config.words.slice();
			for (var i = bag.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), temp = bag[i]; bag[i] = bag[j]; bag[j] = temp; }
			steps.forEach(function (entry, k) { entry.t = bag[k % bag.length]; });
		}
		show(); step(0); q('[data-sh-title]').focus({ preventScroll: true });
	});
	q('[data-sh-prev]').addEventListener('click', function () { if (active && viewing === null && !blocked && !verifying) { last = performance.now(); collectFields(); step(widget === 'pmr' ? Math.max(0, Math.floor(index / 3) - (index % 3 === 0 && elapsed < 2 ? 1 : 0)) * 3 : index - 1); } });
	q('[data-sh-next]').addEventListener('click', function () { if (active && viewing === null && !blocked && !verifying) { last = performance.now(); if (steps[index].s) step(widget === 'pmr' ? (Math.floor(index / 3) + 1) * 3 : index + 1); } });
	q('[data-sh-pause]').addEventListener('click', function () { if (active && viewing === null && !blocked && !verifying) setPaused(!paused); });
	q('[data-sh-end]').addEventListener('click', function () { finish(false); });
	save.addEventListener('click', function () {
		if (!data || busy || queued || blocked || verifying) return;
		if (Array.from(note.value).length > 500) { status.textContent = 'Сократи заметку до 500 символов.'; return; }
		data.note = note.value.trim(); var version = generation;
		busy = true; freeze(true); status.textContent = 'Сохраняем…';
		history.save(JSON.parse(JSON.stringify(data)), sid).then(function (reply) {
			if (version !== generation || blocked) return;
			queued = true; durable = reply.durable;
			if (!confirmed) status.textContent = durable ? 'Результат в очереди. После подключения появится в личной истории.' : 'Результат ожидает отправки. Оставь страницу открытой до подключения.';
		}).catch(function () {
			if (version === generation && !blocked) status.textContent = 'Для сохранения войди в аккаунт. Если соединение пропало, подключись и повтори.';
		}).finally(function () { if (version === generation && !blocked) { busy = false; freeze(queued); } });
	});
	root.addEventListener('exw:history-saved', function (event) {
		if (blocked || event.detail.sid !== sid) return;
		confirmed = true; status.textContent = 'Результат сохранён в личной истории.'; q('[data-sh-again]').disabled = busy;
	});
	root.addEventListener('exw:history-open', function (event) {
		var record = event.detail.data;
		if (blocked || !record || record.widget !== widget) return;
		if (active) setPaused(true); stopSound(); viewing = event.detail.id; last = performance.now();
		renderSummary(q('[data-ev-past-summary]'), record);
		q('[data-sh-past-detail]').textContent = detail(record); q('[data-sh-past-note]').textContent = record.note;
		q('[data-sh-past-note]').hidden = !record.note; show(); q('[data-sh-past-title]').focus({ preventScroll: true });
	});
	function closePast() { q('[data-ev-past-summary]').replaceChildren(); viewing = null; last = performance.now(); q('[data-sh-past-note]').textContent = ''; q('[data-sh-past-detail]').textContent = ''; show(); }
	q('[data-sh-close]').addEventListener('click', closePast);
	root.addEventListener('exw:history-deleted', function (event) {
		if (viewing === event.detail.id) closePast();
		if (sid && event.detail.sid === sid) reset();
	});
	q('[data-sh-again]').addEventListener('click', function () { if (!blocked && !busy && (!queued || durable || confirmed)) reset(); });
	function verify() {
		if (blocked) return;
		verifying = true; q('[data-sh-begin]').disabled = true; if (active) setPaused(true); freeze(queued || busy);
		history.refresh().catch(function () {}).finally(function () {
			verifying = false; q('[data-sh-begin]').disabled = blocked; freeze(queued || busy); if (active) setPaused(true);
		});
	}
	document.addEventListener('visibilitychange', function () {
		last = performance.now();
		if (document.hidden) { if (active) setPaused(true); stopSound(); } else verify();
	});
	window.addEventListener('pagehide', function () { if (active) setPaused(true); stopSound(); });
	window.addEventListener('pageshow', function (event) { last = performance.now(); if (event.persisted) verify(); });
	function tick(now) {
		var delta = Math.max(0, Math.min(1, (now - last) / 1000)); last = now;
		if (!document.hidden && viewing === null && !blocked) {
			if (active && !paused && !verifying) {
				duration += delta;
				if (steps[index].s) { elapsed += delta; if (elapsed >= steps[index].s) step(index + 1); }
			}
			var current = screen === 'run' ? steps[index] : { k: '', s: 0 };
			var target = current.k === 'breathe' ? 56 + Math.sin(elapsed / 10 * Math.PI * 2) * 18 : 56;
			radius += (target - radius) * Math.min(1, delta * 1.3);
			circle.setAttribute('r', radius.toFixed(1));
			if (widget === 'pmr') {
				var sag = current.k === 'tense' ? 0 : current.k === 'prep' ? 30 : 42;
				bloom += (sag - bloom) * Math.min(1, delta * (current.k === 'tense' ? 9 : 1.6));
				var tremble = current.k === 'tense' && !paused ? Math.sin(now / 1000 * 55) * 1.6 : 0;
				rope.setAttribute('d', 'M10 ' + (45 + tremble) + ' Q160 ' + (45 + bloom - tremble).toFixed(1) + ' 310 ' + (45 - tremble));
			}
			if (widget === 'shuffle') shell.style.setProperty('--ev-fade', String(1 - .65 * Math.min(1, duration / 600)));
			if (active && current.s) {
				progress.setAttribute('stroke-dashoffset', (circumference * (1 - Math.min(1, elapsed / current.s))).toFixed(1));
				var second = Math.max(1, Math.ceil(current.s - elapsed));
				q('[data-sh-count]').textContent = String(second);
				if (second !== lastSecond && widget === 'pmr' && !paused && !verifying) {
					lastSecond = second; if (vibration && current.k !== 'rel') EXW.vibrate(current.k === 'tense' ? 25 : 12);
				}
			}
		}
		requestAnimationFrame(tick);
	}
	if (widget === 'pmr') {
		q('[data-sh-prev]').setAttribute('aria-label', 'Предыдущая группа');
		q('[data-sh-next]').setAttribute('aria-label', 'Следующая группа');
	}
	show();
	requestAnimationFrame(tick);
};

