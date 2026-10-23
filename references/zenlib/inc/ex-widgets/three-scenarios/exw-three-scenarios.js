EXW.init('three-scenarios', function (root) {
	'use strict';
	var q = function (selector) { return root.querySelector(selector); };
	var form = q('[data-ts-form]'), screens = EXW.screens(root), steps = ['situation', 'worst', 'actions', 'best', 'real', 'result'];
	var fields = ['about', 'worst', 'best', 'real', 'worstFactors', 'bestFactors', 'now', 'support', 'probabilityWorst', 'probabilityBest', 'probabilityReal'];
	var state, step = 0, started, active = 0, last = null, result, sid, busy = false, saved = false, confirmed = false, generation = 0, hadAuth = false, pastShown = false, suspended = false;
	var save = q('[data-ts-save]'), status = q('[data-ts-status]');
	function element(tag, text, className) { var node = document.createElement(tag); if (text !== undefined) node.textContent = text; if (className) node.className = className; return node; }
	function running() { return !document.hidden && !suspended && step < 5 && !pastShown; }
	function clock() { var now = performance.now(); if (last !== null && running()) active += Math.max(0, now - last) / 1000; last = running() ? now : null; }
	function probability(key) { var input = q('[data-ts-field="' + key + '"]'), text = input.value.trim(); return input.validity.badInput || (text !== '' && (!Number.isInteger(Number(text)) || Number(text) < 0 || Number(text) > 100)) ? false : text === '' ? null : Number(text); }
	function marks(key) { var value = probability(key); root.querySelectorAll('[data-ts-probability="' + key + '"]').forEach(function (button) { var on = value !== null && value !== false && Number(button.dataset.tsMark) === value; button.classList.toggle('is-on', on); button.setAttribute('aria-pressed', String(on)); }); }
	function recap() { root.querySelectorAll('[data-ts-recap]').forEach(function (node) { node.textContent = state.about; }); q('[data-ts-recap]').hidden = step === 0 || step === 5; }
	function show(index, focus) {
		clock(); step = index; last = running() ? performance.now() : null; recap(); screens.show(steps[index]);
		var heading = q('[data-screen="' + steps[index] + '"] h2'); heading.after(q('[role="progressbar"]'));
		q('[data-ts-nav]').hidden = index === 5; q('[data-ts-back]').hidden = index === 0; q('[data-ts-next]').textContent = index === 4 ? 'К результату' : 'Далее';
		q('[data-ts-fork]').dataset.tsFork = index >= 4 ? state.selectedScenario || 'all' : ['all', 'worst', 'all', 'best'][index];
		q('[data-ts-progress]').style.width = Math.min(100, (index + 1) / 5 * 100) + '%'; q('[role="progressbar"]').setAttribute('aria-valuenow', String(Math.min(5, index + 1)));
		if (focus) q('[data-screen="' + steps[index] + '"] h2').focus({ preventScroll: true });
	}
	function reset() {
		generation++; pastShown = false; form.hidden = false; state = { about: '', worst: '', best: '', real: '', worstFactors: '', bestFactors: '', now: '', support: '', probabilityWorst: null, probabilityBest: null, probabilityReal: null, selectedScenario: '' };
		started = Math.floor(Date.now() / 1000); active = 0; last = null; step = 0; sid = EXW.sessionId(); result = null; busy = saved = confirmed = false;
		fields.forEach(function (key) { var input = q('[data-ts-field="' + key + '"]'); input.value = ''; input.removeAttribute('aria-invalid'); q('[data-ts-error="' + key + '"]').hidden = true; });
		marks('probabilityWorst'); marks('probabilityBest'); marks('probabilityReal'); q('[data-ts-result]').replaceChildren(); q('[data-ts-past]').hidden = true; q('[data-ts-past-result]').replaceChildren(); q('[data-ts-past-date]').textContent = '';
		selection(); status.textContent = ''; save.disabled = false; q('[data-ts-edit]').disabled = false; q('[data-ts-again]').disabled = false; show(0, false);
	}
	function selection() {
		var middle = state.selectedScenario === 'real'; q('[data-ts-field="real"]').required = middle;
		root.querySelectorAll('[data-ts-middle]').forEach(function (part) { part.hidden = !middle; part.querySelectorAll('input, textarea, button').forEach(function (input) { input.disabled = !middle; }); });
		root.querySelectorAll('[data-ts-choice]').forEach(function (input) { input.checked = input.value === state.selectedScenario; input.parentElement.classList.toggle('is-on', input.checked); input.removeAttribute('aria-invalid'); });
		q('[data-ts-choice-error]').hidden = true;
		if (!middle) ['real', 'probabilityReal'].forEach(function (key) { q('[data-ts-error="' + key + '"]').hidden = true; q('[data-ts-field="' + key + '"]').removeAttribute('aria-invalid'); });
		if (step >= 4) q('[data-ts-fork]').dataset.tsFork = state.selectedScenario || 'all';
	}
	root.addEventListener('change', function (event) { if (!event.target.matches('[data-ts-choice]')) return; clock(); state.selectedScenario = event.target.value; selection(); });
	function block(host, title, value, className) { var box = element('div', undefined, className || 'ts-detail'); box.appendChild(element('h3', title)); box.appendChild(element('p', value || 'Без ответа')); host.appendChild(box); }
	function percent(value) { return value === null ? 'Без оценки' : value + '%'; }
	function render(host, data) {
		host.replaceChildren(); var s = data.state; block(host, 'Ситуация', s.about, 'ts-situation'); var trio = element('div', undefined, data.schema < 3 ? 'ts-trio ts-trio--legacy' : s.selectedScenario === 'real' ? 'ts-trio' : 'ts-trio ts-trio--pair');
		if (data.schema === 3) block(host, 'Наиболее вероятный сценарий', { worst: 'Худший', real: 'Средний', best: 'Лучший' }[s.selectedScenario] + ' · ' + percent(s[{ worst: 'probabilityWorst', real: 'probabilityReal', best: 'probabilityBest' }[s.selectedScenario]]), 'ts-selected');
		[['Худший исход', 'worst', 'probabilityWorst', 'worstFactors', 'Что может привести к этому'], ['Наиболее вероятный', 'real', 'probabilityReal'], ['Лучший исход', 'best', 'probabilityBest', 'bestFactors', 'Что может поспособствовать']].forEach(function (item) {
			if (data.schema === 3 && item[1] === 'real' && s.selectedScenario !== 'real') return;
			block(trio, data.schema === 3 && item[1] === 'real' ? 'Средний исход' : item[0], s[item[1]], 'ts-scenario ts-scenario--' + item[1]);
			var box = trio.lastElementChild;
			if (data.schema === 3 && item[1] === s.selectedScenario) box.classList.add('is-selected');
			if (data.schema >= 2) {
				box.appendChild(element('small', 'Вероятность: ' + percent(s[item[2]]), 'ts-scenario-probability'));
				if (item[3] && s[item[3]]) block(box, item[4], s[item[3]], 'ts-factors');
			}
		}); host.appendChild(trio);
		if (data.schema === 1) {
			var compare = element('div', undefined, 'ts-compare'); [['До разбора', s.probabilityBefore], ['После разбора', s.probabilityAfter]].forEach(function (item) { var box = element('div'); box.appendChild(element('small', item[0])); box.appendChild(element('strong', percent(item[1]))); compare.appendChild(box); });
			compare.setAttribute('aria-label', 'Субъективная вероятность исхода, которого боюсь'); host.appendChild(element('h3', 'Вероятность исхода, которого боюсь', 'ts-compare-title')); host.appendChild(compare);
			block(host, 'Факты', s.facts);
		}
		block(host, 'Что я могу сделать сейчас', s.now); block(host, 'Кто или что мне поможет, если будет всё плохо', s.support);
	}
	fields.forEach(function (key) { q('[data-ts-field="' + key + '"]').addEventListener('input', function (event) { clock(); state[key] = key.indexOf('probability') === 0 ? probability(key) : event.target.value; q('[data-ts-error="' + key + '"]').hidden = true; event.target.removeAttribute('aria-invalid'); if (key.indexOf('probability') === 0) marks(key); }); });
	root.addEventListener('focusin', function (event) { if (step === 5) return; var key = event.target.dataset.tsField; if (key === 'worst' || key === 'best' || key === 'real') q('[data-ts-fork]').dataset.tsFork = key; });
	root.addEventListener('click', function (event) {
		var button = event.target.closest('[data-ts-mark], [data-ts-unknown]'); if (!button) return; clock(); var key = button.dataset.tsProbability || button.dataset.tsUnknown; var input = q('[data-ts-field="' + key + '"]'); input.value = button.hasAttribute('data-ts-unknown') ? '' : button.dataset.tsMark; input.dispatchEvent(new Event('input', { bubbles: true }));
	});
	function validate() {
		if (step === 4 && !state.selectedScenario) { q('[data-ts-choice-error]').hidden = false; root.querySelectorAll('[data-ts-choice]').forEach(function (input) { input.setAttribute('aria-invalid', 'true'); }); q('[data-ts-choice]').focus(); return false; }
		var required = [['about'], ['worst'], [], ['best'], state.selectedScenario === 'real' ? ['real'] : []][step], rating = [null, 'probabilityWorst', null, 'probabilityBest', state.selectedScenario === 'real' ? 'probabilityReal' : null][step], keys = required.concat(rating ? [rating] : []), first = null;
		keys.forEach(function (key) { var input = q('[data-ts-field="' + key + '"]'); var invalid = key.indexOf('probability') === 0 ? probability(key) === false : !input.value.trim(); q('[data-ts-error="' + key + '"]').hidden = !invalid; if (invalid) { input.setAttribute('aria-invalid', 'true'); if (!first) first = input; } else input.removeAttribute('aria-invalid'); });
		if (first) { first.focus(); return false; } return true;
	}
	form.addEventListener('submit', function (event) { event.preventDefault(); if (busy || step === 5 || pastShown || !validate()) return; if (step === 4) { clock(); result = { schema: 3, widget: 'three-scenarios', mode: 'scenarios', started: started, ended: Math.floor(Date.now() / 1000), duration: Math.floor(active), state: JSON.parse(JSON.stringify(state)) }; if (state.selectedScenario !== 'real') { result.state.real = ''; result.state.probabilityReal = null; } render(q('[data-ts-result]'), result); } show(step + 1, true); });
	q('[data-ts-back]').addEventListener('click', function () { if (step > 0 && step < 5) show(step - 1, true); });
	q('[data-ts-edit]').addEventListener('click', function () { if (!busy && !saved) show(4, true); });
	q('[data-ts-again]').addEventListener('click', function () { if (!busy) reset(); });
	var history = EXW.history(root, function (data) {
		var s = data.state;
		if (data.schema === 3) return s.about + ' · ' + { worst: 'Худший', real: 'Средний', best: 'Лучший' }[s.selectedScenario] + ' · ' + percent(s[{ worst: 'probabilityWorst', real: 'probabilityReal', best: 'probabilityBest' }[s.selectedScenario]]);
		return s.about + ' · ' + (data.schema === 2 ? percent(s.probabilityReal) : percent(s.probabilityBefore) + ' → ' + percent(s.probabilityAfter));
	});

	save.addEventListener('click', function () {
		if (!result || busy || saved || step !== 5 || pastShown) return; var version = generation;
		busy = true; save.disabled = true; q('[data-ts-edit]').disabled = true; q('[data-ts-again]').disabled = true; result.ended = Math.floor(Date.now() / 1000);
		history.save(JSON.parse(JSON.stringify(result)), sid).then(function (answer) { if (version !== generation) return; saved = true; if (!confirmed) status.textContent = answer.durable ? 'Результат в очереди сохранения. Он появится в аккаунте при подключении к сети.' : 'Результат ждёт отправки. Не закрывай страницу до подтверждения сохранения.'; }).catch(function () { if (version === generation) status.textContent = 'Войди в аккаунт и подключись к сети, затем повтори сохранение. Ответы остались здесь.'; }).finally(function () { if (version !== generation) return; busy = false; save.disabled = saved; q('[data-ts-edit]').disabled = saved; q('[data-ts-again]').disabled = false; });
	});
	root.addEventListener('exw:history-saved', function (event) { if (event.detail.sid === sid) { confirmed = true; status.textContent = 'Результат сохранён в личной истории.'; } });
	root.addEventListener('exw:history-open', function (event) { var data = event.detail.data; if (data.widget !== 'three-scenarios') return; clock(); pastShown = true; last = null; form.hidden = true; q('[data-ts-past-date]').textContent = event.detail.date; render(q('[data-ts-past-result]'), data); q('[data-ts-past]').hidden = false; q('[data-ts-past]').scrollIntoView({ behavior: 'smooth', block: 'start' }); q('[data-ts-past] h3').focus({ preventScroll: true }); });
	q('[data-ts-past-close]').addEventListener('click', function () { pastShown = false; form.hidden = false; last = running() ? performance.now() : null; q('[data-screen="' + steps[step] + '"] h2').focus({ preventScroll: true }); q('[data-ts-past]').hidden = true; q('[data-ts-past-result]').replaceChildren(); q('[data-ts-past-date]').textContent = ''; });
	root.addEventListener('exw:history-auth', function (event) { if (event.detail.auth) { hadAuth = true; return; } q('[data-ts-past]').hidden = true; q('[data-ts-past-result]').replaceChildren(); q('[data-ts-past-date]').textContent = ''; if (hadAuth) { reset(); hadAuth = false; } });
	document.addEventListener('visibilitychange', function () { if (document.hidden) { if (last !== null && !suspended && step < 5 && !pastShown) active += Math.max(0, performance.now() - last) / 1000; last = null; } else last = running() ? performance.now() : null; });
	window.addEventListener('pagehide', function () { clock(); suspended = true; last = null; form.hidden = true; q('[data-ts-past]').hidden = true; });
	window.addEventListener('pageshow', function (event) { if (!event.persisted) return; history.refresh().then(function () { suspended = false; form.hidden = pastShown; q('[data-ts-past]').hidden = !pastShown; last = running() ? performance.now() : null; }).catch(function () { if (!hadAuth) { suspended = false; form.hidden = false; last = running() ? performance.now() : null; } }); });
	reset();
});
