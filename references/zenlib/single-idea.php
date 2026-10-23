<?php get_header(); ?>
<div class="container single zl-note-page">
<div class="content">

<?php if ( is_user_logged_in() ) :
	$zl_pid  = get_queried_object_id();
	$zl_note = (int) get_post_meta( $zl_pid, 'idea_note', true ); ?>
	<div class="zn-head">
		<a class="button line" href="<?php echo esc_url( home_url( '/idea/' ) ); ?>"><span class="icon-arrow-left"></span> Идеи</a>
		<div class="zn-head__actions">
			<?php if ( $zl_note && 'lfk' === get_post_type( $zl_note ) ) : ?>
				<a class="zn-head__note" href="<?php echo esc_url( get_permalink( $zl_note ) ); ?>">к чек-листу</a>
			<?php endif; ?>
			<?php echo zl_idea_button( $zl_note ); ?>
		</div>
	</div>
	<div class="page_title"><h1><?php echo esc_html( get_the_title( $zl_pid ) ); ?></h1></div>
	<?php zl_idea_form( $zl_pid ); ?>
<?php else : ?>
	<?php get_template_part( 'inc/login_form' ); ?>
<?php endif; ?>

</div>
</div>
<?php get_footer(); ?>
