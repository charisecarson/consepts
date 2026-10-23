<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_aquarium_ready() {
	$post = get_post( 1968 );
	return $post && 'ex' === $post->post_type && 'publish' === $post->post_status && 'banka-s-blestkami' === $post->post_name && 'glitter-jar' === get_post_meta( 1968, 'ex_widget', true ) && current_user_can( 'edit_post', 1968 );
}

function exw_aquarium_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_aquarium_updated' ) ) {
		return true;
	}
	if ( ! exw_aquarium_ready() ) {
		return new WP_Error( 'source', 'Проверь тип, статус, адрес, виджет и права записи №1968.' );
	}
	if ( ! add_option( 'exw_aquarium_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные.' );
	}
	$backup = null;
	$restored = true;
	$keys = array( 'small_text', 'ex_about', '_ex_about' );
	try {
		if ( ! exw_aquarium_ready() ) {
			throw new RuntimeException( 'Исходная запись изменилась.' );
		}
		$post = get_post( 1968 );
		$backup = array(
			'post' => array( 'post_title' => $post->post_title, 'post_content' => $post->post_content ),
			'meta' => array(),
			'url' => get_permalink( 1968 ),
		);
		foreach ( $keys as $key ) {
			$backup['meta'][ $key ] = get_post_meta( 1968, $key, false );
		}
		if ( ! add_post_meta( 1968, '_exw_aquarium_backup_' . wp_generate_uuid4(), wp_slash( $backup ), true ) || ( ! metadata_exists( 'post', 1968, '_exw_aquarium_backup' ) && ! add_post_meta( 1968, '_exw_aquarium_backup', wp_slash( $backup ), true ) ) ) {
			$backup = null;
			throw new RuntimeException( 'Не удалось сохранить резервные данные.' );
		}
		$about = '<p>Поводи пальцем по аквариуму или встряхни телефон. Кружочки закружатся, затем замедлятся и осядут. Можно наблюдать столько, сколько хочется, и встряхивать снова.</p><p>Если телефон запросит доступ к движению, нажми «Разрешить встряхивание». Кнопка «Встряхнуть» работает и без датчика. Шум и дождь включаются по желанию.</p><p>«Завершить» сохраняет время наблюдения, число встряхиваний и необязательную заметку в личной истории. Скрытая вкладка и просмотр прошлых результатов не входят во время.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 1968, 'post_title' => 'Аквариум', 'post_content' => $about ) ), true );
		$post = get_post( 1968 );
		if ( is_wp_error( $result ) || ! $result || ! $post || 'Аквариум' !== $post->post_title || $about !== $post->post_content || $backup['url'] !== get_permalink( 1968 ) ) {
			throw new RuntimeException( 'Не удалось обновить карточку с сохранением адреса.' );
		}
		foreach ( array( 'small_text' => 'Встряхни аквариум и наблюдай, как кружочки замедляются и оседают.', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about' ) as $key => $value ) {
			update_post_meta( 1968, $key, wp_slash( $value ) );
			if ( get_post_meta( 1968, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле: ' . $key );
			}
		}
		update_option( 'exw_aquarium_updated', time(), false );
		if ( ! get_option( 'exw_aquarium_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		if ( $backup ) {
			$result = wp_update_post( wp_slash( array_merge( array( 'ID' => 1968 ), $backup['post'] ) ), true );
			$restored = ! is_wp_error( $result ) && (bool) $result;
			$post = get_post( 1968 );
			foreach ( $backup['post'] as $key => $value ) {
				$restored = $post && $post->$key === $value && $restored;
			}
			foreach ( $keys as $key ) {
				delete_post_meta( 1968, $key );
				foreach ( $backup['meta'][ $key ] as $value ) {
					add_post_meta( 1968, $key, wp_slash( $value ) );
				}
				$restored = get_post_meta( 1968, $key, false ) === $backup['meta'][ $key ] && $restored;
			}
		}
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные данные сохранены или восстановлены.' : ' Восстановление неполное; резерв и блокировка сохранены.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_aquarium_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	if ( get_option( 'exw_aquarium_updated' ) ) {
		return;
	}
	add_management_page( 'Аквариум', 'Аквариум', 'manage_options', 'exw-aquarium-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Аквариум</h1>
			<p>Обновить название и описание №1968, сохранив ID, адрес, метки и избранное. Исходные данные сохраняются перед изменениями.</p>
			<?php if ( exw_aquarium_ready() ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="exw_aquarium_update">
					<?php wp_nonce_field( 'exw_aquarium_update' ); ?>
					<?php submit_button( 'Обновить карточку' ); ?>
				</form>
			<?php else : ?><p>Проверь исходную запись №1968 и права доступа.</p><?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_aquarium_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_aquarium_update' );
	$result = exw_aquarium_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=ex' ) );
	exit;
} );
