EXW.init('distortions', function (root) {
	'use strict';
	var CARDS = [
		{ t: 'Черно-белое мышление', d: 'Мышление категориями «всё» или «ничего».', e: '«Если не идеально — значит, провал»', q: 'Что находится между «всё» и «ничего»? Где это на шкале от 0 до 100?' },
		{ t: 'Катастрофизация', d: 'Преувеличение последствий.', e: '«Если опоздаю — всё рухнет»', q: 'Какой исход самый реалистичный? Как я справлюсь, даже если будет плохо?' },
		{ t: 'Обесценивание позитивного', d: 'Хорошее не засчитывается: «это случайность», «это не считается».', e: '«Похвалили просто из вежливости»', q: 'Что хорошего я не засчитываю? Засчитала бы это подруге?' },
		{ t: 'Эмоциональное обоснование', d: 'Раз я это чувствую — значит, это правда.', e: '«Мне страшно — значит, опасно»', q: 'Какие факты, а не чувства, подтверждают эту мысль?' },
		{ t: 'Навешивание ярлыков', d: 'Один поступок превращается в приговор всей личности.', e: '«Я неудачница»', q: 'Как описать конкретный поступок, а не всю себя?' },
		{ t: 'Мысленный фильтр', d: 'Замечается только то, что подтверждает негатив.', e: '«День испорчен из-за одного замечания»', q: 'Что ещё происходило, чего я сейчас не замечаю?' },
		{ t: 'Чтение мыслей', d: 'Приписывание другим мыслей и мотивов по догадкам.', e: '«Они думают, что я глупая»', q: 'Откуда я это знаю? Можно ли спросить или проверить?' },
		{ t: 'Сверхобобщение', d: 'Один случай превращается в «всегда» и «никогда».', e: '«У меня вечно ничего не получается»', q: 'Были ли исключения? Это правда всегда?' },
		{ t: 'Персонализация', d: 'Себя видишь причиной чужого поведения или событий.', e: '«Он раздражён — это из-за меня»', q: 'Какие ещё могут быть причины? Какая доля ответственности реально моя?' },
		{ t: 'Долженствование', d: 'Жёсткие правила, как должна вести себя ты или другие.', e: '«Я должна справляться сама»', q: 'Что изменится, если заменить «должна» на «мне бы хотелось»? Чьё это правило?' },
		{ t: '«Можно было бы»', d: 'Попытка снова и снова переиграть прошлое.', e: '«Если бы я тогда сказала иначе…»', q: 'Что я знала тогда? Что могу сделать сейчас?' }
	];

	var S = EXW.screens(root);
	var thought = root.querySelector('.dt-thought');
	var deck = root.querySelector('.dt-deck');
	var bar = root.querySelector('.exw-progress i');
	var idx = 0, found = [], busy = false;

	root.querySelectorAll('[data-range]').forEach(function (r) {
		var out = root.querySelector('[data-out="' + r.dataset.range + '"]');
		r.addEventListener('input', function () { out.textContent = r.value + '%'; });
	});
	root.querySelectorAll('[data-example]').forEach(function (b) {
		b.addEventListener('click', function () { thought.value = b.textContent; thought.focus(); });
	});

	function setQuote() {
		var t = thought.value.trim();
		root.querySelectorAll('.dt-q').forEach(function (q) { q.textContent = '«' + t + '»'; });
	}

	function cardHtml(c) {
		return '<span class="dt-stamp dt-stamp--yes">похоже</span><span class="dt-stamp dt-stamp--no">нет</span>' +
			'<h3>' + c.t + '</h3><p class="dt-desc">' + c.d + '</p><p class="dt-ex">' + c.e + '</p><p class="dt-ask">' + c.q + '</p>';
	}

	function renderDeck() {
		deck.innerHTML = '';
		for (var k = Math.min(idx + 2, CARDS.length - 1); k >= idx; k--) {
			var d = document.createElement('div');
			d.className = 'dt-card' + (k === idx + 1 ? ' is-next' : k === idx + 2 ? ' is-third' : '');
			d.innerHTML = cardHtml(CARDS[k]);
			deck.appendChild(d);
		}
		bar.style.width = (idx / CARDS.length * 100) + '%';
		var top = deck.lastElementChild;
		if (top) bindDrag(top);
	}

	function decide(yes) {
		if (busy || idx >= CARDS.length) return;
		busy = true;
		var top = deck.lastElementChild;
		if (yes) found.push(CARDS[idx]);
		top.style.transform = 'translateX(' + (yes ? 1 : -1) * (deck.clientWidth + 80) + 'px) rotate(' + (yes ? 18 : -18) + 'deg)';
		top.style.opacity = '0';
		top.querySelector(yes ? '.dt-stamp--yes' : '.dt-stamp--no').style.opacity = 1;
		EXW.vibrate(yes ? 18 : 8);
		setTimeout(function () {
			idx++;
			busy = false;
			if (idx >= CARDS.length) showResult(); else renderDeck();
		}, EXW.reduced ? 50 : 320);
	}

	function bindDrag(card) {
		var x0 = null, dx = 0, id = null;
		var yesS = card.querySelector('.dt-stamp--yes'), noS = card.querySelector('.dt-stamp--no');
		card.addEventListener('pointerdown', function (e) {
			x0 = e.clientX; dx = 0; id = e.pointerId;
			card.setPointerCapture(id);
			card.classList.add('is-drag');
		});
		card.addEventListener('pointermove', function (e) {
			if (x0 === null) return;
			dx = e.clientX - x0;
			card.style.transform = 'translateX(' + dx + 'px) rotate(' + dx / 18 + 'deg)';
			yesS.style.opacity = Math.max(0, Math.min(1, dx / 90));
			noS.style.opacity = Math.max(0, Math.min(1, -dx / 90));
		});
		function end() {
			if (x0 === null) return;
			x0 = null;
			card.classList.remove('is-drag');
			if (Math.abs(dx) > 90) decide(dx > 0);
			else { card.style.transform = ''; yesS.style.opacity = 0; noS.style.opacity = 0; }
		}
		card.addEventListener('pointerup', end);
		card.addEventListener('pointercancel', end);
	}

	function showResult() {
		var box = root.querySelector('.dt-found');
		if (found.length) {
			box.innerHTML = '<h4>Похожие ловушки и вопросы к ним</h4><ul class="exw-links">' +
				found.map(function (c, i) {
					return '<li style="animation-delay:' + i * 80 + 'ms"><b>' + c.t + '</b>' + c.q + '</li>';
				}).join('') + '</ul>';
		} else {
			box.innerHTML = '<ul class="exw-links"><li>Похоже, мысль не попала ни в одну ловушку. Возможно, она про реальную трудность — тогда вопрос не «правда ли это», а «что я могу с этим сделать?».</li></ul>';
		}
		var after = root.querySelector('[data-range="after"]');
		after.value = root.querySelector('[data-range="before"]').value;
		root.querySelector('[data-out="after"]').textContent = after.value + '%';
		root.querySelector('.exw-compare').hidden = true;
		S.show('result');
	}

	function compare() {
		var b = +root.querySelector('[data-range="before"]').value;
		var a = +root.querySelector('[data-range="after"]').value;
		var box = root.querySelector('.exw-compare');
		var diff = b - a, txt;
		if (diff >= 20) txt = 'Мысль заметно ослабла. Хватка стала меньше — это и есть цель.';
		else if (diff > 0) txt = 'Даже небольшой сдвиг имеет значение. Мысли не обязаны исчезать сразу.';
		else txt = 'Мысль пока держится — это нормально. Иногда помогает вернуться к ней позже или обсудить с кем-то.';
		EXW.renderCompare(box, b, a, txt);
		box.scrollIntoView({ behavior: EXW.reduced ? 'auto' : 'smooth', block: 'nearest' });
	}

	root.addEventListener('click', function (e) {
		var act = e.target.closest('[data-act]');
		if (!act) return;
		switch (act.dataset.act) {
			case 'start':
				if (!thought.value.trim()) { thought.focus(); return; }
				idx = 0; found = []; setQuote(); renderDeck(); S.show('cards'); break;
			case 'yes': decide(true); break;
			case 'no': decide(false); break;
			case 'compare': compare(); break;
			case 'again':
				thought.value = ''; root.querySelector('.dt-alt').value = '';
				S.show('thought'); break;
		}
	});
});
