<?php /* Template Name: Редактирование записи в дневнике */

require_once get_template_directory() . '/inc/diary-quiz-functions.php';

$dq_pid = isset( $_GET['utm_postid'] ) ? absint( $_GET['utm_postid'] ) : 0;
if ( $dq_pid && ( 'diary' !== get_post_type( $dq_pid ) || ! current_user_can( 'edit_post', $dq_pid ) ) ) $dq_pid = 0;

list( $dq_error, $dq_posted ) = $dq_pid ? dq_handle_post( $dq_pid ) : array( '', null );

$dq_thumb = $dq_pid ? wp_get_attachment_image_src( get_post_thumbnail_id( $dq_pid ), 'medium' ) : false;
$dq_bg    = $dq_thumb ? $dq_thumb[0] : 'https://zenlib.iqblog.ru/wp-content/uploads/2025/05/freepik__enhance__53423.jpeg';
$dq_color = $dq_pid ? get_field( 'color', $dq_pid ) : '';
$dq_mark  = $dq_pid ? get_field( 'oczenka_dnya', $dq_pid ) : '';
$dq_mens  = $dq_pid ? get_field( 'menstruacziya', $dq_pid ) : '';
?>
<?php get_header(); ?>

<div class="container single">

<div class="thumbnail" style="background-image:url(<?php echo esc_url( $dq_bg ); ?>)"></div>

<div class="content">

<?php if ( ! is_user_logged_in() ) : ?>
	<?php get_template_part( 'inc/login_form' ); ?>
<?php elseif ( ! $dq_pid ) : ?>
	<div class="breadcrumbs"><a class="button line" href="<?php echo esc_url( home_url( '/diary/' ) ); ?>"><span class="icon-arrow-left"></span> Дневник</a></div>
	<p>Запись не найдена.</p>
<?php else : ?>
	<div class="breadcrumbs">
		<a class="button line" href="<?php echo esc_url( home_url( '/diary/' ) ); ?>"><span class="icon-arrow-left"></span> Дневник</a>
		<a class="button line" href="<?php echo esc_url( get_permalink( $dq_pid ) ); ?>">К записи</a>
	</div>

	<div class="page_title">
		<div class="left">
			<?php if ( $dq_mens ) echo '<div class="menstruacziya"></div>'; ?>
			<h1><?php echo esc_html( get_the_title( $dq_pid ) ); ?></h1>
			<div class="day_color" style="background: <?php echo esc_attr( $dq_color ? $dq_color : '#f1f2f4' ); ?>"><div class="oczenka_dnya"><?php echo esc_html( $dq_mark ); ?></div></div>
		</div>
	</div>

	<?php get_template_part( 'inc/diary_quiz', null, array(
		'post_id'      => $dq_pid,
		'state'        => dq_load_state( $dq_pid ),
		'server_state' => $dq_posted,
		'error'        => $dq_error,
		'prev_plan'    => dq_prev_plan( $dq_pid ),
	) ); ?>

	<?php get_template_part( 'inc/dairy_style' ); ?>
<?php endif; ?>

</div></div>

<?php get_footer(); ?>
