EXW.init('checkup', function (root) {
	'use strict';
	var Q = [
		{ q: 'Какое настроение сейчас?', o: [
			['Очень плохое', { m: -2 }, '#7fa6e6'], ['Скорее плохое', { m: -1 }, '#a9c3ee'], ['Ровное', { m: 0 }, '#c4e8cf'],
			['Хорошее', { m: 1 }, '#f9d85b'], ['Приподнятое, даже «слишком» хорошее', { m: 1.5, up: 1 }, '#f6ae68']] },
		{ q: 'Насколько тревожно или напряжённо?', o: [
			['Спокойно', { a: 0 }], ['Слегка', { a: 1 }], ['Заметно', { a: 2 }], ['Сильно, трудно усидеть', { a: 3 }]] },
		{ q: 'Сколько сейчас сил?', o: [
			['Совсем нет', { e: -2 }], ['Мало', { e: -1 }], ['Нормально', { e: 0 }], ['Много', { e: 1 }],
			['Через край, не могу остановиться', { e: 2, up: 1 }]] },
		{ q: 'Какие сейчас мысли?', o: [
			['Вязкие, медленные', { e: -0.5 }], ['Обычные', {}], ['Крутятся по кругу об одном', { loop: 1, a: 0.5 }],
			['Быстрые, перескакивают', { up: 1 }]] },
		{ q: 'Как тело?', o: [
			['Расслаблено', {}], ['Зажато, напряжено', { a: 1 }], ['Тяжёлое, вялое', { e: -0.5 }],
			['Беспокойное, хочется двигаться', { a: 0.5, up: 0.5 }]] },
		{ q: 'Сколько спала прошлой ночью?', o: [
			['Меньше 5 часов', { sleep: 1, up: 0.5 }], ['5–7 часов', {}], ['7–9 часов', {}], ['Больше 9 часов', { e: -0.3 }]] },
		{ q: 'Когда последний раз ела?', o: [
			['Меньше 3 часов назад', {}], ['3–5 часов назад', {}], ['Больше 5 часов назад', { food: 1 }], ['Не помню', { food: 1 }]] },
		{ q: 'Есть импульсы что-то резко сделать — купить, написать, сорваться?', o: [
			['Нет', {}], ['Немного', { imp: 1 }], ['Сильные', { imp: 2, up: 0.5 }]] },
		{ q: 'Хочется быть с людьми?', o: [
			['Да, хочется общения', { soc: 1 }], ['Нейтрально', {}], ['Хочется спрятаться в кокон', { iso: 1 }]] }
	];

	var PROFILES = {
		up: { t: 'Ускорение', d: 'Много энергии, мысли бегут, тело не сидит на месте. Сейчас важно не разгоняться дальше, а мягко притормозить.', r: [
			['Убавь стимулы', 'Приглуши свет и звук, отложи соцсети и яркие видео хотя бы на час.'],
			['Правило 24 часов', 'Крупные покупки, решения и важные сообщения — завтра.'],
			['Длинный выдох', 'Вдох на 4, выдох на 6–8, несколько минут.'],
			['Банка с блёстками', 'Посмотреть, как всё оседает.', 'glitter-jar'],
			['Сон вовремя', 'Даже если спать не хочется — ляг в тишине и темноте.']] },
		anx: { t: 'Напряжение', d: 'Тревоги много, тело в режиме «на старт». Сначала вернуть внимание в здесь-и-сейчас, потом думать.', r: [
			['5-4-3-2-1', 'Заземлиться через органы чувств.', 'grounding'],
			['Длинный выдох', 'Выдох длиннее вдоха включает торможение.'],
			['Карта тела', 'Найти, где сидит напряжение, и подышать туда.', 'body-map']] },
		low: { t: 'Спад', d: 'Мало сил, тяжело. Сейчас не время для больших задач — только маленькие и бережные шаги.', r: [
			['Один крошечный шаг', 'Одно дело на 5 минут — и этого достаточно.', 'focus-plant'],
			['Свет и воздух', 'Открой окно или выйди на улицу хотя бы на 3 минуты.'],
			['Базовые потребности', 'Проверь воду, еду, отдых.', 'needs']] },
		calm: { t: 'Спокойствие', d: 'Состояние ровное. Хороший момент заметить, что сегодня помогает, и сделать что-то важное для себя.', r: [
			['Фокус-сессия', 'Взять одну задачу и спокойно её сделать.', 'focus-plant'],
			['Отметить, что помогает', 'Что было сегодня хорошего? Это пригодится в трудные дни.']] }
	};
	var EXTRA = {
		loop: ['Мысли по кругу', 'Можно отпустить их по течению или проверить на искажения.', 'leaves', 'distortions'],
		imp: ['Пауза перед действием', 'Когда тянет сделать резко — подожди 10 минут, займи руки, потом реши.'],
		iso: ['Желание спрятаться', 'Оно понятно. Но короткий контакт часто помогает: одно сообщение близкому, без обязательств.'],
		body: ['Сначала — тело', 'Поесть, выпить воды, отдохнуть. Мысли на голодный и невыспавшийся мозг всегда мрачнее.', 'needs']
	};

	var S = EXW.screens(root);
	var box = root.querySelector('.ck-q');
	var bar = root.querySelector('.exw-progress i');
	var answers = [], i = 0, lock = false;

	function renderQ() {
		var q = Q[i];
		bar.style.width = (i / Q.length * 100) + '%';
		box.innerHTML = '<h3>' + q.q + '</h3><div class="ck-opts">' + q.o.map(function (o, k) {
			return '<button type="button" class="ck-opt' + (answers[i] === k ? ' is-on' : '') + '" data-k="' + k + '"' +
				(o[2] ? ' style="--c:' + o[2] + '"' : '') + '><i></i>' + o[0] + '</button>';
		}).join('') + '</div>';
		box.classList.remove('is-in'); void box.offsetWidth; box.classList.add('is-in');
		root.querySelector('[data-act="back"]').style.visibility = i ? 'visible' : 'hidden';
		lock = false;
	}

	function sum() {
		var s = { m: 0, a: 0, e: 0, up: 0, loop: 0, sleep: 0, food: 0, imp: 0, iso: 0, soc: 0 };
		answers.forEach(function (k, qi) {
			var v = Q[qi].o[k][1];
			for (var key in v) s[key] += v[key];
		});
		return s;
	}

	var NAMES = { 'grounding': '5-4-3-2-1', 'body-map': 'Карта тела', 'glitter-jar': 'Банка с блёстками', 'focus-plant': 'Фокус-сессия',
		'needs': 'Чекап потребностей', 'leaves': 'Листья на реке', 'distortions': 'Детектор искажений' };
	function rec(r) {
		var links = r.slice(2).map(function (slug) { return EXW.linkTo(slug, r.length > 3 ? NAMES[slug] : 'Открыть'); })
			.filter(Boolean).join(' &nbsp; ');
		return '<li><b>' + r[0] + '</b>' + r[1] + (links ? '<br>' + links : '') + '</li>';
	}

	function result() {
		var s = sum(), key;
		if (s.up >= 2 || (s.e >= 1 && s.up >= 1.5)) key = 'up';
		else if (s.a >= 3) key = 'anx';
		else if (s.m <= -1 && s.e <= -1) key = 'low';
		else if (s.a >= 2) key = 'anx';
		else if (s.m < 0) key = 'low';
		else key = 'calm';
		var P = PROFILES[key];

		var extras = [];
		if (s.loop) extras.push(EXTRA.loop);
		if (s.imp && key !== 'up') extras.push(EXTRA.imp);
		if (s.iso && key !== 'up') extras.push(EXTRA.iso);
		if ((s.sleep || s.food) && key !== 'low') extras.push(EXTRA.body);

		var html = '<h3>' + P.t + '</h3><p>' + P.d + '</p><h4>Что может помочь</h4><ul class="exw-links">' +
			P.r.map(rec).join('') + '</ul>';
		if (extras.length) html += '<h4>Ещё заметно</h4><ul class="exw-links">' + extras.map(rec).join('') + '</ul>';
		if (s.m <= -2) {
			html += '<div class="ck-care">Если становится совсем тяжело или появляются мысли о том, чтобы не жить, — не оставайся с этим одна. Напиши или позвони близкому человеку, врачу или на телефон доверия.</div>';
		}
		var res = root.querySelector('.ck-result');
		res.innerHTML = html;
		res.querySelectorAll('.exw-links li').forEach(function (li, k) { li.style.animationDelay = (300 + k * 90) + 'ms'; });

		// точка на карте: x — настроение, y — активация
		var x = (s.m + 2) / 4;
		var y = (s.e + s.a * 0.6 + s.up * 0.8 + 2) / 6.5;
		x = Math.max(0.08, Math.min(0.92, x));
		y = Math.max(0.08, Math.min(0.92, y));
		var dot = root.querySelector('.ck-dot');
		dot.style.left = '50%'; dot.style.top = '50%';
		S.show('result');
		setTimeout(function () {
			dot.style.left = (x * 100) + '%';
			dot.style.top = ((1 - y) * 100) + '%';
		}, 250);
	}

	root.addEventListener('click', function (e) {
		var opt = e.target.closest('.ck-opt');
		if (opt && !lock) {
			lock = true;
			answers[i] = +opt.dataset.k;
			opt.classList.add('is-on');
			EXW.vibrate(10);
			setTimeout(function () {
				if (i < Q.length - 1) { i++; renderQ(); } else { bar.style.width = '100%'; result(); }
			}, EXW.reduced ? 50 : 260);
			return;
		}
		var act = e.target.closest('[data-act]');
		if (!act) return;
		if (act.dataset.act === 'start') { answers = []; i = 0; renderQ(); S.show('quiz'); }
		if (act.dataset.act === 'back' && i > 0) { i--; renderQ(); }
	});
});
