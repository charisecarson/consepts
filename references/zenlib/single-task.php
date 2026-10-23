<?php
require_once get_template_directory() . '/inc/task-form-functions.php';

list( $tf_error, $tf_posted ) = zl_tf_handle_post( get_queried_object_id(), 'steps' );
?>
<?php get_header(); ?>
<div class="container single">

<?php
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'medium' );
	$url   = $thumb ? $thumb[0] : 'https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg';
	echo '<div class="thumbnail" style="background-image:url(' . esc_url( $url ) . ')">';
	if ( is_user_logged_in() ) { echo '<a href="' . get_edit_post_link( $post->ID ) . '" class="edit_link"><span class="icon-Edit_2"></span></a>'; }
	echo '</div>';

	$parent_id = wp_get_post_parent_id( $post->ID );
	if ( $parent_id ) {
		$parent_post = get_post( $parent_id );
		$parent_link = get_permalink( $parent_post );
	}
?>

<div class="content">
<?php if ( is_user_logged_in() ) { ?>
<div class="breadcrumbs">
<a href="https://zenlib.iqblog.ru/task/">Все задачи</a>
<span class="icon-arrow-left"></span>
<?php if ( $parent_id ) { echo '<a href="' . esc_url( $parent_link ) . '">' . esc_html( $parent_post->post_title ) . '</a><span class="icon-arrow-left"></span>'; } ?>
<a href="<?php echo home_url(); ?>/edit_task/?utm_postid=<?php echo $post->ID; ?>"> Редактировать</a>
</div>

<div class="page_title"><h1><?php the_title(); ?></h1></div>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post();

$current_post_id = get_the_ID();
$tp   = zl_task_get( $current_post_id );
$kids = array();
foreach ( get_children( array( 'post_parent' => $current_post_id, 'post_type' => 'task', 'numberposts' => -1 ) ) as $child ) {
	$kids[] = zl_task_get( $child );
}
zl_task_apply_kids( $tp, $kids );
$tp_today = zl_task_today();

$desc     = get_field( 'desc' );
$rezultat = get_field( 'rezultat' );
?>

<section class="tp tp-one<?php echo $tp['done'] ? ' is-done' : ''; ?>" data-id="<?php echo $tp['id']; ?>" data-status="<?php echo esc_attr( $tp['status'] ); ?>" aria-label="Состояние задачи">

	<div class="tp-one__controls">
		<div class="tp-seg" role="group" aria-label="Статус">
			<?php foreach ( zl_task_status_labels() as $v => $l ) : ?>
				<button type="button" data-do="status" data-value="<?php echo $v; ?>" aria-pressed="<?php echo $tp['status'] === $v ? 'true' : 'false'; ?>"><?php echo $l; ?></button>
			<?php endforeach; ?>
		</div>
		<button type="button" class="tp-link" data-do="pin" aria-pressed="<?php echo $tp['pin'] ? 'true' : 'false'; ?>"><?php echo $tp['pin'] ? 'Открепить' : 'Закрепить'; ?></button>
	</div>

	<?php if ( null !== $tp['cur'] ) : ?>
		<div class="tp-one__progress">
			<div class="tp-one__num"><b data-f="cur"><?php echo zl_task_num( $tp['cur'] ); ?></b><span><?php echo ( null !== $tp['target'] ? '/' . zl_task_num( $tp['target'] ) : '' ) . esc_html( $tp['unit'] ); ?></span></div>
			<?php if ( null !== $tp['pct'] ) : ?><div class="tp-one__pct" data-f="pct"><?php echo $tp['pct']; ?>%</div><?php endif; ?>
		</div>
		<?php if ( null !== $tp['pct'] ) : ?><div class="tp-bar tp-bar--big"><i data-f="bar" style="width:<?php echo $tp['pct']; ?>%"></i></div><?php endif; ?>
	<?php endif; ?>

	<?php if ( 'repit' === $tp['type'] && $tp['tracker'] && ! $tp['done'] ) : ?>
		<div class="tp-actions">
			<button type="button" class="button tp-btn tp-btn--today" data-do="today" aria-pressed="<?php echo ! empty( $tp['marks'][ $tp_today ] ) ? 'true' : 'false'; ?>"><span class="on">Отмечено сегодня</span><span class="off">Отметить сегодня</span></button>
		</div>
	<?php else : zl_task_actions( $tp ); endif; ?>

	<div class="tp-meta">
		<?php
		echo zl_task_due_html( $tp );
		if ( ! $tp['due'] && ! $tp['done'] ) echo '<span>без срока</span>';
		foreach ( $tp['goals'] as $gid ) {
			$term = get_term( $gid, 'goal' );
			if ( $term && ! is_wp_error( $term ) ) echo '<span class="tp-goaltag">' . esc_html( $term->name ) . '</span>';
		}
		echo '<span>создана ' . esc_html( zl_task_date_label( $tp['created'] ) ) . '</span>';
		if ( $tp['done'] && $tp['finished'] ) echo '<span>готово ' . esc_html( zl_task_date_label( $tp['finished'] ) ) . '</span>';
		?>
	</div>
</section>

<?php if ( $tp['tracker'] ) : ?>
<section class="tp tp-one tp-one__habit" data-id="<?php echo $tp['id']; ?>" aria-label="Календарь привычки">
	<h2>Календарь</h2>
	<div class="tp-one__stats">
		<div><b data-f="streak-n"><?php echo $tp['streak']; ?></b><span>дней подряд</span></div>
		<div><b data-f="best"><?php echo $tp['best']; ?></b><span>лучшая серия</span></div>
		<div><b data-f="week"><?php echo $tp['week'] . '/' . $tp['norma']; ?></b><span>на этой неделе</span></div>
	</div>
	<?php echo zl_task_heat( $tp['marks'], 26, true ); ?>
	<div class="tp-note">Нажмите на день, чтобы поставить или снять отметку.</div>
</section>
<?php endif; ?>

<?php
// Дочерние задачи
if ( ! empty( $kids ) ) {
	echo '<div class="child_tasks">';
	foreach ( zl_task_sort( $kids ) as $child ) {
		echo '<div><div class="sdelano ' . ( $child['done'] ? 'sdel' : '' ) . '"></div><a href="' . esc_url( $child['url'] ) . '">' . esc_html( $child['title'] ) . '</a></div>';
	}
	echo '</div>';
}
?>

<?php if ( $tp['show_steps'] ) {
	get_template_part( 'inc/task_form', null, array(
		'post_id'      => $current_post_id,
		'mode'         => 'steps',
		'state'        => zl_tf_load_state( $current_post_id ),
		'server_state' => $tf_posted,
		'error'        => $tf_error,
	) );
} ?>

<div class="block">
<div class="title">Описание / что нужно сделать</div>
<?php echo $desc; ?>
</div>
<div class="block">
<div class="title">Результат/заметки</div>
<?php echo $rezultat; ?>
</div>

<?php
$tp_log = $tp['log'];
usort( $tp_log, function ( $a, $b ) { return strcmp( $b['d'], $a['d'] ); } );
if ( $tp_log ) : ?>
<details class="tp-history">
	<summary>История</summary>
	<div class="tp-history__list">
		<?php foreach ( array_slice( $tp_log, 0, 40 ) as $e ) : ?>
			<div><span><?php echo esc_html( zl_task_date_label( substr( $e['d'], 0, 10 ) ) ); ?></span><?php echo esc_html( zl_task_log_text( $e ) ); ?></div>
		<?php endforeach; ?>
	</div>
</details>
<?php endif; ?>

<div class="tp-toast" id="tp-toast" role="status" aria-live="polite" hidden></div>

<?php endwhile; ?>
<?php endif; ?>

<?php } else { ?>
<?php get_template_part( 'inc/login_form' ); ?>
<?php } ?>

</div></div>

<?php get_template_part( 'inc/task_style' ); ?>

<?php get_footer(); ?>
