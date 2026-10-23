(function () {
	'use strict';
	EXW.supportSession = function (root, describe, renderPast, restart) {
		var q = function (selector) { return root.querySelector(selector); };
		var work = q('[data-sp-work]'), past = q('[data-sp-past]'), status = q('[data-sp-status]');
		var blocked = false, verifying = true, hadAccount = false, active = false, viewing = null;
		var started = 0, duration = 0, last = performance.now(), sid = null, snapshot = null;
		var generation = 0, busy = false, queued = false, confirmed = false, durable = false, delayed = null;
		function lock() { work.disabled = blocked || verifying || busy || queued; }
		function reset() {
			generation++; sid = null; snapshot = null; queued = false; confirmed = false; busy = false; durable = false;
			active = false; delayed = null; duration = 0; viewing = null; past.hidden = true; work.hidden = false;
			q('[data-sp-past-body]').replaceChildren(); status.textContent = ''; lock(); restart();
		}
		function begin() {
			if (blocked || verifying || snapshot) return false;
			if (!active) { started = Math.floor(Date.now() / 1000); last = performance.now(); duration = 0; active = true; }
			return true;
		}
		function phrases() {
			if (root.dataset.exw !== 'self-compassion' || blocked || verifying || !hadAccount) return;
			var version = generation;
			history.supportPhrases().then(function (reply) {
				if (blocked || version !== generation) return;
				var box = q('[data-sp-phrases]'); box.replaceChildren();
				reply.phrases.forEach(function (item) {
					var row = document.createElement('div'); row.className = 'sp-saved-phrase';
					var text = document.createElement('p'); text.textContent = item.text; row.appendChild(text);
					var remove = document.createElement('button'); remove.type = 'button'; remove.className = 'exw-btn exw-btn--link'; remove.textContent = 'Убрать фразу';
					remove.addEventListener('click', function () {
						if (!window.confirm('Убрать эту фразу из слов поддержки? Прохождение останется в истории.')) return;
						remove.disabled = true;
						history.removeSupportPhrase(item.id).then(phrases).catch(function () { if (!blocked) { status.textContent = 'Не удалось убрать фразу. Подключись к сети и повтори.'; remove.disabled = false; } });
					}); row.appendChild(remove); box.appendChild(row);
				});
				q('[data-sp-saved]').hidden = !reply.phrases.length;
			}).catch(function () {});
		}
		root.addEventListener('exw:history-auth', function (event) {
			if (!event.detail.auth && hadAccount) {
				blocked = true; reset();
				var gallery = q('[data-sp-phrases]'); if (gallery) { gallery.replaceChildren(); q('[data-sp-saved]').hidden = true; }
				status.textContent = 'Аккаунт изменился. Обнови страницу, чтобы продолжить.';
				return;
			}
			hadAccount = hadAccount || event.detail.auth; verifying = false; last = performance.now(); lock();
		});
		var history = EXW.history(root, describe);
		root.addEventListener('exw:history-loaded', phrases);
		root.addEventListener('exw:history-saved', function (event) {
			if (blocked || event.detail.sid !== sid) return;
			confirmed = true; status.textContent = event.detail.deleted ? 'Запись удалена.' : 'Сохранено в личной истории.';
			root.dispatchEvent(new CustomEvent('exw:support-saved')); phrases();
		});
		root.addEventListener('exw:history-open', function (event) {
			if (blocked || !event.detail.data || event.detail.data.widget !== root.dataset.exw) return;
			viewing = event.detail.id; work.hidden = true; past.hidden = false; last = performance.now();
			var body = q('[data-sp-past-body]'); body.replaceChildren(); renderPast(body, event.detail.data);
			past.scrollIntoView({ behavior: 'smooth', block: 'start' }); q('[data-sp-past-title]').focus({ preventScroll: true });
		});
		function closePast() { viewing = null; past.hidden = true; work.hidden = false; last = performance.now(); q('[data-sp-past-body]').replaceChildren(); }
		q('[data-sp-close]').addEventListener('click', closePast);
		root.addEventListener('exw:history-deleted', function (event) {
			if (viewing === event.detail.id) closePast();
			if (sid && event.detail.sid === sid) reset();
			phrases();
		});
		function finish(state) {
			if (blocked || verifying || busy) return Promise.reject(new Error('account'));
			if (queued) return Promise.resolve({ queued: true });
			if (!snapshot) {
				var ended = Math.floor(Date.now() / 1000);
				snapshot = { schema: 1, widget: root.dataset.exw, started: started, ended: ended, duration: Math.min(ended - started, Math.floor(duration)), state: JSON.parse(JSON.stringify(state)) };
				sid = EXW.sessionId(); active = false; delayed = null;
			}
			var version = generation; busy = true; lock(); status.textContent = 'Сохраняем…';
			return history.save(snapshot, sid).then(function (reply) {
				if (blocked || version !== generation) throw new Error('account');
				queued = true; durable = reply.durable;
				if (!confirmed) status.textContent = durable ? 'В очереди. Сохранится после подключения.' : 'Ожидает отправки. Оставь страницу открытой до подключения.';
				return reply;
			}).catch(function (error) {
				if (!blocked && version === generation) status.textContent = 'Не удалось сохранить. Войди в аккаунт или подключись к сети и повтори.';
				throw error;
			}).finally(function () { if (version === generation && !blocked) { busy = false; lock(); } });
		}
		q('[data-sp-again]').addEventListener('click', function () {
			if (!blocked && !verifying && !busy && (!queued || durable || confirmed)) reset();
		});
		function verify() {
			if (blocked) return;
			verifying = true; lock(); last = performance.now();
			history.refresh().then(function () { if (!blocked) { verifying = false; lock(); phrases(); } }).catch(function () {
				if (!blocked) status.textContent = 'Подключись к сети для проверки аккаунта и продолжения.';
			});
		}
		document.addEventListener('visibilitychange', function () { last = performance.now(); if (document.hidden) { verifying = true; lock(); } else verify(); });
		window.addEventListener('pagehide', function () { verifying = true; lock(); });
		window.addEventListener('pageshow', function (event) { last = performance.now(); if (event.persisted) verify(); });
		window.addEventListener('online', verify);
		function tick(now) {
			var dt = Math.max(0, Math.min(1, (now - last) / 1000)); last = now;
			if (active && !document.hidden && !blocked && !verifying && viewing === null) {
				duration += dt;
				if (delayed) { delayed.left -= dt; if (delayed.left <= 0) { var fn = delayed.run; delayed = null; fn(); } }
			}
			requestAnimationFrame(tick);
		}
		work.addEventListener('input', begin); work.addEventListener('click', begin);
		lock(); requestAnimationFrame(tick);
		return { begin: begin, finish: finish, reset: reset, defer: function (seconds, run) { delayed = { left: seconds, run: run }; }, cancelDelay: function () { delayed = null; }, frozen: function () { return blocked || verifying || busy || !!snapshot; } };
	};
	EXW.supportScale = function (host, value, onChange) {
		host.replaceChildren(); var options = document.createElement('div'); options.className = 'sp-scale';
		for (var i = 0; i <= 10; i++) {
			var button = document.createElement('button'); button.type = 'button'; button.textContent = i;
			button.setAttribute('aria-label', i + ' из 10'); button.setAttribute('aria-pressed', String(i === value));
			button.addEventListener('click', function (event) {
				var chosen = Number(event.currentTarget.textContent);
				options.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(Number(b.textContent) === chosen)); });
				onChange(chosen);
			}); options.appendChild(button);
		}
		host.appendChild(options);
		var legend = document.createElement('div'); legend.className = 'sp-scale-legend';
		legend.innerHTML = '<span>Совсем не задевает</span><span>Очень сильно</span>'; host.appendChild(legend);
	};
	EXW.supportText = function (host, tag, text, className) {
		var el = document.createElement(tag); el.textContent = text; if (className) el.className = className; host.appendChild(el); return el;
	};
})();
