<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page( 'history' ) ) { return; }
	wp_enqueue_style( 'zl-history', get_theme_file_uri( 'css/zl-history.css' ), array( 'zl-design' ), filemtime( get_theme_file_path( 'css/zl-history.css' ) ) );
	wp_enqueue_script( 'zl-history', get_theme_file_uri( 'js/zl-history.js' ), array(), filemtime( get_theme_file_path( 'js/zl-history.js' ) ), true );
	wp_add_inline_script( 'zl-history', 'window.ZL_HISTORY=' . wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ), 'login' => wp_login_url( home_url( '/history/' ) ) ) ) . ';', 'before' );
} );

add_filter( 'template_include', function ( $template ) {
	return is_page( 'history' ) ? get_theme_file_path( 'page-history.php' ) : $template;
}, 99 );

add_filter( 'wp_robots', function ( $robots ) {
	if ( is_page( 'history' ) ) { $robots['noindex'] = true; $robots['nofollow'] = true; }
	return $robots;
} );

function zl_history_catalog() {
	$items = array();
	$meta = get_user_meta( get_current_user_id() );
	$posts = get_posts( array( 'post_type' => 'ex', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => array( 'title' => 'ASC', 'ID' => 'ASC' ) ) );
	foreach ( $posts as $post ) {
		if ( ! exw_history_supported( $post->ID ) ) { continue; }
		$key = '_exw_summary_' . $post->ID;
		$items[] = array( 'id' => $post->ID, 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'widget' => get_post_meta( $post->ID, 'ex_widget', true ), 'selected' => isset( $meta[ $key ][0] ) && '1' === (string) $meta[ $key ][0] );
	}
	return $items;
}

add_action( 'wp_ajax_zl_history_bootstrap', 'zl_history_bootstrap' );
add_action( 'wp_ajax_nopriv_zl_history_bootstrap', 'zl_history_bootstrap' );
function zl_history_bootstrap() {
	nocache_headers();
	$auth = is_user_logged_in() && current_user_can( 'edit_posts' );
	wp_send_json_success( array( 'auth' => $auth, 'user' => $auth ? get_current_user_id() : 0, 'nonce' => $auth ? wp_create_nonce( 'exw_history' ) : '', 'practices' => $auth ? zl_history_catalog() : array() ) );
}

function zl_history_range( $input ) {
	$period = isset( $input['period'] ) && is_string( $input['period'] ) ? $input['period'] : 'month';
	$now = new DateTimeImmutable( 'today', wp_timezone() );
	if ( 'all' === $period ) { return array(); }
	if ( in_array( $period, array( 'week', 'month' ), true ) ) {
		$from = $now->modify( 'week' === $period ? '-6 days' : '-29 days' );
		$to = $now->modify( '+1 day' );
	} elseif ( 'custom' === $period ) {
		$dates = array();
		foreach ( array( 'from', 'to' ) as $key ) {
			$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
			if ( ! preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value ) ) { return false; }
			$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $value || $date->format( 'Y' ) < 2000 || $date > $now ) { return false; }
			$dates[] = $date;
		}
		if ( $dates[0] > $dates[1] ) { return false; }
		$from = $dates[0]; $to = $dates[1]->modify( '+1 day' );
	} else { return false; }
	return array( $from->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ), $to->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ) );
}

function zl_history_brief( $data ) {
	$state = isset( $data['state'] ) && is_array( $data['state'] ) ? $data['state'] : array();
	if ( 'depression' === $data['widget'] ) { return 'PHQ-9 · ' . (int) $data['score'] . ' из 27'; }
	if ( 'breath' === $data['widget'] ) { return ! empty( $data['completed'] ) ? 'Дыхание завершено' : 'Дыхание завершено раньше'; }
	if ( 'quit-smoking' === $data['widget'] && null !== $state['before'] && null !== $state['after'] ) { return 'Тяга: ' . $state['before'] . ' → ' . $state['after']; }
	if ( 'thought-analysis' === $data['widget'] ) { return 'Вера в мысль: ' . ( $state['beliefInitial'] * 10 ) . '% → ' . ( $state['beliefFinal'] * 10 ) . '%'; }
	if ( 'three-scenarios' === $data['widget'] && 3 === $data['schema'] ) {
		$labels = array( 'worst' => 'Худший', 'real' => 'Средний', 'best' => 'Лучший' );
		$keys = array( 'worst' => 'probabilityWorst', 'real' => 'probabilityReal', 'best' => 'probabilityBest' );
		$choice = $state['selectedScenario']; $value = $state[ $keys[ $choice ] ];
		return $labels[ $choice ] . ' сценарий' . ( null === $value ? '' : ' · ' . $value . '%' );
	}
	if ( 'leaves' === $data['widget'] ) { return 'Листьев отпущено: ' . (int) $data['count']; }
	if ( 'needs' === $data['widget'] ) { return 'Потребностей требуют внимания: ' . count( array_filter( $state, function ( $value ) { return $value < 2; } ) ); }
	if ( 'body-map' === $data['widget'] ) { return 'Отмечено зон: ' . count( array_filter( $state ) ); }
	if ( 'thought-sort' === $data['widget'] ) { return 'Мыслей разобрано: ' . count( $state['items'] ); }
	return 'Сохранённое прохождение';
}

