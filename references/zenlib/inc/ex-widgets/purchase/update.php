<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_purchase_sources() {
	return array( 18, 477, 543, 523, 1150 );
}

function exw_purchase_ready() {
	foreach ( exw_purchase_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) || ( 18 === $id && 'publish' !== get_post_status( $id ) ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
	}
	return true;
}

function exw_purchase_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'ex_illustration', '_ex_illustration', 'favorite' );
}

function exw_purchase_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		foreach ( exw_purchase_fields() as $key ) {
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

function exw_purchase_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_purchase_updated' ) ) {
		return true;
	}
	if ( ! exw_purchase_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №18, №477, №543, №523, №1150.' );
	}
	if ( ! add_option( 'exw_purchase_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_purchase_backup_' . wp_generate_uuid4();
		foreach ( exw_purchase_sources() as $id ) {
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
			add_post_meta( $id, '_exw_purchase_backup', wp_slash( $backup ), true );
		}
		$about = '<p>Запиши, что хочется купить, и при желании укажи цену и валюту. Можно нарисовать предмет пальцем или мышью: цвет, размер кисти, отмена линии и очистка. Рисунок необязателен и сохраняется вместе с ответами в личной записи.</p><p>Ответь на четыре вопроса: будет ли покупка нужна через месяц, есть ли похожее, хочется ли купить ради облегчения и вписывается ли она в бюджет. При желании запиши, что посоветовала бы другу в такой ситуации.</p><p>Отложи решение на 48 часов. Покупка появится в начале этой карточки; срок отсчитывается от момента завершения записи. Через 48 часов вернись к ответам и рисунку. Решение остаётся за тобой; пауза не должна мешать покупке необходимого прямо сейчас.</p><p>Выбери «Куплено», «Отказываюсь» или «Ещё 48 часов». Решение можно изменить, исходные ответы и рисунок останутся в истории. Фонд Непотраченного складывается из указанных цен покупок с текущим решением «Отказываюсь». Валюты считаются отдельно; это ориентир по записям, а не банковский счёт.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 18, 'post_title' => 'Перед покупкой', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить карточку №18.' );
		}
		$fields = array( 'ex_widget' => 'purchase', '_ex_widget' => 'field_exw_widget', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'emotions', 'thoughts', 'write' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'impulse', 'thoughts' ), '_ex_goals' => 'field_zl_ex_goals', 'ex_illustration' => 'shopping', '_ex_illustration' => 'field_zl_ex_illustration', 'small_text' => 'Посмотри на желание со стороны, нарисуй его и дай себе 48 часов. Покупки, решения и фонд непотраченного.' );
		foreach ( array( 477, 543, 523, 1150 ) as $source ) {
			if ( '1' === (string) get_post_meta( $source, 'favorite', true ) ) {
				$fields['favorite'] = '1';
			}
		}
		foreach ( $fields as $key => $value ) {
			update_post_meta( 18, $key, wp_slash( $value ) );
			if ( get_post_meta( 18, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №18: ' . $key );
			}
		}
		foreach ( array( 477, 543, 523, 1150 ) as $id ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
			if ( is_wp_error( $result ) || ! $result || 'draft' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось изменить статус №' . $id . '.' );
			}
		}
		update_option( 'exw_purchase_updated', time(), false );
		if ( ! get_option( 'exw_purchase_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_purchase_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_purchase_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'Перед покупкой', 'Перед покупкой', 'manage_options', 'exw-purchase-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Перед покупкой</h1>
			<?php if ( get_option( 'exw_purchase_updated' ) ) : ?>
				<p>Обновление выполнено: №18 — перед покупкой; №477, №543, №523, №1150 — черновики.</p>
			<?php else : ?>
				<p>№18 станет единой карточкой «Перед покупкой» с сохранением ID и адреса. №477, №543, №523, №1150 перейдут в черновики. Редиректы не создаются.</p>
				<p>Перед изменениями сохраняются тексты, поля, метки и адреса всех пяти записей.</p>
				<?php if ( exw_purchase_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_purchase_update">
						<?php wp_nonce_field( 'exw_purchase_update' ); ?>
						<?php submit_button( 'Обновить карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы и доступ к пяти исходным записям.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_purchase_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_purchase_update' );
	$result = exw_purchase_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-purchase-update' ) );
	exit;
} );



