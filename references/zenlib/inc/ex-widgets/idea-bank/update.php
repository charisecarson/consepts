<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_idea_bank_sources() {
	return array( 23, 21 );
}

function exw_idea_bank_ready() {
	foreach ( exw_idea_bank_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) || ( 23 === $id && 'publish' !== get_post_status( $id ) ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
	}
	return true;
}

function exw_idea_bank_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'favorite' );
}

function exw_idea_bank_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		foreach ( exw_idea_bank_fields() as $key ) {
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

function exw_idea_bank_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_idea_bank_updated' ) ) {
		return true;
	}
	if ( ! exw_idea_bank_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №23, №21.' );
	}
	if ( ! add_option( 'exw_idea_bank_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_idea_bank_backup_' . wp_generate_uuid4();
		foreach ( exw_idea_bank_sources() as $id ) {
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
			add_post_meta( $id, '_exw_idea_bank_backup', wp_slash( $backup ), true );
		}
		$about = '<p>Запиши идею и положи её в банку. Не обязательно начинать сразу: выбери, когда вернуться — через 3 или 7 дней. Сохранённые записки можно открыть прямо здесь. Они видны только владельцу аккаунта.</p><p>В заметке для себя можно обдумать идею: что даст пауза и что происходило раньше, когда ты бралась за всё сразу. Это необязательный шаг.</p><p>Когда вернёшься к записке, выбери: взять в работу, оставить ещё на неделю или отпустить. Решение можно изменить; сама записка остаётся. Срок показывается в карточке, уведомления не отправляются.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 23, 'post_title' => 'Банка идей', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить карточку №23.' );
		}
		$fields = array( 'ex_widget' => 'idea-bank', '_ex_widget' => 'field_exw_widget', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'thoughts', 'write' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'impulse', 'thoughts' ), '_ex_goals' => 'field_zl_ex_goals', 'small_text' => 'Запиши идею и положи в банку. Вернись через несколько дней, чтобы решить, что с ней делать.' );
		foreach ( array( 21 ) as $source ) {
			if ( '1' === (string) get_post_meta( $source, 'favorite', true ) ) {
				$fields['favorite'] = '1';
			}
		}
		foreach ( $fields as $key => $value ) {
			update_post_meta( 23, $key, wp_slash( $value ) );
			if ( get_post_meta( 23, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №23: ' . $key );
			}
		}
		foreach ( array( 21 ) as $id ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
			if ( is_wp_error( $result ) || ! $result || 'draft' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось изменить статус №' . $id . '.' );
			}
		}
		update_option( 'exw_idea_bank_updated', time(), false );
		if ( ! get_option( 'exw_idea_bank_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_idea_bank_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_idea_bank_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Банка идей', 'Банка идей', 'manage_options', 'exw-idea-bank-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Банка идей</h1>
			<?php if ( get_option( 'exw_idea_bank_updated' ) ) : ?>
				<p>Обновление выполнено: №23 — банка идей; №21 — черновик.</p>
			<?php else : ?>
				<p>№23 станет интерактивной «Банкой идей» с сохранением ID и адреса. №21 останется в черновиках. Редиректы не создаются.</p>
				<p>Перед изменениями сохраняются тексты, поля, метки и адреса обеих записей.</p>
				<?php if ( exw_idea_bank_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_idea_bank_update">
						<?php wp_nonce_field( 'exw_idea_bank_update' ); ?>
						<?php submit_button( 'Обновить карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы и доступ к двум исходным записям.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_idea_bank_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_idea_bank_update' );
	$result = exw_idea_bank_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-idea-bank-update' ) );
	exit;
} );


