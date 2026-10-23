<?php
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );
$actions = $posts = $meta = $options = array();
$allowed = true;
$fail_id = 0;
function add_action( $name, $callback, ...$args ) { $GLOBALS['actions'][ $name ] = $callback; }
function add_filter( ...$args ) {}
function get_post_type( $id ) { return $GLOBALS['posts'][ $id ]->post_type ?? false; }
function get_post_status( $id ) { return $GLOBALS['posts'][ $id ]->post_status ?? false; }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function get_post_meta( $id, $key = '', $single = false ) {
	if ( '' === $key ) return $GLOBALS['meta'][ $id ] ?? array();
	$values = $GLOBALS['meta'][ $id ][ $key ] ?? array();
	return $single ? maybe_unserialize( $values[0] ?? '' ) : array_map( 'maybe_unserialize', $values );
}
function maybe_unserialize( $value ) { return is_string( $value ) && preg_match( '/^(a|O|s|i|d|b|N)[:;]/', $value ) ? unserialize( $value ) : $value; }
function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['meta'][ $id ][ $key ] ); }
function wp_slash( $value ) { return is_array( $value ) ? array_map( 'wp_slash', $value ) : ( is_string( $value ) ? addslashes( $value ) : $value ); }
function wp_unslash( $value ) { return is_array( $value ) ? array_map( 'wp_unslash', $value ) : ( is_string( $value ) ? stripslashes( $value ) : $value ); }
function add_post_meta( $id, $key, $value, $unique = false ) {
	if ( $unique && isset( $GLOBALS['meta'][ $id ][ $key ] ) ) return false;
	$value = wp_unslash( $value );
	$GLOBALS['meta'][ $id ][ $key ][] = is_array( $value ) ? serialize( $value ) : (string) $value;
	return true;
}
function update_post_meta( $id, $key, $value ) { unset( $GLOBALS['meta'][ $id ][ $key ] ); return add_post_meta( $id, $key, $value ); }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['meta'][ $id ][ $key ] ); }
function current_user_can( ...$args ) { return $GLOBALS['allowed'] && !( ( $args[0] ?? '' ) === 'delete_post' && ! $GLOBALS['delete_allowed'] ); }
function get_option( $key ) { return $GLOBALS['options'][ $key ] ?? false; }
function add_option( $key, $value, ...$args ) { if ( isset( $GLOBALS['options'][ $key ] ) ) return false; $GLOBALS['options'][ $key ] = $value; return true; }
function update_option( $key, $value, ...$args ) { $GLOBALS['options'][ $key ] = $value; return true; }
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); }
function get_permalink( $id ) { return 'https://zenlib.example/ex/' . $GLOBALS['posts'][ $id ]->post_name . '/'; }
function get_object_taxonomies( $type ) { return array( 'category' ); }
function wp_get_object_terms( ...$args ) { return array( (object) array( 'term_id' => 11, 'taxonomy' => 'category' ) ); }
function wp_generate_uuid4() { static $n = 0; return '00000000-0000-4000-8000-' . str_pad( (string) ++$n, 12, '0', STR_PAD_LEFT ); }
function get_field( $key, $id ) { return array( 'vdoh' => 4, 'zaderzhka' => 0, 'vydoh' => 6, 'zaderzhka_2' => 0, 'povtori' => 42 ); }
function wp_update_post( $data, $error = false ) {
	$data = wp_unslash( $data );
	if ( $GLOBALS['fail_id'] === $data['ID'] ) { $GLOBALS['fail_id'] = 0; return 0; }
	foreach ( $data as $key => $value ) { if ( 'ID' !== $key ) $GLOBALS['posts'][ $data['ID'] ]->$key = $value; }
	return $data['ID'];
}
class WP_Error { public $message; function __construct( $code, $message ) { $this->message = $message; } function get_error_message() { return $this->message; } }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function check_admin_referer( $key ) { if ( ! $GLOBALS['nonce'] ) throw new RuntimeException( 'nonce' ); }
function admin_url( $path ) { return '/wp-admin/' . $path; }
function wp_safe_redirect( $url ) { throw new RuntimeException( 'redirect:' . $url ); }
function wp_die( $message, ...$args ) { throw new RuntimeException( $message ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_unique_id( $prefix ) { static $n = 0; return $prefix . ++$n; }
function get_the_ID() { return 56; }
function wp_date( $format, $time = null ) { return gmdate( $format, $time ?? time() ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$delete_allowed = $nonce = true;
$user = 42;
function absint( $value ) { return abs( (int) $value ); }
function is_user_logged_in() { return 0 !== $GLOBALS['user']; }
function get_current_user_id() { return $GLOBALS['user']; }
function check_ajax_referer( ...$args ) { return $GLOBALS['nonce']; }
function nocache_headers() {}
function wp_create_nonce( $key ) { return 'nonce'; }
function get_user_meta( ...$args ) { return ''; }
function get_date_from_gmt( $value ) { return $value; }
function get_posts( $args ) {
	$result = array();
	foreach ( $GLOBALS['posts'] as $id => $post ) {
		if ( $post->post_type !== $args['post_type'] || ! in_array( $post->post_status, (array) $args['post_status'], true ) || ( isset( $args['author'] ) && (int) $post->post_author !== $args['author'] ) || ( isset( $args['post_parent'] ) && (int) $post->post_parent !== $args['post_parent'] ) || ( isset( $args['meta_key'] ) && get_post_meta( $id, $args['meta_key'], true ) !== $args['meta_value'] ) ) continue;
		$result[] = 'ids' === ( $args['fields'] ?? '' ) ? $id : $post;
	}
	return $result;
}
class WP_Query {
	public $posts, $found_posts, $max_num_pages;
	function __construct( $args ) { $this->posts = get_posts( $args ); $this->found_posts = count( $this->posts ); $this->max_num_pages = 1; }
}
function wp_insert_post( $args, $error = false ) {
	$id = 3000 + count( $GLOBALS['posts'] );
	$values = wp_unslash( $args );
	$GLOBALS['posts'][ $id ] = (object) array_merge( array( 'ID' => $id ), $values );
	foreach ( $args['meta_input'] ?? array() as $key => $value ) update_post_meta( $id, $key, $value );
	return $id;
}
class Reply extends RuntimeException {
	public $success, $data;
	function __construct( $success, $data ) { parent::__construct( 'reply' ); $this->success = $success; $this->data = $data; }
}
function wp_send_json_success( $data ) { throw new Reply( true, $data ); }
function wp_send_json_error( $data, ...$args ) { throw new Reply( false, $data ); }
function ajax( $name, $values ) {
	$_POST = wp_slash( $values );
	try { $GLOBALS['actions'][ 'wp_ajax_' . $name ](); } catch ( Reply $reply ) { return $reply; }
	throw new RuntimeException( 'Missing reply' );
}
require dirname( __DIR__ ) . '/inc/ex-widgets/action-start/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/action-start/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv ?? array(), true ) ) {
	require dirname( __DIR__ ) . '/inc/zl-ex-page.php';
	require dirname( __DIR__ ) . '/inc/zl-ex-illustrations.php';
	echo '<div class="exw exw--action-start" data-exw="action-start"><div class="zl-ex-card">';
	require dirname( __DIR__ ) . '/inc/ex-widgets/action-start/exw-action-start.php';
	echo '</div>';
	zl_ex_history_panel( 'action-start' );
	echo '</div>';
	return;
}
$record = array( 'schema' => 1, 'widget' => 'action-start', 'started' => time() - 100, 'ended' => time(), 'duration' => 90, 'mode' => 'start', 'task' => '<img src=x onerror=alert(1)>', 'reasons' => array( 'work', 'health' ), 'ownReason' => 'My reason', 'method' => 'tiny', 'step' => 'Open file', 'minutes' => 2, 'work' => 80, 'outcome' => 'begun', 'note' => '' );
check( exw_history_validate( $record, 'action-start' ) === $record, 'Valid record' );
foreach ( array( array( 'schema', '1' ), array( 'started', 0 ), array( 'duration', 101 ), array( 'work', 91 ), array( 'method', 'unknown' ), array( 'minutes', 1 ), array( 'task', ' ' ), array( 'reasons', array( 'work', 'work' ) ), array( 'reasons', array( 'unknown' ) ), array( 'note', str_repeat( '😀', 1001 ) ) ) as $bad ) {
	$raw = $record; $raw[ $bad[0] ] = $bad[1]; check( false === exw_action_start_validate( $raw ), 'Reject ' . $bad[0] );
}
$raw = $record; $raw['author'] = 99; check( false === exw_action_start_validate( $raw ), 'Reject author' );
foreach ( array( 'tiny', 'ten', 'count', 'focus' ) as $method ) {
	$raw = $record; $raw['method'] = $method;
	$raw['step'] = 'tiny' === $method ? 'Open file' : '';
	$raw['minutes'] = array( 'tiny' => 0, 'ten' => 10, 'count' => 0, 'focus' => 25 )[ $method ];
	if ( 'focus' === $method ) { $raw['mode'] = 'focus'; $raw['reasons'] = array(); $raw['ownReason'] = ''; }
	check( false !== exw_action_start_validate( $raw ), 'Accept method ' . $method );
}
foreach ( array( 56, 494, 495, 501, 503, 1647, 1109, 1972, 394, 399, 496, 497, 2014 ) as $id ) {
	$posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => in_array( $id, array( 497, 2014 ), true ) ? 'trash' : 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text"</p>', 'post_excerpt' => 'Original', 'post_name' => 'original-' . $id );
	update_post_meta( $id, 'ex_widget', 56 === $id ? 'tiny-step' : ( 1972 === $id ? 'focus-plant' : '' ) );
	update_post_meta( $id, 'favorite', array( '42', '43' ) );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_action_start_update_run() ), 'Admin required' ); $allowed = true;
$nonce = false;
try { $actions['admin_post_exw_action_start_update'](); } catch ( RuntimeException $e ) { check( 'nonce' === $e->getMessage(), 'Admin nonce required' ); } $nonce = true;
add_option( 'exw_action_start_update_lock', time() ); check( is_wp_error( exw_action_start_update_run() ), 'Lock' ); delete_option( 'exw_action_start_update_lock' );
$fail_id = 1109; $reply = exw_action_start_update_run();
check( is_wp_error( $reply ) && str_contains( $reply->get_error_message(), 'восстановлены' ), 'Rollback after partial change' );
check( $posts == $before && ! get_option( 'exw_action_start_updated' ), 'Restore posts' );
foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $value ) check( $meta[ $id ][ $key ] === $value, 'Restore metadata' );
check( true === exw_action_start_update_run(), 'Successful update' );
check( get_permalink( 56 ) === 'https://zenlib.example/ex/original-56/' && 'publish' === get_post_status( 56 ), 'ID and URL' );
check( 'action-start' === get_post_meta( 56, 'ex_widget', true ), 'Widget' );
foreach ( array( 494, 495, 501, 503, 1647, 1109, 1972 ) as $id ) {
	check( 'draft' === get_post_status( $id ) && $posts[$id]->post_content === $before[$id]->post_content, 'Sources retained' );
	check( get_post_meta( $id, '_exw_action_start_backup', true )['post']['post_content'] === $before[$id]->post_content, 'Original backup' );
}
foreach ( array( 394, 399, 496, 497, 2014 ) as $id ) check( $posts[$id] == $before[$id] && $meta[$id] === $before_meta[$id], 'Unrelated untouched' );
$after = serialize( array( $posts, $meta ) ); check( true === exw_action_start_update_run() && $after === serialize( array( $posts, $meta ) ), 'Idempotent update' );
$sid = wp_generate_uuid4(); $values = array( 'practice' => 56, 'sid' => $sid, 'data' => wp_json_encode( $record ), 'nonce' => 'nonce' );
$user = 0; check( ! ajax( 'exw_history_save', $values )->success, 'Guest blocked' ); $user = 42;
$nonce = false; check( ! ajax( 'exw_history_save', $values )->success, 'Nonce required' ); $nonce = true;
$saved = ajax( 'exw_history_save', $values ); check( $saved->success, 'Save' ); $id = $saved->data['id'];
check( 'private' === get_post_status( $id ) && 42 === $posts[$id]->post_author && 56 === $posts[$id]->post_parent, 'Private author' );
check( ajax( 'exw_history_save', $values )->data['id'] === $id, 'UUID deduplication' );
$user = 43; check( ! ajax( 'exw_history_delete', array( 'practice' => 56, 'id' => $id ) )->success, 'Foreign delete blocked' ); $user = 42;
check( ajax( 'exw_history_delete', array( 'practice' => 56, 'id' => $id ) )->success, 'Author delete' );
check( ajax( 'exw_history_save', $values )->data['deleted'], 'Old queue cannot restore deleted record' );
echo "PASS action-start schema, manual merge, rollback, private history, UUID, delete\n";
