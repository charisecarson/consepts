<?php
/**
 * ZenLib 2: заметки (lfk) и идеи (idea).
 * Подключается из inc/zl-core.php.
 *
 * Поля идеи (ACF, тип записи idea):
 *   idea_text — WYSIWYG, idea_tema — чекбоксы со своим вариантом, idea_note — запись lfk (ID, не обязательно).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ================= Заметки ================= */

function zl_lfk_state( $pid = 0 ) {
	$list = array();
	$rows = $pid && function_exists( 'get_field' ) ? get_field( 'list', $pid ) : array();
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) continue;
		$tasks = array();
		foreach ( (array) ( isset( $row['zadacha_list'] ) ? $row['zadacha_list'] : array() ) as $t ) {
			if ( ! is_array( $t ) ) continue;
			$tasks[] = array(
				'text'  => (string) ( isset( $t['zadacha'] ) ? $t['zadacha'] : '' ),
				'done'  => ! empty( $t['status'] ),
				'prior' => ! empty( $t['prior'] ),
			);
		}
		if ( ! $tasks ) $tasks[] = array( 'text' => '', 'done' => false, 'prior' => false );
		$list[] = array( 'title' => (string) ( isset( $row['zagolovok'] ) ? $row['zagolovok'] : '' ), 'tasks' => $tasks );
	}
	if ( ! $list ) $list[] = array( 'title' => '', 'tasks' => array( array( 'text' => '', 'done' => false, 'prior' => false ) ) );
	return array(
		'title'   => $pid ? get_the_title( $pid ) : zl_date_title(),
		'zametka' => $pid ? (string) get_field( 'zametka', $pid ) : '',
		'color'   => zl_lfk_color( $pid ),
		'home_main' => $pid && '1' === (string) get_post_meta( $pid, 'lfk_home_main', true ),
		'home'    => $pid && '1' === (string) get_post_meta( $pid, 'lfk_home', true ),
		'list'    => $list,
	);
}

function zl_lfk_colors() {
	return array(
		'white' => 'Белый',
		'sky'   => 'Светло-голубой',
		'blue'  => 'Голубой',
		'pink'  => 'Розовый',
		'green' => 'Зелёный',
	);
}

function zl_lfk_color( $pid = 0 ) {
	$c = $pid ? (string) get_post_meta( $pid, 'lfk_color', true ) : '';
	return isset( zl_lfk_colors()[ $c ] ) ? $c : 'white';
}

function zl_date_title() {
	$wd = array( 'вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб' );
	return wp_date( 'j F' ) . ' [' . $wd[ (int) wp_date( 'w' ) ] . ']';
}

/* Из JSON формы в строки ACF-повторителя */
function zl_lfk_rows( $raw ) {
	$rows = array();
	foreach ( (array) ( isset( $raw['list'] ) ? $raw['list'] : array() ) as $sec ) {
		if ( ! is_array( $sec ) ) continue;
		$tasks = array();
		foreach ( (array) ( isset( $sec['tasks'] ) ? $sec['tasks'] : array() ) as $t ) {
			if ( ! is_array( $t ) ) continue;
			$text = trim( sanitize_textarea_field( (string) ( isset( $t['text'] ) ? $t['text'] : '' ) ) );
			if ( '' === $text ) continue;
			$tasks[] = array( 'status' => ! empty( $t['done'] ) ? 1 : 0, 'prior' => ! empty( $t['prior'] ) ? 1 : 0, 'zadacha' => $text );
		}
		$title = sanitize_text_field( (string) ( isset( $sec['title'] ) ? $sec['title'] : '' ) );
		if ( ! $tasks && '' === $title ) continue;
		$rows[] = array( 'zagolovok' => $title, 'zadacha_list' => $tasks );
	}
	return $rows;
}

