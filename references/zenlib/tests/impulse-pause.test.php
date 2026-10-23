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
function current_user_can( ...$args ) { return $GLOBALS['allowed']; }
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
function get_the_ID() { return 693; }
function wp_date( $format, $time = null ) { return gmdate( $format, $time ?? time() ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_textarea_field( $value ) { return strip_tags( $value ); }
function is_user_logged_in() { return (bool) $GLOBALS['user']; }
function get_current_user_id() { return $GLOBALS['user']; }
function check_ajax_referer( ...$args ) { return $GLOBALS['nonce']; }
class JsonResponse extends RuntimeException { public $data; public $status; function __construct( $data, $status ) { $this->data = $data; $this->status = $status; } }
function wp_send_json_error( $data, $status = 400 ) { throw new JsonResponse( $data, $status ); }
function wp_send_json_success( $data ) { throw new JsonResponse( $data, 200 ); }
function get_posts( $args ) {
 $ids = array();
 foreach ( $GLOBALS['posts'] as $id => $post ) {
  if ( $post->post_type === $args['post_type'] && $post->post_status === $args['post_status'] && (int) $post->post_author === $args['author'] && get_post_meta( $id, $args['meta_key'], true ) === $args['meta_value'] ) $ids[] = $id;
 }
 return array_slice( $ids, 0, $args['posts_per_page'] );
}
class WP_Query {
 public $posts = array(); public $found_posts = 0; public $max_num_pages = 0;
 function __construct( $args ) {
  foreach ( $GLOBALS['posts'] as $post ) {
   if ( $post->post_type === $args['post_type'] && $post->post_status === $args['post_status'] && (int) $post->post_author === $args['author'] && (int) $post->post_parent === $args['post_parent'] ) $this->posts[] = $post;
  }
  $this->found_posts = count( $this->posts ); $this->max_num_pages = (int) ceil( $this->found_posts / $args['posts_per_page'] );
  $this->posts = array_slice( $this->posts, ( $args['paged'] - 1 ) * $args['posts_per_page'], $args['posts_per_page'] );
 }
}
function wp_insert_post( $args, $error = false ) {
 $id = 3000 + count( $GLOBALS['posts'] );
 $GLOBALS['posts'][ $id ] = (object) array_merge( wp_unslash( $args ), array( 'ID' => $id ) );
 foreach ( $args['meta_input'] as $key => $value ) update_post_meta( $id, $key, $value );
 return $id;
}
function get_date_from_gmt( $date ) { return $date; }
function api( $action, $values ) {
 $_POST = $values;
 try { $GLOBALS['actions'][ $action ](); } catch ( JsonResponse $response ) { return $response; }
 throw new RuntimeException( 'Missing response' );
}
function sanitize_text_field( $value ) { return strip_tags( $value ); }
require dirname( __DIR__ ) . '/inc/ex-widgets/impulse-pause/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/impulse-pause/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv, true ) ) {
 echo '<div class="exw exw--impulse-pause" data-exw="impulse-pause"><div class="zl-ex-card">';
 include dirname( __DIR__ ) . '/inc/ex-widgets/impulse-pause/exw-impulse-pause.php';
 echo '</div><details data-history><summary>История прохождений</summary><label data-history-selection hidden><input type="checkbox" data-history-selected>Показывать в сводке</label><p data-history-status></p><ul data-history-list></ul><button data-history-more hidden>Ещё</button><button data-history-refresh>Обновить</button></details></div>';
 exit;
}
$user = 42; $nonce = true;
$raw = array( 'schema' => 1, 'widget' => 'impulse-pause', 'mode' => 'sequence', 'started' => time() - 400, 'ended' => time(), 'duration' => 300, 'minutes' => 5, 'reason' => 'timer', 'answers' => array( 'emotion' => 'Тревогу', 'body' => '', 'impulse' => 'Ответить резко' ), 'marks' => array( array( 'at' => 0, 'value' => 8 ), array( 'at' => 120, 'value' => 7 ), array( 'at' => 300, 'value' => 4 ) ), 'decision' => 'Подожду "ещё" \ немного', 'author' => 43 );
$data = exw_history_validate( $raw, 'impulse-pause' );
check( $data && ! isset( $data['author'] ) && '' === $data['answers']['body'], 'Canonical payload and optional answers' );
foreach ( array( array( 'schema', '1' ), array( 'widget', 'needs' ), array( 'mode', 'other' ), array( 'minutes', 2 ), array( 'minutes', '5' ), array( 'duration', 301 ), array( 'duration', -1 ), array( 'duration', '300' ), array( 'ended', time() + 1000 ), array( 'started', time() + 20 ), array( 'reason', 'other' ), array( 'marks', array() ), array( 'decision', str_repeat( 'я', 501 ) ) ) as $bad ) { $value = $raw; $value[$bad[0]] = $bad[1]; check( false === exw_impulse_pause_validate( $value ), 'Reject bad ' . $bad[0] ); }
$value = $raw; $value['duration'] = 250; check( false === exw_impulse_pause_validate( $value ), 'Timer must reach selected duration' );
foreach ( array( array( 'at', -1 ), array( 'at', 301 ), array( 'value', 11 ), array( 'value', -1 ), array( 'value', '4' ) ) as $bad ) { $value = $raw; $value['marks'][1][$bad[0]] = $bad[1]; check( false === exw_impulse_pause_validate( $value ), 'Reject invalid mark' ); }
$value = $raw; $value['marks'][0]['at'] = 1; check( false === exw_impulse_pause_validate( $value ), 'First rating at zero' );
$value = $raw; $value['marks'][2]['at'] = 299; check( false === exw_impulse_pause_validate( $value ), 'Final rating at active duration' );
$value = $raw; $value['marks'][1]['at'] = 290; $value['marks'][2]['at'] = 120; check( false === exw_impulse_pause_validate( $value ), 'Marks ordered' );
$value = $raw; $value['answers']['emotion'] = str_repeat( 'я', 161 ); check( false === exw_impulse_pause_validate( $value ), 'Answer bounded' );
$value = $raw; $value['answers']['emotion'] = '<b>Тревогу</b>'; check( exw_impulse_pause_validate( $value )['answers']['emotion'] === 'Тревогу', 'Strip answer HTML' );
$value = $raw; $value['duration'] = 0; $value['reason'] = 'early'; $value['marks'] = array( array( 'at' => 0, 'value' => 0 ), array( 'at' => 0, 'value' => 10 ) ); check( false !== exw_impulse_pause_validate( $value ), 'Early finish and scale extremes' );
foreach ( array( 2015, 1256 ) as $id ) {
 $posts[$id] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text"</p>', 'post_excerpt' => 'Original', 'post_name' => 'original-' . $id );
 update_post_meta( $id, 'ex_widget', 2015 === $id ? 'impulse-pause' : '' ); update_post_meta( $id, 'favorite', 1256 === $id ? '1' : '0' );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_impulse_pause_update_run() ), 'Admin required' ); $allowed = true;
