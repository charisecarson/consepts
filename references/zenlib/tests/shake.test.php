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
function get_the_ID() { return 2004; }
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
require dirname( __DIR__ ) . '/inc/ex-widgets/breath/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/shake/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/shake/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv ?? array(), true ) ) {
	require dirname( __DIR__ ) . '/inc/zl-ex-page.php';
	echo '<div class="exw exw--shake" data-exw="shake"><div class="zl-ex-card">';
	require dirname( __DIR__ ) . '/inc/ex-widgets/shake/exw-shake.php';
	echo '</div>';
	zl_ex_history_panel( 'shake' );
	echo '</div>';
	return;
}
check( count( exw_shake_steps() ) === 11 && array_sum( array_column( exw_shake_steps(), 's' ) ) === 144, 'Eleven reference steps and exact duration' );
$record = array( 'schema' => 1, 'widget' => 'shake', 'started' => time() - 144, 'ended' => time(), 'duration' => 144, 'step' => 10, 'completed' => true, 'note' => '' );
check( exw_history_validate( $record, 'shake' ) === $record, 'Complete record accepted' );
$early = $record; $early['step'] = 1; $early['duration'] = 10; $early['completed'] = false; $early['note'] = '<img src=x onerror=alert(1)>';
check( exw_shake_validate( $early ) === $early, 'Early finish and literal text accepted' );
foreach ( array( array( 'schema', '1' ), array( 'widget', 'energy-release' ), array( 'started', 0 ), array( 'ended', time() + 1000 ), array( 'duration', 145 ), array( 'duration', -1 ), array( 'duration', 1.2 ), array( 'step', 11 ), array( 'step', -1 ), array( 'step', 0 ), array( 'completed', 1 ), array( 'note', str_repeat( 'я', 501 ) ) ) as $bad ) {
	$raw = $record; $raw[ $bad[0] ] = $bad[1]; check( false === exw_shake_validate( $raw ), 'Reject malformed ' . $bad[0] );
}
$bad = $record; $bad['author'] = 43; check( false === exw_shake_validate( $bad ), 'Injected owner rejected' );
$bad = $record; unset( $bad['note'] ); check( false === exw_shake_validate( $bad ), 'Missing fields rejected' );
$slugs = array( 2004 => 'razryad-dlya-tela', 25 => 'fizicheskaya-aktivnost-pri-gipomanii', 455 => 'fizicheskaya-aktivnost-pri-depressii', 566 => '10-minut-lyuboj-fizry', 1121 => 'pleasant-plan', 56 => 'action-start' );
foreach ( $slugs as $id => $slug ) {
	$posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text" \\ path</p>', 'post_excerpt' => 'Original', 'post_name' => $slug );
	update_post_meta( $id, 'ex_widget', 2004 === $id ? 'energy-release' : '' );
	update_post_meta( $id, 'ex_about', 'Original description' );
	update_post_meta( $id, 'favorite', array( 42, 43 ) );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$posts[455]->post_type = 'post'; check( is_wp_error( exw_shake_update_run() ) && ! get_option( 'exw_shake_update_lock' ), 'Changed type rejected' ); $posts[455]->post_type = 'ex';
$posts[455]->post_name = 'other'; check( is_wp_error( exw_shake_update_run() ), 'Changed slug rejected' ); $posts[455]->post_name = $slugs[455];
$allowed = false; check( is_wp_error( exw_shake_update_run() ), 'Admin required' ); $allowed = true;
$delete_allowed = false; check( is_wp_error( exw_shake_update_run() ), 'Delete permission required' ); $delete_allowed = true;
$nonce = false;
try { $actions['admin_post_exw_shake_update'](); } catch ( RuntimeException $error ) { check( 'nonce' === $error->getMessage(), 'Admin nonce required' ); }
$nonce = true;
add_option( 'exw_shake_update_lock', time() ); check( is_wp_error( exw_shake_update_run() ), 'Concurrent update rejected' ); delete_option( 'exw_shake_update_lock' );
foreach ( array( 2004, 25, 455, 566 ) as $fail ) {
	$fail_id = $fail; $reply = exw_shake_update_run();
	check( is_wp_error( $reply ) && str_contains( $reply->get_error_message(), 'восстановлены' ), 'Partial failure rolls back ' . $fail );
	check( $posts == $before && ! get_option( 'exw_shake_updated' ) && ! get_option( 'exw_shake_update_lock' ), 'Posts and locks restored' );
	foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $value ) check( $meta[$id][$key] === $value, 'Original metadata preserved' );
	foreach ( array( 25, 455, 566 ) as $source ) check( ! metadata_exists( 'post', $source, '_wp_trash_meta_status' ), 'No trash metadata after rollback' );
}
check( true === exw_shake_update_run(), 'Manual update succeeds' );
check( get_post_meta( 2004, 'ex_widget', true ) === 'shake' && get_post(2004)->post_title === 'Встряхнуться', 'Primary converted to shake' );
check( get_permalink(2004) === 'https://zenlib.example/ex/razryad-dlya-tela/' && get_post_status(2004) === 'publish', 'Primary ID/URL retained' );
foreach ( array( 25, 455, 566 ) as $id ) check( get_post_status($id) === 'trash' && get_post_meta($id, '_wp_trash_meta_status', true) === 'publish' && get_post($id)->post_content === $before[$id]->post_content, 'Source removed without text transfer' );
foreach ( $slugs as $id => $slug ) {
	if ( in_array($id, array(1121,56), true) ) check( $posts[$id] == $before[$id] && $meta[$id] === $before_meta[$id], 'Neighbour unchanged' );
	else { $backup = get_post_meta($id, '_exw_shake_backup', true); check( $backup['post']['post_content'] === $before[$id]->post_content && $backup['meta'] === $before_meta[$id] && !empty($backup['terms']) && $backup['url'] === 'https://zenlib.example/ex/' . $slug . '/', 'Original text/fields/terms/URL backed up' ); }
	check( get_post_meta($id, 'favorite', true) === array(42,43), 'Favorite unchanged' );
}
$after = serialize(array($posts,$meta)); check( true === exw_shake_update_run() && $after === serialize(array($posts,$meta)), 'Repeat is a no-op' );
$sid = wp_generate_uuid4(); $values = array( 'practice' => 2004, 'sid' => $sid, 'data' => wp_json_encode($record), 'nonce' => 'nonce' );
$user = 0; check( !ajax('exw_history_save', $values)->success, 'Guest cannot save' ); $user = 42;
$nonce = false; check( !ajax('exw_history_save', $values)->success, 'Save nonce required' ); $nonce = true;
$saved = ajax('exw_history_save', $values); check($saved->success, 'Private save'); $id = $saved->data['id'];
check(get_post_status($id) === 'private' && $posts[$id]->post_author === 42 && $posts[$id]->post_parent === 2004, 'Owner/private/parent');
check(ajax('exw_history_save', $values)->data['id'] === $id, 'UUID retry without duplicate');
check(count(ajax('exw_history_list', array('practice'=>2004))->data['items']) === 1, 'Full history');
$user = 43; check(count(ajax('exw_history_list', array('practice'=>2004))->data['items']) === 0, 'Other account has no history');
check(!ajax('exw_history_delete', array('practice'=>2004,'id'=>$id))->success, 'Other account cannot delete'); $user = 42;
update_post_meta($id,'_exw_widget','leaves'); check(count(ajax('exw_history_list',array('practice'=>2004))->data['items'])===0,'Wrong-widget history hidden'); update_post_meta($id,'_exw_widget','shake');
check(ajax('exw_history_delete',array('practice'=>2004,'id'=>$id))->success && get_post_status($id)==='trash','Shared deletion');
check(ajax('exw_history_save',$values)->data['deleted'] && get_post_status($id)==='trash','Old queue cannot resurrect deleted record');
echo "PASS shake PHP: sequence/schema/privacy/nonce/UUID/deletion, manual update/backups/rollback/retry and neighbours\n";
