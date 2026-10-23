<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_action_start_reasons() {
	return array( 'health' => 'Польза для здоровья', 'care' => 'Забота о себе', 'work' => 'Надо по работе', 'learn' => 'Учёба и развитие', 'comfort' => 'Порядок и комфорт', 'home' => 'Решение бытовых дел', 'money' => 'Финансовая польза', 'family' => 'Забота о близких', 'rest' => 'Удовольствие и отдых', 'relief' => 'Хочу закончить и выдохнуть' );
}

function exw_action_start_validate( $raw ) {
	$keys = array( 'schema', 'widget', 'started', 'ended', 'duration', 'mode', 'task', 'reasons', 'ownReason', 'method', 'step', 'minutes', 'work', 'outcome', 'note' );
	if ( ! is_array( $raw ) || count( $raw ) !== count( $keys ) || array_diff( $keys, array_keys( $raw ) ) || 1 !== $raw['schema'] || 'action-start' !== $raw['widget'] ) {
		return false;
	}
	foreach ( array( 'started', 'ended', 'duration', 'minutes', 'work' ) as $key ) {
		if ( ! is_int( $raw[ $key ] ) ) {
			return false;
		}
	}
	if ( $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] || $raw['work'] < 0 || $raw['work'] > $raw['duration'] ) {
		return false;
	}
	foreach ( array( 'task' => 500, 'ownReason' => 200, 'step' => 500, 'note' => 1000 ) as $key => $limit ) {
		if ( ! is_string( $raw[ $key ] ) || mb_strlen( $raw[ $key ] ) > $limit ) {
			return false;
		}
	}
	if ( '' === trim( $raw['task'] ) || ! in_array( $raw['mode'], array( 'start', 'focus' ), true ) || ! in_array( $raw['outcome'], array( 'begun', 'done', 'notyet' ), true ) || ! is_array( $raw['reasons'] ) || array_values( $raw['reasons'] ) !== $raw['reasons'] || count( $raw['reasons'] ) > 10 ) {
		return false;
	}
	$seen = array();
	foreach ( $raw['reasons'] as $reason ) {
		if ( ! is_string( $reason ) || ! isset( exw_action_start_reasons()[ $reason ] ) || isset( $seen[ $reason ] ) ) {
			return false;
		}
		$seen[ $reason ] = true;
	}
	if ( 'focus' === $raw['mode'] ) {
		if ( 'focus' !== $raw['method'] || ! in_array( $raw['minutes'], array( 2, 5, 10, 15, 25, 45 ), true ) || $raw['reasons'] || '' !== $raw['ownReason'] || '' !== $raw['step'] ) {
			return false;
		}
	} elseif ( 'tiny' === $raw['method'] ) {
		if ( '' === trim( $raw['step'] ) || ! in_array( $raw['minutes'], array( 0, 2 ), true ) ) {
			return false;
		}
	} elseif ( 'ten' === $raw['method'] || 'count' === $raw['method'] ) {
		if ( '' !== $raw['step'] || ( 'ten' === $raw['method'] ? 10 : 0 ) !== $raw['minutes'] ) {
			return false;
		}
	} else {
		return false;
	}
	if ( $raw['minutes'] && $raw['work'] > $raw['minutes'] * 60 ) {
		return false;
	}
	return $raw;
}
