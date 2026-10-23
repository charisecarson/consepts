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
require dirname( __DIR__ ) . '/inc/ex-widgets/depression/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/support/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/support/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv ?? array(), true ) ) {
	$widget = in_array( '--guilt', $argv, true ) ? 'guilt-compass' : 'self-compassion';
	require dirname( __DIR__ ) . '/inc/zl-ex-page.php';
	echo '<div class="exw exw--' . $widget . '" data-exw="' . $widget . '"><div class="zl-ex-card">';
	require dirname( __DIR__ ) . '/inc/ex-widgets/' . $widget . '/exw-' . $widget . '.php';
	echo '</div>';
	zl_ex_history_panel( $widget );
	echo '</div><script>window.EXW_SUPPORT=' . wp_json_encode( exw_support_data() ) . ';</script>';
	return;
}
check( array( 'kind', 'water' ) === exw_support_keys( array( 'kind', 'water' ) ), 'Depression support actions remain available' );
check( false === exw_support_keys( array( 'kind', 'kind' ) ), 'Depression support actions reject duplicates' );
$depression = array( 'schema' => 1, 'widget' => 'depression', 'instrument' => 'phq9-ru-2023', 'started' => time() - 100, 'ended' => time(), 'answers' => array_fill( 0, 9, 0 ), 'impact' => 0, 'sleep' => null, 'movement' => null, 'selected' => array( 'kind', 'water' ) );
check( 0 === exw_depression_validate( $depression )['score'], 'Depression validation works alongside support practices' );
$voice = array( 'schema' => 1, 'widget' => 'self-compassion', 'started' => time() - 100, 'ended' => time(), 'duration' => 20, 'state' => array( 'critic' => '<img src=x onerror=alert(1)> Я не успеваю', 'before' => 0, 'friend' => 'Устать — не слабость.', 'after' => null, 'savePhrase' => true ) );
check( exw_history_validate( $voice, 'self-compassion' ) === $voice, 'Zero initial score and absent final score accepted' );
foreach ( array( 'before' => null, 'after' => 11, 'savePhrase' => 1, 'critic' => '', 'friend' => str_repeat( '😀', 2001 ) ) as $key => $bad ) {
	$raw = $voice; $raw['state'][ $key ] = $bad; check( false === exw_support_validate( $raw, 'self-compassion' ), 'Bad voice field rejected: ' . $key );
}
$raw = $voice; $raw['author'] = 1; check( false === exw_support_validate( $raw, 'self-compassion' ), 'No author injection' );
$raw = $voice; $raw['duration'] = 101; check( false === exw_support_validate( $raw, 'self-compassion' ), 'Time limits' );
$raw = $voice; $raw['state']['critic'] = str_repeat( '😀', 2000 ); $raw['state']['friend'] = str_repeat( '😀', 2000 ); check( strlen( wp_json_encode( $raw ) ) < 65536 && exw_support_validate( $raw, 'self-compassion' ), 'Unicode maximum fits transport' );
$routes = array( 'shame' => array( 1 ), 'other' => array( 0, 1 ), 'fix' => array( 0, 0, 0, 0 ), 'past' => array( 0, 0, 1, 2 ) );
foreach ( $routes as $result => $answers ) {
	$guilt = $voice; $guilt['widget'] = 'guilt-compass'; $guilt['state'] = array( 'situation' => '', 'answers' => $answers, 'result' => $result, 'step' => '' );
	check( exw_support_validate( $guilt, 'guilt-compass' ) === $guilt, 'Valid route ' . $result );
	$guilt['state']['result'] = 'other' === $result ? 'shame' : 'other'; check( ! exw_support_validate( $guilt, 'guilt-compass' ), 'Forged result rejected' );
}
foreach ( array( array(), array( 1, 0 ), array( 0 ), array( 0, 3 ), array( 0, 0, 2, 0 ), array( '1' ), array( 1 => 1 ) ) as $route ) check( false === exw_support_route( $route ), 'Incomplete or impossible route rejected' );
foreach ( array( 2009 => array( 'kompas-viny', 'guilt-compass' ), 2011 => array( 'golos-podderzhki', 'self-compassion' ), 2019 => array( 'tri-momenta', 'three-moments' ), 585 => array( 'art-dnevnik-nastroeniya', '' ) ) as $id => $values ) {
	$posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text" \\ path</p>', 'post_excerpt' => 'Original', 'post_name' => $values[0] );
	update_post_meta( $id, 'ex_widget', $values[1] ); update_post_meta( $id, 'ex_about', 'Old description' );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_support_update_run() ), 'Admin permission' ); $allowed = true;
