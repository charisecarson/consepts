<?php /* Template Name: Новая запись ухода */?>
<?php acf_form_head(); ?>
<?php get_header(); ?>



<div class="container single edit_diary">

<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2026/01/m-_psy_zenlib_img_novaya-papka_zagruzheno_freepik__enhance__5341e4.jpg)"></div>

<div class="content">
<?php if ( is_user_logged_in() ) { ?>
<div class="breadcrumbs"><a class="button line" href="https://zenlib.iqblog.ru/care/"><span class="icon-arrow-left"></span> Дневник ухода</a></div>

<?php if (have_posts()) : while (have_posts()) : the_post(); ?>


<div class="planning_form">
<?php 
acf_form(array(
        'post_id'       => 'new_post',
        'new_post'      => array(
            'post_type'     => 'care',
            'post_status'   => 'publish'
        ),
        'submit_value'  => 'Сохранить',
			'return' => 'https://zenlib.iqblog.ru/care/'
    )); ?>
</div>

<?php endwhile; ?>
<?php endif; ?>


<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>

</div></div>

<?php get_template_part('inc/dairy_style'); ?>
<style>
.acf-field textarea,
.acf-field input[type=text] {
    background: #f1f7fd;
    padding: 2px 8px 6px;
}
.acf-field.acf-field-repeater.acf-field-69a616de4312d {
    margin-bottom: 44px;
}
</style>	

<?php get_footer(); ?>