<div class="fp-plant-wrap">
	<svg class="fp-plant" viewBox="0 0 200 260" aria-hidden="true">
		<ellipse class="fp-shadow" cx="100" cy="252" rx="52" ry="6"/>
		<g class="fp-green">
			<path class="fp-stem" d="M100 206 C 95 180, 106 158, 100 132 S 96 92, 100 66"/>
			<g class="fp-leaf" data-at="0.15" style="transform-origin:99px 186px"><path d="M99 186 C 88 172, 66 170, 56 178 C 68 190, 88 192, 99 186Z"/></g>
			<g class="fp-leaf" data-at="0.32" style="transform-origin:103px 162px"><path d="M103 162 C 114 148, 136 146, 146 154 C 134 166, 114 168, 103 162Z"/></g>
			<g class="fp-leaf" data-at="0.5" style="transform-origin:99px 136px"><path d="M99 136 C 90 122, 70 118, 60 124 C 70 138, 88 142, 99 136Z"/></g>
			<g class="fp-leaf" data-at="0.68" style="transform-origin:100px 108px"><path d="M100 108 C 110 96, 128 94, 136 100 C 126 112, 110 114, 100 108Z"/></g>
			<g class="fp-bud" data-at="0.86" style="transform-origin:100px 64px"><ellipse cx="100" cy="58" rx="8" ry="11"/></g>
			<g class="fp-flower" style="transform-origin:100px 60px">
				<ellipse cx="100" cy="42" rx="9" ry="16"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(60 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(120 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(180 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(240 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(300 100 60)"/>
				<circle class="fp-core" cx="100" cy="60" r="9"/>
			</g>
		</g>
		<ellipse class="fp-soil" cx="100" cy="206" rx="40" ry="7"/>
		<path class="fp-pot" d="M58 204 L142 204 L134 250 L66 250 Z"/>
		<rect class="fp-rim" x="54" y="198" width="92" height="14" rx="5"/>
	</svg>
	<div class="fp-petals" aria-hidden="true"></div>
</div>

<div class="exw-screen is-active" data-screen="setup">
	<label class="fp-label" for="fp-task">Что делаю сейчас?</label>
	<input id="fp-task" type="text" class="exw-field fp-task" maxlength="80" placeholder="Например: разобрать стол">
	<p class="fp-label">Сколько минут?</p>
	<div class="exw-chips fp-durations">
		<button type="button" class="exw-chip" data-min="5">5</button>
		<button type="button" class="exw-chip" data-min="10">10</button>
		<button type="button" class="exw-chip is-on" data-min="15">15</button>
		<button type="button" class="exw-chip" data-min="25">25</button>
		<button type="button" class="exw-chip" data-min="45">45</button>
	</div>
	<div class="fp-opts">
		<label class="fp-opt" data-wake><input type="checkbox" data-opt="wake" checked> Не гасить экран</label>
		<label class="fp-opt"><input type="checkbox" data-opt="sound" checked> Звук в конце</label>
		<label class="fp-opt"><input type="checkbox" data-opt="strict"> Строгий режим: растение вянет, если уйти со страницы</label>
	</div>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-act="go">Посадить и начать</button></div>
</div>

<div class="exw-screen" data-screen="run">
	<p class="fp-now"></p>
	<div class="fp-time" aria-live="off">15:00</div>
	<p class="fp-msg" aria-live="polite"></p>
	<div class="exw-actions fp-run-actions">
		<button type="button" class="exw-btn" data-act="pause">Пауза</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="finish">Завершить</button>
	</div>
</div>

<div class="exw-screen" data-screen="done">
	<h3 class="exw-title fp-done-title">Готово!</h3>
	<p class="exw-lead fp-done-text"></p>
	<div class="exw-actions">
		<button type="button" class="exw-btn" data-act="break">Перерыв 5 минут</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="again">Ещё сессию</button>
	</div>
</div>
