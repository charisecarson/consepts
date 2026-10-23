<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_anchors_sources() {
	return array( 211, 209, 44 );
}

function exw_anchors_ready() {
	foreach ( exw_anchors_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) || ( 211 === $id && 'publish' !== get_post_status( $id ) ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
	}
	return true;
}

function exw_anchors_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'favorite' );
}

function exw_anchors_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		foreach ( exw_anchors_fields() as $key ) {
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

function exw_anchors_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_anchors_updated' ) ) {
		return true;
	}
	if ( ! exw_anchors_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №211, №209 и №44.' );
	}
	if ( ! add_option( 'exw_anchors_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_anchors_backup_' . wp_generate_uuid4();
		foreach ( exw_anchors_sources() as $id ) {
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
			add_post_meta( $id, '_exw_anchors_backup', wp_slash( $backup ), true );
		}
		$about = '<p>Возьми небольшой предмет без острых краёв: камешек, кольцо, брелок или ткань. Можно выбрать прохладную бутылку или тёплую чашку, которые комфортно держать. Прохладное умывание — необязательная подготовка: после него возьми предмет в руку и начинай.</p><p>Одна последовательность из семи шагов: вес, температура, место контакта, изменение ощущений, форма, текстура, мягкое сжатие и отпускание. Первые шесть шагов длятся по 20 секунд, последний — 15. Таймер задаёт время наблюдения, а не обязательную длительность контакта с теплом или холодом. Дыши свободно. При неприятных ощущениях прекрати контакт; избегай обжигающего тепла и льда прямо на коже.</p><p>Можно поставить практику на паузу, пропустить шаг или закончить раньше. При скрытии страницы таймер останавливается; после возвращения нажми «Продолжить». В конце отметь, стало ли легче, и сохрани результат в личной истории.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 211, 'post_title' => 'Сенсорные якоря', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить карточку №211.' );
		}
		$fields = array( 'ex_widget' => 'anchors', '_ex_widget' => 'field_exw_widget', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'senses', 'body' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'ground', 'calm', 'body' ), '_ex_goals' => 'field_zl_ex_goals', 'small_text' => 'Исследуй предмет в руке: вес, температуру, форму и текстуру. Семь коротких шагов с таймером.' );
		foreach ( array( 209, 44 ) as $source ) {
			if ( '1' === (string) get_post_meta( $source, 'favorite', true ) ) {
				$fields['favorite'] = '1';
			}
		}
		foreach ( $fields as $key => $value ) {
			update_post_meta( 211, $key, wp_slash( $value ) );
			if ( get_post_meta( 211, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №211: ' . $key );
			}
		}
		foreach ( array( 209, 44 ) as $id ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
			if ( is_wp_error( $result ) || ! $result || 'draft' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось изменить статус №' . $id . '.' );
			}
		}
		update_option( 'exw_anchors_updated', time(), false );
		if ( ! get_option( 'exw_anchors_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_anchors_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_anchors_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Сенсорные якоря', 'Сенсорные якоря', 'manage_options', 'exw-anchors-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Сенсорные якоря</h1>
			<?php if ( get_option( 'exw_anchors_updated' ) ) : ?>
				<p>Обновление выполнено: №211 — сенсорные якоря; №209 и №44 — черновики.</p>
			<?php else : ?>
				<p>№211 станет единой карточкой «Сенсорные якоря» с сохранением ID и адреса. №209 и №44 перейдут в черновики. Редиректы не создаются.</p>
				<p>Перед изменениями сохраняются тексты, поля, метки и адреса всех трёх записей.</p>
				<?php if ( exw_anchors_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_anchors_update">
						<?php wp_nonce_field( 'exw_anchors_update' ); ?>
						<?php submit_button( 'Обновить карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы и доступ к трём исходным записям.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_anchors_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_anchors_update' );
	$result = exw_anchors_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-anchors-update' ) );
	exit;
} );

