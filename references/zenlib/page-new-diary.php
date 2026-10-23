<?php /* Template Name: Новая запись в дневнике */

require_once get_template_directory() . '/inc/diary-quiz-functions.php';

list( $dq_error, $dq_posted ) = dq_handle_post( 0 );
?>
<?php get_header(); ?>

<div class="container single">

<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg)"></div>

<div class="content">

<div class="breadcrumbs"><a class="button line" href="https://zenlib.iqblog.ru/diary/"><span class="icon-arrow-left"></span> Дневник</a></div>

<?php if ( is_user_logged_in() ) : ?>

	<?php get_template_part( 'inc/diary_quiz', null, array(
		'post_id'      => 0,
		'state'        => dq_default_state(),
		'server_state' => $dq_posted,
		'error'        => $dq_error,
		'prev_plan'    => dq_prev_plan( 0 ),
	) ); ?>

<?php else : ?>
<?php get_template_part( 'inc/login_form' ); ?>
<?php endif; ?>

</div></div>

<?php get_footer(); ?>
