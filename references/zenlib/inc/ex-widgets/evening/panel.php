<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$config = exw_evening_data( $exw_evening_widget );
?>
<div class="exw-evening" data-evening="<?php echo esc_attr( $exw_evening_widget ); ?>" data-sh-sequence="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
	<div class="ev-visual" data-ev-visual aria-hidden="true">
		<div class="ev-figure"><?php require get_theme_file_path( 'inc/ex-widgets/evening/figure.php' ); ?></div>
		<svg class="ev-rope" viewBox="0 0 320 90"><path d="M10 45 Q160 85 310 45"/><circle cx="10" cy="45" r="5"/><circle cx="310" cy="45" r="5"/></svg>
		<div class="ev-word" data-ev-word></div>
	</div>
	<div class="sh-stage" aria-hidden="true">
		<div class="sh-bloom"></div>
		<svg viewBox="0 0 200 200"><circle class="sh-guide" cx="100" cy="100" r="88"/><circle class="sh-progress" cx="100" cy="100" r="88"/><circle class="sh-circle" cx="100" cy="100" r="56"/></svg>
		<div class="sh-center"><span data-sh-count></span></div>
	</div>
	<div data-sh-start>
		<p class="exw-lead sh-lead"><?php echo esc_html( $config['desc'] ); ?></p>
		<ol class="sh-how"><?php foreach ( $config['how'] as $instruction ) : ?><li><?php echo esc_html( $instruction ); ?></li><?php endforeach; ?></ol>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-sh-begin>Начать</button></div>
	</div>
	<div data-sh-run hidden>
		<div class="sh-text"><h2 class="exw-title" data-sh-title tabindex="-1" aria-live="polite"></h2><p data-sh-description></p></div>
		<p class="sh-meta" data-sh-step></p>
		<div class="ev-fields" data-ev-fields hidden>
			<div data-ev-done><?php for ( $i = 0; $i < 3; $i++ ) : ?><label>Получилось <?php echo (int) $i + 1; ?><input type="text" class="exw-field" maxlength="500" data-ev-done-input></label><?php endfor; ?></div>
			<label data-ev-release hidden>Что отпускаю?<textarea class="exw-field" rows="3" maxlength="2000" data-ev-release-input></textarea></label>
			<label data-ev-tomorrow hidden>Одно дело на завтра<input type="text" class="exw-field" maxlength="500" data-ev-tomorrow-input></label>
			<div class="exw-actions"><button type="button" class="exw-btn" data-ev-next>Дальше</button><button type="button" class="exw-btn exw-btn--link" data-ev-skip hidden>Пропустить</button></div>
		</div>
		<div class="sh-controls">
			<button type="button" class="exw-btn exw-btn--ghost sh-icon" data-sh-prev aria-label="Предыдущий шаг"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
			<button type="button" class="exw-btn sh-icon" data-sh-pause aria-label="Пауза"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg></button>
			<button type="button" class="exw-btn exw-btn--ghost sh-icon" data-sh-next aria-label="Следующий шаг"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
		</div>
		<p class="sh-meta" data-sh-hint role="status"></p>
		<div class="sh-end"><button type="button" class="exw-btn exw-btn--link" data-sh-end>Закончить сейчас</button></div>
	</div>
	<div class="sh-options">
		<button type="button" class="exw-chip sh-option" data-sh-sound aria-label="Включить звук" aria-pressed="false"><?php echo exw_breath_icon( 'sound' ); ?></button>
		<button type="button" class="exw-chip sh-option" data-sh-vibrate aria-label="Включить вибрацию" aria-pressed="false"><?php echo exw_breath_icon( 'vibrate' ); ?></button>
	</div>
	<div data-sh-result hidden>
		<h2 class="exw-title" data-sh-result-title tabindex="-1"><?php echo esc_html( 'evening' === $exw_evening_widget ? 'День закрыт' : ( 'shuffle' === $exw_evening_widget ? 'Спокойной ночи' : 'Практика закончена' ) ); ?></h2>
		<p class="exw-lead"><?php echo esc_html( $config['outro'] ); ?></p>
		<p class="sh-meta" data-sh-detail></p><div class="ev-summary" data-ev-summary></div>
		<label class="sh-note">Что заметила? <span>Можно пропустить</span><textarea class="exw-field" rows="3" maxlength="500" data-sh-note></textarea></label>
		<p class="exw-note" data-sh-status role="status">Завершение сохранит прохождение в личной истории.</p>
		<div class="exw-actions"><button type="button" class="exw-btn" data-sh-save>Завершить</button><button type="button" class="exw-btn exw-btn--ghost" data-sh-again>Ещё раз</button></div>
	</div>
	<div data-sh-past hidden>
		<h2 class="exw-title" data-sh-past-title tabindex="-1">Прошлая практика</h2>
		<p class="sh-meta" data-sh-past-detail></p><div class="ev-summary" data-ev-past-summary></div><p class="sh-past-note" data-sh-past-note></p>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--ghost" data-sh-close>Вернуться</button></div>
	</div>
	<p class="exw-note" data-sh-auth role="status"></p>
</div>

