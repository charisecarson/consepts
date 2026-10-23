<?php
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );
$actions = $posts = $meta = $options = array();
$allowed = true;
$fail_id = 0;
function add_action( $name, $callback, ...$args ) { $GLOBALS['actions'][ $name ] = $callback; }
function add_filter( $name, $callback, ...$args ) { $GLOBALS['filters'][ $name ] = $callback; }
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
function update_post_meta( $id, $key, $value ) { if ( isset( $GLOBALS['meta_fail_id'] ) && $GLOBALS['meta_fail_id'] === $id && 'ex_goals' === $key ) { $GLOBALS['meta_fail_id'] = 0; return false; } unset( $GLOBALS['meta'][ $id ][ $key ] ); return add_post_meta( $id, $key, $value ); }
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
function acf_get_field( $key ) { return false; }
function wp_update_post( $data, $error = false ) {
	$data = wp_unslash( $data );
	if ( isset( $GLOBALS['fail_trash'] ) && $GLOBALS['fail_trash'] === $data['ID'] && 'trash' === ( $data['post_status'] ?? '' ) ) return 0;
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
 $out = array();
 foreach ( $GLOBALS['posts'] as $id => $post ) {
  if ( ! in_array( $post->post_type, (array) $args['post_type'], true ) || ! in_array( $post->post_status, (array) $args['post_status'], true ) ) continue;
  if ( isset( $args['author'] ) && (int) $post->post_author !== $args['author'] ) continue;
  if ( isset( $args['name'] ) && $post->post_name !== $args['name'] ) continue;
  if ( isset( $args['meta_key'] ) && isset( $args['meta_value'] ) && get_post_meta( $id, $args['meta_key'], true ) !== $args['meta_value'] ) continue;
  if ( isset( $args['meta_key'] ) && ! isset( $args['meta_value'] ) && ! get_post_meta( $id, $args['meta_key'], true ) ) continue;
  $out[] = isset( $args['fields'] ) && 'ids' === $args['fields'] ? $id : clone $post;
 }
 return -1 === $args['posts_per_page'] ? $out : array_slice( $out, 0, $args['posts_per_page'] );
}
class WP_Query {
 public $posts = array(); public $found_posts = 0; public $max_num_pages = 0;
 function __construct( $args ) {
  foreach ( $GLOBALS['posts'] as $post ) {
   if ( $post->post_type === $args['post_type'] && $post->post_status === $args['post_status'] && (int) $post->post_author === $args['author'] && (int) $post->post_parent === $args['post_parent'] ) $this->posts[] = clone $post;
  }
  $this->found_posts = count( $this->posts ); $this->max_num_pages = (int) ceil( $this->found_posts / $args['posts_per_page'] );
  $this->posts = array_slice( $this->posts, ( $args['paged'] - 1 ) * $args['posts_per_page'], $args['posts_per_page'] );
 }
}
function wp_insert_post( $args, $error = false ) {
 $id = 3000 + count( $GLOBALS['posts'] );
 $GLOBALS['posts'][ $id ] = (object) array_merge( wp_unslash( $args ), array( 'ID' => $id ) );
 foreach ( $args['meta_input'] as $key => $value ) update_post_meta( $id, $key, wp_slash( $value ) );
 return $id;
}
function get_date_from_gmt( $date ) { return $date; }
function api( $action, $values ) {
 $_POST = $values;
 try { $GLOBALS['actions'][ $action ](); } catch ( JsonResponse $response ) { return $response; }
 throw new RuntimeException( 'Missing response' );
}
function sanitize_text_field( $value ) { return strip_tags( $value ); }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function get_post_stati() { return array_fill_keys( array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft', 'inherit' ), true ); }
function get_userdata( $id ) { return $id > 0 ? (object) array( 'ID' => $id ) : false; }
function get_gmt_from_date( $date ) { return $date; }
function post_type_exists( $type ) { return $GLOBALS['registered']; }
function unregister_post_type( $type ) { $GLOBALS['registered'] = false; }
function flush_rewrite_rules( $hard ) { $GLOBALS['flushed'] = true; }
function home_url( $path ) { return 'https://zenlib.example' . $path; }
function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
function zl_ex_archive_url() { return '/ex/'; }
function esc_url( $url ) { return $url; }
require dirname( __DIR__ ) . '/inc/ex-widgets/three-scenarios/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/three-scenarios/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv, true ) ) {
 echo '<div class="exw exw--three-scenarios" data-exw="three-scenarios"><div class="zl-ex-card">';
 include dirname( __DIR__ ) . '/inc/ex-widgets/three-scenarios/exw-three-scenarios.php';
 echo '</div><details data-history><summary>История прохождений</summary><label data-history-selection hidden><input type="checkbox" data-history-selected>Показывать в сводке</label><p data-history-status></p><ul data-history-list></ul><button data-history-more hidden>Ещё</button><button data-history-refresh>Обновить</button></details></div>';
 exit;
}
$user = 42; $nonce = true;
$raw = array( 'schema' => 1, 'widget' => 'three-scenarios', 'mode' => 'scenarios', 'started' => time() - 100, 'ended' => time(), 'duration' => 70, 'state' => array( 'about' => 'Встреча', 'worst' => 'Не получится', 'best' => 'Получится', 'real' => 'Справлюсь с частью', 'facts' => '', 'now' => '', 'support' => '', 'probabilityBefore' => null, 'probabilityAfter' => 0 ) );
check( exw_history_validate( $raw, 'three-scenarios' ) === $raw, 'Null and zero probabilities preserved' );
foreach ( array( array( 'schema', '1' ), array( 'widget', 'needs' ), array( 'mode', 'other' ), array( 'duration', 102 ), array( 'duration', '70' ), array( 'ended', time() + 1000 ), array( 'started', time() - 90000 ), array( 'author', 99 ) ) as $bad ) { $value = $raw; $value[$bad[0]] = $bad[1]; check( false === exw_three_scenarios_validate( $value ), 'Reject bad ' . $bad[0] ); }
foreach ( array( array( 'about', '' ), array( 'worst', '<b></b>' ), array( 'best', '  ' ), array( 'real', '' ), array( 'support', str_repeat( 'я', 2001 ) ), array( 'probabilityBefore', '5' ), array( 'probabilityAfter', 101 ), array( 'probabilityAfter', -1 ), array( 'probabilityBefore', false ), array( 'extra', 'secret' ) ) as $bad ) { $value = $raw; $value['state'][$bad[0]] = $bad[1]; check( false === exw_three_scenarios_validate( $value ), 'Reject bad state ' . $bad[0] ); }
$value = $raw; unset( $value['state']['probabilityBefore'] ); check( false === exw_three_scenarios_validate( $value ), 'Missing probability rejected' );
$value = $raw; $value['state']['about'] = '<b>Встреча</b>'; check( exw_three_scenarios_validate( $value )['state']['about'] === 'Встреча', 'Sanitize HTML' );
$legacy = $raw;
$raw['schema'] = 2;
unset( $raw['state']['facts'], $raw['state']['probabilityBefore'], $raw['state']['probabilityAfter'] );
$raw['state']['worstFactors'] = 'Не успею подготовиться'; $raw['state']['bestFactors'] = 'Хорошо подготовлюсь';
$raw['state']['probabilityWorst'] = 100; $raw['state']['probabilityBest'] = 0; $raw['state']['probabilityReal'] = null;
$raw['state'] = array_replace( array_fill_keys( array( 'about', 'worst', 'best', 'real', 'worstFactors', 'bestFactors', 'now', 'support', 'probabilityWorst', 'probabilityBest', 'probabilityReal' ), null ), $raw['state'] );
check( exw_history_validate( $raw, 'three-scenarios' ) === $raw, 'Schema 2 preserves factors and three independent probabilities' );
foreach ( array( 'probabilityWorst', 'probabilityBest', 'probabilityReal' ) as $key ) {
 foreach ( array( -1, 101, 1.5, '50', false ) as $bad ) { $value = $raw; $value['state'][$key] = $bad; check( false === exw_three_scenarios_validate( $value ), 'Reject schema 2 rating ' . $key ); }
 $value = $raw; $value['state'][$key] = null; check( false !== exw_three_scenarios_validate( $value ), 'Optional schema 2 rating ' . $key );
 $value = $raw; unset( $value['state'][$key] ); check( false === exw_three_scenarios_validate( $value ), 'Missing schema 2 rating rejected' );
}
foreach ( array( 'worstFactors', 'bestFactors' ) as $key ) {
 $value = $raw; $value['state'][$key] = ''; check( false !== exw_three_scenarios_validate( $value ), 'Optional factors' );
 $value['state'][$key] = str_repeat( 'я', 2001 ); check( false === exw_three_scenarios_validate( $value ), 'Factors length checked' );
 $value['state'][$key] = '<script>text</script>'; check( exw_three_scenarios_validate( $value )['state'][$key] === 'text', 'Factors sanitized' );
}
$value = $legacy; $value['schema'] = 2; check( false === exw_three_scenarios_validate( $value ), 'Schema 1 is never reinterpreted as schema 2' );
$value = $raw; $value['schema'] = 4; check( false === exw_three_scenarios_validate( $value ), 'Unknown schema rejected' );
$posts[688] = (object) array( 'ID' => 688, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text"</p>', 'post_excerpt' => '', 'post_name' => '3-varianta-razvitiya-sobytij', 'post_author' => 42 );
update_post_meta( 688, 'favorite', '4' ); update_post_meta( 688, 'small_text', 'Original description' );
$before = clone $posts[688]; $before_meta = $meta[688]; $url = get_permalink( 688 );
$allowed = false; check( is_wp_error( exw_three_scenarios_update_run() ), 'Admin required' ); $allowed = true;
$nonce = false; try { $actions['admin_post_exw_three_scenarios_update'](); } catch ( RuntimeException $error ) { check( $error->getMessage() === 'nonce', 'Admin nonce required' ); } $nonce = true;
$posts[688]->post_name = 'other'; check( is_wp_error( exw_three_scenarios_update_run() ), 'Unexpected source slug rejected' ); $posts[688]->post_name = $before->post_name;
$options['exw_three_scenarios_update_lock'] = time(); check( is_wp_error( exw_three_scenarios_update_run() ), 'Concurrent update blocked' ); unset( $options['exw_three_scenarios_update_lock'] );
$fail_id = 688; check( is_wp_error( exw_three_scenarios_update_run() ), 'Post error rolled back' ); check( $posts[688] == $before && get_post_meta( 688, 'small_text', true ) === 'Original description' && ! get_option( 'exw_three_scenarios_update_lock' ), 'Original post restored and lock released' );
check( get_post_meta( 688, '_exw_three_scenarios_backup', true )['post']['post_content'] === $before->post_content, 'Original reserve saved' );
$meta_fail_id = 688; check( is_wp_error( exw_three_scenarios_update_run() ), 'Partial field failure rolled back' ); check( $posts[688] == $before && get_post_meta( 688, 'small_text', true ) === 'Original description' && ! get_post_meta( 688, 'ex_widget', true ), 'Partial update restored post and fields' );
check( true === exw_three_scenarios_update_run(), 'Update succeeds' );
check( $posts[688]->post_title === 'Три сценария' && $posts[688]->post_status === 'publish' && get_permalink( 688 ) === $url && get_post_meta( 688, 'favorite', true ) === '4', 'Title changes, URL/status/favorite preserved' );
check( get_post_meta( 688, 'ex_illustration', true ) === 'scenarios', 'Illustration set' );
$after = $meta; check( true === exw_three_scenarios_update_run() && $meta === $after, 'Repeat does not write' );
unset( $options['exw_three_scenarios_steps_v2'] );
$old_sentence = 'Оценка вероятности до и после разбора — твой субъективный взгляд, а не прогноз. Её можно не указывать; снижение оценки не является обязательным результатом.';
$posts[688]->post_content = '<p>Свой текст.</p><p>' . $old_sentence . '</p>';
update_post_meta( 688, 'ex_about', '<p>Мои пояснения.</p><p>' . $old_sentence . '</p>' );
update_post_meta( 688, 'ex_shelves', array( 'custom' ) );
update_post_meta( 688, 'ex_goals', array( 'focus' ) );
update_post_meta( 688, 'small_text', 'Моё описание' );
$before_v2 = clone $posts[688]; $meta_v2 = $meta[688];
$fail_id = 688; check( is_wp_error( exw_three_scenarios_update_run() ), 'Existing-card upgrade failure rolls back' );
check( $posts[688] == $before_v2 && $meta[688]['ex_about'] === $meta_v2['ex_about'] && ! get_option( 'exw_three_scenarios_steps_v2' ), 'Existing text restored and version stays pending' );
check( true === exw_three_scenarios_update_run(), 'Existing-card upgrade succeeds' );
check( str_contains( $posts[688]->post_content, 'Свой текст.' ) && ! str_contains( $posts[688]->post_content, 'до и после' ) && str_contains( get_post_meta( 688, 'ex_about', true ), 'Мои пояснения.' ), 'Upgrade replaces only old stock explanation' );
check( get_post_meta( 688, 'ex_shelves', true ) === array( 'custom' ) && get_post_meta( 688, 'ex_goals', true ) === array( 'focus' ) && get_post_meta( 688, 'small_text', true ) === 'Моё описание', 'Upgrade keeps configured fields' );
$after = $meta; check( true === exw_three_scenarios_update_run() && $meta === $after, 'Version 2 repeat does not write' );
$sid = '10000000-0000-4000-8000-000000000001';
$save = array( 'practice' => 688, 'nonce' => 'test', 'sid' => $sid, 'data' => wp_slash( wp_json_encode( $raw ) ) );
$r = api( 'wp_ajax_exw_history_save', $save ); check( 200 === $r->status, 'History saved' ); $id = $r->data['id'];
check( $posts[$id]->post_status === 'private' && $posts[$id]->post_author === 42 && $posts[$id]->post_parent === 688, 'Private author-owned result' );
$r = api( 'wp_ajax_exw_history_save', $save ); check( $r->data['id'] === $id, 'UUID retry deduplicated' );
$nonce = false; check( api( 'wp_ajax_exw_history_save', $save )->status === 403, 'History nonce required' ); $nonce = true;
$user = 0; check( api( 'wp_ajax_exw_history_save', $save )->status === 403, 'Guest cannot save' ); $user = 43;
$r = api( 'wp_ajax_exw_history_list', array( 'practice' => 688 ) ); check( empty( $r->data['items'] ), 'Other owner cannot read' ); $user = 42;
$r = api( 'wp_ajax_exw_history_list', array( 'practice' => 688 ) ); check( count( $r->data['items'] ) === 1 && $r->data['items'][0]['data'] === $raw, 'Owner reads complete result' );
$value = $raw; foreach ( array( 'about', 'worst', 'best', 'real', 'worstFactors', 'bestFactors', 'now', 'support' ) as $key ) $value['state'][$key] = str_repeat( 'я', 2000 );
$save['sid'] = '10000000-0000-4000-8000-000000000002'; $save['data'] = wp_slash( wp_json_encode( $value ) ); check( strlen( wp_json_encode( $value ) ) < 98304 && api( 'wp_ajax_exw_history_save', $save )->status === 200, 'Full Unicode fields fit payload limit' );
$save['sid'] = '10000000-0000-4000-8000-000000000003'; $save['data'] = wp_slash( wp_json_encode( $legacy ) ); check( api( 'wp_ajax_exw_history_save', $save )->status === 200, 'Queued legacy results still save' );
$r = api( 'wp_ajax_exw_history_list', array( 'practice' => 688 ) );
check( count( $r->data['items'] ) === 3 && in_array( $legacy, array_column( $r->data['items'], 'data' ), true ), 'Legacy and new results coexist without migration' );
$third = $raw; $third['schema'] = 3; $third['state']['selectedScenario'] = 'real';
check( exw_three_scenarios_validate( $third ) === $third, 'Schema 3 middle preserves all answers' );
foreach ( array( 'worst', 'best' ) as $choice ) {
 $value = $third; $value['state']['selectedScenario'] = $choice; $value['state']['real'] = ''; $value['state']['probabilityReal'] = null;
 check( exw_three_scenarios_validate( $value ) === $value, 'Extreme choice needs no middle text or rating' );
 $value['state']['real'] = 'Hidden draft'; check( false === exw_three_scenarios_validate( $value ), 'Hidden middle text rejected for extreme choice' );
 $value['state']['real'] = ''; $value['state']['probabilityReal'] = 50; check( false === exw_three_scenarios_validate( $value ), 'Hidden middle rating rejected for extreme choice' );
}
foreach ( array( '', 'other', null, 1, array() ) as $choice ) { $value = $third; $value['state']['selectedScenario'] = $choice; check( false === exw_three_scenarios_validate( $value ), 'Invalid selected scenario rejected' ); }
$value = $third; unset( $value['state']['selectedScenario'] ); check( false === exw_three_scenarios_validate( $value ), 'Missing selected scenario rejected' );
$value = $third; $value['state']['real'] = ''; check( false === exw_three_scenarios_validate( $value ), 'Selected middle requires text' );
$value = $third; foreach ( array( 'about', 'worst', 'best', 'real', 'worstFactors', 'bestFactors', 'now', 'support' ) as $key ) $value['state'][$key] = str_repeat( 'я', 2000 );
$save['sid'] = '10000000-0000-4000-8000-000000000004'; $save['data'] = wp_slash( wp_json_encode( $value ) ); check( strlen( wp_json_encode( $value ) ) < 98304 && api( 'wp_ajax_exw_history_save', $save )->status === 200, 'Schema 3 maximum Unicode answers fit and save' );
$r = api( 'wp_ajax_exw_history_list', array( 'practice' => 688 ) ); check( count( $r->data['items'] ) === 4 && in_array( $value, array_column( $r->data['items'], 'data' ), true ), 'All three schemas coexist in private history' );
foreach ( array( 'acf-export.json', 'acf_post_type_ex.json' ) as $file ) { $text = file_get_contents( dirname( __DIR__ ) . '/' . $file ); check( json_decode( $text, true ) && str_contains( $text, '"three-scenarios": "Три сценария"' ) && ( 'acf_post_type_ex.json' === $file || str_contains( $text, '"scenarios": "Три сценария"' ) ), 'ACF export ' . $file ); }
echo "PASS three-scenarios PHP: schema, probabilities, boundaries, sanitization, rights/nonce, reserve/rollback/repeat, private ownership, UUID and full Unicode payload\n";
