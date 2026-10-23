<?php get_header(); ?>
<?php if ( is_singular( 'ex' ) ) : ?>
<main class="container single zl-single zl-ex-page">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php zl_single_head(); ?>
		<div class="zl-ex-card">
			<?php
			$types = (array) get_field( 'teh_type' );
			if ( in_array( 'breath', $types, true ) ) {
				render_breath_block( get_field( 'kod_dyhaniya' ) );
			}
			?>
			<div class="zl-single__text"><?php the_content(); ?></div>
			<?php zl_single_image(); ?>
		</div>
		<?php zl_ex_panels(); ?>
	<?php endwhile; ?>
</main>
<?php else : ?>
<div class="container single zl-single">

<?php
$breath   = false;
$teh_type = get_field( 'teh_type' );
if ( $teh_type && in_array( 'breath', (array) $teh_type, true ) ) {
	$breath       = true;
	$kod_dyhaniya = get_field( 'kod_dyhaniya' );
}
?>

<div class="content">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>

	<?php zl_single_head(); ?>

	<?php if ( $breath ) { render_breath_block( $kod_dyhaniya ); } ?>

	<div class="zl-single__text"><?php the_content(); ?></div>

	<?php zl_single_image(); ?>

<?php endwhile; endif; ?>
</div>
</div>

<div class="container related_posts zl-related">
	<?php if ( 'ex' === get_post_type() ) zl_related( get_queried_object_id() ); ?>
</div>

<?php endif; ?>
<?php get_footer(); ?>
