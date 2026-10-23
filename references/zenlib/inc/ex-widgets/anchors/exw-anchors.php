<div class="an-box">
	<section data-an-start>
		<div class="an-stone an-stone--preview" aria-hidden="true"><i></i></div>
		<p class="exw-lead">Возьми небольшой предмет без острых краёв: камешек, кольцо, брелок или кусочек ткани.</p>
		<p>Можно выбрать прохладную бутылку или тёплую чашку, которые комфортно держать. Если хочется умыться прохладной водой, сделай это до начала, затем возьми предмет в руку.</p>
		<p>Обычный предмет тоже подходит. Дыши свободно; избегай обжигающего тепла и льда прямо на коже. При неприятных ощущениях прекрати контакт.</p>
		<p>Семь шагов за 2 минуты 15 секунд. Переходы автоматические; любой шаг можно пропустить.</p>
		<button type="button" class="exw-btn exw-btn--block" data-an-begin>Предмет готов — начать</button>
	</section>
	<section data-an-run hidden>
		<div class="an-stage" aria-hidden="true"><div class="an-stone" data-an-stone><i></i></div></div>
		<p class="an-position" data-an-position></p>
		<h3 class="an-title" tabindex="-1" aria-live="polite" data-an-title></h3>
		<p class="an-hint" data-an-hint></p>
		<p class="an-time" data-an-time></p>
		<div class="exw-progress" data-an-progress><i></i></div>
		<div class="exw-actions">
			<button type="button" class="exw-btn exw-btn--block" data-an-pause>Пауза</button>
			<button type="button" class="exw-btn exw-btn--link" data-an-skip>Пропустить шаг</button>
			<button type="button" class="exw-btn exw-btn--link" data-an-end>Завершить раньше</button>
		</div>
	</section>
	<?php exw_sensory_result(); ?>
	<script type="application/json" data-an-steps><?php echo wp_json_encode( exw_anchors_steps(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
	<noscript><p>Можно пройти без таймера: по очереди заметь вес, температуру, место контакта, изменение ощущений, форму и текстуру предмета; мягко сожми и отпусти его. На каждом шаге задержись примерно на 20 секунд, на последнем — на 15.</p></noscript>
</div>
