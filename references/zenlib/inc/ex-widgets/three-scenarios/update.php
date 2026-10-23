<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_three_scenarios_sources() {
	return array( 688 );
}

function exw_three_scenarios_ready() {
	$post = get_post( 688 );
	return $post && 'ex' === $post->post_type && 'publish' === $post->post_status && '3-varianta-razvitiya-sobytij' === $post->post_name && current_user_can( 'edit_post', 688 );
}

function exw_three_scenarios_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'ex_illustration', '_ex_illustration' );
}

function exw_three_scenarios_restore( $backups ) {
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
		foreach ( exw_three_scenarios_fields() as $key ) {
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

function exw_three_scenarios_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_three_scenarios_steps_v2' ) ) {
		return true;
	}
	if ( ! exw_three_scenarios_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №688.' );
	}
	if ( ! add_option( 'exw_three_scenarios_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$previous_update = get_option( 'exw_three_scenarios_updated' );
	$previously_updated = (bool) $previous_update;
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_three_scenarios_backup_' . wp_generate_uuid4();
		foreach ( exw_three_scenarios_sources() as $id ) {
			$post = get_post( $id );
			$backup = array(
				'post' => array( 'post_title' => $post->post_title, 'post_content' => $post->post_content, 'post_excerpt' => $post->post_excerpt, 'post_name' => $post->post_name, 'post_status' => $post->post_status ),
				'meta' => get_post_meta( $id ),
				'terms' => wp_get_object_terms( $id, get_object_taxonomies( 'ex' ), array( 'fields' => 'all' ) ),
				'url' => get_permalink( $id ),
			);
			if ( is_wp_error( $backup['terms'] ) || ! add_post_meta( $id, $attempt, wp_slash( $backup ), true ) || serialize( get_post_meta( $id, $attempt, true ) ) !== serialize( $backup ) ) {
				throw new RuntimeException( 'Не удалось сохранить резервные данные №' . $id . '.' );
			}
			$backups[ $id ] = $backup;
			if ( ! get_post_meta( $id, '_exw_three_scenarios_backup', true ) && ! add_post_meta( $id, '_exw_three_scenarios_backup', wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить исходную резервную копию.' );
			}
		}
		$about = '<p>Рассмотри три возможных исхода тревожной ситуации: тот, которого боишься, благоприятный и наиболее вероятный. Опирайся на известные факты и прошлый опыт.</p><p>Вероятность каждого из трёх исходов — твоя субъективная оценка, а не прогноз. Её можно не указывать; сумма оценок не обязана равняться 100%.</p><p>Перед наиболее вероятным сценарием запиши, что можешь сделать сейчас и что тебе поможет, если будет всё плохо. Эти ответы необязательны. Сохранённый итог доступен в личной истории этой карточки.</p>';
		$content = $about;
		if ( $previously_updated ) {
			$old = array( 'Оценка вероятности до и после разбора — твой субъективный взгляд, а не прогноз. Её можно не указывать; снижение оценки не является обязательным результатом.', 'В конце запиши, что можешь сделать сейчас и что поможет справиться, если случится то, чего боишься.' );
			$new = array( 'Вероятность каждого из трёх исходов — твоя субъективная оценка, а не прогноз. Её можно не указывать; сумма оценок не обязана равняться 100%.', 'Перед наиболее вероятным сценарием запиши, что можешь сделать сейчас и что тебе поможет, если будет всё плохо.' );
			$content = str_replace( $old, $new, $backups[688]['post']['post_content'] );
			$about = str_replace( $old, $new, (string) get_post_meta( 688, 'ex_about', true ) );
		}
		$result = wp_update_post( wp_slash( array( 'ID' => 688, 'post_title' => $previously_updated ? $backups[688]['post']['post_title'] : 'Три сценария', 'post_content' => $content ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить карточку №688.' );
		}
		$fields = array( 'ex_widget' => 'three-scenarios', '_ex_widget' => 'field_exw_widget', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'thoughts', 'write' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'thoughts', 'calm' ), '_ex_goals' => 'field_zl_ex_goals', 'ex_illustration' => 'scenarios', '_ex_illustration' => 'field_zl_ex_illustration', 'small_text' => 'Рассмотри три возможных исхода тревожной ситуации и выбери, что можешь сделать.' );
		if ( $previously_updated ) {
			$fields = array( 'ex_about' => $about );
		}
		foreach ( $fields as $key => $value ) {
			update_post_meta( 688, $key, wp_slash( $value ) );
			if ( get_post_meta( 688, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №688: ' . $key );
			}
		}
		$post = get_post( 688 );
		if ( ( $previously_updated ? $backups[688]['post']['post_title'] : 'Три сценария' ) !== $post->post_title || $content !== $post->post_content || 'publish' !== $post->post_status || get_permalink( 688 ) !== $backups[688]['url'] ) {
			throw new RuntimeException( 'Проверка обновления карточки не пройдена.' );
		}
		update_option( 'exw_three_scenarios_updated', time(), false );
		if ( ! get_option( 'exw_three_scenarios_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		update_option( 'exw_three_scenarios_steps_v2', time(), false );
		if ( ! get_option( 'exw_three_scenarios_steps_v2' ) ) {
			throw new RuntimeException( 'Не удалось записать версию обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		delete_option( 'exw_three_scenarios_steps_v2' );
		if ( $previous_update ) {
			update_option( 'exw_three_scenarios_updated', $previous_update, false );
		} else {
			delete_option( 'exw_three_scenarios_updated' );
		}
		$restored = exw_three_scenarios_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_three_scenarios_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Три сценария', 'Три сценария', 'manage_options', 'exw-three-scenarios-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Три сценария</h1>
			<?php if ( get_option( 'exw_three_scenarios_steps_v2' ) ) : ?>
				<p>Карточка №688 обновлена. Исходный текст и поля сохранены в резервных данных. Повторное обновление не требуется.</p>
			<?php else : ?>
				<p>Обнови №688: пять шагов, оценки вероятности и приватная история. ID, адрес, метки и избранное сохраняются. Для уже обновлённой карточки меняются только прежние пояснения в тексте; настройки и история сохраняются. Исходный текст и поля будут сохранены в резервной копии.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="exw_three_scenarios_update"><?php wp_nonce_field( 'exw_three_scenarios_update' ); ?><?php submit_button( 'Обновить карточку' ); ?></form>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_three_scenarios_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_three_scenarios_update' );
	$result = exw_three_scenarios_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-three-scenarios-update' ) );
	exit;
} );
