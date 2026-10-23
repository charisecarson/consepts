<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_leaves_sources() {
	return array( 1962, 1697, 1699, 1705 );
}

function exw_leaves_ready() {
	foreach ( exw_leaves_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ( 1962 !== $id && ! current_user_can( 'delete_post', $id ) ) ) {
			return false;
		}
		if ( 1962 === $id ) {
			if ( 'publish' !== get_post_status( $id ) || 'leaves' !== get_post_meta( $id, 'ex_widget', true ) ) {
				return false;
			}
		} elseif ( ! in_array( get_post_status( $id ), array( 'publish', 'draft', 'trash' ), true ) || get_post_meta( $id, 'ex_widget', true ) ) {
			return false;
		}
	}
	return true;
}

function exw_leaves_fields() {
	return array( 'small_text', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', '_wp_trash_meta_status', '_wp_trash_meta_time' );
}

function exw_leaves_restore( $backups ) {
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
		foreach ( exw_leaves_fields() as $key ) {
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

function exw_leaves_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_leaves_updated' ) ) {
		return true;
	}
	if ( ! exw_leaves_ready() ) {
		return new WP_Error( 'sources', 'Проверь типы, статусы, виджеты и доступ к №1962, №1697, №1699 и №1705.' );
	}
	if ( ! add_option( 'exw_leaves_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		if ( ! exw_leaves_ready() ) {
			throw new RuntimeException( 'Исходные записи изменились.' );
		}
		$attempt = '_exw_leaves_backup_' . wp_generate_uuid4();
		foreach ( exw_leaves_sources() as $id ) {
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
			if ( ! metadata_exists( 'post', $id, '_exw_leaves_backup' ) && ! add_post_meta( $id, '_exw_leaves_backup', wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить исходный резерв №' . $id . '.' );
			}
		}
		$about = '<p>Появилась мысль, образ или желание — положи их на лист и посмотри, как он плывёт по реке. Можно писать словами или добавлять листья без слов. Не нужно спорить с мыслью, торопить течение или добиваться пустой головы. Если внимание ушло за мыслью, мягко вернись к реке. Если она вернётся, можно положить её на новый лист.</p><p>Длительность свободная: закончи, когда будет достаточно. Пауза и скрытая вкладка не входят во время практики; после возвращения нажми «Продолжить». В конце можно отметить, что изменилось, и добавить заметку.</p><p>Личная история сохраняет время, количество листьев и необязательную оценку. Тексты мыслей сохраняются только при включённом до начала переключателе. Без него слова исчезают вместе с листьями. В одном прохождении — до 200 листьев, мысль — до 200 символов; полный сохранённый текст можно прочитать в истории.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 1962, 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result || get_post( 1962 )->post_content !== $about ) {
			throw new RuntimeException( 'Не удалось обновить №1962.' );
		}
		$fields = array( 'small_text' => 'Положи мысль на лист и посмотри, как он плывёт по реке. Можно добавлять листья без слов.', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'thoughts', 'observe' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'thoughts', 'calm', 'ground' ), '_ex_goals' => 'field_zl_ex_goals' );
		foreach ( $fields as $key => $value ) {
			update_post_meta( 1962, $key, wp_slash( $value ) );
			if ( get_post_meta( 1962, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №1962: ' . $key );
			}
		}
		foreach ( array( 1697, 1699, 1705 ) as $id ) {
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
		update_option( 'exw_leaves_updated', time(), false );
		if ( ! get_option( 'exw_leaves_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_leaves_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные данные восстановлены.' : ' Восстановление неполное; резервы и блокировка сохранены.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_leaves_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Листья на реке', 'Листья на реке', 'manage_options', 'exw-leaves-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Листья на реке</h1>
			<?php if ( get_option( 'exw_leaves_updated' ) ) : ?>
				<p>№1962 обновлена. №1697, №1699 и №1705 — в корзине. №1694 не менялась.</p>
			<?php else : ?>
				<p>Обновить пояснения №1962 без изменения её названия, ID и адреса. Переместить №1697 «Я замечаю…», №1699 «Заезженные пластинки» и №1705 «Семантическое насыщение» в корзину без объединения и переноса текстов. №1694 не меняется. Редиректов нет.</p>
				<p>Перед изменениями сохраняются исходные тексты, поля, метки и адреса.</p>
				<?php if ( exw_leaves_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_leaves_update">
						<?php wp_nonce_field( 'exw_leaves_update' ); ?>
						<?php submit_button( 'Обновить листья и убрать три карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы, виджеты и права исходных записей.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_leaves_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_leaves_update' );
	$result = exw_leaves_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-leaves-update' ) );
	exit;
} );
