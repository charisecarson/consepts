<?php
/**
 * Планировщик (CPT task): данные задач, журнал действий, AJAX, аналитика, ассеты.
 * Подключается из functions.php.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Ключи ACF ---------- */

function zl_task_key( $name ) {
	$keys = array(
		'status'      => 'field_682d1caf3ef91',
		'sdelano'     => 'field_6984e77308854',
		'prilepleno'  => 'field_6983f5713e584',
		'count_repit' => 'field_6976b986b2f21',
		'count_summ'  => 'field_6976b8998ddea',
		'parent'      => 'field_6983f878d87b1',
	);
	return isset( $keys[ $name ] ) ? $keys[ $name ] : $name;
}

function zl_task_status_labels() {
	return array( 'active' => 'Активна', 'pause' => 'В ожидании', 'finish' => 'Готово' );
}

/* ---------- Даты ---------- */

function zl_task_today() {
	return wp_date( 'Y-m-d' );
}

function zl_task_ts( $ymd ) {
	return strtotime( $ymd . ' 12:00:00 UTC' );
}

function zl_task_shift( $ymd, $days ) {
	return gmdate( 'Y-m-d', zl_task_ts( $ymd ) + $days * DAY_IN_SECONDS );
}

function zl_task_diff( $from, $to ) {
	return (int) round( ( zl_task_ts( $to ) - zl_task_ts( $from ) ) / DAY_IN_SECONDS );
}

function zl_task_week_start( $ymd ) {
	return zl_task_shift( $ymd, 1 - (int) gmdate( 'N', zl_task_ts( $ymd ) ) );
}

/** 'Ymd' / 'Y-m-d' / 'd.m.Y' → 'Y-m-d' или '' */
function zl_task_ymd( $raw ) {
	$raw = trim( (string) $raw );
	if ( preg_match( '/^(\d{2})\.(\d{2})\.(\d{4})$/', $raw, $m ) ) return "$m[3]-$m[2]-$m[1]";
	$d = preg_replace( '/\D/', '', $raw );
	if ( strlen( $d ) < 8 ) return '';
	$d = substr( $d, 0, 8 );
	return checkdate( (int) substr( $d, 4, 2 ), (int) substr( $d, 6, 2 ), (int) substr( $d, 0, 4 ) )
		? substr( $d, 0, 4 ) . '-' . substr( $d, 4, 2 ) . '-' . substr( $d, 6, 2 )
		: '';
}

