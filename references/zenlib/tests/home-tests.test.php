<?php
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ );
$queries = $primed = $meta = $posts = array();
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
function get_posts( $args ) {
	check( ! isset( $args['meta_query'] ) && ! isset( $args['meta_key'] ), 'No metadata joins in the home query' );
	check( 'menu_order title' === $args['orderby'] && 'ASC' === $args['order'], 'Existing card order retained' );
	check( 'ids' === $args['fields'] && -1 === $args['posts_per_page'], 'All candidate IDs loaded' );
	$GLOBALS['queries'][] = $args;
	return array_values( array_filter( array_keys( $GLOBALS['posts'] ), static function ( $id ) use ( $args ) {
		$post = $GLOBALS['posts'][ $id ];
		return $post['type'] === $args['post_type'] && $post['status'] === $args['post_status'];
	} ) );
}
function update_meta_cache( $type, $ids ) {
	check( 'post' === $type, 'Post metadata cache used' );
	$GLOBALS['primed'] = $ids;
}
function get_post_meta( $id, $key, $single ) {
	check( in_array( $id, $GLOBALS['primed'], true ), 'Metadata primed before filtering' );
	return $GLOBALS['meta'][ $id ][ $key ] ?? '';
}
require dirname( __DIR__ ) . '/inc/zl-design.php';
$cases = array(
	array( 'test', 'grounding', true ),
	array( 'technique', 'depression', false ),
	array( '', 'depression', true ),
	array( null, 'checkup', true ),
	array( null, 'needs', true ),
	array( null, 'emotion-wheel', true ),
	array( '', 'grounding', false ),
	array( 'unknown', 'depression', false ),
	array( null, 'grounding', false ),
);
$expected = array();
foreach ( $cases as $index => $case ) {
	$id = $index + 1;
	$posts[ $id ] = array( 'type' => 'ex', 'status' => 'publish' );
	$meta[ $id ] = array( 'ex_widget' => $case[1] );
	if ( null !== $case[0] ) $meta[ $id ]['ex_kind'] = $case[0];
	if ( $case[2] ) $expected[] = $id;
}
$posts[10] = array( 'type' => 'ex', 'status' => 'draft' );
$posts[11] = array( 'type' => 'post', 'status' => 'publish' );
$meta[10] = $meta[11] = array( 'ex_kind' => 'test' );
check( zl_home_tests() === $expected, 'Explicit choice, fallback, publication and order preserved' );
check( count( $queries ) === 1 && $primed === range( 1, 9 ), 'One post query and one batch metadata load' );
$posts = array();
check( array() === zl_home_tests(), 'Empty catalogue supported' );
echo "Home tests PHP: no metadata joins, batch cache, explicit type, default widgets, publication, order and empty catalogue passed.\n";
