<?php $ts_id = wp_unique_id( 'ts-' ); ?>
<section class="ts-past" data-ts-past hidden>
	<h3 class="exw-title" tabindex="-1">Три сценария</h3><p class="exw-note" data-ts-past-date></p>
	<div data-ts-past-result></div><button type="button" class="exw-btn exw-btn--ghost" data-ts-past-close>Закрыть просмотр</button>
</section>
<form data-ts-form novalidate>
	<div class="ts-fork" data-ts-fork="worst" aria-hidden="true"><svg viewBox="0 0 240 80"><path class="ts-stem" d="M120 75V57"/><path class="ts-branch ts-branch--worst" d="M120 57Q120 32 30 12"/><path class="ts-branch ts-branch--real" d="M120 57V12"/><path class="ts-branch ts-branch--best" d="M120 57Q120 32 210 12"/><circle cx="30" cy="12" r="5"/><circle cx="120" cy="12" r="5"/><circle cx="210" cy="12" r="5"/></svg></div>
	<p class="ts-recap exw-quote" data-ts-recap hidden></p>
	<div class="exw-progress" role="progressbar" aria-label="Шаги практики" aria-valuemin="1" aria-valuemax="5" aria-valuenow="1"><i data-ts-progress></i></div>

	<?php
	$ts_steps = array(
		'situation' => array( 'title' => 'Что тебя тревожит?', 'fields' => array(
			'about' => array( 'Что тебя тревожит?', true ),
		) ),
		'worst' => array( 'title' => 'Что будет в худшем случае?', 'probability' => 'probabilityWorst', 'fields' => array(
			'worst' => array( 'Что будет в худшем случае?', true ),
			'worstFactors' => array( 'Что может привести к такому результату?', false ),
		) ),
		'actions' => array( 'title' => 'Опоры', 'fields' => array(
			'support' => array( 'Кто или что мне поможет, если будет всё плохо?', false ),
		) ),
		'best' => array( 'title' => 'Что будет в лучшем случае?', 'probability' => 'probabilityBest', 'fields' => array(
			'best' => array( 'Что будет в лучшем случае?', true ),
			'bestFactors' => array( 'Что может поспособствовать такому результату?', false ),
		) ),
		'real' => array( 'title' => 'Какой сценарий кажется наиболее вероятным?', 'probability' => 'probabilityReal', 'fields' => array(
			'real' => array( 'Опиши средний вариант', true ),
			'now' => array( 'Что я могу сделать сейчас?', false ),
		) ),
	);
	$ts_index = 0;
	foreach ( $ts_steps as $ts_step => $ts_config ) :
		++$ts_index;
		?>
		<section class="exw-screen<?php echo 1 === $ts_index ? ' is-active' : ''; ?>" data-screen="<?php echo esc_attr( $ts_step ); ?>">
			<p class="ts-step">Шаг <?php echo (int) $ts_index; ?> из 5</p><h2 class="exw-title" tabindex="-1"><?php echo esc_html( $ts_config['title'] ); ?></h2>
			<?php if ( 'real' === $ts_step ) : ?>
				<fieldset class="ts-choices"><legend class="exw-sr">Какой сценарий кажется наиболее вероятным?</legend><div class="exw-chips">
					<?php foreach ( array( 'worst' => 'Худший', 'real' => 'Средний', 'best' => 'Лучший' ) as $ts_choice => $ts_label ) : ?>
						<label class="exw-chip"><input class="exw-sr" type="radio" name="<?php echo esc_attr( $ts_id . 'scenario' ); ?>" value="<?php echo esc_attr( $ts_choice ); ?>" data-ts-choice="<?php echo esc_attr( $ts_choice ); ?>" aria-describedby="<?php echo esc_attr( $ts_id . 'choice-error' ); ?>"><span><?php echo esc_html( $ts_label ); ?></span></label>
					<?php endforeach; ?>
				</div><p class="ts-error" id="<?php echo esc_attr( $ts_id . 'choice-error' ); ?>" data-ts-choice-error role="alert" hidden>Выбери сценарий, чтобы продолжить.</p></fieldset>
			<?php endif; ?>
			<?php foreach ( $ts_config['fields'] as $ts_key => $ts_field ) : ?>
				<div class="ts-field"<?php if ( 'real' === $ts_key ) : ?> data-ts-middle hidden<?php endif; ?>><label<?php echo $ts_field[0] === $ts_config['title'] ? ' class="exw-sr"' : ''; ?> for="<?php echo esc_attr( $ts_id . $ts_key ); ?>"><?php echo esc_html( $ts_field[0] ); ?></label>
					<textarea class="exw-field" id="<?php echo esc_attr( $ts_id . $ts_key ); ?>" data-ts-field="<?php echo esc_attr( $ts_key ); ?>" rows="<?php echo in_array( $ts_key, array( 'about', 'now', 'support' ), true ) ? '2' : '3'; ?>" maxlength="2000" <?php if ( $ts_field[1] ) : ?>required<?php endif; ?> aria-describedby="<?php echo esc_attr( $ts_id . $ts_key . '-error' ); ?>"></textarea>
					<p class="ts-error" id="<?php echo esc_attr( $ts_id . $ts_key . '-error' ); ?>" data-ts-error="<?php echo esc_attr( $ts_key ); ?>" role="alert" hidden>Запиши ответ, чтобы продолжить.</p>
				</div>
			<?php endforeach; ?>
			<?php if ( isset( $ts_config['probability'] ) ) : $ts_probability = $ts_config['probability']; ?>
				<fieldset class="ts-probability"<?php if ( 'real' === $ts_step ) : ?> data-ts-middle hidden<?php endif; ?>><legend>Насколько вероятным тебе кажется этот исход?</legend>
					<div class="ts-probability-row">
					<label class="ts-number" for="<?php echo esc_attr( $ts_id . $ts_probability ); ?>"><span class="exw-sr">Вероятность от 0 до 100 процентов, необязательно</span><input class="exw-field" id="<?php echo esc_attr( $ts_id . $ts_probability ); ?>" type="number" inputmode="numeric" min="0" max="100" step="1" data-ts-field="<?php echo esc_attr( $ts_probability ); ?>" aria-describedby="<?php echo esc_attr( $ts_id . $ts_probability . '-error' ); ?>"><span>%</span></label>
					<div class="ts-marks" role="group" aria-label="Выбрать оценку вероятности"><?php foreach ( array( 0, 25, 50, 75, 100 ) as $ts_mark ) : ?><button type="button" class="exw-chip" data-ts-mark="<?php echo (int) $ts_mark; ?>" data-ts-probability="<?php echo esc_attr( $ts_probability ); ?>" aria-pressed="false"><?php echo (int) $ts_mark; ?>%</button><?php endforeach; ?></div>
					</div><button type="button" class="exw-btn exw-btn--link" data-ts-unknown="<?php echo esc_attr( $ts_probability ); ?>">Пока не знаю</button>
					<p class="ts-error" id="<?php echo esc_attr( $ts_id . $ts_probability . '-error' ); ?>" data-ts-error="<?php echo esc_attr( $ts_probability ); ?>" role="alert" hidden>Укажи целое число от 0 до 100 или оставь поле пустым.</p>
				</fieldset>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>
	<section class="exw-screen" data-screen="result"><h2 class="exw-title" tabindex="-1">Три сценария</h2><div data-ts-result></div><div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-ts-save>Сохранить</button><button type="button" class="exw-btn exw-btn--ghost" data-ts-edit>Вернуться к ответам</button><button type="button" class="exw-btn exw-btn--link" data-ts-again>Разобрать другую ситуацию</button></div><p class="exw-note" data-ts-status role="status"></p></section>
	<nav class="exw-actions ts-nav" aria-label="Шаги практики" data-ts-nav><button type="button" class="exw-btn exw-btn--ghost" data-ts-back hidden>Назад</button><button type="submit" class="exw-btn" data-ts-next>Далее</button></nav>
</form>
<noscript><p>Для прохождения практики нужен JavaScript.</p></noscript>
