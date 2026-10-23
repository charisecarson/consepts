<fieldset class="qs-work" data-sp-work disabled>
	<section data-qs-screen="start">
		<p class="exw-lead">Дай себе небольшую паузу. Можно подышать или занять руки — выбирай, что сейчас подходит.</p>
		<h3>Насколько сильно тянет закурить?</h3>
		<div data-qs-before role="group" aria-label="Тяга перед практикой"></div>
		<p class="exw-note">Оценку можно пропустить.</p>
		<div class="qs-modes">
			<button type="button" class="qs-mode" data-qs-mode="breathe"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/></svg><b>Подышать</b><span>Круг подскажет вдох и плавный выдох.</span></button>
			<button type="button" class="qs-mode" data-qs-mode="hands"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="6" r="3"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="18" r="3"/></svg><b>Занять руки</b><span>Лопай пузырьки или сжимай круг.</span></button>
		</div>
	</section>
	<section data-qs-screen="practice" hidden>
		<div class="qs-tabs" role="group" aria-label="Выбор занятия">
			<button type="button" class="exw-btn exw-btn--ghost" data-qs-mode="breathe" aria-pressed="false">Подышать</button>
			<button type="button" class="exw-btn exw-btn--ghost" data-qs-mode="hands" aria-pressed="false">Занять руки</button>
		</div>
		<div data-qs-breathe hidden>
			<div class="qs-breath"><i data-qs-orb></i><span data-qs-phase>Вдох</span></div>
			<p class="qs-instruction" data-qs-instruction>Мягкий вдох, без усилия.</p>
		</div>
		<div data-qs-hands hidden>
			<p class="qs-instruction">Коснись пузырьков или удерживай круг. Можно пользоваться обоими.</p>
			<div class="qs-pop" data-qs-pop></div>
			<button type="button" class="qs-squeeze" data-qs-squeeze aria-label="Сжать круг: удерживай кнопку">Сожми</button>
		</div>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-qs-end>Завершить</button></div>
	</section>
	<section data-qs-screen="result" hidden>
		<h3>Как сейчас?</h3>
		<div data-qs-after role="group" aria-label="Тяга после практики"></div>
		<p class="exw-note">Оценка и заметка необязательны.</p>
		<label class="qs-note">Что заметила?<textarea class="exw-field" data-qs-note maxlength="500" rows="3"></textarea></label>
		<div data-qs-result aria-live="polite"></div>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-qs-save>Сохранить прохождение</button><button type="button" class="exw-btn exw-btn--link" data-qs-back>Продолжить практику</button></div>
	</section>
</fieldset>
<p class="qs-status" data-sp-status role="status"></p>
<button type="button" class="exw-btn exw-btn--ghost" data-sp-again hidden>Начать снова</button>
<section data-sp-past hidden>
	<h3 data-sp-past-title tabindex="-1">Прошлое прохождение</h3>
	<div class="qs-past" data-sp-past-body></div>
	<button type="button" class="exw-btn exw-btn--link" data-sp-close>Вернуться к практике</button>
</section>
