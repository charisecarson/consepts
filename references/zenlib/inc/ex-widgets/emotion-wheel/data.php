<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_emotion_wheel_validate( $raw ) {
	if ( ! is_array( $raw ) || count( $raw ) !== 6 || ! isset( $raw['schema'], $raw['widget'], $raw['started'], $raw['ended'], $raw['duration'], $raw['state'] ) || 1 !== $raw['schema'] || 'emotion-wheel' !== $raw['widget'] ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || ! is_int( $raw['duration'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > 7 * DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > min( DAY_IN_SECONDS, $raw['ended'] - $raw['started'] ) ) {
		return false;
	}
	$state = $raw['state'];
	if ( ! is_array( $state ) || count( $state ) !== 2 || ! isset( $state['selected'], $state['order'] ) || ! is_array( $state['selected'] ) || ! is_array( $state['order'] ) || ! $state['order'] || count( $state['order'] ) > 8 || array_keys( $state['order'] ) !== range( 0, count( $state['order'] ) - 1 ) || count( $state['selected'] ) !== count( $state['order'] ) ) {
		return false;
	}
	$allowed = array( 'joy', 'trust', 'fear', 'surprise', 'sadness', 'disgust', 'anger', 'anticipation' );
	$seen = array();
	foreach ( $state['order'] as $id ) {
		if ( ! is_string( $id ) || ! in_array( $id, $allowed, true ) || isset( $seen[ $id ] ) || ! isset( $state['selected'][ $id ] ) || ! is_int( $state['selected'][ $id ] ) || $state['selected'][ $id ] < 0 || $state['selected'][ $id ] > 2 ) {
			return false;
		}
		$seen[ $id ] = true;
	}
	return $raw;
}

function exw_emotion_wheel_links() {
	$links = array();
	foreach ( array( 693 => 'breath', 36 => 'grounding', 2011 => 'self-compassion', 1121 => 'pleasant-plan', 2009 => 'guilt-compass', 2015 => 'impulse-pause', 56 => 'action-start' ) as $id => $widget ) {
		$post = get_post( $id );
		if ( $post && 'ex' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password && $widget === get_post_meta( $id, 'ex_widget', true ) ) {
			$links[ $widget ] = get_permalink( $id );
		}
	}
	return $links;
}
