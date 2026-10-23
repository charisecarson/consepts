<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'ex_session', array(
		'label'               => 'Прохождения практик',
		'public'              => false,
		'publicly_queryable'  => false,
		'show_ui'             => false,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'rewrite'             => false,
		'query_var'           => false,
		'supports'            => array( 'author' ),
		'capability_type'     => array( 'ex_session', 'ex_sessions' ),
		'map_meta_cap'        => true,
	) );
} );

add_filter( 'zl_private_types', function ( $types ) {
	$types[] = 'ex_session';
	return array_unique( $types );
} );

function exw_history_practice( $id ) {
	$id = absint( $id );
	if ( 1956 === $id && 'ex' === get_post_type( 214 ) && 'body-map' === get_post_meta( 214, 'ex_widget', true ) && 'publish' === get_post_status( 214 ) ) {
		$id = 214;
	}
	return $id;
}

function exw_history_supported( $id ) {
	return 'ex' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && in_array( get_post_meta( $id, 'ex_widget', true ), array( 'quit-smoking', 'glitter-jar', 'emotion-wheel', 'self-compassion', 'guilt-compass', 'depression', 'body-map', 'needs', 'breath', 'grounding', 'cocoon', 'anchors', 'idea-bank', 'impulse-pause', 'purchase', 'thought-analysis', 'three-scenarios', 'thought-sort', 'leaves', 'action-start', 'pleasant-plan', 'shake', 'pmr', 'heavy', 'shuffle', 'evening' ), true );
}

function exw_history_authorize() {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'code' => 'auth' ), 403 );
	}
	if ( ! check_ajax_referer( 'exw_history', 'nonce', false ) ) {
		wp_send_json_error( array( 'code' => 'nonce' ), 403 );
	}
	$id = exw_history_practice( isset( $_POST['practice'] ) ? $_POST['practice'] : 0 );
	if ( ! exw_history_supported( $id ) ) {
		wp_send_json_error( array( 'code' => 'practice' ), 400 );
	}
	return $id;
}

function exw_history_bootstrap() {
	nocache_headers();
	$auth = is_user_logged_in() && current_user_can( 'edit_posts' );
	$id   = exw_history_practice( isset( $_POST['practice'] ) ? $_POST['practice'] : 0 );
	if ( ! exw_history_supported( $id ) ) {
		wp_send_json_error( array( 'code' => 'practice' ), 400 );
	}
	wp_send_json_success( array(
		'auth'     => $auth,
		'user'     => $auth ? get_current_user_id() : 0,
		'nonce'    => $auth ? wp_create_nonce( 'exw_history' ) : '',
		'practice' => $id,
		'selected' => $auth && '1' === (string) get_user_meta( get_current_user_id(), '_exw_summary_' . $id, true ),
	) );
}

add_action( 'wp_ajax_exw_history_bootstrap', 'exw_history_bootstrap' );
add_action( 'wp_ajax_nopriv_exw_history_bootstrap', 'exw_history_bootstrap' );