function zl_lfk_save( $pid, $raw ) {
	$title = isset( $raw['title'] ) && is_scalar( $raw['title'] ) ? trim( sanitize_text_field( (string) $raw['title'] ) ) : '';
	if ( ! $pid ) {
		$pid = wp_insert_post( array( 'post_type' => 'lfk', 'post_status' => 'publish', 'post_title' => $title ? $title : zl_date_title() ), true );
		if ( is_wp_error( $pid ) ) return 0;
		/* хук темы ставит дату в заголовок новой записи — возвращаем введённый */
		if ( $title && get_the_title( $pid ) !== $title ) wp_update_post( array( 'ID' => $pid, 'post_title' => $title ) );
	} elseif ( '' !== $title && get_the_title( $pid ) !== $title ) {
		wp_update_post( array( 'ID' => $pid, 'post_title' => $title ) );
	}
	update_field( 'list', zl_lfk_rows( $raw ), $pid );
	$zametka = isset( $raw['zametka'] ) && is_scalar( $raw['zametka'] ) ? trim( wp_kses_post( (string) $raw['zametka'] ) ) : '';
	update_field( 'zametka', $zametka, $pid );
	if ( array_key_exists( 'home', $raw ) ) {
		update_field( 'field_zl_lfk_home', in_array( $raw['home'], array( true, 1, '1' ), true ) ? 1 : 0, $pid );
	}
	if ( array_key_exists( 'home_main', $raw ) ) {
		update_field( 'field_zl_lfk_home_main', in_array( $raw['home_main'], array( true, 1, '1' ), true ) ? 1 : 0, $pid );
	}
	if ( isset( $raw['color'] ) && is_scalar( $raw['color'] ) && isset( zl_lfk_colors()[ (string) $raw['color'] ] ) ) {
		update_field( 'field_6abc0320fa35c', (string) $raw['color'], $pid );
	}
	return (int) $pid;
}

/* Сохранение формы заметки (создание и редактирование) */
add_action( 'template_redirect', function () {
	if ( empty( $_POST['zl_lfk_nonce'] ) || ! is_user_logged_in() ) return;
	$pid = isset( $_POST['zl_lfk_pid'] ) ? absint( $_POST['zl_lfk_pid'] ) : 0;
	if ( ! wp_verify_nonce( sanitize_key( $_POST['zl_lfk_nonce'] ), 'zl_lfk_' . $pid ) ) return;
	if ( $pid && ( 'lfk' !== get_post_type( $pid ) || ! current_user_can( 'edit_post', $pid ) ) ) return;
	if ( ! $pid && ! current_user_can( 'publish_posts' ) ) return;
	$raw = json_decode( wp_unslash( isset( $_POST['zl_lfk_data'] ) ? $_POST['zl_lfk_data'] : '' ), true );
	if ( ! is_array( $raw ) ) return;
	$id = zl_lfk_save( $pid, $raw );
	if ( $id ) { wp_safe_redirect( get_permalink( $id ) ); exit; }
}, 5 );

/* Автосохранение существующей заметки */
add_action( 'wp_ajax_zl_lfk_save', function () {
	$pid = isset( $_POST['pid'] ) ? absint( $_POST['pid'] ) : 0;
	if ( ! $pid || ! check_ajax_referer( 'zl_lfk_' . $pid, 'nonce', false ) ) wp_send_json_error( 'nonce', 403 );
	if ( 'lfk' !== get_post_type( $pid ) || ! current_user_can( 'edit_post', $pid ) ) wp_send_json_error( 'cap', 403 );
	$raw = json_decode( wp_unslash( isset( $_POST['data'] ) ? $_POST['data'] : '' ), true );
	if ( ! is_array( $raw ) ) wp_send_json_error( 'data' );
	zl_lfk_save( $pid, $raw );
	wp_send_json_success( array( 'at' => wp_date( 'H:i' ) ) );
} );

function zl_rich_register() {
	if ( wp_script_is( 'zl-rich', 'registered' ) ) return;
	$f = get_theme_file_path( 'js/zl-rich.js' );
	wp_register_script( 'zl-rich', get_theme_file_uri( 'js/zl-rich.js' ), array(), file_exists( $f ) ? filemtime( $f ) : null, true );
}

