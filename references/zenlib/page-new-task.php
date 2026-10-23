<?php /* Template Name: Новая задача */

require_once get_template_directory() . '/inc/task-form-functions.php';

list( $tf_error, $tf_posted ) = zl_tf_handle_post( 0, 'full' );
?>
<?php get_header(); ?>

<div class="container single">

<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg)"></div>

<div class="content">
<?php if ( is_user_logged_in() ) : ?>
<div class="breadcrumbs"><a class="button line" href="https://zenlib.iqblog.ru/task/"><span class="icon-arrow-left"></span> Все задачи</a></div>

	<?php get_template_part( 'inc/task_form', null, array(
		'post_id'      => 0,
		'mode'         => 'full',
		'state'        => zl_tf_default_state(),
		'server_state' => $tf_posted,
		'error'        => $tf_error,
	) ); ?>

<?php else : ?>
<?php get_template_part( 'inc/login_form' ); ?>
<?php endif; ?>
</div></div>

<?php get_template_part( 'inc/task_style' ); ?>

<?php get_footer(); ?>
