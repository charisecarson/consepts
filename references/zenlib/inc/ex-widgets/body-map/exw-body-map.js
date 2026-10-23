EXW.init('body-map', function (root) {
	'use strict';
	var data = window.EXW_BODY_MAP;
	var history = EXW.history(root);
	var order = data.front.concat(data.back.filter(function (zone) { return data.front.indexOf(zone) === -1; }));
	var state = {}, side = 'front', current = null, scan = -1;
	var scanTimer = null, scanDeadline = 0, remaining = 22;
	var session = null, shown = null, saving = false, saveText = '';
	var sensePanel = root.querySelector('[data-sens]');
	var hint = root.querySelector('[data-hint]');
	var resultButton = root.querySelector('[data-act="result"]');

	function show(name) {
		if (name !== 'practice') clearTimeout(scanTimer);
		root.querySelectorAll('[data-view]').forEach(function (el) { el.hidden = el.dataset.view !== name; });
		var view = root.querySelector('[data-view="' + name + '"]');
		view.scrollIntoView({ behavior: 'smooth', block: 'start' });
		var focus = view.querySelector('[tabindex="-1"]');
		if (focus) focus.focus({ preventScroll: true });
	}

	function start() {
		clearTimeout(scanTimer);
		state = {}; scan = -1; current = null; shown = null; saveText = '';
		session = { sid: EXW.sessionId(), started: Math.floor(Date.now() / 1000), mode: 'free', closed: false };
		sensePanel.hidden = true; setSide('front'); paint(); show('practice');
	}

	function setSide(value) {
		side = value;
		root.querySelectorAll('[data-body]').forEach(function (el) { el.hidden = el.dataset.body !== side; });
		root.querySelectorAll('[data-side]').forEach(function (el) {
			var active = el.dataset.side === side;
			el.classList.toggle('is-on', active); el.setAttribute('aria-pressed', String(active));
		});
	}

	function paintFigure(figure, values, interactive) {
		figure.querySelectorAll('[data-zone]').forEach(function (el) {
			var marked = Boolean(values[el.dataset.zone]);
			el.classList.toggle('is-marked', marked);
			el.classList.toggle('is-empty', values[el.dataset.zone] === '');
			el.classList.toggle('is-focus', interactive && el.dataset.zone === current);
			if (interactive) el.setAttribute('aria-pressed', String(marked));
			else { el.removeAttribute('role'); el.removeAttribute('tabindex'); el.removeAttribute('aria-pressed'); }
		});
	}

	function paint() {
		root.querySelectorAll('[data-body] .bm-figure').forEach(function (fig) { paintFigure(fig, state, true); });
		var marks = root.querySelector('[data-marks]');
		marks.replaceChildren();
		order.forEach(function (zone) {
			if (!state[zone]) return;
			var btn = document.createElement('button');
			btn.type = 'button'; btn.className = 'exw-chip'; btn.dataset.mark = zone;
			btn.textContent = data.zones[zone].name + ': ' + data.senses[state[zone]];
			marks.appendChild(btn);
		});
		resultButton.disabled = !Object.keys(state).length;
		resultButton.hidden = scan >= 0;
		root.querySelector('[data-act="scan"]').hidden = scan >= 0;
		root.querySelector('.bm-sides').hidden = scan >= 0;
		root.querySelector('[data-guide]').hidden = scan < 0;
		hint.hidden = scan >= 0;
		root.querySelector('[data-act="stop-scan"]').hidden = scan < 0;
		hint.textContent = scan >= 0 ? 'Зона ' + (scan + 1) + ' из ' + order.length : Object.keys(state).length ? 'Можно отметить ещё — или посмотреть результат' : 'Коснись места, где сейчас что-то ощущается';
	}

	function open(zone) {
		if (!data.zones[zone] || !session || session.closed) return;
		current = zone;
		if (data[side].indexOf(zone) === -1) setSide(side === 'front' ? 'back' : 'front');
		root.querySelector('[data-zone-title]').textContent = data.zones[zone].name + ' — что там?';
		root.querySelectorAll('[data-sense]').forEach(function (btn) {
			var active = state[zone] === btn.dataset.sense;
			btn.classList.toggle('is-on', active); btn.setAttribute('aria-pressed', String(active));
		});
		sensePanel.hidden = false; paint();
		sensePanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		root.querySelector('[data-sense]').focus({ preventScroll: true });
	}

	function choose(sense) {
		if (!current) return;
		var previous = current;
		state[current] = sense; current = null; sensePanel.hidden = true;
		EXW.vibrate(10);
		if (scan >= 0) { advanceScan(); return; }
		paint();
		var zone = root.querySelector('[data-body="' + side + '"] [data-zone="' + previous + '"]');
		if (zone) zone.focus({ preventScroll: true });
	}

	function scanStep() {
		clearTimeout(scanTimer);
		setSide('front'); current = data.front[scan]; sensePanel.hidden = true;
		var step = data.scan[current];
		root.querySelector('[data-guide-title]').textContent = step.title;
		root.querySelector('[data-guide-hint]').textContent = step.hint;
		remaining = 22; scanDeadline = Date.now() + remaining * 1000; paint();
		root.querySelector('[data-guide-title]').focus({ preventScroll: true });
		tick();
	}

	function tick() {
		clearTimeout(scanTimer);
		if (scan < 0 || document.hidden) return;
		remaining = Math.max(0, Math.ceil((scanDeadline - Date.now()) / 1000));
		root.querySelector('[data-guide-progress]').textContent = 'Зона ' + (scan + 1) + ' из ' + data.front.length + ' · ' + remaining + ' с';
		if (!remaining) { advanceScan(); return; }
		scanTimer = setTimeout(tick, 1000);
	}

	function advanceScan() {
		if (scan < 0) return;
		clearTimeout(scanTimer);
		var zone = data.front[scan];
		if (!Object.prototype.hasOwnProperty.call(state, zone)) state[zone] = '';
		if (scan < data.front.length - 1) { scan++; scanStep(); }
		else { scan = -1; current = null; sensePanel.hidden = true; paint(); renderResult(state); }
	}

	function stopScan() {
		clearTimeout(scanTimer); scan = -1; current = null; sensePanel.hidden = true; paint();
	}

	function figure(value, values) {
		var fig = root.querySelector('[data-body="' + value + '"] .bm-figure').cloneNode(true);
		paintFigure(fig, values, false);
		return fig;
	}

	function renderResult(values, item) {
		shown = { state: Object.assign({}, values), item: item || null };
		var figures = root.querySelector('[data-result-figures]');
		figures.replaceChildren();
		['front', 'back'].forEach(function (value) {
			var wrap = document.createElement('figure');
			var caption = document.createElement('figcaption'); caption.textContent = value === 'front' ? 'Спереди' : 'Сзади';
			wrap.appendChild(figure(value, values)); wrap.appendChild(caption); figures.appendChild(wrap);
		});
		var list = root.querySelector('[data-result-list]'); list.replaceChildren();
		order.forEach(function (zone) {
			if (!values[zone] || !data.senses[values[zone]]) return;
			var li = document.createElement('li'), title = document.createElement('h3'), sense = document.createElement('span');
			title.textContent = data.zones[zone].name; sense.textContent = data.senses[values[zone]]; title.appendChild(sense);
			var question = document.createElement('p'); question.textContent = data.zones[zone].question;
			var action = document.createElement('p'); action.textContent = data.zones[zone].action;
			li.appendChild(title); li.appendChild(question); li.appendChild(action); list.appendChild(li);
		});
		if (!list.children.length) {
			var calm = document.createElement('li'); calm.textContent = 'Ничего особенного не нашлось. Это тоже результат.'; list.appendChild(calm);
		}
		var archived = Boolean(item), closed = archived || session && session.closed;
		root.querySelector('[data-result-title]').textContent = archived ? 'Сохранённая карта' : 'Твоя карта';
		var date = root.querySelector('[data-result-date]'); date.hidden = !archived; date.textContent = archived ? item.date : '';
		root.querySelector('[data-act="done"]').hidden = closed;
		root.querySelector('[data-act="edit"]').hidden = closed;
		root.querySelector('[data-act="new"]').hidden = !closed;
		root.querySelector('[data-act="resume"]').hidden = !archived || !session || session.closed;
		root.querySelector('[data-act="retry-save"]').hidden = true;
		root.querySelector('[data-save-status]').textContent = archived ? '' : saveText;
		show('result');
	}

	function status(text) {
		saveText = text;
		if (!shown || !shown.item) root.querySelector('[data-save-status]').textContent = text;
		root.querySelector('[data-finished-status]').textContent = text;
	}

	function finish() {
		if (!session || session.closed || saving || shown && shown.item) return;
		if (!session.payload) {
			session.payload = { schema: data.version, widget: 'body-map', mode: session.mode, started: session.started, ended: Math.floor(Date.now() / 1000), state: Object.assign({}, state) };
		}
		var sid = session.sid; saving = true;
		root.querySelector('[data-act="done"]').disabled = true;
		history.save(session.payload, sid).then(function (result) {
			if (!session || session.sid !== sid) return;
			session.closed = true;
			status(result.durable ? 'Прохождение сохранено на устройстве и ожидает отправки в историю.' : 'Отправляем прохождение. До подтверждения оставь эту страницу открытой.');
			root.querySelector('[data-act="retry-save"]').hidden = true;
			show('finished');
		}).catch(function () {
			if (!session || session.sid !== sid) return;
			status('Для сохранения истории войди и подключись к сети. Карту можно скачать на устройство.');
			root.querySelector('[data-act="retry-save"]').hidden = false;
		}).finally(function () { saving = false; root.querySelector('[data-act="done"]').disabled = false; });
	}

	function download() {
		if (!shown) return;
		var lines = order.filter(function (zone) { return shown.state[zone]; }).map(function (zone) { return data.zones[zone].name + ': ' + data.senses[shown.state[zone]]; });
		var height = 540 + Math.max(lines.length, 1) * 30;
		var style = '<style>.bm-art{stroke:none;fill:none}.bm-paper{fill:#fff}.bm-ink{fill:#171717}.bm-zone{fill:transparent;stroke:none}.bm-zone.is-marked{fill:#11288a;fill-opacity:.34;stroke:#11288a;stroke-width:1.2}.bm-zone.is-empty{fill:#11288a;fill-opacity:.07;stroke:#11288a;stroke-width:1.2}</style>';
		var figures = ['front', 'back'].map(function (value, i) {
			var svg = figure(value, shown.state); svg.setAttribute('x', i ? '420' : '140'); svg.setAttribute('y', '80'); svg.setAttribute('width', '240'); svg.setAttribute('height', '440');
			return new XMLSerializer().serializeToString(svg);
		}).join('');
		var labels = (lines.length ? lines : ['Ничего особенного']).map(function (line, i) { return '<text x="48" y="' + (550 + i * 30) + '">' + EXW.esc(line) + '</text>'; }).join('');
		var stamp = shown.item ? shown.item.date : new Date().toLocaleString('ru-RU');
		var svgText = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="' + height + '" viewBox="0 0 800 ' + height + '">' + style + '<rect width="100%" height="100%" fill="#f6f3ee"/><g font-family="sans-serif" font-size="20" fill="#11288a"><text x="48" y="46" font-size="28">Карта тела</text><text x="48" y="74" font-size="14">' + EXW.esc(stamp) + '</text>' + labels + '</g>' + figures + '</svg>';
		var url = URL.createObjectURL(new Blob([svgText], { type: 'image/svg+xml' }));
		var image = new Image();
		function save(blob, ext) {
			var href = URL.createObjectURL(blob), link = document.createElement('a');
			link.href = href; link.download = 'karta-tela-' + new Date().toISOString().slice(0, 10) + '.' + ext;
			document.body.appendChild(link); link.click(); link.remove();
			setTimeout(function () { URL.revokeObjectURL(href); }, 30000);
		}
		image.onload = function () {
			try {
				var canvas = document.createElement('canvas'); canvas.width = 800; canvas.height = height;
				canvas.getContext('2d').drawImage(image, 0, 0);
				canvas.toBlob(function (blob) { save(blob || new Blob([svgText], { type: 'image/svg+xml' }), blob ? 'png' : 'svg'); });
			} catch (e) { save(new Blob([svgText], { type: 'image/svg+xml' }), 'svg'); }
			URL.revokeObjectURL(url);
		};
		image.onerror = function () { URL.revokeObjectURL(url); save(new Blob([svgText], { type: 'image/svg+xml' }), 'svg'); };
		image.src = url;
	}

	root.addEventListener('click', function (event) {
		var zone = event.target.closest('[data-body] [data-zone]');
		if (zone) { stopScan(); open(zone.dataset.zone); return; }
		var sense = event.target.closest('[data-sense]'); if (sense) { choose(sense.dataset.sense); return; }
		var mark = event.target.closest('[data-mark]'); if (mark) { stopScan(); open(mark.dataset.mark); return; }
		var toggle = event.target.closest('[data-side]');
		if (toggle) { stopScan(); setSide(toggle.dataset.side); paint(); return; }
		var button = event.target.closest('[data-act]'); if (!button) return;
		switch (button.dataset.act) {
			case 'start': case 'new': start(); break;
			case 'nothing': choose(''); break;
			case 'result': current = null; sensePanel.hidden = true; renderResult(state); break;
			case 'scan': session.mode = 'scan'; scan = 0; scanStep(); break;
			case 'scan-mark': clearTimeout(scanTimer); open(data.front[scan]); break;
			case 'scan-next': advanceScan(); break;
			case 'stop-scan': stopScan(); break;
			case 'resume': shown = null; show('practice'); if (scan >= 0) scanStep(); break;
			case 'edit': session.payload = null; current = null; paint(); show('practice'); break;
			case 'done': case 'retry-save': finish(); break;
			case 'view-current': renderResult(state); break;
			case 'download': download(); break;
		}
	});
	root.addEventListener('keydown', function (event) {
		var zone = event.target.closest('[data-body] [data-zone]');
		if (zone && (event.key === 'Enter' || event.key === ' ')) { event.preventDefault(); stopScan(); open(zone.dataset.zone); }
		if (event.key === 'Escape' && !sensePanel.hidden) {
			stopScan();
		}
	});
	root.addEventListener('exw:history-open', function (event) { renderResult(event.detail.data.state, event.detail); });
	root.addEventListener('exw:history-saved', function (event) {
		if (session && session.sid === event.detail.sid) status('Прохождение сохранено в истории.');
	});
	window.addEventListener('pagehide', function () { clearTimeout(scanTimer); });
	document.addEventListener('visibilitychange', function () {
		if (document.hidden) clearTimeout(scanTimer);
		else if (scan >= 0 && sensePanel.hidden && !root.querySelector('[data-view="practice"]').hidden) {
			scanDeadline = Date.now() + remaining * 1000; tick();
		}
	});
});
