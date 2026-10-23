<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_aquarium_validate( $raw ) {
	$keys = array( 'schema', 'widget', 'started', 'ended', 'duration', 'state' );
	if ( ! is_array( $raw ) || count( $raw ) !== 6 || array_diff( $keys, array_keys( $raw ) ) || 1 !== $raw['schema'] || 'glitter-jar' !== $raw['widget'] ) {
		return false;
	}
	foreach ( array( 'started', 'ended', 'duration' ) as $key ) {
		if ( ! is_int( $raw[ $key ] ) ) {
			return false;
		}
	}
	if ( $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] ) {
		return false;
	}
	$state = $raw['state'];
	if ( ! is_array( $state ) || count( $state ) !== 2 || ! isset( $state['shakes'], $state['note'] ) || ! is_int( $state['shakes'] ) || $state['shakes'] < 0 || $state['shakes'] > 10000 || ! is_string( $state['note'] ) || mb_strlen( $state['note'] ) > 500 ) {
		return false;
	}
	return $raw;
}
