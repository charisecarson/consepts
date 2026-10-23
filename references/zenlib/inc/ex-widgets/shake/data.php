<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_shake_steps() {
	return array(
		array( 't' => 'Встань', 'd' => 'Стопы на ширине плеч, колени чуть мягкие.', 's' => 8, 'k' => '' ),
		array( 't' => 'Встряхни кисти', 'd' => 'Как будто стряхиваешь с них воду. Быстро и свободно.', 's' => 20, 'k' => 'move' ),
		array( 't' => 'Покрути плечами', 'd' => 'Большие круги назад. Пусть лопатки двигаются.', 's' => 20, 'k' => 'move' ),
		array( 't' => 'Потянись вверх', 'd' => 'Руки к потолку, тянись макушкой. Можно зевнуть.', 's' => 15, 'k' => 'release' ),
		array( 't' => 'Попружинь', 'd' => 'Мягко покачайся на носках, как будто под музыку.', 's' => 20, 'k' => 'move' ),
		array( 't' => 'Три бодрых вдоха', 'd' => 'Короткий вдох носом, спокойный выдох ртом. Три раза.', 's' => 15, 'k' => '' ),
		array( 't' => 'Замри', 'd' => 'Постой спокойно. Заметь, как стучит сердце.', 's' => 12, 'k' => '' ),
		array( 't' => 'Медленный вдох', 'd' => 'Вдох носом на четыре счёта — плечи расправляются.', 's' => 5, 'k' => 'release' ),
		array( 't' => 'Длинный выдох', 'd' => 'Выдох ртом на шесть счётов.', 's' => 7, 'k' => '' ),
		array( 't' => 'Ещё раз', 'd' => 'Вдох на четыре — и медленный выдох на шесть.', 's' => 12, 'k' => '' ),
		array( 't' => 'Заметь', 'd' => 'Где в теле стало теплее? Что изменилось?', 's' => 10, 'k' => '' ),
	);
}

function exw_shake_validate( $raw ) {
	$keys = array( 'schema', 'widget', 'started', 'ended', 'duration', 'step', 'completed', 'note' );
	if ( ! is_array( $raw ) || count( $raw ) !== count( $keys ) || array_diff( $keys, array_keys( $raw ) ) || 1 !== $raw['schema'] || 'shake' !== $raw['widget'] ) {
		return false;
	}
	foreach ( array( 'started', 'ended', 'duration', 'step' ) as $key ) {
		if ( ! is_int( $raw[ $key ] ) ) {
			return false;
		}
	}
	if ( $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] || $raw['step'] < 0 || $raw['step'] >= count( exw_shake_steps() ) || ! is_bool( $raw['completed'] ) || ( $raw['completed'] && 10 !== $raw['step'] ) || ! is_string( $raw['note'] ) || mb_strlen( $raw['note'] ) > 500 ) {
		return false;
	}
	return $raw;
}
