<?php get_header(); ?>
<div class="container arhive">
<div class="content">

<div class="page_title">
	<div class="block"><h1>Идеи</h1></div>
	<a href="<?php echo esc_url( home_url( '/new-idea/' ) ); ?>" class="button plus" aria-label="Новая идея"></a>
</div>

<?php if ( is_user_logged_in() ) : ?>
	<div class="zn-tabs">
		<a href="<?php echo esc_url( home_url( '/lfk/' ) ); ?>">Чек-листы</a>
		<a class="is-on" href="<?php echo esc_url( home_url( '/idea/' ) ); ?>" aria-current="page">Идеи</a>
	</div>
	<div class="shop_list diary_list idea_list">
	<?php
	$query = new WP_Query( array( 'post_type' => 'idea', 'orderby' => 'date', 'order' => 'DESC', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	if ( $query->posts ) {
		foreach ( $query->posts as $id ) zl_idea_item( $id );
	} else {
		echo '<p>Идей пока нет.</p>';
	}
	?>
	</div>
<?php else : ?>
	<div class="loginform_bg"><?php get_template_part( 'inc/login_form' ); ?></div>
<?php endif; ?>

</div>
</div>
<?php get_footer(); ?>
