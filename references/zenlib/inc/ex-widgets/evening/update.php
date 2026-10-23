<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_evening_sources() {
	return array( 34, 1820, 1822, 2001, 1038, 1043, 1040, 1360, 693, 2072 );
}

function exw_evening_ready() {
	$slugs = array( 34 => 'progressivnaya-myshechnaya-relaksacziya', 1820 => 'tyazhest-i-teplo', 1822 => 'kognitivnoe-peretasovyvanie-metod-shekspira', 2001 => 'razgruzka-pered-snom', 1038 => 'koshka-korova-mardzhariasana', 1043 => 'poza-rebenka-balasana', 1040 => 'shavasana-poza-trupa', 1360 => 'upravlyaemaya-meditacziya' );
	$widgets = array( 34 => 'pmr', 1820 => '', 1822 => '', 2001 => 'bedtime-unload', 1038 => '', 1043 => '', 1040 => '', 1360 => '', 693 => 'breath', 2072 => 'thought-sort' );
	foreach ( exw_evening_sources() as $id ) {
		$post = get_post( $id );
		$remove = in_array( $id, array( 1038, 1043, 1040, 1360 ), true );
		if ( ! $post || 'ex' !== $post->post_type || ( isset( $slugs[ $id ] ) && $slugs[ $id ] !== $post->post_name ) || ! current_user_can( 'edit_post', $id ) || ( $remove && ! current_user_can( 'delete_post', $id ) ) || ( $remove ? ! in_array( $post->post_status, array( 'publish', 'draft', 'trash' ), true ) : 'publish' !== $post->post_status ) || $widgets[ $id ] !== get_post_meta( $id, 'ex_widget', true ) ) {
			return false;
		}
	}
	return true;
}

function exw_evening_fields() {
	return array( 'ex_widget', '_ex_widget', 'ex_illustration', '_ex_illustration', 'small_text', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', '_wp_trash_meta_status', '_wp_trash_meta_time' );
}

function exw_evening_restore( $backups ) {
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
		foreach ( exw_evening_fields() as $key ) {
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

function exw_evening_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_evening_updated' ) ) {
		return true;
	}
	if ( ! exw_evening_ready() ) {
		return new WP_Error( 'sources', 'Проверь типы, статусы, виджеты и доступ к №34, №1820, №1822, №2001, №1038, №1043, №1040, №1360, №693 и №2072.' );
	}
	if ( ! add_option( 'exw_evening_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		if ( ! exw_evening_ready() ) {
			throw new RuntimeException( 'Исходные записи изменились.' );
		}
		$attempt = '_exw_evening_backup_' . wp_generate_uuid4();
		foreach ( exw_evening_sources() as $id ) {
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
			if ( ! metadata_exists( 'post', $id, '_exw_evening_backup' ) && ! add_post_meta( $id, '_exw_evening_backup', wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить исходный резерв №' . $id . '.' );
			}
		}
		$practices = array( 34 => 'pmr', 1820 => 'heavy', 1822 => 'shuffle', 2001 => 'evening' );
		foreach ( $practices as $id => $widget ) {
			$config = exw_evening_data( $widget );
			$about = '<p>' . esc_html( $config['desc'] ) . '</p><ol>';
			foreach ( $config['how'] as $instruction ) {
				$about .= '<li>' . esc_html( $instruction ) . '</li>';
			}
			$about .= '</ol><p>Пауза, скрытая страница и просмотр истории не входят в активное время. После возвращения продолжение вручную. Завершение сохраняет прохождение и необязательную заметку в личной истории.</p>';
			$result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $config['title'], 'post_content' => $about ) ), true );
			if ( is_wp_error( $result ) || ! $result || get_post( $id )->post_title !== $config['title'] || get_post( $id )->post_content !== $about ) {
				throw new RuntimeException( 'Не удалось обновить №' . $id . '.' );
			}
			$shelves = array_values( array_unique( array_merge( zl_ex_post_shelves( $id ), array( 'sleep' ) ) ) );
			$fields = array( 'ex_widget' => $widget, '_ex_widget' => 'field_exw_widget', 'ex_illustration' => in_array( $widget, array( 'shuffle', 'evening' ), true ) ? 'moon' : 'relax', '_ex_illustration' => 'field_zl_ex_illustration', 'small_text' => $config['desc'], 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => $shelves, '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => in_array( $widget, array( 'shuffle', 'evening' ), true ) ? array( 'sleep', 'thoughts', 'calm' ) : array( 'body', 'sleep', 'calm' ), '_ex_goals' => 'field_zl_ex_goals' );
			foreach ( $fields as $key => $value ) {
				update_post_meta( $id, $key, wp_slash( $value ) );
				if ( get_post_meta( $id, $key, true ) !== $value ) {
					throw new RuntimeException( 'Не удалось сохранить поле №' . $id . ': ' . $key );
				}
			}
		}
		foreach ( array( 693, 2072 ) as $id ) {
			$shelves = array_values( array_unique( array_merge( zl_ex_post_shelves( $id ), array( 'sleep' ) ) ) );
			update_post_meta( $id, 'ex_shelves', wp_slash( $shelves ) );
			update_post_meta( $id, '_ex_shelves', 'field_zl_ex_shelves' );
			if ( get_post_meta( $id, 'ex_shelves', true ) !== $shelves || 'field_zl_ex_shelves' !== get_post_meta( $id, '_ex_shelves', true ) ) {
				throw new RuntimeException( 'Не удалось добавить №' . $id . ' на полку.' );
			}
		}
		foreach ( array( 1038, 1043, 1040, 1360 ) as $id ) {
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
		update_option( 'exw_evening_updated', time(), false );
		if ( ! get_option( 'exw_evening_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_evening_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные данные восстановлены.' : ' Восстановление неполное; резервы и блокировка сохранены.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_evening_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Практики перед сном', 'Практики перед сном', 'manage_options', 'exw-evening-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Практики перед сном</h1>
			<?php if ( get_option( 'exw_evening_updated' ) ) : ?>
				<p>Четыре практики обновлены, полка «Перед сном» заполнена, четыре текстовые карточки в корзине.</p>
			<?php else : ?>
				<p>№34 — «Напрячь и отпустить», №1820 — «Тяжесть и тепло», №1822 — «Перетасовка перед сном», №2001 — «Ритуал завершения дня». ID, адреса и избранное сохраняются.</p>
				<p>Добавить четыре практики, дыхание №693 и «Выгрузить мысли» №2072 на полку «Перед сном». Другие полки сохраняются. №1038, №1043, №1040 и №1360 — в корзину без переноса текстов и редиректов. №2032 не меняется.</p>
				<p>Перед изменениями сохраняются исходные тексты, поля, метки и адреса; ошибка откатывает попытку.</p>
				<?php if ( exw_evening_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_evening_update">
						<?php wp_nonce_field( 'exw_evening_update' ); ?>
						<?php submit_button( 'Обновить практики и полку' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы, адреса, виджеты и права исходных записей. Обновление не запущено.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_evening_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_evening_update' );
	$result = exw_evening_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-evening-update' ) );
	exit;
} );
