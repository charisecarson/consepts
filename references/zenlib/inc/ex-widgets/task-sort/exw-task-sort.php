<div class="exw-screen is-active" data-screen="setup">
	<p class="exw-lead">Выпиши все дела, которые висят над тобой, — по одному в строке. Потом по каждому отметим срок, важность и время, укажем шаги и зависимости. В конце получится порядок действий и чек-лист.</p>
	<?php if ( ! is_user_logged_in() ) : ?>
		<p class="exw-note th-login">Чтобы сохранить итоговый план чек-листом, <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">войди в аккаунт</a>. Пройти упражнение можно и без входа.</p>
	<?php endif; ?>
	<label class="th-q" for="ts-input">Какие у тебя дела?</label>
	<textarea id="ts-input" class="exw-field th-area" rows="8" placeholder="Например:&#10;сдать отчёт&#10;оплатить счета&#10;записаться к врачу"></textarea>
	<p class="exw-note" data-ts-count>Пока пусто</p>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-act="start" disabled>Разобрать</button></div>
</div>

<div class="exw-screen" data-screen="rate">
	<div class="exw-progress"><i data-th-bar></i></div>
	<p class="exw-note th-pos" data-th-pos></p>
	<p class="th-thought" data-th-thought></p>

	<span class="th-q">Когда нужно сделать?</span>
	<div class="exw-chips" data-group="u"></div>
	<label class="ts-date">
		<span class="exw-note">Или точный дедлайн</span>
		<input type="date" class="exw-field" data-ts-date>
	</label>

	<span class="th-q">Что будет, если не сделать?</span>
	<p class="exw-note ts-hint">Можно выбрать несколько</p>
	<div class="exw-chips" data-group="im"></div>
	<input type="text" class="exw-field ts-custom" data-ts-ix placeholder="Свой вариант" maxlength="80" hidden>

	<span class="th-q">Сколько времени займёт?</span>
	<div class="ts-time">
		<label><span class="exw-note">От</span><select class="exw-field" data-ts-from></select></label>
		<label data-ts-to-wrap><span class="exw-note">До</span><select class="exw-field" data-ts-to></select></label>
	</div>

	<div class="th-steps">
		<span class="th-q">Шаги <small class="exw-note">необязательно</small></span>
		<?php zl_rich_editor( 'Шаги' ); ?>
		<p class="exw-note">Список — каждый пункт станет шагом в чек-листе. Обычный абзац — одним шагом.</p>
	</div>

	<div class="exw-actions">
		<button type="button" class="exw-btn exw-btn--ghost" data-act="prev">Назад</button>
		<button type="button" class="exw-btn" data-act="next" disabled>Далее</button>
	</div>
</div>

<div class="exw-screen" data-screen="deps">
	<h3 class="exw-title">Что от чего зависит</h3>
	<p class="exw-lead">Если дело нельзя начать, пока не сделано другое, отметь это. Если зависимостей нет — просто иди дальше.</p>
	<div data-ts-deps></div>
	<div class="exw-actions">
		<button type="button" class="exw-btn exw-btn--ghost" data-act="deps-back">Назад</button>
		<button type="button" class="exw-btn" data-act="deps-next">К итогу</button>
	</div>
</div>

<div class="exw-screen" data-screen="result">
	<h3 class="exw-title">План из хаоса</h3>
	<p class="exw-lead" data-th-summary></p>

	<div data-th-mapbox>
		<p class="exw-note">Выше — важнее, правее — срочнее. Номера — порядок выполнения.</p>
		<div class="th-map" role="group" aria-label="Срочность и важность дел">
			<div class="th-cell th-cell--plan" data-q="plan"><span class="th-cell__t">Запланировать</span><div class="th-dots"></div></div>
			<div class="th-cell th-cell--do" data-q="do"><span class="th-cell__t">Делать сейчас</span><div class="th-dots"></div></div>
			<div class="th-cell th-cell--drop" data-q="drop"><span class="th-cell__t">Можно отложить</span><div class="th-dots"></div></div>
			<div class="th-cell th-cell--quick" data-q="quick"><span class="th-cell__t">Быстро закрыть</span><div class="th-dots"></div></div>
		</div>
	</div>

	<div data-th-list></div>

	<div class="exw-actions" data-th-actions></div>
	<p class="exw-note" data-th-msg></p>
</div>
