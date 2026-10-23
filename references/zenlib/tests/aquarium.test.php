<?php
define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
function check( $value, $message ) {
	if ( ! $value ) {
		throw new RuntimeException( $message );
	}
}
function add_action( $name, $callback ) {}
class WP_Error {
	public function __construct( public $code, public $message ) {}
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function current_user_can( $cap, $id = 0 ) { return $GLOBALS['permission']; }
function get_post( $id ) { return 1968 === $id ? $GLOBALS['post'] : null; }
function get_permalink( $id ) { return 'https://example.test/ex/' . get_post( $id )->post_name . '/'; }
function wp_slash( $value ) { return $value; }
function wp_generate_uuid4() { return (string) ++$GLOBALS['uuid']; }
function get_option( $key ) { return $GLOBALS['options'][ $key ] ?? false; }
function add_option( $key, $value, $deprecated = '', $autoload = false ) {
	if ( isset( $GLOBALS['options'][ $key ] ) ) { return false; }
	$GLOBALS['options'][ $key ] = $value;
	return true;
}
function update_option( $key, $value, $autoload = false ) { $GLOBALS['options'][ $key ] = $value; }
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); }
function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['meta'][ $key ] ); }
function get_post_meta( $id, $key, $single = false ) {
	$values = $GLOBALS['meta'][ $key ] ?? array();
	return $single ? ( $values[0] ?? '' ) : $values;
}
function add_post_meta( $id, $key, $value, $unique = false ) {
	if ( $unique && isset( $GLOBALS['meta'][ $key ] ) ) { return false; }
	$GLOBALS['meta'][ $key ][] = $value;
	return true;
}
function update_post_meta( $id, $key, $value ) {
	if ( $GLOBALS['fail'] === $key ) { $GLOBALS['fail'] = ''; return false; }
	$GLOBALS['meta'][ $key ] = array( $value );
	return true;
}
function delete_post_meta( $id, $key ) { unset( $GLOBALS['meta'][ $key ] ); }
function wp_update_post( $data, $error = false ) {
	if ( 'post' === $GLOBALS['fail'] ) { $GLOBALS['fail'] = ''; return new WP_Error( 'fail', 'failed' ); }
	foreach ( $data as $key => $value ) { if ( 'ID' !== $key ) { $GLOBALS['post']->$key = $value; } }
	return 1968;
}
function reset_fixture() {
	$GLOBALS['post'] = (object) array( 'post_type' => 'ex', 'post_status' => 'publish', 'post_name' => 'banka-s-blestkami', 'post_title' => 'Банка', 'post_content' => 'original' );
	$GLOBALS['meta'] = array( 'ex_widget' => array( 'glitter-jar' ), 'small_text' => array( 'old' ), 'favorite' => array( '42' ) );
	$GLOBALS['options'] = array(); $GLOBALS['permission'] = true; $GLOBALS['fail'] = ''; $GLOBALS['uuid'] = 0;
}
require __DIR__ . '/../inc/ex-widgets/glitter-jar/data.php';
require __DIR__ . '/../inc/ex-widgets/glitter-jar/update.php';
$valid = array( 'schema' => 1, 'widget' => 'glitter-jar', 'started' => time() - 60, 'ended' => time(), 'duration' => 30, 'state' => array( 'shakes' => 2, 'note' => 'Тихо' ) );
check( $valid === exw_aquarium_validate( $valid ), 'Valid payload' );
foreach ( array( 'duration' => 61, 'schema' => 2, 'widget' => 'shake', 'started' => '123', 'ended' => time() + 301 ) as $key => $value ) {
	$bad = $valid; $bad[ $key ] = $value; check( false === exw_aquarium_validate( $bad ), $key );
}
foreach ( array( array( 'shakes' => -1, 'note' => '' ), array( 'shakes' => 10001, 'note' => '' ), array( 'shakes' => 1.5, 'note' => '' ), array( 'shakes' => 1, 'note' => str_repeat( 'я', 501 ) ), array( 'shakes' => 1, 'note' => array() ), array( 'shakes' => 1, 'note' => '', 'owner' => 42 ) ) as $state ) {
	$bad = $valid; $bad['state'] = $state; check( false === exw_aquarium_validate( $bad ), 'Bad state' );
}
$bad = $valid; $bad['author'] = 1; check( false === exw_aquarium_validate( $bad ), 'Client author' );
reset_fixture(); $GLOBALS['permission'] = false; check( is_wp_error( exw_aquarium_update_run() ), 'Rights' );
reset_fixture(); $GLOBALS['post']->post_name = 'other'; check( is_wp_error( exw_aquarium_update_run() ), 'Wrong source' );
reset_fixture(); $GLOBALS['options']['exw_aquarium_update_lock'] = 1; check( is_wp_error( exw_aquarium_update_run() ), 'Concurrent run' );
foreach ( array( 'post', 'small_text', 'ex_about', '_ex_about' ) as $failure ) {
	reset_fixture(); $GLOBALS['fail'] = $failure;
	check( is_wp_error( exw_aquarium_update_run() ), 'Expected failure: ' . $failure );
	check( 'Банка' === $GLOBALS['post']->post_title && 'original' === $GLOBALS['post']->post_content, 'Restore post' );
	check( 'old' === get_post_meta( 1968, 'small_text', true ) && ! metadata_exists( 'post', 1968, 'ex_about' ), 'Restore fields' );
	check( ! get_option( 'exw_aquarium_update_lock' ) && ! get_option( 'exw_aquarium_updated' ), 'Retry allowed' );
	check( true === exw_aquarium_update_run(), 'Retry' );
}
reset_fixture(); check( true === exw_aquarium_update_run(), 'Update' );
check( 'Аквариум' === $GLOBALS['post']->post_title && 'banka-s-blestkami' === $GLOBALS['post']->post_name, 'Title and URL' );
check( '42' === get_post_meta( 1968, 'favorite', true ), 'Favorite preserved' );
check( 'original' === get_post_meta( 1968, '_exw_aquarium_backup', true )['post']['post_content'], 'Backup' );
check( true === exw_aquarium_update_run(), 'Idempotent repeat' );
echo "aquarium PHP: schema, bounds, Unicode, rights, source, lock, backup, rollback, retry and ID/URL/favorite preservation passed\n";
