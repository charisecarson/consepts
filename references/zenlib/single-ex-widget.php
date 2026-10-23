<?php get_header(); ?>
<main class="container single zl-single zl-ex-page exw-page">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php zl_single_head(); ?>
		<?php exw_render( exw_current() ); ?>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
