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
  if ( $post->post_type === $args['post_type'] && in_array( $post->post_status, (array) $args['post_status'], true ) && (int) $post->post_author === $args['author'] && get_post_meta( $id, $args['meta_key'], true ) === $args['meta_value'] ) $ids[] = $id;
 }
 return array_slice( $ids, 0, $args['posts_per_page'] );
}
class WP_Query {
 public $posts = array(); public $found_posts = 0; public $max_num_pages = 0;
 function __construct( $args ) {
  foreach ( $GLOBALS['posts'] as $post ) {
   if ( $post->post_type === $args['post_type'] && in_array( $post->post_status, (array) $args['post_status'], true ) && (int) $post->post_author === $args['author'] && (int) $post->post_parent === $args['post_parent'] ) $this->posts[] = $post;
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
require dirname( __DIR__ ) . '/inc/ex-widgets/pleasant-plan/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/pleasant-plan/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv, true ) ) {
 echo '<div class="exw exw--pleasant-plan" data-exw="pleasant-plan"><div class="zl-ex-card">';
 include dirname( __DIR__ ) . '/inc/ex-widgets/pleasant-plan/exw-pleasant-plan.php';
 echo '</div><details data-history><summary>История планов</summary><label data-history-selection hidden><input type="checkbox" data-history-selected>Показывать в сводке</label><p data-history-status></p><ul data-history-list></ul><button data-history-more hidden>Ещё</button><button data-history-refresh>Обновить</button></details></div>';
 exit;
}
$user = 42; $nonce = true;
$task = array( 'title' => 'Дело "с кавычками" и \ путём', 'kind' => 'pleasant', 'when' => 'Завтра', 'step' => 'Начать', 'obstacle' => 'Без спешки' );
$raw = array( 'schema' => 1, 'widget' => 'pleasant-plan', 'started' => time() - 20, 'ended' => time(), 'items' => array( $task ), 'progress' => array( 'done' ), 'author' => 43 );
check( exw_pleasant_plan_validate( $raw ) && ! isset( exw_pleasant_plan_validate( $raw )['progress'] ), 'Ignore forged progress' );
foreach ( array( array( 'schema', '1' ), array( 'items', array() ), array( 'items', array_fill( 0, 4, $task ) ), array( 'items', array( 'bad' => $task ) ), array( 'ended', time() + 1000 ) ) as $bad ) {
 $value = $raw; $value[$bad[0]] = $bad[1]; check( false === exw_pleasant_plan_validate( $value ), 'Reject bad plan' );
}
foreach ( array( array( 'title', '' ), array( 'kind', 'bad' ), array( 'title', str_repeat( 'я', 201 ) ), array( 'when', array() ), array( 'obstacle', str_repeat( 'я', 301 ) ) ) as $bad ) {
 $value = $raw; $value['items'][0][$bad[0]] = $bad[1]; check( false === exw_pleasant_plan_validate( $value ), 'Reject bad item' );
}
foreach ( array( 1121, 1922, 56 ) as $source ) {
 $posts[$source] = (object) array( 'ID' => $source, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text"</p>', 'post_excerpt' => 'Original', 'post_name' => 'original-' . $source );
 update_post_meta( $source, 'ex_widget', '' ); update_post_meta( $source, 'favorite', 1922 === $source ? '1' : '0' );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_pleasant_plan_update_run() ), 'Admin rights' ); $allowed = true;
$nonce = false; try { $actions['admin_post_exw_pleasant_plan_update'](); } catch ( RuntimeException $error ) { check( $error->getMessage() === 'nonce', 'Migration nonce' ); } $nonce = true;
add_option( 'exw_pleasant_plan_update_lock', time() ); check( is_wp_error( exw_pleasant_plan_update_run() ), 'Migration lock' ); delete_option( 'exw_pleasant_plan_update_lock' );
$fail_id = 1922; check( is_wp_error( exw_pleasant_plan_update_run() ) && $posts == $before, 'Rollback partial migration' );
foreach ( $before_meta as $source => $fields ) foreach ( $fields as $key => $values ) check( $meta[$source][$key] === $values, 'Restore metadata' );
check( true === exw_pleasant_plan_update_run(), 'Migration success' );
check( get_post_status( 1922 ) === 'draft' && get_post_status( 1121 ) === 'publish' && $posts[56] == $before[56], 'Only approved sources changed' );
check( get_post_meta( 1121, 'favorite', true ) === '1' && get_permalink( 1121 ) === 'https://zenlib.example/ex/original-1121/', 'Favorite and URL preserved' );
check( get_post_meta( 1922, '_exw_pleasant_plan_backup', true )['post']['post_content'] === $before[1922]->post_content, 'Backup source' );
$snapshot = serialize( array( $posts, $meta ) ); check( true === exw_pleasant_plan_update_run() && serialize( array( $posts, $meta ) ) === $snapshot, 'Migration idempotent' );
$sid = '12345678-1234-4123-8123-123456789012';
$save = array( 'practice' => 1121, 'nonce' => 'test', 'sid' => $sid, 'data' => wp_slash( wp_json_encode( $raw ) ) );
$response = api( 'wp_ajax_exw_history_save', $save ); check( $response->status === 200, 'Save plan' ); $id = $response->data['id'];
check( $posts[$id]->post_status === 'private' && $posts[$id]->post_author === 42 && $posts[$id]->post_parent === 1121, 'Private owner' );
check( api( 'wp_ajax_exw_history_save', $save )->data['id'] === $id, 'UUID retry' );
$original = $posts[$id]->post_content;
$progress = array( 'status' => 'done', 'before' => 0, 'after' => 10, 'pleasure' => null, 'achievement' => 5, 'note' => 'Заметка' );
$args = array( 'practice' => 1121, 'nonce' => 'test', 'id' => $id, 'data' => wp_slash( wp_json_encode( array( 'index' => 0, 'revision' => 0, 'value' => $progress ) ) ) );
$user = 43; check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 404, 'Owner checked' );
$user = 0; check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 403, 'Guest denied' );
$user = 42; $nonce = false; check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 403, 'Nonce checked' ); $nonce = true;
$response = api( 'wp_ajax_exw_pleasant_plan_update', $args ); check( $response->status === 200 && $response->data['data']['progress'][0]['before'] === 0, 'Zero and optional scores saved' );
check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->data['data']['progress'][0]['revision'] === 1, 'Lost response retry idempotent' );
$value = json_decode( wp_unslash( $args['data'] ), true ); $value['value']['after'] = 4; $args['data'] = wp_slash( wp_json_encode( $value ) ); check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 409, 'Stale revision conflicts' );
$value['revision'] = 1; $args['data'] = wp_slash( wp_json_encode( $value ) ); check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 200, 'Edit scores' );
check( $posts[$id]->post_content === $original, 'Original plan immutable' );
foreach ( array( -1, 11, '4', 3.5 ) as $bad ) { $value['value']['after'] = $bad; $args['data'] = wp_slash( wp_json_encode( $value ) ); check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 400, 'Reject invalid score' ); }
$value['value'] = array( 'status' => 'planned', 'before' => null, 'after' => null, 'pleasure' => null, 'achievement' => null, 'note' => '' ); $value['revision'] = 2; $args['data'] = wp_slash( wp_json_encode( $value ) ); check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 200, 'Undo completion' );
$value['value']['before'] = 4; $args['data'] = wp_slash( wp_json_encode( $value ) ); check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 400, 'Planned excludes scores' );
check( api( 'wp_ajax_exw_history_list', array( 'practice' => 1121 ) )->data['items'][0]['data']['items'][0]['title'] === $task['title'], 'Read original plan' );
$user = 43; check( api( 'wp_ajax_exw_history_list', array( 'practice' => 1121 ) )->data['items'] === array(), 'Separate author history' ); $user = 42;
check( api( 'wp_ajax_exw_history_delete', array( 'practice' => 1121, 'id' => $id ) )->status === 200, 'Global delete' );
$value['value']['before'] = null; $args['data'] = wp_slash( wp_json_encode( $value ) ); check( api( 'wp_ajax_exw_pleasant_plan_update', $args )->status === 404, 'Cannot change deleted plan' );
check( api( 'wp_ajax_exw_history_save', $save )->data['deleted'], 'Queue cannot revive deleted record' );
foreach ( array( 'acf-export.json', 'acf_post_type_ex.json' ) as $file ) check( str_contains( file_get_contents( dirname(__DIR__) . '/' . $file ), '"pleasant-plan"' ), 'ACF widget included' );
echo "PASS pleasant-plan PHP: validation, private history, updates, zero/null scores, conflicts/retry, undo/delete, migration rights/backup/rollback/repeat\n";
