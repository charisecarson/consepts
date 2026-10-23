(function () {
	'use strict';
	var EXW = window.EXW = window.EXW || {};

	EXW.links = window.EXW_LINKS || {};
	EXW.reduced = false;

	EXW.init = function (slug, fn) {
		var run = function () {
			document.querySelectorAll('[data-exw="' + slug + '"]').forEach(function (el) {
				if (el.dataset.ready) return;
				el.dataset.ready = '1';
				fn(el);
			});
		};
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
		else run();
	};

	EXW.vibrate = function (p) {
		try { if (navigator.vibrate) navigator.vibrate(p); } catch (e) {}
	};

	EXW.esc = function (s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};

	EXW.screens = function (root) {
		var list = Array.prototype.slice.call(root.querySelectorAll('.exw-screen'));
		return {
			show: function (name) {
				list.forEach(function (s) { s.classList.toggle('is-active', s.dataset.screen === name); });
				if ((name === 'done' || name === 'result') && window.EXW_REWARD) EXW.reward(list.filter(function (s) { return s.dataset.screen === name; })[0]);
				var r = root.getBoundingClientRect();
				if (r.top < 0) root.scrollIntoView({ behavior: EXW.reduced ? 'auto' : 'smooth', block: 'start' });
			}
		};
	};

	/* Картинка практики как тихая награда на финальном экране */
	EXW.reward = function (screen) {
		if (!screen || screen.querySelector('.exw-reward')) return;
		var f = document.createElement('figure');
		f.className = 'exw-reward';
		f.innerHTML = '<img src="' + EXW.esc(window.EXW_REWARD) + '" alt="" decoding="async">';
		screen.appendChild(f);
	};

	var audioCtx = null;
	EXW.chime = function (notes) {
		try {
			audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
			var t = audioCtx.currentTime;
			(notes || [523.25, 659.25, 783.99]).forEach(function (f, i) {
				var o = audioCtx.createOscillator(), g = audioCtx.createGain();
				o.type = 'sine'; o.frequency.value = f;
				g.gain.setValueAtTime(0.0001, t + i * 0.18);
				g.gain.exponentialRampToValueAtTime(0.18, t + i * 0.18 + 0.02);
				g.gain.exponentialRampToValueAtTime(0.0001, t + i * 0.18 + 1.2);
				o.connect(g); g.connect(audioCtx.destination);
				o.start(t + i * 0.18); o.stop(t + i * 0.18 + 1.3);
			});
		} catch (e) {}
	};

	/* Ссылка на другой виджет, если такая запись есть */
	EXW.linkTo = function (slug, text) {
		var url = EXW.links[slug];
		return url ? '<a href="' + EXW.esc(url) + '">' + EXW.esc(text || 'Открыть') + ' →</a>' : '';
	};

	/* ===== Фоновый звук (шум / дождь) ===== */
	EXW.ambient = (function () {
		var ctx, src, gain, nodes = [], current = null;
		function ensure() { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); }
		function noiseBuffer() {
			var len = 2 * ctx.sampleRate;
			var buf = ctx.createBuffer(1, len, ctx.sampleRate);
			var d = buf.getChannelData(0);
			var last = 0;
			for (var i = 0; i < len; i++) {
				var white = Math.random() * 2 - 1;
				last = (last + 0.04 * white) / 1.04; // чуть порозовее белого шума
				d[i] = last * 3.2;
			}
			return buf;
		}
		function teardown(fade) {
			if (!gain) { current = null; return; }
			var g = gain, list = nodes, s = src;
			if (fade && ctx) {
				var now = ctx.currentTime;
				g.gain.cancelScheduledValues(now);
				g.gain.setValueAtTime(g.gain.value, now);
				g.gain.linearRampToValueAtTime(0.0001, now + 0.6);
				setTimeout(cleanup, 650);
			} else cleanup();
			function cleanup() {
				try { s.stop(); } catch (e) {}
				list.forEach(function (n) { try { n.stop && n.stop(); } catch (e) {} try { n.disconnect(); } catch (e) {} });
				try { g.disconnect(); } catch (e) {}
			}
			gain = null; src = null; nodes = []; current = null;
		}
		function play(kind) {
			ensure();
			teardown(false);
			src = ctx.createBufferSource();
			src.buffer = noiseBuffer();
			src.loop = true;
			gain = ctx.createGain();
			gain.gain.value = 0.0001;
			var chain = src;
			if (kind === 'rain') {
				var band = ctx.createBiquadFilter(); band.type = 'bandpass'; band.frequency.value = 1500; band.Q.value = 0.5;
				var low = ctx.createBiquadFilter(); low.type = 'lowpass'; low.frequency.value = 3800;
				chain.connect(band); band.connect(low); chain = low;
				var lfo = ctx.createOscillator(); lfo.frequency.value = 0.13;
				var lfoGain = ctx.createGain(); lfoGain.gain.value = 0.045;
				lfo.connect(lfoGain); lfoGain.connect(gain.gain); lfo.start();
				nodes = [band, low, lfo, lfoGain];
			} else {
				var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 1600;
				chain.connect(lp); chain = lp;
				nodes = [lp];
			}
			chain.connect(gain);
			gain.connect(ctx.destination);
			src.start();
			gain.gain.linearRampToValueAtTime(kind === 'rain' ? 0.3 : 0.16, ctx.currentTime + 1.4);
			current = kind;
		}
		return {
			toggle: function (kind) {
				if (current === kind) { teardown(true); return null; }
				play(kind);
				return kind;
			},
			stop: function () { teardown(true); },
			current: function () { return current; }
		};
	})();

	EXW.ambientHtml = function () {
		return '<div class="exw-ambient" role="group" aria-label="Фоновый звук">' +
			'<span class="exw-ambient__label">Фон:</span>' +
			'<button type="button" class="exw-ambient__btn" data-ambient="white"><i></i>Шум</button>' +
			'<button type="button" class="exw-ambient__btn" data-ambient="rain"><i></i>Дождь</button>' +
			'</div>';
	};
	EXW.bindAmbient = function (root) {
		root.querySelectorAll('[data-ambient]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var res = EXW.ambient.toggle(btn.dataset.ambient);
				root.querySelectorAll('[data-ambient]').forEach(function (b) {
					b.classList.toggle('is-on', b.dataset.ambient === res);
				});
			});
		});
	};
	window.addEventListener('pagehide', function () { EXW.ambient.stop(); });
	document.addEventListener('visibilitychange', function () {
		if (document.hidden) EXW.ambient.stop();
	});

	/* ===== Компонент "до/после" (шкала веры/интенсивности) ===== */
	EXW.compareHtml = function (labelBefore, labelAfter) {
		return '<div class="exw-compare" hidden>' +
			'<div class="exw-compare__bar"><span>' + EXW.esc(labelBefore) + '</span><i class="is-before" data-bar="before"></i><b data-val="before"></b></div>' +
			'<div class="exw-compare__bar"><span>' + EXW.esc(labelAfter) + '</span><i data-bar="after"></i><b data-val="after"></b></div>' +
			'<p class="exw-compare__text"></p></div>';
	};
	EXW.renderCompare = function (box, before, after, text, opts) {
		opts = opts || {};
		var max = opts.max || 100, unit = opts.unit === undefined ? '%' : opts.unit;
		box.hidden = false;
		box.querySelector('[data-val="before"]').textContent = before + unit;
		box.querySelector('[data-val="after"]').textContent = after + unit;
		var bi = box.querySelector('[data-bar="before"]'), ai = box.querySelector('[data-bar="after"]');
		bi.style.width = ai.style.width = '0';
		requestAnimationFrame(function () {
			requestAnimationFrame(function () { bi.style.width = (before / max * 100) + '%'; ai.style.width = (after / max * 100) + '%'; });
		});
		box.querySelector('.exw-compare__text').textContent = text;
	};
})();