function zl_rich_script() {
	zl_rich_register();
	wp_enqueue_script( 'zl-rich' );
}

/* Панель единого редактора .zn-rich */
function zl_rich_bar() {
	ob_start();
	?>
	<div class="zn-rich__bar">
		<button type="button" data-cmd="bold" title="Жирный" aria-label="Жирный" aria-pressed="false"><b>Ж</b></button>
		<button type="button" data-cmd="strikeThrough" title="Зачёркнутый" aria-label="Зачёркнутый" aria-pressed="false"><s>Т</s></button>
		<button type="button" data-cmd="underline" title="Подчёркнутый" aria-label="Подчёркнутый" aria-pressed="false"><u>Ч</u></button>
		<span class="zn-hl-wrap">
			<button type="button" data-hl-open title="Заливка цветом" aria-label="Заливка цветом" aria-haspopup="true" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 5.5l4 4-8 8H6.5v-4z"/><path d="M4 21h9"/></svg></button>
			<span class="zn-hl-menu" role="group" aria-label="Цвет заливки" hidden>
				<button type="button" class="zn-sw zn-sw--1" data-hl="1" aria-label="Светло-голубая заливка" aria-pressed="false"></button>
				<button type="button" class="zn-sw zn-sw--2" data-hl="2" aria-label="Зелёная заливка" aria-pressed="false"></button>
				<button type="button" class="zn-sw zn-sw--3" data-hl="3" aria-label="Розовая заливка" aria-pressed="false"></button>
				<button type="button" class="zn-sw zn-sw--clear" data-hl="0" aria-label="Убрать заливку" title="Убрать заливку">×</button>
			</span>
		</span>
		<button type="button" data-cmd="insertUnorderedList" title="Список" aria-label="Список" aria-pressed="false">•&nbsp;—</button>
		<button type="button" data-cmd="insertOrderedList" title="Нумерованный список" aria-label="Нумерованный список" aria-pressed="false">1.&nbsp;—</button>
	</div>
	<?php
	return ob_get_clean();
}

function zl_rich_editor( $label, $area_attr = '' ) {
	zl_rich_script();
	echo '<div class="zn-rich">' . zl_rich_bar() . '<div class="zn-rich__area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="' . esc_attr( $label ) . '"' . ( $area_attr ? ' ' . $area_attr : '' ) . '></div></div>';
}

function zl_notes_script() {
	zl_rich_register();
	$f = get_theme_file_path( 'js/zl-notes.js' );
	wp_enqueue_script( 'zl-notes', get_theme_file_uri( 'js/zl-notes.js' ), array( 'zl-rich' ), file_exists( $f ) ? filemtime( $f ) : null, true );
}

/* Сортировка архива чек-листов перетаскиванием (menu_order) */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_post_type_archive( 'lfk' ) || ! is_user_logged_in() ) return;
	$f = get_theme_file_path( 'js/zl-lfk-sort.js' );
	wp_enqueue_script( 'zl-lfk-sort', get_theme_file_uri( 'js/zl-lfk-sort.js' ), array(), file_exists( $f ) ? filemtime( $f ) : null, true );
} );

add_action( 'wp_ajax_zl_lfk_order', function () {
	if ( ! check_ajax_referer( 'zl_lfk_order', 'nonce', false ) ) wp_send_json_error( 'nonce', 403 );
	if ( ! is_user_logged_in() ) wp_send_json_error( 'auth', 403 );
	$ids = isset( $_POST['order'] ) ? array_map( 'absint', (array) $_POST['order'] ) : array();
	global $wpdb;
	$i = 1;
	foreach ( array_slice( $ids, 0, 500 ) as $id ) {
		if ( ! $id || 'lfk' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) continue;
		$wpdb->update( $wpdb->posts, array( 'menu_order' => $i ), array( 'ID' => $id ) );
		clean_post_cache( $id );
		$i++;
	}
	wp_send_json_success();
} );

