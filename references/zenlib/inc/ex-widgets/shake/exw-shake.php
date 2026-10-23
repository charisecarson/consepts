<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div data-sh-sequence="<?php echo esc_attr( wp_json_encode( exw_shake_steps() ) ); ?>">
	<div class="sh-stage" aria-hidden="true">
		<div class="sh-bloom"></div>
		<svg viewBox="0 0 200 200"><circle class="sh-guide" cx="100" cy="100" r="88"/><circle class="sh-progress" cx="100" cy="100" r="88"/><circle class="sh-circle" cx="100" cy="100" r="56"/></svg>
		<div class="sh-center"><span data-sh-count>2:24</span></div>
	</div>
	<div data-sh-start>
		<p class="exw-lead sh-lead">Короткая разминка, чтобы переключиться на ощущения в теле.</p>
		<ol class="sh-how"><li>Встань. Со стороны это похоже на обычную разминку.</li><li>Следуй подсказкам: каждое движение занимает несколько секунд.</li><li>Двигайся в удобной амплитуде, без рывков.</li></ol>
		<p class="exw-note sh-lead">11 шагов · 2 минуты 24 секунды. Можно пропустить шаг или остановиться, когда нужно.</p>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-sh-begin>Начать</button></div>
	</div>
	<div data-sh-run hidden>
		<div class="sh-text"><h2 class="exw-title" data-sh-title tabindex="-1" aria-live="polite"></h2><p data-sh-description></p></div>
		<p class="sh-meta" data-sh-step></p>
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
		<h2 class="exw-title" data-sh-result-title tabindex="-1">Разминка закончена</h2>
		<p class="exw-lead">Заметь, где в теле стало теплее. Что изменилось в ощущениях?</p>
		<p class="sh-meta" data-sh-detail></p>
		<label class="sh-note">Что заметила? <span>Можно пропустить</span><textarea class="exw-field" rows="3" maxlength="500" data-sh-note></textarea></label>
		<p class="exw-note" data-sh-status role="status">Завершение сохранит прохождение в личной истории.</p>
		<div class="exw-actions"><button type="button" class="exw-btn" data-sh-save>Завершить</button><button type="button" class="exw-btn exw-btn--ghost" data-sh-again>Ещё раз</button></div>
	</div>
	<div data-sh-past hidden>
		<h2 class="exw-title" data-sh-past-title tabindex="-1">Прошлая разминка</h2>
		<p class="sh-meta" data-sh-past-detail></p><p class="sh-past-note" data-sh-past-note></p>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--ghost" data-sh-close>Вернуться</button></div>
	</div>
	<p class="exw-note" data-sh-auth role="status"></p>
</div>
