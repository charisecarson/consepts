<?php get_header(); ?>	

<div class="container arhive">

<div class="content">

<div class="page_title">
    <div class="block">
	 <h1>Косметический дневник</h1>
	</div>
  <a href="https://zenlib.iqblog.ru/new-care/" class="button plus"></a>
</div>

<?php if ( is_user_logged_in() ) { ?>

<?php if (have_posts()) : ?>
<div class="care_list">
<div class="care_filter">
    <div class="item">Микронидлинг</div>
    <div class="item">Фонофорез</div>
    <div class="item">Ретинол</div>
</div>

<?php display_care_calendar_with_posts(); ?>
</div>
<?php endif; ?>

<?php } else { ?>
    <div class="loginform_bg"><?php get_template_part('inc/login_form'); ?></div>
<?php } ?>

</div></div>


<?php get_template_part('inc/care_style'); ?>
<?php get_footer(); ?>