/* Редактор заметки. $pid = 0 — новая заметка. */
function zl_lfk_editor( $pid = 0, $home = false ) {
	zl_notes_script();
	$cfg = array(
		'home_editor' => $home,
		'pid'   => (int) $pid,
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'zl_lfk_' . (int) $pid ),
		'state' => zl_lfk_state( $pid ),
	);
	?>
	<form class="zn" id="zlNote" method="post" novalidate data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
		<input type="hidden" name="zl_lfk_nonce" value="<?php echo esc_attr( $cfg['nonce'] ); ?>">
		<input type="hidden" name="zl_lfk_pid" value="<?php echo (int) $pid; ?>">
		<input type="hidden" name="zl_lfk_data" value="">
		<?php if ( ! $home ) : ?>
		<label class="zn-home-choice"><input type="checkbox" data-home<?php checked( ! empty( $cfg['state']['home'] ) ); ?>> <span>Показывать на главной</span></label>

		<label class="zn-home-choice"><input type="checkbox" data-home-main<?php checked( ! empty( $cfg['state']['home_main'] ) ); ?>> <span>Основной чек-лист на главной</span></label>
		<?php endif; ?>

		<label class="zn-field" id="zlNoteTitleField" data-title-field hidden>
			<span class="zn-label">Название</span>
			<input type="text" class="zn-input" data-title autocomplete="off">
		</label>

		<div class="zn-field" id="zlNoteColorField" hidden>
			<span class="zn-label">Цвет в списке</span>
			<div class="zn-swatches" role="radiogroup" aria-label="Цвет чек-листа">
				<?php foreach ( zl_lfk_colors() as $k => $l ) : ?>
					<button type="button" class="zn-sw zn-c--<?php echo esc_attr( $k ); ?>" role="radio" aria-checked="false" data-color="<?php echo esc_attr( $k ); ?>" aria-label="<?php echo esc_attr( $l ); ?>" title="<?php echo esc_attr( $l ); ?>"></button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="zn-field" id="zlNoteZametkaField"<?php echo $home ? ' hidden' : ''; ?>>
			<span class="zn-label">Заметка</span>
			<?php zl_rich_editor( 'Заметка', 'data-zametka' ); ?>
		</div>

		<div class="zn-sections" data-sections></div>
		<button type="button" class="zl-btn zn-add-sec" data-add-section>+ Раздел</button>

		<div class="zn-bar">
			<span class="zn-status" data-status aria-live="polite"></span>
			<button type="submit" class="zl-btn zl-btn--ink"><?php echo $pid ? 'Сохранить' : 'Создать чек-лист'; ?></button>
		</div>
	</form>
	<?php
}

/* ================= Идеи ================= */

function zl_idea_choices() {
	$choices = array();
	if ( function_exists( 'acf_get_field' ) ) {
		$f = acf_get_field( 'idea_tema' );
		if ( $f && ! empty( $f['choices'] ) ) foreach ( $f['choices'] as $v => $l ) $choices[ (string) $v ] = wp_strip_all_tags( $l );
	}
	global $wpdb;
	$used = $wpdb->get_col( "SELECT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'idea_tema' AND p.post_type = 'idea' AND p.post_status <> 'trash'" );
	foreach ( $used as $raw ) {
		$vals = maybe_unserialize( $raw );
		foreach ( (array) $vals as $v ) {
			$v = trim( (string) $v );
			if ( '' !== $v && ! isset( $choices[ $v ] ) ) $choices[ $v ] = $v;
		}
	}
	return $choices;
}

function zl_idea_state( $pid = 0, $note = 0 ) {
	$tema = $pid ? get_post_meta( $pid, 'idea_tema', true ) : array();
	return array(
		'title' => $pid ? get_the_title( $pid ) : '',
		'text'  => $pid ? (string) get_post_meta( $pid, 'idea_text', true ) : '',
		'tema'  => array_values( array_map( 'strval', (array) ( $tema ? $tema : array() ) ) ),
		'note'  => $pid ? (int) get_post_meta( $pid, 'idea_note', true ) : (int) $note,
	);
}

