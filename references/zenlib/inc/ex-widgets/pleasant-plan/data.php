<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_pleasant_plan_text( $value, $max, $required = false ) {
	if ( ! is_string( $value ) || 1 !== preg_match( '/\A.{0,' . $max . '}\z/us', $value ) ) {
		return false;
	}
	$value = trim( sanitize_textarea_field( $value ) );
	return $required && '' === $value ? false : $value;
}

function exw_pleasant_plan_validate( $raw ) {
	if ( ! is_array( $raw ) || 1 !== ( $raw['schema'] ?? null ) || 'pleasant-plan' !== ( $raw['widget'] ?? null ) || ! is_int( $raw['started'] ?? null ) || ! is_int( $raw['ended'] ?? null ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || ! is_array( $raw['items'] ?? null ) || array_keys( $raw['items'] ) !== range( 0, count( $raw['items'] ) - 1 ) || count( $raw['items'] ) < 1 || count( $raw['items'] ) > 3 ) {
		return false;
	}
	$items = array();
	foreach ( $raw['items'] as $item ) {
		if ( ! is_array( $item ) || ! in_array( $item['kind'] ?? null, array( 'pleasant', 'useful', 'meaningful' ), true ) ) {
			return false;
		}
		$clean = array( 'kind' => $item['kind'] );
		foreach ( array( 'title' => 200, 'when' => 100, 'step' => 300, 'obstacle' => 300 ) as $key => $max ) {
			$value = exw_pleasant_plan_text( $item[ $key ] ?? null, $max, 'title' === $key );
			if ( false === $value ) {
				return false;
			}
			$clean[ $key ] = $value;
		}
		$items[] = $clean;
	}
	return array( 'schema' => 1, 'widget' => 'pleasant-plan', 'started' => $raw['started'], 'ended' => $raw['ended'], 'items' => $items );
}

function exw_pleasant_plan_progress_validate( $raw ) {
	if ( ! is_array( $raw ) || ! in_array( $raw['status'] ?? null, array( 'planned', 'started', 'done' ), true ) ) {
		return false;
	}
	$clean = array( 'status' => $raw['status'] );
	foreach ( array( 'before', 'after', 'pleasure', 'achievement' ) as $key ) {
		if ( ! array_key_exists( $key, $raw ) || ( null !== $raw[ $key ] && ( ! is_int( $raw[ $key ] ) || $raw[ $key ] < 0 || $raw[ $key ] > 10 ) ) ) {
			return false;
		}
		$clean[ $key ] = $raw[ $key ];
	}
	$note = exw_pleasant_plan_text( $raw['note'] ?? null, 500 );
	if ( false === $note || ( 'done' !== $clean['status'] && ( null !== $clean['after'] || null !== $clean['pleasure'] || null !== $clean['achievement'] || '' !== $note ) ) || ( 'planned' === $clean['status'] && null !== $clean['before'] ) ) {
		return false;
	}
	$clean['note'] = $note;
	return $clean;
}

function exw_pleasant_plan_item( $id, $data ) {
	$stored = get_post_meta( $id, '_exw_pleasant_progress', true );
	$progress = array();
	foreach ( $data['items'] as $index => $item ) {
		$value = is_array( $stored ) && isset( $stored[ $index ] ) ? exw_pleasant_plan_progress_validate( $stored[ $index ] ) : false;
		$progress[] = $value ? array_merge( $value, array( 'revision' => max( 0, (int) ( $stored[ $index ]['revision'] ?? 0 ) ), 'changed' => max( 0, (int) ( $stored[ $index ]['changed'] ?? 0 ) ) ) ) : array( 'status' => 'planned', 'before' => null, 'after' => null, 'pleasure' => null, 'achievement' => null, 'note' => '', 'revision' => 0, 'changed' => 0 );
	}
	$data['progress'] = $progress;
	return $data;
}

add_action( 'wp_ajax_exw_pleasant_plan_update', function () {
	$practice = exw_history_authorize();
	$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$input = isset( $_POST['data'] ) && is_string( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '';
	$raw = strlen( $input ) <= 16384 ? json_decode( $input, true ) : null;
	$next = is_array( $raw ) ? exw_pleasant_plan_progress_validate( $raw['value'] ?? null ) : false;
	if ( ! $next || ! is_int( $raw['index'] ?? null ) || $raw['index'] < 0 || $raw['index'] > 2 || ! is_int( $raw['revision'] ?? null ) || $raw['revision'] < 0 ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$key = exw_history_session_lock( $id );
	$error = null;
	try {
		$post = get_post( $id );
		if ( 'pleasant-plan' !== get_post_meta( $practice, 'ex_widget', true ) || ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || get_current_user_id() !== (int) $post->post_author || $practice !== (int) $post->post_parent || 'pleasant-plan' !== get_post_meta( $id, '_exw_widget', true ) ) {
			$error = 'session';
		} else {
			$data = exw_pleasant_plan_validate( json_decode( $post->post_content, true ) );
			if ( ! $data || ! isset( $data['items'][ $raw['index'] ] ) ) {
				$error = 'data';
			} else {
				$data = exw_pleasant_plan_item( $id, $data );
				$current = $data['progress'][ $raw['index'] ];
				$same = exw_pleasant_plan_progress_validate( $current ) === $next;
				if ( ! $same && $current['revision'] !== $raw['revision'] ) {
					$error = 'conflict';
				} elseif ( ! $same ) {
					$data['progress'][ $raw['index'] ] = array_merge( $next, array( 'revision' => $current['revision'] + 1, 'changed' => time() ) );
					update_post_meta( $id, '_exw_pleasant_progress', wp_slash( $data['progress'] ) );
					if ( get_post_meta( $id, '_exw_pleasant_progress', true ) !== $data['progress'] ) {
						$error = 'save';
					}
				}
			}
		}
	} finally {
		delete_option( $key );
	}
	if ( $error ) {
		wp_send_json_error( array( 'code' => $error ), 'session' === $error ? 404 : ( 'conflict' === $error ? 409 : ( 'save' === $error ? 500 : 400 ) ) );
	}
	wp_send_json_success( array( 'id' => $id, 'data' => $data ) );
} );
