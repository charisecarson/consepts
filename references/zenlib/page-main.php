<?php
/* Template Name: Главная */
get_header();
?>
<div class="container zl-home-wrap">
<main id="main" class="zl-home zl-prototype-home">
	<h1 class="screen-reader-text">ZenLib — личное пространство</h1>
	<?php get_template_part( 'inc/home/work' ); ?>
	<?php get_template_part( 'inc/home/me' ); ?>
</main>
</div>
<?php get_footer(); ?>