function zl_idea_save( $pid, $raw ) {
	$title = isset( $raw['title'] ) && is_scalar( $raw['title'] ) ? trim( sanitize_text_field( (string) $raw['title'] ) ) : '';
	if ( '' === $title ) $title = 'Идея от ' . wp_date( 'j F' );
	if ( ! $pid ) {
		$pid = wp_insert_post( array( 'post_type' => 'idea', 'post_status' => 'publish', 'post_title' => $title ), true );
		if ( is_wp_error( $pid ) ) return 0;
	} elseif ( get_the_title( $pid ) !== $title ) {
		wp_update_post( array( 'ID' => $pid, 'post_title' => $title ) );
	}
	$text = isset( $raw['text'] ) && is_scalar( $raw['text'] ) ? trim( wp_kses_post( (string) $raw['text'] ) ) : '';
	$tema = array();
	foreach ( (array) ( isset( $raw['tema'] ) ? $raw['tema'] : array() ) as $v ) {
		$v = trim( sanitize_text_field( (string) $v ) );
		if ( '' !== $v ) $tema[ $v ] = $v;
	}
	$note = isset( $raw['note'] ) ? absint( $raw['note'] ) : 0;
	if ( $note && 'lfk' !== get_post_type( $note ) ) $note = 0;
	update_field( 'idea_text', $text, $pid );
	update_field( 'idea_tema', array_values( $tema ), $pid );
	update_field( 'idea_note', $note ? $note : '', $pid );
	return (int) $pid;
}

add_action( 'template_redirect', function () {
	if ( empty( $_POST['zl_idea_nonce'] ) || ! is_user_logged_in() ) return;
	$pid = isset( $_POST['zl_idea_pid'] ) ? absint( $_POST['zl_idea_pid'] ) : 0;
	if ( ! wp_verify_nonce( sanitize_key( $_POST['zl_idea_nonce'] ), 'zl_idea_' . $pid ) ) return;
	if ( $pid && ( 'idea' !== get_post_type( $pid ) || ! current_user_can( 'edit_post', $pid ) ) ) return;
	if ( ! $pid && ! current_user_can( 'publish_posts' ) ) return;
	$raw = json_decode( wp_unslash( isset( $_POST['zl_idea_data'] ) ? $_POST['zl_idea_data'] : '' ), true );
	if ( ! is_array( $raw ) ) return;
	$id = zl_idea_save( $pid, $raw );
	if ( ! $id ) return;
	$back = ! empty( $_POST['zl_idea_back'] ) ? esc_url_raw( wp_unslash( $_POST['zl_idea_back'] ) ) : '';
	wp_safe_redirect( $back ? $back : get_permalink( $id ) );
	exit;
}, 5 );

