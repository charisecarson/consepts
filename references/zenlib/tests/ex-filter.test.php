<?php
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ );
$hooks = array();
$meta = array(
	11 => array( 'stinky' => '0', 'favorite' => '1', 'state' => array( 'mania', 'insomnia' ), 'tech_act' => array( 'calmness' ), 'teh_type' => array( 'breath' ) ),
	12 => array( 'stinky' => '1', 'favorite' => '4', 'state' => array( 'insomnia' ), 'tech_act' => array( 'relax' ), 'teh_type' => array( 'body' ), 'ex_kind' => 'test', 'ex_shelves' => array( 'body', 'observe' ) ),
	13 => array( 'favorite' => '2', 'state' => array( 'mania' ), 'tech_act' => array( 'relax' ), 'teh_type' => array( 'breath' ) ),
	14 => array(),
);
function add_action( $name, $callback, $priority = 10 ) { global $hooks; $hooks[ $name ] = $callback; }
function wp_unslash( $value ) { return is_array( $value ) ? array_map( 'wp_unslash', $value ) : stripslashes( $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
function zl_choice_labels( $name ) {
	return array(
		'state' => array( 'mania' => 'Мания', 'insomnia' => 'Бессонница' ),
		'tech_act' => array( 'relax' => 'Расслабление', 'calmness' => 'Спокойствие' ),
		'teh_type' => array( 'breath' => 'Дыхание', 'body' => 'Тело' ),
	)[ $name ];
}
function check( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
function get_posts( $args ) {
	check( 'ex' === $args['post_type'] && 'publish' === $args['post_status'], 'Catalog must request published ex only' );
	return array( 11, 12, 13, 14 );
}
function update_meta_cache( $type, $ids ) {}
function get_post_meta( $id, $name, $single ) { global $meta; return $meta[ $id ][ $name ] ?? ''; }
function is_admin() { return false; }
function zl_ex_archive_url() { return 'https://example.test/ex/'; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function checked( $value, $current = true ) { if ( $value == $current ) { echo 'checked="checked"'; } }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
function add_filter( $name, $callback, $priority = 10, $args = 1 ) {}
function metadata_exists( $type, $id, $key ) { global $meta; return array_key_exists( $key, $meta[ $id ] ?? array() ); }
function zl_ex_kind( $id ) { return 'test' === get_post_meta( $id, 'ex_kind', true ) ? 'test' : 'technique'; }
function zl_ex_goals( $id ) { return array( 'calm' ); }
function zl_ex_goal_choices() { return array( 'calm' => 'Снизить напряжение' ); }
function get_permalink( $id ) { return '/ex/' . $id; }
function get_the_title( $id ) { return 'Упражнение ' . $id; }
function zl_card_text( $id ) { return '<p>Описание</p>'; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
require dirname( __DIR__ ) . '/inc/zl-search.php';
$values = zl_ex_filter_values( array( 'zl_state' => array( 'mania', 'insomnia', 'mania', 'injection', array( 'mania' ) ), 'zl_page' => array( 2 ), 'zl_search' => array( 'unsafe' ), 'zl_favorite' => array( '1' ) ) );
check( array( 'mania', 'insomnia' ) === $values['state'], 'Reject unknown and nested choices; deduplicate' );
check( 1 === $values['page'] && '' === $values['search'] && false === $values['favorite'], 'Reject malformed scalars' );
check( array( 12, 11, 13, 14 ) === zl_ex_filter_query_args( zl_ex_filter_values( array() ) )['post__in'], 'Pinned first, favorites next, missing metadata included' );
$args = zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_state' => array( 'mania', 'insomnia' ), 'zl_tech_act' => 'relax' ) ) );
check( array( 12, 13 ) === $args['post__in'], 'OR within group, AND between groups' );
check( array( 11 ) === zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_favorite' => '1' ) ) )['post__in'], 'Only favorite=1' );
check( array( 0 ) === zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_state' => 'mania', 'zl_teh_type' => 'body' ) ) )['post__in'], 'Empty match must not become all posts' );
$search = zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_search' => '<b>дыхание</b>', 'zl_page' => '2', 'post_type' => 'diary', 'post_status' => 'private' ) ) );
check( 'дыхание' === $search['s'] && 2 === $search['paged'] && 30 === $search['posts_per_page'], 'Sanitized search and pagination' );
check( 'ex' === $search['post_type'] && 'publish' === $search['post_status'], 'Request cannot override post type or status' );
class QueryFixture {
	public $args = array();
	public $max_num_pages = 3;
	private $main;
	private $archive;
	function __construct( $main, $archive ) { $this->main = $main; $this->archive = $archive; }
	function is_main_query() { return $this->main; }
	function is_post_type_archive( $type ) { return $this->archive; }
	function set( $key, $value ) { $this->args[ $key ] = $value; }
}
$_GET = array( 'zl_state' => 'mania' );
$q = new QueryFixture( true, true );
$hooks['pre_get_posts']( $q );
check( array( 11, 13 ) === $q->args['post__in'], 'Initial archive shares filtering with AJAX' );
foreach ( array( array( false, true ), array( true, false ) ) as $flags ) {
	$q = new QueryFixture( ...$flags );
	$hooks['pre_get_posts']( $q );
	check( array() === $q->args, 'Other queries remain untouched' );
}
$values = zl_ex_filter_values( array( 'zl_state' => 'mania', 'zl_search' => 'дыхание', 'zl_favorite' => '1' ) );
ob_start();
zl_ex_filter_pagination( new QueryFixture( true, true ), $values );
$html = ob_get_clean();
check( false !== strpos( $html, 'data-ex-more="2"' ) && false !== strpos( $html, 'zl_state' ) && false !== strpos( $html, 'zl_favorite' ), 'Next page preserves filters' );
ob_start();
zl_ex_filter_form( $values );
$form = ob_get_clean();
check( false !== strpos( $form, 'checked="checked"' ) && false !== strpos( $form, 'data-ex-reset' ) && false !== strpos( $form, 'name="zl_shelf"' ) && false === strpos( $form, 'Только избранные' ) && false !== strpos( $form, 'data-ex-panel-toggle' ), 'Form restores selection, shelves, filter panel and reset link' );
echo "PASS validation, published-only scope, AND/OR, favorites, sort, missing metadata, search, archive hook, pagination and form\n";

class WP_Query extends QueryFixture {
 public $found_posts = 1;
 private $pending = true;
 function __construct( $args ) { parent::__construct( false, false ); $this->args = $args; $this->max_num_pages = 1; }
 function have_posts() { return $this->pending; }
 function the_post() { $this->pending = false; }
}
function get_the_ID() { return 11; }
function zl_card( $id ) { echo '<a data-id="' . (int) $id . '">Упражнение</a>'; }
function wp_reset_postdata() { $GLOBALS['reset_done'] = true; }
function wp_send_json_success( $data ) { $GLOBALS['response'] = $data; }
$_GET = array( 'zl_favorite' => '1' );
zl_ex_filter_ajax();
check( 1 === $response['total'] && 1 === $response['page'] && '' === $response['pagination'] && false !== strpos( $response['cards'], '/ex/11' ) && $reset_done, 'AJAX returns cards, total, page and resets post data' );
echo "PASS AJAX rendering and post data cleanup\n";


check( 'all' === zl_ex_filter_values( array( 'zl_shelf' => array( 'body' ) ) )['shelf'], 'Reject nested shelf' );
check( 'all' === zl_ex_filter_values( array( 'zl_shelf' => 'unknown' ) )['shelf'], 'Reject unknown shelf' );
check( array( 12 ) === zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_shelf' => 'tests' ) ) )['post__in'], 'Tests shelf selects test kind' );
check( array( 11 ) === zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_shelf' => 'favorite' ) ) )['post__in'], 'Favorite shelf selects existing favorites' );
check( array( 12 ) === zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_shelf' => 'body' ) ) )['post__in'], 'Manual shelf is respected' );
check( array( 11, 13 ) === zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_shelf' => 'breath', 'zl_state' => 'mania' ) ) )['post__in'], 'Shelf intersects detailed filters' );
check( array( 0 ) === zl_ex_filter_query_args( zl_ex_filter_values( array( 'zl_shelf' => 'tests', 'zl_state' => 'mania' ) ) )['post__in'], 'Empty shelf intersection stays empty' );
$meta[15] = array( 'ex_shelves' => array() );
check( array() === zl_ex_post_shelves( 15 ), 'Explicit empty shelf selection stays empty' );
check( in_array( 'breath', zl_ex_post_shelves( 11 ), true ), 'Legacy metadata supplies defaults without writes' );
check( 'moon' === ( function () { $GLOBALS['meta'][16] = array( 'ex_widget' => 'bedtime-unload' ); return zl_ex_post_illustration( 16 ); } )(), 'Widget chooses its illustration' );
$GLOBALS['meta'][16]['ex_illustration'] = 'plant';
check( 'plant' === zl_ex_post_illustration( 16 ), 'Manual illustration overrides default' );
foreach ( zl_ex_illustration_choices() as $key => $label ) {
 check( false !== strpos( zl_ex_illustration( $key ), 'viewBox="0 0 64 64"' ), 'Every illustration renders an SVG' );
}
ob_start(); zl_ex_filter_pagination( new QueryFixture( true, true ), zl_ex_filter_values( array( 'zl_shelf' => 'body' ) ) ); $next = ob_get_clean();
check( false !== strpos( $next, 'zl_shelf=body' ), 'Next page preserves shelf' );
echo "PASS shelves, defaults, manual overrides, test/favorite selection, filter intersections, illustrations and shelf pagination\n";

$export = json_decode( file_get_contents( dirname( __DIR__ ) . '/acf-export.json' ), true );
$catalog_groups = array_values( array_filter( $export, function ( $group ) { return 'group_zl_ex_catalog' === $group['key']; } ) );
check( count( $catalog_groups ) === 1 && zl_ex_catalog_fields() === $catalog_groups[0], 'Catalog ACF export matches registered fields' );
echo "PASS catalog ACF export\n";