function exw_history_validate( $raw, $widget = 'body-map' ) {
	if ( 'quit-smoking' === $widget ) {
		return exw_quit_smoking_validate( $raw );
	}
	if ( 'glitter-jar' === $widget ) {
		return exw_aquarium_validate( $raw );
	}
	if ( 'emotion-wheel' === $widget ) {
		return exw_emotion_wheel_validate( $raw );
	}
	if ( in_array( $widget, array( 'self-compassion', 'guilt-compass' ), true ) ) {
		return exw_support_validate( $raw, $widget );
	}
	if ( 'depression' === $widget ) {
		return exw_depression_validate( $raw );
	}
	if ( in_array( $widget, array( 'pmr', 'heavy', 'shuffle', 'evening' ), true ) ) {
		return exw_evening_validate( $raw, $widget );
	}
	if ( 'shake' === $widget ) {
		return exw_shake_validate( $raw );
	}
	if ( 'pleasant-plan' === $widget ) {
		return exw_pleasant_plan_validate( $raw );
	}
	if ( 'action-start' === $widget ) {
		return exw_action_start_validate( $raw );
	}
	if ( 'leaves' === $widget ) {
		return exw_leaves_validate( $raw );
	}
	if ( 'thought-sort' === $widget ) {
		return exw_thought_sort_validate( $raw );
	}
	if ( 'three-scenarios' === $widget ) {
		return exw_three_scenarios_validate( $raw );
	}
	if ( 'thought-analysis' === $widget ) {
		return exw_thought_analysis_validate( $raw );
	}
	if ( 'purchase' === $widget ) {
		return exw_purchase_validate( $raw );
	}
	if ( 'impulse-pause' === $widget ) {
		return exw_impulse_pause_validate( $raw );
	}
	if ( 'idea-bank' === $widget ) {
		return exw_idea_bank_validate( $raw );
	}
	if ( in_array( $widget, array( 'grounding', 'cocoon', 'anchors' ), true ) ) {
		return exw_sensory_validate( $raw, $widget );
	}
	if ( 'breath' === $widget ) {
		return exw_breath_validate( $raw );
	}
	if ( 'needs' === $widget ) {
		return exw_needs_validate( $raw );
	}
	if ( ! is_array( $raw ) || ! isset( $raw['schema'], $raw['widget'], $raw['mode'], $raw['started'], $raw['ended'], $raw['state'] ) || 1 !== $raw['schema'] || 'body-map' !== $raw['widget'] || ! in_array( $raw['mode'], array( 'free', 'scan' ), true ) || ! is_array( $raw['state'] ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS ) {
		return false;
	}
	$data  = exw_body_map_data();
	$state = array();
	foreach ( $raw['state'] as $zone => $sense ) {
		if ( ! isset( $data['zones'][ $zone ] ) || ! is_string( $sense ) || ( '' !== $sense && ! isset( $data['senses'][ $sense ] ) ) ) {
			return false;
		}
		$state[ $zone ] = $sense;
	}
	if ( ! $state ) {
		return false;
	}
	return array(
		'schema'  => 1,
		'widget'  => 'body-map',
		'mode'    => $raw['mode'],
		'started' => $raw['started'],
		'ended'   => $raw['ended'],
		'state'   => $state,
	);
}

function exw_history_existing( $user, $sid, $include_deleted = false ) {
	$ids = get_posts( array(
		'post_type'      => 'ex_session',
		'post_status'    => $include_deleted ? array( 'private', 'trash' ) : 'private',
		'author'         => $user,
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_exw_sid',
		'meta_value'     => $sid,
	) );
	return $ids ? (int) $ids[0] : 0;
}

function exw_history_session_lock( $id ) {
	$key = '_exw_session_lock_' . $id;
	$now = time();
	$old = get_option( $key );
	if ( $old && (int) $old < $now - 300 ) {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => $key, 'option_value' => (string) $old ) );
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
	if ( ! add_option( $key, $now, '', false ) ) {
		wp_send_json_error( array( 'code' => 'busy' ), 409 );
	}
	return $key;
}

add_action( 'wp_ajax_exw_history_delete', function () {
	$practice = exw_history_authorize();
	$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$key = exw_history_session_lock( $id );
	$error = null;
	try {
		$post = get_post( $id );
		if ( ! $post || 'ex_session' !== $post->post_type || get_current_user_id() !== (int) $post->post_author || $practice !== (int) $post->post_parent || get_post_meta( $practice, 'ex_widget', true ) !== get_post_meta( $id, '_exw_widget', true ) || ! in_array( $post->post_status, array( 'private', 'trash' ), true ) ) {
			$error = 'session';
		} else {
			$deleted = 'trash' === $post->post_status ? $id : wp_update_post( array( 'ID' => $id, 'post_status' => 'trash' ), true );
			if ( is_wp_error( $deleted ) || ! $deleted ) { $error = 'save'; }
			$sid = get_post_meta( $id, '_exw_sid', true );
		}
	} finally {
		delete_option( $key );
	}
	if ( $error ) { wp_send_json_error( array( 'code' => $error ), 'session' === $error ? 404 : 500 ); }
	wp_send_json_success( array( 'id' => $id, 'sid' => $sid ) );
} );

function exw_breath_history_stats( $practice, $user ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT p.post_date_gmt, d.meta_value AS duration, c.meta_value AS completed FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '_exw_duration' INNER JOIN {$wpdb->postmeta} w ON w.post_id = p.ID AND w.meta_key = '_exw_widget' AND w.meta_value = 'breath' LEFT JOIN {$wpdb->postmeta} c ON c.post_id = p.ID AND c.meta_key = '_exw_completed' WHERE p.post_type = 'ex_session' AND p.post_status = 'private' AND p.post_parent = %d AND p.post_author = %d ORDER BY p.post_date_gmt DESC",
		$practice, $user
	) );
	$stats = array( 'duration' => 0, 'completed' => 0, 'streak' => 0 );
	$days = array();
	foreach ( $rows as $row ) {
		$stats['duration'] += min( 3600, max( 0, (int) $row->duration ) );
		if ( '1' === (string) $row->completed ) {
			++$stats['completed'];
			$days[ wp_date( 'Y-m-d', strtotime( $row->post_date_gmt . ' UTC' ) ) ] = true;
		}
	}
	$day = new DateTimeImmutable( wp_date( 'Y-m-d' ), wp_timezone() );
	if ( ! isset( $days[ $day->format( 'Y-m-d' ) ] ) ) {
		$day = $day->modify( '-1 day' );
	}
	while ( isset( $days[ $day->format( 'Y-m-d' ) ] ) ) {
		++$stats['streak'];
		$day = $day->modify( '-1 day' );
	}
	return $stats;
}

