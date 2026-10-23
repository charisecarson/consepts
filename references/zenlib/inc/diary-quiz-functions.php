<?php
/* Квиз дневника — общие функции (page-new-diary.php, single-diary.php) */

if ( ! defined( 'ABSPATH' ) ) exit;

function dq_keys() {
	return array(
		'type'        => 'field_6834b0edb18af',
		'cpDone'      => 'field_6991f8e36e167',
		'cpNotDone'   => 'field_6991f9246e168',
		'cpSummary'   => 'field_6991fa3b6e16c',
		'cpPlan'      => 'field_6991fa536e16d',
		'eventWhat'   => 'field_6834b11a7720e',
		'eventText'   => 'field_698e36727b761',
		'daily'       => 'field_697fdc11b3129',
		'dailyTotal'  => 'field_697ff6925c8a3',
		'utro'        => 'field_697fdc34b312a',
		'den'         => 'field_697fdcf7b312c',
		'vecher'      => 'field_697fdc8cb312b',
		'plan'        => 'field_68350fcca425a',
		'todo'        => 'field_697e2f2c289d3',
		'todoList'    => 'field_697e2f2c289d3_field_6846e863612cb',
		'done'        => 'field_69f25223050a8',
		'mens'        => 'field_68350bd80fb22',
		'sleep'       => 'field_68350b950fb21',
		'rezhim'      => 'field_6978dbb395acd',
		'pitanie'     => 'field_698236e1d0cde',
		'appetit'     => 'field_698236ead0cdf',
		'chtoEla'     => 'field_69823714d0ce0',
		'fizra'       => 'field_68350c6f0fb24',
		'rabota'      => 'field_68350c030fb23',
		'prod'        => 'field_69217ad6089ea',
		'obyom'       => 'field_69217aa4089e9',
		'nastroenie'  => 'field_69700bb318fd8',
		'trevozhnost' => 'field_69700edafe434',
		'energiya'    => 'field_69700bdd18fd9',
		'skorost'     => 'field_698323da623c8',
		'reshenij'    => 'field_6978dc3b95ace',
		'manii'       => 'field_68350a250fb1f',
		'norm'        => 'field_68cc3f0cad8c6',
		'depr'        => 'field_68350aed0fb20',
		'maniya'      => 'field_682ceb175d4b5',
		'depressiya'  => 'field_682ceb365d4b6',
		'triggery'    => 'field_69700d9fba801',
		'selfhelp'    => 'field_697bb2a51ef91',
		'oczenka'     => 'field_682ceaa95d4b4',
		'color'       => 'field_683655551bdc4',
		'words'       => 'field_695bd4995dfdf',
		'dayText'     => 'field_6834b1307720f',
	);
}

/* min, max, step, default */
function dq_ranges() {
	return array(
		'sleep'       => array( 0, 20, 0.5, 6 ),
		'nastroenie'  => array( -5, 5, 1, 0 ),
		'trevozhnost' => array( 0, 10, 1, 0 ),
		'energiya'    => array( -5, 5, 1, 0 ),
		'skorost'     => array( -5, 5, 1, 0 ),
		'reshenij'    => array( -2, 2, 1, 0 ),
		'maniya'      => array( 0, 5, 1, 0 ),
		'depressiya'  => array( 0, 5, 1, 0 ),
		'oczenka'     => array( -5, 5, 1, 0 ),
	);
}

function dq_types() {
	return array( 'zapis', 'sobytie', 'checkpoint' );
}

function dq_acf_field( $name ) {
	$k = dq_keys();
	return ( function_exists( 'acf_get_field' ) && isset( $k[ $name ] ) ) ? acf_get_field( $k[ $name ] ) : false;
}

function dq_choices() {
	static $c = null;
	if ( null !== $c ) return $c;
	$c = array();
	foreach ( array( 'type', 'utro', 'den', 'vecher', 'rezhim', 'appetit', 'chtoEla', 'fizra', 'prod', 'obyom', 'manii', 'norm', 'depr', 'triggery', 'selfhelp', 'words' ) as $n ) {
		$c[ $n ] = array();
		$f = dq_acf_field( $n );
		if ( $f && ! empty( $f['choices'] ) ) {
			foreach ( $f['choices'] as $v => $l ) {
				$c[ $n ][] = array( 'v' => (string) $v, 'l' => trim( wp_strip_all_tags( $l ) ) );
			}
		}
	}
	return $c;
}

