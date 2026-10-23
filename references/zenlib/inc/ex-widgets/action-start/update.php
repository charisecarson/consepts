<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_action_start_sources() {
	return array( 56, 494, 495, 501, 503, 1647, 1109, 1972 );
}

function exw_action_start_ready() {
	foreach ( exw_action_start_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ( 56 !== $id && ! current_user_can( 'delete_post', $id ) ) ) {
			return false;
		}
		if ( ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) ) {
			return false;
		}
		if ( 56 === $id && 'publish' !== get_post_status( $id ) ) {
			return false;
		}
		$expected = 56 === $id ? 'tiny-step' : ( 1972 === $id ? 'focus-plant' : '' );
		if ( $expected !== (string) get_post_meta( $id, 'ex_widget', true ) ) {
			return false;
		}
	}
	return true;
}

function exw_action_start_fields() {
	return array( 'ex_widget', '_ex_widget', 'small_text', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', '_wp_trash_meta_status', '_wp_trash_meta_time' );
}

function exw_action_start_restore( $backups ) {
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
		foreach ( exw_action_start_fields() as $key ) {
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

function exw_action_start_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_action_start_updated' ) ) {
		return true;
	}
	if ( ! exw_action_start_ready() ) {
		return new WP_Error( 'sources', 'Проверь типы, статусы, виджеты и права восьми исходных карточек.' );
	}
	if ( ! add_option( 'exw_action_start_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		if ( ! exw_action_start_ready() ) {
			throw new RuntimeException( 'Исходные записи изменились.' );
		}
		$attempt = '_exw_action_start_backup_' . wp_generate_uuid4();
		foreach ( exw_action_start_sources() as $id ) {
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
			if ( ! metadata_exists( 'post', $id, '_exw_action_start_backup' ) && ! add_post_meta( $id, '_exw_action_start_backup', wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить исходный резерв №' . $id . '.' );
			}
		}
		$about = '<p>Два способа перейти к действию. В режиме «Начать дело» запиши одно дело, по желанию отметь его смысл и выбери маленький шаг, десять минут работы или отсчёт 5–4–3–2–1. Маленький шаг задаёшь сама: например, открыть файл и написать заголовок. Можно делать его две минуты или без таймера. Для выбора дела можно взять важную задачу, которую откладываешь; начать с небольшой части.</p><p>Можно подготовить рабочее место, убрать одно отвлечение и проговорить: «Сейчас только этот шаг», «Можно сделать немного». Не нужно хотеть всё дело целиком: достаточно выбрать посильное действие.</p><p>В режиме «Фокус-сессия» выбери задачу и 2, 5, 10, 15, 25 или 45 минут. По мере работы растение растёт и расцветает; после сохранения можно сделать перерыв пять минут. Пауза, скрытая вкладка и просмотр истории не входят в активное время; после возвращения нажми «Продолжить».</p><p>В конце отметь результат и, если хочется, добавь заметку. «Завершить» сохраняет личное прохождение: режим, дело, смысл, способ старта, шаг, активное время и результат. История доступна в этой карточке.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 56, 'post_title' => 'Начать дело', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result || get_post( 56 )->post_content !== $about || 'Начать дело' !== get_post( 56 )->post_title ) {
			throw new RuntimeException( 'Не удалось обновить №56.' );
		}
		$fields = array( 'ex_widget' => 'action-start', '_ex_widget' => 'field_exw_widget', 'small_text' => 'Начни с маленького шага или работай с таймером и растущим растением.', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'steps' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'start', 'focus', 'support' ), '_ex_goals' => 'field_zl_ex_goals' );
		foreach ( $fields as $key => $value ) {
			update_post_meta( 56, $key, wp_slash( $value ) );
			if ( get_post_meta( 56, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №56: ' . $key );
			}
		}
		foreach ( array( 494, 495, 501, 503, 1647, 1109, 1972 ) as $id ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
			if ( is_wp_error( $result ) || ! $result || 'draft' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось сохранить №' . $id . ' в черновиках.' );
			}
		}
		update_option( 'exw_action_start_updated', time(), false );
		if ( ! get_option( 'exw_action_start_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_action_start_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные данные восстановлены.' : ' Восстановление неполное; резервы и блокировка сохранены.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_action_start_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Начать дело', 'Начать дело', 'manage_options', 'exw-action-start-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Начать дело</h1>
			<?php if ( get_option( 'exw_action_start_updated' ) ) : ?>
				<p>№56 обновлена: начало дела и фокус-сессия. Семь исходных карточек сохранены в черновиках.</p>
			<?php else : ?>
				<p>Обновить №56: два режима — начало дела и фокус-сессия с растением. ID и адрес сохраняются. №494/495/501/503/1647/1109/1972 сохранить в черновиках с резервными данными. №394/399/496/497/2014 не меняются. Редиректов нет.</p>
				<p>Перед изменениями сохраняются исходные тексты, поля, метки и адреса.</p>
				<?php if ( exw_action_start_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_action_start_update">
						<?php wp_nonce_field( 'exw_action_start_update' ); ?>
						<?php submit_button( 'Обновить карточку и объединить' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы, виджеты и права исходных записей.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_action_start_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_action_start_update' );
	$result = exw_action_start_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-action-start-update' ) );
	exit;
} );