add_action( 'wp_ajax_exw_history_save', function () {
	$practice = exw_history_authorize();
	$input    = isset( $_POST['data'] ) && is_string( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '';
	$sid      = isset( $_POST['sid'] ) && is_string( $_POST['sid'] ) ? wp_unslash( $_POST['sid'] ) : '';
	$limit = in_array( get_post_meta( $practice, 'ex_widget', true ), array( 'quit-smoking', 'idea-bank', 'impulse-pause' ), true ) ? 8192 : 4096;
	if ( in_array( get_post_meta( $practice, 'ex_widget', true ), array( 'action-start', 'pleasant-plan', 'evening' ), true ) ) {
		$limit = 32768;
	}
	if ( 'leaves' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$limit = 524288;
	}
	if ( in_array( get_post_meta( $practice, 'ex_widget', true ), array( 'self-compassion', 'guilt-compass', 'purchase' ), true ) ) {
		$limit = 65536;
	}
	if ( 'three-scenarios' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$limit = 98304;
	}
	if ( 'thought-sort' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$limit = 1048576;
	}
	if ( 'thought-analysis' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$limit = 393216;
	}
	if ( strlen( $input ) > $limit || ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $sid ) ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$data = exw_history_validate( json_decode( $input, true ), get_post_meta( $practice, 'ex_widget', true ) );
	if ( ! $data ) {
		wp_send_json_error( array( 'code' => 'data' ), 400 );
	}
	$user     = get_current_user_id();
	$existing = exw_history_existing( $user, $sid, true );
	if ( $existing ) {
		wp_send_json_success( array( 'id' => $existing, 'deleted' => 'trash' === get_post_status( $existing ) ) );
	}
	$key = '_exw_lock_' . md5( $user . ':' . $sid );
	$now = time();
	$old = get_option( $key );
	if ( $old && (int) $old < $now - 300 ) {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => $key, 'option_value' => (string) $old ) );
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
	if ( ! add_option( $key, $now, '', false ) ) {
		wp_send_json_error( array( 'code' => 'busy' ), 409 );
	}
	try {
		$existing = exw_history_existing( $user, $sid, true );
		$id = $existing ? $existing : wp_insert_post( array(
			'post_type'     => 'ex_session',
			'post_status'   => 'private',
			'post_author'   => $user,
			'post_parent'   => $practice,
			'post_title'    => 'Прохождение практики',
			'post_content'  => wp_slash( wp_json_encode( $data ) ),
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $data['ended'] ),
			'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $data['ended'] ) ),
			'meta_input'    => array( '_exw_support_phrase' => 'self-compassion' === $data['widget'] && $data['state']['savePhrase'] ? '1' : '0', '_exw_sid' => $sid, '_exw_widget' => $data['widget'], '_exw_duration' => isset( $data['duration'] ) ? $data['duration'] : $data['ended'] - $data['started'], '_exw_completed' => 'breath' === $data['widget'] && $data['completed'] ? '1' : '0' ),
		), true );
	} finally {
		delete_option( $key );
	}
	if ( is_wp_error( $id ) || ! $id ) {
		wp_send_json_error( array( 'code' => 'save' ), 500 );
	}
	wp_send_json_success( array( 'id' => (int) $id, 'deleted' => 'trash' === get_post_status( $id ) ) );
} );

