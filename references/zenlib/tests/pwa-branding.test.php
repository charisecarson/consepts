<?php
define( 'ABSPATH', __DIR__ . '/' );

class ZL_Test_Hook {
	public $callbacks = array();
}

$wp_filter = array();
function add_filter( $hook, $callback, $priority = 10, $accepted = 1 ) {
	global $wp_filter;
	if ( ! isset( $wp_filter[ $hook ] ) ) {
		$wp_filter[ $hook ] = new ZL_Test_Hook();
	}
	$wp_filter[ $hook ]->callbacks[ $priority ][] = array( 'function' => $callback, 'accepted' => $accepted );
	ksort( $wp_filter[ $hook ]->callbacks );
}
function add_action( $hook, $callback, $priority = 10, $accepted = 1 ) {
	add_filter( $hook, $callback, $priority, $accepted );
}
function remove_action( $hook, $callback, $priority = 10 ) {
	global $wp_filter;
	foreach ( $wp_filter[ $hook ]->callbacks[ $priority ] as $key => $item ) {
		if ( $callback === $item['function'] ) {
			unset( $wp_filter[ $hook ]->callbacks[ $priority ][ $key ] );
		}
	}
}
function apply_filters( $hook, $value, ...$args ) {
	global $wp_filter;
	foreach ( $wp_filter[ $hook ]->callbacks ?? array() as $callbacks ) {
		foreach ( $callbacks as $item ) {
			$value = call_user_func_array( $item['function'], array_slice( array_merge( array( $value ), $args ), 0, $item['accepted'] ) );
		}
	}
	return $value;
}
function do_action( $hook ) {
	global $wp_filter;
	foreach ( $wp_filter[ $hook ]->callbacks ?? array() as $callbacks ) {
		foreach ( $callbacks as $item ) {
			call_user_func( $item['function'] );
		}
	}
}
function get_theme_file_uri( $path ) {
	return 'https://example.org/wp-content/themes/zenlib/' . $path;
}
function rest_url( $path ) {
	return 'https://example.org/wp-json/' . $path;
}
function esc_url( $url ) {
	return htmlspecialchars( $url, ENT_QUOTES );
}
function pwaforwp_defaultSettings() {
	return apply_filters( 'pwaforwp_final_settings_vals', $GLOBALS['settings'] );
}
function check( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

require __DIR__ . '/../inc/zl-pwa.php';

$settings = array( 'custom_add_to_home_setting' => 1, 'normal_enable' => 1, 'default_caching' => 'networkFirst', 'avoid_loggedin_users' => 0, 'notification_feature' => 1 );
if ( in_array( '--render', $argv ?? array(), true ) ) {
	zl_pwa_install_prompt();
	return;
}
$updated = pwaforwp_defaultSettings();
foreach ( $settings as $key => $value ) {
	check( $updated[ $key ] === $value, 'Unrelated setting changed: ' . $key );
}
check( '' === $updated['screenshots'] && array() === $updated['screenshots_multiple'], 'Old screenshots remain' );

$original = array( 'start_url' => 'https://example.org', 'scope' => 'https://example.org/', 'display' => 'standalone', 'orientation' => 'portrait', 'name' => 'ZenLib', 'short_name' => 'ZenLib', 'gcm_sender_id' => 'preserved', 'icons' => array(), 'screenshots' => array( 'old-logo.png' ) );
$manifest = apply_filters( 'pwaforwp_manifest', $original );
foreach ( array( 'start_url', 'scope', 'display', 'orientation', 'name', 'short_name', 'gcm_sender_id' ) as $key ) {
	check( $manifest[ $key ] === $original[ $key ], 'PWA identity or metadata changed: ' . $key );
}
check( ! isset( $manifest['id'] ) && ! isset( $manifest['screenshots'] ), 'Identity or screenshots changed incorrectly' );
check( count( $manifest['icons'] ) === 5, 'Missing icons' );
foreach ( $manifest['icons'] as $icon ) {
	check( strpos( $icon['src'], '/img/pwa/' ) !== false, 'Old icon remains' );
}
check( 'maskable' === $manifest['icons'][2]['purpose'] && '192x192' === $manifest['icons'][2]['sizes'], 'Missing maskable 192' );
check( 'maskable' === $manifest['icons'][3]['purpose'] && '512x512' === $manifest['icons'][3]['sizes'], 'Missing maskable 512' );
check( strpos( apply_filters( 'get_site_icon_url', 'old.png', 32 ), 'favicon-32.png' ) !== false, 'Favicon not updated' );
check( strpos( apply_filters( 'get_site_icon_url', 'old.png', 180 ), 'apple-touch-icon.png' ) !== false, 'iOS icon not updated' );
check( strpos( apply_filters( 'pwaforwp_apple_touch_icons', 'old' ), '180x180' ) !== false, 'iOS header incorrect' );

class PWAFORWP_Service_Worker {
	public function pwaforwp_paginated_post_add_homescreen() { echo 'OLD MANIFEST'; }
	public function pwaforwp_custom_add_to_home_screen() { echo 'OLD PROMPT'; }
	public function service_worker() { echo 'PRESERVED WORKER'; }
}
$worker = new PWAFORWP_Service_Worker();
add_action( 'wp_head', array( $worker, 'pwaforwp_paginated_post_add_homescreen' ), 1 );
add_action( 'wp_footer', array( $worker, 'pwaforwp_custom_add_to_home_screen' ) );
add_action( 'wp_footer', array( $worker, 'service_worker' ), 20 );
do_action( 'wp' );
do_action( 'wp' );
ob_start();
do_action( 'wp_head' );
$head = ob_get_clean();
check( substr_count( $head, 'rel="manifest"' ) === 1, 'Duplicate manifest' );
check( strpos( $head, 'pwa-for-wp/v2/pwa-manifest-json' ) !== false, 'Not using plugin dynamic manifest' );
ob_start();
do_action( 'wp_footer' );
$html = ob_get_clean();
check( substr_count( $html, 'id="pwaforwp-add-to-home-click"' ) === 1, 'Duplicate prompt' );
check( strpos( $html, 'PRESERVED WORKER' ) !== false, 'Service worker removed' );
check( strpos( $html, 'ZENLIB' ) !== false && strpos( $html, '<img' ) === false, 'Prompt branding incorrect' );
check( strpos( $html, 'type="button"' ) !== false, 'Missing native buttons' );
check( strpos( $html, 'OLD' ) === false, 'Old branding remains' );
$settings['custom_add_to_home_setting'] = 0;
ob_start();
zl_pwa_install_prompt();
check( '' === ob_get_clean(), 'Disabled prompt rendered' );
echo "PWA branding: PHP checks passed\n";
