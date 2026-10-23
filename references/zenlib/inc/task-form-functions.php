<?php
/* Форма задачи — общие функции (page-new-task.php, page-edit-task.php, single-task.php) */

if ( ! defined( 'ABSPATH' ) ) exit;

function zl_tf_keys() {
	return array(
		'done'       => 'field_6984e77308854',
		'goals'      => 'field_6982079f0d638',
		'parent'     => 'field_6983f878d87b1',
		'status'     => 'field_682d1caf3ef91',
		'srok'       => 'field_68f3a1c2d4e01',
		'pin'        => 'field_6983f5713e584',
		'goal'       => 'field_682b52164d758',
		'tracker'    => 'field_69774456fdfee',
		'norma'      => 'field_68f3a1c2d4e02',
		'goalRepit'  => 'field_6976b8368dde9',
		'countRepit' => 'field_6976b986b2f21',
		'countSumm'  => 'field_6976b8998ddea',
		'goalSumm'   => 'field_682d20868f40b',
		'showSteps'  => 'field_6976c0b219458',
		'stepsTitle' => 'field_6976f730fdbbd',
		'steps'      => 'field_682ba54b927e2',
		'stepDone'   => 'field_682d1da2f93b0',
		'stepText'   => 'field_682ba572927e3',
		'desc'       => 'field_682b55ad062cb',
		'rezultat'   => 'field_6983e63093f47',
	);
}

function zl_tf_nums() {
	return array( 'goalRepit', 'countRepit', 'countSumm', 'goalSumm' );
}

function zl_tf_choices() {
	static $c = null;
	if ( null !== $c ) return $c;
	$k   = zl_tf_keys();
	$get = function ( $key, $fallback ) {
		$f   = function_exists( 'acf_get_field' ) ? acf_get_field( $key ) : false;
		$src = ( $f && ! empty( $f['choices'] ) ) ? $f['choices'] : $fallback;
		$out = array();
		foreach ( $src as $v => $l ) {
			$out[] = array( 'v' => (string) $v, 'l' => trim( wp_strip_all_tags( $l ) ) );
		}
		return $out;
	};
	$c = array(
		'goal'   => $get( $k['goal'], array( 'no' => 'Нет конкретной цели', 'repit' => 'Счетчик повторов/дней', 'summ' => 'Счетчик суммы', 'list' => 'Список пунктов' ) ),
		'status' => $get( $k['status'], array( 'active' => 'Активная', 'pause' => 'В ожидании', 'finish' => 'Завершено' ) ),
		'goals'  => array(),
	);
	foreach ( zl_task_goals() as $t ) {
		$c['goals'][] = array( 'v' => (string) $t->term_id, 'l' => $t->name );
	}
	return $c;
}

/* Задачи для «Родительская задача»: дерево без $exclude и его потомков */
function zl_tf_parent_options( $exclude = 0 ) {
	$posts = get_posts( array(
		'post_type'      => 'task',
		'post_status'    => array( 'publish', 'private' ),
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	) );
	$ids  = array_flip( wp_list_pluck( $posts, 'ID' ) );
	$kids = array();
	foreach ( $posts as $p ) {
		$kids[ isset( $ids[ $p->post_parent ] ) ? (int) $p->post_parent : 0 ][] = $p;
	}
	$out  = array();
	$walk = function ( $pid, $depth ) use ( &$walk, &$out, $kids, $exclude ) {
		if ( empty( $kids[ $pid ] ) ) return;
		foreach ( $kids[ $pid ] as $p ) {
			if ( (int) $p->ID === (int) $exclude ) continue;
			$out[] = array( 'v' => (string) $p->ID, 'l' => str_repeat( '— ', $depth ) . ( '' !== $p->post_title ? $p->post_title : '(без названия)' ) );
			$walk( (int) $p->ID, $depth + 1 );
		}
	};
	$walk( 0, 0 );
	return $out;
}

function zl_tf_default_state() {
	return array(
		'title'      => '',
		'done'       => false,
		'desc'       => '',
		'rezultat'   => '',
		'goal'       => 'no',
		'tracker'    => true,
		'norma'      => 7,
		'goalRepit'  => '',
		'countRepit' => '',
		'countSumm'  => '',
		'goalSumm'   => '',
		'showSteps'  => false,
		'stepsTitle' => 'Этапы выполнения',
		'steps'      => array( array( 'text' => '', 'done' => false ) ),
		'status'     => 'active',
		'srok'       => '',
		'pin'        => false,
		'goals'      => array(),
		'parent'     => '',
	);
}

function zl_tf_html( $v ) {
	$v = trim( (string) $v );
	$v = current_user_can( 'unfiltered_html' ) ? $v : wp_kses_post( $v );
	$empty = '' === trim( wp_strip_all_tags( str_replace( '&nbsp;', ' ', $v ) ) ) && ! preg_match( '/<(img|iframe|video|table|hr)\b/i', $v );
	return $empty ? '' : $v;
}

