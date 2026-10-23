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
require dirname( __DIR__ ) . '/inc/ex-widgets/sensory/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/sensory/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/anchors/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/anchors/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
$record = array( 'schema' => 1, 'widget' => 'grounding', 'mode' => 'return', 'started' => time() - 300, 'ended' => time(), 'duration' => 130, 'relief' => 'some', 'extra' => 'discard' );
check( ! isset( exw_history_validate( $record, 'grounding' )['extra'] ), 'Strip unused payload fields' );
foreach ( array( array( 'schema', '1' ), array( 'mode', 'bad' ), array( 'widget', 'cocoon' ), array( 'started', 0 ), array( 'ended', time() + 1000 ), array( 'duration', -1 ), array( 'duration', '130' ), array( 'duration', 400 ), array( 'relief', array() ) ) as $bad ) {
    $raw = $record; $raw[ $bad[0] ] = $bad[1];
    check( false === exw_history_validate( $raw, 'grounding' ), 'Reject bad ' . $bad[0] );
}
$record['widget'] = 'cocoon'; $record['mode'] = 'pink';
check( exw_history_validate( $record, 'cocoon' )['duration'] === 130, 'Cocoon validation uses active time' );
foreach ( array( 'white', 'pink', 'brown', 'rain' ) as $mode ) { $record['mode'] = $mode; check( false !== exw_history_validate( $record, 'cocoon' ), 'Known sound' ); }
$record['mode'] = 'return'; check( false === exw_history_validate( $record, 'cocoon' ), 'Reject cross-widget mode' );
foreach ( exw_sensory_sources() as $id ) {
    $posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 574 === $id ? 'draft' : 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text" \ path</p>', 'post_excerpt' => 'Original', 'post_name' => 'original-' . $id );
    update_post_meta( $id, 'ex_widget', 36 === $id ? 'grounding' : ( 2006 === $id ? 'dissociation' : '' ) );
    update_post_meta( $id, 'ex_about', 'Old description' );
}
update_post_meta( 2006, 'favorite', '1' );
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_sensory_update_run() ), 'Update requires admin' ); $allowed = true;
$nonce = false;
try { $actions['admin_post_exw_sensory_update'](); } catch ( RuntimeException $error ) { check( 'nonce' === $error->getMessage(), 'Nonce enforced' ); }
$nonce = true;
add_option( 'exw_sensory_update_lock', time() );
check( is_wp_error( exw_sensory_update_run() ), 'Concurrent update refused' );
delete_option( 'exw_sensory_update_lock' );
$fail_id = 1119;
$result = exw_sensory_update_run();
check( is_wp_error( $result ) && str_contains( $result->get_error_message(), 'восстановлены' ), 'Partial failure rolls back' );
check( $posts == $before && ! get_option( 'exw_sensory_updated' ) && ! get_option( 'exw_sensory_update_lock' ), 'Posts and lock restored' );
foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $values ) check( $meta[ $id ][ $key ] === $values, 'Metadata restored: ' . $key );
check( true === exw_sensory_update_run(), 'Successful update' );
foreach ( array( 36 => 'publish', 289 => 'publish', 2006 => 'draft', 1119 => 'trash', 574 => 'trash' ) as $id => $status ) {
    check( get_post_status( $id ) === $status, 'Correct final status' );
    check( get_post_meta( $id, '_exw_sensory_backup', true )['post']['post_content'] === $before[$id]->post_content, 'Original content backed up' );
    check( get_permalink( $id ) === 'https://zenlib.example/ex/original-' . $id . '/', 'URL retained' );
}
check( get_post_meta( 36, 'favorite', true ) === '1' && get_post_meta( 289, 'ex_widget', true ) === 'cocoon', 'Widget and favorite updated' );
check( exw_history_supported( 36 ) && exw_history_supported( 289 ) && ! exw_history_supported( 2006 ), 'Published history scope' );
$after = serialize( array( $posts, $meta ) ); check( true === exw_sensory_update_run() && $after === serialize( array( $posts, $meta ) ), 'Repeated update is a no-op' );
foreach ( array( 'acf-export.json', 'acf_post_type_ex.json' ) as $file ) {
    $groups = json_decode( file_get_contents( dirname( __DIR__ ) . '/' . $file ), true, 512, JSON_THROW_ON_ERROR );
    $choices = array();
    $visit = function( $node ) use ( &$visit, &$choices ) { if ( ! is_array( $node ) ) return; if ( isset( $node['name'] ) && 'ex_widget' === $node['name'] ) $choices = $node['choices']; foreach ( $node as $value ) if ( is_array( $value ) ) $visit( $value ); };
    $visit( $groups ); check( isset( $choices['cocoon'], $choices['grounding'], $choices['anchors'] ), 'Both ACF exports include choices' );
}
$record['widget'] = 'anchors'; $record['mode'] = 'sequence';
check( false !== exw_history_validate( $record, 'anchors' ), 'Anchors sequence supported' );
$record['mode'] = 'pink'; check( false === exw_history_validate( $record, 'anchors' ), 'Anchors rejects other modes' );
check( count( exw_anchors_steps() ) === 7 && array_sum( array_column( exw_anchors_steps(), 'seconds' ) ) === 135, 'Unified sequence duration' );
foreach ( exw_anchors_sources() as $id ) {
    $posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text" \\ path</p>', 'post_excerpt' => 'Original', 'post_name' => 'original-' . $id );
    update_post_meta( $id, 'ex_widget', '' ); update_post_meta( $id, 'ex_about', 'Old anchors' );
}
update_post_meta( 44, 'favorite', '1' );
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_anchors_update_run() ), 'Anchors requires admin' ); $allowed = true;
$nonce = false;
try { $actions['admin_post_exw_anchors_update'](); } catch ( RuntimeException $error ) { check( 'nonce' === $error->getMessage(), 'Anchors nonce enforced' ); }
$nonce = true; add_option( 'exw_anchors_update_lock', time() );
check( is_wp_error( exw_anchors_update_run() ), 'Anchors concurrent update refused' ); delete_option( 'exw_anchors_update_lock' );
$fail_id = 44; $result = exw_anchors_update_run();
check( is_wp_error( $result ) && str_contains( $result->get_error_message(), 'восстановлены' ), 'Anchors partial failure rolls back' );
check( $posts == $before && ! get_option( 'exw_anchors_updated' ) && ! get_option( 'exw_anchors_update_lock' ), 'Anchors posts and lock restored' );
foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $values ) check( $meta[ $id ][ $key ] === $values, 'Anchors metadata restored: ' . $key );
check( true === exw_anchors_update_run(), 'Anchors update succeeds' );
foreach ( array( 211 => 'publish', 209 => 'draft', 44 => 'draft' ) as $id => $status ) {
    check( get_post_status( $id ) === $status, 'Anchors final status' );
    check( get_post_meta( $id, '_exw_anchors_backup', true )['post']['post_content'] === $before[$id]->post_content, 'Anchors original backed up' );
    check( get_permalink( $id ) === 'https://zenlib.example/ex/original-' . $id . '/', 'Anchors URL retained' );
}
check( get_post_meta( 211, 'favorite', true ) === '1' && exw_history_supported( 211 ) && ! exw_history_supported( 209 ), 'Anchors history and favorite' );
$after = serialize( array( $posts, $meta ) ); check( true === exw_anchors_update_run() && $after === serialize( array( $posts, $meta ) ), 'Anchors repeated update is a no-op' );
if ( in_array( '--render', $argv, true ) ) {
    foreach ( array( 'grounding', 'cocoon', 'anchors' ) as $widget ) {
        echo '<div class="exw exw--' . $widget . '" data-exw="' . $widget . '">';
        require dirname( __DIR__ ) . '/inc/ex-widgets/' . $widget . '/exw-' . $widget . '.php';
        echo '</div>';
    }
} else echo "PASS sensory validation, authorization, nonce, lock, rollback, backups, statuses, repeat and ACF exports\n";
