<?php get_header(); ?>
<div class="container single zl-note-page">
<div class="content">

<?php if ( is_user_logged_in() ) :
	$zl_pid = get_queried_object_id(); ?>
	<div class="zn-head">
		<a class="button line" href="<?php echo esc_url( home_url( '/lfk/' ) ); ?>"><span class="icon-arrow-left"></span> Чек-листы</a>
		<div class="zn-head__actions">
			<?php echo zl_idea_button( $zl_pid ); ?>
			<?php echo zl_lfk_button(); ?>
			<a class="zn-head__edit" href="<?php echo esc_url( get_edit_post_link( $zl_pid ) ); ?>" aria-label="Открыть в админке"><span class="icon-Edit_2"></span></a>
		</div>
	</div>
	<div class="page_title">
	<div class="group">
	<h1><?php echo esc_html( get_the_title( $zl_pid ) ); ?></h1>
	<?php echo zl_title_toggle_button(); ?>
	<?php echo zl_color_toggle_button( $zl_pid ); ?>
	</div>
	
	<?php echo zl_zametka_toggle_button(); ?>
	</div>

	<?php zl_lfk_editor( $zl_pid ); ?>
	<?php zl_note_ideas( $zl_pid ); ?>

<?php else : ?>
	<?php get_template_part( 'inc/login_form' ); ?>
<?php endif; ?>

</div>
</div>
<?php get_footer(); ?>
