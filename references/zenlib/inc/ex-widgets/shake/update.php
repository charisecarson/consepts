<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_shake_sources() {
	return array( 2004, 25, 455, 566 );
}

function exw_shake_ready() {
	$slugs = array( 2004 => 'razryad-dlya-tela', 25 => 'fizicheskaya-aktivnost-pri-gipomanii', 455 => 'fizicheskaya-aktivnost-pri-depressii', 566 => '10-minut-lyuboj-fizry' );
	foreach ( exw_shake_sources() as $id ) {
		$post = get_post( $id );
		if ( ! $post || 'ex' !== $post->post_type || $slugs[ $id ] !== $post->post_name || ! current_user_can( 'edit_post', $id ) || ( 2004 !== $id && ! current_user_can( 'delete_post', $id ) ) ) {
			return false;
		}
		if ( 2004 === $id ) {
			if ( 'publish' !== $post->post_status || 'energy-release' !== get_post_meta( $id, 'ex_widget', true ) ) {
				return false;
			}
		} elseif ( ! in_array( $post->post_status, array( 'publish', 'draft', 'trash' ), true ) || get_post_meta( $id, 'ex_widget', true ) ) {
			return false;
		}
	}
	return true;
}

function exw_shake_fields() {
	return array( 'ex_widget', '_ex_widget', 'ex_illustration', '_ex_illustration', 'small_text', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', '_wp_trash_meta_status', '_wp_trash_meta_time' );
}

function exw_shake_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		$post = get_post( $id );
		foreach ( $backup['post'] as $key => $value ) {
			if ( ! $post || $post->$key !== $value ) {
				$ok = false;
			}
		}
		foreach ( exw_shake_fields() as $key ) {
			delete_post_meta( $id, $key );
			foreach ( $backup['meta'][ $key ] ?? array() as $value ) {
				add_post_meta( $id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
			if ( (array) get_post_meta( $id, $key, false ) !== array_map( 'maybe_unserialize', $backup['meta'][ $key ] ?? array() ) ) {
				$ok = false;
			}
		}
	}
	return $ok;
}

function exw_shake_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_shake_updated' ) ) {
		return true;
	}
	if ( ! exw_shake_ready() ) {
		return new WP_Error( 'sources', 'Проверь типы, статусы, виджеты и доступ к №2004, №25, №455 и №566.' );
	}
	if ( ! add_option( 'exw_shake_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		if ( ! exw_shake_ready() ) {
			throw new RuntimeException( 'Исходные записи изменились.' );
		}
		$attempt = '_exw_shake_backup_' . wp_generate_uuid4();
		foreach ( exw_shake_sources() as $id ) {
			$post = get_post( $id );
			$backup = array(
				'post' => array( 'post_title' => $post->post_title, 'post_content' => $post->post_content, 'post_excerpt' => $post->post_excerpt, 'post_name' => $post->post_name, 'post_status' => $post->post_status ),
				'meta' => get_post_meta( $id ),
				'terms' => wp_get_object_terms( $id, get_object_taxonomies( 'ex' ), array( 'fields' => 'all' ) ),
				'url' => get_permalink( $id ),
			);
			if ( is_wp_error( $backup['terms'] ) || ! add_post_meta( $id, $attempt, wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить резервные данные №' . $id . '.' );
			}
			$backups[ $id ] = $backup;
			if ( ! metadata_exists( 'post', $id, '_exw_shake_backup' ) && ! add_post_meta( $id, '_exw_shake_backup', wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить исходный резерв №' . $id . '.' );
			}
		}
		$about = '<p>Короткая последовательность движений по мотивам практики «Встряхнуться» во Вдохе. Встань и следуй подсказкам: кисти, плечи, потягивание, покачивания, дыхание и наблюдение за ощущениями. Двигайся в удобной амплитуде, без рывков. Можно пропустить шаг или остановиться, когда нужно.</p><p>11 шагов занимают 2 минуты 24 секунды. Круг меняется вместе с шагами; звук и вибрация включаются по желанию. Предыдущий и следующий шаг доступны вручную. После скрытия страницы практика остаётся на паузе до нажатия «Продолжить».</p><p>«Завершить» сохраняет фактическое время, последний шаг, отметку прохождения последовательности и необязательную заметку в личной истории. Паузы, скрытая страница и просмотр прошлых результатов не входят во время. Касания экрана не считаются движениями тела.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 2004, 'post_title' => 'Встряхнуться', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result || get_post( 2004 )->post_title !== 'Встряхнуться' || get_post( 2004 )->post_content !== $about ) {
			throw new RuntimeException( 'Не удалось обновить №2004.' );
		}
		$fields = array( 'ex_widget' => 'shake', '_ex_widget' => 'field_exw_widget', 'ex_illustration' => 'shake', '_ex_illustration' => 'field_zl_ex_illustration', 'small_text' => 'Короткая разминка по шагам: кисти, плечи, потягивание и спокойное завершение.', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'body' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'body', 'ground', 'start' ), '_ex_goals' => 'field_zl_ex_goals' );
		foreach ( $fields as $key => $value ) {
			update_post_meta( 2004, $key, wp_slash( $value ) );
			if ( get_post_meta( 2004, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №2004: ' . $key );
			}
		}
		foreach ( array( 25, 455, 566 ) as $id ) {
			if ( 'trash' === get_post_status( $id ) ) {
				continue;
			}
			$old_status = get_post_status( $id );
			update_post_meta( $id, '_wp_trash_meta_status', $old_status );
			update_post_meta( $id, '_wp_trash_meta_time', time() );
			if ( get_post_meta( $id, '_wp_trash_meta_status', true ) !== $old_status || ! get_post_meta( $id, '_wp_trash_meta_time', true ) ) {
				throw new RuntimeException( 'Не удалось сохранить прежний статус №' . $id . '.' );
			}
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'trash' ), true );
			if ( is_wp_error( $result ) || ! $result || 'trash' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось переместить №' . $id . ' в корзину.' );
			}
		}
		update_option( 'exw_shake_updated', time(), false );
		if ( ! get_option( 'exw_shake_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_shake_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные данные восстановлены.' : ' Восстановление неполное; резервы и блокировка сохранены.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_shake_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Встряхнуться', 'Встряхнуться', 'manage_options', 'exw-shake-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Встряхнуться</h1>
			<?php if ( get_option( 'exw_shake_updated' ) ) : ?>
				<p>№2004 заменена практикой «Встряхнуться». №25, №455 и №566 — в корзине.</p>
			<?php else : ?>
				<p>Заменить №2004 «Разряд для тела» практикой «Встряхнуться» из Вдоха, сохранив ID и адрес. Переместить №25 «Физическая активность при гипомании», №455 «Физическая активность при депрессии» и №566 «10 минут любой физры» в корзину без объединения и переноса текстов. Редиректов нет.</p>
				<p>Перед изменениями сохраняются исходные тексты, поля, метки и адреса.</p>
				<?php if ( exw_shake_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_shake_update">
						<?php wp_nonce_field( 'exw_shake_update' ); ?>
						<?php submit_button( 'Создать «Встряхнуться» и убрать три карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы, виджеты и права исходных записей.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_shake_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_shake_update' );
	$result = exw_shake_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-shake-update' ) );
	exit;
} );

