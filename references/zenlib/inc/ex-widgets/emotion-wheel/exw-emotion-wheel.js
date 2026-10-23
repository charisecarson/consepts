EXW.init('emotion-wheel', function (root) {
	'use strict';
	var NS = 'http://www.w3.org/2000/svg';
	var EMO = [
		{ id: 'joy', c: '#f9d85b', names: ['Восторг', 'Радость', 'Безмятежность'],
			need: 'Что-то важное для тебя складывается так, как хочется. Этим можно поделиться, продлить, запомнить.' },
		{ id: 'trust', c: '#b5dc6e', names: ['Восхи-\nщение', 'Доверие', 'Принятие'],
			need: 'Рядом безопасно, на кого-то или что-то можно опереться. Потребность в близости и сотрудничестве.' },
		{ id: 'fear', c: '#62c092', names: ['Ужас', 'Страх', 'Опасение'],
			need: 'Психика замечает угрозу и хочет защитить. Полезно спросить: что реально опасно прямо сейчас? Нужны опора и ясность.' },
		{ id: 'surprise', c: '#5fc6d8', names: ['Изумле-\nние', 'Удивление', 'Растерянность'],
			need: 'Что-то пошло не по ожиданиям. Нужно время сориентироваться и собрать информацию, прежде чем действовать.' },
		{ id: 'sadness', c: '#7fa6e6', names: ['Горе', 'Грусть', 'Задумчивость'],
			need: 'Что-то ценное потеряно или не случилось. Грусти нужны поддержка, отдых и право просто побыть.' },
		{ id: 'disgust', c: '#b594dc', names: ['Омерзе-\nние', 'Отвращение', 'Скука'],
			need: 'Что-то не подходит, нарушает твои ценности или границы. Потребность — отдалиться, отказаться от лишнего.' },
		{ id: 'anger', c: '#ef8585', names: ['Ярость', 'Гнев', 'Раздражение'],
			need: 'Нарушены границы или что-то мешает важному. Энергия гнева — чтобы защитить себя, сказать «нет», изменить ситуацию.' },
		{ id: 'anticipation', c: '#f6ae68', names: ['Бдитель-\nность', 'Ожидание', 'Интерес'],
			need: 'Внимание направлено в будущее. Помогают план, подготовка и маленький шаг к цели.' }
	];
	var LEVEL = [
		'Сильная версия. Сначала телу нужна разрядка или замедление — важные решения лучше отложить.',
		'',
		'Мягкая версия — её легко не заметить, но она тоже о чём-то говорит.'
	];
	var MIX = {
		'joy+trust': ['Любовь', 'радость + доверие'],
		'trust+fear': ['Покорность', 'доверие + страх'],
		'fear+surprise': ['Трепет', 'страх + удивление'],
		'surprise+sadness': ['Разочарование', 'удивление + грусть'],
		'sadness+disgust': ['Раскаяние', 'грусть + отвращение'],
		'disgust+anger': ['Презрение', 'отвращение + гнев'],
		'anger+anticipation': ['Агрессивность', 'гнев + ожидание'],
		'anticipation+joy': ['Оптимизм', 'ожидание + радость'],
		'joy+fear': ['Вина', 'радость + страх'],
		'trust+surprise': ['Любопытство', 'доверие + удивление'],
		'fear+sadness': ['Отчаяние', 'страх + грусть'],
		'surprise+disgust': ['Недоверие', 'удивление + отвращение'],
		'sadness+anger': ['Зависть', 'грусть + гнев'],
		'disgust+anticipation': ['Цинизм', 'отвращение + ожидание'],
		'anger+joy': ['Гордость', 'гнев + радость'],
		'anticipation+trust': ['Надежда', 'ожидание + доверие']
	};

	var C = 170, R = [36, 80, 122, 164], FONT = [8.5, 11, 9.5];
	var svg = root.querySelector('.ew-wheel');
	var resultBox = root.querySelector('.ew-result');
	var resetBtn = root.querySelector('[data-act="reset"]');
	var session;
	var finishBtn = root.querySelector('[data-ew-finish]');
	var recBox = root.querySelector('[data-ew-recommendations]');
	var sel = {};
	var order = [];

	function pt(r, deg) {
		var a = deg * Math.PI / 180;
		return [C + r * Math.cos(a), C + r * Math.sin(a)];
	}
	function sector(r0, r1, a0, a1) {
		var p1 = pt(r1, a0), p2 = pt(r1, a1), p3 = pt(r0, a1), p4 = pt(r0, a0);
		return 'M' + p1 + 'A' + r1 + ',' + r1 + ' 0 0 1 ' + p2 + 'L' + p3 + 'A' + r0 + ',' + r0 + ' 0 0 0 ' + p4 + 'Z';
	}
	function el(tag, attrs) {
		var e = document.createElementNS(NS, tag);
		for (var k in attrs) e.setAttribute(k, attrs[k]);
		return e;
	}

	EMO.forEach(function (emo, i) {
		var mid = -90 + i * 45, a0 = mid - 22.5 + 0.6, a1 = mid + 22.5 - 0.6;
		for (var lvl = 0; lvl < 3; lvl++) {
			var g = el('g', { 'class': 'ew-cell' + ' is-appear', tabindex: 0, role: 'button',
				'aria-pressed': 'false', 'data-emo': emo.id, 'data-lvl': lvl, 'aria-label': emo.names[lvl].replace('-\n', '') });
			g.style.animationDelay = (i * 60 + lvl * 90) + 'ms';
			g.appendChild(el('path', { d: sector(R[lvl], R[lvl + 1], a0, a1), fill: 'var(--exw-soft)' }));
			var p = pt((R[lvl] + R[lvl + 1]) / 2, mid);
			var lines = emo.names[lvl].split('\n');
			var rot = mid + 90; while (rot > 90) rot -= 180; while (rot < -90) rot += 180;
			var t = el('text', { x: p[0], y: p[1], 'text-anchor': 'middle', 'font-size': FONT[lvl], 'font-weight': lvl === 1 ? 700 : 400,
				transform: 'rotate(' + rot + ' ' + p[0] + ' ' + p[1] + ')' });
			lines.forEach(function (line, j) {
				var ts = el('tspan', { x: p[0], dy: j === 0 ? (lines.length > 1 ? '-0.25em' : '0.35em') : '1.1em' });
				ts.textContent = line;
				t.appendChild(ts);
			});
			g.appendChild(t);
			svg.appendChild(g);
		}
	});
	var center = el('g', { 'class': 'ew-center' });
	center.appendChild(el('circle', { cx: C, cy: C, r: R[0] - 2 }));
	var centerText = el('text', { x: C, y: C, 'text-anchor': 'middle', dy: '0.35em' });
	centerText.textContent = '?';
	center.appendChild(centerText);
	svg.appendChild(center);

	function find(id) { return EMO.filter(function (e) { return e.id === id; })[0]; }
	function plain(s) { return s.replace('-\n', ''); }

	function resultHTML(selected, sequence) {
		var savedSel = sel, savedOrder = order; sel = selected; order = sequence;
		var html = buildResult(); sel = savedSel; order = savedOrder; return html;
	}
	function render() {
		svg.querySelectorAll('.ew-cell').forEach(function (g) {
			var on = sel[g.dataset.emo] === +g.dataset.lvl;
			g.classList.toggle('is-on', on); g.setAttribute('aria-pressed', String(on));
		});
		svg.classList.toggle('has-sel', order.length > 0);
		resetBtn.hidden = !order.length; finishBtn.disabled = !order.length;
		recommendations(order, recBox);

		var last = order[order.length - 1];
		centerText.textContent = last ? plain(find(last).names[sel[last]]) : '?';
		var len = centerText.textContent.length;
		centerText.style.fontSize = len > 11 ? '11px' : len > 8 ? '13px' : '17px';
		center.classList.remove('is-pop'); void center.getBoundingClientRect(); center.classList.add('is-pop');

		resultBox.innerHTML = buildResult();
	}
	function buildResult() {
		if (!order.length) return '<p class="exw-note ew-empty">Выбранные чувства появятся здесь.</p>';
		var html = '';
		order.forEach(function (id) {
			var e = find(id), lvl = sel[id];
			html += '<div class="ew-item" style="--c:' + e.c + '"><b>' + plain(e.names[lvl]) + '</b>' +
				'<small>' + ['сильная', 'средняя', 'мягкая'][lvl] + ' · семья «' + plain(e.names[1]).toLowerCase() + '»</small>' +
				'<p>' + e.need + (LEVEL[lvl] ? ' ' + LEVEL[lvl] : '') + '</p></div>';
		});
		var mixes = [];
		for (var i = 0; i < order.length; i++) for (var j = 0; j < order.length; j++) {
			var m = MIX[order[i] + '+' + order[j]];
			if (m && mixes.indexOf(m) === -1) mixes.push(m);
		}
		if (mixes.length) {
			html += '<div class="ew-mix"><h4>Вместе это может ощущаться как</h4>' +
				mixes.map(function (m) { return '<p><b>' + m[0] + '</b> — ' + m[1] + '</p>'; }).join('') + '</div>';
		}
		if (order.length > 1) html += '<p class="exw-note">Смешанные чувства — это нормально. Они не отменяют друг друга.</p>';
		return html;
	}

	function toggle(g) {
		if (!session || session.frozen() || !session.begin()) return;
		var id = g.dataset.emo, lvl = +g.dataset.lvl;
		if (sel[id] === lvl) {
			delete sel[id];
			order.splice(order.indexOf(id), 1);
		} else {
			if (sel[id] === undefined) order.push(id);
			else { order.splice(order.indexOf(id), 1); order.push(id); }
			sel[id] = lvl;
		}
		EXW.vibrate(10);
		render();
	}

	svg.addEventListener('click', function (e) {
		var g = e.target.closest('.ew-cell');
		if (g) toggle(g);
	});
	svg.addEventListener('keydown', function (e) {
		var g = e.target.closest('.ew-cell');
		if (g && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); toggle(g); }
	});
	svg.addEventListener('animationend', function (e) {
		if (e.target.classList && e.target.classList.contains('is-appear')) e.target.classList.remove('is-appear');
	});
	resetBtn.addEventListener('click', function () { if (!session.frozen()) { sel = {}; order = []; render(); } });
	var REC = {
		joy: [['pleasant-plan', 'План приятных дел', 'Продлить приятное']],
		trust: [['self-compassion', 'Голос поддержки', 'Найти тёплые слова для себя']],
		fear: [['breath', 'Дыхание', 'Замедлиться'], ['grounding', 'Заземление', 'Вернуться в настоящий момент']],
		surprise: [['grounding', 'Заземление', 'Оглядеться и почувствовать опору']],
		sadness: [['self-compassion', 'Голос поддержки', 'Поддержать себя'], ['pleasant-plan', 'План приятных дел', 'Выбрать посильное приятное дело']],
		disgust: [['guilt-compass', 'Компас вины', 'Разобраться в ответственности и границах']],
		anger: [['impulse-pause', 'Пауза перед импульсом', 'Дать себе время перед действием'], ['breath', 'Дыхание', 'Снизить напряжение']],
		anticipation: [['action-start', 'Начать дело', 'Выбрать небольшой первый шаг']]
	};
	function recommendations(sequence, box) {
		var used = {}, rows = [];
		sequence.forEach(function (id) { (REC[id] || []).forEach(function (r) {
			if (rows.length < 3 && !used[r[0]] && EXW.links[r[0]]) {
				used[r[0]] = true;
				rows.push('<a class="ew-rec" href="' + EXW.esc(EXW.links[r[0]]) + '"><span><b>' + EXW.esc(r[1]) + '</b><small>' + EXW.esc(r[2]) + '</small></span><span aria-hidden="true">→</span></a>');
			}
		}); });
		box.hidden = !rows.length; box.innerHTML = rows.length ? '<h3>Что может помочь</h3>' + rows.join('') : '';
	}
	function restart() { sel = {}; order = []; render(); root.querySelector('[data-sp-again]').hidden = true; }
	function describe(data) { return data.state.order.map(function (id) { return plain(find(id).names[data.state.selected[id]]); }).join(', '); }
	function past(body, data) {
		body.innerHTML = resultHTML(data.state.selected, data.state.order);
		var rec = document.createElement('div'); rec.className = 'ew-recommendations'; body.appendChild(rec); recommendations(data.state.order, rec);
	}
	session = EXW.supportSession(root, describe, past, restart); restart();
	finishBtn.addEventListener('click', function () {
		if (!order.length) return;
		session.finish({ selected: sel, order: order }).then(function () { root.querySelector('[data-sp-again]').hidden = false; }).catch(function () {});
	});
});

