EXW.init('depression', function (root) {
	'use strict';
	var data = window.EXW_DEPRESSION, support = window.EXWSupport;
	var quiz = root.querySelector('[data-dp-quiz]'), result = root.querySelector('[data-dp-result]'), chat = root.querySelector('[data-dp-chat]'), options = root.querySelector('[data-dp-options]');
	var answers, impact, sleep, movement, selected, index, started, sid, payload, closed, synced, saving, archive = null, timer = null, blocked = false, parked = false, run = 0;
	var actions = data.actions, plan = null, planBusy = false, planOp = null, display = null, savedText = '';
	var knownAuth = false, draftChecked = false;
	var history = EXW.history(root, function (p) { var s = p.answers.reduce(function (a, b) { return a + b; }, 0); return s + ' из 27 · ' + level(s).title; });
	function el(tag, text, cls) { var n = document.createElement(tag); if (text !== undefined) n.textContent = text; if (cls) n.className = cls; return n; }
	function button(name) { return root.querySelector('[data-dp-' + name + ']'); }
	function level(score) { return data.levels.find(function (x) { return score <= x.max; }); }
	function steps() {
		var list = data.questions.map(function (q, i) { return { key: i, q: q, opts: data.options, value: answers[i] }; });
		list.push({ key: 'impact', q: 'Насколько эти трудности мешали тебе работать, заниматься домашними делами или общаться с людьми?', opts: data.impact, value: impact });
		if (answers[2] > 0) list.push({ key: 'sleep', q: 'Что происходило со сном чаще? Можно пропустить.', opts: data.sleep, value: sleep === null ? 3 : sleep });
		if (answers[7] > 0) list.push({ key: 'movement', q: 'Что было заметнее? Можно пропустить.', opts: data.movement, value: movement === null ? 3 : movement });
		return list;
	}
	function persist() {
		if (blocked || !knownAuth) return;
		history.writeDraft({ instrument: 'phq9-ru-2023', answers: answers, impact: impact, sleep: sleep, movement: movement, selected: selected, index: index, started: started, sid: sid, payload: payload, closed: closed });
	}
	function restoreDraft() {
		if (draftChecked) return; draftChecked = true;
		var d = history.readDraft();
		if (!d || d.instrument !== 'phq9-ru-2023' || !Array.isArray(d.answers) || d.answers.length !== 9 || !d.answers.every(function (v) { return v === null || Number.isInteger(v) && v >= 0 && v <= 3; }) || !Number.isInteger(d.started) || d.started > Date.now() / 1000 || Date.now() / 1000 - d.started > 86400 || typeof d.sid !== 'string' || !/^[a-f0-9-]{36}$/.test(d.sid) || !Number.isInteger(d.index) || d.index < 0 || d.index > 11 || ![null, 0, 1, 2, 3].includes(d.impact) || ![null, 0, 1, 2].includes(d.sleep) || ![null, 0, 1, 2].includes(d.movement) || !Array.isArray(d.selected) || !d.selected.every(function (k) { return Object.hasOwn(actions, k); })) return;
		if (d.answers[2] === 0 && d.sleep !== null || d.answers[7] === 0 && d.movement !== null) return;
		var p = d.payload;
		if (d.closed && (!p || p.schema !== 1 || p.widget !== 'depression' || p.instrument !== d.instrument || p.started !== d.started || !Number.isInteger(p.ended) || p.ended < p.started || p.ended > Date.now() / 1000 + 300 || p.ended - p.started > 86400 || JSON.stringify(p.answers) !== JSON.stringify(d.answers) || JSON.stringify(p.selected) !== JSON.stringify(d.selected) || p.impact !== d.impact || p.sleep !== d.sleep || p.movement !== d.movement || d.answers.includes(null) || d.impact === null)) return;
		answers = d.answers; impact = d.impact; sleep = d.sleep; movement = d.movement; selected = Array.from(new Set(d.selected)); index = d.index; started = d.started; sid = d.sid; closed = !!d.closed; payload = p && closed ? p : null; synced = false;
		if (answers.every(function (v) { return v !== null; }) && impact !== null && (closed || index + 1 >= steps().length)) showResult(); else showQuestion();
	}
	function fresh() {
		clearTimeout(timer); run++; answers = Array(9).fill(null); impact = null; sleep = movement = null; selected = []; index = 0; started = Math.floor(Date.now() / 1000); sid = EXW.sessionId(); payload = null; closed = synced = saving = false; archive = null; planBusy = false; planOp = null; savedText = ''; showQuestion(); persist();
	}
	function showQuestion() {
		clearTimeout(timer); archive = null; quiz.hidden = false; result.hidden = true; chat.replaceChildren(); options.replaceChildren();
		var list = steps(); index = Math.min(index, list.length - 1);
		chat.appendChild(el('div', 'Отмечай, как часто это беспокоило тебя за последние две недели.', 'dp-message'));
		list.slice(0, index + 1).forEach(function (item, i) {
			var q = el('div', item.q, 'dp-message' + (i === index ? ' is-current' : '')); if (i === index) { q.tabIndex = -1; q.setAttribute('role', 'heading'); q.setAttribute('aria-level', '3'); } chat.appendChild(q);
			if (i < index && item.value !== null) { var b = el('button', item.opts[item.value], 'dp-reply'); b.type = 'button'; b.setAttribute('aria-label', 'Изменить ответ: ' + item.opts[item.value]); b.addEventListener('click', function () { if (blocked || saving || closed) return; index = i; showQuestion(); }); chat.appendChild(b); }
		});
		var current = list[index];
		current.opts.forEach(function (label, value) {
			var b = el('button', label); b.type = 'button'; b.disabled = blocked || closed; b.setAttribute('aria-pressed', String(current.value === value));
			b.addEventListener('click', function () {
				if (blocked || closed || saving || timer) return;
				if (typeof current.key === 'number') { answers[current.key] = value; if (current.key === 2 && value === 0) sleep = null; if (current.key === 7 && value === 0) movement = null; }
				else if (current.key === 'impact') impact = value; else if (current.key === 'sleep') sleep = value === 3 ? null : value; else movement = value === 3 ? null : value;
				persist();
				options.querySelectorAll('button').forEach(function (x) { x.disabled = true; x.setAttribute('aria-pressed', String(x === b)); }); EXW.vibrate(8);
				timer = setTimeout(function () { timer = null; if (index + 1 >= steps().length) showResult(); else { index++; showQuestion(); persist(); } }, 350);
			}); options.appendChild(b);
		});
		root.querySelector('[data-dp-progress]').style.width = (index / list.length * 100) + '%';
		root.querySelector('[data-dp-step]').textContent = typeof current.key === 'number' ? 'Вопрос ' + (current.key + 1) + ' из 9' : current.key === 'impact' ? 'Как это влияло на день' : 'Уточнение для твоего плана';
		var focus = chat.querySelector('.is-current'); if (focus) focus.focus({ preventScroll: true }); chat.scrollTo && chat.scrollTo({ top: chat.scrollHeight, behavior: 'smooth' });
	}
	function recommendations(p) {
		var a = p.answers, ranks = {}; Object.keys(actions).forEach(function (key) { ranks[key] = 0; });
		function add(keys, weight) { keys.forEach(function (key) { ranks[key] += weight; }); }
		add(['routine', 'water', 'comfort'], 1);
		add(['pleasant', 'music', 'walk'], a[0] * 3); add(['load', 'write', 'comfort'], a[1] * 3);
		if (p.sleep === 1) add(['wake', 'walk'], a[2] * 4); else if (p.sleep === 2) add(['wake', 'sleep'], a[2] * 4); else add(['sleep'], a[2] * 4);
		add(['routine', 'water', 'start'], a[3] * 3); add(['food'], a[4] * 5); add(['kind', 'write'], a[5] * 4); add(['load', 'start'], a[6] * 3);
		if (p.movement === 0) add(['move', 'music'], a[7] * 3); else if (p.movement === 1) add(['ground', 'comfort'], a[7] * 3); else add(['ground'], a[7] * 2);
		if (p.impact >= 2 || a.reduce(function (s, v) { return s + v; }, 0) >= 15) add(['load', 'routine', 'food', 'water'], 5);
		return Object.keys(actions).sort(function (a, b) { return ranks[b] - ranks[a]; });
	}
	function currentData() { return { schema: 1, widget: 'depression', instrument: 'phq9-ru-2023', started: started, ended: Math.floor(Date.now() / 1000), answers: answers.slice(), impact: impact, sleep: sleep, movement: movement, selected: selected.slice() }; }
	function controls() {
		button('save').hidden = !!archive || closed; button('save').disabled = saving || blocked;
		button('edit').hidden = !!archive || closed; button('edit').disabled = saving || !!payload || blocked;
		button('new').disabled = saving || blocked; button('resume').hidden = !archive;
		button('plan').disabled = blocked || planBusy || saving || !(archive || synced) || !display || !display.selected.length || !plan;
		button('plan').textContent = plan && plan.items.length ? 'Обновить план на главной' : 'Сохранить план на главную';
		root.querySelectorAll('[data-dp-select]').forEach(function (input) { input.disabled = !!archive || closed || saving || blocked; });
	}
	function applySupport(reply) {
		if (!reply.auth || blocked) return;
		actions = reply.actions; plan = reply.plan;
		root.querySelectorAll('[data-dp-select]').forEach(function (input) { var art = input.parentElement.querySelector('.sp-art'); if (art) art.replaceWith(support.art(actions[input.dataset.dpSelect])); });
		controls();
	}
	function showResult(item) {
		clearTimeout(timer); timer = null; archive = item || null; quiz.hidden = true; result.hidden = false;
		display = item ? item.data : (payload || currentData());
		var score = display.answers.reduce(function (s, v) { return s + v; }, 0), lvl = level(score);
		root.querySelector('[data-dp-score]').textContent = score; root.querySelector('[data-dp-title]').textContent = lvl.title; root.querySelector('[data-dp-text]').textContent = lvl.text;
		var ring = root.querySelector('.dp-ring'), arc = root.querySelector('.dp-ring-value'); ring.setAttribute('aria-label', score + ' из 27. ' + lvl.title); arc.style.strokeDashoffset = '502.655';
		requestAnimationFrame(function () { requestAnimationFrame(function () { arc.style.strokeDashoffset = String(502.655 * (1 - score / 27)); }); });
		var date = root.querySelector('[data-dp-date]'); date.hidden = !item; date.textContent = item ? item.date : '';
		var rank = recommendations(display), count = score >= 15 || display.impact >= 2 ? 3 : 4;
		var main = root.querySelector('[data-dp-recs]'), more = root.querySelector('[data-dp-more]'); main.replaceChildren(); more.replaceChildren();
		rank.forEach(function (key, i) {
			var action = actions[key], card = el('div', undefined, 'sp-card'), label = el('label', undefined, 'sp-choice'), input = el('input'); input.type = 'checkbox'; input.dataset.dpSelect = key; input.checked = display.selected.indexOf(key) !== -1;
			var text = el('span', undefined, 'sp-text'); text.append(el('b', action.title), el('small', action.tip)); label.append(input, support.art(action), text); card.appendChild(label);
			var url = action.url || EXW.links[action.practice]; if (url) { var link = el('a', 'Открыть практику', 'sp-link'); link.href = url; card.appendChild(link); }
			input.addEventListener('change', function () { if (closed || archive || blocked) return; selected = input.checked ? selected.concat(key) : selected.filter(function (x) { return x !== key; }); display.selected = selected.slice(); persist(); controls(); });
			(i < count || input.checked ? main : more).appendChild(card);
		});
		var box = root.querySelector('[data-dp-answers]'); box.replaceChildren(); data.questions.forEach(function (q, i) { var p = el('p'); p.append(el('strong', q), document.createTextNode(data.options[display.answers[i]])); box.appendChild(p); });
		box.appendChild(el('p', 'Влияние на день: ' + data.impact[display.impact]));
		if (display.sleep !== null) box.appendChild(el('p', 'Сон: ' + data.sleep[display.sleep])); if (display.movement !== null) box.appendChild(el('p', 'Движение: ' + data.movement[display.movement]));
		root.querySelector('[data-dp-status]').textContent = item ? '' : savedText;
		root.querySelector('[data-dp-confirm]').hidden = true; root.querySelector('[data-dp-plan-status]').textContent = '';
		controls(); root.querySelector('[data-dp-title]').focus({ preventScroll: true });
		var token = run; support.load().then(function (reply) { if (token !== run || blocked) return; applySupport(reply); }).catch(function () { if (token === run) root.querySelector('[data-dp-plan-status]').textContent = 'Для плана на главной нужно подключение к сети.'; });
	}
	button('save').addEventListener('click', function () {
		if (saving || closed || archive || blocked) return;
		if (!payload) payload = currentData(); saving = true; controls(); var token = run;
		history.save(payload, sid).then(function (reply) { if (token !== run) return; closed = true; savedText = synced ? 'Результат сохранён.' : reply.durable ? 'Результат сохранён на устройстве. План можно отправить на главную после синхронизации.' : 'Отправляем результат. Оставь страницу открытой до подтверждения.'; }).catch(function () { if (token === run) savedText = 'Не удалось сохранить результат. Подключись к сети и повтори сохранение.'; }).finally(function () { if (token !== run) return; saving = false; persist(); root.querySelector('[data-dp-status]').textContent = savedText; controls(); });
	});
	function publish() {
		if (planBusy || blocked || !display || !display.selected.length || !plan) return;
		var targetSid = archive ? archive.sid : sid, token = run;
		if (!planOp || planOp.sid !== targetSid) planOp = { mode: 'from-test', sid: targetSid, practice: window.EXW_HISTORY.practice, revision: plan.revision, mutation: support.id() };
		planBusy = true; controls(); root.querySelector('[data-dp-plan-status]').textContent = 'Сохраняю план…';
		support.save(planOp).then(function (reply) { if (token !== run || blocked) return; plan = reply.plan; planOp = null; root.querySelector('[data-dp-confirm]').hidden = true; root.querySelector('[data-dp-plan-status]').textContent = 'План сохранён в начале экрана «Я» на главной.'; }).catch(function (error) {
			if (token !== run || blocked) return;
			if (error.message === 'conflict') { planOp = null; support.load().then(function (reply) { if (token !== run || blocked) return; plan = reply.plan; controls(); }); root.querySelector('[data-dp-confirm]').hidden = true; root.querySelector('[data-dp-plan-status]').textContent = 'План изменился. Нажми «Обновить план на главной» ещё раз, если хочешь заменить его.'; }
			else root.querySelector('[data-dp-plan-status]').textContent = 'Не удалось сохранить план. Подключись к сети и попробуй ещё раз.';
		}).finally(function () { if (token === run) { planBusy = false; controls(); } });
	}
	button('plan').addEventListener('click', function () { if (plan && plan.items.length) { root.querySelector('[data-dp-confirm]').hidden = false; button('cancel').focus(); } else publish(); });
	button('replace').addEventListener('click', publish); button('cancel').addEventListener('click', function () { root.querySelector('[data-dp-confirm]').hidden = true; });
	button('edit').addEventListener('click', function () { if (payload || blocked) return; index = 0; showQuestion(); });
	button('new').addEventListener('click', function () { if (!saving && !blocked) fresh(); });
	button('resume').addEventListener('click', function () { if (blocked) return; if (answers.every(function (x) { return x !== null; }) && impact !== null) showResult(); else showQuestion(); });
	root.addEventListener('exw:history-open', function (event) { if (blocked || saving || planBusy) return; run++; showResult(event.detail); });
	root.addEventListener('exw:history-loaded', function (event) { if (event.detail.items.some(function (item) { return item.sid === sid; })) { synced = true; closed = true; controls(); } });
	root.addEventListener('exw:history-deleted', function (event) { if (archive && archive.id === event.detail.id) button('resume').click(); if (event.detail.sid === sid) { synced = false; controls(); } });
	root.addEventListener('exw:history-saved', function (event) { if (event.detail.sid !== sid || blocked) return; synced = true; savedText = 'Результат сохранён.'; if (!archive) root.querySelector('[data-dp-status]').textContent = savedText; controls(); });
	function clearPrivate() {
		clearTimeout(timer); run++; blocked = true; answers = Array(9).fill(null); selected = []; payload = display = archive = plan = planOp = null; chat.replaceChildren(); options.replaceChildren(); result.hidden = true; quiz.hidden = false; chat.appendChild(el('p', 'Аккаунт изменился. Обнови страницу.')); root.querySelector('[data-dp-recs]').replaceChildren(); root.querySelector('[data-dp-more]').replaceChildren(); root.querySelector('[data-dp-answers]').replaceChildren();
	}
	root.addEventListener('exw:history-auth', function (event) { if (event.detail.auth) { knownAuth = true; restoreDraft(); } else if (knownAuth) clearPrivate(); });
	window.addEventListener('exw:support-auth', function (event) { if (event.detail.changed) clearPrivate(); });
	window.addEventListener('pagehide', function () { persist(); clearTimeout(timer); timer = null; saving = planBusy = false; parked = true; quiz.hidden = result.hidden = true; run++; });
	function recover() { if (!parked || blocked) return; Promise.all([support.load(), history.refresh()]).then(function (replies) { var reply = replies[0]; if (blocked) return; if (!reply.auth && knownAuth) { clearPrivate(); return; } parked = false; if (Math.floor(Date.now() / 1000) - started > 86400) fresh(); else if (archive) showResult(archive); else if (answers.every(function (x) { return x !== null; }) && impact !== null && index + 1 >= steps().length) showResult(); else showQuestion(); }).catch(function () { if (blocked) return; quiz.hidden = false; chat.replaceChildren(); options.replaceChildren(); chat.appendChild(el('p', 'Подключись к сети, чтобы продолжить тест после возвращения.')); }); }
	window.addEventListener('pageshow', recover);
	window.addEventListener('online', recover);
	support.load().then(applySupport).catch(function () {});
	fresh();
});
