(function () {
	'use strict';
	EXW.sensorySession = function (root, widget, describe) {
		var q = function (s) { return root.querySelector(s); };
		var status = q('[data-sensory-status]'), save = q('[data-sensory-save]');
		var relief = { yes: 'Да', some: 'Немного', no: 'Нет', skip: 'Без оценки' };
		var data = null, sid = null, busy = false, saved = false, confirmed = false, generation = 0;
		function detail(record) { return describe(record) + ' · ' + Math.floor(record.duration / 60) + ' мин ' + record.duration % 60 + ' сек · стало легче: ' + (relief[record.relief] || 'Без оценки'); }
		var history = EXW.history(root, detail);
		root.querySelectorAll('[data-relief]').forEach(function (button) {
			button.addEventListener('click', function () {
				if (!data || busy || saved) return;
				data.relief = button.dataset.relief;
				root.querySelectorAll('[data-relief]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
				save.disabled = false;
			});
		});
		save.addEventListener('click', function () {
			if (!data || busy || saved || !data.relief) return;
			var version = generation;
			busy = true; save.disabled = true;
			history.save(JSON.parse(JSON.stringify(data)), sid).then(function (answer) {
				if (version !== generation) return;
				saved = true;
				if (!confirmed) status.textContent = answer.durable ? 'Результат в очереди сохранения. При подключении появится в истории.' : 'Результат ожидает отправки. Оставь страницу открытой до подключения.';
			}).catch(function () { if (version === generation) status.textContent = 'Для сохранения войди в аккаунт и подключись к сети, затем повтори.'; }).finally(function () { if (version === generation) { busy = false; save.disabled = saved; } });
		});
		root.addEventListener('exw:history-saved', function (event) { if (event.detail.sid === sid) { confirmed = true; status.textContent = 'Результат сохранён в личной истории.'; } });
		root.addEventListener('exw:history-open', function (event) {
			var record = event.detail.data;
			if (record.widget !== widget) return;
			q('[data-sensory-past-detail]').textContent = detail(record);
			q('[data-sensory-past]').hidden = false;
		});
		q('[data-sensory-past-close]').addEventListener('click', function () { q('[data-sensory-past]').hidden = true; });
		return {
			reset: function () { generation++; data = null; sid = null; q('[data-sensory-result]').hidden = true; q('[data-sensory-past]').hidden = true; },
			finish: function (mode, started, duration) {
				generation++; sid = EXW.sessionId(); saved = false; busy = false; confirmed = false;
				duration = Math.floor(duration + .000001);
				data = { schema: 1, widget: widget, mode: mode, started: started, ended: Math.floor(Date.now() / 1000), duration: duration, relief: '' };
				status.textContent = ''; save.disabled = true;
				root.querySelectorAll('[data-relief]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
				q('[data-sensory-detail]').textContent = describe(data) + ' · ' + Math.floor(duration / 60) + ' мин ' + Math.floor(duration % 60) + ' сек';
				q('[data-sensory-result]').hidden = false;
				q('[data-sensory-title]').focus({ preventScroll: true });
			}
		};
	};
})();
