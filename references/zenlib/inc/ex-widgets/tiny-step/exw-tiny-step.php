<div class="exw-screen is-active" data-screen="setup">
	<p class="exw-lead">Когда сил совсем нет, не нужно делать всё дело целиком. Разобьём его на шаги настолько маленькие, что отказаться будет труднее, чем сделать.</p>
	<label class="exw-sr" for="ts-task">Какое дело</label>
	<input id="ts-task" type="text" class="exw-field" maxlength="60" placeholder="Например: помыть посуду">
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-act="start">Разбить на шаги</button></div>
</div>

<div class="exw-screen" data-screen="steps">
	<div class="ts-path" aria-hidden="true">
		<svg viewBox="0 0 320 60"><path d="M10 40 Q 80 10 160 40 T 310 40"/></svg>
		<div class="ts-stones"></div>
		<div class="ts-walker">🡒</div>
	</div>
	<ul class="ts-list"></ul>
	<p class="exw-note">Можно остановиться на любом шаге — то, что уже сделано, не исчезает.</p>
</div>

<div class="exw-screen" data-screen="done">
	<h3 class="exw-title">Шаг сделан</h3>
	<p class="exw-lead ts-done-text"></p>
	<div class="exw-actions">
		<button type="button" class="exw-btn" data-act="more">Ещё 30 секунд</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="stop">На сегодня хватит</button>
	</div>
</div>
