EXW.init('tiny-step', function (root) {
	'use strict';
	var S = EXW.screens(root);
	var taskIn = root.querySelector('#ts-task');
	var list = root.querySelector('.ts-list');
	var stonesBox = root.querySelector('.ts-stones');
	var walker = root.querySelector('.ts-walker');
	var task = '';
	var idx = 0;

	function steps(t) {
		var d = t || 'это дело';
		return [
			'Встать (просто встать, больше ничего).',
			'Дойти до места, где нужно «' + d + '».',
			'Взять в руки первую вещь, которая для этого нужна.',
			'Сделать «' + d + '» ровно 30 секунд — не больше.',
			'Остановиться и решить: продолжать или на сегодня хватит.'
		];
	}

	function build() {
		var arr = steps(task);
		list.innerHTML = arr.map(function (s, i) {
			return '<li data-i="' + i + '" class="' + (i === 0 ? '' : 'is-locked') + '">' +
				'<button type="button" class="ts-check"' + (i === 0 ? '' : ' disabled') + '></button><span>' + s + '</span></li>';
		}).join('');
		stonesBox.innerHTML = arr.map(function (_, i) {
			return '<div class="ts-stone" style="left:' + (i / (arr.length - 1) * 100) + '%"></div>';
		}).join('');
		walker.style.left = '0%';
		idx = 0;
	}

	function tick() {
		var n = list.children.length;
		stonesBox.children[idx].classList.add('is-done');
		list.children[idx].classList.remove('is-locked');
		list.children[idx].classList.add('is-done');
		walker.style.left = (idx / (n - 1) * 100) + '%';
		EXW.vibrate(15);
		idx++;
		if (idx < n) {
			list.children[idx].classList.remove('is-locked');
			list.children[idx].querySelector('.ts-check').disabled = false;
		} else {
			setTimeout(finish, 500);
		}
	}

	function finish() {
		root.querySelector('.ts-done-text').textContent = task
			? '«' + task + '» — ты сдвинулась с места. Это уже не ноль.'
			: 'Ты сдвинулась с места. Это уже не ноль.';
		S.show('done');
	}

	root.addEventListener('click', function (e) {
		var chk = e.target.closest('.ts-check');
		if (chk && !chk.disabled) {
			var li = chk.closest('li');
			if (+li.dataset.i === idx) tick();
			return;
		}
		var act = e.target.closest('[data-act]');
		if (!act) return;
		switch (act.dataset.act) {
			case 'start':
				task = taskIn.value.trim();
				build();
				S.show('steps');
				break;
			case 'more':
				build();
				S.show('steps');
				break;
			case 'stop':
				S.show('setup');
				taskIn.value = '';
				break;
		}
	});
	taskIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') root.querySelector('[data-act="start"]').click(); });
});
