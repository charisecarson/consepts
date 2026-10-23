(function () {
	'use strict';
	var cfg = window.EXW_SUPPORT || {}, owner = null, auth = null, invalid = false, loading = 0;
	var API = window.EXWSupport = {};
	function node(tag, text, cls) {
		var el = document.createElement(tag);
		if (text !== undefined) el.textContent = text;
		if (cls) el.className = cls;
		return el;
	}
	function request(action, data) {
		var form = new URLSearchParams(), controller = new AbortController();
		var timer = setTimeout(function () { controller.abort(); }, 15000);
		form.set('action', action);
		Object.keys(data || {}).forEach(function (key) { form.set(key, data[key]); });
		return fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: form, signal: controller.signal }).then(function (res) {
			return res.json().then(function (json) {
				if (!res.ok || !json.success) throw new Error(json.data && json.data.code || 'network');
				return json.data;
			});
		}).finally(function () { clearTimeout(timer); });
	}
	API.id = function () {
		if (crypto.randomUUID) return crypto.randomUUID();
		var b = crypto.getRandomValues(new Uint8Array(16)); b[6] = b[6] & 15 | 64; b[8] = b[8] & 63 | 128;
		var s = Array.from(b).map(function (x) { return x.toString(16).padStart(2, '0'); }).join('');
		return s.slice(0, 8) + '-' + s.slice(8, 12) + '-' + s.slice(12, 16) + '-' + s.slice(16, 20) + '-' + s.slice(20);
	};
	function invalidate() {
		invalid = true; auth = null;
		document.querySelectorAll('[data-support-plan]').forEach(function (el) { el.hidden = true; el.querySelector('[data-support-items]').replaceChildren(); el.querySelector('[data-support-editor]').replaceChildren(); });
		window.dispatchEvent(new CustomEvent('exw:support-auth', { detail: { auth: false, changed: true } }));
	}
	API.load = function () {
		if (invalid) return Promise.reject(new Error('account'));
		var version = ++loading;
		return request('exw_support_plan_bootstrap', {}).then(function (reply) {
			if (invalid) throw new Error('account');
			if (owner && (!reply.auth || owner !== reply.user)) { invalidate(); throw new Error('account'); }
			if (version !== loading) throw new Error('stale');
			auth = reply;
			if (reply.auth) owner = reply.user;
			return reply;
		});
	};
	API.save = function (change) {
		return API.load().then(function (reply) {
			if (!reply.auth) throw new Error('auth');
			return request('exw_support_plan_save', { user: owner, nonce: reply.nonce, data: JSON.stringify(change) });
		}).then(function (reply) {
			if (invalid || !auth || owner !== auth.user) throw new Error('account');
			loading++; auth.plan = reply.plan;
			return reply;
		}).catch(function (error) { if (['auth', 'account', 'nonce'].indexOf(error.message) !== -1) invalidate(); throw error; });
	};
	API.art = function (item) {
		var art = node('span', undefined, 'sp-art'); art.setAttribute('aria-hidden', 'true');
		if (item.art) art.innerHTML = item.art;
		else art.innerHTML = '<svg viewBox="0 0 40 40" width="36" height="36"><circle cx="20" cy="20" r="14"/><path d="M13 20l5 5 9-11"/></svg>';
		return art;
	};
	function initHome(root) {
		if (root.dataset.supportReady) return;
		root.dataset.supportReady = '1';
		var state = null, actions = {}, busy = false, editing = false, draft = [], op = null, hidden = false;
		var list = root.querySelector('[data-support-items]'), editor = root.querySelector('[data-support-editor]'), status = root.querySelector('[data-support-status]');
		var collapse = root.querySelector('[data-support-collapse]'), body = root.querySelector('#zl-support-body'), anim = null;
		function say(text) { status.textContent = text; }
		function render() {
			if (!state || invalid || hidden) { root.hidden = true; return; }
			root.hidden = !state.items.length;
			list.replaceChildren();
			state.items.forEach(function (row) {
				var item = actions[row.key] || { title: row.title, tip: '' }, card = node('div', undefined, 'sp-card');
				var label = node('label', undefined, 'sp-choice'), input = node('input'); input.type = 'checkbox'; input.checked = row.done; input.disabled = busy || editing;
				var text = node('span', undefined, 'sp-text'); text.appendChild(node('b', item.title));
				if (item.tip) text.appendChild(node('small', item.tip));
				label.append(input, API.art(item), text); card.appendChild(label); card.classList.toggle('is-done', row.done);
				if (item.url) { var link = node('a', 'Открыть практику', 'sp-link'); link.href = item.url; card.appendChild(link); }
				input.addEventListener('change', function () {
					var items = state.items.map(function (x) { return Object.assign({}, x, x.key === row.key ? { done: input.checked } : {}); });
					mutate({ mode: 'edit', items: items });
				});
				list.appendChild(card);
			});
			var done = state.items.filter(function (x) { return x.done; }).length;
			root.querySelector('[data-support-count]').textContent = done === state.items.length ? 'Всё отмечено. Можно оставить план или убрать его.' : done + ' из ' + state.items.length + ' сделано';
			root.querySelectorAll('.zl-support__tools button').forEach(function (b) { b.disabled = busy; });
		}
		function mutate(change) {
			if (busy || !state) return;
			if (!op || JSON.stringify(op.change) !== JSON.stringify(change)) op = { change: JSON.parse(JSON.stringify(change)), mutation: API.id(), revision: state.revision };
			busy = true; render(); say('Сохраняю…');
			API.save(Object.assign({}, change, { revision: op.revision, mutation: op.mutation })).then(function (reply) {
				state = reply.plan; op = null; editing = false; editor.hidden = true; editor.replaceChildren();
				root.querySelector('[data-support-confirm]').hidden = true; say('Сохранено.');
			}).catch(function (error) {
				if (error.message === 'conflict') { op = null; editing = false; editor.hidden = true; refresh(); say('План изменился в другой вкладке. Проверь обновлённый список.'); }
				else say('Не удалось сохранить. Подключись к сети и повтори действие.');
			}).finally(function () { busy = false; render(); editor.querySelectorAll('button, input').forEach(function (el) { el.disabled = false; }); });
		}
		function refresh() {
			return API.load().then(function (reply) {
				if (!reply.auth) { root.hidden = true; return; }
				hidden = false;
				if (busy || editing) { render(); return; }
				state = reply.plan; actions = reply.actions;
				var closed = false; try { closed = localStorage.getItem('exw-support-collapse:' + owner) === '1'; } catch (e) {}
				body.hidden = closed; collapse.setAttribute('aria-expanded', String(!closed)); render();
			}).catch(function () { if (state && !invalid) say('Не удалось обновить план. Подключись к сети.'); });
		}
		root.querySelector('[data-support-edit]').addEventListener('click', function () {
			if (!state || busy || invalid) return;
			editing = true; draft = state.items.map(function (x) { return Object.assign({}, x); }); editor.hidden = false; render(); renderEditor();
		});
		function renderEditor() {
			editor.replaceChildren();
			editor.appendChild(node('h3', 'Что оставить в плане?'));
			Object.keys(actions).forEach(function (key) {
				var label = node('label', undefined, 'sp-editor-choice'), input = node('input'); input.type = 'checkbox'; input.checked = draft.some(function (x) { return x.key === key; });
				label.append(input, node('span', actions[key].title)); editor.appendChild(label);
				input.addEventListener('change', function () { if (input.checked) { if (draft.length >= 20) { input.checked = false; return; } draft.push({ key: key, done: false }); } else draft = draft.filter(function (x) { return x.key !== key; }); });
			});
			draft.filter(function (x) { return x.key.indexOf('custom-') === 0; }).forEach(function (row) {
				var line = node('div', undefined, 'sp-custom'), input = node('input'); input.type = 'text'; input.maxLength = 200; input.value = row.title; input.setAttribute('aria-label', 'Своё действие');
				input.addEventListener('input', function () { row.title = input.value; }); var remove = node('button', 'Убрать'); remove.type = 'button';
				remove.addEventListener('click', function () { draft = draft.filter(function (x) { return x !== row; }); renderEditor(); }); line.append(input, remove); editor.appendChild(line);
			});
			var add = node('button', '+ Своё действие'); add.type = 'button'; add.disabled = draft.length >= 20;
			add.addEventListener('click', function () { draft.push({ key: 'custom-' + API.id(), title: '', done: false }); renderEditor(); var inputs = editor.querySelectorAll('input[type="text"]'); inputs[inputs.length - 1].focus(); });
			var save = node('button', 'Сохранить'), cancel = node('button', 'Отмена'); save.type = cancel.type = 'button';
			save.addEventListener('click', function () { if (draft.some(function (x) { return x.key.indexOf('custom-') === 0 && !x.title.trim(); })) { say('Напиши название своего действия.'); return; } editor.querySelectorAll('button, input').forEach(function (el) { el.disabled = true; }); mutate({ mode: 'edit', items: draft }); });
			cancel.addEventListener('click', function () { editing = false; editor.hidden = true; render(); }); editor.append(add, save, cancel);
		}
		root.querySelector('[data-support-remove]').addEventListener('click', function () { root.querySelector('[data-support-confirm]').hidden = false; root.querySelector('[data-support-remove-no]').focus(); });
		root.querySelector('[data-support-remove-no]').addEventListener('click', function () { root.querySelector('[data-support-confirm]').hidden = true; });
		root.querySelector('[data-support-remove-yes]').addEventListener('click', function () { mutate({ mode: 'remove' }); });
		collapse.addEventListener('click', function () {
			var open = collapse.getAttribute('aria-expanded') !== 'true', height = body.hidden ? 0 : body.getBoundingClientRect().height;
			if (anim) anim.cancel(); body.hidden = false; collapse.setAttribute('aria-expanded', String(open)); collapse.setAttribute('aria-label', open ? 'Свернуть план' : 'Развернуть план');
			try { localStorage.setItem('exw-support-collapse:' + owner, open ? '0' : '1'); } catch (e) {}
			if (!body.animate) { body.hidden = !open; return; }
			anim = body.animate([{ height: height + 'px', opacity: open ? 0 : 1, overflow: 'hidden' }, { height: (open ? body.scrollHeight : 0) + 'px', opacity: open ? 1 : 0, overflow: 'hidden' }], { duration: 220, easing: 'ease', fill: 'both' });
			var current = anim; current.onfinish = function () { if (current !== anim) return; body.hidden = !open; current.cancel(); anim = null; };
		});
		window.addEventListener('pagehide', function () { hidden = true; root.hidden = true; list.replaceChildren(); editor.replaceChildren(); editing = false; });
		window.addEventListener('pageshow', refresh);
		window.addEventListener('online', refresh);
		refresh();
	}
	function run() { document.querySelectorAll('[data-support-plan]').forEach(initHome); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