function dq_hint( $name ) {
	$f = dq_acf_field( $name );
	return ( $f && ! empty( $f['instructions'] ) ) ? trim( wp_strip_all_tags( $f['instructions'] ) ) : '';
}

function dq_default_state() {
	return array(
		'type'        => 'zapis',
		'title'       => '',
		'daily'       => array( 'utro' => array(), 'den' => array(), 'vecher' => array() ),
		'list'        => array( array( 'title' => '', 'tasks' => array( array( 'text' => '', 'done' => false, 'prior' => false ) ) ) ),
		'done'        => array( array( 'title' => 'Разное', 'tasks' => array( array( 'text' => '', 'done' => false, 'prior' => false ) ) ) ),
		'mens'        => false,
		'sleep'       => 6,
		'rezhim'      => 'normal',
		'appetit'     => '0',
		'chtoEla'     => '0',
		'fizra'       => array(),
		'prod'        => 'didnt',
		'obyom'       => 'didnt',
		'nastroenie'  => 0,
		'trevozhnost' => 0,
		'energiya'    => 0,
		'skorost'     => 0,
		'reshenij'    => 0,
		'manii'       => array(),
		'norm'        => array(),
		'depr'        => array(),
		'maniya'      => 0,
		'depressiya'  => 0,
		'triggery'    => array(),
		'selfhelp'    => array(),
		'oczenka'     => 0,
		'color'       => '',
		'words'       => array(),
		'dayText'     => '',
		'eventWhat'   => '',
		'eventText'   => '',
		'cpDone'      => '',
		'cpNotDone'   => '',
		'cpSummary'   => '',
		'cpPlan'      => '',
	);
}

function dq_clean_state( $r ) {
	$r = is_array( $r ) ? $r : array();
	$s = dq_default_state();
	$c = dq_choices();

	$many = function ( $v, $allowed = null ) {
		$out = array();
		foreach ( (array) $v as $x ) {
			if ( ! is_scalar( $x ) ) continue;
			$x = trim( sanitize_text_field( (string) $x ) );
			if ( '' === $x ) continue;
			if ( null !== $allowed && ! in_array( $x, $allowed, true ) ) continue;
			$out[] = $x;
		}
		return array_values( array_unique( $out ) );
	};
	$one = function ( $n ) use ( $r, $c, $s ) {
		$v = isset( $r[ $n ] ) && is_scalar( $r[ $n ] ) ? (string) $r[ $n ] : '';
		return in_array( $v, wp_list_pluck( $c[ $n ], 'v' ), true ) ? $v : $s[ $n ];
	};
	$txt = function ( $n ) use ( $r ) {
		return isset( $r[ $n ] ) && is_scalar( $r[ $n ] ) ? trim( sanitize_textarea_field( (string) $r[ $n ] ) ) : '';
	};
	$html = function ( $n ) use ( $r ) {
		$v = isset( $r[ $n ] ) && is_scalar( $r[ $n ] ) ? trim( wp_kses_post( (string) $r[ $n ] ) ) : '';
		return '' === trim( wp_strip_all_tags( str_replace( '&nbsp;', ' ', $v ) ) ) ? '' : $v;
	};
	$sections = function ( $n ) use ( $r, $s ) {
		$out = array();
		foreach ( (array) ( isset( $r[ $n ] ) ? $r[ $n ] : array() ) as $sec ) {
			if ( ! is_array( $sec ) ) continue;
			$tasks = array();
			foreach ( (array) ( isset( $sec['tasks'] ) ? $sec['tasks'] : array() ) as $t ) {
				if ( ! is_array( $t ) ) continue;
				$tasks[] = array(
					'text'  => trim( sanitize_textarea_field( (string) ( isset( $t['text'] ) ? $t['text'] : '' ) ) ),
					'done'  => ! empty( $t['done'] ),
					'prior' => ! empty( $t['prior'] ),
				);
			}
			$out[] = array( 'title' => sanitize_text_field( (string) ( isset( $sec['title'] ) ? $sec['title'] : '' ) ), 'tasks' => $tasks );
		}
		return $out ? $out : $s[ $n ];
	};

	$s['type']  = ( isset( $r['type'] ) && in_array( $r['type'], dq_types(), true ) ) ? $r['type'] : 'zapis';
	$s['title'] = isset( $r['title'] ) && is_scalar( $r['title'] ) ? trim( sanitize_text_field( (string) $r['title'] ) ) : '';

	foreach ( array( 'utro', 'den', 'vecher' ) as $p ) {
		$s['daily'][ $p ] = $many( isset( $r['daily'][ $p ] ) ? $r['daily'][ $p ] : array(), wp_list_pluck( $c[ $p ], 'v' ) );
	}
	$s['list'] = $sections( 'list' );
	$s['done'] = $sections( 'done' );

	foreach ( dq_ranges() as $n => $p ) {
		$v = isset( $r[ $n ] ) && is_numeric( $r[ $n ] ) ? (float) $r[ $n ] : $p[3];
		$v = round( max( $p[0], min( $p[1], $v ) ) / $p[2] ) * $p[2];
		$s[ $n ] = ( floor( $v ) == $v ) ? (int) $v : $v;
	}

	$s['mens'] = ! empty( $r['mens'] );
	foreach ( array( 'rezhim', 'appetit', 'chtoEla', 'prod', 'obyom' ) as $n ) {
		$s[ $n ] = $one( $n );
	}
	foreach ( array( 'fizra', 'manii', 'norm', 'depr', 'triggery', 'selfhelp', 'words' ) as $n ) {
		$s[ $n ] = $many( isset( $r[ $n ] ) ? $r[ $n ] : array() );
	}
	$color      = isset( $r['color'] ) && is_scalar( $r['color'] ) ? sanitize_hex_color( (string) $r['color'] ) : '';
	$s['color'] = $color ? $color : '';

	$s['eventWhat'] = isset( $r['eventWhat'] ) && is_scalar( $r['eventWhat'] ) ? trim( sanitize_text_field( (string) $r['eventWhat'] ) ) : '';
	foreach ( array( 'dayText', 'eventText', 'cpDone', 'cpPlan', 'cpNotDone', 'cpSummary' ) as $n ) {
		$s[ $n ] = $html( $n );
	}
	return $s;
}

