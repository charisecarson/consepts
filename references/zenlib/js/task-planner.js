/* Планировщик: фильтры, вкладки, быстрые действия (archive-task.php, single-task.php) */
(function () {
	'use strict';

	var CFG = window.ZL_TASK || {};
	var TODAY = CFG.today;
	var NUM = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 2 });
	var STORE = 'zl_tp_state';

	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

	/* ---------- Сообщения ---------- */
	var toastTimer;
	function toast(text) {
		var el = document.getElementById('tp-toast');
		if (!el) return;
		el.textContent = text;
		el.hidden = false;
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { el.hidden = true; }, 3500);
	}

	/* ---------- AJAX ---------- */
	function send(data) {
		var fd = new FormData();
		fd.append('action', 'zl_task');
		fd.append('nonce', CFG.nonce);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(CFG.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) throw new Error(res && res.data && res.data.message ? res.data.message : 'Не удалось сохранить');
				return res.data;
			});
	}

	/* ---------- Применение состояния ---------- */
	function streakText(n) { return n ? 'серия ' + n + ' дн.' : 'серии нет'; }

	function apply(s) {
		var marks = s.marks || {};
		$$('[data-id="' + s.id + '"]').forEach(function (el) {
			$$('[data-f="cur"]', el).forEach(function (n) { n.textContent = NUM.format(s.cur || 0); });
			$$('[data-f="pct"]', el).forEach(function (n) { n.textContent = s.pct === null ? '' : s.pct + '%'; });
			$$('[data-f="bar"]', el).forEach(function (n) { n.style.width = (s.pct || 0) + '%'; });
			$$('[data-f="streak"]', el).forEach(function (n) { n.textContent = streakText(s.streak); });
			$$('[data-f="streak-n"]', el).forEach(function (n) { n.textContent = s.streak; });
			$$('[data-f="best"]', el).forEach(function (n) { n.textContent = s.best; });
			$$('[data-f="week"]', el).forEach(function (n) { n.textContent = s.week + '/' + s.norma; });

			$$('.tp-step[data-index]', el).forEach(function (b) {
				var on = !!(s.steps && s.steps[+b.getAttribute('data-index')]);
				b.classList.toggle('is-on', on);
				b.setAttribute('aria-checked', on ? 'true' : 'false');
			});
			$$('[data-do="status"]', el).forEach(function (b) {
				b.setAttribute('aria-pressed', b.getAttribute('data-value') === s.status ? 'true' : 'false');
			});
			$$('[data-do="pin"]', el).forEach(function (b) {
				b.setAttribute('aria-pressed', s.pin ? 'true' : 'false');
				b.textContent = s.pin ? 'Открепить' : 'Закрепить';
			});
			$$('[data-do="today"]', el).forEach(function (b) {
				b.setAttribute('aria-pressed', marks[TODAY] ? 'true' : 'false');
			});
			$$('.tp-day[data-date]', el).forEach(function (b) {
				var on = !!marks[b.getAttribute('data-date')];
				b.classList.toggle('is-on', on);
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
			});

			if (el.hasAttribute('data-status')) {
				el.setAttribute('data-status', s.status);
				['active', 'pause', 'finish'].forEach(function (k) { el.classList.toggle('is-' + k, s.status === k); });
				el.classList.toggle('is-done', !!s.done);
				el.classList.toggle('is-pin', !!s.pin);
			}
		});

		var counter = document.getElementById('tp-habits-today');
		if (counter) counter.textContent = $$('.tp-habit .tp-day.is-today.is-on').length;
		if (typeof refilter === 'function') refilter();
	}

	/* ---------- Действия ---------- */
	function run(btn) {
		var box = btn.closest('[data-id]');
		if (!box || btn.disabled) return;
		var act = btn.getAttribute('data-do');
		var data = { id: box.getAttribute('data-id') };

		if (act === 'today' || act === 'day') {
			var date = act === 'today' ? TODAY : btn.getAttribute('data-date');
			data.do = btn.getAttribute('aria-pressed') === 'true' ? 'unrepit' : 'repit';
			data.date = date;
		} else if (act === 'summ') {
			var input = box.querySelector('.tp-input');
			var v = input ? input.value.trim() : '';
			if (!v) { toast('Введите сумму'); if (input) input.focus(); return; }
			data.do = 'summ';
			data.value = v;
		} else if (act === 'step') {
			data.do = 'step';
			data.index = btn.getAttribute('data-index');
		} else if (act === 'status') {
			if (btn.getAttribute('aria-pressed') === 'true') return;
			data.do = 'status';
			data.value = btn.getAttribute('data-value');
		} else {
			data.do = act;
		}

		btn.disabled = true;
		box.classList.add('is-busy');
		send(data)
			.then(function (state) {
				apply(state);
				if (act === 'summ') {
					var input = box.querySelector('.tp-input');
					if (input) input.value = '';
					toast('Сумма добавлена');
				}
				if (act === 'status' && state.done) toast('Задача завершена');
			})
			.catch(function (e) { toast(e.message); })
			.then(function () {
				btn.disabled = false;
				box.classList.remove('is-busy');
			});
	}

	document.addEventListener('click', function (e) {
		var toggle = e.target.closest('.tp-card__toggle');
		if (toggle) {
			var more = document.getElementById(toggle.getAttribute('aria-controls'));
			var open = toggle.getAttribute('aria-expanded') !== 'true';
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (more) more.hidden = !open;
			toggle.closest('.tp-card').classList.toggle('is-open', open);
			return;
		}
		var btn = e.target.closest('[data-do]');
		if (btn && btn.closest('.tp')) run(btn);
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Enter' && e.target.classList && e.target.classList.contains('tp-input')) {
			e.preventDefault();
			var btn = e.target.closest('[data-id]').querySelector('[data-do="summ"]');
			if (btn) run(btn);
		}
	});

	/* ---------- Архив: вкладки и фильтры ---------- */
	var root = document.getElementById('tp');
	if (!root) return;

	var state = { tab: 'goals', goals: [], st: { active: true, pause: true, finish: false }, q: '' };
	try {
		var saved = JSON.parse(localStorage.getItem(STORE) || 'null');
		if (saved) {
			state.tab = saved.tab || state.tab;
			state.goals = saved.goals || [];
			if (saved.st) state.st = saved.st;
		}
	} catch (err) { /* нет доступа к хранилищу */ }

	function save() {
		try { localStorage.setItem(STORE, JSON.stringify({ tab: state.tab, goals: state.goals, st: state.st })); } catch (err) { /* ignore */ }
	}

	var filters = document.getElementById('tp-filters');
	var search = document.getElementById('tp-search');
	var goalChips = $$('#tp-goal-chips [data-goal]');
	var stChips = $$('#tp-status-chips [data-st]');

	function setTab(tab, anchor) {
		if (!root.querySelector('[data-view="' + tab + '"]')) tab = 'goals';
		state.tab = tab;
		$$('.tp-tab', root).forEach(function (t) { t.setAttribute('aria-selected', t.getAttribute('data-tab') === tab ? 'true' : 'false'); });
		$$('.tp-view', root).forEach(function (v) { v.hidden = v.getAttribute('data-view') !== tab; });
		filters.hidden = !(tab === 'goals' || tab === 'deadlines');
		filters.classList.toggle('is-deadlines', tab === 'deadlines');
		$$('#tp-goal-chips', root).forEach(function (c) { c.hidden = tab !== 'goals'; });
		save();
		if (anchor) {
			var target = document.getElementById(anchor);
			if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
	}

	var refilter = function () {
		var q = state.q;
		goalChips.forEach(function (c) {
			var on = state.goals.indexOf(c.getAttribute('data-goal')) > -1;
			c.classList.toggle('active', on);
			c.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		stChips.forEach(function (c) {
			var on = !!state.st[c.getAttribute('data-st')];
			c.classList.toggle('active', on);
			c.setAttribute('aria-pressed', on ? 'true' : 'false');
		});

		['goals', 'deadlines'].forEach(function (view) {
			var box = root.querySelector('[data-view="' + view + '"]');
			if (!box) return;
			var total = 0;
			$$('.tp-goal', box).forEach(function (sec) {
				var goalOk = view !== 'goals' || !state.goals.length || state.goals.indexOf(sec.getAttribute('data-goal')) > -1;
				var n = 0;
				$$('.tp-card', sec).forEach(function (card) {
					var key = card.classList.contains('is-done') ? 'finish' : card.getAttribute('data-status');
					var show = goalOk && !!state.st[key] && (!q || card.getAttribute('data-title').indexOf(q) > -1);
					card.hidden = !show;
					if (show) n++;
				});
				var always = view === 'deadlines' && !sec.querySelector('.tp-card') && !q;
				sec.hidden = !goalOk || (!n && !always);
				total += n;
			});
			var empty = box.querySelector('.tp-empty');
			if (empty) empty.hidden = total > 0;
		});
	};

	root.addEventListener('click', function (e) {
		var tab = e.target.closest('.tp-tab');
		if (tab) { setTab(tab.getAttribute('data-tab')); return; }

		var go = e.target.closest('[data-go]');
		if (go) { setTab(go.getAttribute('data-go'), go.getAttribute('data-anchor')); return; }

		var g = e.target.closest('[data-goal].item');
		if (g) {
			var id = g.getAttribute('data-goal'), i = state.goals.indexOf(id);
			if (i > -1) state.goals.splice(i, 1); else state.goals.push(id);
			save(); refilter(); return;
		}
		var st = e.target.closest('[data-st]');
		if (st) {
			var k = st.getAttribute('data-st');
			state.st[k] = !state.st[k];
			save(); refilter();
		}
	});

	root.addEventListener('keydown', function (e) {
		var tab = e.target.closest('.tp-tab');
		if (!tab || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
		var tabs = $$('.tp-tab', root), i = tabs.indexOf(tab);
		var next = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
		next.focus();
		setTab(next.getAttribute('data-tab'));
	});

	if (search) {
		search.addEventListener('input', function () {
			state.q = search.value.trim().toLowerCase();
			refilter();
		});
	}

	// Цели, которых больше нет, убираем из сохранённого фильтра
	var known = goalChips.map(function (c) { return c.getAttribute('data-goal'); });
	state.goals = state.goals.filter(function (id) { return known.indexOf(id) > -1; });

	setTab(state.tab);
	refilter();
})();
