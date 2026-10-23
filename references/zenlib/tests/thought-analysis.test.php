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
function update_post_meta( $id, $key, $value ) { if ( isset( $GLOBALS['meta_fail_id'] ) && $GLOBALS['meta_fail_id'] === $id && '_exw_widget' === $key ) { $GLOBALS['meta_fail_id'] = 0; return false; } unset( $GLOBALS['meta'][ $id ][ $key ] ); return add_post_meta( $id, $key, $value ); }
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
$fail_trash = 0; $registered = true; $flushed = false;
require dirname( __DIR__ ) . '/inc/ex-widgets/thought-analysis/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/thought-analysis/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
if ( in_array( '--render', $argv, true ) ) {
 echo '<div class="exw exw--thought-analysis" data-exw="thought-analysis"><div class="zl-ex-card">';
 include dirname( __DIR__ ) . '/inc/ex-widgets/thought-analysis/exw-thought-analysis.php';
 echo '</div><details data-history><summary>История прохождений</summary><label data-history-selection hidden><input type="checkbox" data-history-selected>Показывать в сводке</label><p data-history-status></p><ul data-history-list></ul><button data-history-more hidden>Ещё</button><button data-history-refresh>Обновить</button></details></div>';
 exit;
}

$user = 42; $nonce = true;
$raw = array( 'schema' => 1, 'widget' => 'thought-analysis', 'mode' => 'analysis', 'started' => time() - 100, 'ended' => time(), 'duration' => 70, 'state' => array( 'autoThought' => 'Я всё испортила', 'event' => 'Опоздала', 'body' => '', 'behavior' => '', 'adaptive' => 'Можно исправить', 'beliefInitial' => 10, 'beliefFinal' => 0, 'argsFor' => array( array( 'text' => 'Факт "за" \ \n и строка', 'belief' => 8 ) ), 'argsAgainst' => array(), 'emotions' => array( 'anxiety', 'своя эмоция' ), 'distortions' => array( 'black_white' ) ), 'author' => 99 );
check( exw_history_validate( $raw, 'thought-analysis' ) && ! isset( exw_history_validate( $raw, 'thought-analysis' )['author'] ), 'Canonical payload strips caller ownership' );
foreach ( array( array( 'schema', '1' ), array( 'widget', 'needs' ), array( 'mode', 'other' ), array( 'duration', 102 ), array( 'duration', '70' ), array( 'ended', time() + 1000 ) ) as $bad ) { $value = $raw; $value[$bad[0]] = $bad[1]; check( false === exw_thought_analysis_validate( $value ), 'Reject bad ' . $bad[0] ); }
foreach ( array( array( 'autoThought', '' ), array( 'autoThought', '<b></b>' ), array( 'beliefInitial', '5' ), array( 'beliefFinal', 11 ), array( 'argsFor', array( array( 'text' => 'Факт', 'belief' => 0 ) ) ), array( 'adaptive', str_repeat( 'я', 2001 ) ), array( 'distortions', array( 'unknown' ) ), array( 'emotions', array( str_repeat( 'я', 81 ) ) ) ) as $bad ) { $value = $raw; $value['state'][$bad[0]] = $bad[1]; check( false === exw_thought_analysis_validate( $value ), 'Reject bad state ' . $bad[0] ); }
$value = $raw; $value['state']['autoThought'] = '<b>Мысль</b>'; check( exw_thought_analysis_validate( $value )['state']['autoThought'] === 'Мысль', 'Sanitize user HTML' );
$value = $raw; $value['state']['argsFor'] = array_fill( 0, 21, array( 'text' => 'факт', 'belief' => 5 ) ); check( false === exw_thought_analysis_validate( $value ), 'Limit argument count' );
foreach ( array( 48, 1965 ) as $id ) {
 $posts[$id] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text"</p>', 'post_excerpt' => '', 'post_name' => 'original-' . $id, 'post_author' => 42 );
 update_post_meta( $id, 'ex_widget', 1965 === $id ? 'distortions' : '' ); update_post_meta( $id, 'favorite', 1965 === $id ? '1' : '0' );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_thought_analysis_update_run() ) && is_wp_error( exw_thought_analysis_migrate_run() ) && is_wp_error( exw_thought_analysis_retire_run() ), 'Admin required for all phases' ); $allowed = true;
