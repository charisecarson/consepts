<?php /* Template Name: Редактирование задачи */

require_once get_template_directory() . '/inc/task-form-functions.php';

$the_ID = isset( $_GET['utm_postid'] ) ? absint( $_GET['utm_postid'] ) : 0;
$tf_ok  = $the_ID && 'task' === get_post_type( $the_ID ) && current_user_can( 'edit_post', $the_ID );

list( $tf_error, $tf_posted ) = $tf_ok ? zl_tf_handle_post( $the_ID, 'full' ) : array( '', null );
?>
<?php get_header(); ?>

<div class="container single edit_diary">

<?php
if ( $tf_ok ) {
	$link  = get_permalink( $the_ID );
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id( $the_ID ), 'medium' );
	$url   = $thumb ? $thumb[0] : 'https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg';
	echo '<div class="thumbnail" style="background-image:url(' . esc_url( $url ) . ')"><a href="' . esc_url( $link ) . '" class="edit_link"><span class="icon-Edit_2"></span></a></div>';

	$parent_id = wp_get_post_parent_id( $the_ID );
} else {
	echo '<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg)"></div>';
}
?>

<div class="content">

<?php if ( is_user_logged_in() ) : ?>

<div class="breadcrumbs">
<a href="https://zenlib.iqblog.ru/task/">Все задачи</a>
<?php if ( $tf_ok ) : ?>
<span class="icon-arrow-left"></span>
<?php if ( $parent_id ) { echo '<a href="' . esc_url( get_permalink( $parent_id ) ) . '">' . esc_html( get_the_title( $parent_id ) ) . '</a><span class="icon-arrow-left"></span>'; } ?>
<a href="<?php echo esc_url( $link ); ?>">Посмотреть задачу</a>
<?php endif; ?>
</div>

	<?php if ( $tf_ok ) : ?>
		<?php get_template_part( 'inc/task_form', null, array(
			'post_id'      => $the_ID,
			'mode'         => 'full',
			'state'        => zl_tf_load_state( $the_ID ),
			'server_state' => $tf_posted,
			'error'        => $tf_error,
		) ); ?>
	<?php else : ?>
		<p>Задача не найдена или недоступна.</p>
	<?php endif; ?>

<?php else : ?>
<?php get_template_part( 'inc/login_form' ); ?>
<?php endif; ?>

</div></div>

<?php get_template_part( 'inc/task_style' ); ?>

<?php get_footer(); ?>
