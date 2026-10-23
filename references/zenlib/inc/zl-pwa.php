<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zl_pwa_icon_url( $name ) {
	return get_theme_file_uri( 'img/pwa/' . $name );
}

add_filter( 'get_site_icon_url', function ( $url, $size ) {
	$name = $size <= 32 ? 'favicon-32.png' : ( $size <= 180 ? 'apple-touch-icon.png' : ( $size <= 192 ? 'icon-192.png' : 'icon-512.png' ) );
	return zl_pwa_icon_url( $name );
}, 20, 2 );

add_filter( 'pwaforwp_final_settings_vals', function ( $settings ) {
	$settings['icon']                  = zl_pwa_icon_url( 'icon-192.png' );
	$settings['splash_icon']           = zl_pwa_icon_url( 'icon-512.png' );
	$settings['app_maskable_icon']     = zl_pwa_icon_url( 'maskable-192.png' );
	$settings['splash_maskable_icon']  = zl_pwa_icon_url( 'maskable-512.png' );
	$settings['monochrome']           = zl_pwa_icon_url( 'monochrome-512.png' );
	$settings['screenshots']          = '';
	$settings['screenshots_multiple'] = array();
	$settings['theme_color']          = '#F4F3E8';
	$settings['background_color']     = '#F4F3E8';
	return $settings;
}, 20 );

add_filter( 'pwaforwp_manifest', function ( $manifest ) {
	$manifest['icons'] = array();
	foreach ( array( 'any' => 'icon', 'maskable' => 'maskable' ) as $purpose => $prefix ) {
		foreach ( array( 192, 512 ) as $size ) {
			$manifest['icons'][] = array(
				'src'     => zl_pwa_icon_url( $prefix . '-' . $size . '.png' ),
				'sizes'   => $size . 'x' . $size,
				'type'    => 'image/png',
				'purpose' => $purpose,
			);
		}
	}
	$manifest['icons'][] = array(
		'src'     => zl_pwa_icon_url( 'monochrome-512.png' ),
		'sizes'   => '512x512',
		'type'    => 'image/png',
		'purpose' => 'monochrome',
	);
	unset( $manifest['screenshots'] );
	$manifest['theme_color']      = '#F4F3E8';
	$manifest['background_color'] = '#F4F3E8';
	return $manifest;
}, 99 );

add_filter( 'pwaforwp_apple_touch_icons', function () {
	return '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( zl_pwa_icon_url( 'apple-touch-icon.png' ) ) . '">' . "\n";
} );

function zl_pwa_replace_callback( $hook, $method, $replacement ) {
	global $wp_filter;
	if ( empty( $wp_filter[ $hook ] ) ) {
		return;
	}
	$replaced = false;
	foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$function = $callback['function'];
			if ( is_array( $function ) && is_object( $function[0] ) && is_a( $function[0], 'PWAFORWP_Service_Worker' ) && $method === $function[1] ) {
				remove_action( $hook, $function, $priority );
				$replaced = true;
			}
		}
	}
	if ( $replaced ) {
		add_action( $hook, $replacement, 'wp_head' === $hook ? 1 : 10 );
	}
}

add_action( 'wp', function () {
	if ( ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) || ( function_exists( 'ampforwp_is_amp_endpoint' ) && ampforwp_is_amp_endpoint() ) ) {
		return;
	}
	zl_pwa_replace_callback( 'wp_head', 'pwaforwp_paginated_post_add_homescreen', 'zl_pwa_manifest_link' );
	zl_pwa_replace_callback( 'wp_footer', 'pwaforwp_custom_add_to_home_screen', 'zl_pwa_install_prompt' );
}, 20 );

function zl_pwa_manifest_link() {
	echo '<link rel="manifest" href="' . esc_url( rest_url( 'pwa-for-wp/v2/pwa-manifest-json' ) ) . '">' . "\n";
}

function zl_pwa_install_prompt() {
	$settings = pwaforwp_defaultSettings();
	if ( empty( $settings['custom_add_to_home_setting'] ) || empty( $settings['normal_enable'] ) ) {
		return;
	}
	?>
	<aside id="pwaforwp-add-to-home-click" class="pwaforwp-footer-prompt zl-pwa-prompt" aria-labelledby="zl-pwa-title">
		<button type="button" id="pwaforwp-prompt-close" class="pwaforwp-prompt-close zl-pwa-prompt__close" aria-label="Закрыть предложение установки"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
		<div class="zl-pwa-prompt__content">
			<span class="zl-pwa-prompt__logo">ZENLIB</span>
			<h3 id="zl-pwa-title">В приложении удобней!</h3>
			<p>Добавь на главный экран, чтобы открывать быстрее.</p>
		</div>
		<button type="button" class="pwaforwp-btn pwaforwp-btn-add-to-home zl-pwa-prompt__install">Установить</button>
	</aside>
	<?php
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'zl-pwa', get_theme_file_uri( 'css/zl-pwa.css' ), array( 'zl-design' ), filemtime( get_theme_file_path( 'css/zl-pwa.css' ) ) );
	wp_enqueue_script( 'zl-pwa', get_theme_file_uri( 'js/zl-pwa.js' ), array(), filemtime( get_theme_file_path( 'js/zl-pwa.js' ) ), true );
}, 50 );
