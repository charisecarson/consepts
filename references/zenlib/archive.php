<?php get_header(); ?>
<div class="container">
<div id="content">
<div id="main" class="zl-archive">

<div class="page_title"><h1><?php single_cat_title(); ?></h1></div>

<div class="post_list">
<div class="search-filter-results">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
	<?php if ( 'affirmation' === get_post_type() ) :
		$small_text = get_field( 'small_text' );
		if ( ! $small_text ) $small_text = '<h3>' . get_the_title() . '</h3>'; ?>
		<div class="item affirmation <?php echo esc_attr( get_field( 'color' ) ); ?> <?php echo esc_attr( get_field( 'type' ) ); ?>" style="background-image:url(<?php echo esc_url( zl_post_image( get_the_ID(), 'medium' ) ); ?>)">
			<div class="content"><?php echo $small_text; ?></div>
		</div>
	<?php else : zl_card( get_the_ID() ); endif; ?>
<?php endwhile; ?>
<?php solopine_pagination(); ?>
<?php endif; ?>
</div>
</div>

</div>
</div>
</div>

<?php get_footer(); ?>
