<?php
$patterns = exw_breath_patterns( get_the_ID() );
$default = get_post_meta( get_the_ID(), 'ex_breath_default', true );
$default = is_string( $default ) && isset( $patterns[ $default ] ) ? $default : 'box';
$pattern = $patterns[ $default ];
$uid = wp_unique_id( 'br-' );

?>
<div class="zbr" data-breath-config="<?php echo esc_attr( wp_json_encode( array( 'patterns' => $patterns, 'default' => $default ) ) ); ?>">
	<section data-br-player>
		<header class="zbr-head">
			<div><div class="zbr-heading"><h2 data-br-name><?php echo esc_html( $pattern['name'] ); ?></h2><span class="zbr-badge" data-br-badge><?php echo esc_html( $pattern['count'] ); ?></span></div><p class="zbr-sub" data-br-action><?php echo esc_html( $pattern['action'] ); ?></p></div>
			<button type="button" class="zbr-icon" data-br-settings aria-label="Настройки дыхания" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid ); ?>settings"><?php echo exw_breath_icon( 'settings' ); ?></button>
		</header>
		<div class="zbr-views" aria-label="Визуализация дыхания">
			<?php foreach ( array( 'circle' => 'Круг', 'lungs' => 'Лёгкие', 'line' => 'Линия', 'geometry' => 'Геометрия ритма' ) as $key => $label ) : ?>
				<button type="button" class="zbr-icon" data-br-view="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" aria-pressed="<?php echo 'circle' === $key ? 'true' : 'false'; ?>"><?php echo exw_breath_icon( $key ); ?></button>
			<?php endforeach; ?>
		</div>
