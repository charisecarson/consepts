<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_support_plan_current( $user ) {
	$stored = get_user_meta( $user, '_exw_support_plan', true );
	return is_array( $stored ) && is_int( $stored['revision'] ?? null ) && is_array( $stored['items'] ?? null ) ? $stored : array( 'revision' => 0, 'items' => array(), 'source' => null, 'mutation' => '' );
}

function exw_support_catalogue() {
	$actions = exw_support_actions();
	$links = exw_links();
	foreach ( $actions as &$item ) {
		$item['url'] = $links[ $item['practice'] ] ?? '';
		$item['art'] = zl_ex_illustration( $item['icon'], 36 );
	}
	unset( $item );
	return $actions;
}

function exw_support_plan_authorize() {
	nocache_headers();
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'code' => 'auth' ), 403 );
	}
	if ( ! check_ajax_referer( 'exw_support_plan', 'nonce', false ) ) {
		wp_send_json_error( array( 'code' => 'nonce' ), 403 );
	}
	if ( ! isset( $_POST['user'] ) || ! is_scalar( $_POST['user'] ) || get_current_user_id() !== absint( $_POST['user'] ) ) {
		wp_send_json_error( array( 'code' => 'account' ), 403 );
	}
	return get_current_user_id();
}

function exw_support_plan_bootstrap() {
	nocache_headers();
	$auth = is_user_logged_in() && current_user_can( 'edit_posts' );
	wp_send_json_success( $auth ? array( 'auth' => true, 'user' => get_current_user_id(), 'nonce' => wp_create_nonce( 'exw_support_plan' ), 'plan' => exw_support_plan_current( get_current_user_id() ), 'actions' => exw_support_catalogue() ) : array( 'auth' => false ) );
}
add_action( 'wp_ajax_exw_support_plan_bootstrap', 'exw_support_plan_bootstrap' );
add_action( 'wp_ajax_nopriv_exw_support_plan_bootstrap', 'exw_support_plan_bootstrap' );

function exw_support_plan_items( $raw ) {
	if ( ! is_array( $raw ) || array_values( $raw ) !== $raw || count( $raw ) > 20 ) {
		return false;
	}
	$items = $ids = array();
	foreach ( $raw as $item ) {
		if ( ! is_array( $item ) || ! is_string( $item['key'] ?? null ) || ! is_bool( $item['done'] ?? null ) || in_array( $item['key'], $ids, true ) ) {
			return false;
		}
		$key = $item['key'];
		$clean = array( 'key' => $key, 'done' => $item['done'] );
		if ( ! isset( exw_support_actions()[ $key ] ) ) {
			if ( ! preg_match( '/\Acustom-[a-f0-9-]{36}\z/', $key ) || ! is_string( $item['title'] ?? null ) || ! preg_match( '/\A.{1,200}\z/us', $item['title'] ) ) {
				return false;
			}
			$clean['title'] = trim( sanitize_text_field( $item['title'] ) );
			if ( '' === $clean['title'] ) {
				return false;
			}
		}
		$ids[] = $key;
		$items[] = $clean;
	}
	return $items;
}

add_action( 'wp_ajax_exw_support_plan_save', function () {
	$user = exw_support_plan_authorize();
	$input = isset( $_POST['data'] ) && is_string( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '';
	$raw = strlen( $input ) <= 16384 ? json_decode( $input, true ) : null;
	if ( ! is_array( $raw ) || ! is_int( $raw['revision'] ?? null ) || $raw['revision'] < 0 || ! is_string( $raw['mutation'] ?? null ) || ! preg_match( '/\A[a-f0-9-]{36}\z/', $raw['mutation'] ) || ! in_array( $raw['mode'] ?? null, array( 'from-test', 'edit', 'remove' ), true ) ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$items = array();
	$source = null;
	if ( 'from-test' === $raw['mode'] ) {
		$sid = $raw['sid'] ?? null;
		$practice = $raw['practice'] ?? null;
		if ( ! is_string( $sid ) || ! preg_match( '/\A[a-f0-9-]{36}\z/', $sid ) || ! is_int( $practice ) || ! exw_history_supported( $practice ) || 'depression' !== get_post_meta( $practice, 'ex_widget', true ) ) {
			wp_send_json_error( array( 'code' => 'session' ), 400 );
		}
		$id = exw_history_existing( $user, $sid );
		$post = $id ? get_post( $id ) : null;
		$data = $post ? exw_depression_validate( json_decode( $post->post_content, true ) ) : false;
		if ( ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || $user !== (int) $post->post_author || $practice !== (int) $post->post_parent || 'depression' !== get_post_meta( $id, '_exw_widget', true ) || ! $data || ! $data['selected'] ) {
			wp_send_json_error( array( 'code' => 'session' ), 404 );
		}
		foreach ( $data['selected'] as $key ) {
			$items[] = array( 'key' => $key, 'done' => false );
		}
		$source = array( 'practice' => $practice, 'sid' => $sid );
	} elseif ( 'edit' === $raw['mode'] ) {
		$items = exw_support_plan_items( $raw['items'] ?? null );
		if ( false === $items ) {
			wp_send_json_error( array( 'code' => 'data' ), 400 );
		}
	}
	$key = 'exw_support_lock_' . $user;
	if ( ! add_option( $key, time(), '', false ) ) {
		wp_send_json_error( array( 'code' => 'busy' ), 409 );
	}
	$error = null;
	try {
		$current = exw_support_plan_current( $user );
		if ( $current['mutation'] === $raw['mutation'] ) {
			$next = $current;
		} elseif ( $current['revision'] !== $raw['revision'] ) {
			$error = 'conflict';
		} else {
			$next = array( 'revision' => $current['revision'] + 1, 'items' => $items, 'source' => 'edit' === $raw['mode'] ? $current['source'] : $source, 'mutation' => $raw['mutation'] );
			update_user_meta( $user, '_exw_support_plan', wp_slash( $next ) );
			if ( get_user_meta( $user, '_exw_support_plan', true ) !== $next ) {
				$error = 'save';
			}
		}
	} finally {
		delete_option( $key );
	}
	if ( $error ) {
		wp_send_json_error( array( 'code' => $error ), 'save' === $error ? 500 : 409 );
	}
	wp_send_json_success( array( 'plan' => $next ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page_template( 'page-main.php' ) && 'depression' !== exw_current() ) {
		return;
	}
	$base = 'inc/ex-widgets/depression/';
	wp_enqueue_script( 'exw-support-plan', get_theme_file_uri( $base . 'support-plan.js' ), array(), filemtime( get_theme_file_path( $base . 'support-plan.js' ) ), true );
	wp_add_inline_script( 'exw-support-plan', 'window.EXW_SUPPORT=' . wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ) ) ) . ';', 'before' );
	wp_enqueue_style( 'exw-support-plan', get_theme_file_uri( $base . 'support-plan.css' ), array(), filemtime( get_theme_file_path( $base . 'support-plan.css' ) ) );
}, 25 );
