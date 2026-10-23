<div data-th-form>
<div class="exw-screen is-active" data-screen="setup">
	<p class="exw-lead">Когда мыслей слишком много, они толкаются в голове и кажутся одной неподъёмной кучей. Выпиши всё, что крутится, — по одной мысли в строке. Потом разберём каждую: насколько срочно, насколько важно и с чего начать.</p>
	<?php if ( ! is_user_logged_in() ) : ?>
		<p class="exw-note th-login">Чтобы сохранить итоговый план чек-листом, <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">войди в аккаунт</a>. Пройти упражнение можно и без входа.</p>
	<?php endif; ?>
	<label class="th-q" for="th-input">Что у тебя в голове?</label>
	<textarea id="th-input" class="exw-field th-area" rows="8" maxlength="30000" placeholder="Например:&#10;ответить на письмо&#10;страх, что не успею с отчётом&#10;записаться к врачу"></textarea>
	<p class="exw-note" data-th-count role="status">Пока пусто</p>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-act="start" disabled>Разобрать</button></div>
</div>

<div class="exw-screen" data-screen="rate">
	<div class="exw-progress" role="progressbar" aria-label="Разбор мыслей" aria-valuemin="0" aria-valuemax="15" aria-valuenow="0"><i data-th-bar></i></div>
	<p class="exw-note th-pos" data-th-pos></p>
	<p class="th-thought" data-th-thought></p>

	<span class="th-q">Насколько это срочно?</span>
	<div class="exw-chips" data-group="u" role="group" aria-label="Срочность"></div>

	<span class="th-q">Влияние на жизнь?</span>
	<div class="exw-chips" data-group="i" role="group" aria-label="Влияние на жизнь"></div>

	<span class="th-q">Можешь что-то с этим сделать?</span>
	<div class="exw-chips" data-group="a" role="group" aria-label="Возможность действовать"></div>

	<div class="th-steps" data-th-steps hidden>
		<span class="th-q" data-th-steps-label></span>
		<?php zl_rich_editor( 'Шаги' ); ?>
		<p class="exw-note">Список — каждый пункт станет шагом в чек-листе. Обычный абзац — одним шагом.</p>
		<p class="exw-note" data-th-steps-error role="alert" hidden>В этом поле можно записать до 8000 символов вместе с оформлением.</p>
	</div>

	<div class="exw-actions">
		<button type="button" class="exw-btn exw-btn--ghost" data-act="prev">Назад</button>
		<button type="button" class="exw-btn" data-act="next" disabled>Далее</button>
	</div>
</div>

<div class="exw-screen" data-screen="result">
	<h3 class="exw-title">План из хаоса</h3>
	<p class="exw-lead" data-th-summary></p>

	<div data-th-result>
	<div data-th-mapbox>
		<p class="exw-note">Выше — важнее, правее — срочнее. Номера — твои мысли.</p>
		<div class="th-map" role="group" aria-label="Срочность и важность мыслей">
			<div class="th-cell th-cell--plan" data-q="plan"><span class="th-cell__t">Запланировать</span><div class="th-dots"></div></div>
			<div class="th-cell th-cell--do" data-q="do"><span class="th-cell__t">Делать сейчас</span><div class="th-dots"></div></div>
			<div class="th-cell th-cell--drop" data-q="drop"><span class="th-cell__t">Не тратить силы</span><div class="th-dots"></div></div>
			<div class="th-cell th-cell--quick" data-q="quick"><span class="th-cell__t">Быстро закрыть</span><div class="th-dots"></div></div>
		</div>
	</div>

	<div data-th-list></div>
	</div>

	<div class="exw-actions" data-th-actions>
		<button type="button" class="exw-btn" data-act="finish">Завершить</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="plan" disabled>Создать чек-лист</button>
		<a class="exw-btn exw-btn--ghost" data-th-plan-link hidden>Открыть чек-лист</a>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="restart">Начать заново</button>
	</div>
	<p class="exw-note" data-th-msg role="status"></p>
</div>


</div>
<section class="th-past" data-th-past hidden>
	<p class="exw-note" data-th-past-date></p>
	<h3 class="exw-title" tabindex="-1">План из хаоса</h3>
	<div data-th-past-result></div>
	<div class="exw-actions"><button type="button" class="exw-btn" data-act="past-plan">Создать чек-лист</button><button type="button" class="exw-btn exw-btn--ghost" data-act="past-close">Вернуться</button></div>
	<p class="exw-note" data-th-past-msg role="status"></p>
</section>
