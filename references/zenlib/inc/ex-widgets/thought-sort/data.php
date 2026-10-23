<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_thought_sort_data() {
	return array(
		'u' => array( 'today' => 'Сегодня', 'soon' => '1–2 дня', 'week' => 'В ближайшие дни', 'later' => 'Может подождать', 'none' => 'Срочности нет' ),
		'i' => array( 'high' => 'Сильно влияет', 'mid' => 'Ощутимо', 'low' => 'Почти нет' ),
		'a' => array( 'none' => 'Нет', 'unknown' => 'Не знаю', 'ways' => 'Есть варианты' ),
	);
}

function exw_thought_sort_group( $item ) {
	$urgent = in_array( $item['u'], array( 'today', 'soon', 'week' ), true );
	$important = in_array( $item['i'], array( 'high', 'mid' ), true );
	return 'none' === $item['a'] ? 'out' : ( $important ? ( $urgent ? 'do' : 'plan' ) : ( $urgent ? 'quick' : 'drop' ) );
}

function exw_thought_sort_validate( $raw ) {
	$keys = array( 'schema', 'widget', 'mode', 'started', 'ended', 'duration', 'state' );
	if ( ! is_array( $raw ) || array_diff( $keys, array_keys( $raw ) ) || array_diff( array_keys( $raw ), $keys ) || 1 !== $raw['schema'] || 'thought-sort' !== $raw['widget'] || 'sort' !== $raw['mode'] || ! is_array( $raw['state'] ) || array_keys( $raw['state'] ) !== array( 'text', 'items' ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || ! is_int( $raw['duration'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] + 1 ) {
		return false;
	}
	$state = $raw['state'];
	if ( ! is_string( $state['text'] ) || 1 !== preg_match( '/\A.{1,30000}\z/us', $state['text'] ) || ! is_array( $state['items'] ) || ! $state['items'] || count( $state['items'] ) > 15 || array_keys( $state['items'] ) !== range( 0, count( $state['items'] ) - 1 ) ) {
		return false;
	}
	$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', $state['text'] ) ), function ( $line ) { return '' !== $line; } ) );
	if ( count( $lines ) !== count( $state['items'] ) ) {
		return false;
	}
	$choices = exw_thought_sort_data();
	$items = array();
	foreach ( $state['items'] as $index => $item ) {
		$fields = array( 't', 'u', 'i', 'a', 'h' );
		if ( ! is_array( $item ) || array_diff( $fields, array_keys( $item ) ) || array_diff( array_keys( $item ), $fields ) || ! is_string( $item['t'] ) || $item['t'] !== $lines[ $index ] || 1 !== preg_match( '/\A.{1,2000}\z/us', $item['t'] ) || ! is_string( $item['h'] ) || 1 !== preg_match( '/\A.{0,8000}\z/us', $item['h'] ) ) {
			return false;
		}
		foreach ( $choices as $key => $values ) {
			if ( ! is_string( $item[ $key ] ) || ! isset( $values[ $item[ $key ] ] ) ) {
				return false;
			}
		}
		$item['t'] = trim( sanitize_textarea_field( $item['t'] ) );
		$item['h'] = wp_kses( $item['h'], array( 'p' => array(), 'div' => array(), 'br' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'b' => array(), 'strong' => array(), 'i' => array(), 'em' => array(), 'u' => array(), 's' => array(), 'strike' => array(), 'span' => array( 'style' => true ) ) );
		if ( '' === $item['t'] ) {
			return false;
		}
		$items[] = $item;
	}
	$raw['state'] = array( 'text' => implode( "\n", array_column( $items, 't' ) ), 'items' => $items );
	return $raw;
}

add_action( 'wp_ajax_exw_thought_sort_update', function () {
	$practice = exw_history_authorize();
	if ( 'thought-sort' !== get_post_meta( $practice, 'ex_widget', true ) ) {
		wp_send_json_error( array( 'code' => 'practice' ), 400 );
	}
	$sid = isset( $_POST['sid'] ) && is_string( $_POST['sid'] ) ? wp_unslash( $_POST['sid'] ) : '';
	$data = $base = false;
	foreach ( array( 'data', 'base' ) as $field ) {
		$input = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
		if ( strlen( $input ) > 1048576 ) {
			wp_send_json_error( array( 'code' => 'data' ), 400 );
		}
		$value = exw_thought_sort_validate( json_decode( $input, true ) );
		if ( 'data' === $field ) { $data = $value; } else { $base = $value; }
	}
	if ( ! $data || ! $base || ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $sid ) ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$id = exw_history_existing( get_current_user_id(), $sid );
	$key = exw_history_session_lock( $id );
	$error = null;
	$status = 400;
	try {
		do {
			$post = get_post( $id );
			if ( ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || get_current_user_id() !== (int) $post->post_author || $practice !== (int) $post->post_parent || 'thought-sort' !== get_post_meta( $id, '_exw_widget', true ) ) {
				$error = 'session'; $status = 404; break;
			}
			$current = exw_thought_sort_validate( json_decode( $post->post_content, true ) );
			if ( ! $current ) { $error = 'data'; break; }
			foreach ( array( 'started', 'ended', 'duration' ) as $field ) {
				if ( $data[ $field ] !== $current[ $field ] ) { $error = 'data'; break; }
			}
			if ( $error ) { break; }
			if ( $data !== $current ) {
				if ( $base !== $current ) { $error = 'conflict'; $status = 409; break; }
				$updated = wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( wp_json_encode( $data ) ) ), true );
				if ( is_wp_error( $updated ) || ! $updated ) { $error = 'save'; $status = 500; }
			}
		} while ( false );
	} finally {
		delete_option( $key );
	}
	if ( $error ) { wp_send_json_error( array( 'code' => $error ), $status ); }
	wp_send_json_success( array( 'id' => $id, 'data' => $data ) );
} );