function exw_history_item( $post, $practice ) {
	if ( ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || get_current_user_id() !== (int) $post->post_author || $practice !== (int) $post->post_parent || get_post_meta( $practice, 'ex_widget', true ) !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
		return false;
	}
	$data = json_decode( $post->post_content, true );
	if ( ! is_array( $data ) || empty( $data['ended'] ) || ! isset( $data['widget'] ) || $data['widget'] !== get_post_meta( $practice, 'ex_widget', true ) ) {
		return false;
	}
	if ( in_array( $data['widget'], array( 'body-map', 'needs', 'breath', 'grounding', 'cocoon', 'anchors' ), true ) ) {
		$data = exw_history_validate( $data, $data['widget'] );
		if ( ! $data ) { return false; }
	}
	if ( 'quit-smoking' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_quit_smoking_validate( $data );
		if ( ! $data || 'quit-smoking' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'glitter-jar' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_aquarium_validate( $data );
		if ( ! $data || 'glitter-jar' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'emotion-wheel' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_emotion_wheel_validate( $data );
		if ( ! $data || 'emotion-wheel' !== get_post_meta( $post->ID, '_exw_widget', true ) ) { return false; }
	}
	$support_widget = get_post_meta( $practice, 'ex_widget', true );
	if ( in_array( $support_widget, array( 'self-compassion', 'guilt-compass' ), true ) ) {
		$data = exw_support_validate( $data, $support_widget );
		if ( ! $data || $support_widget !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'depression' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_depression_validate( $data );
		if ( ! $data || 'depression' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'idea-bank' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_idea_bank_validate( $data );
		if ( ! $data ) {
			return false;
		}
		$data = exw_idea_bank_item( $post->ID, $data );
	}
	if ( 'purchase' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_purchase_validate( $data );
		if ( ! $data || 'purchase' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
		$data = exw_purchase_item( $post->ID, $data );
	}
	if ( 'thought-analysis' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_thought_analysis_validate( $data, (bool) get_post_meta( $post->ID, '_exw_thought_analysis_legacy', true ) );
		if ( ! $data || 'thought-analysis' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'three-scenarios' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_three_scenarios_validate( $data );
		if ( ! $data || 'three-scenarios' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'thought-sort' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_thought_sort_validate( $data );
		if ( ! $data || 'thought-sort' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'leaves' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_leaves_validate( $data );
		if ( ! $data || 'leaves' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'action-start' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_action_start_validate( $data );
		if ( ! $data || 'action-start' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	if ( 'pleasant-plan' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_pleasant_plan_validate( $data );
		if ( ! $data || 'pleasant-plan' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
		$data = exw_pleasant_plan_item( $post->ID, $data );
	}
	if ( 'shake' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$data = exw_shake_validate( $data );
		if ( ! $data || 'shake' !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	$evening_widget = get_post_meta( $practice, 'ex_widget', true );
	if ( in_array( $evening_widget, array( 'pmr', 'heavy', 'shuffle', 'evening' ), true ) ) {
		$data = exw_evening_validate( $data, $evening_widget );
		if ( ! $data || $evening_widget !== get_post_meta( $post->ID, '_exw_widget', true ) ) {
			return false;
		}
	}
	return array( 'id' => $post->ID, 'sid' => get_post_meta( $post->ID, '_exw_sid', true ), 'date' => wp_date( in_array( get_post_meta( $practice, 'ex_widget', true ), array( 'thought-analysis', 'three-scenarios' ), true ) ? 'j F Y' : 'j F Y, H:i', (int) $data['ended'] ), 'data' => $data );
}

add_action( 'wp_ajax_exw_history_list', function () {
	nocache_headers();
	$practice = exw_history_authorize();
	$page     = max( 1, absint( isset( $_POST['page'] ) ? $_POST['page'] : 1 ) );
	$q = new WP_Query( array(
		'post_type'      => 'ex_session',
		'post_status'    => 'private',
		'post_parent'    => $practice,
		'author'         => get_current_user_id(),
		'posts_per_page' => 10,
		'paged'          => min( $page, 100000 ),
		'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	) );
	$items = array();
	foreach ( $q->posts as $post ) {
		$item = exw_history_item( $post, $practice );
		if ( $item ) { $items[] = $item; }
	}
	$response = array( 'items' => $items, 'more' => $page < $q->max_num_pages, 'total' => (int) $q->found_posts );
	if ( 'breath' === get_post_meta( $practice, 'ex_widget', true ) ) {
		$response['stats'] = exw_breath_history_stats( $practice, get_current_user_id() );
	}
	wp_send_json_success( $response );
} );

add_action( 'wp_ajax_exw_history_select', function () {
	$practice = exw_history_authorize();
	$value    = isset( $_POST['selected'] ) && '1' === $_POST['selected'];
	$key      = '_exw_summary_' . $practice;
	if ( $value ) {
		update_user_meta( get_current_user_id(), $key, '1' );
	} else {
		delete_user_meta( get_current_user_id(), $key );
	}
	$stored = '1' === (string) get_user_meta( get_current_user_id(), $key, true );
	if ( $stored !== $value ) {
		wp_send_json_error( array( 'code' => 'save' ), 500 );
	}
	wp_send_json_success( array( 'selected' => $stored ) );
} );

add_action( 'wp_ajax_exw_history_read', function () {
	nocache_headers();
	$practice = exw_history_authorize();
	$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$item = exw_history_item( get_post( $id ), $practice );
	if ( ! $item ) { wp_send_json_error( array( 'code' => 'session' ), 404 ); }
	wp_send_json_success( $item );
} );

require_once get_theme_file_path( 'inc/zl-history.php' );
