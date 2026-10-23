<?php $idea_id = wp_unique_id( 'idea-bank-' ); ?>
<div class="ib-box">
	<p class="exw-lead">Идею можно сохранить, не начиная её прямо сейчас. Запиши — и положи в банку, чтобы вернуться позже.</p>
	<button type="button" class="ib-scene" data-ib-open aria-label="Открыть сохранённые идеи" disabled>
		<span class="ib-halo" aria-hidden="true"></span>
		<span class="ib-jar" aria-hidden="true">
			<span class="ib-papers" data-ib-papers></span>
			<span class="ib-glass"></span>
			<span class="ib-label">идеи</span>
		</span>
		<span class="ib-flight" data-ib-flight aria-hidden="true"></span>
	</button>
	<button type="button" class="exw-btn exw-btn--link ib-open" data-ib-open disabled>Открыть банку <span data-ib-count></span></button>
	<form data-ib-form>
		<label class="ib-field" for="<?php echo esc_attr( $idea_id ); ?>-text">Какая идея пришла?</label>
		<textarea id="<?php echo esc_attr( $idea_id ); ?>-text" class="exw-field" rows="3" maxlength="1000" required data-ib-text placeholder="Что хочется сделать? Зачем? С чего можно начать?"></textarea>
		<fieldset class="ib-delay">
			<legend>Когда вернуться к идее?</legend>
			<div class="exw-chips">
				<label class="ib-choice"><input type="radio" name="<?php echo esc_attr( $idea_id ); ?>-days" value="3" checked><span>Через 3 дня</span></label>
				<label class="ib-choice"><input type="radio" name="<?php echo esc_attr( $idea_id ); ?>-days" value="7"><span>Через неделю</span></label>
			</div>
		</fieldset>
		<details class="ib-reflection">
			<summary>Обдумать идею</summary>
			<p>Сейчас идея может казаться срочной. Что даст пауза? Что происходило раньше, когда ты бралась за всё сразу?</p>
			<label class="ib-field" for="<?php echo esc_attr( $idea_id ); ?>-note">Заметка для себя — по желанию</label>
			<textarea id="<?php echo esc_attr( $idea_id ); ?>-note" class="exw-field" rows="2" maxlength="500" data-ib-note></textarea>
		</details>
		<button type="submit" class="exw-btn exw-btn--block" data-ib-place disabled>Положить в банку</button>
	</form>
	<p class="ib-message" role="status" data-ib-message>Проверяем доступ к твоей банке…</p>
	<section class="ib-reading" data-ib-reading hidden aria-labelledby="<?php echo esc_attr( $idea_id ); ?>-title">
		<div class="ib-reading__head"><h3 id="<?php echo esc_attr( $idea_id ); ?>-title" tabindex="-1">Твоя записка</h3><button type="button" class="exw-btn exw-btn--link" data-ib-close>Закрыть</button></div>
		<p class="exw-note" data-ib-date></p>
		<p class="ib-text" data-ib-read-text></p>
		<p class="ib-text ib-note" data-ib-read-note></p>
		<p class="exw-note" data-ib-state></p>
		<div class="exw-actions" data-ib-decisions>
			<button type="button" class="exw-btn" data-ib-status="active">Взять в работу</button>
			<button type="button" class="exw-btn exw-btn--ghost" data-ib-status="later">Ещё через неделю</button>
			<button type="button" class="exw-btn exw-btn--link" data-ib-status="released">Отпустить</button>
		</div>
		<p class="exw-note">Решение можно изменить. Записка останется в банке.</p>
	</section>
	<noscript><p>Для сохранения и просмотра идей включи JavaScript.</p></noscript>
</div>
