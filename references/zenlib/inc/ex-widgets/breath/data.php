<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_breath_sources() {
	return array( 'relax' => 32, 'long' => 287, 'box' => 693, 'diaphragm' => 696, 'nadi' => 702, 'bee' => 1036, 'urge' => 1690, 'sigh' => 1909 );
}

function exw_breath_purposes() {
	return array( 'relax' => 'Расслабление', 'focus' => 'Фокусировка', 'tension' => 'Снять напряжение', 'body' => 'Контакт с телом', 'urge' => 'Пережить тягу' );
}

function exw_breath_defaults() {
	return array(
		'long' => array( 'purposes' => array( 'relax', 'tension', 'body' ), 'name' => 'Длинный выдох', 'action' => 'Снизить напряжение и вернуться к опоре', 'description' => 'Вариант «Окно переносимости»: вдох носом, более длинный выдох ртом. Почувствуй опору стоп и ладонь на животе.', 'pose' => 'Сядь удобно, поставь стопы на пол. Положи ладонь на живот.', 'timing' => array( 4, 0, 6, 0 ), 'cycles' => 18 ),
		'box' => array( 'purposes' => array( 'focus', 'tension' ), 'name' => 'Квадратное дыхание', 'action' => 'Собраться и вернуть фокус', 'description' => 'Вдох, пауза, выдох, пауза — четыре равные фазы. Плечи и челюсть остаются расслабленными.', 'pose' => 'Сядь с удобной прямой спиной. Опусти плечи, расслабь челюсть.', 'timing' => array( 4, 4, 4, 4 ), 'cycles' => 7 ),
		'relax' => array( 'purposes' => array( 'relax' ), 'name' => 'Дыхание', 'action' => 'Расслабиться перед отдыхом', 'description' => 'Вдох носом, спокойная задержка и медленный выдох через приоткрытый рот. Не удерживай дыхание через усилие.', 'pose' => 'Сядь или ляг удобно. Расслабь плечи. Перед началом спокойно выдохни.', 'timing' => array( 4, 7, 8, 0 ), 'cycles' => 4 ),
		'diaphragm' => array( 'purposes' => array( 'relax', 'body' ), 'name' => 'Диафрагмальное дыхание', 'action' => 'Замечать движение живота и расслаблять тело', 'description' => 'Одна ладонь на груди, другая на животе. На вдохе живот мягко поднимается, на выдохе опускается. Дыши без усилия.', 'pose' => 'Сядь или ляг с согнутыми коленями. Положи одну ладонь на грудь, другую на живот.', 'timing' => array( 5, 3, 8, 0 ), 'cycles' => 25 ),
		'nadi' => array( 'purposes' => array( 'relax', 'focus' ), 'name' => 'Нади Шодхана', 'action' => 'Вернуть внимание к дыханию', 'description' => 'Вдох через левую ноздрю, выдох через правую; затем наоборот. Большой и безымянный пальцы мягко закрывают ноздри по очереди.', 'pose' => 'Сядь удобно. Приготовь большой и безымянный пальцы, чтобы закрывать ноздри по очереди.', 'timing' => array( 4, 4, 8, 0 ), 'cycles' => 10 ),
		'bee' => array( 'purposes' => array( 'relax', 'tension' ), 'name' => 'Бхрамари · Пчела', 'action' => 'Сосредоточиться на мягком гудении', 'description' => 'Вдохни носом. На выдохе с закрытым ртом мягко гуди «м-м-м». Лицо и плечи остаются расслабленными; не выжимай остаток воздуха.', 'pose' => 'Сядь удобно. Расслабь лицо и плечи. Гудение должно быть комфортным.', 'timing' => array( 5, 2, 7, 0 ), 'cycles' => 15 ),
		'urge' => array( 'purposes' => array( 'tension', 'urge' ), 'name' => 'Дыхание в тягу', 'action' => 'Наблюдать импульс, не действуя сразу', 'description' => 'Заметь, где в теле ощущается тяга. Представь пространство вокруг ощущения. Ничего не нужно выталкивать или менять силой.', 'pose' => 'Устройся удобно. Заметь ощущение тяги и место, где оно чувствуется в теле.', 'timing' => array( 4, 4, 4, 2 ), 'cycles' => 6 ),
		'sigh' => array( 'purposes' => array( 'tension' ), 'name' => 'Двойной вдох', 'action' => 'Сбавить острое напряжение', 'description' => 'Спокойный вдох носом, короткий дополнительный вдох без выдоха между ними, затем длинный выдох ртом.', 'pose' => 'Сядь удобно, опусти плечи. Два вдоха выполняются подряд, без задержки.', 'timing' => array( 2, 1, 7 ), 'cycles' => 6 ),
	);
}