function zl_idea_form( $pid = 0, $note = 0, $back = '' ) {
	zl_notes_script();
	$notes = get_posts( array( 'post_type' => 'lfk', 'posts_per_page' => 60, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids', 'no_found_rows' => true ) );
	$cfg = array(
		'state'   => zl_idea_state( $pid, $note ),
		'choices' => zl_idea_choices(),
	);
	?>
	<form class="zn zi" id="zlIdea" method="post" novalidate data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
		<?php wp_nonce_field( 'zl_idea_' . (int) $pid, 'zl_idea_nonce', false ); ?>
		<input type="hidden" name="zl_idea_pid" value="<?php echo (int) $pid; ?>">
		<input type="hidden" name="zl_idea_data" value="">
		<?php if ( $back ) : ?><input type="hidden" name="zl_idea_back" value="<?php echo esc_url( $back ); ?>"><?php endif; ?>

		<label class="zn-field">
			<span class="zn-label">Название</span>
			<input type="text" class="zn-input" data-title autocomplete="off" placeholder="Коротко, о чём идея">
		</label>

		<div class="zn-field">
			<span class="zn-label">Текст</span>
			<?php zl_rich_editor( 'Текст идеи', 'data-text' ); ?>
		</div>

		<div class="zn-field">
			<span class="zn-label">Тема</span>
			<div class="zn-chips" data-chips></div>
			<div class="zn-custom">
				<input type="text" class="zn-input" data-custom placeholder="Свой вариант" autocomplete="off">
				<button type="button" class="zl-btn" data-add-custom>Добавить</button>
			</div>
		</div>

		<label class="zn-field">
			<span class="zn-label">Чек-лист <small>не обязательно</small></span>
			<select class="zn-input" data-note>
				<option value="0">Без чек-листа</option>
				<?php foreach ( $notes as $n ) : ?>
					<option value="<?php echo (int) $n; ?>"><?php echo esc_html( get_the_title( $n ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>

		<div class="zn-bar">
			<span class="zn-status" data-status aria-live="polite"></span>
			<button type="submit" class="zl-btn zl-btn--ink"><?php echo $pid ? 'Сохранить' : 'Сохранить идею'; ?></button>
		</div>
	</form>
	<?php
}

/* Идеи, привязанные к заметке */
function zl_note_ideas( $note ) {
	$ids = get_posts( array(
		'post_type' => 'idea', 'posts_per_page' => 50, 'fields' => 'ids', 'no_found_rows' => true,
		'meta_query' => array( array( 'key' => 'idea_note', 'value' => (int) $note ) ),
	) );
	if ( ! $ids ) return;
	echo '<section class="zn-ideas"><h2>Идеи к чек-листу</h2><div class="shop_list idea_list">';
	foreach ( $ids as $id ) zl_idea_item( $id );
	echo '</div></section>';
}

function zl_idea_item( $id ) {
	$tema = (array) get_post_meta( $id, 'idea_tema', true );
	$tema = array_filter( array_map( 'strval', $tema ) );
	printf(
		'<a href="%s" class="item"><div class="title">%s</div>%s</a>',
		esc_url( get_permalink( $id ) ),
		esc_html( get_the_title( $id ) ),
		$tema ? '<div class="right">' . esc_html( implode( ' · ', $tema ) ) . '</div>' : ''
	);
}

/* Кнопка «+ идея» */
function zl_idea_button( $note = 0 ) {
	$url = home_url( '/new-idea/' );
	if ( $note ) $url = add_query_arg( 'note', (int) $note, $url );
	return '<a class="zl-idea-btn" href="' . esc_url( $url ) . '">+ идея</a>';
}

/* Круглая кнопка «+ чек-лист» */
function zl_lfk_button() {
	return '<a class="zl-idea-btn" href="' . esc_url( home_url( '/new-lfk/' ) ) . '" aria-label="Новый чек-лист">+ чек-лист</a>';
}

/* Круглая кнопка переименования рядом с заголовком: раскрывает поле «Название» в форме зaметки */
function zl_title_toggle_button() {
	return '<button type="button" class="zn-round" data-toggle-title="zlNoteTitleField" aria-label="Переименовать" aria-expanded="false" aria-controls="zlNoteTitleField"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l.9-4L16 4.9 19.1 8 8 19.1 4 20Z"/><path d="M13.5 6.5l4 4"/></svg></button>';
}

/* Круглая кнопка заметки рядом с заголовком: раскрывает поле «Заметка» в форме заметки */
function zl_color_toggle_button( $pid = 0 ) {
	return '<button type="button" class="zn-round zn-color-btn" data-toggle-title="zlNoteColorField" aria-label="Цвет чек-листа" aria-expanded="false" aria-controls="zlNoteColorField"><span class="zn-dot zn-c--' . esc_attr( zl_lfk_color( $pid ) ) . '" data-color-dot></span></button>';
}

function zl_zametka_toggle_button() {
	return '<button type="button" class="zn-round is-on" data-toggle-title="zlNoteZametkaField" aria-label="Заметка" aria-expanded="true" aria-controls="zlNoteZametkaField"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/></svg></button>';
}

