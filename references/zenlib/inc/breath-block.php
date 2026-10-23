<?php
/**
 * Дыхательный виджет (.zlb). Логика и отрисовка — js/zl-breath.js, звук — js/zl-audio.js.
 *
 *   render_breath_block( $kod_dyhaniya, $breath_desc = '', $args = array() );
 *
 * $kod_dyhaniya — ACF-группа «Код для визуализации дыхания»:
 *   vdoh, zaderzhka, vydoh, zaderzhka_2, povtori, text_*, text_*_comment, breath_pose, breath_pose_2, desc
 * $args:
 *   autostart (bool)  — запускать сразу;
 *   hero      (bool)  — виджет главной: выбор ритма и фон из «Глобальных переменных».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function render_breath_block( $kod_dyhaniya, $breath_desc = '', $args = array() ) {

	$args = wp_parse_args( $args, array(
		'autostart' => false,
		'hero'      => false,
	) );

	if ( empty( $kod_dyhaniya ) || ! is_array( $kod_dyhaniya ) ) return;

	$k   = $kod_dyhaniya;
	$num = function ( $n ) use ( $k ) { return isset( $k[ $n ] ) ? max( 0, (float) $k[ $n ] ) : 0; };
	$txt = function ( $n, $def = '' ) use ( $k ) { return isset( $k[ $n ] ) && '' !== trim( (string) $k[ $n ] ) ? trim( (string) $k[ $n ] ) : $def; };

	$seq = array();
	foreach ( array( array( 'in', 'vdoh', 1 ), array( 'hold', 'zaderzhka', 1 ), array( 'out', 'vydoh', 0 ), array( 'rest', 'zaderzhka_2', 0 ) ) as $p ) {
		$d = $num( $p[1] );
		if ( $d > 0 ) $seq[] = array( $p[0], $d, $p[2] );
	}
	if ( ! $seq ) return;

	$count = implode( '-', array_map( function ( $p ) { return rtrim( rtrim( number_format( $p[1], 1, '.', '' ), '0' ), '.' ); }, $seq ) );

	$cfg = array(
		'hero'      => (bool) $args['hero'],
		'autostart' => (bool) $args['autostart'],
		'cycles'    => (int) $num( 'povtori' ),
		'custom'    => array(
			'name'  => $args['hero'] ? 'Квадрат' : $txt( 'breath_pose', 'Дыхание' ),
			'count' => $count,
			'desc'  => $args['hero'] ? 'возвращает фокус' : $txt( 'breath_pose_2' ),
			'seq'   => $seq,
			'label' => array(
				'in'   => $txt( 'text_vdoh', 'Вдох' ),
				'hold' => $txt( 'text_pause', 'Задержка' ),
				'out'  => $txt( 'text_vydoh', 'Выдох' ),
				'rest' => $txt( 'text_pause_2', 'Пауза' ),
			),
			'hint'  => array(
				'in'   => $txt( 'text_vdoh_comment' ),
				'hold' => $txt( 'text_pause_comment' ),
				'out'  => $txt( 'text_vydoh_comment' ),
				'rest' => $txt( 'text_pause_2_comment' ),
			),
		),
		'pose'      => array( $txt( 'breath_pose' ), $txt( 'breath_pose_2' ) ),
		'bg'        => $args['hero'] ? (string) zl_opt( 'zl_breath_bg' ) : '',
	);

	if ( ! $breath_desc ) $breath_desc = $txt( 'desc' );

	wp_enqueue_script( 'zl-breath' );
	?>
	<div class="zlb<?php echo $cfg['bg'] ? ' zlb--bg' : ''; ?><?php echo $args['hero'] ? ' zlb--hero' : ''; ?>" data-zlb="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
		<noscript><p class="zlb__noscript"><?php echo esc_html( $cfg['custom']['name'] . ' · ' . $count ); ?></p></noscript>
	</div>
	<?php if ( $breath_desc ) : ?>
		<div class="breath_desc"><?php echo $breath_desc; ?></div>
	<?php endif;
}
