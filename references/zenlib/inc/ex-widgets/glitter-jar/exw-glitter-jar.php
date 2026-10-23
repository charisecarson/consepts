<fieldset class="gj-work" data-sp-work>
	<p class="exw-lead">Поводи пальцем по аквариуму или встряхни телефон. Потом просто наблюдай, как кружочки замедляются и оседают.</p>
	<div class="gj-slot" data-gj-slot><div class="gj-stage">
		<canvas class="gj-canvas" aria-label="Аквариум с оседающими кружочками"></canvas>
		<p class="gj-phrase" role="status">Кружатся…</p>
	</div></div>
	<div class="exw-actions gj-actions">
		<button type="button" class="exw-btn" data-act="shake">Встряхнуть</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-gj-expand>На весь экран</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="motion" hidden>Разрешить встряхивание</button>
	</div>
	<div class="gj-sounds" role="group" aria-label="Фоновый звук">
		<button type="button" class="exw-btn exw-btn--ghost" data-ambient="white" aria-pressed="false">Шум</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-ambient="rain" aria-pressed="false">Дождь</button>
	</div>
	<label class="gj-note">Что сейчас чувствуешь? <span>(необязательно)</span>
		<textarea data-gj-note maxlength="500" rows="2"></textarea>
	</label>
	<button type="button" class="exw-btn exw-btn--block" data-gj-finish>Завершить</button>
	<dialog class="gj-fullscreen" aria-label="Аквариум на весь экран" data-gj-fullscreen>
		<div class="gj-fullscreen-stage" data-gj-fullscreen-stage></div>
		<div class="gj-fullscreen-actions"><button type="button" class="exw-btn" data-gj-fullscreen-shake>Встряхнуть</button><button type="button" class="exw-btn exw-btn--ghost" data-gj-collapse autofocus>Вернуться</button></div>
	</dialog>
</fieldset>
<p data-sp-status role="status"></p>
<button type="button" class="exw-btn exw-btn--ghost" data-sp-again hidden>Начать снова</button>
<section data-sp-past hidden>
	<h3 data-sp-past-title tabindex="-1">Наблюдение за аквариумом</h3>
	<div data-sp-past-body></div>
	<button type="button" class="exw-btn exw-btn--link" data-sp-close>Вернуться к аквариуму</button>
</section>

