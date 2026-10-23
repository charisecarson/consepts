<?php get_header(); ?>	

<div class="container arhive">

<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg)"></div>

<div class="content">
<div class="page_title"><h1>Диалоги Я-Родитель</h1><a href="https://zenlib.iqblog.ru/new-product/" class="button plus"></a></div>

<?php if ( is_user_logged_in() ) { ?>
<div class="shop_list product_list">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>

<?php $tema = get_field('tema'); ?>

<a href="<?php echo get_permalink() ?>" class="item">
<div class="title"><?php the_title(); ?></div>
<div class="right"><?php if ($tema) { echo $tema;} ?></div>
</a>



<?php endwhile; ?>



</div>
<?php solopine_pagination(); ?>
<?php endif; ?>
<?php } else { ?>
<div class="loginform_bg"><?php get_template_part('inc/login_form'); ?></div>
<?php }?>
</div></div>



<?php get_footer(); ?>
