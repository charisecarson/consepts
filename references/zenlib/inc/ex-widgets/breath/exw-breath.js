(function () {
	'use strict';
	EXW.init('breath', function (root) {
		var player = root.querySelector('.zbr');
		var cfg;
		try { cfg = JSON.parse(player.getAttribute('data-breath-config')); } catch (e) { return; }
		var patterns = cfg.patterns;
		var q = function (s) { return player.querySelector(s); };
		var qa = function (s) { return Array.prototype.slice.call(player.querySelectorAll(s)); };
		var store = {
			get: function (k) { try { return localStorage.getItem('zl-breath-' + k); } catch (e) { return null; } },
			set: function (k, v) { try { localStorage.setItem('zl-breath-' + k, v); } catch (e) {} }
		};
		var sounds = ['birds', 'relax', 'rain', 'forest', 'breath'];
		var views = ['circle', 'lungs', 'line', 'geometry'];
		var music = sounds.indexOf(store.get('music')) >= 0 ? store.get('music') : 'birds';
		var vibration = store.get('vibration') === '1';
		var sound = false, ambient = null, audition = null, auditionTimer = null;
		var key = patterns[cfg.default] ? cfg.default : 'box';
		var view = 'circle', edges = [], resumeAfterSettings = false;
		var st = { mode: 'idle', elapsed: 0, started: 0, sid: '', lastPhase: -1 };
		var last = performance.now(), pendingRecord = null, saved = {}, saving = {}, failed = {};
		var history = EXW.history(root, function (data) {
			var p = patterns[data.mode];
			return (p ? p.name + ' · ' + p.count : 'Дыхание') + ' · ' + clock(data.duration) + (data.completed ? ' · завершено' : ' · закончено раньше');
		});
		var labels = { in: 'Вдох носом', in2: 'Ещё немного воздуха', out: 'Выдох ртом', hold: 'Пауза после вдоха', rest: 'Пауза после выдоха' };
		var hints = { in: 'Живот мягко поднимается. Плечи остаются расслабленными.', in2: 'Не выдыхая, добери немного воздуха коротким вдохом носом.', out: 'Живот опускается. Выдыхай медленно, словно остужаешь чай.', hold: 'Не набирай воздух и не выдыхай. Расслабь плечи и челюсть.', rest: 'Подожди до следующего вдоха, без напряжения.' };
		var playSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l12-7z"/></svg>';
		var pauseSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>';

		function clock(seconds) {
			return String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(Math.floor(seconds % 60)).padStart(2, '0');
		}
		function requestedTechnique() {
			var hash = location.hash.match(/^#breath=([a-z]+)$/);
			var value = hash ? hash[1] : new URLSearchParams(location.search).get('breath');
			return typeof value === 'string' && Object.prototype.hasOwnProperty.call(patterns, value) ? value : null;
		}
		function sample(time) {
			var seq = patterns[key].seq;
			var total = seq.reduce(function (sum, phase) { return sum + phase[1]; }, 0);
			var x = time % total, acc = 0;
			for (var i = 0; i < seq.length; i++) {
				var phase = seq[i];
				if (x < acc + phase[1] || i === seq.length - 1) {
					var f = Math.min(1, (x - acc) / phase[1]);
					var eased = f * f * (3 - 2 * f);
					var start = seq[(i - 1 + seq.length) % seq.length][2];
					return { i: i, f: f, phase: phase[0], level: start + (phase[2] - start) * eased, remain: phase[1] - (x - acc), fraction: x / total, cycle: Math.floor(time / total) };
				}
				acc += phase[1];
			}
		}
		function shape() {
			var seq = patterns[key].seq, pts;
			if (seq.length === 3) {
				var sides = seq.map(function (p) { return p[1]; });
				var max = Math.max.apply(null, sides);
				if (max >= sides.reduce(function (a, b) { return a + b; }, 0) - max) {
					sides = sides.map(function (n) { return n + max; });
				}
				var scale = 175 / Math.max.apply(null, sides), a = sides[0] * scale, b = sides[1] * scale, c = sides[2] * scale;
				var x = (a * a + c * c - b * b) / (2 * a), y = Math.sqrt(Math.max(1, c * c - x * x));
				var minX = Math.min(0, a, x), maxX = Math.max(0, a, x);
				var offX = 130 - (minX + maxX) / 2, offY = 130 - y / 2;
				pts = [[offX, offY], [offX + a, offY], [offX + x, offY + y]];
			} else {
				var ratio = seq.length === 2 ? seq[0][1] / seq[1][1] : 1;
				var width = ratio <= 1 ? 176 * ratio : 176;
				var height = ratio <= 1 ? 176 : 176 / ratio;
				pts = [[130 - width / 2, 130 - height / 2], [130 + width / 2, 130 - height / 2], [130 + width / 2, 130 + height / 2], [130 - width / 2, 130 + height / 2]];
			}
			var d = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0] + ' ' + p[1]; }).join('') + 'Z';
			q('[data-shape-base]').setAttribute('d', d);
			q('[data-square-line]').setAttribute('d', d);
			edges = pts.map(function (p, i) { return Math.hypot(pts[(i + 1) % pts.length][0] - p[0], pts[(i + 1) % pts.length][1] - p[1]); });
			q('[data-square-count]').setAttribute('x', pts.reduce(function (s, p) { return s + p[0]; }, 0) / pts.length);
			q('[data-square-count]').setAttribute('y', pts.reduce(function (s, p) { return s + p[1]; }, 0) / pts.length + 5);
			var icon = pts.length === 3 ? '<path d="m12 3 10 18H2z"/>' : seq.length === 2 ? '<rect x="6" y="3" width="12" height="18" rx="2"/>' : '<rect x="4" y="4" width="16" height="16" rx="2"/>';
			q('[data-br-view="geometry"]').innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">' + icon + '</svg>';
		}
		function selectView(value, persist) {
			view = views.indexOf(value) >= 0 ? value : 'circle';
			qa('[data-graphic]').forEach(function (g) { g.toggleAttribute('hidden', g.getAttribute('data-graphic') !== view); });
			qa('[data-br-view]').forEach(function (btn) { btn.setAttribute('aria-pressed', String(btn.dataset.brView === view)); });
			if (persist) store.set('view-' + key, view);
		}
		function stopAudition() {
			clearTimeout(auditionTimer);
			if (audition) { audition.stop(); audition = null; }
		}
		function syncAudio() {
			if (ambient) { ambient.stop(); ambient = null; }
			var audio = window.EXWBreathAudio;
			if (sound && st.mode === 'run' && !document.hidden) {
				if (audio && audio.ensure()) ambient = audio[music]();
				else { sound = false; q('[data-br-status]').textContent = 'Звук недоступен в этом браузере.'; }
			}
			q('[data-br-sound]').setAttribute('aria-pressed', String(sound));
			q('[data-br-sound]').setAttribute('aria-label', sound ? 'Выключить звук' : 'Включить звук');
		}
		function controls() {
			q('[data-br-play]').innerHTML = st.mode === 'run' ? pauseSvg : playSvg;
			q('[data-br-play]').setAttribute('aria-label', st.mode === 'run' ? 'Пауза' : st.mode === 'idle' ? 'Начать дыхание' : 'Продолжить');
			q('[data-br-finish]').hidden = st.elapsed < 1 || st.mode === 'done';
			q('[data-br-vibrate]').setAttribute('aria-pressed', String(vibration));
			q('[data-br-vibrate]').setAttribute('aria-label', vibration ? 'Выключить вибрацию' : 'Включить вибрацию');
		}
		function setRunning(run) {
			stopAudition();
			if (run && !st.sid) {
				st.sid = EXW.sessionId(); st.started = Math.floor(Date.now() / 1000);
			}
			st.mode = run ? 'run' : 'pause'; st.lastPhase = -1; last = performance.now();
			controls(); syncAudio();
		}
		function showResult(data, date, previous) {
			q('[data-br-player]').hidden = true; q('[data-br-panel]').hidden = true; q('[data-br-result]').hidden = false;
			var p = patterns[data.mode];
			q('[data-br-result-title]').textContent = previous ? 'Прошлое прохождение' : data.completed ? 'Дыхание завершено' : 'Практика закончена';
			q('[data-br-result-detail]').textContent = (p ? p.name + ' · ' + p.count : 'Дыхание') + ' · ' + clock(data.duration) + (data.completed ? ' · завершено' : ' · закончено раньше') + (date ? ' · ' + date : '');
			q('[data-br-resume]').hidden = !previous;
			q('[data-br-retry]').hidden = true;
			q('[data-br-result-status]').textContent = previous ? '' : pendingRecord && saved[pendingRecord.sid] === 'delivered' ? 'Прохождение сохранено в личной истории.' : pendingRecord && saved[pendingRecord.sid] ? 'Прохождение ожидает отправки.' : 'Сохранение прохождения…';
			if (!previous && pendingRecord && failed[pendingRecord.sid]) q('[data-br-retry]').hidden = false;
			q('[data-br-result-title]').focus();
		}
		function saveRecord(record, visible) {
			if (!record || saved[record.sid] || saving[record.sid]) return;
			saving[record.sid] = true;
			history.save(record.data, record.sid).then(function (result) {
				if (saved[record.sid] !== 'delivered') saved[record.sid] = true;
				delete failed[record.sid];
				q('[data-br-retry-pending]').hidden = !Object.keys(failed).length;
				if (visible && pendingRecord === record && saved[record.sid] !== 'delivered') q('[data-br-result-status]').textContent = result.durable ? 'Прохождение в очереди отправки. Оно сохранится при подключении к сети.' : 'Прохождение ожидает отправки. Держи страницу открытой до подключения к сети.';
			}).catch(function () {
				failed[record.sid] = record;
				q('[data-br-retry-pending]').hidden = false;
				q('[data-br-status]').textContent = 'Предыдущее прохождение не сохранено. Войди в аккаунт и повтори сохранение.';
				if (visible && pendingRecord === record) {
					q('[data-br-result-status]').textContent = 'Не удалось поставить прохождение в очередь. Войди в аккаунт и повтори сохранение.';
					q('[data-br-retry]').hidden = false;
				}
			}).finally(function () { delete saving[record.sid]; });
		}
		function finish(complete, visible) {
			if (st.mode === 'done' || !st.sid || st.elapsed < 1) return;
			st.mode = 'done'; syncAudio(); controls();
			var target = patterns[key].target;
			var data = { schema: 1, widget: 'breath', mode: key, started: st.started, ended: Math.floor(Date.now() / 1000), duration: complete ? target : Math.min(target, Math.max(1, Math.floor(st.elapsed))), target: target, completed: !!complete, visual: view };
			var record = { sid: st.sid, data: data };
			if (visible) { pendingRecord = record; showResult(data, '', false); }
			saveRecord(record, visible);
		}
		function chooseTechnique(value) {
			if (!Object.prototype.hasOwnProperty.call(patterns, value)) return;
			if (st.mode !== 'done' && st.elapsed >= 1) finish(false, false);
			key = value; st = { mode: 'idle', elapsed: 0, started: 0, sid: '', lastPhase: -1 }; resumeAfterSettings = false;
			q('[data-br-name]').textContent = patterns[key].name;
			q('[data-br-badge]').textContent = patterns[key].count;
			q('[data-br-action]').textContent = patterns[key].action;
			q('[data-square-count]').textContent = patterns[key].count;
			q('.zbr-progress').setAttribute('aria-valuemax', patterns[key].target);
			qa('[data-br-technique]').forEach(function (btn) { btn.setAttribute('aria-pressed', String(btn.dataset.brTechnique === key)); });
			shape();
			selectView(store.get('view-' + key) || (key === 'box' ? 'geometry' : 'circle'), false);
			var total = patterns[key].seq.reduce(function (s, p) { return s + p[1]; }, 0), d = '';
			for (var i = 0; i <= 160; i++) { var p = sample(i * total / 160); d += (i ? 'L' : 'M') + (20 + 220 * i / 160) + ' ' + (211 - 156 * p.level); }
			q('[data-wave]').setAttribute('d', d);
			q('[data-br-status]').textContent = Object.keys(failed).length ? 'Предыдущее прохождение не сохранено. Повтори сохранение после входа в аккаунт.' : '';
			controls(); syncAudio();
		}
		function filterTechniques(value) {
			qa('[data-br-filter]').forEach(function (btn) { btn.setAttribute('aria-pressed', String(btn.dataset.brFilter === value)); });
			qa('[data-br-technique]').forEach(function (btn) {
				btn.hidden = value !== 'all' && patterns[btn.dataset.brTechnique].purposes.indexOf(value) < 0;
			});
		}
		function settings(open) {
			q('[data-br-settings]').setAttribute('aria-expanded', String(open));
			if (open) { resumeAfterSettings = st.mode === 'run'; if (resumeAfterSettings) setRunning(false); }
			q('[data-br-panel]').hidden = !open; q('[data-br-player]').hidden = open; q('[data-br-result]').hidden = true;
			if (open) q('[data-br-settings-title]').focus({ preventScroll: true });
			else { stopAudition(); if (resumeAfterSettings) setRunning(true); resumeAfterSettings = false; q('[data-br-settings]').focus({ preventScroll: true }); }
		}
		function phaseText(p) {
			var label = labels[p.phase], hint = hints[p.phase];
			if (key === 'nadi') {
				var left = p.cycle % 2 === 0;
				if (p.phase === 'in') { label = 'Вдох через ' + (left ? 'левую' : 'правую') + ' ноздрю'; hint = 'Мягко закрой ' + (left ? 'правую' : 'левую') + ' ноздрю. Вдохни без усилия.'; }
				if (p.phase === 'out') { label = 'Выдох через ' + (left ? 'правую' : 'левую') + ' ноздрю'; hint = 'Смени ноздрю. Медленно выдохни, не напрягая лицо.'; }
				if (p.phase === 'hold') hint = 'Мягко закрой обе ноздри. Не удерживай дыхание через усилие.';
			} else if (key === 'bee' && p.phase === 'out') { label = 'Мягкое гудение'; hint = 'Выдыхай с закрытым ртом и звуком «м-м-м». Расслабь лицо, не выжимай воздух.'; }
			else if (key === 'relax' && p.phase === 'in') hint = 'Вдохни носом медленно и бесшумно. Плечи остаются расслабленными.';
			else if (key === 'diaphragm' && p.phase === 'out') hint = 'Выдохни через слегка сомкнутые губы. Ладонь на животе мягко опускается.';
			else if (key === 'urge' && p.phase === 'in') hint = 'Заметь ощущение тяги. Представь, что вокруг него появляется пространство.';
			else if (key === 'urge' && p.phase === 'out') hint = 'Наблюдай ощущение без борьбы. Живот мягко опускается.';
			return { label: label, hint: hint };
		}
		qa('[data-br-filter]').forEach(function (btn) { btn.addEventListener('click', function () { filterTechniques(btn.dataset.brFilter); }); });
		qa('[data-br-view]').forEach(function (btn) { btn.addEventListener('click', function () { selectView(btn.dataset.brView, true); }); });
		qa('[data-br-technique]').forEach(function (btn) { btn.addEventListener('click', function () { if (key !== btn.dataset.brTechnique) chooseTechnique(btn.dataset.brTechnique); }); });
		qa('[data-br-music]').forEach(function (btn) {
			btn.setAttribute('aria-pressed', String(btn.dataset.brMusic === music));
			btn.addEventListener('click', function () {
				music = btn.dataset.brMusic; store.set('music', music);
				qa('[data-br-music]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.brMusic === music)); });
				stopAudition();
				var audio = window.EXWBreathAudio;
				if (audio && audio.ensure()) { audition = audio[music](); auditionTimer = setTimeout(stopAudition, 3000); }
			});
		});
		q('[data-br-settings]').addEventListener('click', function () { settings(true); });
		q('[data-br-close]').addEventListener('click', function () { settings(false); });
		q('[data-br-return]').addEventListener('click', function () { settings(false); });
		q('[data-br-play]').addEventListener('click', function () { setRunning(st.mode !== 'run'); });
		q('[data-br-sound]').addEventListener('click', function () { sound = !sound; syncAudio(); });
		q('[data-br-vibrate]').addEventListener('click', function () { vibration = !vibration; store.set('vibration', vibration ? '1' : '0'); controls(); if (vibration && !navigator.vibrate) q('[data-br-status]').textContent = 'Этот браузер не поддерживает вибрацию.'; else q('[data-br-status]').textContent = ''; });
		q('[data-br-finish]').addEventListener('click', function () { finish(false, true); });
		q('[data-br-again]').addEventListener('click', function () { if (st.mode !== 'done' && st.elapsed >= 1) finish(false, false); q('[data-br-result]').hidden = true; q('[data-br-player]').hidden = false; pendingRecord = null; chooseTechnique(key); q('[data-br-play]').focus(); });
		q('[data-br-retry-pending]').addEventListener('click', function () { Object.keys(failed).forEach(function (sid) { saveRecord(failed[sid], pendingRecord === failed[sid]); }); });
		q('[data-br-retry]').addEventListener('click', function () { q('[data-br-retry]').hidden = true; saveRecord(pendingRecord, true); });
		q('[data-br-resume]').addEventListener('click', function () { q('[data-br-result]').hidden = true; q('[data-br-player]').hidden = false; if (st.mode === 'done' && pendingRecord) showResult(pendingRecord.data, '', false); });
		root.addEventListener('exw:history-saved', function (event) { saved[event.detail.sid] = 'delivered'; if (pendingRecord && pendingRecord.sid === event.detail.sid) q('[data-br-result-status]').textContent = 'Прохождение сохранено в личной истории.'; });
		root.addEventListener('exw:history-stats', function (event) { var summary = root.querySelector('[data-br-summary]'); if (summary) summary.textContent = 'Завершено: ' + event.detail.completed + ' · время дыхания: ' + clock(event.detail.duration) + ' · серия дней: ' + event.detail.streak; });
		root.addEventListener('exw:history-open', function (event) { if (event.detail.data.widget !== 'breath') return; if (st.mode === 'run') setRunning(false); stopAudition(); showResult(event.detail.data, event.detail.date, true); });
		root.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !q('[data-br-panel]').hidden) settings(false); });
		window.addEventListener('hashchange', function () { var value = requestedTechnique(); if (value && value !== key) { chooseTechnique(value); q('[data-br-result]').hidden = true; q('[data-br-panel]').hidden = true; q('[data-br-player]').hidden = false; } });
		document.addEventListener('visibilitychange', function () { stopAudition(); last = performance.now(); syncAudio(); });
		window.addEventListener('pagehide', function () { stopAudition(); if (ambient) { ambient.stop(); ambient = null; } });
		window.addEventListener('pageshow', function () { last = performance.now(); syncAudio(); });

		function frame(now) {
			if (!root.isConnected) { stopAudition(); if (ambient) ambient.stop(); return; }
			var dt = Math.max(0, Math.min(.1, (now - last) / 1000)); last = now;
			if (st.mode === 'run' && !document.hidden) st.elapsed = Math.min(patterns[key].target, st.elapsed + dt);
			if (st.mode === 'run' && st.elapsed >= patterns[key].target) finish(true, true);
			var p = sample(st.elapsed), level = st.mode === 'idle' ? .3 : p.level;
			q('[data-orb]').setAttribute('r', (35 + 29 * level).toFixed(2));
			var y = 195 - 133 * level; q('[data-fill]').setAttribute('y', y); q('[data-water]').setAttribute('d', 'M20 ' + y + 'Q80 ' + (y - 10) + ' 130 ' + y + 'T240 ' + y + 'V230H20Z');
			q('[data-wave-dot]').setAttribute('cx', 20 + 220 * p.fraction); q('[data-wave-dot]').setAttribute('cy', 211 - 156 * level);
			var index = patterns[key].seq.length === 2 ? p.cycle % 2 * 2 + p.i : p.i;
			var distance = edges.slice(0, index).reduce(function (s, n) { return s + n; }, 0) + edges[index] * p.f;
			var path = q('[data-square-line]'), length = path.getTotalLength(), point = path.getPointAtLength(distance);
			path.setAttribute('stroke-dasharray', distance + ' ' + length); q('[data-square-dot]').setAttribute('cx', point.x); q('[data-square-dot]').setAttribute('cy', point.y);
			q('[data-br-seconds]').textContent = st.mode === 'run' ? Math.max(1, Math.ceil(p.remain)) : '';
			var phaseId = p.cycle + ':' + p.i;
			if (phaseId !== st.lastPhase || st.mode !== 'run') {
				var text = phaseText(p);
				q('[data-br-phase]').textContent = st.mode === 'run' ? text.label : st.mode === 'idle' ? 'Приготовься' : st.mode === 'done' ? 'Готово' : 'Пауза';
				q('[data-br-hint]').textContent = st.mode === 'run' ? text.hint : st.mode === 'idle' ? patterns[key].pose : st.mode === 'done' ? 'Заметь, как ты чувствуешь себя после дыхания.' : 'Продолжи, когда будет удобно.';
				if (phaseId !== st.lastPhase && st.mode === 'run' && vibration && navigator.vibrate) { try { navigator.vibrate(p.phase === 'out' ? 22 : 38); } catch (e) {} }
				st.lastPhase = phaseId;
			}
			q('[data-br-progress]').style.width = st.elapsed / patterns[key].target * 100 + '%'; q('.zbr-progress').setAttribute('aria-valuenow', Math.floor(st.elapsed));
			q('[data-br-time]').textContent = clock(st.elapsed) + ' / ' + clock(patterns[key].target);
			q('[data-br-finish]').hidden = st.elapsed < 1 || st.mode === 'done';
			if (ambient) ambient.setBreath(level);
			requestAnimationFrame(frame);
		}
		chooseTechnique(requestedTechnique() || key);
		requestAnimationFrame(frame);
	});
})();