function dq_load_state( $pid ) {
	$k = dq_keys();
	$s = dq_default_state();
	$g = function ( $n, $fmt = false ) use ( $k, $pid ) {
		return get_field( $k[ $n ], $pid, $fmt );
	};
	$rich = function ( $v ) {
		$v = is_string( $v ) ? trim( $v ) : '';
		return '' === $v ? '' : wp_kses_post( wpautop( $v ) );
	};
	$sec = function ( $rows, $text_key ) {
		$out = array();
		if ( ! is_array( $rows ) ) return $out;
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) continue;
			$tasks = array();
			if ( ! empty( $row['zadacha_list'] ) && is_array( $row['zadacha_list'] ) ) {
				foreach ( $row['zadacha_list'] as $t ) {
					$tasks[] = array(
						'text'  => (string) ( isset( $t[ $text_key ] ) ? $t[ $text_key ] : '' ),
						'done'  => ! empty( $t['status'] ),
						'prior' => ! empty( $t['prior'] ),
					);
				}
			}
			$out[] = array( 'title' => (string) ( isset( $row['zagolovok'] ) ? $row['zagolovok'] : '' ), 'tasks' => $tasks );
		}
		return $out;
	};

	$type      = (string) $g( 'type' );
	$s['type'] = in_array( $type, dq_types(), true ) ? $type : 'zapis';
	$s['title'] = get_post_field( 'post_title', $pid );

	$ez = $g( 'daily', true );
	if ( is_array( $ez ) ) {
		foreach ( array( 'utro', 'den', 'vecher' ) as $p ) {
			$s['daily'][ $p ] = ( isset( $ez[ $p ] ) && is_array( $ez[ $p ] ) ) ? array_map( 'strval', $ez[ $p ] ) : array();
		}
	}
	$l = $sec( get_field( 'list', $pid ), 'zadacha' );
	if ( $l ) $s['list'] = $l;
	$l = $sec( $g( 'done', true ), 'zadacha_2' );
	if ( $l ) $s['done'] = $l;

	foreach ( dq_ranges() as $n => $p ) {
		$v = $g( $n );
		if ( is_numeric( $v ) ) $s[ $n ] = $v + 0;
	}
	$s['mens'] = (bool) $g( 'mens' );
	$v = (string) $g( 'rezhim' );
	if ( '' !== $v ) $s['rezhim'] = $v;

	$pit = $g( 'pitanie', true );
	if ( is_array( $pit ) ) {
		if ( isset( $pit['appetit'] ) && '' !== (string) $pit['appetit'] ) $s['appetit'] = (string) $pit['appetit'];
		if ( isset( $pit['chto_ela'] ) && '' !== (string) $pit['chto_ela'] ) $s['chtoEla'] = (string) $pit['chto_ela'];
	}
	$rab = $g( 'rabota', true );
	if ( is_array( $rab ) ) {
		if ( ! empty( $rab['produktivnost'] ) ) $s['prod'] = (string) $rab['produktivnost'];
		if ( ! empty( $rab['obyom_raboty'] ) ) $s['obyom'] = (string) $rab['obyom_raboty'];
	}
	foreach ( array( 'fizra', 'manii', 'norm', 'depr', 'triggery', 'selfhelp', 'words' ) as $n ) {
		$v       = $g( $n );
		$s[ $n ] = is_array( $v ) ? $v : ( ( is_string( $v ) && '' !== $v ) ? array( $v ) : array() );
	}
	$s['color']     = (string) $g( 'color' );
	$s['eventWhat'] = (string) $g( 'eventWhat' );
	$s['dayText']   = $rich( $g( 'dayText' ) );
	$s['eventText'] = $rich( $g( 'eventText' ) );
	$s['cpDone']    = $rich( $g( 'cpDone' ) );
	$s['cpPlan']    = $rich( $g( 'cpPlan' ) );
	$s['cpNotDone'] = $rich( $g( 'cpNotDone' ) );
	$s['cpSummary'] = $rich( $g( 'cpSummary' ) );

	return dq_clean_state( $s );
}

