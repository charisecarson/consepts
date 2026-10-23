EXW.init('thought-sort', function (root) {
	'use strict';
	var S = EXW.screens(root), esc = EXW.esc, groups = window.EXW_THOUGHT_SORT;
	var $ = function (selector) { return root.querySelector(selector); };
	var $$ = function (selector) { return Array.prototype.slice.call(root.querySelectorAll(selector)); };
	var form = $('[data-th-form]'), input = $('#th-input'), area = $('.zn-rich__area');
	var answers = {}, items = [], cur = 0, back = false, screen = 'setup', result, sid, started, active = 0, last = null;
	var saved = false, confirmed = false, busy = false, generation = 0, hadAuth = false, suspended = false, past = null, correction = false, base = null;
	var rankU = { today: 0, soon: 1, week: 2, later: 3, none: 4 }, rankI = { high: 0, mid: 1, low: 2 };
	var quads = [['do', 'Делать сейчас', 'важно и срочно'], ['plan', 'Запланировать', 'важно, но не горит'], ['quick', 'Быстро закрыть', 'срочно, но не так важно'], ['drop', 'Не тратить силы', 'не срочно и не так важно'], ['out', 'Не в моей власти', 'на это не повлиять — можно отпустить']];
	function plural(n) { var m = n % 100, d = n % 10; return n + ' ' + (m > 10 && m < 20 ? 'мыслей' : d === 1 ? 'мысль' : d > 1 && d < 5 ? 'мысли' : 'мыслей'); }
	function running() { return !document.hidden && !suspended && !past && screen !== 'result' && input.value.trim() !== ''; }
	function clock() { var now = performance.now(); if (last !== null && running()) active += Math.max(0, now - last) / 1000; last = running() ? now : null; }
	function show(name) { clock(); screen = name; S.show(name); last = running() ? performance.now() : null; }
	function parse() { return input.value.split(/\r?\n/).map(function (line) { return line.trim(); }).filter(Boolean); }
	function refreshSetup() {
		var lines = parse(), invalid = lines.some(function (line) { return Array.from(line).length > 2000; });
		$('[data-act="start"]').disabled = !lines.length || lines.length > 15 || invalid;
		$('[data-th-count]').textContent = lines.length > 15 ? 'Записано: ' + plural(lines.length) + '. За один раз можно разобрать до 15 мыслей. Раздели список на несколько прохождений.' : invalid ? 'Одна из мыслей длиннее 2000 символов.' : lines.length ? 'Записано: ' + plural(lines.length) : 'Пока пусто';
	}
	function persist() { if (history && !saved) history.writeDraft({ text: input.value, ans: answers }); }
	function build() {
		var seen = {};
		items = parse().map(function (text) { seen[text] = (seen[text] || 0) + 1; var key = seen[text] + '|' + text; if (!answers[key]) answers[key] = { u: '', i: '', a: '', h: '' }; return { t: text, o: answers[key] }; });
	}
	function complete(o) { return !!(o.u && o.i && o.a); }
	function clean(html) {
		var template = document.createElement('template'); template.innerHTML = html;
		Array.from(template.content.querySelectorAll('*')).reverse().forEach(function (node) {
			if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'SVG', 'MATH', 'IMG'].includes(node.tagName)) { node.remove(); return; }
			if (!['P', 'DIV', 'BR', 'UL', 'OL', 'LI', 'B', 'STRONG', 'I', 'EM', 'U', 'S', 'STRIKE', 'SPAN'].includes(node.tagName)) { node.replaceWith.apply(node, Array.from(node.childNodes)); return; }
			var bg = node.style.backgroundColor, color = node.style.color;
			Array.from(node.attributes).forEach(function (attribute) { node.removeAttribute(attribute.name); });
			if (node.tagName === 'SPAN') { if (/^(#[\da-f]{3,8}|rgba?\([\d\s.,%]+\))$/i.test(bg)) node.style.backgroundColor = bg; if (/^(#[\da-f]{3,8}|rgba?\([\d\s.,%]+\))$/i.test(color)) node.style.color = color; }
		});
		return template.innerHTML;
	}
	function drawChips(o) {
		Object.keys(groups).forEach(function (key) { $('[data-group="' + key + '"]').innerHTML = Object.keys(groups[key]).map(function (value) { var on = o[key] === value; return '<button type="button" class="exw-chip' + (on ? ' is-on' : '') + '" data-v="' + value + '" aria-pressed="' + on + '">' + esc(groups[key][value]) + '</button>'; }).join(''); });
	}
	function updSteps(o) { $('[data-th-steps]').hidden = o.a !== 'unknown' && o.a !== 'ways'; $('[data-th-steps-label]').textContent = o.a === 'unknown' ? 'Как это выяснить? Кого спросить, что узнать' : 'Что можно сделать? Набросай шаги'; }
	function updNext() { var tooLong = Array.from(clean(area.innerHTML)).length > 8000; $('[data-th-steps-error]').hidden = !tooLong; $('[data-act="next"]').disabled = !complete(items[cur].o) || tooLong; $('[data-act="next"]').textContent = back ? 'Готово' : cur === items.length - 1 ? 'К итогу' : 'Далее'; }
	function showRate(index) {
		cur = index; var o = items[index].o;
		$('[data-th-pos]').textContent = 'Мысль ' + (index + 1) + ' из ' + items.length;
		$('[data-th-bar]').style.width = (index / items.length * 100) + '%';
		var progress = $('[role="progressbar"]'); progress.setAttribute('aria-valuemax', String(items.length)); progress.setAttribute('aria-valuenow', String(index));
		$('[data-th-thought]').textContent = items[index].t; drawChips(o); area.innerHTML = clean(o.h); updSteps(o); updNext(); show('rate');
	}
	function analyse(source) { return source.map(function (item, index) { var o = item.o || item, urgent = o.u === 'today' || o.u === 'soon' || o.u === 'week', important = o.i === 'high' || o.i === 'mid'; return { n: index, t: item.t, o: o, q: o.a === 'none' ? 'out' : important ? urgent ? 'do' : 'plan' : urgent ? 'quick' : 'drop', tasks: o.a === 'none' ? [] : ZLRich.tasks(clean(o.h)) }; }); }
	function byRank(a, b) { return rankU[a.o.u] - rankU[b.o.u] || rankI[a.o.i] - rankI[b.o.i] || a.n - b.n; }
	function itemHtml(item, editable) {
		var tasks = item.tasks.length ? '<ul class="th-tasks">' + item.tasks.map(function (text) { return '<li>' + esc(text) + '</li>'; }).join('') + '</ul>' : item.q === 'out' ? '' : '<p class="th-empty">Шагов пока нет</p>';
		return '<li class="th-item" data-i="' + item.n + '"><span class="th-num th-q--' + item.q + '">' + (item.n + 1) + '</span><div><p class="th-text">' + esc(item.t) + '</p><p class="th-meta">' + esc(groups.u[item.o.u]) + ' · ' + esc(groups.i[item.o.i]) + ' · ' + esc(groups.a[item.o.a]) + (editable ? '<button type="button" class="th-edit" data-edit="' + item.n + '">изменить</button>' : '') + '</p>' + tasks + '</div></li>';
	}
	function render(host, source, editable) {
		var all = analyse(source), by = function (key) { return all.filter(function (item) { return item.q === key; }).sort(byRank); };
		var summary = 'Было ' + plural(all.length) + '. ' + (by('do').length ? by('do').length + (by('do').length === 1 ? ' из них важная и срочная' : ' из них важные и срочные') + ' — с них и начнём. Остальное может подождать.' : 'Ничего важного и срочного одновременно — можно выдохнуть.');
		if (by('out').length) summary += ' ' + by('out').length + ' — не в твоей власти, их можно отпустить.';
		host.innerHTML = '<p class="exw-lead">' + esc(summary) + '</p>' + (all.some(function (item) { return item.q !== 'out'; }) ? '<p class="exw-note th-map-note">Выше — важнее, правее — срочнее. Номера — твои мысли.</p><div class="th-map" role="group" aria-label="Срочность и важность мыслей">' + ['plan', 'do', 'drop', 'quick'].map(function (key) { var quad = quads.find(function (q) { return q[0] === key; }); return '<div class="th-cell th-cell--' + key + '"><span class="th-cell__t">' + quad[1] + '</span><div class="th-dots">' + by(key).map(function (item) { return '<button type="button" class="th-dot" data-dot="' + item.n + '" aria-label="Мысль ' + (item.n + 1) + ': ' + esc(item.t) + '">' + (item.n + 1) + '</button>'; }).join('') + '</div></div>'; }).join('') + '</div>' : '') + quads.map(function (quad) { var list = by(quad[0]); return list.length ? '<h4 class="th-group">' + quad[1] + ' <small>' + quad[2] + '</small></h4><ul class="th-list">' + list.map(function (item) { return itemHtml(item, editable); }).join('') + '</ul>' : ''; }).join('');
	}
	function showResult() { render($('[data-th-result]'), items, !saved || confirmed); $('[data-th-summary]').hidden = true; show('result'); }
	function reset(clear) {
		if (clear && history) history.writeDraft(null);
		generation++; answers = {}; items = []; cur = 0; back = false; input.value = ''; area.innerHTML = ''; active = 0; last = null; started = Math.floor(Date.now() / 1000); sid = EXW.sessionId(); result = base = null; saved = confirmed = busy = correction = false; past = null;
		form.hidden = false; $('[data-th-past]').hidden = true; $('[data-th-past-result]').replaceChildren(); $('[data-th-past-date]').textContent = ''; $('[data-th-past-msg]').textContent = ''; $('[data-th-result]').replaceChildren(); $('[data-th-msg]').textContent = ''; $('[data-act="finish"]').disabled = false; $('[data-act="restart"]').disabled = false; $('[data-act="plan"]').disabled = true; $('[data-act="plan"]').hidden = false; $('[data-th-plan-link]').hidden = true; $('[data-th-plan-link]').removeAttribute('href'); refreshSetup(); show('setup');
	}
	function finish() {
		if (busy || saved || past || screen !== 'result') return;
		clock(); var version = generation; busy = true; $('[data-act="finish"]').disabled = true; $('[data-act="restart"]').disabled = true;
		var data = { schema: 1, widget: 'thought-sort', mode: 'sort', started: started, ended: Math.floor(Date.now() / 1000), duration: Math.min(Math.round(active), Math.floor(Date.now() / 1000) - started), state: { text: input.value, items: items.map(function (item) { return { t: item.t, u: item.o.u, i: item.o.i, a: item.o.a, h: clean(item.o.h) }; }) } };
		if (correction) { data.started = base.started; data.ended = base.ended; data.duration = base.duration; } else result = data;
		var operation = correction ? history.updateThoughtSort(sid, data, base) : history.save(JSON.parse(JSON.stringify(data)), sid);
		operation.then(function (reply) {
			if (version !== generation) return;
			if (correction) { result = reply.data; correction = false; base = null; confirmed = true; $('[data-th-msg]').textContent = 'Изменения сохранены в этом прохождении.'; $('[data-act="plan"]').disabled = false; }
			saved = true; if (reply.durable || confirmed) history.writeDraft(null); render($('[data-th-result]'), items, confirmed);
			if (!confirmed) $('[data-th-msg]').textContent = reply.durable ? 'Прохождение в очереди сохранения. История обновится при подключении к сети.' : 'Прохождение ждёт отправки. Не закрывай страницу до подтверждения сохранения.';
		}).catch(function (error) { if (version === generation) $('[data-th-msg]').textContent = error.message === 'conflict' ? 'Это прохождение уже изменено в другой вкладке. Открой его из обновлённой истории; текущие ответы остались здесь.' : 'Войди в аккаунт и подключись к сети, затем повтори завершение. Ответы остались здесь.'; }).finally(function () { if (version !== generation) return; busy = false; $('[data-act="finish"]').disabled = saved; $('[data-act="restart"]').disabled = false; });
	}
	function createPlan(button, old) {
		var currentSid = old ? past.sid : sid, version = generation, selectedPast = past;
		var message = old ? $('[data-th-past-msg]') : $('[data-th-msg]'); button.disabled = true; message.textContent = 'Создаю чек-лист…';
		history.thoughtSortPlan(currentSid).then(function (reply) {
			if (version !== generation || (old && past !== selectedPast)) return;
			var link = document.createElement('a'); link.className = 'exw-btn exw-btn--ghost'; link.textContent = 'Открыть чек-лист'; link.href = reply.url;
			if (old) { var previous = $('[data-th-past] [data-th-old-link]'); if (previous) previous.remove(); link.dataset.thOldLink = ''; button.after(link); } else { var target = $('[data-th-plan-link]'); target.href = reply.url; target.hidden = false; }
			message.textContent = 'Чек-лист готов. Мысли без шагов лежат в его заметке.';
		}).catch(function (error) { if (version !== generation || (old && past !== selectedPast)) return; message.textContent = error.message === 'trash' ? 'Этот чек-лист в корзине. Восстанови его, чтобы открыть.' : 'Не получилось создать чек-лист. Подключись к сети и попробуй ещё раз.'; }).finally(function () { if (version === generation) button.disabled = false; });
	}
	ZLRich.bind($('.zn-rich'), function () { if (!items[cur] || saved || past) return; clock(); items[cur].o.h = clean(area.innerHTML); persist(); updNext(); });
	input.addEventListener('input', function () { clock(); refreshSetup(); persist(); });
	root.addEventListener('click', function (event) {
		var chip = event.target.closest('.exw-chip');
		if (chip && chip.parentNode.dataset.group && !past && !saved) { clock(); var key = chip.parentNode.dataset.group, o = items[cur].o; o[key] = chip.dataset.v; drawChips(o); updSteps(o); updNext(); persist(); EXW.vibrate(10); return; }
		var dot = event.target.closest('[data-dot]');
		if (dot) { var host = dot.closest('[data-th-result], [data-th-past-result]'), id = dot.dataset.dot, on = !dot.classList.contains('is-on'); host.querySelectorAll('.th-dot, .th-item').forEach(function (node) { node.classList.toggle('is-on', on && (node.dataset.dot === id || node.dataset.i === id)); }); var row = host.querySelector('.th-item[data-i="' + id + '"]'); if (on && row) row.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
		var edit = event.target.closest('[data-edit]'); if (edit && (!saved || confirmed) && !past && !busy) {
			if (saved) { base = JSON.parse(JSON.stringify(result)); correction = true; saved = false; $('[data-act="finish"]').disabled = false; $('[data-act="plan"]').disabled = true; $('[data-th-msg]').textContent = 'Нажми «Завершить», чтобы сохранить изменения в этом прохождении.'; }
			back = true; showRate(+edit.dataset.edit); return;
		}
		var button = event.target.closest('[data-act]'); if (!button) return;
		switch (button.dataset.act) {
			case 'start': if (button.disabled) break; build(); back = false; var first = items.findIndex(function (item) { return !complete(item.o); }); if (first < 0) showResult(); else showRate(first); break;
			case 'prev': if (back) { back = false; showResult(); } else if (cur) showRate(cur - 1); else show('setup'); break;
			case 'next': if (!complete(items[cur].o) || button.disabled) break; if (back) { back = false; showResult(); } else if (cur < items.length - 1) showRate(cur + 1); else showResult(); break;
			case 'finish': finish(); break;
			case 'plan': if (confirmed && saved && !busy) createPlan(button, false); break;
			case 'restart': reset(true); break;
			case 'past-plan': if (past) createPlan(button, true); break;
			case 'past-close': past = null; form.hidden = false; $('[data-th-past]').hidden = true; $('[data-th-past-result]').replaceChildren(); $('[data-th-past-date]').textContent = ''; $('[data-th-past-msg]').textContent = ''; var oldLink = $('[data-th-old-link]'); if (oldLink) oldLink.remove(); last = running() ? performance.now() : null; break;
		}
	});
	root.addEventListener('exw:history-saved', function (event) { if (event.detail.sid !== sid || correction) return; confirmed = true; history.writeDraft(null); render($('[data-th-result]'), items, true); $('[data-act="plan"]').disabled = false; $('[data-th-msg]').textContent = 'Прохождение сохранено в личной истории.'; });
	root.addEventListener('exw:history-deleted', function (event) {
		if (past && past.sid === event.detail.sid) $('[data-act="past-close"]').click();
		if (event.detail.sid === sid) reset(true);
	});
	root.addEventListener('exw:history-open', function (event) { if (event.detail.data.widget !== 'thought-sort') return; clock(); past = event.detail; last = null; form.hidden = true; render($('[data-th-past-result]'), past.data.state.items, false); $('[data-th-past-date]').textContent = past.date; $('[data-th-past-msg]').textContent = ''; var oldLink = $('[data-th-old-link]'); if (oldLink) oldLink.remove(); $('[data-act="past-plan"]').disabled = false; $('[data-th-past]').hidden = false; $('[data-th-past]').scrollIntoView({ behavior: 'smooth', block: 'start' }); $('[data-th-past] h3').focus({ preventScroll: true }); });
	root.addEventListener('exw:history-auth', function (event) {
		if (event.detail.auth) {
			if (!hadAuth) {
				var draft = history.readDraft();
				if (draft && typeof draft.text === 'string' && draft.text.length <= 30000 && draft.ans && typeof draft.ans === 'object' && !Array.isArray(draft.ans) && !input.value) {
					input.value = draft.text; answers = {};
					Object.keys(draft.ans).forEach(function (key) { var o = draft.ans[key]; if (!/^\d+\|/.test(key) || !o || typeof o !== 'object') return; answers[key] = { u: Object.prototype.hasOwnProperty.call(groups.u, o.u) ? o.u : '', i: Object.prototype.hasOwnProperty.call(groups.i, o.i) ? o.i : '', a: Object.prototype.hasOwnProperty.call(groups.a, o.a) ? o.a : '', h: typeof o.h === 'string' && Array.from(o.h).length <= 8000 ? clean(o.h) : '' }; });
					refreshSetup(); last = running() ? performance.now() : null;
				}
			}
			hadAuth = true; return;
		}
		if (hadAuth) { reset(); hadAuth = false; }
	});
	document.addEventListener('visibilitychange', function () { if (document.hidden) { if (last !== null && !suspended && screen !== 'result' && !past) active += Math.max(0, performance.now() - last) / 1000; last = null; } else last = running() ? performance.now() : null; });
	window.addEventListener('pagehide', function () { clock(); suspended = true; last = null; form.hidden = true; $('[data-th-past]').hidden = true; });
	window.addEventListener('pageshow', function (event) { if (!event.persisted) return; history.refresh().then(function () { suspended = false; form.hidden = !!past; $('[data-th-past]').hidden = !past; last = running() ? performance.now() : null; }).catch(function () { if (!hadAuth) { suspended = false; form.hidden = false; last = running() ? performance.now() : null; } }); });
	var history = EXW.history(root, function (data) { return plural(data.state.items.length); });
	reset();
});

