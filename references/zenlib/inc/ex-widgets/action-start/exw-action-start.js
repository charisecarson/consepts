EXW.init('action-start', function (root) {
	'use strict';
	var q = function (s) { return root.querySelector(s); };
	var all = function (s) { return root.querySelectorAll(s); };
	var task = q('#as-task'), own = q('#as-own'), step = q('#as-step'), note = q('#as-note'), status = q('[data-as-status]');
	var plant = q('.fp-plant'), stem = q('.fp-stem'), length = stem.getTotalLength ? stem.getTotalLength() : 160;
	var modes = { start: 'Начать дело', focus: 'Фокус-сессия' }, methods = { tiny: 'Маленький шаг', ten: 'Всего 10 минут', count: 'Отсчёт', focus: 'Фокус' };
	var outcomes = { begun: 'Начала', done: 'Сделала намеченное', notyet: 'Пока не получилось' }, reasons = {};
	all('[data-as-reason]').forEach(function (b) { reasons[b.dataset.asReason] = b.textContent; });
	var mode = 'start', screen = 'choose', method = '', minutes = 25, runMinutes = 0, outcome = '', selected = [];
	var started = 0, duration = 0, work = 0, countdown = 0, breakTime = 0, last = performance.now();
	var active = false, paused = false, viewing = null, blocked = false, verifying = false, hadAccount = false;
	var sid = null, data = null, busy = false, queued = false, durable = false, confirmed = false, generation = 0;
	var circle = 2 * Math.PI * 88;
	q('.as-progress').style.strokeDasharray = String(circle); stem.style.strokeDasharray = String(length);
	function fmt(s) { s = Math.max(0, Math.ceil(s)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); }
	function detail(record) { return modes[record.mode] + ' · ' + methods[record.method] + ' · ' + fmt(record.work) + ' · ' + outcomes[record.outcome]; }
	function grow(p) {
		stem.style.strokeDashoffset = length * (1 - (.12 + .88 * p));
		all('[data-at]').forEach(function (part) { part.classList.toggle('is-on', p >= Number(part.dataset.at)); });
		plant.classList.toggle('is-bloom', p >= 1);
	}
	function show(name) {
		if (name) screen = name;
		last = performance.now();
		all('[data-as-screen]').forEach(function (el) { el.hidden = el.dataset.asScreen !== screen; });
		q('[data-as-current]').hidden = viewing !== null;
		q('[data-as-past]').hidden = viewing === null;
		q('.as-modes').hidden = viewing !== null || screen !== 'choose';
		q('[data-as-plant]').hidden = mode !== 'focus' || screen === 'choose'; q('.as-path').hidden = mode === 'focus' && screen !== 'choose';
		q('[data-as-task-label]').hidden = screen === 'task' || screen === 'choose'; q('[data-as-task-label]').textContent = task.value.trim();
		q('[data-as-step-label]').hidden = method !== 'tiny' || screen !== 'run'; q('[data-as-step-label]').textContent = step.value.trim();
		q('[data-as-focus-settings]').hidden = mode !== 'focus';
		q('[data-as-act="task-next"]').textContent = mode === 'focus' ? 'Посадить и начать' : 'Дальше';
		q('[data-as-act="break"]').hidden = mode !== 'focus';
		q('.as-clock').classList.toggle('as-clock--plain', mode === 'focus' || !runMinutes || countdown > 0);
		var points = [[12, 40], [85, 22], [160, 36], [235, 49.6], [308, 28]];
		var point = points[{ choose: 0, task: 0, reason: 1, method: 2, tiny: 2, run: 3, result: 4, saved: 4 }[screen] || 0];
		q('.as-walker').style.transform = 'translate(' + point[0] + 'px, ' + point[1] + 'px)';
		all('[data-as-mode]').forEach(function (b) { b.disabled = busy || (queued && !durable && !confirmed) || blocked || verifying; });
		q('[data-as-current]').inert = blocked || verifying || busy;
		plant.classList.toggle('is-grow', mode === 'focus' && screen === 'run');
		plant.classList.toggle('is-paused', paused || viewing !== null);
		q('[data-as-act="again"]').disabled = queued && !durable && !confirmed;
		q('[data-as-act="break"]').disabled = queued && !durable && !confirmed;
	}
	function pause(value) {
		paused = value; last = performance.now();
		q('[data-as-act="pause"]').textContent = value ? 'Продолжить' : 'Пауза';
		q('[data-as-act="break-pause"]').textContent = value ? 'Продолжить' : 'Пауза';
		plant.classList.toggle('is-paused', value);
		q('[data-as-message]').textContent = value ? 'Пауза. Продолжи, когда будешь готова.' : 'Сейчас только этот шаг. Можно сделать немного.';
	}
	function reset(nextMode) {
		generation++; mode = nextMode || mode; screen = nextMode ? 'task' : 'choose'; method = ''; outcome = ''; selected = [];
		started = 0; duration = 0; work = 0; countdown = 0; runMinutes = 0; breakTime = 0; active = false; viewing = null;
		sid = null; data = null; busy = false; queued = false; durable = false; confirmed = false;
		task.value = own.value = step.value = note.value = ''; status.textContent = '';
		own.hidden = q('[data-as-own-label]').hidden = true;
		q('[data-as-act="own"]').setAttribute('aria-expanded', 'false');
		all('[data-as-reason], [data-as-outcome]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); b.classList.remove('is-on'); });
		q('[data-as-past-content]').replaceChildren(); grow(0); pause(false); show();
	}
	function begin() { if (!started) { started = Math.floor(Date.now() / 1000); active = true; } }
	function valid(field) { if (!field.value.trim()) { status.textContent = field === task ? 'Запиши дело, которое хочешь начать.' : 'Запиши конкретный маленький шаг.'; field.focus(); return false; } return true; }
	function run(selectedMethod, min) {
		begin(); method = selectedMethod; runMinutes = min; work = 0; countdown = selectedMethod === 'count' ? 5 : 0;
		outcome = ''; all('[data-as-outcome]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); b.classList.remove('is-on'); }); grow(0); pause(false); status.textContent = ''; show('run'); renderTime();
	}
	function renderTime() {
		q('[data-as-time]').textContent = countdown > 0 ? String(Math.ceil(countdown)) : (runMinutes ? fmt(runMinutes * 60 - work) : 'Начинай');
		q('[data-as-act="finish-run"]').textContent = countdown > 0 ? 'К итогу' : (runMinutes ? 'К итогу' : 'Начала');
		var p = runMinutes ? Math.max(0, Math.min(1, work / (runMinutes * 60))) : 0;
		q('.as-progress').style.strokeDashoffset = circle * (1 - p);
		if (mode === 'focus') grow(p);
	}
	function result() { countdown = 0; show('result'); q('[data-as-detail]').textContent = modes[mode] + ' · ' + methods[method] + ' · ' + fmt(work); }
	function finishSave() {
		if (!outcome) { status.textContent = 'Выбери, что получилось.'; return; }
		if (busy || queued || blocked || verifying) return;
		if (Array.from(task.value.trim()).length > 500 || Array.from(step.value.trim()).length > 500 || Array.from(own.value.trim()).length > 200 || Array.from(note.value.trim()).length > 1000) { status.textContent = 'Сократи дело и шаг до 500 символов, свой смысл до 200, заметку до 1000.'; return; }
		var ended = Math.floor(Date.now() / 1000), version = generation;
		data = { schema: 1, widget: 'action-start', started: started, ended: ended, duration: Math.min(ended - started, Math.floor(duration)), mode: mode, task: task.value.trim(), reasons: mode === 'start' ? selected.slice() : [], ownReason: mode === 'start' && !own.hidden ? own.value.trim() : '', method: method, step: method === 'tiny' ? step.value.trim() : '', minutes: runMinutes, work: Math.min(Math.floor(work), Math.floor(duration), ended - started), outcome: outcome, note: note.value.trim() };
		sid = sid || EXW.sessionId(); busy = true; status.textContent = 'Сохраняем…'; show();
		history.save(JSON.parse(JSON.stringify(data)), sid).then(function (reply) {
			if (version !== generation || blocked) return;
			queued = true; durable = reply.durable; active = false;
			q('[data-as-saved-detail]').textContent = detail(data);
			if (!confirmed) status.textContent = durable ? 'Результат в очереди. Он появится в истории после подключения.' : 'Оставь страницу открытой до отправки результата.';
			show('saved');
		}).catch(function () {
			if (version === generation && !blocked) status.textContent = 'Для сохранения войди в аккаунт. При потере связи подключись и повтори.';
		}).finally(function () { if (version === generation && !blocked) { busy = false; show(); } });
	}
	root.addEventListener('exw:history-auth', function (e) {
		if (e.detail.auth) { hadAccount = true; return; }
		if (hadAccount) { blocked = true; reset(); status.textContent = 'Аккаунт изменился. Обнови страницу.'; }
	});
	var history = EXW.history(root, detail);
	root.addEventListener('click', function (e) {
		var b = e.target.closest('button'); if (!b || !root.contains(b) || blocked || verifying || busy || viewing !== null && b.dataset.asAct !== 'close-past') return;
		if (b.dataset.asMode) { if (b.dataset.asMode === mode && task.value.trim() && !queued) { show('task'); return; } if (queued && !durable && !confirmed) return; if (task.value.trim() && screen !== 'saved' && !window.confirm('Начать другой режим? Текущие ответы будут очищены.')) return; reset(b.dataset.asMode); return; }
		if (b.dataset.asMin) { minutes = Number(b.dataset.asMin); all('[data-as-min]').forEach(function (el) { el.classList.toggle('is-on', el === b); el.setAttribute('aria-pressed', String(el === b)); }); return; }
		if (b.dataset.asReason) { var key = b.dataset.asReason, i = selected.indexOf(key); if (i >= 0) selected.splice(i, 1); else selected.push(key); b.setAttribute('aria-pressed', String(i < 0)); b.classList.toggle('is-on', i < 0); return; }
		if (b.dataset.asMethod) { method = b.dataset.asMethod; if (method === 'tiny') show('tiny'); else run(method, method === 'ten' ? 10 : 0); return; }
		if (b.dataset.asOutcome) { outcome = b.dataset.asOutcome; all('[data-as-outcome]').forEach(function (el) { el.setAttribute('aria-pressed', String(el === b)); el.classList.toggle('is-on', el === b); }); return; }
		switch (b.dataset.asAct) {
			case 'choose-mode': pause(true); show('choose'); break;
			case 'task-next': if (valid(task)) { begin(); status.textContent = ''; if (mode === 'focus') run('focus', minutes); else show('reason'); } break;
			case 'own': own.hidden = !own.hidden; q('[data-as-own-label]').hidden = own.hidden; b.setAttribute('aria-expanded', String(!own.hidden)); if (!own.hidden) own.focus(); break;
			case 'reason-skip': selected = []; own.value = ''; own.hidden = q('[data-as-own-label]').hidden = true; q('[data-as-act="own"]').setAttribute('aria-expanded', 'false'); all('[data-as-reason]').forEach(function (el) { el.setAttribute('aria-pressed', 'false'); el.classList.remove('is-on'); }); show('method'); break;
			case 'reason-next': show('method'); break;
			case 'back-task': show('task'); break;
			case 'back-reason': show('reason'); break;
			case 'back-method': show('method'); break;
			case 'tiny-timer': if (valid(step)) run('tiny', 2); break;
			case 'tiny-free': if (valid(step)) run('tiny', 0); break;
			case 'pause': pause(!paused); break;
			case 'finish-run': result(); break;
			case 'edit': case 'edit-result': pause(true); sid = null; show('task'); break;
			case 'save': finishSave(); break;
			case 'again': if (!queued || durable || confirmed) reset(); break;
			case 'break': if (!queued || durable || confirmed) { breakTime = 300; pause(false); show('break'); } break;
			case 'break-pause': pause(!paused); break;
			case 'break-end': show('saved'); break;
			case 'close-past': viewing = null; q('[data-as-past-content]').replaceChildren(); show(); break;
		}
	});
	root.addEventListener('exw:history-saved', function (e) { if (!blocked && e.detail.sid === sid) { confirmed = true; status.textContent = 'Результат сохранён в личной истории.'; show(); } });
	root.addEventListener('exw:history-open', function (e) {
		var r = e.detail.data; if (blocked || !r || r.widget !== 'action-start') return;
		viewing = e.detail.id; var host = q('[data-as-past-content]'); host.replaceChildren();
		[r.task, detail(r), r.step, r.reasons.map(function (key) { return reasons[key]; }).concat(r.ownReason ? [r.ownReason] : []).join(' · '), r.note].filter(Boolean).forEach(function (text) { var p = document.createElement('p'); p.textContent = text; host.appendChild(p); });
		show(); q('[data-as-past]').scrollIntoView({ behavior: 'smooth', block: 'start' });
	});
	root.addEventListener('exw:history-deleted', function (e) { if (viewing === e.detail.id) { viewing = null; q('[data-as-past-content]').replaceChildren(); show(); } if (sid && sid === e.detail.sid) reset(); });
	function verify() {
		if (blocked) return; verifying = true; pause(true); show();
		history.refresh().catch(function () {}).finally(function () { verifying = false; if (!blocked) show(); });
	}
	document.addEventListener('visibilitychange', function () { last = performance.now(); if (document.hidden) pause(true); else verify(); });
	window.addEventListener('pagehide', function () { pause(true); });
	window.addEventListener('pageshow', function (e) { last = performance.now(); if (e.persisted) verify(); });
	function tick(now) {
		var dt = Math.max(0, Math.min(1, (now - last) / 1000)); last = now;
		if (!document.hidden && !blocked && !verifying && viewing === null && !busy) {
			if (active && (screen !== 'run' || !paused)) duration += dt;
			if (screen === 'run' && !paused) {
				if (countdown > 0) { countdown = Math.max(0, countdown - dt); if (!countdown) { q('.as-clock').classList.add('as-clock--plain'); q('[data-as-message]').textContent = 'Начинай. Сейчас только это действие.'; EXW.vibrate(30); } }
				else { work += dt; if (runMinutes && work >= runMinutes * 60) { work = runMinutes * 60; if (mode === 'start' || q('[data-as-sound]').checked) EXW.chime(); EXW.vibrate(60); result(); } }
				renderTime();
			}
			if (screen === 'break' && !paused) { breakTime = Math.max(0, breakTime - dt); q('[data-as-break-time]').textContent = fmt(breakTime); if (!breakTime) { if (q('[data-as-sound]').checked) EXW.chime(); show('saved'); } }
		}
		requestAnimationFrame(tick);
	}
	reset(); requestAnimationFrame(tick);
});
