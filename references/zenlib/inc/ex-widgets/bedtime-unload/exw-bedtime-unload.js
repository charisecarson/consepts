EXW.init('bedtime-unload', function (root) {
	'use strict';
	var S = EXW.screens(root);
	var input = root.querySelector('#bu-in');
	var breathEl = root.querySelector('.bu-breath');
	var breathT = null;

	function add(bucket) {
		var t = input.value.trim();
		if (!t) { input.focus(); return; }
		var ul = root.querySelector('.bu-bucket[data-bucket="' + bucket + '"] ul');
		var li = document.createElement('li');
		li.textContent = t;
		ul.appendChild(li);
		input.value = '';
		EXW.vibrate(12);
	}

	root.addEventListener('click', function (e) {
		var act = e.target.closest('[data-act]');
		if (!act) return;
		switch (act.dataset.act) {
			case 'morning': add('morning'); break;
			case 'now': add('now'); break;
			case 'lights':
				S.show('done');
				clearTimeout(breathT);
				(function cycle(p) {
					breathEl.textContent = p ? 'Выдох…' : 'Вдох…';
					breathT = setTimeout(function () { cycle(!p); }, p ? 6000 : 4000);
				})(false);
				break;
			case 'back':
				clearTimeout(breathT);
				S.show('sort');
				input.focus();
				break;
		}
	});
	input.addEventListener('keydown', function (e) {
		if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); add('morning'); }
	});
});
