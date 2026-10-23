EXW.init('glitter-jar', function (root) {
	'use strict';
	var q = function (s) { return root.querySelector(s); };
	var work = q('[data-sp-work]'), canvas = q('.gj-canvas'), ctx = canvas.getContext('2d');
	if (!ctx) return;
	var box = q('.gj-stage'), phrase = q('.gj-phrase'), motionBtn = q('[data-act="motion"]');
	var W = 0, H = 0, dpr = 1, shakes = 0, lastShake = -1000, previous = null, dragId = null;
	var motionEnabled = false, requesting = false, calm = 0, state = '', session, last = performance.now();
	var colors = getComputedStyle(root), ink = colors.getPropertyValue('--exw-4').trim() || '#26364b';
	var blue = colors.getPropertyValue('--exw-3').trim() || '#47669d';
	var bubbles = [];
	var fullscreen = q('[data-gj-fullscreen]'), expand = q('[data-gj-expand]'), slot = q('[data-gj-slot]');
	var savedOverflow = null;
	function restoreScreen() {
		slot.appendChild(box); clearDrag(); last = performance.now(); fit();
		if (savedOverflow !== null) { document.documentElement.style.overflow = savedOverflow; savedOverflow = null; }
		expand.setAttribute('aria-expanded', 'false');
	}
	function closeScreen() { if (fullscreen.open) fullscreen.close(); restoreScreen(); }
	expand.setAttribute('aria-expanded', 'false');
	expand.addEventListener('click', function () {
		if (!available() || fullscreen.open) return;
		clearDrag();
		q('[data-gj-fullscreen-stage]').appendChild(box);
		try { fullscreen.showModal(); } catch (error) { restoreScreen(); return; }
		savedOverflow = document.documentElement.style.overflow; document.documentElement.style.overflow = 'hidden';
		expand.setAttribute('aria-expanded', 'true'); last = performance.now(); fit();
	});
	q('[data-gj-collapse]').addEventListener('click', closeScreen);
	q('[data-gj-fullscreen-shake]').addEventListener('click', function () { shake(1.4); });
	fullscreen.addEventListener('close', restoreScreen);
	root.addEventListener('exw:history-open', closeScreen);
	root.addEventListener('exw:history-auth', function () { if (!available()) closeScreen(); });
	function resetBubbles() {
		bubbles = Array.from({ length: 120 }, function () { return { x: Math.random() * .9 + .05, y: Math.random() * .85 + .05, vx: (Math.random() - .5) * 1.4, vy: (Math.random() - .7) * 1.4, r: 2 + Math.random() * Math.random() * 11, fill: Math.random() < .22 }; });
	}
	function fit() {
		var r = box.getBoundingClientRect(); W = r.width; H = r.height;
		dpr = Math.min(2, window.devicePixelRatio || 1);
		canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr); draw();
	}
	function draw() {
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0); ctx.clearRect(0, 0, W, H);
		bubbles.forEach(function (b) {
			ctx.beginPath(); ctx.arc(b.x * W, b.y * H, b.r, 0, Math.PI * 2);
			if (b.fill) { ctx.fillStyle = blue; ctx.globalAlpha = .85; ctx.fill(); }
			else { ctx.strokeStyle = ink; ctx.globalAlpha = .7; ctx.lineWidth = 1.3; ctx.stroke(); }
		}); ctx.globalAlpha = 1;
	}
	function available() { return session && !document.hidden && !work.hidden && !work.disabled && !session.frozen(); }
	function shake(power) {
		if (!available() || !session.begin()) return;
		var now = performance.now(); if (now - lastShake < 600 || shakes >= 10000) return;
		lastShake = now; shakes++; calm = 0;
		bubbles.forEach(function (b) { b.vx += (Math.random() - .5) * power; b.vy += (Math.random() - .7) * power; });
		EXW.vibrate(20);
	}
	function stopSound() {
		EXW.ambient.stop(); root.querySelectorAll('[data-ambient]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
	}
	function clearDrag() { previous = null; dragId = null; }
	function restart() {
		closeScreen(); stopSound(); clearDrag(); shakes = 0; lastShake = -1000; calm = 0; state = ''; last = performance.now();
		q('[data-gj-note]').value = ''; q('[data-sp-again]').hidden = true;
		resetBubbles(); draw(); phrase.textContent = 'Кружатся…';
	}
	function describe(data) { return 'Встряхиваний: ' + data.state.shakes; }
	function past(body, data) {
		stopSound(); clearDrag();
		EXW.supportText(body, 'p', 'Время наблюдения: ' + Math.floor(data.duration / 60) + ' мин ' + data.duration % 60 + ' сек');
		EXW.supportText(body, 'p', describe(data));
		if (data.state.note) EXW.supportText(body, 'p', data.state.note);
	}
	session = EXW.supportSession(root, describe, past, restart);
	restart(); fit();
	q('[data-act="shake"]').addEventListener('click', function () { shake(1.4); });
	canvas.addEventListener('pointerdown', function (e) {
		if (!available() || !session.begin()) return;
		dragId = e.pointerId; previous = null; canvas.setPointerCapture(e.pointerId);
	});
	canvas.addEventListener('pointermove', function (e) {
		if (e.pointerId !== dragId || !available() || !W || !H) return;
		var r = canvas.getBoundingClientRect(), x = (e.clientX - r.left) / W, y = (e.clientY - r.top) / H;
		if (previous) {
			var dx = Math.max(-.2, Math.min(.2, x - previous[0])), dy = Math.max(-.2, Math.min(.2, y - previous[1]));
			bubbles.forEach(function (b) { if (Math.hypot(b.x - x, b.y - y) < .25) { b.vx += dx * 6; b.vy += dy * 6; } });
		} previous = [x, y];
	});
	['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (name) { canvas.addEventListener(name, clearDrag); });
	function onMotion(e) {
		if (!motionEnabled || !available()) return;
		var a = e.acceleration || e.accelerationIncludingGravity; if (!a) return;
		var magnitude = Math.hypot(a.x || 0, a.y || 0, a.z || 0);
		if (magnitude > 17) shake(Math.min(2, (magnitude - 15) / 8));
	}
	function enableMotion() { motionEnabled = true; motionBtn.hidden = true; window.addEventListener('devicemotion', onMotion); }
	if (window.DeviceMotionEvent) {
		if (typeof window.DeviceMotionEvent.requestPermission === 'function') {
			motionBtn.hidden = false;
			motionBtn.addEventListener('click', function () {
				if (!available() || requesting) return;
				requesting = true;
				window.DeviceMotionEvent.requestPermission().then(function (permission) {
					if (permission === 'granted') enableMotion();
					else motionBtn.textContent = 'Разрешить встряхивание';
				}).catch(function () { motionBtn.textContent = 'Повторить разрешение'; }).finally(function () { requesting = false; });
			});
		} else enableMotion();
	}
	root.querySelectorAll('[data-ambient]').forEach(function (button) {
		button.addEventListener('click', function () {
			if (!available()) return;
			var selected = EXW.ambient.toggle(button.dataset.ambient);
			root.querySelectorAll('[data-ambient]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.ambient === selected)); });
		});
	});
	q('[data-gj-finish]').addEventListener('click', function () {
		if (!available() || !session.begin()) return;
		stopSound(); clearDrag();
		session.finish({ shakes: shakes, note: q('[data-gj-note]').value.trim() }).then(function () { q('[data-sp-again]').hidden = false; }).catch(function () {});
	});
	document.addEventListener('visibilitychange', function () { last = performance.now(); clearDrag(); if (document.hidden) stopSound(); });
	window.addEventListener('pagehide', function () { closeScreen(); clearDrag(); stopSound(); });
	root.addEventListener('exw:history-auth', function () { if (!available()) { clearDrag(); stopSound(); } });
	if (window.ResizeObserver) { new window.ResizeObserver(fit).observe(box); } else window.addEventListener('resize', fit);
	function tick(now) {
		var dt = Math.max(0, Math.min(.05, (now - last) / 1000)); last = now;
		if (available() && W && H && session.begin()) {
			var energy = 0;
			bubbles.forEach(function (b) {
				b.vy += .05 * dt * b.r / 6; b.vx *= Math.pow(.55, dt); b.vy *= Math.pow(.62, dt);
				b.x += b.vx * dt; b.y += b.vy * dt;
				var marginX = Math.max(.04, b.r / W), bottom = .96 - b.r / H;
				if (b.x < marginX) { b.x = marginX; b.vx *= -.5; } if (b.x > 1 - marginX) { b.x = 1 - marginX; b.vx *= -.5; }
				if (b.y < .04) { b.y = .04; b.vy *= -.4; } if (b.y > bottom) { b.y = bottom; b.vy = 0; b.vx *= .8; }
				energy += Math.abs(b.vx) + Math.abs(b.vy);
			});
			var next = energy > 4.5 ? 'Кружатся…' : energy > .9 ? 'Оседают…' : 'Улеглось';
			calm = next === 'Улеглось' ? calm + dt : 0;
			if (next !== state && (next !== 'Улеглось' || calm > 1.5)) { state = next; phrase.textContent = next; }
			draw();
		} requestAnimationFrame(tick);
	}
	requestAnimationFrame(tick);
});