/* План последнего чекпойнта (до записи $before_id, либо самый свежий) */
function dq_prev_plan( $before_id = 0 ) {
	$args = array(
		'post_type'      => 'diary',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_key'       => 'zapis_sobytie',
		'meta_value'     => 'checkpoint',
		'orderby'        => 'date',
		'order'          => 'DESC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	if ( $before_id ) {
		$args['post__not_in'] = array( (int) $before_id );
		$args['date_query']   = array( array( 'before' => get_the_date( 'Y-m-d H:i:s', $before_id ), 'inclusive' => false ) );
	}
	$ids = get_posts( $args );
	if ( ! $ids ) return null;
	$plan = get_field( 'plan_na_sleduyushhuyu_nedelyu', $ids[0] );
	if ( empty( $plan ) ) return null;
	return array(
		'id'   => (int) $ids[0],
		'html' => wp_kses_post( $plan ),
		'edit' => home_url( '/edit_diary/?utm_postid=' . (int) $ids[0] ),
	);
}

/* Сохранение. $post_id = 0 — новая запись. Возвращает ID или WP_Error */
function dq_save( $s, $post_id = 0 ) {
	$k    = dq_keys();
	$type = $s['type'];

	if ( ! $post_id ) {
		$post_id = wp_insert_post( array(
			'post_type'   => 'diary',
			'post_status' => 'publish',
			'post_title'  => wp_date( 'j.m.Y' ),
		), true );
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return new WP_Error( 'dq_insert', 'Не удалось сохранить запись. Попробуй ещё раз.' );
		}
		if ( 'checkpoint' === $type ) {
			wp_update_post( array( 'ID' => $post_id, 'post_title' => 'Чекпоинт за неделю', 'post_name' => sanitize_title( 'Чекпоинт за неделю' ) ) );
		}
	} elseif ( '' !== $s['title'] && $s['title'] !== get_post_field( 'post_title', $post_id ) ) {
		wp_update_post( array( 'ID' => $post_id, 'post_title' => $s['title'] ) );
	}

	update_field( $k['type'], $type, $post_id );

	if ( 'sobytie' === $type ) {
		update_field( $k['eventWhat'], $s['eventWhat'], $post_id );
		update_field( $k['eventText'], $s['eventText'], $post_id );
		return $post_id;
	}

	if ( 'checkpoint' === $type ) {
		update_field( $k['cpDone'], $s['cpDone'], $post_id );
		update_field( $k['cpNotDone'], $s['cpNotDone'], $post_id );
		update_field( $k['cpSummary'], $s['cpSummary'], $post_id );
		update_field( $k['cpPlan'], $s['cpPlan'], $post_id );
		return $post_id;
	}

	/* zapis */
	$c     = dq_choices();
	$total = 0;
	$sel   = 0;
	foreach ( array( 'utro', 'den', 'vecher' ) as $p ) {
		$total += count( $c[ $p ] );
		$sel   += count( $s['daily'][ $p ] );
	}
	update_field( $k['daily'], array(
		$k['utro']       => $s['daily']['utro'],
		$k['den']        => $s['daily']['den'],
		$k['vecher']     => $s['daily']['vecher'],
		$k['dailyTotal'] => ( $total ? floor( $sel * 100 / $total ) : 0 ) . '%',
	), $post_id );

	$rows = function ( $secs, $text_key, $with_prior ) {
		$out = array();
		foreach ( $secs as $sec ) {
			$tasks = array();
			foreach ( $sec['tasks'] as $t ) {
				if ( '' === $t['text'] ) continue;
				$row = array( 'status' => $t['done'] ? 1 : 0, $text_key => $t['text'] );
				if ( $with_prior ) $row['prior'] = $t['prior'] ? 1 : 0;
				$tasks[] = $row;
			}
			if ( ! $tasks && '' === $sec['title'] ) continue;
			$out[] = array( 'zagolovok' => $sec['title'], 'zadacha_list' => $tasks );
		}
		return $out;
	};

	$list = $rows( $s['list'], 'zadacha', true );
	update_field( $k['todo'], array( $k['todoList'] => $list, 'list' => $list ), $post_id );
	update_field( $k['done'], $rows( $s['done'], 'zadacha_2', false ), $post_id );

	$all = 0;
	$ok  = 0;
	foreach ( $list as $sec ) {
		foreach ( $sec['zadacha_list'] as $t ) {
			$all++;
			if ( $t['status'] ) $ok++;
		}
	}
	update_field( $k['plan'], $all ? (int) round( $ok * 100 / $all ) : 0, $post_id );

	update_field( $k['mens'], $s['mens'] ? 1 : 0, $post_id );
	update_field( $k['rezhim'], $s['rezhim'], $post_id );
	update_field( $k['pitanie'], array( $k['appetit'] => $s['appetit'], $k['chtoEla'] => $s['chtoEla'] ), $post_id );
	update_field( $k['rabota'], array( $k['prod'] => $s['prod'], $k['obyom'] => $s['obyom'] ), $post_id );

	foreach ( array_keys( dq_ranges() ) as $n ) {
		update_field( $k[ $n ], $s[ $n ], $post_id );
	}
	foreach ( array( 'fizra', 'manii', 'norm', 'depr', 'triggery', 'selfhelp', 'words' ) as $n ) {
		update_field( $k[ $n ], $s[ $n ], $post_id );
	}
	update_field( $k['color'], $s['color'], $post_id );
	update_field( $k['dayText'], $s['dayText'], $post_id );

	return $post_id;
}

