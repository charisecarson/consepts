<?php /* Template Name: Продуктивность */?>
<?php acf_form_head(); ?>
<?php get_header(); ?>



<div class="container single transparent product">

<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg)"></div>

<div class="content">
<?php if ( is_user_logged_in() ) { ?>

<div class="breadcrumbs"><a class="button line" href="https://zenlib.iqblog.ru/product/"><span class="icon-arrow-left"></span> Все диалоги</a></div>

<div class="dialog_intro">
    <div class="dialog_intro_icon">🌿</div>
    <div class="dialog_intro_text">
        <div class="dialog_intro_title">Диалог с собой</div>
        <p>Опишите, что вы чувствуете прямо сейчас — от лица себя нынешнего. Затем ответьте себе от лица мудрого, заботливого родителя, который принимает и поддерживает.</p>
    </div>
</div>

<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
<div class="dialog_form">
<?php acf_form(array(
        'post_id'       => 'new_post', 
        'new_post'      => array(
            'post_type'     => 'product',
            'post_status'   => 'publish'
        ),
        'submit_value'  => 'Сохранить'
    )); ?>
</div>
<?php endwhile; ?>
<?php endif; ?>

<?php get_template_part('inc/product_style'); ?>

<script>
jQuery(document).ready(function($) {

    function chatify($scope) {
        $scope.find('[data-name="me"] textarea').attr('placeholder', 'Что ты чувствуешь сейчас? О чём думаешь?');
        $scope.find('[data-name="me_wise"] textarea').attr('placeholder', 'Что сказал бы тебе мудрый, любящий родитель?');
        $scope.find('[data-name="tema"] input[type="text"]').attr('placeholder', 'О чём сегодняшний разговор?');
    }

    // проставляем плейсхолдеры для уже отрисованных полей
    chatify($('.dialog_form'));

    // и для новых реплик, добавленных кнопкой "Добавить"
    if (window.acf) {
        acf.addAction('append', function ($el) {
            chatify($el);
        });
    }

});
</script>

<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>
</div></div>



	

<?php get_footer(); ?>
