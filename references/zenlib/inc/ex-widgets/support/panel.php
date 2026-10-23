<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( 'self-compassion' === $support_widget ) : ?>
	<details class="sp-saved" data-sp-saved hidden><summary>Твои слова поддержки</summary><div data-sp-phrases></div></details>
<?php endif; ?>
<fieldset class="sp-work" data-sp-work disabled>
	<div data-sp-host></div>
</fieldset>
<p class="sp-status" data-sp-status role="status"></p>
<div class="exw-actions"><button type="button" class="exw-btn exw-btn--link" data-sp-again hidden>Начать заново</button></div>
<section data-sp-past hidden>
	<h2 tabindex="-1" data-sp-past-title>Прошлое прохождение</h2>
	<div data-sp-past-body></div>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--ghost" data-sp-close>Вернуться к практике</button></div>
</section>
