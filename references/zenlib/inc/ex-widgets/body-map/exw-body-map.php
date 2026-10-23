<?php require_once get_theme_file_path( 'inc/ex-widgets/body-map/figure.php' ); ?>
<div class="bm-intro" data-view="intro">
	<p class="exw-lead">Отметь на силуэте, где сейчас что-то ощущается. Или пройди по телу сверху вниз, по одной зоне.</p>
	<p class="exw-note">Около 7 минут. Ничего не нужно менять специально — только замечать.</p>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-act="start">Начать</button></div>
</div>
<div class="bm-practice" data-view="practice" hidden>
	<div class="bm-sides" role="group" aria-label="Сторона тела">
		<button type="button" class="exw-chip is-on" data-side="front" aria-pressed="true">Спереди</button>
		<button type="button" class="exw-chip" data-side="back" aria-pressed="false">Сзади</button>
	</div>
	<div class="bm-stage">
		<div data-body="front"><?php echo exw_body_map_figure( 'front' ); ?></div>
		<div data-body="back" hidden><?php echo exw_body_map_figure( 'back' ); ?></div>
	</div>
	<p class="bm-hint" data-hint aria-live="polite">Коснись места, где сейчас что-то ощущается</p>
	<div class="bm-guide" data-guide hidden>
		<h2 class="exw-title" data-guide-title tabindex="-1"></h2>
		<p class="exw-lead" data-guide-hint></p>
		<p class="exw-note" data-guide-progress></p>
		<div class="exw-actions">
			<button type="button" class="exw-btn exw-btn--ghost" data-act="scan-mark">Здесь что-то есть</button>
			<button type="button" class="exw-btn" data-act="scan-next">Дальше</button>
		</div>
	</div>
	<div class="bm-sens" data-sens hidden>
		<p class="bm-sens__title" data-zone-title></p>
		<div class="exw-chips">
			<?php foreach ( exw_body_map_data()['senses'] as $key => $name ) : ?>
				<button type="button" class="exw-chip" data-sense="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $name ); ?></button>
			<?php endforeach; ?>
		</div>
		<button type="button" class="exw-btn exw-btn--link" data-act="nothing">Ничего особенного</button>
	</div>
	<div class="bm-marks" data-marks></div>
	<div class="bm-controls exw-actions">
		<button type="button" class="exw-btn exw-btn--block" data-act="result" disabled>Что это может значить</button>
		<button type="button" class="exw-btn exw-btn--ghost exw-btn--block" data-act="scan">Пройти по порядку, сверху вниз</button>
		<button type="button" class="exw-btn exw-btn--link" data-act="stop-scan" hidden>Вернуться к свободному выбору</button>
	</div>
</div>
<div class="bm-result" data-view="result" hidden>
	<h2 class="exw-title" data-result-title tabindex="-1">Твоя карта</h2>
	<p class="exw-note" data-result-date hidden></p>
	<div class="bm-result__figures" data-result-figures></div>
	<p class="exw-lead">Это вопросы к себе, а не расшифровка ощущений. Бери то, что откликается; можно просто заметить своё состояние.</p>
	<ul class="bm-result__list" data-result-list></ul>
	<p class="exw-note">Если боль или неприятные ощущения сохраняются, стоит обратиться к врачу.</p>
	<p class="bm-save-status" data-save-status role="status"></p>
	<div class="exw-actions">
		<button type="button" class="exw-btn exw-btn--ghost exw-btn--block" data-act="download">Сохранить карту на устройстве</button>
		<button type="button" class="exw-btn exw-btn--block" data-act="done">Готово</button>
		<button type="button" class="exw-btn exw-btn--link" data-act="edit">Изменить отметки</button>
		<button type="button" class="exw-btn exw-btn--link" data-act="retry-save" hidden>Повторить сохранение</button>
		<button type="button" class="exw-btn exw-btn--block" data-act="new" hidden>Новое прохождение</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="resume" hidden>Вернуться к текущей практике</button>
	</div>
</div>
<div class="bm-finished" data-view="finished" hidden>
	<h2 class="exw-title" tabindex="-1">Карта готова</h2>
	<p class="exw-lead">Ты уделила внимание своему состоянию. К практике можно вернуться в любое время.</p>
	<p class="bm-save-status" data-finished-status role="status"></p>
	<div class="exw-actions">
		<button type="button" class="exw-btn" data-act="view-current">Посмотреть карту</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="new">Новое прохождение</button>
	</div>
</div>
<noscript><p class="exw-note">Для интерактивной карты нужен JavaScript.</p></noscript>
