<?php
get_header();
$zl_filter_values = zl_ex_filter_values( $_GET );
global $wp_query;
?>
<div class="container">
<main id="main" class="zl-archive zl-ex-archive">
	<div class="zl-sec__head"><h1>Упражнения и тесты</h1></div>
	<?php zl_ex_filter_form( $zl_filter_values ); ?>
	<div class="zl-ex-shelf-head"><h2 id="zl-ex-shelf-title"><?php echo esc_html( zl_ex_shelves()[ $zl_filter_values['shelf'] ][0] ); ?></h2><p id="zl-ex-shelf-description"><?php echo esc_html( zl_ex_shelves()[ $zl_filter_values['shelf'] ][1] ); ?></p></div>
	<div class="zl-ex-status" role="status" aria-live="polite" aria-atomic="true"><span id="zl-ex-count">Найдено: <?php echo (int) $wp_query->found_posts; ?></span><span id="zl-ex-loading" hidden>Обновляем…</span></div>
	<div class="zl-ex-error" id="zl-ex-error" role="alert" hidden>Не удалось загрузить упражнения. <button type="button" class="zl-btn" id="zl-ex-retry">Повторить</button></div>
	<div class="post_list" id="zl-ex-results" aria-busy="false"><div class="zl-ex-cards"><?php zl_ex_filter_cards( $wp_query ); ?></div></div>
	<nav class="zl-ex-pagination" id="zl-ex-pagination" aria-label="Следующие упражнения"><?php zl_ex_filter_pagination( $wp_query, $zl_filter_values ); ?></nav>
</main>
</div>
<?php get_footer(); ?>

