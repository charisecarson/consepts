<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$links = exw_links();
$tools = array(
	array( 'breath', 'Подышать', 'дыхательная практика', zl_home_breath_link() ),
	array( 'sort', 'Выгрузить мысли', 'план из хаоса', isset( $links['thought-sort'] ) ? $links['thought-sort'] : zl_ex_archive_url() ),
	array( 'thoughts', 'Автоматическая мысль', 'разобрать по шагам', exw_thought_analysis_url() ),
	array( 'heart', 'Диалог с собой', 'Я-Родитель', home_url( '/new-product/' ) ),
	array( 'body', 'Уход и косметика', 'рутина для себя', get_post_type_archive_link( 'care' ) ),
	array( 'library', 'Все практики', 'библиотека инструментов', zl_ex_archive_url() ),
);
?>
<section class="zl-me" id="zl-me" role="tabpanel" aria-labelledby="zl-mode-me">
	<div class="zl-home-col zl-action-col">
		<?php get_template_part( 'inc/home/support-plan' ); ?>
		<div class="zl-home-actions">
			<?php foreach ( $tools as $index => $tool ) : ?>
				<a class="zl-home-tile zl-home-tile--<?php echo (int) $index; ?>" href="<?php echo esc_url( $tool[3] ); ?>"><?php echo zl_ex_illustration( $tool[0], 44 ); ?><b><?php echo esc_html( $tool[1] ); ?></b><small><?php echo esc_html( $tool[2] ); ?></small></a>
			<?php endforeach; ?>
		</div>
		<section class="zl-home-library" aria-label="Тесты и избранное">
			<div class="zl-home-library__head">
				<div class="zl-library-tabs" role="tablist" aria-label="Тесты и избранное">
					<button type="button" id="zl-tests-tab" role="tab" aria-controls="zl-tests" aria-selected="true" data-library-tab="zl-tests">Проверь себя</button>
					<button type="button" id="zl-favourites-tab" role="tab" aria-controls="zl-favourites" aria-selected="false" tabindex="-1" data-library-tab="zl-favourites">Избранное</button>
				</div>
				<div class="zl-rail-controls"><button type="button" data-rail-step="-1" aria-label="Предыдущие карточки" disabled>‹</button><button type="button" data-rail-step="1" aria-label="Следующие карточки" disabled>›</button></div>
			</div>
			<div class="zl-library-panel" id="zl-tests" role="tabpanel" aria-labelledby="zl-tests-tab">
				<div class="zl-library-rail" tabindex="0" aria-label="Тесты">
					<?php $tests = zl_home_tests(); foreach ( $tests as $id ) { zl_home_card( $id ); } ?>
					<?php if ( ! $tests ) : ?><p class="zl-home-hint">Тесты появятся после выбора типа «Тест» в полях упражнения.</p><?php endif; ?>
				</div>
			</div>
			<div class="zl-library-panel" id="zl-favourites" role="tabpanel" aria-labelledby="zl-favourites-tab" hidden>
				<div class="zl-library-rail" tabindex="0" aria-label="Избранные упражнения">
					<?php $favourites = zl_home_favourites(); foreach ( $favourites as $id ) { zl_home_card( $id ); } ?>
					<?php if ( ! $favourites ) : ?><p class="zl-home-hint">Отметь нужные упражнения полем «Избранное».</p><?php endif; ?>
				</div>
			</div>
		</section>
	</div>
	<div class="zl-home-col zl-state-col">
		<?php if ( zl_can_see_private() ) : ?>
	<section class="zl-mood zl-sec" data-mood="<?php echo esc_attr( wp_json_encode( zl_mood_payload() ) ); ?>" aria-label="Как ты сейчас">
		<div class="zl-sec__head"><h2>Как ты сейчас?</h2></div>
		<button type="button" class="zl-mood__field" aria-label="Поле состояния: по горизонтали от неприятного к приятному, по вертикали энергия">
			<span class="zl-mood__q zl-mood__q--tl" aria-hidden="true">напряжение</span>
			<span class="zl-mood__q zl-mood__q--tr" aria-hidden="true">подъём</span>
			<span class="zl-mood__q zl-mood__q--bl" aria-hidden="true">спад</span>
			<span class="zl-mood__q zl-mood__q--br" aria-hidden="true">спокойствие</span>
			<span class="zl-mood__hint" aria-hidden="true"><span>коснись, где ты</span></span>
			<span class="zl-mood__dots"></span>
		</button>
		<div class="zl-mood__axes" aria-hidden="true"><span>← неприятно</span><span>↑ энергия ↓</span><span>приятно →</span></div>
		<div class="zl-card zl-mood__out" data-mood-out aria-live="polite" hidden></div>
	</section>
		<?php else : ?>
			<h2>Как ты сейчас?</h2><?php get_template_part( 'inc/login_form' ); ?>
		<?php endif; ?>
	</div>
	<div class="zl-home-col zl-weather-col"><?php get_template_part( 'inc/home/weather' ); ?></div>
</section>

