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
function is_wp_error( $value ) { return false; }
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
require dirname( __DIR__ ) . '/inc/ex-widgets/breath/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/breath/merge.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
foreach ( exw_breath_sources() as $key => $id ) {
	$posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 'publish', 'post_title' => $key, 'post_content' => '<p>Original "text" \\ path</p>', 'post_excerpt' => 'Original', 'post_name' => 'original-' . $id );
	update_post_meta( $id, 'favorite', '32' == $id ? '1' : '0' );
}
if ( in_array( '--render', $argv, true ) ) {
	echo '<div class="exw exw--breath" data-exw="breath">';
	require dirname( __DIR__ ) . '/inc/ex-widgets/breath/exw-breath.php';
	echo '<p data-br-summary></p></div>';
	exit;
}
$patterns = exw_breath_patterns();
check( count( $patterns ) === 8 && $patterns['box']['count'] === '4–4–4–4' && $patterns['sigh']['count'] === '2–1–7', 'Eight patterns and distinct double inhale' );
foreach ( $patterns as $pattern ) {
	check( ! empty( $pattern['purposes'] ) && ! array_diff( $pattern['purposes'], array_keys( exw_breath_purposes() ) ), 'Every technique has known purposes' );
}
check( array_column( $patterns['sigh']['seq'], 0 ) === array( 'in', 'in2', 'out' ), 'Double inhale has no intervening pause or exhale' );
update_post_meta( 693, 'ex_breath_patterns', array( 'long' => array( 'timing' => array( 30, 30, 30, 30 ), 'cycles' => 60 ) ) );
check( exw_breath_patterns()['long']['target'] === 3600, 'Edited targets fit history validator' );
update_post_meta( 693, 'ex_breath_patterns', array( 'long' => array( 'timing' => array( 'bad', 0, 6, 0 ), 'cycles' => 60 ) ) );
check( exw_breath_patterns()['long']['timing'] === array( 4, 0, 6, 0 ), 'Malformed timing falls back' );
delete_post_meta( 693, 'ex_breath_patterns' );
$record = array( 'schema' => 1, 'widget' => 'breath', 'mode' => 'box', 'started' => time() - 140, 'ended' => time(), 'duration' => 112, 'target' => 112, 'completed' => true, 'visual' => 'geometry', 'private_extra' => 'removed' );
check( ! isset( exw_history_validate( $record, 'breath' )['private_extra'] ), 'History dispatch filters unused payload keys' );
foreach ( array( array( 'mode', 'unknown' ), array( 'completed', 1 ), array( 'duration', '112' ), array( 'duration', 113 ), array( 'visual', 'other' ), array( 'target', 7200 ), array( 'ended', time() + 1000 ), array( 'started', time() ), array( 'duration', 111 ) ) as $bad ) {
	$raw = $record; $raw[ $bad[0] ] = $bad[1]; check( false === exw_breath_validate( $raw ), 'Reject invalid ' . $bad[0] );
}
$record['completed'] = false; $record['duration'] = 37;
check( exw_breath_validate( $record )['duration'] === 37, 'Early finish preserves active duration' );
check( '' === exw_breath_url( 'box' ), 'Link helper does not expose unmerged widget' );
update_post_meta( 693, 'ex_widget', 'breath' );
check( str_ends_with( exw_breath_url( 'box' ), '#breath=box' ) && '' === exw_breath_url( 'constructor' ), 'Direct links validate mode' );
foreach ( array( 'acf-export.json', 'acf_post_type_ex.json' ) as $file ) {
	$groups = json_decode( file_get_contents( dirname( __DIR__ ) . '/' . $file ), true, 512, JSON_THROW_ON_ERROR );
	$group = array_values( array_filter( $groups, function ( $g ) { return 'group_exw_breath' === $g['key']; } ) );
	check( count( $group ) === 1 && $group[0]['fields'][0]['choices'] === exw_breath_choices(), 'ACF schema matches registered technique choices' );
}
$nonce = true;
$merge = $actions['admin_post_exw_breath_merge'];
$allowed = false;
try { $merge(); } catch ( RuntimeException $e ) { check( str_contains( $e->getMessage(), 'прав' ), 'Authorization enforced' ); }
$allowed = true; $nonce = false;
try { $merge(); } catch ( RuntimeException $e ) { check( 'nonce' === $e->getMessage(), 'Nonce enforced' ); }
$nonce = true;
$before_posts = unserialize( serialize( $posts ) ); $before_meta = $meta;
$fail_id = 702;
try { $merge(); } catch ( RuntimeException $e ) { check( str_contains( $e->getMessage(), 'восстановлены' ), 'Partial draft failure rolls back' ); }
check( $posts == $before_posts && ! get_option( 'exw_breath_merged' ) && ! get_option( 'exw_breath_merge_lock' ), 'Failure restores all posts and releases lock' );
foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $values ) check( $meta[ $id ][ $key ] === $values, 'Original field restored: ' . $key );
$before_url = get_permalink( 693 );
try { $merge(); } catch ( RuntimeException $e ) { check( str_starts_with( $e->getMessage(), 'redirect:' ), 'Success returns to Tools' ); }
check( get_option( 'exw_breath_merged' ) && get_permalink( 693 ) === $before_url && 'Дыхание' === $posts[693]->post_title, 'Merge preserves primary ID and URL' );
check( exw_breath_patterns()['long']['cycles'] === 42 && exw_breath_patterns()['sigh']['count'] === '2–1–7', 'Merge captures current fields and approved sigh' );
check( '1' === get_post_meta( 693, 'favorite', true ), 'Favorite retained from any source' );
foreach ( exw_breath_sources() as $id ) {
	check( get_post_status( $id ) === ( 693 === $id ? 'publish' : 'draft' ), 'Only primary remains published' );
	check( get_post_meta( $id, '_exw_breath_backup', true )['post']['post_content'] === $before_posts[ $id ]->post_content, 'Backup retains escaped original text' );
}
$after = serialize( array( $posts, $meta ) );
try { $merge(); } catch ( RuntimeException $e ) {}
check( serialize( array( $posts, $meta ) ) === $after, 'Repeated merge makes no changes' );
$wpdb = new class {
	public $posts = 'wp_posts'; public $postmeta = 'wp_postmeta'; public $args;
	function prepare( $sql, ...$args ) { $this->args = $args; check( str_contains( $sql, "p.post_status = 'private'" ) && str_contains( $sql, 'p.post_author = %d' ) && str_contains( $sql, 'p.post_parent = %d' ), 'Stats scoped to account and practice' ); return $sql; }
	function get_results( $sql ) { return array( (object) array( 'post_date_gmt' => gmdate( 'Y-m-d H:i:s' ), 'duration' => 112, 'completed' => '1' ), (object) array( 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 86400 ), 'duration' => 60, 'completed' => '1' ), (object) array( 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 86400 ), 'duration' => 25, 'completed' => '0' ) ); }
};
check( exw_breath_history_stats( 693, 7 ) === array( 'duration' => 197, 'completed' => 2, 'streak' => 2 ) && $wpdb->args === array( 693, 7 ), 'Stats include early active time and count completed-day streak' );
echo "PASS patterns, payload validation, direct links, ACF parity, authorization, merge rollback, backups, idempotence and private stats\n";