function exw_breath_patterns( $post_id = 693 ) {
	$patterns = exw_breath_defaults();
	$saved = get_post_meta( $post_id, 'ex_breath_patterns', true );
	foreach ( $patterns as $key => &$pattern ) {
		if ( is_array( $saved ) && isset( $saved[ $key ]['timing'], $saved[ $key ]['cycles'] ) && 'sigh' !== $key ) {
			$timing = $saved[ $key ]['timing'];
			if ( is_array( $timing ) && 4 === count( $timing ) && is_numeric( $timing[0] ) && is_numeric( $timing[2] ) && $timing[0] >= 1 && $timing[2] >= 1 && ! array_filter( $timing, function ( $n ) { return ! is_numeric( $n ) || $n < 0 || $n > 30; } ) ) {
				$pattern['timing'] = array_map( 'floatval', $timing );
				$pattern['cycles'] = min( 60, max( 1, (int) $saved[ $key ]['cycles'] ) );
			}
		}
		$seq = array();
		$phases = 'sigh' === $key ? array( 'in', 'in2', 'out' ) : array( 'in', 'hold', 'out', 'rest' );
		foreach ( $pattern['timing'] as $i => $seconds ) {
			if ( $seconds > 0 ) {
				$seq[] = array( $phases[ $i ], $seconds, 'in' === $phases[ $i ] ? ( 'sigh' === $key ? 0.65 : 1 ) : ( in_array( $phases[ $i ], array( 'hold', 'in2' ), true ) ? 1 : 0 ) );
			}
		}
		$pattern['seq'] = $seq;
		$pattern['count'] = implode( '–', array_map( function ( $phase ) { return (string) $phase[1]; }, $seq ) );
		$total = array_sum( array_column( $seq, 1 ) );
		$pattern['cycles'] = min( $pattern['cycles'], max( 1, (int) floor( 3600 / $total ) ) );
		$pattern['target'] = (int) ceil( $total * $pattern['cycles'] );
	}
	unset( $pattern );
	return $patterns;
}

function exw_breath_choices() {
	$choices = array();
	foreach ( exw_breath_defaults() as $key => $pattern ) {
		$choices[ $key ] = $pattern['name'];
	}
	return $choices;
}

function exw_breath_fields() {
	return array(
		'key' => 'group_exw_breath', 'title' => 'Дыхательный плеер',
		'fields' => array( array( 'key' => 'field_exw_breath_default', 'name' => 'ex_breath_default', 'label' => 'Техника при открытии', 'type' => 'select', 'choices' => exw_breath_choices(), 'default_value' => 'box', 'return_format' => 'value', 'conditional_logic' => array( array( array( 'field' => 'field_exw_widget', 'operator' => '==', 'value' => 'breath' ) ) ), 'instructions' => 'Прямая ссылка #breath=box или ?breath=box имеет приоритет. Доступны long, box, relax, diaphragm, nadi, bee, urge, sigh.' ) ),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'ex' ) ) ),
		'active' => true,
	);
}

