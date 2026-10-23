<?php get_header(); ?>
<div class="container arhive">
<div class="content">

<div class="page_title">
	<div class="block"><h1>Чек-листы</h1></div>
	<?php if ( is_user_logged_in() ) echo zl_idea_button(); ?>
	<a href="<?php echo esc_url( home_url( '/new-lfk/' ) ); ?>" class="button plus" aria-label="Новый чек-лист"></a>
</div>

<?php if ( is_user_logged_in() ) : ?>
	<div class="zn-tabs">
		<a class="is-on" href="<?php echo esc_url( home_url( '/lfk/' ) ); ?>" aria-current="page">Чек-листы</a>
		<a href="<?php echo esc_url( home_url( '/idea/' ) ); ?>">Идеи</a>
	</div>
	<?php
	$query = new WP_Query( array( 'post_type' => 'lfk', 'orderby' => 'menu_order title', 'order' => 'ASC', 'posts_per_page' => -1 ) );
	if ( $query->have_posts() ) :
		$cfg = array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'zl_lfk_order' ) );
	?>
	<div class="shop_list diary_list lfk_list" data-lfk-sort data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
	<?php while ( $query->have_posts() ) : $query->the_post(); ?>
		<div class="item zn-c--<?php echo esc_attr( zl_lfk_color( get_the_ID() ) ); ?>" data-id="<?php the_ID(); ?>">
			<a href="<?php the_permalink(); ?>" class="title"><?php the_title(); ?></a>
			<button type="button" class="zn-grip" data-act="grip" aria-label="Переместить «<?php the_title_attribute(); ?>»: перетащите или используйте стрелки вверх/вниз"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg></button>
		</div>
	<?php endwhile;
	wp_reset_postdata();
	?>
	</div>
	<?php else : ?>
		<div class="shop_list diary_list lfk_list"><p>Записи не найдены.</p></div>
	<?php endif; ?>
<?php else : ?>
	<div class="loginform_bg"><?php get_template_part( 'inc/login_form' ); ?></div>
<?php endif; ?>

</div>
</div>
<?php get_footer(); ?>
