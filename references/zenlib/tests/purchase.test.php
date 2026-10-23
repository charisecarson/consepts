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
   if ( $post->post_type === $args['post_type'] && $post->post_status === $args['post_status'] && (int) $post->post_author === $args['author'] && (int) $post->post_parent === $args['post_parent'] && ( ! isset( $args['meta_key'] ) || get_post_meta( $post->ID, $args['meta_key'], true ) === $args['meta_value'] ) ) $this->posts[] = $post;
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

require dirname( __DIR__ ) . '/inc/ex-widgets/purchase/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/purchase/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv, true ) ) {
 echo '<div class="exw exw--purchase" data-exw="purchase"><div class="zl-ex-card">';
 include dirname( __DIR__ ) . '/inc/ex-widgets/purchase/exw-purchase.php';
 echo '</div><details data-history><summary>История покупок</summary><label data-history-selection hidden><input type="checkbox" data-history-selected>Показывать в сводке</label><p data-history-status></p><ul data-history-list></ul><button data-history-more hidden>Ещё</button><button data-history-refresh>Обновить</button></details></div>';
 exit;
}
$user = 42; $nonce = true;
$raw = array( 'schema' => 1, 'widget' => 'purchase', 'started' => time() - 20, 'ended' => time(), 'what' => 'Покупка "с кавычками" и \\ путём', 'price' => 123456, 'currency' => 'SGD', 'answers' => array( 'need' => 0, 'similar' => 1, 'relief' => 2, 'budget' => 1 ), 'friend' => 'Не спеши', 'drawing' => array( array( 'color' => 'blue', 'width' => 6, 'points' => array( array( 0, 0 ), array( 1000, 600 ) ) ) ), 'author' => 43, 'status' => 'refused' );
$data = exw_history_validate( $raw, 'purchase' );
check( $data && ! isset( $data['author'], $data['status'] ), 'Canonical data excludes forged author/status' );
foreach ( array( array( 'schema', '1' ), array( 'price', -1 ), array( 'price', 0.1 ), array( 'price', '123' ), array( 'price', 100000000000 ), array( 'currency', 'FORGED' ), array( 'what', '' ), array( 'what', str_repeat( 'я', 201 ) ), array( 'friend', str_repeat( 'я', 501 ) ), array( 'answers', array() ), array( 'ended', time() + 1000 ), array( 'started', time() + 1 ), array( 'drawing', 'svg' ) ) as $bad ) {
 $v = $raw; $v[$bad[0]] = $bad[1]; check( false === exw_purchase_validate( $v ), 'Reject invalid ' . $bad[0] );
}
$v = $raw; $v['price'] = null; $v['drawing'] = array(); check( exw_purchase_validate( $v ), 'No price and no drawing allowed' );
$v['what'] = '<b>Предмет</b>'; check( exw_purchase_validate( $v )['what'] === 'Предмет', 'HTML sanitized' );
foreach ( array( array( 'color', 'url(javascript:alert(1))' ), array( 'width', '6' ), array( 'points', array( array( -1, 0 ) ) ), array( 'points', array( array( 10.5, 20 ) ) ), array( 'points', array_fill( 0, 1501, array( 0, 0 ) ) ) ) as $bad ) {
 $v = $raw; $v['drawing'][0][$bad[0]] = $bad[1]; check( false === exw_purchase_validate( $v ), 'Reject unsafe stroke ' . $bad[0] );
}
$v = $raw; $v['drawing'] = array_fill( 0, 81, $raw['drawing'][0] ); check( false === exw_purchase_validate( $v ), 'Stroke count bounded' );
foreach ( exw_purchase_sources() as $id ) {
 $posts[$id] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text"</p>', 'post_excerpt' => 'Original', 'post_name' => 'original-' . $id );
 update_post_meta( $id, 'ex_widget', '' ); update_post_meta( $id, 'favorite', 1150 === $id ? '1' : '0' );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_purchase_update_run() ), 'Admin required' ); $allowed = true;
