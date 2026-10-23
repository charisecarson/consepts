EXW.init('dissociation', function (root) {
	'use strict';
	var S = EXW.screens(root);
	var STEPS = [
		'Скажи вслух или про себя, как тебя зовут.',
		'Назови сегодняшний день недели.',
		'Назови место, где ты сейчас находишься — город, комната.',
		'Потрогай что-то твёрдое рядом: стол, стену, пол. Надави посильнее.',
		'Сожми кулаки так крепко, как можешь, на 5 секунд. Отпусти.',
		'Топни ногой об пол три раза.',
		'Назови три предмета, которые видишь прямо перед собой.'
	];
	var card = root.querySelector('.ds-card');
	var text = root.querySelector('.ds-text');
	var bar = root.querySelector('.exw-progress i');
	var btnNext = root.querySelector('[data-act="next"]');
	var i = 0;

	function show(idx) {
		i = idx;
		bar.style.width = (i / STEPS.length * 100) + '%';
		text.textContent = STEPS[i];
		card.classList.remove('is-in'); void card.offsetWidth; card.classList.add('is-in');
		btnNext.textContent = i === STEPS.length - 1 ? 'Готово' : 'Дальше';
		EXW.vibrate(12);
	}

	function finishScreen() {
		var d = new Date();
		var days = ['воскресенье', 'понедельник', 'вторник', 'среда', 'четверг', 'пятница', 'суббота'];
		root.querySelector('.ds-now').textContent = 'Сегодня ' + days[d.getDay()] + ', ' + d.getHours() + ':' + String(d.getMinutes()).padStart(2, '0') + '.';
		S.show('done');
	}

	root.addEventListener('click', function (e) {
		var act = e.target.closest('[data-act]');
		if (!act) return;
		switch (act.dataset.act) {
			case 'go': S.show('steps'); show(0); break;
			case 'next':
				if (i < STEPS.length - 1) show(i + 1); else finishScreen();
				break;
			case 'again': S.show('steps'); show(0); break;
		}
	});
});
