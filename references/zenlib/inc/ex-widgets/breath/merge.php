<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_breath_merge_ready() {
	foreach ( exw_breath_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
	}
	return true;
}

add_action( 'admin_menu', function () {
	add_management_page( 'Объединение дыхания', 'Объединение дыхания', 'manage_options', 'exw-breath-merge', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1>Объединение дыхания</h1>
			<?php if ( get_option( 'exw_breath_merged' ) ) : ?>
				<p>Объединение выполнено. Основная запись — №693. Семь исходных карточек сохранены в черновиках; перенаправлений нет.</p>
			<?php else : ?>
				<p>№693 получит название «Дыхание», единый плеер и восемь техник. ID и адрес сохранятся. №32, 287, 696, 702, 1036, 1690, 1909 перейдут в черновики. До изменений сохранятся исходные тексты, поля и метки. Редиректы не создаются.</p>
				<p>Текущие ритмы будут взяты из полей записей. Для двойного вдоха используется согласованный ритм 2–1–7 с отдельным дополнительным вдохом.</p>
				<?php if ( exw_breath_merge_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_breath_merge">
						<?php wp_nonce_field( 'exw_breath_merge' ); ?>
						<?php submit_button( 'Объединить восемь карточек' ); ?>
					</form>
				<?php else : ?>
					<p>Проверь состав: все восемь записей должны быть опубликованными упражнениями и доступны для редактирования.</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

function exw_breath_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			$ok = false;
		}
		if ( 693 === (int) $id ) {
			foreach ( array( 'small_text', 'ex_widget', '_ex_widget', 'ex_breath_default', '_ex_breath_default', 'ex_breath_patterns', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'favorite' ) as $key ) {
				delete_post_meta( $id, $key );
				foreach ( $backup['meta'][ $key ] ?? array() as $value ) {
					add_post_meta( $id, $key, wp_slash( maybe_unserialize( $value ) ) );
				}
			}
		}
	}
	return $ok;
}

add_action( 'admin_post_exw_breath_merge', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_breath_merge' );
	if ( get_option( 'exw_breath_merged' ) ) {
		wp_safe_redirect( admin_url( 'tools.php?page=exw-breath-merge' ) );
		exit;
	}
	if ( ! exw_breath_merge_ready() ) {
		wp_die( 'Состав записей изменился. Проверь восемь карточек перед объединением.' );
	}
	if ( ! add_option( 'exw_breath_merge_lock', time(), '', false ) ) {
		wp_die( 'Объединение уже запущено. Дождись окончания.' );
	}
	$backups = array();
	$error = '';
	try {
		$patterns = array();
		$favorite = false;
		foreach ( exw_breath_sources() as $key => $id ) {
			$post = get_post( $id );
			$backup = array(
				'post' => array( 'post_title' => $post->post_title, 'post_content' => $post->post_content, 'post_excerpt' => $post->post_excerpt, 'post_name' => $post->post_name, 'post_status' => $post->post_status ),
				'meta' => get_post_meta( $id ),
				'terms' => wp_get_object_terms( $id, get_object_taxonomies( 'ex' ), array( 'fields' => 'all' ) ),
				'url' => get_permalink( $id ),
			);
			if ( is_wp_error( $backup['terms'] ) ) {
				throw new RuntimeException( 'Не удалось прочитать метки исходной карточки №' . $id . '.' );
			}
			$backups[ $id ] = $backup;
			$attempt_key = '_exw_breath_backup_' . wp_generate_uuid4();
			if ( ! add_post_meta( $id, $attempt_key, wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить исходные данные. Объединение не выполнено.' );
			}
			add_post_meta( $id, '_exw_breath_backup', wp_slash( $backup ), true );
			$favorite = $favorite || '1' === (string) get_post_meta( $id, 'favorite', true );
			$k = function_exists( 'get_field' ) ? get_field( 'kod_dyhaniya', $id ) : array();
			if ( is_array( $k ) && 'sigh' !== $key ) {
				$patterns[ $key ] = array( 'timing' => array_map( function ( $field ) use ( $k ) { return isset( $k[ $field ] ) ? (float) $k[ $field ] : 0; }, array( 'vdoh', 'zaderzhka', 'vydoh', 'zaderzhka_2' ) ), 'cycles' => isset( $k['povtori'] ) ? (int) $k['povtori'] : 0 );
			}
		}
		$content = '<p>Выбери технику в настройках: длинный выдох («Окно переносимости»), квадрат, 4–7–8, диафрагмальное дыхание, Нади Шодхана, Бхрамари, дыхание в тягу или двойной вдох. В каждой есть пояснение и подсказки для текущей фазы.</p><p>Дыши в комфортном объёме, без усилия. Если ритм неудобен, останови плеер и вернись к обычному дыханию.</p><p>Звук, вибрация и визуализация выбираются отдельно. Завершённая практика сохраняется в личной истории после входа в аккаунт. Паузы не входят в время дыхания. Можно закончить раньше и сохранить фактическую длительность.</p>';
		$changes = array( 'small_text' => 'Восемь техник, четыре визуализации, звуки и личная история дыхания.', 'ex_widget' => 'breath', '_ex_widget' => 'field_exw_widget', 'ex_breath_default' => 'box', '_ex_breath_default' => 'field_exw_breath_default', 'ex_breath_patterns' => $patterns, 'ex_about' => $content, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'breath' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'calm', 'body', 'focus' ), '_ex_goals' => 'field_zl_ex_goals', 'favorite' => $favorite ? '1' : '0' );
		$result = wp_update_post( wp_slash( array( 'ID' => 693, 'post_title' => 'Дыхание', 'post_content' => $content ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить основную карточку.' );
		}
		foreach ( $changes as $key => $value ) {
			update_post_meta( 693, $key, wp_slash( $value ) );
			if ( get_post_meta( 693, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле основной карточки: ' . $key );
			}
		}
		foreach ( exw_breath_sources() as $id ) {
			if ( 693 !== $id ) {
				$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
				if ( is_wp_error( $result ) || ! $result ) {
					throw new RuntimeException( 'Не удалось снять с публикации запись №' . $id . '.' );
				}
			}
		}
		update_option( 'exw_breath_merged', time(), false );
		if ( ! get_option( 'exw_breath_merged' ) ) {
			throw new RuntimeException( 'Не удалось записать результат объединения.' );
		}
	} catch ( Throwable $e ) {
		$restored = exw_breath_restore( $backups );
		$error = $e->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Часть записей не удалось восстановить. Резервные данные сохранены в метаполях _exw_breath_backup.' );
	} finally {
		delete_option( 'exw_breath_merge_lock' );
	}
	if ( $error ) {
		wp_die( esc_html( $error ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-breath-merge' ) );
	exit;
} );
