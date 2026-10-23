EXW.init('circle-of-influence', function (root) {
	'use strict';
	var S = EXW.screens(root);
	var input = root.querySelector('#ci-in');
	var nextBtn = root.querySelector('[data-act="next"]');
	var data = { change: [], influence: [], none: [] };
	var NAMES = { change: 'Могу изменить', influence: 'Могу повлиять', none: 'Вне контроля' };
	var chosen = '';

	function add(zone) {
		var t = input.value.trim();
		if (!t) { input.focus(); return; }
		data[zone].push(t);
		var ul = root.querySelector('.ci-bucket[data-zone="' + zone + '"] ul');
		var li = document.createElement('li');
		li.textContent = t;
		ul.appendChild(li);
		input.value = '';
		nextBtn.disabled = false;
		var ring = root.querySelector('.ci-ring[data-ring="' + zone + '"]');
		ring.classList.remove('is-flash'); void ring.offsetWidth; ring.classList.add('is-flash');
		EXW.vibrate(12);
	}

	root.querySelectorAll('.ci-buttons [data-zone]').forEach(function (b) {
		b.addEventListener('click', function () { add(b.dataset.zone); });
	});
	input.addEventListener('keydown', function (e) {
		if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); add('change'); }
	});

	root.addEventListener('click', function (e) {
		var act = e.target.closest('[data-act]');
		if (!act) return;
		switch (act.dataset.act) {
			case 'next':
				var listBox = root.querySelector('.ci-pick-list');
				listBox.innerHTML = data.change.map(function (t, i) {
					return '<button type="button" data-i="' + i + '">' + t + '</button>';
				}).join('');
				S.show('pick');
				break;
			case 'skip':
				root.querySelector('.ci-quote').textContent = '';
				S.show('step');
				break;
			case 'commit':
				var step = root.querySelector('#ci-step').value.trim();
				root.querySelector('.ci-final').textContent = chosen
					? (step ? '«' + step + '» — насчёт «' + chosen + '».' : 'Ты знаешь первую мысль, с которой стоит начать — «' + chosen + '».')
					: (step ? '«' + step + '»' : 'Даже когда нечего изменить прямо сейчас — само разделение уже снижает нагрузку.');
				S.show('done');
				EXW.vibrate([20, 40, 20]);
				break;
			case 'restart':
				data = { change: [], influence: [], none: [] };
				root.querySelectorAll('.ci-bucket ul').forEach(function (ul) { ul.innerHTML = ''; });
				nextBtn.disabled = true;
				chosen = '';
				S.show('sort');
				break;
		}
	});

	root.querySelector('.ci-pick-list').addEventListener('click', function (e) {
		var b = e.target.closest('button[data-i]');
		if (!b) return;
		chosen = data.change[+b.dataset.i];
		root.querySelector('.ci-quote').textContent = '«' + chosen + '»';
		root.querySelector('#ci-step').value = '';
		S.show('step');
	});
});
