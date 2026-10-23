<?php /* Template Name: Редактирование чек-листа */
acf_form_head();
get_header(); ?>

<?php $the_ID = $_GET['utm_postid'];?>
	
<div class="container single edit_diary">

<?php 
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id($the_ID), 'medium' );
		if( $thumb ){
			$url = $thumb['0'];
		} else {
			$url = "https://zenlib.iqblog.ru/wp-content/uploads/2026/01/m-_psy_zenlib_img_novaya-papka_zagruzheno_freepik__enhance__5341e4.jpg";
		}
	echo '<div class="thumbnail" style="background-image:url(' . $url . ')"></div>';
 ?>

<div class="content">

<?php if ( is_user_logged_in() ) { ?>

<div class="breadcrumbs" style="justify-content: space-between;">
<div class="page_title">
	<div class="group">
	<h1><?php echo esc_html( get_the_title( $zl_pid ) ); ?></h1>
	<?php echo zl_title_toggle_button(); ?>
	</div>
	
	<?php echo zl_zametka_toggle_button(); ?>
	</div>

<div style="display: flex; flex-direction: row; align-items: center; margin-bottom: 14px; gap: 10px;"><span class="icon-arrow-left"></span> <a href="<?php echo esc_url( home_url( '/lfk/' ) ); ?>">Чек-листы</a></div>
</div>


<div class="planning_form">
    <?php while ( have_posts() ) : the_post(); ?>
    <?php acf_form(array(
        'post_id'       => $the_ID,
        'post_title'    => true,
        'post_content'  => false,
        'post_type'     => 'lfk',
        'submit_value'  => 'Сохранить изменения',
		'return' => '',
		
    )); ?>
    <?php endwhile; ?>
</div>



<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>


<script>
jQuery(document).ready(function($) {
    // Обновляет классы для строки и чекбокса
    function updateRowStatus(checkbox) {
        var $row = $(checkbox).closest('tr.acf-row');
        if (!$row.length) return;

        var $zadacha = $row.find('[data-name="zadacha"]');
        if (!$zadacha.length) return;

        if ($(checkbox).is(':checked')) {
            $zadacha.addClass('checked');
            $(checkbox).addClass('checked'); // добавляем класс к чекбоксу
        } else {
            $zadacha.removeClass('checked');
            $(checkbox).removeClass('checked');
        }
    }

    // Обрабатываем изменение чекбокса только внутри класса "status"
    $('.status').on('change', 'input[type="checkbox"]', function() {
        updateRowStatus(this);
    });

    // Инициализация при загрузке (если нужно, чтобы статус устанавливался при загрузке)
    $('.status input[type="checkbox"]').each(function() {
        updateRowStatus(this);
    });
});
</script>





<?php get_template_part('inc/lfk'); ?>






</div></div>

<?php get_footer(); ?>