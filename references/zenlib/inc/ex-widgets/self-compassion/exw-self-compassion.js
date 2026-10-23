EXW.init('self-compassion', function (root) {
	'use strict';
	var host = root.querySelector('[data-sp-host]'), esc = EXW.esc, session;
	var state = { critic: '', before: null, friend: '', after: null, savePhrase: false };
	var phrases = window.EXW_SUPPORT.phrases;
	function screen(html) { host.innerHTML = '<div class="sp-screen">' + html + '</div>'; }
	function q(selector) { return host.querySelector(selector); }
	function limits(field) {
		var valid = Array.from(field.value).length <= 2000; field.setCustomValidity(valid ? '' : 'Сократи текст до 2000 символов.');
		if (!valid) field.reportValidity(); return valid;
	}
	function start() {
		state = { critic: '', before: null, friend: '', after: null, savePhrase: false };
		root.querySelector('[data-sp-again]').hidden = true; critic();
	}
	function critic() {
		screen('<p class="sp-period">Шаг 1 из 3</p><h2>Что говорит внутренний критик?</h2><p class="exw-lead">Запиши его словами, как есть. Например: «Ничего у тебя не выходит» или «Все справляются, а ты нет».</p><label class="exw-sr" for="sp-critic">Слова внутреннего критика</label><textarea class="exw-field" id="sp-critic" rows="4" maxlength="2000"></textarea><h3>Насколько это задевает?</h3><div data-scale role="group" aria-label="Насколько задевает"></div><div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-next disabled>Дальше</button></div>');
		var field = q('textarea'), next = q('[data-next]'); field.value = state.critic;
		function update() { next.disabled = !field.value.trim() || state.before === null; }
		field.addEventListener('input', update);
		EXW.supportScale(q('[data-scale]'), state.before, function (value) { state.before = value; update(); }); update();
		next.addEventListener('click', function () {
			if (!session.begin() || !limits(field)) return;
			state.critic = field.value.trim(); friend();
		});
	}
	function friend() {
		screen('<p class="sp-period">Шаг 2 из 3</p><blockquote class="critic-quote">' + esc(state.critic) + '</blockquote><h2>Представь, что так о себе говорит близкий человек</h2><p class="exw-lead">Что ты ему ответишь? Можно начать с подсказки — нажми, и она добавится.</p><div class="hint-chips">' + phrases.map(function (text, i) { return '<button type="button" class="hint-chip" data-h="' + i + '">' + esc(text) + '</button>'; }).join('') + '</div><label class="exw-sr" for="sp-friend">Ответ другу</label><textarea class="exw-field" id="sp-friend" rows="5" maxlength="2000"></textarea><div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-next disabled>Дальше</button><button type="button" class="exw-btn exw-btn--link" data-prev>Назад</button></div>');
		var field = q('textarea'), next = q('[data-next]'); field.value = state.friend;
		function update() { next.disabled = !field.value.trim(); }
		field.addEventListener('input', update);
		host.querySelectorAll('[data-h]').forEach(function (button) {
			button.addEventListener('click', function () {
				if (session.frozen()) return;
				var text = (field.value.trim() ? field.value.trim() + ' ' : '') + phrases[Number(button.dataset.h)];
				if (Array.from(text).length > 2000) { field.setCustomValidity('Сократи текст перед добавлением фразы.'); field.reportValidity(); return; }
				field.setCustomValidity(''); field.value = text; button.classList.add('used'); update();
			});
		}); update();
		q('[data-prev]').addEventListener('click', function () { if (!session.frozen()) { state.friend = field.value; critic(); } });
		next.addEventListener('click', function () { if (!session.frozen() && limits(field)) { state.friend = field.value.trim(); read(); } });
	}
	function read() {
		screen('<p class="sp-period">Шаг 3 из 3</p><h2>Прочитай это медленно. Теперь — себе.</h2><div class="kind-card"><p>' + esc(state.friend) + '</p></div><div data-later hidden><h3>Насколько задевает теперь?</h3><div data-scale role="group" aria-label="Насколько задевает теперь"></div><p class="exw-lead" data-diff aria-live="polite"></p><div class="exw-actions"><button type="button" class="exw-btn exw-btn--ghost exw-btn--block" data-save>Сохранить фразу</button><button type="button" class="exw-btn exw-btn--block" data-done>Готово</button><button type="button" class="exw-btn exw-btn--link" data-prev>Назад</button></div></div>');
		EXW.supportScale(q('[data-scale]'), state.after, function (value) {
			if (session.frozen()) return;
			state.after = value; var delta = state.before - value;
			q('[data-diff]').textContent = delta > 0 ? 'Было ' + state.before + ', стало ' + value + '. Разница есть — и её сделал твой собственный голос.' : 'Было ' + state.before + ', стало ' + value + '. Так тоже бывает: иногда тёплые слова начинают действовать не сразу.';
		});
		session.defer(3.2, function () { var later = q('[data-later]'); if (later) { later.hidden = false; later.classList.add('rise'); } });
		function finish(retain) {
			state.savePhrase = retain;
			session.finish(state).then(function () { q('[data-save]').textContent = retain ? 'Фраза сохранится в твоих словах поддержки' : 'Готово'; }).catch(function () {});
			root.querySelector('[data-sp-again]').hidden = false;
		}
		q('[data-save]').addEventListener('click', function () { finish(true); });
		q('[data-done]').addEventListener('click', function () { finish(false); });
		q('[data-prev]').addEventListener('click', function () { if (!session.frozen()) { session.cancelDelay(); friend(); } });
	}
	function describe(data) { var s = data.state; return s.critic + ' · было ' + s.before + ', стало ' + (s.after === null ? 'без оценки' : s.after); }
	function past(body, data) {
		EXW.supportText(body, 'blockquote', data.state.critic, 'critic-quote');
		var card = document.createElement('div'); card.className = 'kind-card'; EXW.supportText(card, 'p', data.state.friend); body.appendChild(card);
		EXW.supportText(body, 'p', 'Было ' + data.state.before + ', стало ' + (data.state.after === null ? 'без оценки' : data.state.after));
	}
	session = EXW.supportSession(root, describe, past, start); start();
});
