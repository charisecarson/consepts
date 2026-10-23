EXW.init('cocoon', function (root) {
	'use strict';
	var q = function (s) { return root.querySelector(s); };
	var box = q('.cc-box'), player = q('[data-cc-player]'), play = q('[data-cc-play]');
	var kind = 'pink', minutes = 20, volume = .5, running = false, started = 0, elapsed = 0, last = null, context = null, source = null, gain = null, filters = [], starting = false, generation = 0;
	var labels = { white: 'Белый шум', pink: 'Розовый шум', brown: 'Коричневый шум', rain: 'Дождь' };
	var session = EXW.sensorySession(root, 'cocoon', function (data) { return 'Тихий кокон · ' + (labels[data.mode] || 'Шум'); });
	function stopSound() {
		if (source) { try { source.stop(); source.disconnect(); } catch (e) {} }
		filters.forEach(function (node) { node.disconnect(); });
		if (gain) gain.disconnect();
		source = gain = null; filters = [];
	}
	function sound() {
		stopSound();
		var buffer = context.createBuffer(1, context.sampleRate * 4, context.sampleRate), data = buffer.getChannelData(0);
		var b0 = 0, b1 = 0, b2 = 0, brown = 0;
		for (var i = 0; i < data.length; i++) {
			var white = Math.random() * 2 - 1;
			if (kind === 'white') data[i] = white * .35;
			else if (kind === 'brown') { brown = (brown + .02 * white) / 1.02; data[i] = brown * 3.2; }
			else { b0 = .99765 * b0 + white * .099; b1 = .963 * b1 + white * .2965; b2 = .57 * b2 + white * 1.0527; data[i] = (b0 + b1 + b2 + white * .1848) * .11; }
		}
		source = context.createBufferSource(); source.buffer = buffer; source.loop = true;
		var output = source;
		if (kind === 'rain') {
			var hp = context.createBiquadFilter(), lp = context.createBiquadFilter();
			hp.type = 'highpass'; hp.frequency.value = 700; lp.type = 'lowpass'; lp.frequency.value = 7000;
			source.connect(hp); hp.connect(lp); output = lp; filters = [hp, lp];
		}
		gain = context.createGain(); gain.gain.value = 0;
		output.connect(gain); gain.connect(context.destination);
		source.start();
		gain.gain.linearRampToValueAtTime(volume * fade(), context.currentTime + 1.4);
	}
	function fade() { return Math.max(0, Math.min(1, (minutes * 60 - elapsed) / 60)); }
	function display() {
		var left = Math.max(0, Math.ceil(minutes * 60 - elapsed));
		q('[data-cc-left]').textContent = (running ? 'Затихнет через ' : '') + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
		box.style.setProperty('--cc-amplitude', String(Math.max(.15, fade())));
	}
	function pause() {
		generation++; starting = false; running = false; stopSound();
		box.classList.remove('is-playing'); play.textContent = elapsed ? 'Продолжить' : 'Включить'; display();
	}
	function finish() {
		pause(); player.hidden = true;
		if (started && elapsed > 0) session.finish(kind, started, elapsed);
		else { q('[data-cc-prepare]').hidden = false; session.reset(); }
	}
	async function begin() {
		if (starting || document.hidden) return;
		starting = true; var version = ++generation;
		try {
			var Constructor = window.AudioContext || window.webkitAudioContext;
			if (!Constructor) throw new Error('audio');
			context = context || new Constructor();
			await context.resume();
			if (version !== generation || document.hidden) return;
			sound();
			started = started || Math.floor(Date.now() / 1000); last = performance.now(); running = true;
			box.classList.add('is-playing'); play.textContent = 'Пауза'; q('[data-cc-status]').textContent = ''; display();
		} catch (error) { if (version === generation) { pause(); q('[data-cc-status]').textContent = 'Звук недоступен. Попробуй включить снова в браузере.'; } }
		finally { if (version === generation) starting = false; }
	}
	function tick(now) {
		var delta = last === null ? 0 : Math.max(0, Math.min(1, (now - last) / 1000)); last = now;
		if (running && !document.hidden) {
			elapsed += delta;
			if (elapsed >= minutes * 60) { elapsed = minutes * 60; finish(); }
			else { if (gain) gain.gain.setTargetAtTime(volume * fade(), context.currentTime, .3); display(); }
		}
		requestAnimationFrame(tick);
	}
	q('[data-cc-ready]').addEventListener('click', function () { q('[data-cc-prepare]').hidden = true; player.hidden = false; display(); });
	play.addEventListener('click', function () { if (running || starting) pause(); else begin(); });
	q('[data-cc-end]').addEventListener('click', finish);
	root.querySelectorAll('[data-cc-noise]').forEach(function (button) {
		button.addEventListener('click', function () {
			if (button.dataset.ccNoise === kind) return;
			pause(); kind = button.dataset.ccNoise; elapsed = 0; started = 0;
			root.querySelectorAll('[data-cc-noise]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
			q('[data-cc-status]').textContent = 'Выбран новый звук. Нажми «Включить».'; play.textContent = 'Включить'; display();
		});
	});
	root.querySelectorAll('[data-cc-minutes]').forEach(function (button) {
		button.addEventListener('click', function () {
			minutes = Number(button.dataset.ccMinutes);
			root.querySelectorAll('[data-cc-minutes]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
			if (elapsed >= minutes * 60 && started) finish(); else display();
		});
	});
	q('[data-cc-volume]').addEventListener('input', function (event) { volume = Number(event.target.value) / 100; if (gain) gain.gain.setTargetAtTime(volume * fade(), context.currentTime, .2); });
	q('[data-sensory-again]').addEventListener('click', function () { pause(); session.reset(); started = 0; elapsed = 0; player.hidden = true; q('[data-cc-prepare]').hidden = false; play.textContent = 'Включить'; display(); });
	document.addEventListener('visibilitychange', function () { last = performance.now(); if (document.hidden) pause(); });
	window.addEventListener('pagehide', pause);
	window.addEventListener('pageshow', function () { last = performance.now(); });
	requestAnimationFrame(tick);
});
