<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_purchase_validate( $raw ) {
	if ( ! is_array( $raw ) || ! isset( $raw['schema'], $raw['widget'], $raw['started'], $raw['ended'], $raw['what'], $raw['currency'], $raw['answers'], $raw['friend'], $raw['drawing'] ) || ! array_key_exists( 'price', $raw ) || 1 !== $raw['schema'] || 'purchase' !== $raw['widget'] ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS ) {
		return false;
	}
	foreach ( array( 'what' => 200, 'friend' => 500 ) as $key => $limit ) {
		if ( ! is_string( $raw[ $key ] ) || 1 !== preg_match( '/\A.{0,' . $limit . '}\z/us', $raw[ $key ] ) ) {
			return false;
		}
	}
	$what = trim( sanitize_textarea_field( $raw['what'] ) );
	if ( '' === $what || ! in_array( $raw['currency'], array( 'RUB', 'SGD', 'USD', 'EUR' ), true ) || ( null !== $raw['price'] && ( ! is_int( $raw['price'] ) || $raw['price'] < 0 || $raw['price'] > 99999999999 ) ) ) {
		return false;
	}
	if ( ! is_array( $raw['answers'] ) || array_keys( $raw['answers'] ) !== array( 'need', 'similar', 'relief', 'budget' ) ) {
		return false;
	}
	foreach ( $raw['answers'] as $answer ) {
		if ( ! is_int( $answer ) || $answer < 0 || $answer > 2 ) {
			return false;
		}
	}
	if ( ! is_array( $raw['drawing'] ) || array_values( $raw['drawing'] ) !== $raw['drawing'] || count( $raw['drawing'] ) > 80 ) {
		return false;
	}
	$drawing = array();
	$count = 0;
	foreach ( $raw['drawing'] as $stroke ) {
		if ( ! is_array( $stroke ) || ! isset( $stroke['color'], $stroke['width'], $stroke['points'] ) || ! in_array( $stroke['color'], array( 'ink', 'blue', 'pink', 'green' ), true ) || ! in_array( $stroke['width'], array( 6, 12, 20 ), true ) || ! is_array( $stroke['points'] ) || ! $stroke['points'] || array_values( $stroke['points'] ) !== $stroke['points'] ) {
			return false;
		}
		$count += count( $stroke['points'] );
		if ( $count > 1500 ) {
			return false;
		}
		foreach ( $stroke['points'] as $point ) {
			if ( ! is_array( $point ) || array_keys( $point ) !== array( 0, 1 ) || ! is_int( $point[0] ) || ! is_int( $point[1] ) || $point[0] < 0 || $point[0] > 1000 || $point[1] < 0 || $point[1] > 600 ) {
				return false;
			}
		}
		$drawing[] = array( 'color' => $stroke['color'], 'width' => $stroke['width'], 'points' => $stroke['points'] );
	}
	return array( 'schema' => 1, 'widget' => 'purchase', 'started' => $raw['started'], 'ended' => $raw['ended'], 'what' => $what, 'price' => $raw['price'], 'currency' => $raw['currency'], 'answers' => $raw['answers'], 'friend' => trim( sanitize_textarea_field( $raw['friend'] ) ), 'drawing' => $drawing );
}

function exw_purchase_item( $id, $data ) {
	$decision = get_post_meta( $id, '_exw_purchase_decision', true );
	$data['status'] = is_array( $decision ) && in_array( $decision['status'] ?? '', array( 'bought', 'refused', 'later' ), true ) ? $decision['status'] : 'waiting';
	$data['ready_at'] = 'later' === $data['status'] && isset( $decision['ready_at'] ) && is_int( $decision['ready_at'] ) ? $decision['ready_at'] : $data['ended'] + 2 * DAY_IN_SECONDS;
	return $data;
}

