<?php /* Template Name: Редактирование страницы */
acf_form_head();
get_header(); ?>

<?php $the_ID = $_GET['utm_postid'];
$link = get_permalink( $the_ID ); ?>
	
<div class="container single edit_diary">

<?php 
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id($the_ID), 'medium' );
		if( $thumb ){
			$url = $thumb['0'];
		} else {
			$url = "https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg";
		}
	echo '<div class="thumbnail" style="background-image:url(' . $url . ')"></div>';
 ?>

<div class="content">

<?php if ( is_user_logged_in() ) { ?>

<div class="breadcrumbs">
<a href="<?php echo $link; ?>">Посмотреть страницу</a>
</div>



    <?php while ( have_posts() ) : the_post(); ?>
    <?php acf_form(array(
        'post_id'       => $the_ID,
        'post_title'    => true,
        'post_content'  => true,
        'post_type'     => 'page',
        'submit_value'  => 'Сохранить изменения',
		'return' => $link,
		
    )); ?>
    <?php endwhile; ?>




<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>






</div></div>

<?php get_footer(); ?>