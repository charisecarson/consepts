<?php /* Template Name: Новый чек-лист */ ?>
<?php get_header(); ?>
<div class="container single zl-note-page">
<div class="content">

<?php if ( is_user_logged_in() ) : ?>
	<div class="zn-head">
		<a class="button line" href="<?php echo esc_url( home_url( '/lfk/' ) ); ?>"><span class="icon-arrow-left"></span> Чек-листы</a>
		<div class="zn-head__actions"><?php echo zl_idea_button(); ?><?php echo zl_lfk_button(); ?></div>
	</div>
	<div class="page_title">
	<div class="group">
	<h1><?php echo esc_html( get_the_title( $zl_pid ) ); ?></h1>
	<?php echo zl_title_toggle_button(); ?>
	<?php echo zl_color_toggle_button( 0 ); ?>
	</div>
	
	<?php echo zl_zametka_toggle_button(); ?>
	</div>
	<?php zl_lfk_editor( 0 ); ?>
<?php else : ?>
	<?php get_template_part( 'inc/login_form' ); ?>
<?php endif; ?>

</div>
</div>
<?php get_footer(); ?>
