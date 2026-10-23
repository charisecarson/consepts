<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_body_map_merge_ready() {
	return 'ex' === get_post_type( 214 ) && 'ex' === get_post_type( 1956 ) && 'publish' === get_post_status( 214 ) && 'publish' === get_post_status( 1956 ) && 'body-map' === get_post_meta( 214, 'ex_widget', true ) && 'body-map' === get_post_meta( 1956, 'ex_widget', true );
}

add_action( 'admin_menu', function () {
	add_management_page( 'Объединение карты тела', 'Объединение карты тела', 'manage_options', 'exw-body-map-merge', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1>Объединение карты тела</h1>
			<?php if ( get_option( 'exw_body_map_merged' ) ) : ?>
				<p>Карточки объединены. Основная запись — №214; старый адрес №1956 перенаправляется на неё.</p>
			<?php elseif ( exw_body_map_merge_ready() ) : ?>
				<p>№214 получит название «Карта тела» и новый текст. Её адрес, метки и связи сохранятся. №1956 будет снята с публикации; исходные данные обеих записей сохранятся в резервных метаполях.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="exw_body_map_merge">
					<?php wp_nonce_field( 'exw_body_map_merge' ); ?>
					<?php submit_button( 'Объединить карточки' ); ?>
				</form>
			<?php else : ?>
				<p>Проверь записи №214 и №1956: обе должны быть опубликованы, у обеих должен быть выбран виджет «Карта тела».</p>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_body_map_merge', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_body_map_merge' );
	if ( get_option( 'exw_body_map_merged' ) ) {
		wp_safe_redirect( admin_url( 'tools.php?page=exw-body-map-merge' ) );
		exit;
	}
	if ( ! exw_body_map_merge_ready() ) {
		wp_die( 'Состав карточек изменился. Проверь записи перед объединением.' );
	}
	foreach ( array( 214, 1956 ) as $id ) {
		$post = get_post( $id );
		add_post_meta( $id, '_exw_body_map_backup', array(
			'post_title'   => $post->post_title,
			'post_content' => $post->post_content,
			'post_status'  => $post->post_status,
			'post_name'    => $post->post_name,
			'small_text'   => get_post_meta( $id, 'small_text', true ),
		), true );
		if ( ! get_post_meta( $id, '_exw_body_map_backup', true ) ) {
			wp_die( 'Не удалось сохранить исходные данные. Карточки не объединены.' );
		}
	}
	$old_path = wp_parse_url( get_permalink( 1956 ), PHP_URL_PATH );
	$content = '<p>Карта тела помогает заметить ощущения и уделить внимание своему состоянию. Можно выбрать отдельную область на силуэте или пройти сканирование по порядку.</p><p>Отметь ощущение и посмотри итоговую карту. Вопросы под ней — приглашение прислушаться к себе, а не объяснение причин симптомов.</p><p>После нажатия «Готово» прохождение сохраняется в личной истории, если ты вошла в аккаунт. Прошлые карты можно открыть прямо здесь. Переключатель «Показывать в сводке» добавляет практику в будущую общую историю.</p>';
	$result = wp_update_post( wp_slash( array( 'ID' => 214, 'post_title' => 'Карта тела', 'post_content' => $content ) ), true );
	if ( is_wp_error( $result ) || ! $result ) {
		wp_die( 'Не удалось обновить основную карточку.' );
	}
	update_post_meta( 214, 'small_text', 'Отметь ощущения на силуэте или пройди сканирование тела. Сохрани карту и вернись к ней в истории.' );
	$duplicate = defined( 'EMPTY_TRASH_DAYS' ) && ! EMPTY_TRASH_DAYS ? wp_update_post( array( 'ID' => 1956, 'post_status' => 'draft' ), true ) : wp_trash_post( 1956 );
	if ( is_wp_error( $duplicate ) || ! $duplicate ) {
		$backup = get_post_meta( 214, '_exw_body_map_backup', true );
		wp_update_post( wp_slash( array( 'ID' => 214, 'post_title' => $backup['post_title'], 'post_content' => $backup['post_content'] ) ) );
		update_post_meta( 214, 'small_text', $backup['small_text'] );
		wp_die( 'Не удалось снять дубликат с публикации. Основной текст восстановлен.' );
	}
	update_option( 'exw_body_map_old_path', $old_path, false );
	update_option( 'exw_body_map_merged', time(), false );
	wp_safe_redirect( admin_url( 'tools.php?page=exw-body-map-merge' ) );
	exit;
} );

add_action( 'template_redirect', function () {
	if ( ! get_option( 'exw_body_map_merged' ) || 'publish' !== get_post_status( 214 ) || 214 === get_queried_object_id() ) {
		return;
	}
	$old_path = get_option( 'exw_body_map_old_path' );
	$request  = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	if ( 1956 === get_queried_object_id() || ( $old_path && untrailingslashit( $old_path ) === untrailingslashit( $request ) ) ) {
		wp_safe_redirect( get_permalink( 214 ), 301 );
		exit;
	}
}, 0 );