function exw_purchase_owned( $practice, $id ) {
	$post = get_post( $id );
	if ( 'purchase' !== get_post_meta( $practice, 'ex_widget', true ) || ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || (int) $post->post_author !== get_current_user_id() || (int) $post->post_parent !== $practice || 'purchase' !== get_post_meta( $id, '_exw_widget', true ) ) {
		wp_send_json_error( array( 'code' => 'purchase' ), 404 );
	}
	$data = exw_purchase_validate( json_decode( $post->post_content, true ) );
	if ( ! $data ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	return $data;
}

add_action( 'wp_ajax_exw_purchase_read', function () {
	$practice = exw_history_authorize();
	$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$data = exw_purchase_owned( $practice, $id );
	wp_send_json_success( array( 'id' => $id, 'date' => wp_date( 'j F Y, H:i', $data['ended'] ), 'data' => exw_purchase_item( $id, $data ) ) );
} );

add_action( 'wp_ajax_exw_purchase_decide', function () {
	$practice = exw_history_authorize();
	$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$status = isset( $_POST['status'] ) && is_string( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : '';
	$data = exw_purchase_owned( $practice, $id );
	if ( ! in_array( $status, array( 'bought', 'refused', 'later' ), true ) ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$previous = get_post_meta( $id, '_exw_purchase_decision', true );
	if ( ! is_array( $previous ) || $status !== ( $previous['status'] ?? '' ) || ( 'later' === $status && (int) ( $previous['ready_at'] ?? 0 ) <= time() ) ) {
		$decision = array( 'status' => $status, 'changed' => time(), 'ready_at' => time() + 2 * DAY_IN_SECONDS );
		update_post_meta( $id, '_exw_purchase_decision', $decision );
		if ( get_post_meta( $id, '_exw_purchase_decision', true ) !== $decision ) {
			wp_send_json_error( array( 'code' => 'save' ), 500 );
		}
	}
	wp_send_json_success( array( 'id' => $id, 'data' => exw_purchase_item( $id, $data ) ) );
} );

add_action( 'wp_ajax_exw_purchase_summary', function () {
	$practice = exw_history_authorize();
	if ( 'purchase' !== get_post_meta( $practice, 'ex_widget', true ) ) {
		wp_send_json_error( array( 'code' => 'practice' ), 400 );
	}
	$page = max( 1, min( 100000, absint( $_POST['page'] ?? 1 ) ) );
	$fund = $waiting = array();
	$batch = 1;
	do {
		$q = new WP_Query( array( 'post_type' => 'ex_session', 'post_status' => 'private', 'post_parent' => $practice, 'author' => get_current_user_id(), 'posts_per_page' => 100, 'paged' => $batch, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'meta_key' => '_exw_widget', 'meta_value' => 'purchase' ) );
		foreach ( $q->posts as $post ) {
			$data = exw_purchase_validate( json_decode( $post->post_content, true ) );
			if ( ! $data || 'purchase' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
				continue;
			}
			$data = exw_purchase_item( $post->ID, $data );
			if ( 'refused' === $data['status'] && null !== $data['price'] ) {
				$fund[ $data['currency'] ] = ( $fund[ $data['currency'] ] ?? 0 ) + $data['price'];
			}
			if ( in_array( $data['status'], array( 'waiting', 'later' ), true ) ) {
				$waiting[] = array( 'id' => $post->ID, 'what' => $data['what'], 'price' => $data['price'], 'currency' => $data['currency'], 'ready_at' => $data['ready_at'] );
			}
		}
		++$batch;
	} while ( $batch <= $q->max_num_pages );
	usort( $waiting, function ( $a, $b ) { return ( $a['ready_at'] <=> $b['ready_at'] ) ?: ( $a['id'] <=> $b['id'] ); } );
	wp_send_json_success( array( 'fund' => $fund, 'items' => array_slice( $waiting, ( $page - 1 ) * 10, 10 ), 'total' => count( $waiting ), 'more' => $page * 10 < count( $waiting ) ) );
} );
