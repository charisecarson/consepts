<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_leaves_validate( $raw ) {
	$keys = array( 'schema', 'widget', 'started', 'ended', 'duration', 'count', 'empty', 'saveText', 'texts', 'change', 'note' );
	if ( ! is_array( $raw ) || count( $raw ) !== count( $keys ) || array_diff( $keys, array_keys( $raw ) ) || 1 !== $raw['schema'] || 'leaves' !== $raw['widget'] ) {
		return false;
	}
	foreach ( array( 'started', 'ended', 'duration', 'count', 'empty' ) as $key ) {
		if ( ! is_int( $raw[ $key ] ) ) {
			return false;
		}
	}
	if ( $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] || $raw['count'] < 0 || $raw['count'] > 200 || $raw['empty'] < 0 || $raw['empty'] > $raw['count'] ) {
		return false;
	}
	if ( ! is_bool( $raw['saveText'] ) || ! is_array( $raw['texts'] ) || array_values( $raw['texts'] ) !== $raw['texts'] || ! in_array( $raw['change'], array( 'easier', 'same', 'harder', 'skip' ), true ) || ! is_string( $raw['note'] ) || mb_strlen( $raw['note'] ) > 1000 ) {
		return false;
	}
	if ( count( $raw['texts'] ) !== ( $raw['saveText'] ? $raw['count'] - $raw['empty'] : 0 ) ) {
		return false;
	}
	foreach ( $raw['texts'] as $text ) {
		if ( ! is_string( $text ) || '' === trim( $text ) || mb_strlen( $text ) > 200 ) {
			return false;
		}
	}
	return $raw;
}