function zl_tf_clean_state( $r ) {
	$r   = is_array( $r ) ? $r : array();
	$s   = zl_tf_default_state();
	$c   = zl_tf_choices();
	$str = function ( $n ) use ( $r ) {
		return isset( $r[ $n ] ) && is_scalar( $r[ $n ] ) ? (string) $r[ $n ] : '';
	};

	$s['title'] = trim( sanitize_text_field( $str( 'title' ) ) );
	foreach ( array( 'done', 'tracker', 'showSteps', 'pin' ) as $n ) {
		$s[ $n ] = ! empty( $r[ $n ] );
	}
	foreach ( array( 'desc', 'rezultat' ) as $n ) {
		$s[ $n ] = zl_tf_html( $str( $n ) );
	}
	foreach ( array( 'goal', 'status' ) as $n ) {
		if ( in_array( $str( $n ), wp_list_pluck( $c[ $n ], 'v' ), true ) ) $s[ $n ] = $str( $n );
	}
	if ( is_numeric( $str( 'norma' ) ) ) $s['norma'] = max( 1, min( 7, (int) $str( 'norma' ) ) );
	foreach ( zl_tf_nums() as $n ) {
		$v       = str_replace( array( ',', ' ', "\u{00A0}" ), array( '.', '', '' ), $str( $n ) );
		$s[ $n ] = is_numeric( $v ) ? (string) ( 0 + $v ) : '';
	}
	$s['stepsTitle'] = trim( sanitize_text_field( $str( 'stepsTitle' ) ) );

	$steps = array();
	foreach ( ( isset( $r['steps'] ) && is_array( $r['steps'] ) ) ? $r['steps'] : array() as $t ) {
		if ( ! is_array( $t ) ) continue;
		$steps[] = array(
			'text' => trim( sanitize_textarea_field( isset( $t['text'] ) && is_scalar( $t['text'] ) ? (string) $t['text'] : '' ) ),
			'done' => ! empty( $t['done'] ),
		);
	}
	if ( $steps ) $s['steps'] = $steps;

	$s['srok'] = zl_task_ymd( $str( 'srok' ) );
	$goals     = array();
	foreach ( ( isset( $r['goals'] ) && is_array( $r['goals'] ) ) ? $r['goals'] : array() as $g ) {
		$g = is_scalar( $g ) ? trim( sanitize_text_field( (string) $g ) ) : '';
		if ( '' !== $g ) $goals[] = $g;
	}
	$s['goals']  = array_values( array_unique( $goals ) );
	$parent      = absint( $str( 'parent' ) );
	$s['parent'] = $parent ? (string) $parent : '';
	return $s;
}

function zl_tf_load_state( $id ) {
	$s   = zl_tf_default_state();
	$m   = function ( $n ) use ( $id ) {
		return get_post_meta( $id, $n, true );
	};
	$has = function ( $n ) use ( $id ) {
		return metadata_exists( 'post', $id, $n ) && '' !== (string) get_post_meta( $id, $n, true );
	};
	$t = zl_task_get( $id );

	$s['title']      = get_post_field( 'post_title', $id );
	$s['done']       = (bool) $m( 'sdelano' );
	$s['desc']       = zl_tf_html( wpautop( (string) $m( 'desc' ) ) );
	$s['rezultat']   = zl_tf_html( wpautop( (string) $m( 'rezultat' ) ) );
	$s['goal']       = $t['type'];
	$s['tracker']    = $has( 'tracker' ) ? (bool) $m( 'tracker' ) : true;
	$s['norma']      = $t['norma'];
	$s['goalRepit']  = (string) $m( 'goal_repit' );
	$s['countRepit'] = (string) $m( 'count_repit' );
	$s['countSumm']  = (string) $m( 'count_summ' );
	$s['goalSumm']   = (string) $m( 'goal_summ' );
	$s['showSteps']  = (bool) $m( 'show_steps' );
	if ( metadata_exists( 'post', $id, 'steps_title' ) ) $s['stepsTitle'] = (string) $m( 'steps_title' );
	if ( $t['steps'] ) {
		$s['steps'] = array();
		foreach ( $t['steps'] as $st ) {
			$s['steps'][] = array( 'text' => $st['t'], 'done' => $st['d'] );
		}
	}
	$s['status'] = $t['status'];
	$s['srok']   = $t['due'];
	$s['pin']    = $t['pin'];
	$s['goals']  = array_map( 'strval', $t['goals'] );
	$s['parent'] = $t['parent'] ? (string) $t['parent'] : '';
	return zl_tf_clean_state( $s );
}

function zl_tf_save_steps( $s, $id ) {
	$k    = zl_tf_keys();
	$rows = array();
	foreach ( $s['steps'] as $t ) {
		if ( '' === $t['text'] ) continue;
		$rows[] = array( $k['stepDone'] => $t['done'] ? 1 : 0, $k['stepText'] => $t['text'] );
	}
	update_field( $k['steps'], $rows, $id );
}

