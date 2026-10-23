EXW.init('grounding', function (root) {
	'use strict';
	var senses = [
		{ n: 5, t: 'Посмотри вокруг', d: 'Найди пять вещей, которые видишь. Заметь цвет, форму и место каждой.' },
		{ n: 4, t: 'Почувствуй касания', d: 'Четыре ощущения: ткань одежды, поверхность стола, опора под ногами, воздух на коже.' },
		{ n: 3, t: 'Прислушайся', d: 'Три звука, близких или далёких. Шум за окном, гул техники, своё дыхание.' },
		{ n: 2, t: 'Заметь запахи', d: 'Найди два запаха. Если не чувствуешь — вспомни знакомые или перейди дальше.' },
		{ n: 1, t: 'Заметь вкус', d: 'Что чувствуешь во рту? Можно сделать глоток воды или чая.' }
	];
	var steps = [
		{ s: 20, t: 'Почувствуй стопы', d: 'Прижми стопы к полу. Заметь давление и место контакта.' },
		{ s: 20, t: 'Согрей ладони', d: 'Потри ладони друг о друга. Почувствуй тепло; если удобно, приложи их к щекам.' },
		{ s: 25, t: 'Почувствуй опору', d: 'Заметь, как тело опирается на стул, кровать или пол. Позволь опоре держать тебя.' },
		{ s: 20, t: 'Назови, где ты', d: 'Скажи про себя, где находишься, какой сегодня день и какое время суток.' },
		{ s: 25, t: 'Найди три предмета', d: 'Найди глазами три предмета одного цвета — любого, который есть рядом. Задержи взгляд на каждом.' },
		{ s: 20, t: 'Спокойный выдох', d: 'Сделай два спокойных вдоха и выдоха в своём темпе, без усилия.' }
	];
	var q = function (s) { return root.querySelector(s); };
	var start = q('[data-gr-start]'), run = q('[data-gr-run]'), tap = q('[data-gr-tap]'), mark = q('[data-gr-mark]');
	var mode = 'senses', index = 0, found = 0, phase = 0, active = false, paused = false, lock = false, last = null, duration = 0, started = 0, transition = null;
	var session = EXW.sensorySession(root, 'grounding', function (data) { return data.mode === 'return' ? 'Вернуться в тело' : '5–4–3–2–1'; });
	function draw() {
		if (mode !== 'return' || !active) return;
		q('[data-gr-time]').textContent = 'Следующий шаг через ' + Math.max(1, Math.ceil(steps[index].s - phase)) + ' сек';
		q('[data-gr-progress] i').style.width = Math.min(100, phase / steps[index].s * 100) + '%';
	}
	function show() {
		clearTimeout(transition); lock = false; found = 0; phase = 0;
		var item = mode === 'senses' ? senses[index] : steps[index];
		q('.gr-title').textContent = item.t; q('.gr-hint').textContent = item.d;
		q('.gr-title').focus({ preventScroll: true });
		q('.gr-dots').innerHTML = new Array((mode === 'senses' ? item.n : steps.length) + 1).join('<i></i>');
		if (mode === 'return') Array.prototype.forEach.call(q('.gr-dots').children, function (dot, i) { dot.classList.toggle('is-on', i < index); });
		tap.style.setProperty('--gr-scale', String(1 - index * .13));
		q('.gr-num').textContent = mode === 'senses' ? item.n : '';
		mark.disabled = tap.disabled = false; draw();
	}
	function finish() {
		if (!active) return;
		active = false; clearTimeout(transition); run.hidden = true;
		session.finish(mode, started, duration);
	}
	function next() { if (!active) return; if (++index >= (mode === 'senses' ? senses.length : steps.length)) finish(); else show(); }
	function markFound() {
		if (!active || mode !== 'senses' || lock || paused) return;
		q('.gr-dots').children[found].classList.add('is-on'); found++;
		q('.gr-num').textContent = senses[index].n - found;
		tap.setAttribute('aria-label', 'Отметить находку. Осталось: ' + (senses[index].n - found));
		EXW.vibrate(15);
		if (found === senses[index].n) { lock = true; mark.disabled = tap.disabled = true; transition = setTimeout(function () { if (!document.hidden) next(); }, 700); }
	}
	function tick(now) {
		var elapsed = last === null ? 0 : Math.max(0, Math.min(1, (now - last) / 1000)); last = now;
		if (active && !paused && !document.hidden) {
			duration += elapsed;
			if (mode === 'return') { phase += elapsed; if (phase >= steps[index].s) next(); draw(); }
		}
		requestAnimationFrame(tick);
	}
	root.querySelectorAll('[data-gr-mode]').forEach(function (button) {
		button.addEventListener('click', function () {
			session.reset(); mode = button.dataset.grMode; index = 0; duration = 0; paused = false; active = true; started = Math.floor(Date.now() / 1000); last = performance.now();
			start.hidden = true; run.hidden = false; tap.hidden = mark.hidden = mode !== 'senses';
			q('[data-gr-return]').hidden = q('[data-gr-time]').hidden = q('[data-gr-progress]').hidden = q('[data-gr-pause]').hidden = mode !== 'return';
			q('[data-gr-pause]').textContent = 'Пауза'; q('[data-gr-skip]').textContent = mode === 'senses' ? 'Не нахожу — дальше' : 'Пропустить шаг';
			root.classList.remove('is-paused'); show();
		});
	});
	mark.addEventListener('click', markFound); tap.addEventListener('click', markFound);
	q('[data-gr-skip]').addEventListener('click', next); q('[data-gr-end]').addEventListener('click', finish);
	q('[data-gr-pause]').addEventListener('click', function () { paused = !paused; root.classList.toggle('is-paused', paused); q('[data-gr-pause]').textContent = paused ? 'Продолжить' : 'Пауза'; last = performance.now(); });
	q('[data-sensory-again]').addEventListener('click', function () { session.reset(); active = false; run.hidden = true; start.hidden = false; });
	document.addEventListener('visibilitychange', function () {
		last = performance.now();
		if (document.hidden && active) { paused = true; root.classList.add('is-paused'); if (mode === 'return') q('[data-gr-pause]').textContent = 'Продолжить'; }
		if (!document.hidden && active && mode === 'senses') { paused = false; root.classList.remove('is-paused'); if (lock) next(); }
	});
	window.addEventListener('pagehide', function () { clearTimeout(transition); if (active) { paused = true; root.classList.add('is-paused'); q('[data-gr-pause]').textContent = 'Продолжить'; } });
	window.addEventListener('pageshow', function () { last = performance.now(); if (active && mode === 'senses') { paused = false; if (lock) next(); } });
	requestAnimationFrame(tick);
});