function zl_history_stats( $ids, $range ) {
	global $wpdb;
	$stats = array( 'completed' => 0, 'duration' => 0, 'days' => 0 );
	if ( ! $ids ) { return $stats; }
	$in = implode( ',', array_map( 'absint', $ids ) );
	$where = $wpdb->prepare( "p.post_author = %d AND p.post_type = 'ex_session' AND p.post_status = 'private' AND p.post_parent IN ($in)", get_current_user_id() );
	if ( $range ) { $where .= $wpdb->prepare( ' AND p.post_date_gmt >= %s AND p.post_date_gmt < %s', $range[0], $range[1] ); }
	$rows = $wpdb->get_results( "SELECT p.post_date_gmt, (SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_exw_duration' ORDER BY meta_id DESC LIMIT 1) AS duration, (SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_exw_completed' ORDER BY meta_id DESC LIMIT 1) AS completed, w.meta_value AS widget FROM {$wpdb->posts} p INNER JOIN {$wpdb->posts} e ON e.ID = p.post_parent AND e.post_type = 'ex' AND e.post_status = 'publish' INNER JOIN {$wpdb->postmeta} w ON w.post_id = e.ID AND w.meta_key = 'ex_widget' WHERE $where AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} sw WHERE sw.post_id = p.ID AND sw.meta_key = '_exw_widget' AND sw.meta_value = w.meta_value)" );
	$days = array();
	foreach ( $rows as $row ) {
		$stats['duration'] += min( DAY_IN_SECONDS, max( 0, (int) $row->duration ) );
		if ( 'breath' !== $row->widget || '1' === (string) $row->completed ) { ++$stats['completed']; }
		$days[ wp_date( 'Y-m-d', strtotime( $row->post_date_gmt . ' UTC' ) ) ] = true;
	}
	$stats['days'] = count( $days );
	return $stats;
}

add_action( 'wp_ajax_zl_history_list', function () {
	nocache_headers();
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) { wp_send_json_error( array( 'code' => 'auth' ), 403 ); }
	if ( ! check_ajax_referer( 'exw_history', 'nonce', false ) ) { wp_send_json_error( array( 'code' => 'nonce' ), 403 ); }
	$range = zl_history_range( $_POST );
	if ( false === $range ) { wp_send_json_error( array( 'code' => 'dates' ), 400 ); }
	$catalog = zl_history_catalog(); $selected = array(); $by_id = array();
	foreach ( $catalog as $practice ) { $by_id[ $practice['id'] ] = $practice; if ( $practice['selected'] ) { $selected[] = $practice['id']; } }
	$id = isset( $_POST['practice'] ) && is_scalar( $_POST['practice'] ) ? absint( $_POST['practice'] ) : 0;
	if ( $id && ! in_array( $id, $selected, true ) ) { wp_send_json_error( array( 'code' => 'selection' ), 400 ); }
	$ids = $id ? array( $id ) : $selected;
	$page = isset( $_POST['page'] ) && is_scalar( $_POST['page'] ) ? max( 1, min( 100000, absint( $_POST['page'] ) ) ) : 1;
	$items = array(); $more = false;
	if ( $ids ) {
		$args = array( 'post_type' => 'ex_session', 'post_status' => 'private', 'author' => get_current_user_id(), 'post_parent__in' => $ids, 'posts_per_page' => 20, 'paged' => $page, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ) );
		if ( $range ) { $args['date_query'] = array( array( 'column' => 'post_date_gmt', 'after' => $range[0], 'before' => gmdate( 'Y-m-d H:i:s', strtotime( $range[1] . ' UTC' ) - 1 ), 'inclusive' => true ) ); }
		$q = new WP_Query( $args );
		foreach ( $q->posts as $post ) {
			$practice = $by_id[ $post->post_parent ]; $item = exw_history_item( $post, $practice['id'] );
			if ( ! $item ) { continue; }
			$data = $item['data'];
			$items[] = array( 'id' => $post->ID, 'practice' => $practice['id'], 'title' => $practice['title'], 'widget' => $practice['widget'], 'url' => add_query_arg( 'ex_session', $post->ID, $practice['url'] ), 'day' => wp_date( 'Y-m-d', $data['ended'] ), 'dayLabel' => wp_date( 'j F Y', $data['ended'] ), 'time' => wp_date( 'H:i', $data['ended'] ), 'duration' => min( DAY_IN_SECONDS, max( 0, (int) get_post_meta( $post->ID, '_exw_duration', true ) ) ), 'brief' => zl_history_brief( $data ) );
		}
		$more = $page < $q->max_num_pages;
	}
	wp_send_json_success( array( 'items' => $items, 'more' => $more, 'stats' => zl_history_stats( $ids, $range ), 'user' => get_current_user_id() ) );
} );

add_action( 'admin_menu', function () {
	if ( ! get_page_by_path( 'history' ) ) { add_management_page( 'История практик', 'История практик', 'manage_options', 'zl-history-page', 'zl_history_setup' ); }
} );

function zl_history_setup() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	if ( isset( $_POST['zl_history_create'] ) ) {
		check_admin_referer( 'zl_history_create' );
		$page = get_page_by_path( 'history' );
		if ( ! $page ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'history', 'post_title' => 'История практик' ), true );
			if ( is_wp_error( $id ) || ! $id ) { echo '<div class="notice notice-error"><p>Не удалось создать страницу.</p></div>'; }
			elseif ( 'history' !== get_post_field( 'post_name', $id ) ) { wp_delete_post( $id, true ); echo '<div class="notice notice-error"><p>Адрес занят. Проверь страницу history в корзине.</p></div>'; }
			else { echo '<div class="notice notice-success"><p>Страница создана.</p></div>'; }
		}
	}
	?>
	<div class="wrap"><h1>История практик</h1><p>Создать страницу /history/ для общей истории выбранных практик.</p><form method="post"><?php wp_nonce_field( 'zl_history_create' ); ?><button class="button button-primary" name="zl_history_create" value="1">Создать страницу</button></form></div>
	<?php
}
