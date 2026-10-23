<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_pleasant_plan_sources() {
	return array( 1121, 1922 );
}

function exw_pleasant_plan_ready() {
	foreach ( exw_pleasant_plan_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) || ( 1121 === $id && 'publish' !== get_post_status( $id ) ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
	}
	return in_array( get_post_meta( 1121, 'ex_widget', true ), array( '', 'pleasant-plan' ), true ) && '' === get_post_meta( 1922, 'ex_widget', true );
}

function exw_pleasant_plan_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'ex_illustration', '_ex_illustration', 'favorite' );
}

function exw_pleasant_plan_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		foreach ( exw_pleasant_plan_fields() as $key ) {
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

function exw_pleasant_plan_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_pleasant_plan_updated' ) ) {
		return true;
	}
	if ( ! exw_pleasant_plan_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №1121, №1922.' );
	}
	if ( ! add_option( 'exw_pleasant_plan_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_pleasant_plan_backup_' . wp_generate_uuid4();
		foreach ( exw_pleasant_plan_sources() as $id ) {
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
			add_post_meta( $id, '_exw_pleasant_plan_backup', wp_slash( $backup ), true );
		}
		$about = '<p>Выбери от одного до трёх приятных, полезных или значимых дел на ближайшую неделю. Наметь, когда и с какого небольшого шага начнёшь. Если нужно, заранее подумай, что может помешать.</p><p>Сохранённый план ждёт в начале этой практики. Перед делом можно отметить настроение, а после — настроение, удовольствие и чувство достижения. Все оценки необязательны. Изменение настроения не определяет, получилось ли дело.</p><p>После обычного занятия можно записать, что приятного или интересного ты заметила: вкус, свет, звук, ощущение или маленький момент. Не нужно требовать от себя удовольствия.</p><p>Исходные планы сохраняются в личной истории. Отметки и оценки можно изменить; пропуск не обнуляет сделанное. Для изменения отметок нужно подключение к сети.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 1121, 'post_title' => 'План приятных и важных дел', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить карточку №1121.' );
		}
		$fields = array( 'ex_widget' => 'pleasant-plan', '_ex_widget' => 'field_exw_widget', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'steps', 'support' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'start', 'support' ), '_ex_goals' => 'field_zl_ex_goals', 'ex_illustration' => 'calendar', '_ex_illustration' => 'field_zl_ex_illustration', 'small_text' => 'Выбери до трёх посильных дел на неделю, отмечай выполнение и замечай, что они тебе дают.' );
		foreach ( array( 1922 ) as $source ) {
			if ( '1' === (string) get_post_meta( $source, 'favorite', true ) ) {
				$fields['favorite'] = '1';
			}
		}
		foreach ( $fields as $key => $value ) {
			update_post_meta( 1121, $key, wp_slash( $value ) );
			if ( get_post_meta( 1121, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №1121: ' . $key );
			}
		}
		foreach ( array( 1922 ) as $id ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
			if ( is_wp_error( $result ) || ! $result || 'draft' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось изменить статус №' . $id . '.' );
			}
		}
		update_option( 'exw_pleasant_plan_updated', time(), false );
		if ( ! get_option( 'exw_pleasant_plan_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_pleasant_plan_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_pleasant_plan_update_lock' );
		}
	}
}

add_action( 'admin_menu', function () {
	add_management_page( 'План приятных и важных дел', 'План приятных и важных дел', 'manage_options', 'exw-pleasant-plan-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>План приятных и важных дел</h1>
			<?php if ( get_option( 'exw_pleasant_plan_updated' ) ) : ?>
				<p>Обновление выполнено: №1121 — план приятных и важных дел; №1922 — черновик.</p>
			<?php else : ?>
				<p>№1121 станет интерактивным «Планом приятных и важных дел» с сохранением ID и адреса. №1922 останется в черновиках. Редиректы не создаются.</p>
				<p>Перед изменениями сохраняются тексты, поля, метки и адреса обеих записей.</p>
				<?php if ( exw_pleasant_plan_ready() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="exw_pleasant_plan_update">
						<?php wp_nonce_field( 'exw_pleasant_plan_update' ); ?>
						<?php submit_button( 'Обновить карточки' ); ?>
					</form>
				<?php else : ?><p>Проверь типы, статусы и доступ к двум исходным записям.</p><?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_pleasant_plan_update', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_pleasant_plan_update' );
	$result = exw_pleasant_plan_update_run();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=exw-pleasant-plan-update' ) );
	exit;
} );