function exw_thought_sort_tasks( $html ) {
	$text = preg_replace( '/<\/?(?:p|div|ul|ol|li)\b[^>]*>|<br\s*\/?\s*>/i', "\n", $html );
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return array_values( array_filter( array_map( function ( $part ) {
		return trim( preg_replace( '/[\s\p{Z}]+/u', ' ', $part ) );
	}, explode( "\n", $text ) ), function ( $part ) { return '' !== $part; } ) );
}

function exw_thought_sort_plan( $data ) {
	$items = $data['state']['items'];
	$urgency = array( 'today' => 0, 'soon' => 1, 'week' => 2, 'later' => 3, 'none' => 4 );
	$importance = array( 'high' => 0, 'mid' => 1, 'low' => 2 );
	foreach ( $items as $index => &$item ) { $item['index'] = $index; }
	unset( $item );
	usort( $items, function ( $left, $right ) use ( $urgency, $importance ) {
		return $urgency[ $left['u'] ] <=> $urgency[ $right['u'] ] ?: ( $importance[ $left['i'] ] <=> $importance[ $right['i'] ] ?: $left['index'] <=> $right['index'] );
	} );
	$list = $outside = $without = array();
	foreach ( $items as $item ) {
		if ( 'out' === exw_thought_sort_group( $item ) ) { $outside[] = $item['t']; continue; }
		$tasks = exw_thought_sort_tasks( $item['h'] );
		if ( ! $tasks ) { $without[] = $item['t']; continue; }
		$list[] = array( 'title' => $item['t'], 'tasks' => array_map( function ( $text ) use ( $item ) { return array( 'text' => $text, 'done' => false, 'prior' => 'high' === $item['i'] ); }, $tasks ) );
	}
	$note = '';
	foreach ( array( 'Не в моей власти' => $outside, 'Пока без шагов' => $without ) as $title => $thoughts ) {
		if ( $thoughts ) { $note .= '<p><b>' . esc_html( $title ) . '</b></p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $thoughts ) ) . '</li></ul>'; }
	}
	return array( 'title' => 'Выгрузить мысли, ' . wp_date( 'j F', $data['ended'] ), 'zametka' => $note, 'list' => $list, 'color' => 'white' );
}

add_action( 'wp_ajax_exw_thought_sort_plan', function () {
	$practice = exw_history_authorize();
	if ( 'thought-sort' !== get_post_meta( $practice, 'ex_widget', true ) || ! current_user_can( 'publish_posts' ) || ! function_exists( 'zl_lfk_save' ) ) {
		wp_send_json_error( array( 'code' => 'auth' ), 403 );
	}
	$sid = isset( $_POST['sid'] ) && is_string( $_POST['sid'] ) ? wp_unslash( $_POST['sid'] ) : '';
	if ( ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $sid ) ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$user = get_current_user_id();
	$session = exw_history_existing( $user, $sid );
	$post = $session ? get_post( $session ) : null;
	if ( ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || $user !== (int) $post->post_author || $practice !== (int) $post->post_parent || 'thought-sort' !== get_post_meta( $session, '_exw_widget', true ) ) {
		wp_send_json_error( array( 'code' => 'session' ), 404 );
	}
	$data = exw_thought_sort_validate( json_decode( $post->post_content, true ) );
	if ( ! $data ) { wp_send_json_error( array( 'code' => 'data' ), 400 ); }
	$key = '_exw_thought_sort_plan_lock_' . $session;
	$now = time();
	$old = get_option( $key );
	if ( $old && (int) $old < $now - 300 ) {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => $key, 'option_value' => (string) $old ) );
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
	if ( ! add_option( $key, $now, '', false ) ) { wp_send_json_error( array( 'code' => 'busy' ), 409 ); }
	$error = null;
	$id = 0;
	try {
		$plans = get_posts( array( 'post_type' => 'lfk', 'post_status' => array( 'publish', 'private', 'draft', 'trash' ), 'author' => $user, 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_exw_thought_sort_session', 'meta_value' => (string) $session ) );
		$id = $plans ? (int) $plans[0] : 0;
		if ( $id && 'trash' === get_post_status( $id ) ) {
			$error = 'trash';
		} elseif ( ! $id || 'draft' === get_post_status( $id ) ) {
			$plan = exw_thought_sort_plan( $data );
			if ( ! $id ) {
				$id = wp_insert_post( array( 'post_type' => 'lfk', 'post_status' => 'draft', 'post_author' => $user, 'post_title' => $plan['title'], 'meta_input' => array( '_exw_thought_sort_session' => $session ) ), true );
			}
			if ( is_wp_error( $id ) || ! $id ) { $error = 'save'; } else {
				zl_lfk_save( $id, $plan );
				if ( (array) get_field( 'list', $id ) != zl_lfk_rows( $plan ) || (string) get_field( 'zametka', $id ) !== wp_kses_post( $plan['zametka'] ) ) {
					$error = 'save';
				}
				$updated = $error ? 0 : wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true );
				if ( is_wp_error( $updated ) || ! $updated ) { $error = 'save'; }
			}
		}
	} finally {
		delete_option( $key );
	}
	if ( $error ) { wp_send_json_error( array( 'code' => $error ), 'trash' === $error ? 409 : 500 ); }
	wp_send_json_success( array( 'id' => $id, 'url' => get_permalink( $id ) ) );
} );

