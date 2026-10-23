<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_idea_bank_validate( $raw ) {
	if ( ! is_array( $raw ) || ! isset( $raw['schema'], $raw['widget'], $raw['started'], $raw['ended'], $raw['text'], $raw['note'], $raw['days'] ) || 1 !== $raw['schema'] || 'idea-bank' !== $raw['widget'] || ! is_string( $raw['text'] ) || ! is_string( $raw['note'] ) || ! in_array( $raw['days'], array( 3, 7 ), true ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || 1 !== preg_match( '/\A.{0,1000}\z/us', $raw['text'] ) || 1 !== preg_match( '/\A.{0,500}\z/us', $raw['note'] ) ) {
		return false;
	}
	$text = trim( sanitize_textarea_field( $raw['text'] ) );
	if ( '' === $text ) {
		return false;
	}
	return array(
		'schema' => 1,
		'widget' => 'idea-bank',
		'started' => $raw['started'],
		'ended' => $raw['ended'],
		'text' => $text,
		'note' => trim( sanitize_textarea_field( $raw['note'] ) ),
		'days' => $raw['days'],
	);
}

function exw_idea_bank_item( $id, $data ) {
	$decision = get_post_meta( $id, '_exw_idea_decision', true );
	$data['status'] = is_array( $decision ) && in_array( $decision['status'] ?? '', array( 'active', 'later', 'released' ), true ) ? $decision['status'] : 'waiting';
	$data['ready_at'] = 'later' === $data['status'] && isset( $decision['ready_at'] ) && is_int( $decision['ready_at'] ) ? $decision['ready_at'] : (int) $data['ended'] + (int) $data['days'] * DAY_IN_SECONDS;
	return $data;
}

add_action( 'wp_ajax_exw_idea_bank_decide', function () {
	$practice = exw_history_authorize();
	$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$status = isset( $_POST['status'] ) && is_string( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : '';
	$post = get_post( $id );
	if ( 'idea-bank' !== get_post_meta( $practice, 'ex_widget', true ) || ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || (int) $post->post_author !== get_current_user_id() || (int) $post->post_parent !== $practice || 'idea-bank' !== get_post_meta( $id, '_exw_widget', true ) ) {
		wp_send_json_error( array( 'code' => 'idea' ), 404 );
	}
	if ( ! in_array( $status, array( 'active', 'later', 'released' ), true ) ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$data = exw_idea_bank_validate( json_decode( $post->post_content, true ) );
	if ( ! $data ) {
		wp_send_json_error( array( 'code' => 'idea' ), 400 );
	}
	$decision = array( 'status' => $status, 'changed' => time(), 'ready_at' => time() + 7 * DAY_IN_SECONDS );
	update_post_meta( $id, '_exw_idea_decision', $decision );
	if ( get_post_meta( $id, '_exw_idea_decision', true ) !== $decision ) {
		wp_send_json_error( array( 'code' => 'save' ), 500 );
	}
	wp_send_json_success( array( 'id' => $id, 'data' => exw_idea_bank_item( $id, $data ) ) );
} );
