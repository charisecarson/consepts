<div class="zl-gate">
	<?php $zl_img = function_exists( 'zl_rest_image' ) ? zl_rest_image() : ''; ?>
	<?php if ( $zl_img ) : ?>
		<figure class="zl-gate__img"><img src="<?php echo esc_url( $zl_img ); ?>" alt="" decoding="async"></figure>
	<?php endif; ?>

	<div class="breadcrumbs">
		<a class="button line" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="icon-arrow-left"></span> Главная</a>
	</div>

	<div class="page_title"><h1>Просмотр доступен только после авторизации</h1></div>

	<?php wp_login_form(); ?>
</div>