/* Обработка POST квиза. Возвращает array( error, posted_state ) или делает редирект */
function dq_handle_post( $post_id = 0 ) {
	if ( ! is_user_logged_in() || ! isset( $_POST['dq_nonce'] ) ) return array( '', null );

	$raw = json_decode( wp_unslash( isset( $_POST['dq_data'] ) ? $_POST['dq_data'] : '' ), true );
	if ( ! is_array( $raw ) ) return array( 'Не удалось прочитать данные формы.', null );

	$s = dq_clean_state( $raw );
	if ( $post_id ) {
		$type      = (string) get_field( dq_keys()['type'], $post_id, false );
		$s['type'] = in_array( $type, dq_types(), true ) ? $type : 'zapis';
	}

	if ( ! wp_verify_nonce( sanitize_key( $_POST['dq_nonce'] ), 'dq_save_diary_' . (int) $post_id ) ) {
		return array( 'Сессия устарела — нажми «Сохранить» ещё раз.', $s );
	}
	if ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) {
		return array( 'Недостаточно прав для редактирования записи.', $s );
	}
	if ( 'sobytie' === $s['type'] && '' === $s['eventWhat'] ) {
		return array( 'Не заполнено, что произошло.', $s );
	}

	$res = dq_save( $s, $post_id );
	if ( is_wp_error( $res ) ) return array( $res->get_error_message(), $s );

	wp_safe_redirect( get_permalink( $res ) );
	exit;
}
