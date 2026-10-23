<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="zl-support" data-support-plan hidden aria-label="Мой план поддержки">
	<div class="zl-support__head"><h2>Мой план поддержки</h2><button type="button" data-support-collapse aria-expanded="true" aria-controls="zl-support-body" aria-label="Свернуть план">⌄</button></div>
	<div id="zl-support-body">
		<p class="zl-support__count" data-support-count></p>
		<div data-support-items></div>
		<div class="zl-support__tools"><button type="button" data-support-edit>Изменить</button><button type="button" data-support-remove>Убрать план</button></div>
		<div data-support-editor hidden></div>
		<div data-support-confirm hidden><p>Убрать план с главной?</p><button type="button" data-support-remove-yes>Убрать</button><button type="button" data-support-remove-no>Оставить</button></div>
	</div>
	<p data-support-status role="status"></p>
</section>
