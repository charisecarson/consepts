<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'zl_weather', array(
		'label' => 'Внутренняя погода',
		'public' => false,
		'publicly_queryable' => false,
		'show_ui' => false,
		'show_in_rest' => false,
		'exclude_from_search' => true,
		'rewrite' => false,
		'query_var' => false,
		'supports' => array( 'author' ),
		'capability_type' => array( 'zl_weather', 'zl_weathers' ),
		'map_meta_cap' => true,
	) );
} );

add_filter( 'zl_private_types', function ( $types ) {
	$types[] = 'zl_weather';
	return array_unique( $types );
} );

function zl_weather_choices() {
	return array( 'fog' => 'Туман', 'drizzle' => 'Морось', 'storm' => 'Шторм', 'thunder' => 'Гроза', 'calm' => 'Штиль', 'sun' => 'Солнце', 'heat' => 'Зной' );
}

function zl_weather_history() {
	$posts = get_posts( array(
		'post_type' => 'zl_weather',
		'post_status' => 'private',
		'author' => get_current_user_id(),
		'posts_per_page' => 90,
		'orderby' => 'ID',
		'order' => 'DESC',
	) );
	$history = array();
	$choices = zl_weather_choices();
	foreach ( $posts as $post ) {
		$key = get_post_meta( $post->ID, '_zl_weather', true );
		if ( ! isset( $choices[ $key ] ) ) {
			continue;
		}
		$history[] = array(
			'id' => (int) $post->ID,
			'weather' => $key,
			'label' => $choices[ $key ],
			'date' => get_post_time( 'c', true, $post ),
			'time' => get_post_time( 'j M, H:i', false, $post, true ),
		);
	}
	return $history;
}

function zl_weather_bootstrap() {
	nocache_headers();
	$auth = zl_can_see_private();
	wp_send_json_success( array(
		'auth' => $auth,
		'user' => $auth ? get_current_user_id() : 0,
		'nonce' => $auth ? wp_create_nonce( 'zl_weather' ) : '',
		'history' => $auth ? zl_weather_history() : array(),
	) );
}

add_action( 'wp_ajax_zl_weather_bootstrap', 'zl_weather_bootstrap' );
add_action( 'wp_ajax_nopriv_zl_weather_bootstrap', 'zl_weather_bootstrap' );

function zl_weather_save() {
	nocache_headers();
	if ( ! zl_can_see_private() ) {
		wp_send_json_error( array( 'code' => 'auth' ), 403 );
	}
	if ( ! check_ajax_referer( 'zl_weather', 'nonce', false ) ) {
		wp_send_json_error( array( 'code' => 'nonce' ), 403 );
	}
	$raw = isset( $_POST['weather'] ) ? wp_unslash( $_POST['weather'] ) : '';
	$key = is_string( $raw ) ? sanitize_key( $raw ) : '';
	if ( ! isset( zl_weather_choices()[ $key ] ) ) {
		wp_send_json_error( array( 'code' => 'weather' ), 400 );
	}
	$sid = isset( $_POST['sid'] ) && is_string( $_POST['sid'] ) ? sanitize_text_field( wp_unslash( $_POST['sid'] ) ) : '';
	if ( ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/i', $sid ) ) {
		wp_send_json_error( array( 'code' => 'sid' ), 400 );
	}
	$existing = get_posts( array(
		'post_type' => 'zl_weather',
		'post_status' => 'private',
		'author' => get_current_user_id(),
		'posts_per_page' => 1,
		'fields' => 'ids',
		'meta_key' => '_zl_weather_sid',
		'meta_value' => $sid,
	) );
	if ( $existing ) {
		wp_send_json_success( array( 'history' => zl_weather_history() ) );
	}
	$id = wp_insert_post( array(
		'post_type' => 'zl_weather',
		'post_status' => 'private',
		'post_author' => get_current_user_id(),
		'post_title' => $key,
		'meta_input' => array( '_zl_weather' => $key, '_zl_weather_sid' => $sid ),
	), true );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'code' => 'save' ), 500 );
	}
	wp_send_json_success( array( 'history' => zl_weather_history() ) );
}

add_action( 'wp_ajax_zl_weather_save', 'zl_weather_save' );
