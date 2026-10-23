<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_support_sources() {
	return array( 2009, 2011, 2019 );
}

function exw_support_ready() {
	$expected = array( 2009 => array( 'kompas-viny', 'guilt-compass' ), 2011 => array( 'golos-podderzhki', 'self-compassion' ), 2019 => array( 'tri-momenta', 'three-moments' ) );
	foreach ( $expected as $id => $values ) {
		$post = get_post( $id );
		if ( ! $post || 'ex' !== $post->post_type || $values[0] !== $post->post_name || $values[1] !== get_post_meta( $id, 'ex_widget', true ) || ! current_user_can( 'edit_post', $id ) || ( 2019 === $id && ! current_user_can( 'delete_post', $id ) ) ) {
			return false;
		}
		if ( 2019 === $id ? ! in_array( $post->post_status, array( 'publish', 'draft', 'trash' ), true ) : 'publish' !== $post->post_status ) {
			return false;
		}
	}
	return true;
}

function exw_support_fields() {
	return array( 'ex_illustration', '_ex_illustration', 'small_text', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', '_wp_trash_meta_status', '_wp_trash_meta_time' );
}

function exw_support_restore( $backups ) {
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
		foreach ( exw_support_fields() as $key ) {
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

function exw_support_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_support_updated' ) ) {
		return true;
	}
	if ( ! exw_support_ready() ) {
		return new WP_Error( 'sources', 'Проверь типы, статусы, виджеты и доступ к №2009, №2011 и №2019.' );
	}
	if ( ! add_option( 'exw_support_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		if ( ! exw_support_ready() ) {
			throw new RuntimeException( 'Исходные записи изменились.' );
		}
		$attempt = '_exw_support_backup_' . wp_generate_uuid4();
		foreach ( exw_support_sources() as $id ) {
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
			if ( ! metadata_exists( 'post', $id, '_exw_support_backup' ) && ! add_post_meta( $id, '_exw_support_backup', wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить исходный резерв №' . $id . '.' );
			}
		}
		$cards = array(
			2009 => array( 'about' => '<p>Вспомни ситуацию, из-за которой виновато или стыдно. Ответь на четыре коротких вопроса — честно и без оценки. Компас покажет, какая это вина и что с ней можно сделать.</p><p>В конце можно записать один шаг, вернуть ответственность на своё место или отметить опыт на будущее. Ответы сохраняются в личной истории.</p>', 'description' => 'Несколько вопросов помогут понять, что это за вина: подсказка что-то исправить или груз, который можно отпустить.', 'illustration' => 'compass', 'shelves' => array( 'thoughts', 'support' ), 'goals' => array( 'thoughts', 'support' ) ),
			2011 => array( 'about' => '<p>Запиши, что говорит внутренний критик, — его словами, как есть. Представь, что так о себе говорит близкий человек, и ответь ему. Прочитай свой ответ медленно — теперь себе.</p><p>Прохождение сохраняется в личной истории. Кнопка «Сохранить фразу» также добавит твой ответ в слова поддержки в начале карточки.</p>', 'description' => 'Ответить внутреннему критику так, как ответили бы близкому другу. С собой мы часто строже, чем с кем-либо ещё.', 'illustration' => 'heart', 'shelves' => array( 'support', 'emotions' ), 'goals' => array( 'support', 'emotions' ) ),
		);
		foreach ( $cards as $id => $card ) {
			$about = $card['about'];
			$result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $about ) ), true );
			if ( is_wp_error( $result ) || ! $result || get_post( $id )->post_content !== $about ) {
				throw new RuntimeException( 'Не удалось обновить №' . $id . '.' );
			}
			$fields = array( 'small_text' => $card['description'], 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_illustration' => $card['illustration'], '_ex_illustration' => 'field_zl_ex_illustration', 'ex_shelves' => $card['shelves'], '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => $card['goals'], '_ex_goals' => 'field_zl_ex_goals' );
			foreach ( $fields as $key => $value ) {
				update_post_meta( $id, $key, wp_slash( $value ) );
				if ( get_post_meta( $id, $key, true ) !== $value ) {
					throw new RuntimeException( 'Не удалось сохранить поле №' . $id . ': ' . $key );
				}
			}
		}
		foreach ( array( 2019 ) as $id ) {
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
		update_option( 'exw_support_updated', time(), false );
		if ( ! get_option( 'exw_support_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_support_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные данные восстановлены.' : ' Восстановление неполное; резервы и блокировка сохранены.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_support_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Поддержка себя', 'Поддержка себя', 'manage_options', 'exw-support-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Поддержка себя</h1>
			<?php if ( get_option( 'exw_support_updated' ) ) : ?>
				<p>№2009 и №2011 обновлены по Вдоху. №2019 — в корзине.</p>
			<?php else : ?>
				<p>Обновить №2009 «Компас вины» и №2011 «Голос поддержки» по Вдоху, сохранив названия, ID и адреса. Переместить №2019 «Три момента» в корзину без переноса текстов или создания новой карточки. Редиректов нет.</p>
				<p>Перед изменениями сохраняются исходные тексты, поля, метки и адреса.</p>
				<?php if ( exw_support_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_support_update">
						<?php wp_nonce_field( 'exw_support_update' ); ?>
						<?php submit_button( 'Обновить две практики и удалить «Три момента»' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы, виджеты и права исходных записей.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_support_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_support_update' );
	$result = exw_support_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-support-update' ) );
	exit;
} );
