<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_three_scenarios_validate( $raw ) {
	$keys = array( 'schema', 'widget', 'mode', 'started', 'ended', 'duration', 'state' );
	if ( ! is_array( $raw ) || array_diff( $keys, array_keys( $raw ) ) || array_diff( array_keys( $raw ), $keys ) || ! in_array( $raw['schema'], array( 1, 2, 3 ), true ) || 'three-scenarios' !== $raw['widget'] || 'scenarios' !== $raw['mode'] || ! is_array( $raw['state'] ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || ! is_int( $raw['duration'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] + 1 ) {
		return false;
	}
	$text_fields = 1 === $raw['schema'] ? array( 'about', 'worst', 'best', 'real', 'facts', 'now', 'support' ) : array( 'about', 'worst', 'best', 'real', 'worstFactors', 'bestFactors', 'now', 'support' );
	$probability_fields = 1 === $raw['schema'] ? array( 'probabilityBefore', 'probabilityAfter' ) : array( 'probabilityWorst', 'probabilityBest', 'probabilityReal' );
	$fields = array_merge( $text_fields, $probability_fields, 3 === $raw['schema'] ? array( 'selectedScenario' ) : array() );
	if ( array_diff( $fields, array_keys( $raw['state'] ) ) || array_diff( array_keys( $raw['state'] ), $fields ) ) {
		return false;
	}
	$choice = 3 === $raw['schema'] ? $raw['state']['selectedScenario'] : 'real';
	if ( ! in_array( $choice, array( 'worst', 'real', 'best' ), true ) ) {
		return false;
	}
	$state = array();
	foreach ( $text_fields as $key ) {
		$value = $raw['state'][ $key ];
		if ( ! is_string( $value ) || 1 !== preg_match( '/\A.{0,2000}\z/us', $value ) ) {
			return false;
		}
		$state[ $key ] = trim( sanitize_textarea_field( $value ) );
		if ( ( in_array( $key, array( 'about', 'worst', 'best' ), true ) || ( 'real' === $key && 'real' === $choice ) ) && '' === $state[ $key ] ) {
			return false;
		}
	}
	foreach ( $probability_fields as $key ) {
		$value = $raw['state'][ $key ];
		if ( null !== $value && ( ! is_int( $value ) || $value < 0 || $value > 100 ) ) {
			return false;
		}
		$state[ $key ] = $value;
	}
	if ( 3 === $raw['schema'] ) {
		if ( 'real' !== $choice && ( '' !== $state['real'] || null !== $state['probabilityReal'] ) ) {
			return false;
		}
		$state['selectedScenario'] = $choice;
	}
	return array( 'schema' => $raw['schema'], 'widget' => 'three-scenarios', 'mode' => 'scenarios', 'started' => $raw['started'], 'ended' => $raw['ended'], 'duration' => $raw['duration'], 'state' => $state );
}
