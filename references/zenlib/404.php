<?php get_header(); ?>
<div class="container">
<div id="content">
<div id="main">
<div class="error-page zl-gate">
	<?php $zl_img = zl_rest_image(); ?>
	<?php if ( $zl_img ) : ?>
		<figure class="zl-gate__img"><img src="<?php echo esc_url( $zl_img ); ?>" alt="" decoding="async"></figure>
	<?php endif; ?>
	<h1>404</h1>
	<p class="hand">Такой страницы нет — можно просто подышать.</p>
	<div class="zl-gate__actions">
		<a class="zl-btn zl-btn--ink" href="<?php echo esc_url( home_url( '/' ) ); ?>">На главную</a>
		<button type="button" class="zl-btn show_menu" data-menu-open="lib">Библиотека</button>
	</div>
</div>
</div>
</div>
</div>
<?php get_footer(); ?>
