EXW.init('three-moments', function (root) {
	'use strict';
	var items = root.querySelectorAll('.tm-item');
	var done = root.querySelector('.tm-done');

	function check() {
		var filled = 0;
		items.forEach(function (it) {
			var v = it.querySelector('input').value.trim();
			it.classList.toggle('is-filled', !!v);
			if (v) filled++;
		});
		if (filled === items.length) {
			if (done.hidden) { done.hidden = false; EXW.vibrate([20, 40, 20]); }
		} else {
			done.hidden = true;
		}
	}

	items.forEach(function (it) {
		var input = it.querySelector('input');
		input.addEventListener('input', check);
		input.addEventListener('blur', check);
	});
});
