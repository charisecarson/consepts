(function () {
	'use strict';


	function initFavorite() {
		var button = document.querySelector('[data-ex-favorite]');
		var status = document.querySelector('[data-ex-favorite-status]');
		if (!button || !window.ZL_EX_PAGE) return;
		var nonce = '';
		var generation = 0;
		var busy = false;
		function request(value) {
			var body = new URLSearchParams();
			body.set('action', 'zl_ex_favorite');
			body.set('post_id', button.dataset.exFavorite);
			if (value !== undefined) {
				body.set('favorite', value ? '1' : '4');
				body.set('nonce', nonce);
			}
			return fetch(window.ZL_EX_PAGE.ajax, {
				method: 'POST', credentials: 'same-origin', cache: 'no-store', body: body
			}).then(function (response) {
				return response.json().then(function (result) {
					if (!response.ok || !result.success) throw new Error(result.data && result.data.message || 'Не удалось обновить избранное.');
					return result.data;
				});
			});
		}
		function render(data) {
			nonce = data.nonce;
			button.hidden = false;
			button.setAttribute('aria-pressed', data.favorite ? 'true' : 'false');
			var label = data.favorite ? 'Убрать из избранного' : 'Добавить в избранное';
			button.setAttribute('aria-label', label);
			button.title = label;
		}
		function refresh() {
			var current = ++generation;
			busy = true;
			nonce = '';
			button.disabled = true;
			button.hidden = true;
			status.textContent = '';
			request().then(function (data) {
				if (current === generation) render(data);
			}).catch(function () {}).finally(function () {
				if (current === generation) {
					busy = false;
					button.disabled = !nonce;
				}
			});
		}
		button.addEventListener('click', function () {
			if (busy || !nonce) return;
			var current = generation;
			var selected = button.getAttribute('aria-pressed') !== 'true';
			busy = true;
			button.disabled = true;
			status.textContent = '';
			request(selected).then(function (data) {
				if (current !== generation) return;
				render(data);
				status.textContent = data.favorite ? 'Добавлено в избранное.' : 'Убрано из избранного.';
			}).catch(function (error) {
				if (current === generation) status.textContent = error.message;
			}).finally(function () {
				if (current === generation) {
					busy = false;
					button.disabled = false;
				}
			});
		});
		window.addEventListener('pageshow', function (event) { if (event.persisted) refresh(); });
		document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });
		refresh();
	}

	function init() {
		initFavorite();
		document.querySelectorAll('.zl-ex-panel').forEach(function (panel) {
			var summary = panel.querySelector('summary');
			var body = panel.querySelector('.zl-ex-panel__body');
			var animation = null;
			var expanded = panel.open;
			if (!body || !panel.animate) return;
			summary.addEventListener('click', function (event) {
				event.preventDefault();
				var start = panel.getBoundingClientRect().height;
				expanded = !expanded;
				if (animation) animation.cancel();
				panel.open = true;
				panel.classList.toggle('is-closing', !expanded);
				var end = expanded ? panel.scrollHeight : summary.getBoundingClientRect().height;
				panel.style.overflow = 'hidden';
				animation = panel.animate([
					{ height: start + 'px' },
					{ height: end + 'px' }
				], { duration: 280, easing: 'cubic-bezier(.22,.61,.36,1)' });
				animation.onfinish = function () {
					panel.open = expanded;
					panel.classList.remove('is-closing');
					panel.style.overflow = '';
					animation = null;
				};
			});
			panel.addEventListener('toggle', function () {
				if (!animation) expanded = panel.open;
			});
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