$nonce = false;
try { $actions['admin_post_exw_purchase_update'](); } catch ( RuntimeException $e ) { check( $e->getMessage() === 'nonce', 'Migration nonce required' ); }
$nonce = true;
add_option( 'exw_purchase_update_lock', time() ); check( is_wp_error( exw_purchase_update_run() ), 'Concurrent update refused' ); delete_option( 'exw_purchase_update_lock' );
$fail_id = 523; check( is_wp_error( exw_purchase_update_run() ), 'Partial failure reported' );
check( $posts == $before && ! get_option( 'exw_purchase_updated' ), 'All five posts restored' );
foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $values ) check( $meta[$id][$key] === $values, 'Meta restored' );
check( true === exw_purchase_update_run(), 'Migration succeeds' );
check( get_post_meta( 18, 'ex_widget', true ) === 'purchase' && get_post_meta( 18, 'ex_illustration', true ) === 'shopping' && get_post_meta( 18, 'favorite', true ) === '1' && get_post_status( 18 ) === 'publish', 'Main settings and favorite' );
foreach ( array( 477, 543, 523, 1150 ) as $id ) check( get_post_status( $id ) === 'draft' && get_post_meta( $id, '_exw_purchase_backup', true )['post']['post_content'] === $before[$id]->post_content, 'Draft and original backup' );
check( get_permalink( 18 ) === 'https://zenlib.example/ex/original-18/', 'URL unchanged' );
$snapshot = serialize( array( $posts, $meta ) ); check( true === exw_purchase_update_run() && serialize( array( $posts, $meta ) ) === $snapshot, 'Migration idempotent' );
$sid = '12345678-1234-4123-8123-123456789012';
$save = array( 'practice' => 18, 'sid' => $sid, 'data' => wp_slash( wp_json_encode( $raw ) ) );
$r = api( 'wp_ajax_exw_history_save', $save ); check( $r->status === 200, 'Save purchase' ); $id = $r->data['id'];
check( $posts[$id]->post_author === 42 && $posts[$id]->post_status === 'private' && $posts[$id]->post_parent === 18 && json_decode( $posts[$id]->post_content, true )['drawing'] === $raw['drawing'], 'Private exact drawing and owner' );
check( api( 'wp_ajax_exw_history_save', $save )->data['id'] === $id, 'Same UUID avoids duplicate' );
$args = array( 'practice' => 18, 'id' => $id, 'status' => 'refused' );
check( api( 'wp_ajax_exw_purchase_summary', array( 'practice' => 18 ) )->data['items'][0]['ready_at'] === $raw['ended'] + 172800, '48 hours and waiting list' );
check( api( 'wp_ajax_exw_purchase_read', $args )->data['data']['drawing'] === $raw['drawing'], 'Read drawing in same card' );
check( api( 'wp_ajax_exw_purchase_decide', $args )->status === 200, 'Refuse purchase' );
$first = get_post_meta( $id, '_exw_purchase_decision', true );
api( 'wp_ajax_exw_purchase_decide', $args ); check( get_post_meta( $id, '_exw_purchase_decision', true ) === $first, 'Repeated decision unchanged' );
check( api( 'wp_ajax_exw_purchase_summary', array( 'practice' => 18 ) )->data['fund'] === array( 'SGD' => 123456 ), 'Fund counted exactly once' );
$args['status'] = 'bought'; api( 'wp_ajax_exw_purchase_decide', $args ); check( api( 'wp_ajax_exw_purchase_summary', array( 'practice' => 18 ) )->data['fund'] === array(), 'Bought removes price from fund' );
$args['status'] = 'later'; $r = api( 'wp_ajax_exw_purchase_decide', $args ); check( $r->data['data']['ready_at'] >= time() + 172799, 'Delay 48 hours from decision' );
$first = get_post_meta( $id, '_exw_purchase_decision', true ); api( 'wp_ajax_exw_purchase_decide', $args ); check( get_post_meta( $id, '_exw_purchase_decision', true ) === $first, 'Later retry does not move deadline' );
update_post_meta( $id, '_exw_purchase_decision', array( 'status' => 'later', 'ready_at' => time() - 1 ) ); check( api( 'wp_ajax_exw_purchase_decide', $args )->data['data']['ready_at'] >= time() + 172799, 'Expired delay can be extended again' );
check( json_decode( $posts[$id]->post_content, true ) === $data, 'All decisions preserve original answers and drawing' );
$args['status'] = 'forged'; check( api( 'wp_ajax_exw_purchase_decide', $args )->status === 400, 'Unknown status denied' ); $args['status'] = 'refused';
$user = 43;
foreach ( array( 'read', 'decide' ) as $action ) check( api( 'wp_ajax_exw_purchase_' . $action, $args )->status === 404, 'Other owner denied ' . $action );
check( api( 'wp_ajax_exw_purchase_summary', array( 'practice' => 18 ) )->data['items'] === array() && api( 'wp_ajax_exw_history_list', array( 'practice' => 18 ) )->data['items'] === array(), 'Other account sees no records' );
$user = 0; check( api( 'wp_ajax_exw_purchase_decide', $args )->status === 403, 'Guest denied' ); $user = 42;
$nonce = false; foreach ( array( 'read', 'decide', 'summary' ) as $action ) check( api( 'wp_ajax_exw_purchase_' . $action, $args )->status === 403, 'Nonce required ' . $action ); $nonce = true;
$posts[$id]->post_parent = 999; check( api( 'wp_ajax_exw_purchase_decide', $args )->status === 404, 'Wrong practice denied' ); $posts[$id]->post_parent = 18;
$posts[$id]->post_status = 'publish'; check( api( 'wp_ajax_exw_purchase_read', $args )->status === 404, 'Nonprivate record denied' ); $posts[$id]->post_status = 'private';
for ( $i = 0; $i < 105; ++$i ) {
 $v = $raw; $v['what'] = 'Покупка ' . $i; $v['price'] = 100 + $i; $v['currency'] = $i % 2 ? 'RUB' : 'USD';
 $r = api( 'wp_ajax_exw_history_save', array( 'practice' => 18, 'sid' => sprintf( '12345678-1234-4123-8123-%012d', $i ), 'data' => wp_slash( wp_json_encode( $v ) ) ) );
 if ( $i < 5 ) api( 'wp_ajax_exw_purchase_decide', array( 'practice' => 18, 'id' => $r->data['id'], 'status' => 'refused' ) );
}
$r = api( 'wp_ajax_exw_purchase_summary', array( 'practice' => 18, 'page' => 1 ) );
check( $r->data['total'] === 101 && count( $r->data['items'] ) === 10 && $r->data['more'], 'Outstanding purchases include records beyond first history page and query batch' );
check( $r->data['fund'] === array( 'USD' => 306, 'RUB' => 204 ), 'Currencies separate and integer amounts exact' );
check( ! isset( $r->data['items'][0]['drawing'], $r->data['items'][0]['answers'] ), 'Summary compact; drawing available through private read' );
check( count( api( 'wp_ajax_exw_purchase_summary', array( 'practice' => 18, 'page' => 11 ) )->data['items'] ) === 1, 'Last waiting page reachable' );
$v = $raw; $v['drawing'] = array( array( 'color' => 'pink', 'width' => 20, 'points' => array_fill( 0, 1500, array( 1000, 600 ) ) ) );
check( strlen( wp_json_encode( $v ) ) > 8192 && api( 'wp_ajax_exw_history_save', array( 'practice' => 18, 'sid' => wp_generate_uuid4(), 'data' => wp_slash( wp_json_encode( $v ) ) ) )->status === 200, 'Largest allowed drawing survives generic history limit' );
foreach ( array( 'acf-export.json', 'acf_post_type_ex.json' ) as $file ) check( json_decode( file_get_contents( dirname(__DIR__) . '/' . $file ), true ) && str_contains( file_get_contents( dirname(__DIR__) . '/' . $file ), '"purchase"' ), 'ACF choices ' . $file );
echo "PASS purchase: validation, private drawing, owner/nonce/UUID, 48-hour decisions, exact fund and currencies, complete pagination, migration backup/rollback/repeat\n";
