EXW.init('values-compass', function (root) {
	'use strict';
	var NS = 'http://www.w3.org/2000/svg';
	var D = [
		{ id: 'rel', name: 'Отношения', q: 'Насколько сегодня ты рядом с важными людьми — так, как хочешь?',
			ideas: ['Позвонить или написать близкому', 'Сказать спасибо кому-то', 'Договориться о встрече'] },
		{ id: 'work', name: 'Дело', q: 'Насколько то, чем ты сегодня занята, совпадает с тем, что для тебя важно?',
			ideas: ['Сделать один шаг по важной задаче', 'Навести порядок на рабочем месте', 'Сказать «нет» лишнему'] },
		{ id: 'body', name: 'Тело', q: 'Насколько сегодня ты заботишься о своём теле?',
			ideas: ['Прогуляться 10 минут', 'Лечь спать пораньше', 'Сделать растяжку'] },
		{ id: 'growth', name: 'Рост', q: 'Есть ли сегодня место учиться или пробовать новое?',
			ideas: ['Прочитать несколько страниц', 'Попробовать что-то новое', 'Посмотреть урок по интересной теме'] },
		{ id: 'self', name: 'Забота о себе', q: 'Есть ли сегодня время и отдых для себя?',
			ideas: ['Выделить 15 минут только себе', 'Сделать то, что давно откладывала', 'Ничего не делать 10 минут'] }
	];

	var S = EXW.screens(root);
	var val = {}; D.forEach(function (d) { val[d.id] = 5; });
	var C = 140, RMAX = 104;

	var svg = root.querySelector('.vc-radar');
	function el(tag, attrs) { var e = document.createElementNS(NS, tag); for (var k in attrs) e.setAttribute(k, attrs[k]); return e; }
	function vertex(i, r) {
		var a = (-90 + i * 360 / D.length) * Math.PI / 180;
		return [C + r * Math.cos(a), C + r * Math.sin(a)];
	}
	function pointsAt(frac) { return D.map(function (d, i) { return vertex(i, RMAX * frac).join(','); }).join(' '); }

	[0.33, 0.66, 1].forEach(function (f) { svg.appendChild(el('polygon', { 'class': 'vc-grid', points: pointsAt(f) })); });
	D.forEach(function (d, i) {
		var p = vertex(i, RMAX);
		svg.appendChild(el('line', { 'class': 'vc-axis', x1: C, y1: C, x2: p[0], y2: p[1] }));
	});
	var area = el('polygon', { 'class': 'vc-area' });
	svg.appendChild(area);
	var dots = D.map(function () { var c = el('circle', { 'class': 'vc-dot', r: 4 }); svg.appendChild(c); return c; });
	D.forEach(function (d, i) {
		var p = vertex(i, RMAX + 20);
		var t = el('text', { 'class': 'vc-label', x: p[0], y: p[1] + 4 });
		t.textContent = d.name;
		svg.appendChild(t);
	});

	function paintRadar() {
		var pts = D.map(function (d, i) {
			var p = vertex(i, RMAX * (val[d.id] / 10));
			dots[i].setAttribute('cx', p[0]); dots[i].setAttribute('cy', p[1]);
			return p.join(',');
		}).join(' ');
		area.setAttribute('points', pts);
	}

	var box = root.querySelector('.vc-sliders');
	box.innerHTML = D.map(function (d) {
		return '<label class="vc-slider" data-id="' + d.id + '"><b>' + d.name + '</b><p>' + d.q + '</p>' +
			'<div class="exw-range__row"><span></span><span class="exw-range__val">5</span></div>' +
			'<input type="range" min="0" max="10" step="1" value="5"></label>';
	}).join('');
	box.querySelectorAll('input[type="range"]').forEach(function (r) {
		var id = r.closest('.vc-slider').dataset.id;
		var out = r.closest('.vc-slider').querySelector('.exw-range__val');
		r.addEventListener('input', function () {
			val[id] = +r.value;
			out.textContent = r.value;
			paintRadar();
		});
	});
	paintRadar();

	function lowestDomain() {
		var min = D[0], list = D.slice().sort(function (a, b) { return val[a.id] - val[b.id]; });
		return list[0];
	}

	root.addEventListener('click', function (e) {
		var act = e.target.closest('[data-act]');
		var chip = e.target.closest('.vc-ideas .exw-chip');
		if (chip) {
			var ta = root.querySelector('#vc-step');
			ta.value = chip.textContent;
			ta.focus();
			return;
		}
		if (!act) return;
		switch (act.dataset.act) {
			case 'go':
				var low = lowestDomain();
				root.querySelector('.vc-lowname').textContent = low.name.toLowerCase();
				root.querySelector('.vc-lowcard').textContent = low.q;
				root.querySelector('.vc-ideas').innerHTML = low.ideas.map(function (t) {
					return '<button type="button" class="exw-chip">' + t + '</button>';
				}).join('');
				root.querySelector('#vc-step').value = '';
				root.dataset.lowId = low.id;
				S.show('pick');
				break;
			case 'commit':
				var step = root.querySelector('#vc-step').value.trim();
				var d = D.filter(function (x) { return x.id === root.dataset.lowId; })[0];
				root.querySelector('.vc-final').textContent = step
					? '«' + step + '» — для сферы «' + d.name + '».'
					: 'Ты знаешь, куда сегодня стоит посмотреть — «' + d.name + '». Этого уже достаточно, чтобы начать.';
				S.show('done');
				EXW.vibrate([20, 40, 20]);
				break;
			case 'restart':
				D.forEach(function (dm) { val[dm.id] = 5; });
				box.querySelectorAll('input[type="range"]').forEach(function (r) { r.value = 5; r.closest('.vc-slider').querySelector('.exw-range__val').textContent = 5; });
				paintRadar();
				S.show('rate');
				break;
		}
	});
});
