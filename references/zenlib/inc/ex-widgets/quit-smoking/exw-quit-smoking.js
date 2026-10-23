EXW.init('quit-smoking', function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var work = q('[data-sp-work]'), orb = q('[data-qs-orb]'), phaseLabel = q('[data-qs-phase]');
	var before = null, after = null, activities = [], mode = 'breathe', screen = 'start', phase = 0, elapsed = 0, last = performance.now(), saving = false, saved = false, session;
	var labels = { breathe: 'Дыхание', bubbles: 'Пузырьки', squeeze: 'Сжимание круга', hands: 'Занятия для рук' };
	function used(activity) { if (activities.indexOf(activity) < 0) activities.push(activity); }
	function available() { return !work.disabled && !work.hidden && !document.hidden && !session.frozen(); }
	function show(name) {
		screen = name;
		root.querySelectorAll('[data-qs-screen]').forEach(function (el) { el.hidden = el.dataset.qsScreen !== name; });
		last = performance.now(); release();
	}
	function renderPhase() {
		phaseLabel.textContent = phase === 0 ? 'Вдох' : 'Выдох';
		q('[data-qs-instruction]').textContent = phase === 0 ? 'Мягкий вдох, без усилия.' : 'Плавный выдох. Не нужно выдыхать до конца.';
		var t = Math.min(1, elapsed / (phase === 0 ? 4 : 6));
		orb.style.transform = 'scale(' + (phase === 0 ? 0.65 + 0.35 * t : 1 - 0.35 * t) + ')';
	}
	function choose(next) {
		if (!available() || !session.begin()) return;
		mode = next; show('practice');
		q('[data-qs-breathe]').hidden = mode !== 'breathe'; q('[data-qs-hands]').hidden = mode !== 'hands';
		root.querySelectorAll('[data-qs-mode][aria-pressed]').forEach(function (el) { el.setAttribute('aria-pressed', String(el.dataset.qsMode === mode)); });
		used(mode);
		if (mode === 'breathe') { phase = 0; elapsed = 0; renderPhase(); }
	}
	function comparison(state) {
		if (state.before === null || state.after === null) return 'Ты сделала паузу и уделила себе время.';
		var diff = state.before - state.after;
		if (diff > 0) return 'Тяга стала слабее на ' + diff + ' из 10.';
		if (diff < 0) return 'Тяга стала сильнее на ' + (-diff) + ' из 10. Можно выбрать другое занятие или продолжить паузу.';
		return 'Тяга осталась на том же уровне. Можно продолжить или закончить на этом.';
	}
	function drawResult(host, state, duration) {
		host.replaceChildren();
		EXW.supportText(host, 'p', comparison(state));
		if (duration !== undefined) {
			EXW.supportText(host, 'p', 'Было: ' + (state.before === null ? 'без оценки' : state.before + '/10') + ' · Сейчас: ' + (state.after === null ? 'без оценки' : state.after + '/10'));
			EXW.supportText(host, 'p', state.activities.map(function (key) { return labels[key]; }).join(' · ') + ' · ' + Math.floor(duration / 60) + ' мин ' + duration % 60 + ' сек');
			if (state.note) EXW.supportText(host, 'p', state.note, 'qs-note-text');
		}
	}
	function scales() {
		EXW.supportScale(q('[data-qs-before]'), before, function (value) { before = value; });
		EXW.supportScale(q('[data-qs-after]'), after, function (value) { after = value; drawResult(q('[data-qs-result]'), { before: before, after: after }); });
		root.querySelectorAll('.sp-scale-legend').forEach(function (el) { el.firstElementChild.textContent = 'Совсем не тянет'; el.lastElementChild.textContent = 'Очень сильно'; });
	}
	function bubbles() {
		var host = q('[data-qs-pop]'); host.replaceChildren();
		for (var i = 0; i < 10; i++) {
			var button = document.createElement('button'); button.type = 'button'; button.className = 'qs-bubble'; button.setAttribute('aria-label', 'Лопнуть пузырёк ' + (i + 1)); button.setAttribute('aria-pressed', 'false');
			button.addEventListener('click', function (event) {
				if (!available()) return;
				used('bubbles'); var bubble = event.currentTarget; if (bubble.getAttribute('aria-pressed') === 'true') return;
				bubble.setAttribute('aria-pressed', 'true'); bubble.classList.add('is-popped'); EXW.vibrate(10);
				if (!host.querySelector('[aria-pressed="false"]')) session.defer(0.4, bubbles);
			}); host.appendChild(button);
		}
	}
	function release() { q('[data-qs-squeeze]').classList.remove('is-down'); }
	function reset() {
		before = null; after = null; activities = []; mode = 'breathe'; phase = 0; elapsed = 0; saving = false; saved = false;
		q('[data-qs-note]').value = ''; q('[data-qs-note]').disabled = false; q('[data-qs-result]').replaceChildren(); q('[data-qs-save]').hidden = false; q('[data-qs-back]').hidden = false; q('[data-sp-again]').hidden = true;
		show('start'); scales(); bubbles(); renderPhase();
	}
	session = EXW.supportSession(root, function (data) {
		var state = data.state;
		return 'Тяга: ' + (state.before === null ? '—' : state.before) + ' → ' + (state.after === null ? '—' : state.after) + ' · ' + Math.floor(data.duration / 60) + ' мин';
	}, function (host, data) { drawResult(host, data.state, data.duration); }, reset);
	root.querySelectorAll('[data-qs-mode]').forEach(function (el) { el.addEventListener('click', function () { choose(el.dataset.qsMode); }); });
	q('[data-qs-end]').addEventListener('click', function () {
		if (!available()) return;
		show('result'); drawResult(q('[data-qs-result]'), { before: before, after: after });
	});
	q('[data-qs-back]').addEventListener('click', function () { if (available()) choose(mode); });
	q('[data-qs-save]').addEventListener('click', function () {
		if (work.disabled || saving || saved) return;
		saving = true; release();
		q('[data-qs-note]').disabled = true; q('[data-qs-back]').hidden = true;
		q('[data-qs-after]').querySelectorAll('button').forEach(function (button) { button.disabled = true; });
		session.finish({ before: before, after: after, activities: activities.slice(), note: q('[data-qs-note]').value.trim() }).then(function () {
			saved = true; q('[data-qs-save]').hidden = true; q('[data-qs-back]').hidden = true; q('[data-sp-again]').hidden = false;
		}).catch(function () {}).finally(function () { saving = false; });
	});
	var squeeze = q('[data-qs-squeeze]');
	function press() { if (!available()) return; used('squeeze'); squeeze.classList.add('is-down'); EXW.vibrate(8); }
	squeeze.addEventListener('pointerdown', function (event) { press(); if (available()) squeeze.setPointerCapture(event.pointerId); });
	['pointerup', 'pointercancel', 'lostpointercapture', 'blur'].forEach(function (name) { squeeze.addEventListener(name, release); });
	squeeze.addEventListener('keydown', function (event) { if (event.key === ' ' || event.key === 'Enter') { event.preventDefault(); if (!event.repeat) press(); } });
	squeeze.addEventListener('keyup', function (event) { if (event.key === ' ' || event.key === 'Enter') release(); });
	document.addEventListener('visibilitychange', release); window.addEventListener('pagehide', release);
	root.addEventListener('exw:history-open', release);
	function tick(now) {
		var dt = Math.max(0, Math.min(0.1, (now - last) / 1000)); last = now;
		if (screen === 'practice' && mode === 'breathe' && available()) {
			elapsed += dt;
			if (elapsed >= (phase === 0 ? 4 : 6)) { elapsed = 0; phase = 1 - phase; }
			renderPhase();
		}
		requestAnimationFrame(tick);
	}
	reset(); requestAnimationFrame(tick);
});
