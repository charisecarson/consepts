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
function get_the_ID() { return 1962; }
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
function get_theme_file_path( $path ) { return dirname( __DIR__ ) . '/' . $path; }
require dirname( __DIR__ ) . '/inc/ex-widgets/quit-smoking/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
$valid = array( 'schema' => 1, 'widget' => 'quit-smoking', 'started' => time() - 60, 'ended' => time(), 'duration' => 20, 'state' => array( 'before' => 0, 'after' => null, 'activities' => array( 'breathe', 'hands', 'bubbles', 'squeeze' ), 'note' => str_repeat( '😀', 500 ) ) );
check( $valid === exw_history_validate( $valid, 'quit-smoking' ), 'Zero score, null and Unicode maximum' );
foreach ( array( 'before' => false, 'after' => 11, 'activities' => array(), 'note' => str_repeat( 'я', 501 ) ) as $key => $value ) {
	$raw = $valid; $raw['state'][ $key ] = $value; check( false === exw_quit_smoking_validate( $raw ), $key );
}
foreach ( array( array( 'breathe', 'breathe' ), array( 'bad' ), array( 1 => 'hands' ), array( array() ) ) as $value ) {
	$raw = $valid; $raw['state']['activities'] = $value; check( false === exw_quit_smoking_validate( $raw ), 'Invalid activities' );
}
$raw = $valid; $raw['author'] = 7; check( false === exw_quit_smoking_validate( $raw ), 'Author injection' );
$raw = $valid; unset( $raw['state']['after'] ); check( false === exw_quit_smoking_validate( $raw ), 'Missing field' );
foreach ( array( 'widget' => 'glitter-jar', 'schema' => 2, 'duration' => 61, 'started' => '123', 'ended' => time() + 301 ) as $key => $value ) {
	$raw = $valid; $raw[ $key ] = $value; check( false === exw_quit_smoking_validate( $raw ), $key );
}
$posts[2021] = (object) array( 'ID' => 2021, 'post_type' => 'ex', 'post_status' => 'publish', 'post_name' => 'smoking', 'post_title' => 'Smoking' );
update_post_meta( 2021, 'ex_widget', 'quit-smoking' );
$posts[2025] = (object) array( 'ID' => 2025, 'post_type' => 'ex', 'post_status' => 'publish' );
update_post_meta( 2025, 'ex_widget', 'quit-smoking' );
$values = array( 'practice' => 2021, 'sid' => wp_generate_uuid4(), 'data' => wp_json_encode( $valid ) );
$user = 0; check( ! ajax( 'exw_history_save', $values )->success, 'Guest' ); $user = 42;
$nonce = false; check( ! ajax( 'exw_history_save', $values )->success, 'Nonce' ); $nonce = true;
$allowed = false; check( ! ajax( 'exw_history_save', $values )->success, 'Rights' ); $allowed = true;
$saved = ajax( 'exw_history_save', $values ); check( $saved->success, 'Unicode payload transport' ); $id = $saved->data['id'];
check( 'private' === get_post_status( $id ) && 42 === $posts[$id]->post_author && 2021 === $posts[$id]->post_parent, 'Private owner/parent' );
check( ajax( 'exw_history_save', $values )->data['id'] === $id, 'UUID repeat' );
check( ajax( 'exw_history_list', array( 'practice' => 2021 ) )->data['items'][0]['data'] === $valid, 'Full record' );
$user = 43; check( ! ajax( 'exw_history_list', array( 'practice' => 2021 ) )->data['items'], 'Other owner cannot read' );
check( ! ajax( 'exw_history_delete', array( 'practice' => 2021, 'id' => $id ) )->success, 'Other owner cannot delete' ); $user = 42;
check( ! ajax( 'exw_history_delete', array( 'practice' => 2025, 'id' => $id ) )->success, 'Wrong parent' );
check( ajax( 'exw_history_delete', array( 'practice' => 2021, 'id' => $id ) )->success && 'trash' === get_post_status( $id ), 'Delete' );
check( ajax( 'exw_history_save', $values )->data['deleted'], 'Queue cannot restore deleted history' );
echo "quit-smoking PHP: schema, Unicode, transport, authorization, private history, UUID, deletion passed\n";
