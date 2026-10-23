<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_sensory_sources() {
	return array( 36, 2006, 289, 1119, 574 );
}

function exw_sensory_ready() {
	foreach ( exw_sensory_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) || ( in_array( $id, array( 36, 289 ), true ) && 'publish' !== get_post_status( $id ) ) || ! current_user_can( 'edit_post', $id ) || ( in_array( $id, array( 1119, 574 ), true ) && ! current_user_can( 'delete_post', $id ) ) ) {
			return false;
		}
	}
	return true;
}

function exw_sensory_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'favorite', '_wp_trash_meta_status', '_wp_trash_meta_time' );
}

function exw_sensory_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		foreach ( exw_sensory_fields() as $key ) {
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

function exw_sensory_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_sensory_updated' ) ) {
		return true;
	}
	if ( ! exw_sensory_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №36, 2006, 289, 1119 и 574.' );
	}
	if ( ! add_option( 'exw_sensory_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_sensory_backup_' . wp_generate_uuid4();
		foreach ( exw_sensory_sources() as $id ) {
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
			add_post_meta( $id, '_exw_sensory_backup', wp_slash( $backup ), true );
		}
		$ground = '<p>Два способа вернуться в настоящий момент. В режиме 5–4–3–2–1 замечай пять предметов, четыре касания, три звука, два запаха и один вкус. Каждую находку отмечай кнопкой или касанием круга; если не находится, переходи дальше.</p><p>«Вернуться в тело» — шесть шагов: стопы, ладони, опора, место, предметы вокруг и спокойный выдох. Переходы автоматические: 20, 20, 25, 20, 25 и 20 секунд. Можно поставить на паузу, пропустить шаг или завершить раньше.</p><p>В конце отметь, стало ли легче, и сохрани результат в личной истории после входа в аккаунт.</p>';
		$cocoon = '<p>Убавь лишние раздражители: приглуши свет, выключи звук уведомлений, устройся удобно. Выбери белый, розовый или коричневый шум либо дождь и длительность 10, 20 или 30 минут.</p><p>Нажми «Включить». Громкость можно изменить, звук — поставить на паузу. В последнюю минуту он плавно затихает. При скрытии страницы звук останавливается; для продолжения нажми кнопку после возвращения.</p><p>В конце можно отметить, стало ли легче, и сохранить время и выбранный звук в личной истории.</p>';
		foreach ( array( 36 => array( 'Заземление', 'grounding', $ground, array( 'senses', 'emotions' ), array( 'ground', 'calm' ), '5–4–3–2–1 и возвращение в тело: два способа почувствовать настоящий момент.' ), 289 => array( 'Тихий кокон', 'cocoon', $cocoon, array( 'senses', 'body' ), array( 'calm', 'body', 'sleep' ), 'Убавь лишнее, выбери ровный шум и отдохни под мягкое движение звуковых волн.' ) ) as $id => $card ) {
			$result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $card[0], 'post_content' => $card[2] ) ), true );
			if ( is_wp_error( $result ) || ! $result ) {
				throw new RuntimeException( 'Не удалось обновить карточку №' . $id . '.' );
			}
			$fields = array( 'ex_widget' => $card[1], '_ex_widget' => 'field_exw_widget', 'ex_about' => $card[2], '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => $card[3], '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => $card[4], '_ex_goals' => 'field_zl_ex_goals', 'small_text' => $card[5] );
			if ( 36 === $id && '1' === (string) get_post_meta( 2006, 'favorite', true ) ) {
				$fields['favorite'] = '1';
			}
			foreach ( $fields as $key => $value ) {
				update_post_meta( $id, $key, wp_slash( $value ) );
				if ( get_post_meta( $id, $key, true ) !== $value ) {
					throw new RuntimeException( 'Не удалось сохранить поле №' . $id . ': ' . $key );
				}
			}
		}
		foreach ( array( 2006 => 'draft', 1119 => 'trash', 574 => 'trash' ) as $id => $status ) {
			if ( 'trash' === $status ) {
				foreach ( array( '_wp_trash_meta_status' => $backups[ $id ]['post']['post_status'], '_wp_trash_meta_time' => time() ) as $key => $value ) {
					update_post_meta( $id, $key, $value );
					if ( (string) get_post_meta( $id, $key, true ) !== (string) $value ) {
						throw new RuntimeException( 'Не удалось сохранить данные корзины №' . $id . '.' );
					}
				}
			}
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => $status ), true );
			if ( is_wp_error( $result ) || ! $result || $status !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось изменить статус №' . $id . '.' );
			}
		}
		update_option( 'exw_sensory_updated', time(), false );
		if ( ! get_option( 'exw_sensory_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_sensory_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_sensory_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Заземление и кокон', 'Заземление и кокон', 'manage_options', 'exw-sensory-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Заземление и тихий кокон</h1>
			<?php if ( get_option( 'exw_sensory_updated' ) ) : ?>
				<p>Обновление выполнено: №36 — два режима заземления, №289 — тихий кокон. №2006 — черновик; №1119 и №574 — в корзине.</p>
			<?php else : ?>
				<p>Обновятся №36 и №289 с сохранением ID и адресов. №2006 перейдёт в черновики; №1119 и №574 — в корзину без переноса текстов. №44, №209 и №211 остаются для следующей группы. Редиректы не создаются.</p>
				<p>Перед изменениями сохраняются тексты, поля, метки и адреса всех пяти записей.</p>
				<?php if ( exw_sensory_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_sensory_update">
						<?php wp_nonce_field( 'exw_sensory_update' ); ?>
						<?php submit_button( 'Обновить карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы и доступ к пяти исходным записям.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_sensory_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_sensory_update' );
	$result = exw_sensory_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-sensory-update' ) );
	exit;
} );