<div class="zbr-stage"><svg viewBox="0 0 260 260" role="img" aria-label="Анимированная визуализация фаз дыхания">
<defs><radialGradient id="<?php echo esc_attr( $uid ); ?>orb" cx="32%" cy="27%" r="76%"><stop offset="0" stop-color="var(--br-light)"/><stop offset=".65" stop-color="var(--br-color)"/><stop offset="1" stop-color="var(--br-color)" stop-opacity=".88"/></radialGradient><clipPath id="<?php echo esc_attr( $uid ); ?>clip"><path d="M119 58C99 47 54 82 48 140c-5 48 16 65 42 57 22-7 29-27 29-49zM141 58c20-11 65 24 71 82 5 48-16 65-42 57-22-7-29-27-29-49z"/></clipPath></defs>
<g data-graphic="circle"><circle cx="130" cy="130" r="110" fill="none" stroke="var(--br-color)" stroke-width="1.5" stroke-dasharray="1 4" stroke-linecap="round" opacity=".65"/><circle data-orb cx="130" cy="130" r="52" fill="url(#<?php echo esc_attr( $uid ); ?>orb)"/></g>
<g data-graphic="lungs" hidden><path d="M119 58C99 47 54 82 48 140c-5 48 16 65 42 57 22-7 29-27 29-49zM141 58c20-11 65 24 71 82 5 48-16 65-42 57-22-7-29-27-29-49z" fill="var(--br-light)" opacity=".55"/><g clip-path="url(#<?php echo esc_attr( $uid ); ?>clip)"><rect data-fill x="20" y="165" width="220" height="150" fill="var(--br-color)" opacity=".7"/><path data-water fill="var(--br-color)" opacity=".6"/></g><path d="M130 34v54m0 0-24 31m24-31 24 31m-48 0-25 21m25-21-3 35m51-35 25 21m-25-21 3 35" fill="none" stroke="var(--br-color)" stroke-width="2" stroke-linecap="round"/></g>
<g data-graphic="line" hidden><path d="M20 211H240" stroke="var(--br-light)" stroke-width="1.5"/><path data-wave fill="none" stroke="var(--br-color)" stroke-width="3" stroke-linecap="round"/><circle data-wave-dot r="7" fill="var(--br-color)" stroke="var(--br-color)" stroke-width="2"/></g>
<g data-graphic="geometry" hidden><path data-shape-base d="M42 42H218V218H42Z" fill="none" stroke="var(--br-light)" stroke-width="2.5" stroke-linejoin="round"/><path data-square-line d="M42 42H218V218H42Z" fill="none" stroke="var(--br-color)" stroke-width="3" stroke-linejoin="round"/><circle data-square-dot r="7" fill="var(--br-color)"/><text x="130" y="141" text-anchor="middle" fill="var(--br-muted)" style="font:14px system-ui" data-square-count>4 · 4 · 4 · 4</text></g>
</svg></div>
		<div class="zbr-phase"><strong data-br-phase aria-live="polite">Приготовься</strong><b data-br-seconds></b><p data-br-hint><?php echo esc_html( $pattern['pose'] ); ?></p></div>
		<div class="zbr-progress" role="progressbar" aria-label="Время дыхания" aria-valuemin="0" aria-valuemax="<?php echo (int) $pattern['target']; ?>" aria-valuenow="0"><i data-br-progress></i></div>
		<p class="zbr-time" data-br-time></p>
		<div class="zbr-controls">
			<button type="button" class="zbr-icon" data-br-sound aria-label="Включить звук" aria-pressed="false"><?php echo exw_breath_icon( 'sound' ); ?></button>
			<button type="button" class="zbr-play" data-br-play aria-label="Начать дыхание"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l12-7z"/></svg></button>
			<button type="button" class="zbr-icon" data-br-vibrate aria-label="Включить вибрацию" aria-pressed="false"><?php echo exw_breath_icon( 'vibrate' ); ?></button>
		</div>
		<div class="zbr-end"><button type="button" class="zbr-text" data-br-finish hidden>Закончить практику</button></div>
		<p class="zbr-status" data-br-status role="status"></p><button type="button" class="zbr-text" data-br-retry-pending hidden>Повторить сохранение предыдущей практики</button>
	</section>
	<section class="zbr-settings" id="<?php echo esc_attr( $uid ); ?>settings" data-br-panel hidden>
		<header class="zbr-head"><h2 tabindex="-1" data-br-settings-title>Настройки дыхания</h2><button type="button" class="zbr-icon" data-br-close aria-label="Закрыть настройки"><?php echo exw_breath_icon( 'close' ); ?></button></header>
		<div class="zbr-filters" role="group" aria-label="Назначение дыхания">
			<button type="button" data-br-filter="all" aria-pressed="true">Все</button>
			<?php foreach ( exw_breath_purposes() as $key => $label ) : ?>
				<button type="button" data-br-filter="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<h3>Техника дыхания</h3>
		<div class="zbr-techniques">
			<?php foreach ( $patterns as $key => $technique ) : ?>
				<button type="button" data-br-technique="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo $key === $default ? 'true' : 'false'; ?>"><b><?php echo esc_html( $technique['name'] ); ?></b><span class="zbr-badge"><?php echo esc_html( $technique['count'] ); ?></span><span><?php echo esc_html( $technique['description'] ); ?></span></button>
			<?php endforeach; ?>
		</div>
		<h3>Музыка и звуки</h3>
		<div class="zbr-music">
			<?php foreach ( array( 'birds' => 'Птицы', 'relax' => 'Релакс', 'rain' => 'Дождь', 'forest' => 'Лес', 'breath' => 'Дыхание' ) as $key => $label ) : ?>
				<button type="button" data-br-music="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo 'birds' === $key ? 'true' : 'false'; ?>"><?php echo exw_breath_icon( $key ); ?><span><?php echo esc_html( $label ); ?></span></button>
			<?php endforeach; ?>
		</div>
		<button type="button" class="zbr-return" data-br-return>Вернуться к дыханию</button>
	</section>
	<section class="zbr-result" data-br-result hidden>
		<h2 tabindex="-1" data-br-result-title>Дыхание завершено</h2>
		<p data-br-result-detail></p><p data-br-result-status role="status"></p>
		<div class="exw-actions"><button type="button" class="zbr-return" data-br-again>Ещё раз</button><button type="button" class="zbr-text" data-br-retry hidden>Повторить сохранение</button><button type="button" class="zbr-text" data-br-resume hidden>Вернуться к текущей практике</button></div>
	</section>
	<noscript><p>Для анимации и сохранения прохождения нужен JavaScript. Техники и их инструкции:</p><ul><?php foreach ( $patterns as $technique ) : ?><li><?php echo esc_html( $technique['name'] . ' · ' . $technique['count'] . ': ' . $technique['description'] ); ?></li><?php endforeach; ?></ul></noscript>
</div>