function zl_task_date_label( $ymd, $long = false ) {
	$short = array( 1 => 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек' );
	$full  = array( 1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря' );
	$ts    = zl_task_ts( $ymd );
	$out   = gmdate( 'j', $ts ) . ' ' . ( $long ? $full : $short )[ (int) gmdate( 'n', $ts ) ];
	if ( gmdate( 'Y', $ts ) !== substr( zl_task_today(), 0, 4 ) ) $out .= ' ' . gmdate( 'Y', $ts );
	return $out;
}

function zl_task_wd( $ymd ) {
	$wd = array( 'вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб' );
	return $wd[ (int) gmdate( 'w', zl_task_ts( $ymd ) ) ];
}

function zl_task_num( $n ) {
	$n = (float) $n;
	return number_format( $n, floor( $n ) == $n ? 0 : 2, ',', "\u{00A0}" );
}

/* ---------- Журнал действий ---------- */

function zl_task_log( $id ) {
	$log = get_post_meta( $id, '_zl_task_log', true );
	return is_array( $log ) ? $log : array();
}

function zl_task_log_add( $id, $action, $value = null, $datetime = null ) {
	$log   = zl_task_log( $id );
	$log[] = array( 'd' => $datetime ? $datetime : wp_date( 'Y-m-d H:i:s' ), 'a' => $action, 'v' => $value );
	if ( count( $log ) > 3000 ) $log = array_slice( $log, -3000 );
	update_post_meta( $id, '_zl_task_log', $log );
}

/** Отметки по дням: [ 'Y-m-d' => количество ] */
function zl_task_marks( $log ) {
	$out = array();
	foreach ( $log as $e ) {
		if ( empty( $e['a'] ) || 'repit' !== $e['a'] ) continue;
		$d         = substr( $e['d'], 0, 10 );
		$out[ $d ] = ( isset( $out[ $d ] ) ? $out[ $d ] : 0 ) + 1;
	}
	return $out;
}

/** [текущая серия, лучшая серия] */
function zl_task_streaks( $marks, $today ) {
	$cur = 0;
	$d   = empty( $marks[ $today ] ) ? zl_task_shift( $today, -1 ) : $today;
	while ( ! empty( $marks[ $d ] ) ) {
		$cur++;
		$d = zl_task_shift( $d, -1 );
	}
	$days = array_keys( $marks );
	sort( $days );
	$best = 0;
	$run  = 0;
	$prev = null;
	foreach ( $days as $day ) {
		$run  = ( $prev && zl_task_shift( $prev, 1 ) === $day ) ? $run + 1 : 1;
		$best = max( $best, $run );
		$prev = $day;
	}
	return array( $cur, $best );
}

function zl_task_count_days( $marks, $from, $to ) {
	$n = 0;
	foreach ( $marks as $d => $c ) {
		if ( $d >= $from && $d <= $to && $c > 0 ) $n++;
	}
	return $n;
}

/* ---------- Данные задачи ---------- */

function zl_task_get( $post ) {
	$post  = get_post( $post );
	$id    = $post->ID;
	$m     = get_post_meta( $id );
	$g     = function ( $k, $def = '' ) use ( $m ) {
		return isset( $m[ $k ][0] ) ? $m[ $k ][0] : $def;
	};
	$today = zl_task_today();

	$status = $g( 'status', 'active' );
	if ( ! isset( zl_task_status_labels()[ $status ] ) ) $status = 'active';
	$type = $g( 'goal', 'no' );
	if ( ! in_array( $type, array( 'no', 'repit', 'summ', 'list' ), true ) ) $type = 'no';

	$steps = array();
	$n     = (int) $g( 'steps', 0 );
	for ( $i = 0; $i < $n; $i++ ) {
		$steps[] = array( 't' => (string) $g( "steps_{$i}_step" ), 'd' => (bool) $g( "steps_{$i}_status" ) );
	}
	$steps_done = count( array_filter( wp_list_pluck( $steps, 'd' ) ) );
	$show_steps = 'list' === $type || (bool) $g( 'show_steps' );

	$cur    = null;
	$target = null;
	$unit   = '';
	if ( 'repit' === $type ) {
		$cur    = (float) $g( 'count_repit', 0 );
		$target = (float) $g( 'goal_repit', 0 );
	} elseif ( 'summ' === $type ) {
		$cur    = (float) $g( 'count_summ', 0 );
		$target = (float) $g( 'goal_summ', 0 );
		$unit   = '₽';
	} elseif ( $show_steps && $steps ) {
		$cur    = $steps_done;
		$target = count( $steps );
	}

	$log     = maybe_unserialize( $g( '_zl_task_log', '' ) );
	$log     = is_array( $log ) ? $log : array();
	$tracker = 'repit' === $type && '0' !== (string) $g( 'tracker', '1' );
	$norma   = (int) $g( 'norma', 7 );
	$norma   = $norma < 1 || $norma > 7 ? 7 : $norma;
	$marks   = $tracker ? zl_task_marks( $log ) : array();
	$streak  = $tracker ? zl_task_streaks( $marks, $today ) : array( 0, 0 );

	$last = substr( $post->post_modified, 0, 10 );
	foreach ( $log as $e ) {
		if ( ! empty( $e['d'] ) && substr( $e['d'], 0, 10 ) > $last && substr( $e['d'], 0, 10 ) <= $today ) $last = substr( $e['d'], 0, 10 );
	}

	$done     = 'finish' === $status || (bool) $g( 'sdelano' );
	$finished = $done ? zl_task_ymd( $g( '_zl_task_finished' ) ) : '';
	if ( $done && ! $finished ) $finished = substr( $post->post_modified, 0, 10 );

	$terms = get_the_terms( $id, 'goal' );

	return array(
		'id'         => $id,
		'title'      => get_the_title( $post ),
		'url'        => get_permalink( $post ),
		'edit'       => home_url( '/edit_task/?utm_postid=' . $id ),
		'parent'     => (int) $post->post_parent,
		'created'    => substr( $post->post_date, 0, 10 ),
		'status'     => $status,
		'done'       => $done,
		'finished'   => $finished,
		'pin'        => (bool) $g( 'prilepleno' ),
		'type'       => $type,
		'tracker'    => $tracker,
		'norma'      => $norma,
		'cur'        => $cur,
		'target'     => $target > 0 ? $target : null,
		'unit'       => $unit,
		'pct'        => $target > 0 ? (int) min( 100, round( $cur * 100 / $target ) ) : null,
		'due'        => zl_task_ymd( $g( 'srok' ) ),
		'goals'      => ( $terms && ! is_wp_error( $terms ) ) ? wp_list_pluck( $terms, 'term_id' ) : array(),
		'steps'      => $steps,
		'steps_t'    => $g( 'steps_title', 'Этапы выполнения' ),
		'show_steps' => $show_steps,
		'log'        => $log,
		'marks'      => $marks,
		'streak'     => $streak[0],
		'best'       => $streak[1],
		'week'       => $tracker ? zl_task_count_days( $marks, zl_task_week_start( $today ), $today ) : 0,
		'last'       => $last,
		'kids'       => array(),
	);
}

/** Прогресс задачи без своей цели считается по подзадачам */
function zl_task_apply_kids( &$t, $kids ) {
	$t['kids'] = $kids;
	if ( null === $t['cur'] && $kids ) {
		$t['cur']    = count( array_filter( wp_list_pluck( $kids, 'done' ) ) );
		$t['target'] = count( $kids );
		$t['pct']    = (int) round( $t['cur'] * 100 / $t['target'] );
	}
}

/** Все задачи: [ id => данные ] */
function zl_task_collect() {
	$q = new WP_Query( array(
		'post_type'      => 'task',
		'post_status'    => array( 'publish', 'private' ),
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	$tasks = array();
	foreach ( $q->posts as $p ) $tasks[ $p->ID ] = zl_task_get( $p );

	$kids = array();
	foreach ( $tasks as $id => $t ) {
		if ( $t['parent'] && isset( $tasks[ $t['parent'] ] ) ) $kids[ $t['parent'] ][] = $t;
	}
	foreach ( $kids as $pid => $list ) zl_task_apply_kids( $tasks[ $pid ], $list );
	return $tasks;
}

function zl_task_sort( $list ) {
	$order = array( 'active' => 0, 'pause' => 1, 'finish' => 2 );
	usort( $list, function ( $a, $b ) use ( $order ) {
		if ( $a['done'] !== $b['done'] ) return $a['done'] ? 1 : -1;
		if ( $a['pin'] !== $b['pin'] ) return $a['pin'] ? -1 : 1;
		if ( $order[ $a['status'] ] !== $order[ $b['status'] ] ) return $order[ $a['status'] ] - $order[ $b['status'] ];
		$da = $a['due'] ? $a['due'] : '9999';
		$db = $b['due'] ? $b['due'] : '9999';
		if ( $da !== $db ) return strcmp( $da, $db );
		return strcmp( mb_strtolower( $a['title'] ), mb_strtolower( $b['title'] ) );
	} );
	return $list;
}

/** Термины goal по полю «Порядок» (термины без порядка — в конце) */
function zl_task_goals() {
	$terms = get_terms( array( 'taxonomy' => 'goal', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) return array();
	foreach ( $terms as $term ) {
		$p          = get_term_meta( $term->term_id, 'poryadok', true );
		$term->zl_o = is_numeric( $p ) ? (float) $p : 9999;
	}
	usort( $terms, function ( $a, $b ) {
		return $a->zl_o === $b->zl_o ? strcmp( $a->name, $b->name ) : ( $a->zl_o < $b->zl_o ? -1 : 1 );
	} );
	return $terms;
}

/** Состояние задачи для AJAX-ответа */
function zl_task_state( $id ) {
	$t = zl_task_get( $id );
	if ( null === $t['cur'] ) {
		$kids = array();
		foreach ( get_children( array( 'post_parent' => $id, 'post_type' => 'task', 'numberposts' => -1 ) ) as $k ) $kids[] = zl_task_get( $k );
		zl_task_apply_kids( $t, $kids );
	}
	$marks = array();
	$from  = zl_task_shift( zl_task_today(), -400 );
	foreach ( $t['marks'] as $d => $c ) {
		if ( $d >= $from ) $marks[ $d ] = $c;
	}
	return array(
		'id'     => $t['id'],
		'status' => $t['status'],
		'done'   => $t['done'],
		'pin'    => $t['pin'],
		'cur'    => $t['cur'],
		'target' => $t['target'],
		'pct'    => $t['pct'],
		'steps'  => wp_list_pluck( $t['steps'], 'd' ),
		'marks'  => (object) $marks,
		'streak' => $t['streak'],
		'best'   => $t['best'],
		'week'   => $t['week'],
		'norma'  => $t['norma'],
	);
}

/* ---------- Изменение статуса ---------- */

function zl_task_set_status( $id, $status ) {
	$old = get_post_meta( $id, 'status', true );
	update_field( zl_task_key( 'status' ), $status, $id );
	if ( 'finish' === $status ) {
		if ( ! get_post_meta( $id, '_zl_task_finished', true ) ) update_post_meta( $id, '_zl_task_finished', zl_task_today() );
	} elseif ( ! get_post_meta( $id, 'sdelano', true ) ) {
		delete_post_meta( $id, '_zl_task_finished' );
	}
	if ( $old !== $status ) zl_task_log_add( $id, 'status', $status );
}

/* ---------- AJAX ---------- */

add_action( 'wp_ajax_zl_task', 'zl_task_ajax' );

function zl_task_ajax() {
	if ( ! check_ajax_referer( 'zl_task', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Страница устарела, обновите её' ) );
	}
	$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'task' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
		wp_send_json_error( array( 'message' => 'Задача недоступна' ) );
	}

	$do    = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	$today = zl_task_today();
	$date  = isset( $_POST['date'] ) ? zl_task_ymd( wp_unslash( $_POST['date'] ) ) : '';
	if ( $date && ( $date > $today || zl_task_diff( $date, $today ) > 400 ) ) {
		wp_send_json_error( array( 'message' => 'Эту дату отметить нельзя' ) );
	}

	switch ( $do ) {
		case 'repit':
			$n = (int) get_post_meta( $id, 'count_repit', true ) + 1;
			update_field( zl_task_key( 'count_repit' ), $n, $id );
			zl_task_log_add( $id, 'repit', 1, ( $date && $date !== $today ) ? $date . ' 12:00:00' : null );
			break;

		case 'unrepit':
			$date = $date ? $date : $today;
			$log  = zl_task_log( $id );
			$hit  = false;
			for ( $i = count( $log ) - 1; $i >= 0; $i-- ) {
				if ( 'repit' === $log[ $i ]['a'] && substr( $log[ $i ]['d'], 0, 10 ) === $date ) {
					array_splice( $log, $i, 1 );
					$hit = true;
					break;
				}
			}
			if ( ! $hit ) wp_send_json_error( array( 'message' => 'В этот день отметок нет' ) );
			update_post_meta( $id, '_zl_task_log', $log );
			update_field( zl_task_key( 'count_repit' ), max( 0, (int) get_post_meta( $id, 'count_repit', true ) - 1 ), $id );
			break;

		case 'summ':
			$v = isset( $_POST['value'] ) ? (float) str_replace( array( ',', ' ', "\u{00A0}" ), array( '.', '', '' ), wp_unslash( $_POST['value'] ) ) : 0;
			if ( ! $v ) wp_send_json_error( array( 'message' => 'Введите сумму' ) );
			update_field( zl_task_key( 'count_summ' ), (float) get_post_meta( $id, 'count_summ', true ) + $v, $id );
			zl_task_log_add( $id, 'summ', $v );
			break;

		case 'step':
			$i = isset( $_POST['index'] ) ? absint( $_POST['index'] ) : -1;
			if ( $i < 0 || $i >= (int) get_post_meta( $id, 'steps', true ) ) wp_send_json_error( array( 'message' => 'Пункт не найден' ) );
			$on = ! get_post_meta( $id, "steps_{$i}_status", true );
			update_post_meta( $id, "steps_{$i}_status", $on ? 1 : 0 );
			zl_task_log_add( $id, 'step', $on ? 1 : -1 );
			break;

		case 'status':
			$s = isset( $_POST['value'] ) ? sanitize_key( $_POST['value'] ) : '';
			if ( ! isset( zl_task_status_labels()[ $s ] ) ) wp_send_json_error( array( 'message' => 'Неизвестный статус' ) );
			zl_task_set_status( $id, $s );
			break;

		case 'pin':
			update_field( zl_task_key( 'prilepleno' ), get_post_meta( $id, 'prilepleno', true ) ? 0 : 1, $id );
			break;

		default:
			wp_send_json_error( array( 'message' => 'Неизвестное действие' ) );
	}

	wp_send_json_success( zl_task_state( $id ) );
}

/* ---------- Журнал при сохранении формы ACF ---------- */

add_action( 'acf/save_post', 'zl_task_before_save', 1 );
add_action( 'acf/save_post', 'zl_task_after_save', 15 );

function zl_task_snapshot( $id ) {
	$done = 0;
	$n    = (int) get_post_meta( $id, 'steps', true );
	for ( $i = 0; $i < $n; $i++ ) {
		if ( get_post_meta( $id, "steps_{$i}_status", true ) ) $done++;
	}
	return array(
		'exists' => (bool) get_post_meta( $id, '_zl_task_log', true ) || (bool) get_post_meta( $id, 'status', true ),
		'status' => get_post_meta( $id, 'status', true ),
		'sd'     => (bool) get_post_meta( $id, 'sdelano', true ),
		'steps'  => $done,
		'repit'  => (float) get_post_meta( $id, 'count_repit', true ),
		'summ'   => (float) get_post_meta( $id, 'count_summ', true ),
	);
}

function zl_task_before_save( $post_id ) {
	if ( ! is_numeric( $post_id ) || 'task' !== get_post_type( $post_id ) ) return;
	$GLOBALS['zl_task_snap'][ $post_id ] = zl_task_snapshot( $post_id );
}

function zl_task_after_save( $post_id ) {
	if ( ! is_numeric( $post_id ) || 'task' !== get_post_type( $post_id ) ) return;
	$old = isset( $GLOBALS['zl_task_snap'][ $post_id ] ) ? $GLOBALS['zl_task_snap'][ $post_id ] : null;
	$new = zl_task_snapshot( $post_id );

	if ( ! $old || ! $old['exists'] ) {
		zl_task_log_add( $post_id, 'create' );
	} else {
		if ( $old['status'] !== $new['status'] && $new['status'] ) zl_task_log_add( $post_id, 'status', $new['status'] );
		if ( $new['steps'] !== $old['steps'] ) zl_task_log_add( $post_id, 'step', $new['steps'] - $old['steps'] );
		if ( $new['repit'] != $old['repit'] ) zl_task_log_add( $post_id, 'adjust', zl_task_num( $old['repit'] ) . ' → ' . zl_task_num( $new['repit'] ) );
		if ( $new['summ'] != $old['summ'] ) zl_task_log_add( $post_id, 'adjust', zl_task_num( $old['summ'] ) . ' → ' . zl_task_num( $new['summ'] ) . ' ₽' );
	}

	$done = 'finish' === $new['status'] || $new['sd'];
	if ( $done && ! get_post_meta( $post_id, '_zl_task_finished', true ) ) {
		update_post_meta( $post_id, '_zl_task_finished', zl_task_today() );
	} elseif ( ! $done ) {
		delete_post_meta( $post_id, '_zl_task_finished' );
	}

	// «Родительская задача» → post_parent (только если поле было в форме)
	$key = zl_task_key( 'parent' );
	if ( isset( $_POST['acf'] ) && is_array( $_POST['acf'] ) && array_key_exists( $key, $_POST['acf'] ) ) {
		$parent = absint( $_POST['acf'][ $key ] );
		if ( $parent === (int) $post_id ) $parent = 0;
		if ( (int) get_post_field( 'post_parent', $post_id ) !== $parent ) {
			global $wpdb;
			$wpdb->update( $wpdb->posts, array( 'post_parent' => $parent ), array( 'ID' => $post_id ) );
			clean_post_cache( $post_id );
		}
	}
}

// Пустое поле «Родительская задача» показывает текущего родителя
add_filter( 'acf/load_value/key=field_6983f878d87b1', function ( $value, $post_id ) {
	if ( empty( $value ) && is_numeric( $post_id ) ) {
		$parent = (int) get_post_field( 'post_parent', $post_id );
		if ( $parent ) return $parent;
	}
	return $value;
}, 10, 2 );

/* ---------- Ассеты ---------- */

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_user_logged_in() || ! ( is_post_type_archive( 'task' ) || is_singular( 'task' ) ) ) return;
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'zl-task', $uri . '/css/task-planner.css', array( 'sp_style' ), filemtime( $dir . '/css/task-planner.css' ) );
	wp_enqueue_script( 'zl-task', $uri . '/js/task-planner.js', array(), filemtime( $dir . '/js/task-planner.js' ), true );
	wp_localize_script( 'zl-task', 'ZL_TASK', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'zl_task' ),
		'today' => zl_task_today(),
	) );
}, 20 );