foreach ( array( 'update', 'migrate', 'retire' ) as $action ) { $nonce = false; try { $actions['admin_post_exw_thought_analysis_' . $action](); } catch ( RuntimeException $error ) { check( $error->getMessage() === 'nonce', 'Phase nonce required' ); } } $nonce = true;
$_POST = array(); try { $actions['admin_post_exw_thought_analysis_retire'](); } catch ( RuntimeException $error ) { check( str_contains( $error->getMessage(), 'Сначала проверь' ), 'Final phase requires checked review' ); }
add_option( 'exw_thought_analysis_update_lock', time() ); check( is_wp_error( exw_thought_analysis_update_run() ), 'Card lock' ); delete_option( 'exw_thought_analysis_update_lock' );
$fail_id = 1965; check( is_wp_error( exw_thought_analysis_update_run() ) && $posts == $before && ! get_option( 'exw_thought_analysis_updated' ), 'Card rollback' );
foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $values ) check( $meta[$id][$key] === $values, 'Metadata restored' );
check( true === exw_thought_analysis_update_run(), 'Cards update' );
check( get_post_meta( 48, 'ex_widget', true ) === 'thought-analysis' && get_post_status( 1965 ) === 'draft' && get_post_meta( 48, 'favorite', true ) === '1', 'Primary widget, duplicate draft and favorite' );
check( get_permalink( 48 ) === 'https://zenlib.example/ex/original-48/', 'Primary URL retained' );
$snapshot = serialize( array( $posts, $meta ) ); check( true === exw_thought_analysis_update_run() && serialize( array( $posts, $meta ) ) === $snapshot, 'Card update repeat' );
$save = array( 'practice' => 48, 'nonce' => 'test', 'sid' => '12345678-1234-4123-8123-123456789012', 'data' => wp_slash( wp_json_encode( $raw ) ) );
$response = api( 'wp_ajax_exw_history_save', $save ); check( $response->status === 200, 'Save succeeds' ); $saved_id = $response->data['id'];
check( $posts[$saved_id]->post_author === 42 && $posts[$saved_id]->post_status === 'private' && json_decode( $posts[$saved_id]->post_content, true )['state']['argsFor'][0]['text'] === $raw['state']['argsFor'][0]['text'], 'Private owner and escaped argument text' );
check( api( 'wp_ajax_exw_history_save', $save )->data['id'] === $saved_id, 'UUID repeat' );
$user = 43; check( api( 'wp_ajax_exw_history_list', array( 'practice' => 48 ) )->data['items'] === array(), 'No foreign history' ); $user = 0; check( api( 'wp_ajax_exw_history_save', $save )->status === 403, 'No guest save' ); $user = 42; $nonce = false; check( api( 'wp_ajax_exw_history_save', $save )->status === 403, 'No save without nonce' ); $nonce = true;
$huge = $raw; $huge['state']['argsFor'] = array_fill( 0, 20, array( 'text' => str_repeat( 'я', 900 ), 'belief' => 5 ) ); $big = $save; $big['sid'] = '12345678-1234-4123-8123-123456789013'; $big['data'] = wp_slash( wp_json_encode( $huge ) ); check( api( 'wp_ajax_exw_history_save', $big )->status === 200, 'Bounded large argument payload supported' );
for ( $i = 0; $i < 23; ++$i ) {
 $id = 100 + $i; $posts[$id] = (object) array( 'ID' => $id, 'post_type' => 'automatism', 'post_status' => 122 === $id ? 'trash' : 'publish', 'post_title' => 121 === $id ? str_repeat( 'я', 2500 ) : 'Мысль "старая" \ и текст', 'post_content' => 'Old body', 'post_excerpt' => 'Old excerpt', 'post_name' => 'n' . $id, 'post_author' => 100 === $id ? 43 : 42, 'post_parent' => 0, 'post_password' => '', 'post_date' => '2025-05-20 14:00:00', 'post_date_gmt' => '2025-05-20 06:00:00' );
 foreach ( array( 'sobytie' => 'Событие', 'uroven_very' => '9', 'uroven_very_2' => '3', 'za' => '1', 'za_0_argument' => 'За "слова" \ ещё', 'za_0_uroven_very' => '7', 'protiv' => '1', 'protiv_0_argument' => 'Против', 'protiv_0_uroven_very' => '4', 'oshhushheniya_v_tele' => 'Грудь', 'povedenie' => 'Ушла', 'emoczii' => array( 'anxiety', 'моя эмоция' ), 'kognitivnye_iskazheniya' => array( 'black_white' ), 'adaptivnaya_mysl' => 'Новый взгляд' ) as $key => $value ) update_post_meta( $id, $key, wp_slash( $value ) );
}
$posts[126] = clone $posts[122]; $posts[126]->ID = 126; $posts[126]->post_status = 'draft'; $posts[126]->post_author = 0;
$old = unserialize( serialize( $posts ) );
check( is_wp_error( exw_thought_analysis_retire_run() ) && ! get_option( 'exw_thought_analysis_retired' ), 'Cannot retire before conversion' );
add_option( 'exw_thought_analysis_migrate_lock', time() ); check( is_wp_error( exw_thought_analysis_migrate_run() ), 'Migration lock' ); delete_option( 'exw_thought_analysis_migrate_lock' );
$fail_id = 100; check( is_wp_error( exw_thought_analysis_migrate_run() ) && $posts[100] == $old[100] && ! get_option( 'exw_thought_analysis_migrate_lock' ), 'Failed legacy update restores old post' );
$run = exw_thought_analysis_migrate_run(); if ( is_wp_error( $run ) ) echo $run->get_error_message(); check( true === $run && count( exw_thought_analysis_legacy_ids() ) === 2, 'First batch exactly 20' );
check( $posts[100]->post_type === 'ex_session' && $posts[100]->post_author === 43 && $posts[100]->post_date === $old[100]->post_date && $posts[100]->post_date_gmt === $old[100]->post_date_gmt && get_post_meta( 100, 'za_0_argument', true ) === 'За "слова" \ ещё', 'Legacy ID, owner, dates and original metadata preserved' );
$migrated = json_decode( $posts[100]->post_content, true ); check( $migrated['state']['argsFor'][0]['belief'] === 7 && $migrated['state']['distortions'] === array( 'Черно-белое мышление' ) && $migrated['state']['emotions'] === array( 'тревога', 'моя эмоция' ), 'Legacy arguments and selected labels preserved' );
check( get_post_meta( 100, '_exw_thought_analysis_legacy_backup', true )['post'] === get_object_vars( $old[100] ), 'Exact original post backup' );
check( true === exw_thought_analysis_migrate_run() && ! exw_thought_analysis_legacy_ids() && $posts[126] == $old[126], 'Remaining published batch and orphan draft untouched' );
check( $posts[122] == $old[122] && strlen( json_decode( $posts[121]->post_content, true )['state']['autoThought'] ) === strlen( $old[121]->post_title ), 'Unpublished source untouched and long published text retained' );
$user = 43; $items = api( 'wp_ajax_exw_history_list', array( 'practice' => 48 ) )->data['items']; check( count( $items ) === 1 && $items[0]['id'] === 100, 'Only legacy owner reads converted entry' ); $user = 42;
$partial_id = 123; $posts[$partial_id] = clone $old[101]; $posts[$partial_id]->ID = $partial_id;
$backup = array( 'post' => get_object_vars( $posts[$partial_id] ), 'meta' => $meta[101], 'terms' => array() ); $backup['data'] = exw_thought_analysis_legacy_data( $backup );
update_post_meta( $partial_id, '_exw_thought_analysis_legacy_backup', wp_slash( $backup ) ); update_post_meta( $partial_id, '_exw_thought_analysis_migration', 'pending' ); $posts[$partial_id]->post_type = 'ex_session'; $posts[$partial_id]->post_status = 'private'; $posts[$partial_id]->post_content = 'interrupted';
check( in_array( $partial_id, exw_thought_analysis_legacy_ids(), true ) && true === exw_thought_analysis_migrate_run() && get_post_meta( $partial_id, '_exw_thought_analysis_migration', true ) === 'done', 'Interrupted conversion resumes from backup' );
$snapshot = serialize( array( $posts, $meta ) ); check( true === exw_thought_analysis_migrate_run() && serialize( array( $posts, $meta ) ) === $snapshot, 'Migration no duplicates on repeat' );
$source_meta = get_post_meta( 101, '_exw_thought_analysis_legacy_backup', true )['meta'];
$posts[124] = clone $old[101]; $posts[124]->ID = 124; $meta[124] = $source_meta; $before_partial = clone $posts[124]; $meta_fail_id = 124;
check( is_wp_error( exw_thought_analysis_migrate_run() ) && $posts[124] == $before_partial && ! get_post_meta( 124, '_exw_thought_analysis_migration', true ), 'Post conversion rolls back after metadata write failure' );
check( true === exw_thought_analysis_migrate_run() && get_post_meta( 124, '_exw_thought_analysis_migration', true ) === 'done', 'Metadata failure recovery' );
$posts[125] = clone $old[101]; $posts[125]->ID = 125; $posts[125]->post_author = 0; $meta[125] = $source_meta;
$owner_error = exw_thought_analysis_migrate_run();
check( is_wp_error( $owner_error ) && str_contains( $owner_error->get_error_message(), 'владелец №0 не найден' ) && $posts[125]->post_type === 'automatism' && $posts[125]->post_author === 0, 'Missing legacy owner stops migration with precise diagnostic without reassignment' );
$posts[125]->post_author = 42;
check( true === exw_thought_analysis_migrate_run(), 'Explicit owner repair allows retry' );
check( 0 === get_post_meta( 125, '_exw_thought_analysis_owner_repair_backup', true )['post']['post_author'] && 42 === $posts[125]->post_author, 'Original missing owner preserved after explicit repair' );
for ( $i = 0; $i < 3; ++$i ) { $id = 800 + $i; $posts[$id] = (object) array( 'ID' => $id, 'post_type' => array( 'acf-post-type', 'acf-field-group', 'page' )[$i], 'post_status' => 'publish', 'post_name' => array( 'post_type_682669ed5325f', 'group_6826953f2b038', 'new-automatism' )[$i], 'post_title' => 'Old definition', 'post_content' => 'Old config' ); }
$content = $posts[100]->post_content; $posts[100]->post_content = '{}'; check( is_wp_error( exw_thought_analysis_retire_run() ), 'Final verification catches altered history' ); $posts[100]->post_content = $content;
$fail_trash = 801; check( is_wp_error( exw_thought_analysis_retire_run() ) && ! get_option( 'exw_thought_analysis_retired' ) && $posts[100]->post_content === $content, 'Failed definition cleanup retains converted history' ); $fail_trash = 0;
check( true === exw_thought_analysis_retire_run() && ! $registered && $flushed, 'Successful final retirement' );
foreach ( array( 800, 801, 802 ) as $id ) check( $posts[$id]->post_status === 'trash', 'Old ACF definitions and form page archived' );
check( get_post_meta( 800, '_exw_thought_analysis_definition_backup', true ) && get_post_meta( 802, '_exw_thought_analysis_page_backup', true ), 'Definition and page backups retained' );
$snapshot = serialize( array( $posts, $meta ) ); check( true === exw_thought_analysis_retire_run() && serialize( array( $posts, $meta ) ) === $snapshot, 'Retire repeat' );
$args = $filters['register_post_type_args']( array( 'public' => true ), 'automatism' ); check( ! $args['public'] && ! $args['show_in_rest'] && ! $args['show_ui'], 'Retired type hidden' );
foreach ( array( 'acf-export.json', 'acf_post_type_ex.json' ) as $file ) { $json = json_decode( file_get_contents( dirname( __DIR__ ) . '/' . $file ), true ); check( is_array( $json ) && str_contains( json_encode( $json ), 'thought-analysis' ), 'Updated ACF exports' ); }
echo "PASS thought-analysis PHP: validation, private owner, nonce, UUID, large payload, card rollback, legacy batches/backup/ID/date/labels/trash, interrupted recovery, verification and staged ACF retirement\n";

$options['exw_thought_analysis_retired'] = false;
$args = $filters['register_post_type_args']( array( 'public' => true ), 'automatism' ); check( $args['show_ui'] && ! $args['public'] && ! $args['show_in_rest'] && in_array( 'author', $args['supports'], true ), 'Admin access retained until explicit retirement' );
