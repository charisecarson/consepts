(function () {
	'use strict';
	var cfg = window.EXW_HISTORY || {};
	var dbPromise;

	function database() {
		if (!dbPromise) {
			dbPromise = new Promise(function (resolve, reject) {
				if (!window.indexedDB) { reject(new Error('storage')); return; }
				var request = indexedDB.open('zenlib-practice-history', 1);
				request.onupgradeneeded = function () {
					request.result.createObjectStore('pending', { keyPath: 'key' });
				};
				request.onsuccess = function () { resolve(request.result); };
				request.onerror = function () { dbPromise = null; reject(request.error); };
			});
		}
		return dbPromise;
	}

	function storage(method, value) {
		return database().then(function (db) {
			return new Promise(function (resolve, reject) {
				var tx = db.transaction('pending', method === 'getAll' ? 'readonly' : 'readwrite');
				var request = tx.objectStore('pending')[method](value);
				tx.oncomplete = function () { resolve(request.result); };
				tx.onerror = tx.onabort = function () { reject(tx.error || new Error('storage')); };
			});
		});
	}

	function request(action, values) {
		var form = new URLSearchParams();
		var controller = typeof AbortController === 'function' ? new AbortController() : null;
		var timeout = controller ? setTimeout(function () { controller.abort(); }, 15000) : null;
		form.set('action', action);
		Object.keys(values || {}).forEach(function (key) { form.set(key, values[key]); });
		return fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: form, signal: controller ? controller.signal : undefined }).then(function (response) {
			return response.json().then(function (json) {
				if (!response.ok || !json.success) {
					var error = new Error(json.data && json.data.code || 'network');
					error.code = error.message;
					throw error;
				}
				return json.data;
			});
		}).finally(function () { clearTimeout(timeout); });
	}

	EXW.sessionId = function () {
		if (crypto.randomUUID) return crypto.randomUUID();
		var bytes = crypto.getRandomValues(new Uint8Array(16));
		bytes[6] = bytes[6] & 15 | 64;
		bytes[8] = bytes[8] & 63 | 128;
		var hex = Array.prototype.map.call(bytes, function (b) { return b.toString(16).padStart(2, '0'); }).join('');
		return hex.slice(0, 8) + '-' + hex.slice(8, 12) + '-' + hex.slice(12, 16) + '-' + hex.slice(16, 20) + '-' + hex.slice(20);
	};

	EXW.history = function (root, describe) {
		var panel = root.querySelector('[data-history]');
		var status = panel.querySelector('[data-history-status]');
		var list = panel.querySelector('[data-history-list]');
		var more = panel.querySelector('[data-history-more]');
		var selected = panel.querySelector('[data-history-selected]');
		var selection = panel.querySelector('[data-history-selection]');
		var auth = null, owner = null, page = 1, items = [], loading = false, accountChanged = false, loadPromise = null, listVersion = 0;
		var memory = {}, syncing = false, timer = null, retry = 2000;

		function announce(text) { status.textContent = text; }
		function boot() {
			if (accountChanged) return Promise.reject(new Error('account'));
			return request('exw_history_bootstrap', { practice: cfg.practice }).then(function (data) {
				if (accountChanged) throw new Error('account');
				if (owner && (!data.auth || data.user !== owner)) {
					accountChanged = true;
					auth = null;
					root.dispatchEvent(new CustomEvent('exw:history-auth', { detail: { auth: false } }));
					items = []; list.replaceChildren(); selection.hidden = true; more.hidden = true;
					throw new Error('account');
				}
				auth = data;
				if (data.auth) {
					owner = data.user;
					selection.hidden = false;
					selected.checked = data.selected;
				} else {
					selection.hidden = true;
					announce('Войди, чтобы сохранять и просматривать историю.');
					var link = document.createElement('a');
					link.href = cfg.login; link.textContent = 'Войти';
					status.appendChild(document.createTextNode(' ')); status.appendChild(link);
				}
				root.dispatchEvent(new CustomEvent('exw:history-auth', { detail: { auth: data.auth } }));
				return data;
			});
		}

		function render() {
			list.replaceChildren();
			items.forEach(function (item) {
				var li = document.createElement('li');
				var btn = document.createElement('button');
				btn.type = 'button'; btn.className = 'exw-history__item';
				var date = document.createElement('strong'); date.textContent = item.date;
				var detail = document.createElement('span');
				var count = Object.keys(item.data.state || {}).filter(function (key) { return item.data.state[key]; }).length;
				detail.textContent = describe ? describe(item.data) : (item.data.mode === 'scan' ? 'Сканирование' : 'Свободный выбор') + ' · отмечено зон: ' + count;
				if (root.dataset && root.dataset.exw === 'thought-analysis') {
					date.textContent = item.data.state.autoThought || 'Без записанной мысли';
					var before = document.createElement('span'), after = document.createElement('span'); before.textContent = 'Было ' + item.data.state.beliefInitial * 10 + '%'; after.textContent = 'Стало ' + item.data.state.beliefFinal * 10 + '%'; detail.replaceChildren(before, after);
					detail.className = 'ta-history-compare';
					var stamp = document.createElement('small'); stamp.textContent = item.date;
					var text = document.createElement('span'); text.className = 'ta-history-text'; text.appendChild(date); text.appendChild(stamp); btn.appendChild(text); btn.appendChild(detail);
				} else if (root.dataset && root.dataset.exw === 'three-scenarios') {
					date.textContent = item.data.state.about;
					if (item.data.schema === 3) {
						var choice = item.data.state.selectedScenario, probability = item.data.state[{ worst: 'probabilityWorst', real: 'probabilityReal', best: 'probabilityBest' }[choice]];
						detail.textContent = { worst: 'Худший', real: 'Средний', best: 'Лучший' }[choice] + ' · ' + (probability === null ? 'без оценки' : probability + '%');
					} else if (item.data.schema === 2) {
						detail.textContent = 'Вероятный: ' + (item.data.state.probabilityReal === null ? 'без оценки' : item.data.state.probabilityReal + '%');
					} else {
						var initial = document.createElement('span'), final = document.createElement('span');
						initial.textContent = 'До: ' + (item.data.state.probabilityBefore === null ? 'без оценки' : item.data.state.probabilityBefore + '%');
						final.textContent = 'После: ' + (item.data.state.probabilityAfter === null ? 'без оценки' : item.data.state.probabilityAfter + '%'); detail.replaceChildren(initial, final);
					}
					detail.className = 'ts-history-compare';
					var tsStamp = document.createElement('small'); tsStamp.textContent = item.date;
					var tsText = document.createElement('span'); tsText.className = 'ts-history-text'; tsText.appendChild(date); tsText.appendChild(tsStamp); btn.appendChild(tsText); btn.appendChild(detail);
				} else if (root.dataset && root.dataset.exw === 'action-start') {
					date.textContent = item.data.task + ' · ' + item.date;
					btn.appendChild(date); btn.appendChild(detail);
				} else if (root.dataset && root.dataset.exw === 'thought-sort') {
					date.textContent = item.data.state.items[0].t;
					var thStamp = document.createElement('small'); thStamp.textContent = item.date;
					var thText = document.createElement('span'); thText.className = 'th-history-text'; thText.appendChild(date); thText.appendChild(thStamp);
					detail.className = 'th-history-count'; btn.appendChild(thText); btn.appendChild(detail);
				} else { btn.appendChild(date); btn.appendChild(detail); }
				btn.addEventListener('click', function () {
					root.dispatchEvent(new CustomEvent('exw:history-open', { detail: item }));
				});
				var remove = document.createElement('button');
				remove.type = 'button'; remove.className = 'exw-history__delete'; remove.textContent = 'Удалить';
				remove.setAttribute('aria-label', 'Удалить запись: ' + date.textContent + ', ' + item.date);
				var confirmation = document.createElement('div'); confirmation.className = 'exw-history__confirm'; confirmation.hidden = true;
				var question = document.createElement('span'); question.textContent = 'Удалить эту запись из истории?';
				var yes = document.createElement('button'), no = document.createElement('button');
				yes.type = no.type = 'button'; yes.textContent = 'Удалить запись'; no.textContent = 'Отмена';
				remove.addEventListener('click', function () { confirmation.hidden = false; remove.hidden = true; no.focus(); });
				no.addEventListener('click', function () { confirmation.hidden = true; remove.hidden = false; remove.focus(); });
				yes.addEventListener('click', function () {
					yes.disabled = no.disabled = btn.disabled = true;
					boot().then(function () {
						if (!auth || !auth.auth) throw new Error('auth');
						return request('exw_history_delete', { practice: auth.practice, nonce: auth.nonce, id: item.id });
					}).then(function () {
						if (accountChanged || !auth || !auth.auth) throw new Error('account');
						listVersion++; items = items.filter(function (row) { return row.id !== item.id; }); render();
						root.dispatchEvent(new CustomEvent('exw:history-deleted', { detail: { id: item.id, sid: item.sid } }));
						announce('Запись удалена.');
						panel.querySelector('[data-history-refresh]').focus();
						return load(true);
					}).catch(function () { announce('Не удалось удалить запись. Подключись к сети и попробуй ещё раз.'); }).finally(function () { yes.disabled = no.disabled = btn.disabled = false; });
				});
				confirmation.appendChild(question); confirmation.appendChild(yes); confirmation.appendChild(no);
				li.className = 'exw-history__row'; li.appendChild(btn); li.appendChild(remove); li.appendChild(confirmation); list.appendChild(li);
			});
		}

		function load(reset) {
			if (!auth || !auth.auth) return Promise.resolve();
			if (loading) return reset ? loadPromise.then(function () { return load(true); }) : loadPromise;
			loading = true; more.disabled = true;
			var requested = reset ? 1 : page + 1, version = listVersion;
			loadPromise = boot().then(function () {
				return request('exw_history_list', { practice: auth.practice, nonce: auth.nonce, page: requested });
			}).then(function (data) {
				if (accountChanged || !auth || !auth.auth) throw new Error('account');
				if (version !== listVersion) return;
				page = requested; items = reset ? data.items : items.concat(data.items);
				if (data.stats) root.dispatchEvent(new CustomEvent('exw:history-stats', { detail: data.stats }));
				render(); more.hidden = !data.more;
				root.dispatchEvent(new CustomEvent('exw:history-loaded', { detail: { items: items, total: data.total } }));
				announce(root.dataset && root.dataset.exw === 'idea-bank' ? (data.total ? 'Идей в банке: ' + data.total : 'Здесь появятся твои записки.') : root.dataset && root.dataset.exw === 'purchase' ? (data.total ? 'Покупок в истории: ' + data.total : 'Здесь появятся твои покупки и решения.') : (data.total ? 'Прохождений: ' + data.total : 'Здесь появятся завершённые прохождения.'));
			}).catch(function () { announce('Не удалось загрузить историю. Попробуй ещё раз при подключении к сети.'); }).finally(function () {
				loading = false; more.disabled = false;
			});
			return loadPromise;
		}

		function pending() {
			return storage('getAll').catch(function () { return []; }).then(function (entries) {
				var all = {};
				entries.concat(Object.values(memory)).forEach(function (entry) {
					if (auth && entry.user === auth.user && entry.practice === auth.practice) all[entry.key] = entry;
				});
				return Object.values(all);
			});
		}

		function schedule() {
			clearTimeout(timer);
			timer = setTimeout(flush, retry);
			retry = Math.min(retry * 2, 60000);
		}

		function flush() {
			if (syncing || !auth || !auth.auth || !navigator.onLine) return Promise.resolve();
			syncing = true;
			return boot().then(pending).then(function (entries) {
				return entries.reduce(function (chain, entry) {
					return chain.then(function () {
						return request('exw_history_save', { practice: entry.practice, nonce: auth.nonce, sid: entry.sid, data: JSON.stringify(entry.data) });
					}).then(function (reply) {
						delete memory[entry.key];
						return storage('delete', entry.key).catch(function () {}).then(function () {
							root.dispatchEvent(new CustomEvent(reply.deleted ? 'exw:history-deleted' : 'exw:history-saved', { detail: { sid: entry.sid, id: reply.id } }));
						});
					});
				}, Promise.resolve()).then(function () { if (entries.length) return load(true); });
			}).then(function () { retry = 2000; }).catch(function (error) {
				announce(error.message === 'account' ? 'Аккаунт изменился. Обнови страницу для работы с историей.' : 'Прохождение ожидает отправки. История обновится после восстановления соединения.');
				if (error.message !== 'account') schedule();
			}).finally(function () { syncing = false; });
		}

		selected.addEventListener('change', function () {
			var desired = selected.checked;
			selected.disabled = true;
			boot().then(function () {
				return request('exw_history_select', { practice: auth.practice, nonce: auth.nonce, selected: desired ? '1' : '0' });
			}).then(function (data) {
				selected.checked = data.selected;
				announce(data.selected ? 'Практика выбрана для общей сводки.' : 'Практика исключена из сводки. История сохранена.');
			}).catch(function () {
				selected.checked = !desired;
				announce('Не удалось изменить выбор. Подключись к сети и попробуй ещё раз.');
			}).finally(function () { selected.disabled = false; });
		});
		more.addEventListener('click', function () { load(false); });
		panel.querySelector('[data-history-refresh]').addEventListener('click', function () {
			boot().then(function () { return load(true); }).then(flush).catch(function () { announce('Для истории нужно подключение к сети.'); });
		});
		panel.addEventListener('toggle', function () { if (panel.open) load(true); });
		window.addEventListener('online', flush);
		window.addEventListener('pagehide', function () { clearTimeout(timer); });
		function openLinked() {
			var search = window.location ? new URLSearchParams(window.location.search) : null;
			var id = search && search.get('ex_session');
			if (!id || !/^[1-9][0-9]*$/.test(id)) return Promise.resolve();
			return boot().then(function () {
				if (!auth || !auth.auth) throw new Error('auth');
				return request('exw_history_read', { practice: auth.practice, nonce: auth.nonce, id: id });
			}).then(function (item) {
				if (accountChanged || !auth || !auth.auth) throw new Error('account');
				root.dispatchEvent(new CustomEvent('exw:history-open', { detail: item }));
				if (root.scrollIntoView) root.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}).catch(function () { announce('Это прохождение недоступно. Открой историю или вернись в сводку.'); panel.open = true; });
		}
		boot().then(function (data) { if (data.auth) return load(true).then(flush).then(openLinked); }).catch(function () { announce('История станет доступна при подключении к сети.'); });

		return {
			save: function (data, sid) {
				if (!auth || !auth.auth) return Promise.reject(new Error('auth'));
				var entry = { key: auth.user + ':' + sid, user: auth.user, sid: sid, practice: auth.practice, data: data };
				memory[entry.key] = entry;
				return storage('put', entry).then(function () {
					flush(); return { queued: true, durable: true };
				}).catch(function () {
					flush(); return { queued: true, durable: false };
				});
			},
			removeSupportPhrase: function (id) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_support_phrase_remove', { practice: auth.practice, nonce: auth.nonce, id: id });
				}).then(function (reply) { if (accountChanged || !auth || !auth.auth) throw new Error('account'); return reply; });
			},
			supportPhrases: function () {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_support_phrases', { practice: auth.practice, nonce: auth.nonce });
				}).then(function (reply) { if (accountChanged || !auth || !auth.auth) throw new Error('account'); return reply; });
			},
			updatePleasant: function (id, value) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_pleasant_plan_update', { practice: auth.practice, nonce: auth.nonce, id: id, data: JSON.stringify(value) });
				}).then(function (reply) { if (accountChanged || !auth || !auth.auth) throw new Error('account'); listVersion++; load(true); return reply; });
			},
			updateIdea: function (id, status) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_idea_bank_decide', { practice: auth.practice, nonce: auth.nonce, id: id, status: status });
				}).then(function (data) { load(true); return data; });
			},
			purchaseRead: function (id) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_purchase_read', { practice: auth.practice, nonce: auth.nonce, id: id });
				});
			},
			purchaseSummary: function (page) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_purchase_summary', { practice: auth.practice, nonce: auth.nonce, page: page });
				});
			},
			updatePurchase: function (id, status) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_purchase_decide', { practice: auth.practice, nonce: auth.nonce, id: id, status: status });
				}).then(function (data) { load(true); return data; });
			},
			readDraft: function () {
				if (!auth || !auth.auth || accountChanged) return null;
				try { return JSON.parse(localStorage.getItem('exw-draft:' + auth.user + ':' + auth.practice) || 'null'); } catch (error) { return null; }
			},
			writeDraft: function (value) {
				if (!auth || !auth.auth || accountChanged) return;
				var key = 'exw-draft:' + auth.user + ':' + auth.practice;
				try { if (value === null) localStorage.removeItem(key); else localStorage.setItem(key, JSON.stringify(value)); } catch (error) {}
			},
			updateThoughtSort: function (sid, data, base) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_thought_sort_update', { practice: auth.practice, nonce: auth.nonce, sid: sid, data: JSON.stringify(data), base: JSON.stringify(base) });
				}).then(function (reply) { if (accountChanged || !auth || !auth.auth) throw new Error('account'); listVersion++; load(true); return reply; });
			},
			thoughtSortPlan: function (sid) {
				return boot().then(function () {
					if (!auth || !auth.auth) throw new Error('auth');
					return request('exw_thought_sort_plan', { practice: auth.practice, nonce: auth.nonce, sid: sid });
				});
			},
			refresh: function () { return boot().then(function () { return load(true); }); }
		};
	};
})();






