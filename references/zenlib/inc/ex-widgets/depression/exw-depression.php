<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div data-dp-quiz>
	<p class="dp-period">Последние две недели</p>
	<div class="exw-progress"><i data-dp-progress></i></div>
	<p class="exw-note" data-dp-step></p>
	<div class="dp-chat" data-dp-chat></div>
	<div class="dp-dock"><div class="dp-options" data-dp-options></div><p class="exw-note">Нажми на свой ответ, чтобы изменить его.</p></div>
</div>
<div data-dp-result hidden>
	<p class="exw-note" data-dp-date hidden></p>
	<div class="dp-ring" role="img" aria-label="Результат PHQ-9">
		<svg viewBox="0 0 200 200" aria-hidden="true"><circle class="dp-ring-bg" cx="100" cy="100" r="80"/><circle class="dp-ring-value" cx="100" cy="100" r="80" stroke-dasharray="502.655" stroke-dashoffset="502.655"/></svg>
		<div class="dp-number"><b data-dp-score></b><span>из 27</span></div>
	</div>
	<h2 class="exw-title dp-result-title" data-dp-title tabindex="-1"></h2>
	<p class="dp-result-text" data-dp-text></p>
	<section class="dp-plan">
		<h3 class="exw-title">Что сейчас тебе по силам?</h3>
		<p class="exw-note">Отметь, что готова сделать сейчас или в ближайшее время. Можно выбрать только одно.</p>
		<div data-dp-recs></div>
		<details class="dp-more"><summary>Другие варианты</summary><div data-dp-more></div></details>
	</section>
	<p data-dp-status role="status"></p>
	<div class="exw-actions">
		<button type="button" class="exw-btn" data-dp-save>Сохранить результат</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-dp-edit>Изменить ответы</button>
	</div>
	<div class="dp-publish">
		<button type="button" class="exw-btn" data-dp-plan disabled>Сохранить план на главную</button>
		<div data-dp-confirm hidden><p>Заменить текущий план выбранными действиями?</p><button type="button" class="exw-btn" data-dp-replace>Заменить план</button><button type="button" class="exw-btn exw-btn--link" data-dp-cancel>Оставить текущий</button></div>
		<p data-dp-plan-status role="status"></p>
	</div>
	<details class="dp-answers"><summary>Мои ответы</summary><div data-dp-answers></div></details>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--link" data-dp-new>Пройти заново</button><button type="button" class="exw-btn exw-btn--link" data-dp-resume hidden>Вернуться к тесту</button></div>
</div>
<noscript><p>Для прохождения теста нужен JavaScript.</p></noscript>
