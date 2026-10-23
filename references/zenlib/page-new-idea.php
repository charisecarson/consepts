<?php /* Template Name: Новая идея */ ?>
<?php get_header(); ?>
<div class="container single zl-note-page">
<div class="content">

<?php if ( is_user_logged_in() ) :
	$zl_note = isset( $_GET['note'] ) ? absint( $_GET['note'] ) : 0;
	if ( $zl_note && 'lfk' !== get_post_type( $zl_note ) ) $zl_note = 0; ?>
	<div class="zn-head">
		<?php if ( $zl_note ) : ?>
			<a class="button line" href="<?php echo esc_url( get_permalink( $zl_note ) ); ?>"><span class="icon-arrow-left"></span> <?php echo esc_html( get_the_title( $zl_note ) ); ?></a>
		<?php else : ?>
			<a class="button line" href="<?php echo esc_url( home_url( '/idea/' ) ); ?>"><span class="icon-arrow-left"></span> Идеи</a>
		<?php endif; ?>
	</div>
	<div class="page_title"><h1>Новая идея</h1></div>
	<?php zl_idea_form( 0, $zl_note, $zl_note ? get_permalink( $zl_note ) : '' ); ?>
<?php else : ?>
	<?php get_template_part( 'inc/login_form' ); ?>
<?php endif; ?>

</div>
</div>
<?php get_footer(); ?>