add_action( 'acf/init', function () {
	if ( function_exists( 'acf_add_local_field_group' ) ) {
		acf_add_local_field_group( exw_breath_fields() );
	}
} );

function exw_breath_url( $technique, $post_id = 693 ) {
	if ( ! is_string( $technique ) || ! isset( exw_breath_defaults()[ $technique ] ) || 'ex' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) || 'breath' !== get_post_meta( $post_id, 'ex_widget', true ) ) {
		return '';
	}
	return get_permalink( $post_id ) . '#breath=' . rawurlencode( $technique );
}

function exw_breath_validate( $raw ) {
	if ( ! is_array( $raw ) || ! isset( $raw['schema'], $raw['widget'], $raw['mode'], $raw['started'], $raw['ended'], $raw['duration'], $raw['target'], $raw['completed'], $raw['visual'] ) || 1 !== $raw['schema'] || 'breath' !== $raw['widget'] || ! is_string( $raw['mode'] ) || ! isset( exw_breath_defaults()[ $raw['mode'] ] ) || ! is_bool( $raw['completed'] ) || ! in_array( $raw['visual'], array( 'circle', 'lungs', 'line', 'geometry' ), true ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || ! is_int( $raw['duration'] ) || ! is_int( $raw['target'] ) || $raw['duration'] < 1 || $raw['target'] < 1 || $raw['target'] > 3600 || $raw['duration'] > $raw['target'] || $raw['duration'] > $raw['ended'] - $raw['started'] + 2 || ( $raw['completed'] && $raw['duration'] !== $raw['target'] ) ) {
		return false;
	}
	return array_intersect_key( $raw, array_flip( array( 'schema', 'widget', 'mode', 'started', 'ended', 'duration', 'target', 'completed', 'visual' ) ) );
}

function exw_breath_icon( $name ) {
	$icons = array(
		'circle' => '<circle cx="12" cy="12" r="9"/>',
		'lungs' => '<path d="M11 6C8 5 3 10 3 16c0 4 3 5 5 3 2-1 3-2 3-5zM13 6c3-1 8 4 8 10 0 4-3 5-5 3-2-1-3-2-3-5zM12 2v8"/>',
		'line' => '<path d="M2 17c4 0 5-10 10-10s6 10 10 10"/>',
		'geometry' => '<rect x="4" y="4" width="16" height="16" rx="2"/>',
		'settings' => '<path d="M9 3h6l.5 3 2.5 1 2.5-1.2 2 5-2.5 1.5V15l2.5 1.5-2 4-3-1-2 .8-.5 2.7H9l-.5-2.7-2-.8-3 1-2-4L4 15v-2.7L1.5 11l2-5L6 7l2.5-1z"/><circle cx="12" cy="13" r="3"/>',
		'sound' => '<path d="M3 9v6h4l5 4V5L7 9zM16 9a5 5 0 0 1 0 6M19 6a9 9 0 0 1 0 12"/>',
		'vibrate' => '<rect x="8" y="3" width="8" height="18" rx="2"/><path d="M3 8v8M21 8v8"/>',
		'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
		'birds' => '<path d="M3 15c3 0 5-6 9-6 3 0 4 2 5 4l4-1-3 3c-1 3-5 4-9 4H5M15 11h.01"/>',
		'relax' => '<path d="M4 10c3-4 5 4 8 0s5 4 8 0M4 16c3-4 5 4 8 0s5 4 8 0"/>',
		'rain' => '<path d="M6 13a4 4 0 0 1 0-8 6 6 0 0 1 12 2 3 3 0 0 1 0 6zM8 17l-1 3M13 17l-1 3M18 17l-1 3"/>',
		'forest' => '<path d="m12 2 6 8h-3l5 7H4l5-7H6zM12 17v5"/>',
		'breath' => '<path d="M3 8h11a3 3 0 1 0-3-3M3 12h17M3 16h11a3 3 0 1 1-3 3"/>',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $icons[ $name ] ?? '' ) . '</svg>';
}
