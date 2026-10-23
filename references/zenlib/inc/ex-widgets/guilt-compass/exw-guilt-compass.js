EXW.init('guilt-compass', function (root) {
	'use strict';
	var host = root.querySelector('[data-sp-host]'), esc = EXW.esc, session;
	var questions = window.EXW_SUPPORT.questions, results = window.EXW_SUPPORT.results;
	var situation = '', answers = [], positions = [], step = '', choosing = false;
	function q(selector) { return host.querySelector(selector); }
	function screen(html) { host.innerHTML = '<div class="sp-screen">' + html + '</div>'; }
	function start() {
		situation = ''; answers = []; positions = []; step = ''; choosing = false;
		root.querySelector('[data-sp-again]').hidden = true; input();
	}
	function input() {
		screen('<h2>Что случилось?</h2><p class="exw-lead">Опиши ситуацию парой слов. Это необязательно — можно просто держать её в голове.</p><label class="exw-sr" for="sp-situation">Ситуация</label><textarea class="exw-field" id="sp-situation" rows="3" maxlength="2000"></textarea><div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-next>К вопросам</button></div>');
		q('textarea').value = situation;
		q('[data-next]').addEventListener('click', function () {
			if (!session.begin()) return;
			var field = q('textarea'); if (Array.from(field.value).length > 2000) { field.setCustomValidity('Сократи текст до 2000 символов.'); field.reportValidity(); return; }
			situation = field.value.trim(); ask(0, 0);
		});
	}
	function ask(index, depth) {
		choosing = false; session.cancelDelay(); positions[depth] = index; var question = questions[index];
		screen('<p class="sp-period">Вопрос ' + (index + 1) + '</p><h2 class="q-text">' + esc(question.q) + '</h2><div class="opts">' + question.a.map(function (option, i) { return '<button type="button" class="opt' + (answers[depth] === i ? ' sel' : '') + '" data-a="' + i + '"><span class="opt-key" aria-hidden="true">' + (i + 1) + '</span>' + esc(option[0]) + '</button>'; }).join('') + '</div><div class="exw-actions"><button type="button" class="exw-btn exw-btn--link" data-prev>Назад</button></div>');
		host.querySelectorAll('[data-a]').forEach(function (button) {
			button.addEventListener('click', function () {
				if (session.frozen() || choosing) return;
				choosing = true; if (answers[depth] !== Number(button.dataset.a)) step = ''; answers = answers.slice(0, depth); answers.push(Number(button.dataset.a)); positions = positions.slice(0, depth + 1);
				button.classList.add('sel'); var next = question.a[Number(button.dataset.a)][1]; EXW.vibrate(10);
				session.defer(.26, function () { if (typeof next === 'number') ask(next, depth + 1); else result(next); });
			});
		});
		q('[data-prev]').addEventListener('click', function () { if (session.frozen()) return; session.cancelDelay(); if (depth) ask(positions[depth - 1], depth - 1); else input(); });
	}
	function compass(angle) {
		return '<div class="compass" aria-hidden="true"><svg viewBox="0 0 200 200"><circle cx="100" cy="100" r="78" class="c-ring"/><circle cx="100" cy="100" r="60" class="c-ring c-ring-in"/>' + [0, 90, 180, 270].map(function (d) { return '<path class="c-tick' + (d === angle ? ' on' : '') + '" d="M100 18v10" transform="rotate(' + d + ' 100 100)"/>'; }).join('') + '<text x="100" y="12" class="c-lab' + (angle === 0 ? ' on' : '') + '">исправить</text><text x="196" y="104" class="c-lab end' + (angle === 90 ? ' on' : '') + '">чужое</text><text x="100" y="198" class="c-lab' + (angle === 180 ? ' on' : '') + '">стыд</text><text x="4" y="104" class="c-lab start' + (angle === 270 ? ' on' : '') + '">прошлое</text><g class="c-needle" style="--a:' + angle + 'deg"><path d="M100 36l9 64-9 64-9-64z"/><path class="c-north" d="M100 36l9 64h-18z"/></g><circle cx="100" cy="100" r="5" class="c-pin"/></svg></div>';
	}
	function result(key) {
		var r = results[key];
		screen(compass(r.angle) + '<h2>' + esc(r.title) + '</h2>' + (situation ? '<p class="sit-line">' + esc(situation) + '</p>' : '') + '<p class="exw-lead">' + esc(r.text) + '</p>' + (r.task ? '<h3>' + esc(r.task) + '</h3>' + (r.opts ? '<div class="hint-chips">' + r.opts.map(function (text, i) { return '<button type="button" class="hint-chip" data-o="' + i + '">' + esc(text) + '</button>'; }).join('') + '</div>' : '') + '<label class="exw-sr" for="sp-step">' + esc(r.task) + '</label><textarea class="exw-field" id="sp-step" rows="3" maxlength="2000" placeholder="' + esc(r.ph) + '"></textarea>' : '') + '<div class="exw-actions">' + (key === 'shame' ? EXW.linkTo('self-compassion', 'Перейти к «Голосу поддержки»') : '') + '<button type="button" class="exw-btn exw-btn--block" data-done>Готово</button><button type="button" class="exw-btn exw-btn--link" data-prev>Назад</button></div>');
		var needle = q('.compass'); requestAnimationFrame(function () { requestAnimationFrame(function () { if (needle.isConnected) needle.classList.add('set'); }); });
		var field = q('textarea');
		if (field) { field.value = step || (r.opts ? '' : r.ph.slice(0, -1) + ' '); }
		host.querySelectorAll('[data-o]').forEach(function (button) { button.addEventListener('click', function () { if (!session.frozen()) { field.value = r.opts[Number(button.dataset.o)]; field.focus(); } }); });
		q('[data-prev]').addEventListener('click', function () { if (!session.frozen()) { step = field ? field.value : ''; ask(positions[positions.length - 1], positions.length - 1); } });
		q('[data-done]').addEventListener('click', function () {
			if (field && Array.from(field.value).length > 2000) { field.setCustomValidity('Сократи текст до 2000 символов.'); field.reportValidity(); return; }
			step = field ? field.value.trim() : '';
			session.finish({ situation: situation, answers: answers.slice(), result: key, step: step }).catch(function () {});
			root.querySelector('[data-sp-again]').hidden = false;
		});
	}
	function describe(data) { return results[data.state.result].title + (data.state.situation ? ' · ' + data.state.situation : ''); }
	function past(body, data) {
		var state = data.state, r = results[state.result]; body.innerHTML = compass(r.angle); body.querySelector('.compass').classList.add('set');
		EXW.supportText(body, 'h3', r.title); if (state.situation) EXW.supportText(body, 'p', state.situation, 'sit-line'); EXW.supportText(body, 'p', r.text);
		state.answers.forEach(function (answer, depth) {
			var index = 0; for (var i = 0; i < depth; i++) index = questions[index].a[state.answers[i]][1];
			EXW.supportText(body, 'h4', questions[index].q); EXW.supportText(body, 'p', questions[index].a[answer][0]);
		});
		if (state.step) { EXW.supportText(body, 'h4', r.task); EXW.supportText(body, 'p', state.step, 'sit-line'); }
	}
	session = EXW.supportSession(root, describe, past, start); start();
});
