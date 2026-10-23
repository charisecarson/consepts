<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_impulse_pause_sources() {
	return array( 2015, 1256 );
}

function exw_impulse_pause_ready() {
	foreach ( exw_impulse_pause_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) || ( 2015 === $id && 'publish' !== get_post_status( $id ) ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
	}
	return true;
}

function exw_impulse_pause_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'favorite' );
}

function exw_impulse_pause_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		foreach ( exw_impulse_pause_fields() as $key ) {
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

function exw_impulse_pause_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_impulse_pause_updated' ) ) {
		return true;
	}
	if ( ! exw_impulse_pause_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №2015, №1256.' );
	}
	if ( ! add_option( 'exw_impulse_pause_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_impulse_pause_backup_' . wp_generate_uuid4();
		foreach ( exw_impulse_pause_sources() as $id ) {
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
			add_post_meta( $id, '_exw_impulse_pause_backup', wp_slash( $backup ), true );
		}
		$about = '<p>Сделай короткую паузу: пять секунд остановки, затем три необязательных вопроса — о чувстве, ощущениях в теле и том, что хочется сделать. Выбери силу импульса от 0 до 10 и время наблюдения: 5, 10 или 15 минут.</p><p>Анимированная волна отражает последнюю выбранную оценку. Раз в две минуты можно снова отметить силу импульса или пропустить вопрос. Во время оценки, паузы и при скрытой странице время наблюдения не засчитывается. После возвращения продолжи вручную; закончить можно в любой момент.</p><p>В конце оцени импульс ещё раз. График показывает только твои оценки. При желании запиши, что выбираешь сделать теперь, и сохрани результат в личной истории. Импульс не обязан ослабнуть за время таймера; пауза оставляет место для твоего решения.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 2015, 'post_title' => 'Пауза перед импульсом', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить карточку №2015.' );
		}
		$fields = array( 'ex_widget' => 'impulse-pause', '_ex_widget' => 'field_exw_widget', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'emotions', 'observe' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'impulse', 'emotions', 'calm' ), '_ex_goals' => 'field_zl_ex_goals', 'small_text' => 'Стоп-кадр, наблюдение за волной импульса и оценки до/после. Дай себе время перед действием.' );
		foreach ( array( 1256 ) as $source ) {
			if ( '1' === (string) get_post_meta( $source, 'favorite', true ) ) {
				$fields['favorite'] = '1';
			}
		}
		foreach ( $fields as $key => $value ) {
			update_post_meta( 2015, $key, wp_slash( $value ) );
			if ( get_post_meta( 2015, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №2015: ' . $key );
			}
		}
		foreach ( array( 1256 ) as $id ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
			if ( is_wp_error( $result ) || ! $result || 'draft' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось изменить статус №' . $id . '.' );
			}
		}
		update_option( 'exw_impulse_pause_updated', time(), false );
		if ( ! get_option( 'exw_impulse_pause_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_impulse_pause_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_impulse_pause_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Пауза перед импульсом', 'Пауза перед импульсом', 'manage_options', 'exw-impulse-pause-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Пауза перед импульсом</h1>
			<?php if ( get_option( 'exw_impulse_pause_updated' ) ) : ?>
				<p>Обновление выполнено: №2015 — пауза перед импульсом; №1256 — черновик.</p>
			<?php else : ?>
				<p>№2015 станет единой карточкой «Пауза перед импульсом» с сохранением ID и адреса. №1256 перейдёт в черновики. Редиректы не создаются.</p>
				<p>Перед изменениями сохраняются тексты, поля, метки и адреса обеих записей.</p>
				<?php if ( exw_impulse_pause_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_impulse_pause_update">
						<?php wp_nonce_field( 'exw_impulse_pause_update' ); ?>
						<?php submit_button( 'Обновить карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы и доступ к двум исходным записям.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_impulse_pause_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_impulse_pause_update' );
	$result = exw_impulse_pause_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-impulse-pause-update' ) );
	exit;
} );



