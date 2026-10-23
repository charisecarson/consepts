<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_quit_smoking_validate( $raw ) {
	$keys = array( 'schema', 'widget', 'started', 'ended', 'duration', 'state' );
	if ( ! is_array( $raw ) || count( $raw ) !== 6 || array_diff( $keys, array_keys( $raw ) ) || 1 !== $raw['schema'] || 'quit-smoking' !== $raw['widget'] ) {
		return false;
	}
	foreach ( array( 'started', 'ended', 'duration' ) as $key ) {
		if ( ! is_int( $raw[ $key ] ) ) {
			return false;
		}
	}
	if ( $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > 7 * DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > min( DAY_IN_SECONDS, $raw['ended'] - $raw['started'] ) ) {
		return false;
	}
	$state = $raw['state'];
	$keys = array( 'before', 'after', 'activities', 'note' );
	if ( ! is_array( $state ) || count( $state ) !== 4 || array_diff( $keys, array_keys( $state ) ) || ! is_string( $state['note'] ) || mb_strlen( $state['note'] ) > 500 || ! is_array( $state['activities'] ) || ! $state['activities'] || count( $state['activities'] ) > 4 || array_keys( $state['activities'] ) !== range( 0, count( $state['activities'] ) - 1 ) ) {
		return false;
	}
	foreach ( array( 'before', 'after' ) as $key ) {
		if ( null !== $state[ $key ] && ( ! is_int( $state[ $key ] ) || $state[ $key ] < 0 || $state[ $key ] > 10 ) ) {
			return false;
		}
	}
	$seen = array();
	foreach ( $state['activities'] as $activity ) {
		if ( ! is_string( $activity ) || ! in_array( $activity, array( 'breathe', 'hands', 'bubbles', 'squeeze' ), true ) || isset( $seen[ $activity ] ) ) {
			return false;
		}
		$seen[ $activity ] = true;
	}
	return $raw;
}
