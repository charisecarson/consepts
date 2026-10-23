EXW.init('task-sort', function (root) {
	'use strict';
	var S = EXW.screens(root);
	var $ = function (s) { return root.querySelector(s); };
	var $$ = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
	var esc = EXW.esc;
	var KEY = 'exw-task-sort-v1';
	var MAX = 15;
	var P = window.EXW_PLAN || {};

	var U = [['t', 'Сегодня', 0], ['s', '1–2 дня', 2], ['w', '3–5 дней', 5], ['f', '2 недели', 14], ['n', 'Без срока', 9999]];
	var IM = [
		['0', 'Ничего не случится', 0],
		['t', 'Потеря времени/денег', 2],
		['b', 'Не смогу двигаться дальше', 3],
		['r', 'Буду нервничать', 1],
		['c', 'Критично', 4],
		['x', 'Свой вариант', 2]
	];
	var TM = [['30', '30 мин', 30], ['60', '1 ч', 60], ['120', '2 ч', 120], ['240', 'полдня', 240], ['480', 'день', 480], ['1440', 'несколько дней', 1440], ['?', 'не знаю', null]];
	var QR = { do: 0, quick: 1, plan: 2, drop: 3 };
	var QN = ['do', 'quick', 'plan', 'drop'];

	var find = function (arr, k) { for (var i = 0; i < arr.length; i++) if (arr[i][0] === k) return arr[i]; return null; };

	var store = {
		get: function () { try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { return null; } },
		set: function (v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {} },
		del: function () { try { localStorage.removeItem(KEY); } catch (e) {} }
	};
	var pl = function (n, a) {
		var m = n % 100, d = n % 10;
		return (m > 10 && m < 20) ? a[2] : d === 1 ? a[0] : (d > 1 && d < 5) ? a[1] : a[2];
	};
	var richEmpty = function (html) {
		var d = document.createElement('div');
		d.innerHTML = html || '';
		return !d.textContent.replace(/ /g, ' ').trim();
	};
	var trunc = function (s) { return s.length > 48 ? s.slice(0, 47) + '…' : s; };

	var saved = store.get() || {};
	var answers = saved.ans || {};
	var items = [], cur = 0, back = false, A = [];

	var input = $('#ts-input');
	var startBtn = $('[data-act="start"]');
	var countEl = $('[data-ts-count]');
	var nextBtn = $('[data-act="next"]');
	var area = $('.zn-rich__area');
	var msgEl = $('[data-th-msg]');
	var dateEl = $('[data-ts-date]');
	var ixEl = $('[data-ts-ix]');
	var fromEl = $('[data-ts-from]');
	var toEl = $('[data-ts-to]');
	var toWrap = $('[data-ts-to-wrap]');

	input.value = saved.text || '';
	fromEl.innerHTML = '<option value="">Выбери</option>' + TM.map(function (x) { return '<option value="' + x[0] + '">' + x[1] + '</option>'; }).join('');

	function persist() { store.set({ text: input.value, ans: answers }); }

	function parse() {
		var all = input.value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
		return { list: all.slice(0, MAX), extra: Math.max(0, all.length - MAX) };
	}

	function refreshSetup() {
		var p = parse(), n = p.list.length;
		startBtn.disabled = !n;
		countEl.textContent = n
			? 'Записано: ' + n + ' ' + pl(n, ['дело', 'дела', 'дел']) + (p.extra ? '. Ещё ' + p.extra + ' не учтено — начнём с первых ' + MAX + '.' : '')
			: 'Пока пусто';
	}

	function build() {
		var seen = {};
		items = parse().list.map(function (t) {
			seen[t] = (seen[t] || 0) + 1;
			var k = seen[t] + '|' + t;
			if (!answers[k]) answers[k] = {};
			var o = answers[k];
			if (!Array.isArray(o.im)) o.im = [];
			if (!Array.isArray(o.dep)) o.dep = [];
			['u', 'd', 'ix', 'f', 't', 'h'].forEach(function (f) { if (typeof o[f] !== 'string') o[f] = ''; });
			return { k: k, t: t, o: o };
		});
		var keys = items.map(function (it) { return it.k; });
		items.forEach(function (it) { it.o.dep = it.o.dep.filter(function (k) { return keys.indexOf(k) > -1 && k !== it.k; }); });
	}

	function complete(o) {
		return !!((o.u || o.d) && o.im.length && o.f && (o.f === '?' || o.t));
	}

	function today0() { var d = new Date(); d.setHours(0, 0, 0, 0); return d; }

	function daysOf(o) {
		if (o.d) {
			var d = new Date(o.d + 'T00:00:00');
			return Math.max(0, Math.round((d - today0()) / 864e5));
		}
		var u = find(U, o.u);
		return u ? u[2] : 9999;
	}

	function impW(o) {
		var w = 0;
		o.im.forEach(function (k) { var x = find(IM, k); if (x && x[2] > w) w = x[2]; });
		return w;
	}

	function fmtDate(s) { var p = s.split('-'); return p[2] + '.' + p[1]; }

	function fmtMin(m) {
		if (m < 60) return Math.round(m) + ' мин';
		if (m < 480) return String(Math.round(m / 30) / 2).replace('.', ',') + ' ч';
		return String(Math.round(m / 240) / 2).replace('.', ',') + ' дн.';
	}

	function timeLabel(o) {
		if (o.f === '?') return 'время неизвестно';
		var a = find(TM, o.f), b = find(TM, o.t);
		if (!a || !b) return '';
		return a[0] === b[0] ? a[1] : a[1] + ' – ' + b[1];
	}

	function urgLabel(o) {
		if (o.d) return 'до ' + fmtDate(o.d);
		var u = find(U, o.u);
		return u ? u[1].toLowerCase() : '';
	}

	function impLabel(o) {
		var best = null;
		o.im.forEach(function (k) { var x = find(IM, k); if (x && (!best || x[2] > best[2])) best = x; });
		return best ? best[1].toLowerCase() : '';
	}

	function drawChips(o) {
		$('[data-group="u"]').innerHTML = U.map(function (x) {
			var on = o.u === x[0];
			return '<button type="button" class="exw-chip' + (on ? ' is-on' : '') + '" data-v="' + x[0] + '" aria-pressed="' + on + '">' + esc(x[1]) + '</button>';
		}).join('');
		$('[data-group="im"]').innerHTML = IM.map(function (x) {
			var on = o.im.indexOf(x[0]) > -1;
			return '<button type="button" class="exw-chip' + (on ? ' is-on' : '') + '" data-v="' + x[0] + '" aria-pressed="' + on + '">' + esc(x[1]) + '</button>';
		}).join('');
		ixEl.hidden = o.im.indexOf('x') < 0;
	}

	function drawTime(o) {
		fromEl.value = o.f;
		var fv = find(TM, o.f);
		var unknown = o.f === '?';
		toWrap.hidden = unknown;
		toEl.innerHTML = '<option value="">Выбери</option>' + TM.filter(function (x) { return x[2] !== null; }).map(function (x) {
			return '<option value="' + x[0] + '"' + (fv && fv[2] !== null && x[2] < fv[2] ? ' disabled' : '') + '>' + x[1] + '</option>';
		}).join('');
		toEl.value = o.t;
	}

	function updNext() {
		nextBtn.disabled = !complete(items[cur].o);
		nextBtn.textContent = back ? 'Готово' : (cur === items.length - 1 ? (items.length > 1 ? 'К зависимостям' : 'К итогу') : 'Далее');
	}

	function showRate(i) {
		cur = i;
		var o = items[i].o;
		$('[data-th-pos]').textContent = 'Дело ' + (i + 1) + ' из ' + items.length;
		$('[data-th-bar]').style.width = (i / items.length * 100) + '%';
		$('[data-th-thought]').textContent = items[i].t;
		var min = new Date(); dateEl.min = min.getFullYear() + '-' + ('0' + (min.getMonth() + 1)).slice(-2) + '-' + ('0' + min.getDate()).slice(-2);
		dateEl.value = o.d;
		ixEl.value = o.ix;
		drawChips(o);
		drawTime(o);
		area.innerHTML = o.h || '';
		updNext();
		S.show('rate');
	}

	function idx() { var m = {}; items.forEach(function (it, n) { m[it.k] = n; }); return m; }

	function dependsOn(a, b, seen) {
		seen = seen || {};
		if (seen[a]) return false;
		seen[a] = true;
		var m = idx();
		return items[a].o.dep.some(function (k) {
			var j = m[k];
			return j === b || (j !== undefined && dependsOn(j, b, seen));
		});
	}

	function drawDeps() {
		$('[data-ts-deps]').innerHTML = items.map(function (it, i) {
			var chips = items.map(function (jt, j) {
				if (j === i) return '';
				var on = it.o.dep.indexOf(jt.k) > -1;
				var dis = !on && dependsOn(j, i);
				return '<button type="button" class="exw-chip th-dep' + (on ? ' is-on' : '') + '" data-dep-a="' + i + '" data-dep-b="' + j + '" aria-pressed="' + on + '"' + (dis ? ' disabled' : '') + '>' + esc(trunc(jt.t)) + '</button>';
			}).join('');
			return '<div class="th-depbox"><span class="th-q">' + esc(it.t) + '</span><p class="exw-note">Сначала нужно сделать:</p><div class="exw-chips">' + chips + '</div></div>';
		}).join('');
		S.show('deps');
	}

	function analyse() {
		var m = idx();
		var list = items.map(function (it, n) {
			var o = it.o, dd = daysOf(o), w = impW(o);
			var imp = w >= 2, urg = dd <= 5;
			var q = imp ? (urg ? 'do' : 'plan') : (urg ? 'quick' : 'drop');
			var a = find(TM, o.f), b = find(TM, o.t);
			return {
				n: n, k: it.k, t: it.t, o: o, q: q, days: dd, w: w,
				deps: o.dep.map(function (k) { return m[k]; }).filter(function (j) { return j !== undefined; }),
				tasks: ZLRich.tasks(o.h),
				tmin: a && a[2] !== null ? a[2] : null,
				tmax: b && b[2] !== null ? b[2] : (a && a[2] !== null ? a[2] : null),
				key: QR[q] * 1e6 + Math.min(dd, 999) * 1e3 + (4 - w) * 100 + n
			};
		});
		list.forEach(function (x) { x.eff = x.key; });
		var ch = true, guard = 0;
		while (ch && guard++ < 50) {
			ch = false;
			list.forEach(function (x) {
				x.deps.forEach(function (d) {
					if (x.eff < list[d].eff) { list[d].eff = x.eff; ch = true; }
				});
			});
		}
		var placed = {}, order = [];
		while (order.length < list.length) {
			var free = list.filter(function (x) {
				return !placed[x.n] && x.deps.every(function (d) { return placed[d]; });
			});
			if (!free.length) free = list.filter(function (x) { return !placed[x.n]; });
			free.sort(function (a, b) { return a.eff - b.eff || a.n - b.n; });
			placed[free[0].n] = true;
			order.push(free[0]);
		}
		order.forEach(function (x, i) {
			x.pos = i + 1;
			x.later = QN[Math.floor(x.eff / 1e6)] === 'drop';
			x.after = x.deps.map(function (d) { return list[d]; });
		});
		return order;
	}

	function metaOf(x) {
		var p = [urgLabel(x.o), impLabel(x.o), timeLabel(x.o)];
		if (x.after.length) p.push('после ' + x.after.map(function (d) { return '№' + d.pos; }).join(', '));
		return p.filter(Boolean).join(' · ');
	}

	function itemHtml(x) {
		var tasks = x.tasks.length
			? '<ul class="th-tasks">' + x.tasks.map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('') + '</ul>'
			: '';
		return '<li class="th-item" data-i="' + x.n + '">' +
			'<span class="th-num th-q--' + x.q + '">' + x.pos + '</span>' +
			'<div><p class="th-text">' + esc(x.t) + '</p>' +
			'<p class="th-meta">' + esc(metaOf(x)) + '<button type="button" class="th-edit" data-edit="' + x.n + '">изменить</button></p>' +
			tasks + '</div></li>';
	}

	function totals(arr) {
		var mn = 0, mx = 0, unk = 0;
		arr.forEach(function (x) {
			if (x.tmin === null) unk++;
			else { mn += x.tmin; mx += x.tmax; }
		});
		return { mn: mn, mx: mx, unk: unk };
	}

	function totalText(t) {
		var s = '';
		if (t.mx) s = t.mn === t.mx ? fmtMin(t.mn) : fmtMin(t.mn) + ' – ' + fmtMin(t.mx);
		if (t.unk) s += (s ? ', ' : '') + (s ? 'плюс ' : '') + t.unk + ' ' + pl(t.unk, ['дело', 'дела', 'дел']) + ' без оценки';
		return s;
	}

	function showResult() {
		A = analyse();
		var n = A.length;
		var main = A.filter(function (x) { return !x.later; });
		var later = A.filter(function (x) { return x.later; });
		var doN = A.filter(function (x) { return x.q === 'do'; }).length;

		var txt = 'Было ' + n + ' ' + pl(n, ['дело', 'дела', 'дел']) + '. ';
		txt += doN
			? doN + ' из них ' + pl(doN, ['важное и срочное', 'важных и срочных', 'важных и срочных']) + ' — с них и начнём. '
			: 'Ничего важного и срочного одновременно — можно выдохнуть. ';
		var tt = totalText(totals(main));
		if (tt) txt += 'В плане: ' + tt + '. ';
		if (later.length) txt += later.length + ' ' + pl(later.length, ['дело можно', 'дела можно', 'дел можно']) + ' отложить.';
		$('[data-th-summary]').textContent = txt.trim();

		$$('.th-cell').forEach(function (c) {
			c.querySelector('.th-dots').innerHTML = A.filter(function (x) { return x.q === c.dataset.q; }).map(function (x) {
				return '<button type="button" class="th-dot" data-dot="' + x.n + '" aria-label="Дело ' + x.pos + '">' + x.pos + '</button>';
			}).join('');
		});

		$('[data-th-list]').innerHTML =
			(main.length ? '<h4 class="th-group">Порядок выполнения</h4><ul class="th-list">' + main.map(itemHtml).join('') + '</ul>' : '') +
			(later.length ? '<h4 class="th-group th-group--later">Можно отложить <small>не срочно и не так важно</small></h4><ul class="th-list">' + later.map(itemHtml).join('') + '</ul>' : '');

		$('[data-th-actions]').innerHTML =
			(P.auth ? '<button type="button" class="exw-btn" data-act="save">Сохранить план</button>' : '') +
			(n > 1 ? '<button type="button" class="exw-btn exw-btn--ghost" data-act="deps">Зависимости</button>' : '') +
			'<button type="button" class="exw-btn exw-btn--ghost" data-act="restart">Начать заново</button>';
		if (P.auth) msgEl.textContent = '';
		else msgEl.innerHTML = 'Чтобы сохранить план, <a href="' + esc(P.login || '#') + '">войди в аккаунт</a>.';
		S.show('result');
	}

	function payload() {
		var sec = A.map(function (x) {
			var title = (x.later ? 'Можно отложить: ' : x.pos + '. ') + x.t;
			var meta = metaOf(x);
			if (meta) title += ' — ' + meta;
			var steps = x.tasks.length ? x.tasks : ['Сделать'];
			return {
				title: title,
				tasks: steps.map(function (t) { return { text: t, done: false, prior: x.q === 'do' }; })
			};
		});
		var tt = totalText(totals(A.filter(function (x) { return !x.later; })));
		return { zametka: tt ? '<p>Время в плане: ' + esc(tt) + '</p>' : '', list: sec };
	}

	function save(btn) {
		btn.disabled = true;
		msgEl.textContent = 'Сохраняю…';
		var fd = new FormData();
		fd.append('action', 'exw_thought_plan');
		fd.append('kind', 'task');
		fd.append('nonce', P.nonce || '');
		fd.append('data', JSON.stringify(payload()));
		fetch(P.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j.success) throw 0;
				store.del();
				$('[data-th-actions]').innerHTML = '<a class="exw-btn" href="' + esc(j.data.url) + '">Открыть чек-лист</a><button type="button" class="exw-btn exw-btn--ghost" data-act="restart">Разобрать ещё</button>';
				msgEl.textContent = 'План сохранён.';
				EXW.vibrate(20);
			})
			.catch(function () {
				btn.disabled = false;
				msgEl.textContent = 'Не получилось сохранить. Попробуй ещё раз.';
			});
	}

	function restart() {
		store.del();
		answers = {};
		input.value = '';
		back = false;
		refreshSetup();
		S.show('setup');
	}

	function afterRate() {
		if (back) { back = false; showResult(); }
		else if (cur < items.length - 1) showRate(cur + 1);
		else if (items.length > 1) drawDeps();
		else showResult();
	}

	ZLRich.bind($('.zn-rich'), function () {
		if (!items[cur]) return;
		items[cur].o.h = richEmpty(area.innerHTML) ? '' : area.innerHTML;
		persist();
	});

	input.addEventListener('input', function () { refreshSetup(); persist(); });

	dateEl.addEventListener('change', function () {
		var o = items[cur].o;
		o.d = dateEl.value;
		if (o.d) o.u = '';
		drawChips(o);
		updNext();
		persist();
	});

	ixEl.addEventListener('input', function () { items[cur].o.ix = ixEl.value; persist(); });

	fromEl.addEventListener('change', function () {
		var o = items[cur].o;
		o.f = fromEl.value;
		if (o.f === '?') o.t = '';
		else if (o.f) {
			var a = find(TM, o.f), b = find(TM, o.t);
			if (!b || b[2] < a[2]) o.t = o.f;
		}
		drawTime(o);
		updNext();
		persist();
	});

	toEl.addEventListener('change', function () {
		items[cur].o.t = toEl.value;
		updNext();
		persist();
	});

	root.addEventListener('click', function (e) {
		var chip = e.target.closest('.exw-chip');
		if (chip && chip.parentNode.dataset.group) {
			var g = chip.parentNode.dataset.group, o = items[cur].o, v = chip.dataset.v;
			if (g === 'u') {
				o.u = v;
				o.d = '';
				dateEl.value = '';
			} else {
				var at = o.im.indexOf(v);
				if (at > -1) o.im.splice(at, 1);
				else if (v === '0') o.im = ['0'];
				else o.im = o.im.filter(function (k) { return k !== '0'; }).concat(v);
			}
			drawChips(o);
			updNext();
			persist();
			EXW.vibrate(10);
			return;
		}
		var dep = e.target.closest('[data-dep-a]');
		if (dep) {
			var a = items[+dep.dataset.depA].o, key = items[+dep.dataset.depB].k, p = a.dep.indexOf(key);
			if (p > -1) a.dep.splice(p, 1); else a.dep.push(key);
			persist();
			var y = window.pageYOffset;
			drawDeps();
			window.scrollTo(0, y);
			return;
		}
		var dot = e.target.closest('[data-dot]');
		if (dot) {
			var id = dot.dataset.dot;
			$$('.th-dot').forEach(function (d) { d.classList.toggle('is-on', d.dataset.dot === id && !d.classList.contains('is-on')); });
			var on = dot.classList.contains('is-on');
			$$('.th-item').forEach(function (li) { li.classList.toggle('is-on', on && li.dataset.i === id); });
			if (on) {
				var li = $('.th-item[data-i="' + id + '"]');
				if (li) li.scrollIntoView({ behavior: EXW.reduced ? 'auto' : 'smooth', block: 'center' });
			}
			return;
		}
		var ed = e.target.closest('[data-edit]');
		if (ed) { back = true; showRate(+ed.dataset.edit); return; }

		var act = e.target.closest('[data-act]');
		if (!act) return;
		switch (act.dataset.act) {
			case 'start':
				build();
				persist();
				back = false;
				var first = -1;
				items.forEach(function (it, k) { if (first < 0 && !complete(it.o)) first = k; });
				if (first < 0) showResult(); else showRate(first);
				break;
			case 'prev':
				if (back) { back = false; showResult(); }
				else if (cur > 0) showRate(cur - 1);
				else S.show('setup');
				break;
			case 'next':
				if (complete(items[cur].o)) afterRate();
				break;
			case 'deps': drawDeps(); break;
			case 'deps-back': showRate(items.length - 1); break;
			case 'deps-next': showResult(); break;
			case 'save': save(act); break;
			case 'restart': restart(); break;
		}
	});

	refreshSetup();
});
