EXW.init('anchors', function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var steps = JSON.parse(q('[data-an-steps]').textContent);
	var start = q('[data-an-start]'), run = q('[data-an-run]'), pause = q('[data-an-pause]');
	var active = false, paused = false, index = 0, phase = 0, duration = 0, started = 0, last = null;
	var session = EXW.sensorySession(root, 'anchors', function () { return 'Сенсорные якоря'; });
	function draw() {
		q('[data-an-time]').textContent = paused ? 'Практика на паузе' : 'Следующий шаг через ' + Math.max(1, Math.ceil(steps[index].seconds - phase)) + ' сек';
		q('[data-an-progress] i').style.width = Math.min(100, phase / steps[index].seconds * 100) + '%';
	}
	function show() {
		phase = 0;
		q('[data-an-title]').textContent = steps[index].title;
		q('[data-an-hint]').textContent = steps[index].hint;
		q('[data-an-position]').textContent = 'Шаг ' + (index + 1) + ' из ' + steps.length;
		q('[data-an-stone]').dataset.step = String(index);
		q('[data-an-title]').focus({ preventScroll: true });
		draw();
	}
	function setPaused(value) {
		paused = value; last = performance.now();
		root.classList.toggle('is-paused', paused);
		pause.textContent = paused ? 'Продолжить' : 'Пауза';
		if (active) draw();
	}
	function finish() {
		if (!active) return;
		active = false; run.hidden = true;
		session.finish('sequence', started, duration);
	}
	function next() {
		if (!active) return;
		if (++index >= steps.length) finish(); else show();
	}
	function tick(now) {
		var elapsed = last === null ? 0 : Math.max(0, Math.min(1, (now - last) / 1000)); last = now;
		if (active && !paused && !document.hidden) {
			duration += elapsed; phase += elapsed;
			if (phase >= steps[index].seconds) next();
			if (active) draw();
		}
		requestAnimationFrame(tick);
	}
	q('[data-an-begin]').addEventListener('click', function () {
		session.reset(); index = 0; duration = 0; active = true;
		started = Math.floor(Date.now() / 1000);
		start.hidden = true; run.hidden = false; setPaused(false); show();
	});
	pause.addEventListener('click', function () { if (active) setPaused(!paused); });
	q('[data-an-skip]').addEventListener('click', next);
	q('[data-an-end]').addEventListener('click', finish);
	q('[data-sensory-again]').addEventListener('click', function () {
		active = false; session.reset(); run.hidden = true; start.hidden = false; root.classList.remove('is-paused');
	});
	document.addEventListener('visibilitychange', function () {
		last = performance.now();
		if (document.hidden && active) setPaused(true);
	});
	window.addEventListener('pagehide', function () { if (active) setPaused(true); });
	window.addEventListener('pageshow', function () { last = performance.now(); });
	requestAnimationFrame(tick);
});
