<?php acf_form_head(); ?>
<?php get_header(); ?>
<div class="container single transparent">

<?php 
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id($post->ID), 'medium' );
		if( $thumb ){
			$url = $thumb['0'];
		} else {
			$url = "https://zenlib.iqblog.ru/wp-content/uploads/2025/05/freepik__expand__58976.jpg";
		}
	echo '<div class="thumbnail" style="background-image:url(' . $url . ')">';
	if ( is_user_logged_in() ) { echo '<a href="' . get_edit_post_link($post->ID) . '" class="edit_link"><span class="icon-Edit_2"></span></a>'; }
	echo '</div>';
 ?>

<div class="content">

<?php if ( is_user_logged_in() ) { ?>


<div class="breadcrumbs">
<a href="https://zenlib.iqblog.ru/product/">Дневник</a>
<span class="icon-arrow-left"></span>
<a href="<?php echo home_url(); ?>/edit_product/?utm_postid=<?php echo $post->ID; ?>"> Редактировать</a>
</div>

<?php $tema = get_field('tema'); ?>

<div class="page_title date_title"><div class="date"><?php the_title(); ?></div><?php if ($tema) { echo '<h1>' . $tema . '</h1>';} ?></div>

<?php if (have_posts()) : while (have_posts()) : the_post(); ?>

<?php 
$dialog = get_field('dialog');
if( $dialog ) {
    echo '<div class="dialog_block">';
    foreach( $dialog as $dia ) {
        $me = $dia['me'];
        $me_wise = $dia['me_wise'];
        echo '<div class="item">';
            if ($me) { echo '<div class="autor me">Я-сейчас:</div><div class="text">' . $me . '</div>';}
            if ($me_wise) { echo '<div class="autor me_wise">Я-родитель:</div><div class="text">' . $me_wise . '</div>';}
        echo '</div>';
    }
    echo '</div>';
}
?>




<?php endwhile; ?>
<?php endif; ?>



<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>





</div></div>

<?php get_footer(); ?>