$delete_allowed = false; check( is_wp_error( exw_support_update_run() ), 'Delete permission' ); $delete_allowed = true;
$nonce = false; try { $actions['admin_post_exw_support_update'](); } catch ( RuntimeException $error ) { check( 'nonce' === $error->getMessage(), 'Admin nonce' ); } $nonce = true;
$posts[2011]->post_name = 'unexpected'; check( is_wp_error( exw_support_update_run() ), 'Expected slug required' ); $posts[2011]->post_name = 'golos-podderzhki';
add_option( 'exw_support_update_lock', time() ); check( is_wp_error( exw_support_update_run() ), 'Concurrent run blocked' ); delete_option( 'exw_support_update_lock' );
foreach ( array( 2009, 2011, 2019 ) as $failing ) {
	$fail_id = $failing; $reply = exw_support_update_run();
	check( is_wp_error( $reply ) && $posts == $before && ! get_option( 'exw_support_updated' ) && ! get_option( 'exw_support_update_lock' ), 'Atomic rollback after ' . $failing );
	foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $value ) check( $meta[ $id ][ $key ] === $value, 'Rollback restores fields' );
	check( ! metadata_exists( 'post', 2019, '_wp_trash_meta_status' ), 'Rollback restores trash metadata' );
}
check( true === exw_support_update_run(), 'Successful update' );
check( 'trash' === get_post_status( 2019 ) && $posts[2019]->post_content === $before[2019]->post_content, 'Retire only three moments, no text transfer' );
foreach ( array( 2009, 2011 ) as $id ) check( $posts[ $id ]->post_name === $before[ $id ]->post_name && 'publish' === get_post_status( $id ) && 'Original' === $posts[ $id ]->post_title, 'Primary identity retained' );
check( $posts[585] == $before[585] && $meta[585] === $before_meta[585], 'Unrelated art task unaffected' );
$after = serialize( array( $posts, $meta ) ); check( true === exw_support_update_run() && $after === serialize( array( $posts, $meta ) ), 'Repeat no-op' );
$values = array( 'practice' => 2011, 'sid' => wp_generate_uuid4(), 'data' => wp_json_encode( $voice ), 'nonce' => 'nonce' );
$user = 0; check( ! ajax( 'exw_history_save', $values )->success, 'Guest cannot save' ); $user = 42;
$nonce = false; check( ! ajax( 'exw_history_save', $values )->success, 'Save nonce' ); $nonce = true;
$saved = ajax( 'exw_history_save', $values ); check( $saved->success, 'Save voice' ); $id = $saved->data['id'];
check( 'private' === get_post_status( $id ) && 42 === $posts[ $id ]->post_author && 2011 === $posts[ $id ]->post_parent, 'Private author and parent' );
check( ajax( 'exw_history_save', $values )->data['id'] === $id, 'UUID idempotency' );
check( count( ajax( 'exw_support_phrases', array( 'practice' => 2011 ) )->data['phrases'] ) === 1, 'Retained phrase exposed only through author AJAX' );
check( ajax( 'exw_history_list', array( 'practice' => 2011 ) )->data['items'][0]['data'] === $voice, 'Complete history' );
$user = 43; check( ! ajax( 'exw_support_phrase_remove', array( 'practice' => 2011, 'id' => $id ) )->success && ! ajax( 'exw_history_delete', array( 'practice' => 2011, 'id' => $id ) )->success, 'Other author cannot remove' );
check( ! ajax( 'exw_support_phrases', array( 'practice' => 2011 ) )->data['phrases'], 'Other author sees no phrases' ); $user = 42;
check( ajax( 'exw_support_phrase_remove', array( 'practice' => 2011, 'id' => $id ) )->success && 'private' === get_post_status( $id ), 'Unpin preserves history' );
check( ! ajax( 'exw_support_phrases', array( 'practice' => 2011 ) )->data['phrases'], 'Phrase unpinned' );
check( json_decode( $posts[ $id ]->post_content, true ) === $voice, 'Original immutable' );
check( ajax( 'exw_history_delete', array( 'practice' => 2011, 'id' => $id ) )->success && 'trash' === get_post_status( $id ), 'History delete' );
check( ajax( 'exw_history_save', $values )->data['deleted'], 'Old queue cannot resurrect deleted entry' );
$guilt = $voice; $guilt['widget'] = 'guilt-compass'; $guilt['state'] = array( 'situation' => 'Ссора', 'answers' => array( 0, 0, 0, 0 ), 'result' => 'fix', 'step' => 'Извиниться' );
$saved = ajax( 'exw_history_save', array( 'practice' => 2009, 'sid' => wp_generate_uuid4(), 'data' => wp_json_encode( $guilt ) ) ); check( $saved->success, 'Compass saves complete route' );
check( ! ajax( 'exw_support_phrases', array( 'practice' => 2009 ) )->success, 'Phrase endpoint restricted to voice' );
echo "support PHP: OK\n";
