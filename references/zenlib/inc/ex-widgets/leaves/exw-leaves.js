EXW.init('leaves', function (root) {
	'use strict';
	var q = function (s) { return root.querySelector(s); };
	var start = q('[data-lv-start]'), run = q('[data-lv-run]'), result = q('[data-lv-result]'), past = q('[data-lv-past]');
	var river = q('.lv-river'), input = q('[data-lv-input]'), retain = q('[data-lv-retain]'), save = q('[data-lv-save]');
	var status = q('[data-lv-status]'), note = q('[data-lv-note]'), hint = q('[data-lv-hint]');
	var changes = { easier: 'Стало легче', same: 'Без изменений', harder: 'Стало труднее', skip: 'Без оценки' };
	var active = false, paused = false, viewing = null, screen = 'start', blocked = false, hadAccount = false;
	var verifying = false, duration = 0, started = 0, last = performance.now(), ambient = 0, count = 0, empty = 0, texts = [];
	var data = null, sid = null, busy = false, queued = false, confirmed = false, durable = false, generation = 0;
	function detail(record) {
		return 'Листьев: ' + record.count + ' · ' + Math.floor(record.duration / 60) + ' мин ' + record.duration % 60 + ' сек · ' + changes[record.change];
	}
	function show() {
		start.hidden = viewing !== null || screen !== 'start';
		run.hidden = viewing !== null || screen !== 'run';
		result.hidden = viewing !== null || screen !== 'result';
		past.hidden = viewing === null;
		river.hidden = viewing !== null;
	}
	function setPaused(value) {
		paused = value; last = performance.now();
		q('[data-lv-pause]').textContent = value ? 'Продолжить' : 'Пауза';
		input.disabled = value || verifying || blocked;
		q('[data-lv-put]').disabled = value || verifying || blocked;
		q('[data-lv-empty]').disabled = value || verifying || blocked;
		hint.textContent = value ? 'Практика на паузе. Нажми «Продолжить», когда будешь готова.' : 'Если мысль вернётся, можно положить её снова.';
	}
	function clearLeaves() {
		q('[data-lv-leaves]').querySelectorAll('.lv-leaf').forEach(function (leaf) {
			if (leaf.getAnimations) leaf.getAnimations().forEach(function (animation) { animation.cancel(); });
		});
		q('[data-lv-leaves]').replaceChildren();
	}
	function reset() {
		generation++; active = false; data = null; sid = null; viewing = null; busy = false;
		queued = false; confirmed = false; durable = false; duration = 0; count = 0; empty = 0; texts = [];
		input.value = ''; note.value = ''; retain.checked = false; screen = 'start'; clearLeaves();
		status.textContent = 'Оценку можно пропустить.';
		q('[data-lv-input-status]').textContent = '';
		q('[data-lv-count]').textContent = 'Листьев: 0';
		q('.lv-note').open = false;
		q('[data-lv-past-texts]').replaceChildren();
		q('[data-lv-past-note]').textContent = '';
		q('[data-lv-past-detail]').textContent = '';
		q('[data-lv-past-privacy]').textContent = '';
		root.querySelectorAll('[data-lv-change]').forEach(function (button) { button.disabled = false; button.setAttribute('aria-pressed', 'false'); });
		note.disabled = false; save.disabled = false; q('[data-lv-again]').disabled = false;
		privacy(); setPaused(false); show();
	}
	function privacy() {
		q('[data-lv-privacy]').textContent = retain.checked ? 'В личной истории сохранятся время, количество листьев и введённые мысли.' : 'В историю попадут время и количество листьев. Тексты мыслей не сохраняются.';
	}
	function leaf(text, small) {
		var host = q('[data-lv-leaves]');
		while (host.children.length >= 12) {
			var first = host.firstElementChild;
			if (first.getAnimations) first.getAnimations().forEach(function (animation) { animation.cancel(); });
			first.remove();
		}
		var el = document.createElement('div');
		el.className = 'lv-leaf' + (small ? ' lv-leaf--ambient' : '');
		el.innerHTML = '<svg viewBox="0 0 170 100" aria-hidden="true"><path d="M5 50C38 8 126 6 165 48C127 94 40 94 5 50Z"/><path class="lv-vein" d="M9 50Q84 42 160 49"/></svg>';
		if (text) { var label = document.createElement('span'); label.textContent = text; el.appendChild(label); }
		el.style.top = (10 + Math.random() * 52) + '%';
		host.appendChild(el);
		var width = river.clientWidth || 320, size = small ? 54 : 170;
		el.animate([
			{ transform: 'translateX(-' + size + 'px) translateY(0) rotate(-6deg)' },
			{ transform: 'translateX(' + width / 2 + 'px) translateY(10px) rotate(4deg)', offset: .5 },
			{ transform: 'translateX(' + (width + size) + 'px) translateY(-8px) rotate(-3deg)' }
		], { duration: small ? 18000 : 14000, easing: 'linear' }).onfinish = function () { el.remove(); };
	}
	function place(text) {
		if (!active || paused || viewing !== null || verifying || blocked) return;
		if (count >= 200) { q('[data-lv-input-status]').textContent = 'В одном прохождении можно добавить 200 листьев. Заверши его и начни новое.'; return; }
		if (Array.from(text).length > 200) { q('[data-lv-input-status]').textContent = 'Сократи мысль до 200 символов.'; return; }
		if (text) { if (retain.checked) texts.push(text); } else empty++;
		count++; leaf(text, false);
		q('[data-lv-count]').textContent = 'Листьев: ' + count;
		q('[data-lv-input-status]').textContent = '';
		hint.textContent = count % 2 ? 'Не нужно прогонять мысль. Просто наблюдай.' : 'Если внимание ушло за мыслью, мягко вернись к реке.';
		EXW.vibrate(12);
	}
	function freeze(value) {
		save.disabled = value;
		note.disabled = value;
		root.querySelectorAll('[data-lv-change]').forEach(function (button) { button.disabled = value; });
		q('[data-lv-again]').disabled = busy || (queued && !durable && !confirmed);
	}
	root.addEventListener('exw:history-auth', function (event) {
		if (event.detail.auth) { hadAccount = true; return; }
		if (!hadAccount) return;
		blocked = true; reset();
		q('[data-lv-begin]').disabled = true; save.disabled = true;
		q('[data-lv-privacy]').textContent = 'Аккаунт изменился. Обнови страницу, чтобы продолжить.';
	});
	var history = EXW.history(root, detail);
	retain.addEventListener('change', privacy);
	q('[data-lv-begin]').addEventListener('click', function () {
		if (blocked || verifying) return;
		generation++; screen = 'run'; active = true; duration = 0; count = 0; empty = 0; texts = [];
		started = Math.floor(Date.now() / 1000); last = performance.now(); setPaused(false); show(); input.focus({ preventScroll: true });
	});
	q('[data-lv-put]').addEventListener('click', function () {
		var text = input.value.trim();
		if (!text) { input.focus(); return; }
		var before = count; place(text);
		if (count > before) { input.value = ''; input.focus({ preventScroll: true }); }
	});
	q('[data-lv-empty]').addEventListener('click', function () { place(''); });
	input.addEventListener('keydown', function (event) {
		if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); q('[data-lv-put]').click(); }
	});
	q('[data-lv-pause]').addEventListener('click', function () { if (active && !verifying && !blocked) setPaused(!paused); });
	q('[data-lv-end]').addEventListener('click', function () {
		if (!active || viewing !== null || verifying || blocked) return;
		if (input.value.trim()) { q('[data-lv-input-status]').textContent = 'В поле осталась мысль. Положи её на лист или очисти поле перед завершением.'; input.focus(); return; }
		active = false; screen = 'result'; sid = EXW.sessionId();
		var ended = Math.floor(Date.now() / 1000);
		data = { schema: 1, widget: 'leaves', started: started, ended: ended, duration: Math.min(ended - started, Math.floor(duration)), count: count, empty: empty, saveText: retain.checked, texts: texts.slice(), change: 'skip', note: '' };
		q('[data-lv-detail]').textContent = detail(data); show(); q('[data-lv-result-title]').focus({ preventScroll: true });
	});
	root.querySelectorAll('[data-lv-change]').forEach(function (button) {
		button.addEventListener('click', function () {
			if (!data || busy || queued || blocked) return;
			data.change = data.change === button.dataset.lvChange ? 'skip' : button.dataset.lvChange;
			root.querySelectorAll('[data-lv-change]').forEach(function (b) { b.setAttribute('aria-pressed', String(data.change === b.dataset.lvChange)); });
			q('[data-lv-detail]').textContent = detail(data);
		});
	});
	save.addEventListener('click', function () {
		if (!data || busy || queued || blocked || verifying) return;
		if (Array.from(note.value).length > 1000) { status.textContent = 'Сократи заметку до 1000 символов.'; return; }
		data.note = note.value.trim();
		var version = generation;
		busy = true; freeze(true); status.textContent = 'Сохраняем…';
		history.save(JSON.parse(JSON.stringify(data)), sid).then(function (reply) {
			if (version !== generation || blocked) return;
			queued = true; durable = reply.durable;
			if (!confirmed) status.textContent = durable ? 'Результат в очереди. После подключения появится в личной истории.' : 'Результат ожидает отправки. Оставь страницу открытой до подключения.';
		}).catch(function () {
			if (version === generation && !blocked) status.textContent = 'Для сохранения войди в аккаунт. Если соединение пропало, подключись и повтори.';
		}).finally(function () { if (version === generation && !blocked) { busy = false; freeze(queued); } });
	});
	root.addEventListener('exw:history-saved', function (event) {
		if (blocked || event.detail.sid !== sid) return;
		confirmed = true; status.textContent = 'Результат сохранён в личной истории.'; q('[data-lv-again]').disabled = busy;
	});
	root.addEventListener('exw:history-open', function (event) {
		var record = event.detail.data;
		if (blocked || !record || record.widget !== 'leaves') return;
		viewing = event.detail.id; last = performance.now();
		q('[data-lv-past-detail]').textContent = detail(record);
		q('[data-lv-past-note]').textContent = record.note;
		q('[data-lv-past-note]').hidden = !record.note;
		q('[data-lv-past-privacy]').textContent = record.saveText ? 'Листьев без слов: ' + record.empty : 'Тексты мыслей в этом прохождении не сохранялись. Листьев без слов: ' + record.empty;
		var list = q('[data-lv-past-texts]'); list.replaceChildren();
		record.texts.forEach(function (text) { var li = document.createElement('li'); li.textContent = text; list.appendChild(li); });
		show(); past.scrollIntoView({ behavior: 'smooth', block: 'start' }); q('[data-lv-past-title]').focus({ preventScroll: true });
	});
	function closePast() {
		viewing = null; last = performance.now(); show();
		q('[data-lv-past-texts]').replaceChildren(); q('[data-lv-past-note]').textContent = '';
		if (screen === 'run') input.focus({ preventScroll: true });
	}
	q('[data-lv-close]').addEventListener('click', closePast);
	root.addEventListener('exw:history-deleted', function (event) {
		if (viewing === event.detail.id) closePast();
		if (sid && event.detail.sid === sid) reset();
	});
	q('[data-lv-again]').addEventListener('click', function () { if (!blocked && !busy && (!queued || durable || confirmed)) reset(); });
	function verify() {
		if (blocked) return;
		verifying = true; q('[data-lv-begin]').disabled = true;
		if (active) setPaused(true);
		history.refresh().catch(function () {}).finally(function () {
			verifying = false; q('[data-lv-begin]').disabled = blocked;
			if (active) setPaused(true);
		});
	}
	document.addEventListener('visibilitychange', function () {
		last = performance.now();
		if (document.hidden) { if (active) setPaused(true); } else verify();
	});
	window.addEventListener('pagehide', function () { if (active) setPaused(true); });
	window.addEventListener('pageshow', function (event) { last = performance.now(); if (event.persisted) verify(); });
	function tick(now) {
		var elapsed = Math.max(0, Math.min(1, (now - last) / 1000)); last = now;
		if (!document.hidden && !verifying && viewing === null && !blocked) {
			if (active && !paused) duration += elapsed;
			ambient += elapsed;
			if (ambient >= 7) { ambient = 0; leaf('', true); }
		}
		requestAnimationFrame(tick);
	}
	leaf('', true); requestAnimationFrame(tick);
});
