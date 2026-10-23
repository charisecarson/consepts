<?php acf_form_head(); ?>
<?php get_header(); ?>
<div class="container single">

<?php 
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id($post->ID), 'medium' );
		if( $thumb ){
			$url = $thumb['0'];
		} else {
			$url = "https://zenlib.iqblog.ru/wp-content/uploads/2025/05/freepik__enhance__53423.jpeg";
		}
	echo '<div class="thumbnail" style="background-image:url(' . $url . ')">';
	if ( is_user_logged_in() ) { echo '<a href="' . get_edit_post_link($post->ID) . '" class="edit_link"><span class="icon-Edit_2"></span></a><a href="https://zenlib.iqblog.ru/new-diary/" class="button plus"></a>'; }
	echo '</div>';
 ?>

<div class="content">

<?php if ( is_user_logged_in() ) { ?>


<div class="breadcrumbs">
<a href="https://zenlib.iqblog.ru/care/">Дневник</a>
<span class="icon-arrow-left"></span>
<a href="<?php echo home_url(); ?>/edit_diary/?utm_postid=<?php echo $post->ID; ?>"> Редактировать</a>
</div>

<div class="page_title">
<div class="left">
<h1><?php the_title(); ?></h1>
</div>

<div class="prev_next">
<?php
global $post;
// Предыдущая запись
$args_prev = array(
    'post_type' => 'care',
    'posts_per_page' => 1,
    'orderby' => 'date',
    'order' => 'DESC',
    'date_query' => array(
        array(
            'before' => get_the_date('Y-m-d H:i:s', $post->ID),
            'inclusive' => false,
        ),
    ),
    'post__not_in' => array($post->ID),
);
$prev_query = new WP_Query($args_prev);
if ( $prev_query->have_posts() ) {
    $prev_post = $prev_query->posts[0];
    $prev_link = get_permalink($prev_post);
    echo '<a href="' . esc_url($prev_link) . '"><span class="icon-arrow-left"></span></a>';
} else {
    echo '<div><span class="icon-arrow-left"></span></div>';
}


// Следующая запись
$args_next = array(
    'post_type' => 'care',
    'posts_per_page' => 1,
    'orderby' => 'date',
    'order' => 'ASC',
    'date_query' => array(
        array(
            'after' => get_the_date('Y-m-d H:i:s', $post->ID),
            'inclusive' => false,
        ),
    ),
    'post__not_in' => array($post->ID),
);
$next_query = new WP_Query($args_next);
if ( $next_query->have_posts() ) {
    $next_post = $next_query->posts[0];
    $next_link = get_permalink($next_post);
    echo '<a href="' . esc_url($next_link) . '"><span class="icon-arrow-right"></span></a>';
} else {
    echo '<div><span class="icon-arrow-right"></span></div>';
}
?>
</div>
</div>




<?php if (have_posts()) : while (have_posts()) : the_post(); ?>

<?php 
$tip_proczedury = get_field('tip_proczedury');
$dannye_po_proczedure = get_field('dannye_po_proczedure');
?> 

Тип процедуры: <?php echo $tip_proczedury; ?><br>
Данные по процедуре: <?php echo $dannye_po_proczedure; ?>

<?php endwhile; ?>
<?php endif; ?>




<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>





</div></div>

<?php get_footer(); ?>