/* ---------- Разметка ---------- */

function zl_task_due_html( $t ) {
	if ( ! $t['due'] || $t['done'] ) return '';
	$d = zl_task_diff( zl_task_today(), $t['due'] );
	if ( $d < 0 ) return '<span class="tp-due is-over">просрочено: ' . esc_html( zl_task_date_label( $t['due'] ) ) . '</span>';
	if ( 0 === $d ) return '<span class="tp-due is-soon">срок сегодня</span>';
	if ( 1 === $d ) return '<span class="tp-due is-soon">срок завтра</span>';
	return '<span class="tp-due' . ( $d <= 7 ? ' is-soon' : '' ) . '">до ' . esc_html( zl_task_date_label( $t['due'] ) ) . '</span>';
}

function zl_task_streak_text( $n ) {
	return $n ? 'серия ' . $n . ' дн.' : 'серии нет';
}

/**
 * Карточка задачи.
 * $uid — суффикс для уникальных id (одна задача может выводиться несколько раз).
 * $goal_names — [term_id => name], показываются в режиме «Сроки».
 */
function zl_task_card( $t, $uid, $goal_names = array() ) {
	$id      = $t['id'];
	$more    = 'tp-more-' . $id . '-' . $uid;
	$cls     = 'tp-card is-' . $t['status'] . ( $t['done'] ? ' is-done' : '' ) . ( $t['pin'] ? ' is-pin' : '' );
	$today   = zl_task_today();
	$labels  = zl_task_status_labels();
	$on_today = ! empty( $t['marks'][ $today ] );
	ob_start();
	?>
	<article class="<?php echo esc_attr( $cls ); ?>" data-id="<?php echo $id; ?>" data-status="<?php echo esc_attr( $t['status'] ); ?>" data-title="<?php echo esc_attr( mb_strtolower( $t['title'] ) ); ?>">
		<div class="tp-card__row">
			<button type="button" class="tp-card__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $more ); ?>">
				<span class="tp-card__title"><?php echo esc_html( $t['title'] ); ?></span>
			</button>
			<?php if ( null !== $t['cur'] ) : ?>
				<span class="tp-card__num"><b data-f="cur"><?php echo zl_task_num( $t['cur'] ); ?></b><?php echo ( null !== $t['target'] ? '/' . zl_task_num( $t['target'] ) : '' ) . esc_html( $t['unit'] ); ?><?php if ( null !== $t['pct'] ) : ?><em data-f="pct"><?php echo $t['pct']; ?>%</em><?php endif; ?></span>
			<?php endif; ?>
			<?php if ( 'repit' === $t['type'] && ! $t['done'] ) : ?>
				<?php if ( $t['tracker'] ) : ?>
					<button type="button" class="tp-plus" data-do="today" aria-pressed="<?php echo $on_today ? 'true' : 'false'; ?>" aria-label="Отметить сегодня"><i aria-hidden="true"></i></button>
				<?php else : ?>
					<button type="button" class="tp-plus" data-do="repit" aria-label="Добавить повтор">+1</button>
				<?php endif; ?>
			<?php endif; ?>
			<span class="tp-card__chev icon-arrow-down" aria-hidden="true"></span>
		</div>

		<?php if ( null !== $t['pct'] ) : ?>
			<div class="tp-bar"><i data-f="bar" style="width:<?php echo $t['pct']; ?>%"></i></div>
		<?php endif; ?>

		<?php
		$meta = array();
		if ( $due = zl_task_due_html( $t ) ) $meta[] = $due;
		if ( $t['tracker'] && ! $t['done'] ) {
			$meta[] = '<span><span data-f="week">' . $t['week'] . '/' . $t['norma'] . '</span> за неделю</span>';
			$meta[] = '<span data-f="streak">' . zl_task_streak_text( $t['streak'] ) . '</span>';
		}
		if ( $t['kids'] ) $meta[] = '<span>подзадач: ' . count( $t['kids'] ) . '</span>';
		if ( 'pause' === $t['status'] && ! $t['done'] ) $meta[] = '<span>в ожидании</span>';
		if ( $t['done'] && $t['finished'] ) $meta[] = '<span>готово ' . esc_html( zl_task_date_label( $t['finished'] ) ) . '</span>';
		if ( $goal_names && $t['parent'] ) $meta[] = '<span class="tp-goaltag">в задаче «' . esc_html( get_the_title( $t['parent'] ) ) . '»</span>';
		foreach ( $goal_names ? $t['goals'] : array() as $gid ) {
			if ( isset( $goal_names[ $gid ] ) ) $meta[] = '<span class="tp-goaltag">' . esc_html( $goal_names[ $gid ] ) . '</span>';
		}
		if ( $meta ) echo '<div class="tp-meta">' . implode( '', $meta ) . '</div>';
		?>

		<div class="tp-card__more" id="<?php echo esc_attr( $more ); ?>" hidden>
			<?php zl_task_actions( $t ); ?>
			<?php zl_task_steps( $t ); ?>

			<?php $desc = get_field( 'desc', $id ); if ( $desc ) : ?>
				<div class="tp-desc"><?php echo $desc; ?></div>
			<?php endif; ?>

			<?php if ( $t['kids'] ) : ?>
				<div class="tp-kids">
					<?php foreach ( zl_task_sort( $t['kids'] ) as $k ) : ?>
						<a class="tp-kid<?php echo $k['done'] ? ' is-done' : ''; ?>" href="<?php echo esc_url( $k['url'] ); ?>"><i aria-hidden="true"></i><?php echo esc_html( $k['title'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="tp-card__foot">
				<div class="tp-seg" role="group" aria-label="Статус">
					<?php foreach ( $labels as $v => $l ) : ?>
						<button type="button" data-do="status" data-value="<?php echo $v; ?>" aria-pressed="<?php echo $t['status'] === $v ? 'true' : 'false'; ?>"><?php echo $l; ?></button>
					<?php endforeach; ?>
				</div>
				<div class="tp-links">
					<button type="button" class="tp-link" data-do="pin" aria-pressed="<?php echo $t['pin'] ? 'true' : 'false'; ?>"><?php echo $t['pin'] ? 'Открепить' : 'Закрепить'; ?></button>
					<a class="tp-link" href="<?php echo esc_url( $t['url'] ); ?>">Открыть</a>
					<a class="tp-link" href="<?php echo esc_url( $t['edit'] ); ?>">Изменить</a>
				</div>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/** Быстрые действия: повтор / сумма */
function zl_task_actions( $t ) {
	if ( $t['done'] ) return;
	if ( 'summ' === $t['type'] ) : ?>
		<div class="tp-actions">
			<input type="text" class="tp-input" inputmode="decimal" placeholder="Сумма, ₽" aria-label="Сумма">
			<button type="button" class="button tp-btn" data-do="summ">Добавить</button>
		</div>
	<?php elseif ( 'repit' === $t['type'] && ! $t['tracker'] ) : ?>
		<div class="tp-actions">
			<button type="button" class="button tp-btn" data-do="repit">Добавить повтор</button>
		</div>
	<?php endif;
}

/** Чек-лист пунктов с переключением */
function zl_task_steps( $t ) {
	if ( ! $t['show_steps'] || ! $t['steps'] ) return; ?>
	<div class="tp-steps">
		<div class="tp-steps__t"><?php echo esc_html( $t['steps_t'] ); ?></div>
		<?php foreach ( $t['steps'] as $i => $s ) : ?>
			<button type="button" class="tp-step<?php echo $s['d'] ? ' is-on' : ''; ?>" data-do="step" data-index="<?php echo $i; ?>" role="checkbox" aria-checked="<?php echo $s['d'] ? 'true' : 'false'; ?>"><i aria-hidden="true"></i><span><?php echo nl2br( esc_html( $s['t'] ) ); ?></span></button>
		<?php endforeach; ?>
	</div>
	<?php
}

/** Полоса дней привычки (14 дней, на телефоне видно 7) */
function zl_task_days( $t, $n = 14 ) {
	$today = zl_task_today();
	$out   = '<div class="tp-days">';
	for ( $i = $n - 1; $i >= 0; $i-- ) {
		$d    = zl_task_shift( $today, -$i );
		$on   = ! empty( $t['marks'][ $d ] );
		$wd   = (int) gmdate( 'N', zl_task_ts( $d ) );
		$cls  = 'tp-day' . ( $on ? ' is-on' : '' ) . ( 0 === $i ? ' is-today' : '' ) . ( $wd > 5 ? ' is-we' : '' );
		$out .= '<button type="button" class="' . $cls . '" data-do="day" data-date="' . $d . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '" aria-label="' . esc_attr( zl_task_wd( $d ) . ', ' . zl_task_date_label( $d, true ) ) . '"><small>' . zl_task_wd( $d ) . '</small><b>' . (int) gmdate( 'j', zl_task_ts( $d ) ) . '</b></button>';
	}
	return $out . '</div>';
}

/**
 * Сетка «неделя = колонка» за $weeks недель.
 * $values — [Y-m-d => число]; $interactive — кнопки для отметок привычки.
 */
function zl_task_heat( $values, $weeks = 26, $interactive = false ) {
	$today  = zl_task_today();
	$start  = zl_task_shift( zl_task_week_start( $today ), -7 * ( $weeks - 1 ) );
	$max    = $values ? max( $values ) : 0;
	$months = array( 1 => 'янв', 'фев', 'мар', 'апр', 'май', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек' );
	$out    = '<div class="tp-heat' . ( $interactive ? ' is-interactive' : '' ) . '"><span class="tp-heat__labels" aria-hidden="true"><i></i><i>пн</i><i></i><i>ср</i><i></i><i>пт</i><i></i><i></i></span>';
	$prev_m = null;
	for ( $w = 0; $w < $weeks; $w++ ) {
		$ws  = zl_task_shift( $start, 7 * $w );
		$m   = (int) gmdate( 'n', zl_task_ts( $ws ) );
		$show = $m !== $prev_m && ( $w > 0 || (int) gmdate( 'n', zl_task_ts( zl_task_shift( $ws, 7 ) ) ) === $m );
		$out .= '<div class="tp-heat__col"><span class="tp-heat__m">' . ( $show ? $months[ $m ] : '' ) . '</span>';
		$prev_m = $m;
		for ( $d = 0; $d < 7; $d++ ) {
			$day = zl_task_shift( $ws, $d );
			$v   = isset( $values[ $day ] ) ? $values[ $day ] : 0;
			$lvl = ! $v ? 0 : ( $max <= 1 ? 4 : min( 4, (int) ceil( $v * 4 / $max ) ) );
			$lab = zl_task_wd( $day ) . ', ' . zl_task_date_label( $day, true );
			$cls = 'tp-heat__c ' . ( $interactive ? ( $v ? 'is-on' : '' ) : 'l' . $lvl ) . ( $day === $today ? ' is-today' : '' );
			if ( $day > $today ) {
				$out .= '<span class="tp-heat__c is-future"></span>';
			} elseif ( $interactive ) {
				$out .= '<button type="button" class="' . $cls . ' tp-day" data-do="day" data-date="' . $day . '" aria-pressed="' . ( $v ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $lab ) . '" title="' . esc_attr( $lab ) . '"></button>';
			} else {
				$out .= '<span class="' . $cls . '" title="' . esc_attr( $lab . ': ' . $v ) . '"></span>';
			}
		}
		$out .= '</div>';
	}
	return $out . '</div>';
}

/** Текст записи журнала */
function zl_task_log_text( $e, $unit = '' ) {
	$labels = zl_task_status_labels();
	switch ( $e['a'] ) {
		case 'repit':  return 'отметка +1';
		case 'summ':   return ( $e['v'] > 0 ? '+' : '−' ) . zl_task_num( abs( $e['v'] ) ) . ' ₽';
		case 'step':   return $e['v'] > 0 ? ( $e['v'] > 1 ? 'выполнено пунктов: ' . (int) $e['v'] : 'пункт выполнен' ) : 'пункт снят';
		case 'status': return 'статус: ' . ( isset( $labels[ $e['v'] ] ) ? mb_strtolower( $labels[ $e['v'] ] ) : $e['v'] );
		case 'create': return 'задача создана';
		case 'adjust': return 'изменено вручную: ' . $e['v'];
	}
	return $e['a'];
}
