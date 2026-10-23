EXW.init('focus-plant', function (root) {
	'use strict';
	var S = EXW.screens(root);
	var plant = root.querySelector('.fp-plant');
	var stem = root.querySelector('.fp-stem');
	var parts = root.querySelectorAll('[data-at]');
	var petalsBox = root.querySelector('.fp-petals');
	var taskIn = root.querySelector('.fp-task');
	var timeEl = root.querySelector('.fp-time');
	var msgEl = root.querySelector('.fp-msg');
	var pauseBtn = root.querySelector('[data-act="pause"]');
	var origTitle = document.title;
	var LEN = stem.getTotalLength();
	var MSGS = [
		[0, 'Растение посажено. Начинай с самого простого.'],
		[0.25, 'Хорошо идёт. Одно дело за раз.'],
		[0.5, 'Половина. Можно глотнуть воды.'],
		[0.75, 'Появляется бутон. Ещё немного.'],
		[0.9, 'Почти всё!']
	];

	var minutes = 15, total = 0, endAt = 0, remain = 0, timer = null;
	var mode = 'work', paused = false, task = '', wilted = false, hiddenAt = 0, wakeLock = null;
	var opt = function (n) { var i = root.querySelector('[data-opt="' + n + '"]'); return i && i.checked; };

	stem.style.strokeDasharray = LEN;
	if (!('wakeLock' in navigator)) root.querySelector('[data-wake]').hidden = true;

	function grow(p) {
		stem.style.strokeDashoffset = LEN * (1 - (0.12 + 0.88 * Math.max(0, Math.min(1, p))));
		parts.forEach(function (g) { g.classList.toggle('is-on', p >= +g.dataset.at); });
	}
	grow(0);

	function fmt(ms) {
		var s = Math.max(0, Math.ceil(ms / 1000));
		return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
	}

	function lockScreen() {
		if (!opt('wake') || !('wakeLock' in navigator) || wakeLock) return;
		navigator.wakeLock.request('screen').then(function (l) {
			wakeLock = l;
			l.addEventListener('release', function () { wakeLock = null; });
		}).catch(function () {});
	}
	function unlockScreen() { if (wakeLock) { wakeLock.release(); wakeLock = null; } }

	function tick() {
		var left = paused ? remain : endAt - Date.now();
		timeEl.textContent = fmt(left);
		document.title = fmt(left) + ' · ' + (mode === 'break' ? 'Перерыв' : (task || 'Фокус'));
		if (mode === 'work') {
			var p = 1 - left / total;
			grow(p);
			if (!wilted) {
				var m = MSGS.filter(function (x) { return p >= x[0]; }).pop();
				if (msgEl.dataset.m !== m[1]) { msgEl.textContent = m[1]; msgEl.dataset.m = m[1]; }
			}
		}
		if (left <= 0) complete(true);
	}

	function start(min, m) {
		mode = m; total = min * 60000; remain = total; endAt = Date.now() + total;
		paused = false; wilted = false;
		plant.classList.remove('is-wilted', 'is-paused');
		if (m === 'work') plant.classList.remove('is-bloom');
		plant.classList.add('is-grow');
		pauseBtn.textContent = 'Пауза';
		msgEl.textContent = ''; msgEl.dataset.m = '';
		root.querySelector('.fp-now').textContent = m === 'break' ? 'Перерыв. Встань, потянись, посмотри вдаль.' : (task || 'Фокус');
		root.querySelector('[data-act="finish"]').textContent = m === 'break' ? 'Хватит отдыха' : 'Завершить';
		if (m === 'work') grow(0);
		S.show('run');
		lockScreen();
		clearInterval(timer);
		timer = setInterval(tick, 250);
		tick();
	}

	function togglePause() {
		if (paused) {
			endAt = Date.now() + remain; paused = false;
			pauseBtn.textContent = 'Пауза';
			plant.classList.remove('is-paused');
			lockScreen();
		} else {
			remain = endAt - Date.now(); paused = true;
			pauseBtn.textContent = 'Продолжить';
			plant.classList.add('is-paused');
			msgEl.textContent = 'Пауза. Растение подождёт.';
			unlockScreen();
		}
	}

	function petals() {
		if (EXW.reduced) return;
		var colors = ['#f4a6bf', '#f9d85b', '#e98ba5', '#b5dc6e'];
		for (var i = 0; i < 20; i++) {
			var el = document.createElement('i');
			el.style.setProperty('--c', colors[i % colors.length]);
			el.style.setProperty('--x', (Math.random() * 260 - 130) + 'px');
			el.style.setProperty('--y', (120 + Math.random() * 200) + 'px');
			el.style.setProperty('--r', (Math.random() * 720 - 360) + 'deg');
			el.style.setProperty('--d', (1.8 + Math.random() * 1.4) + 's');
			el.style.animationDelay = (Math.random() * 0.4) + 's';
			petalsBox.appendChild(el);
			setTimeout(function (e) { e.remove(); }.bind(null, el), 3800);
		}
	}

	function complete(full) {
		clearInterval(timer);
		unlockScreen();
		document.title = origTitle;
		plant.classList.remove('is-paused', 'is-wilted');
		if (mode === 'break') {
			if (full) { if (opt('sound')) EXW.chime([659.25, 523.25]); EXW.vibrate([150, 80, 150]); }
			S.show('setup');
			return;
		}
		var doneMs = full ? total : (paused ? total - remain : total - (endAt - Date.now()));
		var mins = Math.max(1, Math.round(doneMs / 60000));
		var title = root.querySelector('.fp-done-title'), text = root.querySelector('.fp-done-text');
		if (full) {
			grow(1);
			plant.classList.add('is-bloom');
			petals();
			if (opt('sound')) EXW.chime();
			EXW.vibrate([200, 100, 200]);
			title.textContent = 'Готово!';
			text.textContent = (task ? '«' + task + '» — ' : '') + minutes + ' мин сосредоточенной работы. Растение расцвело.';
		} else {
			title.textContent = 'Тоже считается';
			text.textContent = (task ? '«' + task + '» — ' : '') + mins + ' мин. Даже небольшой шаг — это шаг.';
		}
		S.show('done');
	}

	document.addEventListener('visibilitychange', function () {
		if (!timer || paused || mode !== 'work') return;
		if (document.hidden) { hiddenAt = Date.now(); return; }
		lockScreen();
		if (opt('strict') && hiddenAt && Date.now() - hiddenAt > 5000) {
			wilted = true;
			plant.classList.add('is-wilted');
			msgEl.textContent = 'Растение подвяло, пока тебя не было. Вернись к задаче — и оно оживёт.';
			setTimeout(function () {
				wilted = false;
				plant.classList.remove('is-wilted');
				msgEl.dataset.m = '';
			}, 30000);
		}
		hiddenAt = 0;
	});

	root.addEventListener('click', function (e) {
		var chip = e.target.closest('[data-min]');
		if (chip) {
			root.querySelectorAll('[data-min]').forEach(function (c) { c.classList.toggle('is-on', c === chip); });
			minutes = +chip.dataset.min;
			return;
		}
		var act = e.target.closest('[data-act]');
		if (!act) return;
		switch (act.dataset.act) {
			case 'go': task = taskIn.value.trim(); start(minutes, 'work'); break;
			case 'pause': togglePause(); break;
			case 'finish': complete(false); break;
			case 'break': start(5, 'break'); break;
			case 'again':
				plant.classList.remove('is-bloom', 'is-grow');
				grow(0);
				S.show('setup');
				break;
		}
	});
	taskIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') root.querySelector('[data-act="go"]').click(); });
});
