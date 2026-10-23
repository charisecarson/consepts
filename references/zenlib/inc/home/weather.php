<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$icons = array(
	'fog' => '<path d="M4 9h16M7 13h13M4 17h14"/>',
	'drizzle' => '<path d="M7 13a4 4 0 1 1 1-7.9A5 5 0 0 1 17.6 7 3.5 3.5 0 0 1 17 13M8 16.5v2M12 16.5v3.5M16 16.5v2"/>',
	'storm' => '<path d="M3 10c2-2 4-2 6 0s4 2 6 0 4-2 6 0M3 15.5c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/>',
	'thunder' => '<path d="M7 15a4 4 0 1 1 1-7.9A5 5 0 0 1 17.6 9 3.5 3.5 0 0 1 17 15M12.5 12 10.5 16h3l-2 4"/>',
	'calm' => '<path d="M7 15a5 5 0 0 1 10 0M3 15h18M6 19h12"/>',
	'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M5 19l1.5-1.5M17.5 6.5 19 5"/>',
	'heat' => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4"/>',
);
?>
<section class="zl-weather" aria-label="Внутренняя погода">
	<div class="note">
		<div class="note-flipper">
			<div class="note-face note-front">
				<canvas class="note-sky" aria-hidden="true"></canvas>
				<button type="button" class="note-action note-next" aria-label="Посмотреть историю погоды"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M20 12a8 8 0 1 0-2.3 5.7"/></svg></button>
				<p class="weather-message">Ничего не болит?<br>Ты в ресурсе?<br>Цени это и используй время.</p>
				<div class="weather-caption"><strong>Штиль</strong><small>Спокойно и устойчиво</small></div>
			</div>
			<div class="note-face note-back" aria-hidden="true" inert>
				<button type="button" class="note-action note-next" aria-label="Вернуться к погоде"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M20 12a8 8 0 1 0-2.3 5.7"/></svg></button>
				<h3>История погоды</h3>
				<small>Последние 90 отметок</small>
				<ol class="weather-history" aria-label="Сохранённые отметки погоды"></ol>
			</div>
		</div>
	</div>
	<div class="note-weather">
		<div class="weather-options" role="group" aria-label="Погода и сохранение">
			<div class="weather-choices" role="radiogroup" aria-label="Внутренняя погода">
				<?php foreach ( zl_weather_choices() as $key => $label ) : ?>
					<button type="button" role="radio" aria-checked="<?php echo 'calm' === $key ? 'true' : 'false'; ?>" tabindex="<?php echo 'calm' === $key ? '0' : '-1'; ?>" data-weather="<?php echo esc_attr( $key ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?php echo $icons[ $key ]; ?></svg><span><?php echo esc_html( $label ); ?></span></button>
				<?php endforeach; ?>
			</div>
			<button type="button" class="note-save" aria-label="Сохранить погоду" title="Сохранить погоду" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l4 4v13a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a2 2 0 0 1 2-2ZM7 3v6h10V3M7 21v-8h10v8M14 5v2"/></svg></button>
		</div>
		<span class="weather-feedback" role="status"></span>
	</div>
</section>
