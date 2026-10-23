<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main class="container zl-history" data-zl-history>
	<div class="zl-history__heading"><div><h1>История практик</h1><p>Твои прохождения в одном месте</p></div></div>
	<p data-h-status role="status" aria-live="polite">Загрузка истории…</p>
	<div data-h-content hidden>
		<div class="zl-history__stats" aria-label="Статистика за выбранный период">
			<div><strong data-h-completed>0</strong><span>завершений</span></div>
			<div><strong data-h-duration>0 мин</strong><span>времени с практиками</span></div>
			<div><strong data-h-days>0</strong><span>дней с практиками</span></div>
		</div>
		<form class="zl-history__filters" data-h-filters>
			<label>Карточка<select data-h-practice aria-label="Карточка"><option value="0">Все выбранные</option></select></label>
			<label>Период<select data-h-period><option value="week">7 дней</option><option value="month" selected>30 дней</option><option value="all">Всё время</option><option value="custom">Свои даты</option></select></label>
			<div class="zl-history__dates" data-h-dates hidden><label>С<input type="date" data-h-from></label><label>По<input type="date" data-h-to></label></div>
			<button type="submit" class="zl-btn">Показать</button>
		</form>
		<details class="zl-history__settings" data-h-settings><summary>Настроить сводку <span data-h-selected-count></span></summary><p>Выбери карточки для общей истории. Этот выбор сохраняется и в самих карточках.</p><label>Найти карточку<input type="search" data-h-search placeholder="Название практики или теста"></label><div class="zl-history__choices" data-h-choices></div><p data-h-search-empty hidden>Карточки не найдены.</p></details>
		<div class="zl-history__feed" data-h-feed></div>
		<div class="zl-history__actions"><button type="button" class="zl-btn" data-h-more hidden>Показать ещё</button><button type="button" class="zl-btn" data-h-refresh>Обновить историю</button></div>
		<p class="zl-history__note">Время — по сохранённым прохождениям. В старых записях оно может включать паузы. Дыхание, завершённое раньше, учитывается во времени и днях с практиками.</p>
	</div>
	<noscript><p>Для просмотра истории включи JavaScript.</p></noscript>
</main>
<?php get_footer(); ?>
