<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_management_page( 'Чек-лист потребностей', 'Чек-лист потребностей', 'manage_options', 'exw-needs-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1>Чек-лист базовых потребностей</h1>
			<?php if ( get_post_meta( 1976, '_exw_needs_updated', true ) ) : ?>
				<p>Текст записи №1976 обновлён. ID, адрес и связи сохранены; исходный текст находится в резервном метаполе.</p>
			<?php elseif ( 'ex' === get_post_type( 1976 ) && 'needs' === get_post_meta( 1976, 'ex_widget', true ) ) : ?>
				<p>Обновление заменит технические указания в записи №1976 на описание чек-листа. Исходные данные будут сохранены. Записи №1974 и №898 не изменяются.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="exw_needs_update">
					<?php wp_nonce_field( 'exw_needs_update' ); ?>
					<?php submit_button( 'Обновить текст карточки' ); ?>
				</form>
			<?php else : ?>
				<p>Проверь запись №1976: тип ex, виджет «Чекап базовых потребностей».</p>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_exw_needs_update', function () {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', 1976 ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'exw_needs_update' );
	if ( get_post_meta( 1976, '_exw_needs_updated', true ) ) {
		wp_safe_redirect( admin_url( 'tools.php?page=exw-needs-update' ) );
		exit;
	}
	if ( 'ex' !== get_post_type( 1976 ) || 'needs' !== get_post_meta( 1976, 'ex_widget', true ) ) {
		wp_die( 'Запись изменилась. Проверь её перед обновлением.' );
	}
	$post = get_post( 1976 );
	$backup = array( 'post_title' => $post->post_title, 'post_content' => $post->post_content, 'small_text' => get_post_meta( 1976, 'small_text', true ) );
	if ( ! get_post_meta( 1976, '_exw_needs_backup', true ) && ! add_post_meta( 1976, '_exw_needs_backup', wp_slash( $backup ), true ) ) {
		wp_die( 'Не удалось сохранить исходный текст. Обновление не выполнено.' );
	}
	$content = '<p>Чек-лист помогает заметить, каким базовым потребностям сейчас нужно внимание. Вопросы касаются сегодняшнего дня и последних двух дней: воды, еды, сна, отдыха, движения, света и воздуха, самочувствия, ухода за собой, комфорта, общения, времени для себя и приятных моментов.</p><p>Отвечай по три вопроса на экран. В конце появятся карта потребностей и короткие действия, с которых можно начать. Отметки выполненных действий не меняют исходные ответы.</p><p>Нажми «Готово», чтобы сохранить прохождение в личной истории после входа в аккаунт. Прошлые результаты можно открыть здесь. Выбор «Показывать в сводке» независим от избранного.</p>';
	$updated = wp_update_post( wp_slash( array( 'ID' => 1976, 'post_title' => 'Чек-лист базовых потребностей', 'post_content' => $content ) ), true );
	if ( is_wp_error( $updated ) || ! $updated ) {
		wp_die( 'Не удалось обновить текст карточки.' );
	}
	update_post_meta( 1976, 'small_text', 'Проверь базовые потребности за последние один-два дня. Посмотри карту, выбери посильные действия и сохрани результат в истории.' );
	update_post_meta( 1976, '_exw_needs_updated', time() );
	wp_safe_redirect( admin_url( 'tools.php?page=exw-needs-update' ) );
	exit;
} );