/* Сохранение. $post_id = 0 — новая задача; $mode: full | steps. Возвращает ID или WP_Error */
function zl_tf_save( $s, $post_id = 0, $mode = 'full' ) {
	$k = zl_tf_keys();
	if ( $post_id ) zl_task_before_save( $post_id );

	if ( 'steps' === $mode ) {
		zl_tf_save_steps( $s, $post_id );
		zl_task_after_save( $post_id );
		return $post_id;
	}

	$parent = (int) $s['parent'];
	if ( $parent && ! in_array( (string) $parent, wp_list_pluck( zl_tf_parent_options( $post_id ), 'v' ), true ) ) $parent = 0;

	if ( ! $post_id ) {
		$post_id = wp_insert_post( wp_slash( array(
			'post_type'   => 'task',
			'post_status' => 'publish',
			'post_title'  => $s['title'],
			'post_parent' => $parent,
		) ), true );
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return new WP_Error( 'zl_tf_insert', 'Не удалось сохранить задачу. Попробуй ещё раз.' );
		}
	} elseif ( $s['title'] !== get_post_field( 'post_title', $post_id ) || $parent !== (int) get_post_field( 'post_parent', $post_id ) ) {
		wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_title' => $s['title'], 'post_parent' => $parent ) ) );
	}

	update_field( $k['done'], $s['done'] ? 1 : 0, $post_id );
	update_field( $k['status'], $s['status'], $post_id );
	update_field( $k['srok'], $s['srok'] ? str_replace( '-', '', $s['srok'] ) : '', $post_id );
	update_field( $k['pin'], $s['pin'] ? 1 : 0, $post_id );
	update_field( $k['parent'], $parent ? $parent : '', $post_id );
	update_field( $k['goal'], $s['goal'], $post_id );

	if ( 'repit' === $s['goal'] ) {
		update_field( $k['tracker'], $s['tracker'] ? 1 : 0, $post_id );
		if ( $s['tracker'] ) update_field( $k['norma'], $s['norma'], $post_id );
		update_field( $k['goalRepit'], $s['goalRepit'], $post_id );
		update_field( $k['countRepit'], $s['countRepit'], $post_id );
	} elseif ( 'summ' === $s['goal'] ) {
		update_field( $k['countSumm'], $s['countSumm'], $post_id );
		update_field( $k['goalSumm'], $s['goalSumm'], $post_id );
	}
	if ( 'list' !== $s['goal'] ) update_field( $k['showSteps'], $s['showSteps'] ? 1 : 0, $post_id );
	if ( 'list' === $s['goal'] || $s['showSteps'] ) {
		update_field( $k['stepsTitle'], $s['stepsTitle'], $post_id );
		zl_tf_save_steps( $s, $post_id );
	}

	update_field( $k['desc'], $s['desc'], $post_id );
	update_field( $k['rezultat'], $s['rezultat'], $post_id );

	/* цели (новые названия создаются как термины) */
	$tax     = get_taxonomy( 'goal' );
	$can_add = $tax && current_user_can( $tax->cap->manage_terms );
	$terms   = array();
	foreach ( $s['goals'] as $g ) {
		if ( ctype_digit( $g ) && term_exists( (int) $g, 'goal' ) ) {
			$terms[] = (int) $g;
			continue;
		}
		$ex = term_exists( $g, 'goal' );
		if ( ! $ex && $can_add ) $ex = wp_insert_term( $g, 'goal' );
		if ( $ex && ! is_wp_error( $ex ) ) $terms[] = (int) ( is_array( $ex ) ? $ex['term_id'] : $ex );
	}
	$terms = array_values( array_unique( $terms ) );
	wp_set_object_terms( $post_id, $terms, 'goal' );
	update_field( $k['goals'], $terms, $post_id );

	zl_task_after_save( $post_id );
	return $post_id;
}

/* Обработка POST. Возвращает array( error, posted_state ) или делает редирект */
function zl_tf_handle_post( $post_id = 0, $mode = 'full' ) {
	if ( ! is_user_logged_in() || ! isset( $_POST['tf_nonce'] ) ) return array( '', null );

	$raw = json_decode( wp_unslash( isset( $_POST['tf_data'] ) ? $_POST['tf_data'] : '' ), true );
	if ( ! is_array( $raw ) ) return array( 'Не удалось прочитать данные формы.', null );
	$s = zl_tf_clean_state( $raw );

	if ( ! wp_verify_nonce( sanitize_key( $_POST['tf_nonce'] ), 'zl_tf_' . $mode . '_' . (int) $post_id ) ) {
		return array( 'Сессия устарела — нажми «Сохранить» ещё раз.', $s );
	}
	if ( $post_id && ( 'task' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) ) {
		return array( 'Недостаточно прав для редактирования задачи.', $s );
	}
	if ( ! $post_id && ! current_user_can( 'edit_posts' ) ) {
		return array( 'Недостаточно прав для создания задачи.', $s );
	}
	if ( 'full' === $mode && '' === $s['title'] ) {
		return array( 'Не заполнено название задачи.', $s );
	}

	$res = zl_tf_save( $s, $post_id, $mode );
	if ( is_wp_error( $res ) ) return array( $res->get_error_message(), $s );

	wp_safe_redirect( get_permalink( $res ) );
	exit;
}