$nonce = false; try { $actions['admin_post_exw_impulse_pause_update'](); } catch ( RuntimeException $error ) { check( $error->getMessage() === 'nonce', 'Migration nonce required' ); } $nonce = true;
add_option( 'exw_impulse_pause_update_lock', time() ); check( is_wp_error( exw_impulse_pause_update_run() ), 'Concurrent migration refused' ); delete_option( 'exw_impulse_pause_update_lock' );
$fail_id = 1256; check( is_wp_error( exw_impulse_pause_update_run() ), 'Failed migration reports error' );
check( $posts == $before && ! get_option( 'exw_impulse_pause_updated' ) && ! get_option( 'exw_impulse_pause_update_lock' ), 'Migration rollback and lock cleanup' );
foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $values ) check( $meta[$id][$key] === $values, 'Metadata restored' );
check( true === exw_impulse_pause_update_run(), 'Migration succeeds' );
check( get_post_status( 2015 ) === 'publish' && get_post_status( 1256 ) === 'draft' && get_post_meta( 2015, 'favorite', true ) === '1', 'Statuses and favorite' );
check( get_post_meta( 1256, '_exw_impulse_pause_backup', true )['post']['post_content'] === $before[1256]->post_content, 'Source backup retained' );
check( get_permalink( 2015 ) === 'https://zenlib.example/ex/original-2015/', 'Main URL retained' );
$snapshot = serialize( array( $posts, $meta ) ); check( true === exw_impulse_pause_update_run() && serialize( array( $posts, $meta ) ) === $snapshot, 'Migration idempotent' );
$save = array( 'practice' => 2015, 'nonce' => 'test', 'sid' => '12345678-1234-4123-8123-123456789012', 'data' => wp_slash( wp_json_encode( $raw ) ) );
$r = api( 'wp_ajax_exw_history_save', $save ); check( $r->status === 200, 'Save succeeds' ); $id = $r->data['id'];
check( $posts[$id]->post_status === 'private' && $posts[$id]->post_author === 42 && $posts[$id]->post_parent === 2015 && json_decode( $posts[$id]->post_content, true )['decision'] === $raw['decision'], 'Private owner and exact decision' );
check( api( 'wp_ajax_exw_history_save', $save )->data['id'] === $id, 'UUID retry avoids duplicate' );
check( count( api( 'wp_ajax_exw_history_list', array( 'practice' => 2015 ) )->data['items'] ) === 1, 'Owner reads history' );
$user = 43; check( api( 'wp_ajax_exw_history_list', array( 'practice' => 2015 ) )->data['items'] === array(), 'Another account sees no history' );
$user = 0; check( api( 'wp_ajax_exw_history_save', $save )->status === 403, 'Guest cannot save' );
$user = 42; $nonce = false; check( api( 'wp_ajax_exw_history_save', $save )->status === 403, 'Save requires nonce' ); $nonce = true;
echo "PASS impulse-pause: validation, optional answers, exact active time, bounded ratings, private author, nonce, UUID, migration backup/rollback/repeat\n";
