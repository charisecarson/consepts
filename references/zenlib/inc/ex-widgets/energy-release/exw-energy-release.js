EXW.init('energy-release', function (root) {
	'use strict';
	var S = EXW.screens(root);
	var field = root.querySelector('.er-field');
	var countEl = root.querySelector('.er-count');
	var timeEl = root.querySelector('.er-timeleft');
	var circle = root.querySelector('.er-circle');
	var circleSpan = circle.querySelector('span');
	var downText = root.querySelector('.er-down-text');
	var count = 0, releaseT = null, spawnT = null, downT = null;
	var RELEASE_MS = 45000;

	function rand(a, b) { return a + Math.random() * (b - a); }

	function spawnTarget() {
		if (!field.isConnected) return;
		var w = field.clientWidth, h = field.clientHeight;
		if (!w || !h) return;
		var t = document.createElement('div');
		t.className = 'er-target';
		t.style.left = rand(40, w - 40) + 'px';
		t.style.top = rand(40, h - 40) + 'px';
		field.appendChild(t);
	}

	function startRelease() {
		count = 0; countEl.textContent = '0';
		field.innerHTML = '';
		S.show('release');
		spawnTarget(); spawnTarget();
		var end = Date.now() + RELEASE_MS;
		clearInterval(spawnT); clearInterval(releaseT);
		spawnT = setInterval(function () {
			if (field.querySelectorAll('.er-target').length < 3) spawnTarget();
		}, 550);
		releaseT = setInterval(function () {
			var left = Math.ceil((end - Date.now()) / 1000);
			timeEl.textContent = left > 0 ? 'Ещё ' + left + ' сек — бей, тряси, двигайся' : '';
			if (left <= 0) { clearInterval(releaseT); clearInterval(spawnT); startDownshift(); }
		}, 250);
	}

	function startDownshift() {
		S.show('down');
		var steps = [
			{ c1: '#f2795a', c2: '#e2503f', dur: 2.6, text: 'Медленный выдох… дольше, чем обычно.', t: 8000 },
			{ c1: '#f2b15a', c2: '#e08a3f', dur: 3.6, text: 'Ещё медленнее. Плечи вниз.', t: 8000 },
			{ c1: '#9fc98a', c2: '#6fa84a', dur: 4.6, text: 'Тело начинает тормозить — дай ему время.', t: 9000 },
			{ c1: '#8fb8f0', c2: '#5f8fd8', dur: 5.6, text: 'Почти спокойно. Последний медленный выдох.', t: 9000 }
		];
		var i = 0;
		clearTimeout(downT);
		(function step() {
			if (i >= steps.length) { finish(); return; }
			var s = steps[i++];
			circle.style.setProperty('--ec1', s.c1);
			circle.style.setProperty('--ec2', s.c2);
			circle.style.setProperty('--dur', s.dur + 's');
			downText.textContent = s.text;
			downT = setTimeout(step, s.t);
		})();
	}

	function finish() {
		root.querySelector('.er-total').textContent = count + (count === 1 ? ' движение' : ' движений');
		S.show('done');
		EXW.vibrate([60, 40, 60]);
	}

	field.addEventListener('click', function (e) {
		var t = e.target.closest('.er-target');
		if (!t || t.classList.contains('is-hit')) return;
		t.classList.add('is-hit');
		count++; countEl.textContent = count;
		EXW.vibrate(10);
		setTimeout(function () { t.remove(); }, 300);
	});

	root.addEventListener('click', function (e) {
		var act = e.target.closest('[data-act]');
		if (!act) return;
		if (act.dataset.act === 'release') startRelease();
		if (act.dataset.act === 'restart') { clearTimeout(downT); S.show('start'); }
	});
});
