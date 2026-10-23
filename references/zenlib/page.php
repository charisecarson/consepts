<?php get_header(); ?>

<div class="container single">
<?php 
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id($post->ID), 'medium' );
		if( $thumb ){
			$url = $thumb['0'];
		} else {
			$url = "https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg";
		}
	echo '<div class="thumbnail" style="background-image:url(' . $url . ')"></div>';
 ?>


 
<div class="content">
<div class="page_title"><h1><?php the_title(); ?></h1><a class="edit" href="<?php echo home_url(); ?>/edit_page/?utm_postid=<?php echo $post->ID; ?>"><span class="icon-Edit_2"></span></a></div>

<?php if (have_posts()) : while (have_posts()) : the_post(); ?>

<?php $text = get_field('text'); ?>
<?php echo $text; ?>

<?php the_content(); ?>
<?php endwhile; ?>
<?php endif; ?>
</div>
</div>
<?php get_footer(); ?>