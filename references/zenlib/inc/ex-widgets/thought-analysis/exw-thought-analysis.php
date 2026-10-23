<?php $ta_data = exw_thought_analysis_data(); $ta_id = wp_unique_id( 'ta-' ); ?>
<section class="ta-past" data-ta-past hidden>
	<h3 class="exw-title" tabindex="-1">Результат разбора</h3>
	<p class="exw-note" data-ta-past-date></p>
	<div data-ta-past-result></div>
	<button type="button" class="exw-btn exw-btn--ghost" data-ta-past-close>Закрыть просмотр</button>
</section>
<form data-ta-form novalidate>
	<div class="exw-progress" role="progressbar" aria-label="Шаги разбора" aria-valuemin="1" aria-valuemax="3" aria-valuenow="1"><i data-ta-progress></i></div>
	<section class="exw-screen is-active" data-screen="thought">
		<p class="ta-step">Шаг 1 из 3</p>
		<h2 class="exw-title" tabindex="-1">Мысль и событие</h2>
		<p class="exw-lead">Запиши мысль так, как она прозвучала. Затем посмотрим, на что она опирается и какие ещё объяснения возможны.</p>
		<div class="ta-field"><label for="<?php echo esc_attr( $ta_id ); ?>thought">Автоматическая мысль</label><textarea class="exw-field" id="<?php echo esc_attr( $ta_id ); ?>thought" data-ta-field="autoThought" rows="3" maxlength="2000" required placeholder="Например: «Я всё испортила, я не справлюсь»" aria-describedby="<?php echo esc_attr( $ta_id ); ?>error"></textarea><p class="ta-error" id="<?php echo esc_attr( $ta_id ); ?>error" role="alert" data-ta-error hidden>Запиши исходную мысль.</p></div>
		<div class="ta-field"><label for="<?php echo esc_attr( $ta_id ); ?>event">Событие</label><p class="exw-note">Что произошло? Опиши наблюдаемые факты.</p><textarea class="exw-field" id="<?php echo esc_attr( $ta_id ); ?>event" data-ta-field="event" rows="2" maxlength="2000"></textarea></div>
		<div class="ta-field ta-belief"><label for="<?php echo esc_attr( $ta_id ); ?>before">Насколько веришь исходной мысли?</label><input type="range" id="<?php echo esc_attr( $ta_id ); ?>before" min="0" max="10" step="1" value="5" data-ta-field="beliefInitial"><div class="ta-scale"><span>Совсем не верю</span><output data-ta-output="beliefInitial">50%</output><span>Верю полностью</span></div></div>
	</section>
	<section class="exw-screen" data-screen="analysis">
		<p class="ta-step">Шаг 2 из 3</p><h2 class="exw-title" tabindex="-1">Анализ</h2>
		<p class="exw-quote" data-ta-recap></p>
		
		<?php foreach ( array( 'argsFor' => 'Аргументы за', 'argsAgainst' => 'Аргументы против' ) as $ta_key => $ta_title ) : ?>
			<fieldset class="ta-field"><legend><?php echo esc_html( $ta_title ); ?></legend><div class="ta-arguments" data-ta-args="<?php echo esc_attr( $ta_key ); ?>"></div><button type="button" class="exw-btn exw-btn--ghost ta-add" data-ta-add="<?php echo esc_attr( $ta_key ); ?>">Добавить аргумент</button></fieldset>
		<?php endforeach; ?>
		<fieldset class="ta-field"><legend>Ощущения в теле</legend><div class="exw-chips ta-body-chips" data-ta-body-options></div><div id="<?php echo esc_attr( $ta_id ); ?>body-custom" data-ta-body-custom hidden><label class="exw-sr" for="<?php echo esc_attr( $ta_id ); ?>body">Свои ощущения</label><textarea class="exw-field" id="<?php echo esc_attr( $ta_id ); ?>body" data-ta-field="body" rows="2" maxlength="1600" placeholder="Свои ощущения"></textarea></div></fieldset>
		<div class="ta-field"><label for="<?php echo esc_attr( $ta_id ); ?>behavior">Поведение</label><p class="exw-note">Что сделала или не сделала в ответ на ситуацию?</p><textarea class="exw-field" id="<?php echo esc_attr( $ta_id ); ?>behavior" data-ta-field="behavior" rows="2" maxlength="2000"></textarea></div>
		<fieldset class="ta-field"><legend>Какие эмоции испытываешь сейчас?</legend><div class="exw-chips" data-ta-emotions>
			<?php foreach ( $ta_data['emotions'] as $ta_key => $ta_label ) : ?><button type="button" class="exw-chip" data-ta-emotion="<?php echo esc_attr( $ta_key ); ?>" aria-pressed="false"><?php echo esc_html( $ta_label ); ?></button><?php endforeach; ?>
		</div><div class="ta-custom" id="<?php echo esc_attr( $ta_id ); ?>emotion-custom" data-ta-emotion-custom hidden><label class="exw-sr" for="<?php echo esc_attr( $ta_id ); ?>emotion">Своя эмоция</label><input type="text" class="exw-field" id="<?php echo esc_attr( $ta_id ); ?>emotion" maxlength="80" data-ta-custom placeholder="Своя эмоция"><button type="button" class="exw-btn exw-btn--ghost" data-ta-custom-add>Добавить</button></div><p class="ta-error" data-ta-custom-error role="alert" hidden></p></fieldset>
		<fieldset class="ta-field"><legend>Когнитивные искажения</legend><p class="exw-note">Отметь знакомые шаблоны. Можно ничего не выбирать.</p><div class="ta-distortions">
			<?php foreach ( $ta_data['distortions'] as $ta_key => $ta_item ) : ?><label class="ta-distortion"><input type="checkbox" value="<?php echo esc_attr( $ta_key ); ?>" data-ta-distortion><span><strong><?php echo esc_html( $ta_item['title'] ); ?></strong><small><?php echo esc_html( $ta_item['description'] ); ?></small></span></label><?php endforeach; ?>
		</div></fieldset>
	</section>
	<section class="exw-screen" data-screen="adaptive">
		<p class="ta-step">Шаг 3 из 3</p><h2 class="exw-title" tabindex="-1">Адаптивная мысль</h2><p class="exw-quote" data-ta-recap></p>
		<div class="ta-field"><label for="<?php echo esc_attr( $ta_id ); ?>adaptive">Более взвешенный взгляд</label><p class="exw-note">Что думаешь о ситуации, учитывая аргументы? Что сказала бы близкому человеку? Ответ можно оставить пустым.</p><textarea class="exw-field" id="<?php echo esc_attr( $ta_id ); ?>adaptive" data-ta-field="adaptive" rows="4" maxlength="2000"></textarea></div>
		<div class="ta-field ta-belief"><label for="<?php echo esc_attr( $ta_id ); ?>after">Насколько веришь исходной мысли теперь?</label><input type="range" id="<?php echo esc_attr( $ta_id ); ?>after" min="0" max="10" step="1" value="5" data-ta-field="beliefFinal"><div class="ta-scale"><span>Совсем не верю</span><output data-ta-output="beliefFinal">50%</output><span>Верю полностью</span></div></div>
	</section>
	<section class="exw-screen" data-screen="result">
		<h2 class="exw-title" tabindex="-1">Результат разбора</h2><div data-ta-result></div>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-ta-save>Сохранить результат</button><button type="button" class="exw-btn exw-btn--ghost" data-ta-edit>Вернуться к ответам</button><button type="button" class="exw-btn exw-btn--link" data-ta-again>Разобрать другую мысль</button></div>
		<p class="exw-note" data-ta-status role="status"></p>
	</section>
	<nav class="exw-actions ta-nav" aria-label="Шаги анализа" data-ta-nav><button type="button" class="exw-btn exw-btn--ghost" data-ta-back hidden>Назад</button><button type="submit" class="exw-btn" data-ta-next>Далее</button></nav>
</form>
