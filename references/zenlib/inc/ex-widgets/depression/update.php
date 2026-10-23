<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_depression_create() {
	$existing = get_page_by_path( 'test-na-depressiyu', OBJECT, 'ex' );
	if ( $existing ) {
		return 'depression' === get_post_meta( $existing->ID, 'ex_widget', true ) ? $existing->ID : new WP_Error( 'exists', 'Адрес test-na-depressiyu уже занят другой записью.' );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type' => 'ex',
		'post_status' => 'publish',
		'post_author' => get_current_user_id(),
		'post_title' => 'Тест на депрессию',
		'post_name' => 'test-na-depressiyu',
		'post_content' => '',
		'meta_input' => array(
			'ex_widget' => 'depression', '_ex_widget' => 'field_exw_widget',
			'ex_kind' => 'test', '_ex_kind' => 'field_zl_ex_kind',
			'ex_goals' => array( 'understand', 'support' ), '_ex_goals' => 'field_zl_ex_goals',
			'ex_shelves' => array( 'observe', 'support' ), '_ex_shelves' => 'field_zl_ex_shelves',
			'ex_illustration' => 'checkup', '_ex_illustration' => 'field_zl_ex_illustration',
			'small_text' => 'Девять вопросов о последних двух неделях. Результат и твой короткий план поддержки.', '_small_text' => 'field_681a555d6e119',
		),
	) ), true );
	if ( is_wp_error( $id ) || ! $id ) {
		return is_wp_error( $id ) ? $id : new WP_Error( 'save', 'Не удалось создать карточку.' );
	}
	foreach ( array( 'ex_widget' => 'depression', 'ex_kind' => 'test', 'ex_goals' => array( 'understand', 'support' ), 'ex_shelves' => array( 'observe', 'support' ), 'ex_illustration' => 'checkup' ) as $key => $value ) {
		if ( get_post_meta( $id, $key, true ) !== $value ) {
			wp_delete_post( $id, true );
			return new WP_Error( 'meta', 'Не удалось сохранить настройки. Создание отменено.' );
		}
	}
	return $id;
}

add_action( 'admin_menu', function () {
	add_management_page( 'Тест на депрессию', 'Тест на депрессию', 'manage_options', 'exw-depression-create', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$post = get_page_by_path( 'test-na-depressiyu', OBJECT, 'ex' );
		?>
		<div class="wrap"><h1>Тест на депрессию</h1>
		<?php if ( $post && 'depression' === get_post_meta( $post->ID, 'ex_widget', true ) ) : ?>
			<p>Карточка уже создана. <a href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>">Открыть тест</a></p>
		<?php else : ?>
			<p>Создаст новую карточку теста PHQ-9. Выбранные действия можно сохранить отдельным планом на главной. Существующие карточки не меняются.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="exw_depression_create"><?php wp_nonce_field( 'exw_depression_create' ); submit_button( 'Создать тест' ); ?></form>
		<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_depression_create', function () {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_posts' ) || ! current_user_can( 'publish_posts' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_depression_create' );
	$key = 'exw_depression_create_lock';
	if ( ! add_option( $key, time(), '', false ) ) {
		wp_die( 'Создание уже выполняется. Попробуй позже.' );
	}
	try {
		$id = exw_depression_create();
	} finally {
		delete_option( $key );
	}
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-depression-create' ) );
	exit;
} );
