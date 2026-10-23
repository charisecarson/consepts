<?php $ip_id = wp_unique_id( 'impulse-pause-' ); ?>
<div class="ip-box">
	<section data-ip-screen="intro">
		<div class="ip-intro-art" aria-hidden="true"><i></i><i></i><i></i></div>
		<p class="exw-lead">Когда хочется действовать немедленно, можно сделать паузу и заметить, что происходит.</p>
		<p>Сначала — короткий стоп-кадр. Затем наблюдение за импульсом: без необходимости подавлять его или заставлять себя успокоиться.</p>
		<button type="button" class="exw-btn exw-btn--block" data-ip-begin>Сделать паузу</button>
	</section>
	<section data-ip-screen="freeze" hidden>
		<h3 class="exw-title" tabindex="-1">Остановись на несколько секунд</h3>
		<p>Пока ничего не делай. Заметь опору и дыши свободно.</p>
		<div class="ip-freeze" aria-hidden="true"><span data-ip-freeze-time>5</span></div>
		<button type="button" class="exw-btn exw-btn--ghost" data-ip-freeze-resume hidden>Продолжить</button>
	</section>
	<?php $ip_step = 0; foreach ( exw_impulse_pause_questions() as $key => $question ) : $ip_step++; ?>
		<section data-ip-screen="<?php echo esc_attr( $key ); ?>" hidden>
			<p class="exw-note">Стоп-кадр · <?php echo (int) $ip_step; ?> из 3</p>
			<h3 class="exw-title" tabindex="-1"><?php echo esc_html( $question['title'] ); ?></h3>
			<div class="ip-options" role="group" aria-label="<?php echo esc_attr( $question['title'] ); ?>">
				<?php foreach ( $question['choices'] as $choice ) : ?>
					<button type="button" class="exw-chip" data-ip-answer="<?php echo esc_attr( $key ); ?>" data-ip-choice="<?php echo esc_attr( $choice ); ?>" aria-pressed="false"><?php echo esc_html( $choice ); ?></button>
				<?php endforeach; ?>
				<button type="button" class="exw-chip" data-ip-answer="<?php echo esc_attr( $key ); ?>" data-ip-choice="own" aria-pressed="false"><?php echo esc_html( $question['own'] ); ?></button>
			</div>
			<div data-ip-own-box="<?php echo esc_attr( $key ); ?>" hidden>
				<label class="ip-field" for="<?php echo esc_attr( $ip_id . '-' . $key ); ?>"><?php echo esc_html( $question['own'] ); ?></label>
				<input id="<?php echo esc_attr( $ip_id . '-' . $key ); ?>" class="exw-field" type="text" maxlength="160" autocomplete="off" data-ip-own="<?php echo esc_attr( $key ); ?>">
			</div>
			<div class="exw-actions"><button type="button" class="exw-btn" data-ip-next="<?php echo esc_attr( $key ); ?>" disabled>Дальше</button><button type="button" class="exw-btn exw-btn--link" data-ip-skip="<?php echo esc_attr( $key ); ?>">Пропустить</button></div>
		</section>
	<?php endforeach; ?>
	<section data-ip-screen="prepare" hidden>
		<h3 class="exw-title" tabindex="-1">Насколько сильно тянет сейчас?</h3>
		<?php exw_impulse_pause_scale( 'before' ); ?>
		<p class="ip-field">Сколько времени дать себе?</p>
		<div class="exw-chips" role="group" aria-label="Длительность паузы">
			<?php foreach ( array( 5, 10, 15 ) as $minutes ) : ?><button type="button" class="exw-chip<?php echo 5 === $minutes ? ' is-on' : ''; ?>" data-ip-minutes="<?php echo (int) $minutes; ?>" aria-pressed="<?php echo 5 === $minutes ? 'true' : 'false'; ?>"><?php echo (int) $minutes; ?> мин</button><?php endforeach; ?>
		</div>
		<button type="button" class="exw-btn exw-btn--block ip-start" data-ip-run disabled>Наблюдать за волной</button>
	</section>
	<section data-ip-screen="run" hidden>
		<div class="ip-wave" aria-hidden="true"><svg viewBox="0 0 320 160" preserveAspectRatio="none"><path class="ip-wave-back" data-ip-wave-back></path><path class="ip-wave-front" data-ip-wave-front></path></svg></div>
		<p class="ip-time" data-ip-time></p>
		<div class="exw-progress ip-progress" role="progressbar" aria-label="Время наблюдения" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-ip-progress><i></i></div>
		<p class="ip-tip" data-ip-tip aria-live="polite"></p>
		<div class="ip-check" data-ip-check hidden>
			<h3 class="exw-title">Как сейчас?</h3>
			<?php exw_impulse_pause_scale( 'during' ); ?>
			<button type="button" class="exw-btn exw-btn--link" data-ip-check-skip>Пропустить оценку</button>
		</div>
		<div class="exw-actions ip-controls"><button type="button" class="exw-btn" data-ip-pause>Пауза</button><button type="button" class="exw-btn exw-btn--ghost" data-ip-end>Завершить раньше</button></div>
		<p class="exw-note ip-note" data-ip-paused hidden>Таймер на паузе. Продолжи, когда будешь готова.</p>
		<p class="exw-note ip-note">Высота волны отражает твою последнюю оценку, а не измерение состояния.</p>
	</section>
	<section data-ip-screen="result" hidden>
		<h3 class="exw-title" tabindex="-1">Пауза сделана</h3>
		<p data-ip-duration></p>
		<p class="ip-field">А сейчас насколько сильно тянет?</p>
		<?php exw_impulse_pause_scale( 'after' ); ?>
		<div data-ip-comparison hidden><div class="ip-chart" data-ip-chart></div><p class="exw-lead" data-ip-compare-text></p><ul class="ip-marks" data-ip-marks></ul></div>
		<label class="ip-field" for="<?php echo esc_attr( $ip_id ); ?>-decision">Что выбираешь сделать теперь? — по желанию</label>
		<textarea id="<?php echo esc_attr( $ip_id ); ?>-decision" class="exw-field" rows="2" maxlength="500" data-ip-decision></textarea>
		<p role="status" data-ip-status></p>
		<div class="exw-actions"><button type="button" class="exw-btn" data-ip-save disabled>Сохранить результат</button><button type="button" class="exw-btn exw-btn--link" data-ip-again>Ещё раз</button></div>
	</section>
	<section class="ip-past" data-ip-past hidden>
		<h3 class="exw-title" tabindex="-1">Прошлое прохождение</h3>
		<p data-ip-past-date></p><dl data-ip-past-answers></dl>
		<div class="ip-chart" data-ip-past-chart></div><ul class="ip-marks" data-ip-past-marks></ul>
		<p class="ip-past-decision" data-ip-past-decision></p>
		<button type="button" class="exw-btn exw-btn--link" data-ip-past-close>Закрыть результат</button>
	</section>
	<noscript><p>Для интерактивной практики включи JavaScript. Можно сделать паузу самостоятельно: остановиться, заметить чувство и ощущения в теле, оценить силу импульса, подождать несколько минут и оценить её ещё раз.</p></noscript>
</div>
