<?php
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ );
$filters = array();
$actions = array();
$posts = array();
$meta = array();
$queries = array();
function add_action( $name, $callback, $priority = 10, $args = 1 ) { $GLOBALS['actions'][ $name ][] = $callback; }
function add_filter( $name, $callback, $priority = 10, $args = 1 ) { $GLOBALS['filters'][ $name ] = $callback; }
function get_post_type( $id ) { return isset( $GLOBALS['posts'][ $id ] ) ? $GLOBALS['posts'][ $id ]['type'] : false; }
function get_post_meta( $id, $key, $single = true ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['meta'][ $id ] ) && array_key_exists( $key, $GLOBALS['meta'][ $id ] ); }
function update_meta_cache( $type, $ids ) {}
function get_posts( $args ) {
	$GLOBALS['queries'][] = $args;
	$ids = array();
	foreach ( $GLOBALS['posts'] as $id => $post ) {
		if ( $post['type'] === $args['post_type'] && $post['status'] === $args['post_status'] && ! $post['password'] && ! in_array( $id, $args['post__not_in'], true ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}
function get_the_ID() { return 1; }
function get_field( $name, $id ) { return ''; }
function get_the_content( $more = null, $strip = false, $id = 1 ) { return '<p>Инструкция</p>'; }
function the_content() { echo get_the_content(); }
function get_permalink( $id ) { return '/ex/' . $id . '/'; }
function get_the_title( $id ) { return $GLOBALS['posts'][ $id ]['title']; }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function wp_localize_script( ...$args ) { $GLOBALS['localized'][] = $args; }
function esc_url( $text ) { return esc_html( $text ); }
function wp_kses_post( $text ) { return $text; }
function current_user_can( $cap, $id ) { return false; }
function zl_ex_archive_url() { return '/ex/'; }
function zl_type_glyph( $id, $size ) { return '<svg></svg>'; }
function zl_card( $id ) { echo '<a class="item ex zl-cardx" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>'; }
function is_singular( $type ) { return 'ex' === $type; }
function get_theme_file_path( $file ) {
	if ( in_array( $file, $GLOBALS['missing_assets'] ?? array(), true ) ) {
		return __DIR__ . '/missing/' . $file;
	}
	return dirname( __DIR__ ) . '/' . $file;
}
function get_theme_file_uri( $file ) { return '/theme/' . $file; }
function wp_enqueue_style( ...$args ) { $GLOBALS['styles'][] = $args; }
function wp_enqueue_script( ...$args ) { $GLOBALS['scripts'][] = $args; }
function check( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
require dirname( __DIR__ ) . '/inc/zl-ex-page.php';

foreach ( range( 1, 10 ) as $id ) {
	$posts[ $id ] = array( 'type' => 'ex', 'status' => 'publish', 'password' => '', 'title' => 'Практика ' . $id );
}
$meta[1] = array( 'ex_goals' => array( 'calm', 'body' ), 'another' => array( 10 ) );
$meta[2] = array( 'ex_goals' => array( 'body' ) );
$meta[3] = array( 'ex_goals' => array( 'calm', 'body' ) );
$meta[4] = array( 'ex_goals' => array( 'focus' ) );
$meta[5] = array( 'ex_goals' => array( 'calm', 'body' ) );
$meta[6] = array( 'ex_goals' => array( 'calm' ) );
$meta[7] = array( 'ex_goals' => array( 'calm', 'body' ) );
$meta[8] = array( 'ex_goals' => array( 'calm', 'body' ) );
$meta[9] = array( 'ex_goals' => array( 'calm', 'body' ) );
$meta[10] = array( 'ex_goals' => array( 'focus' ) );
$posts[7]['status'] = 'private';
$posts[8]['status'] = 'draft';
$posts[9]['password'] = 'secret';
check( array( 3, 5, 2, 6 ) === zl_ex_related_ids( 1 ), 'Rank by shared goals, limit four, exclude self/private/drafts/passwords and ignore manual links' );
check( array( 3, 5, 2, 6 ) === zl_ex_related_ids( 1 ), 'Ties stay deterministic' );
$meta[1]['ex_goals'] = array();
$meta[1]['ex_widget'] = 'pmr';
$before = count( $queries );
check( array() === zl_ex_related_ids( 1 ) && count( $queries ) === $before, 'Explicit empty selection has no fallback or unrelated query' );
unset( $meta[1]['ex_goals'] );
check( array( 'body', 'calm', 'sleep' ) === zl_ex_goals( 1 ), 'Existing widgets have editable initial goals without database writes' );
unset( $meta[1]['ex_widget'] );
$meta[1]['tech_act'] = array( 'attention', 'kpd' );
check( array( 'focus', 'start' ) === zl_ex_goals( 1 ), 'Text practices have initial goals' );
$meta[1]['ex_goals'] = array( 'calm', 'bad', 'calm', array(), 42 );
check( array( 'calm' ) === zl_ex_goals( 1 ), 'Malformed and unknown goals are excluded' );
check( array( 'body' ) === $filters['acf/update_value/name=ex_goals']( array( 'body', 'invalid', 'body', false ) ), 'Saved choices are validated' );
$group = $filters['acf/load_field_group']( array( 'key' => 'group_681a5d667af48', 'location' => array() ) );
check( 'post' === $group['location'][0][0]['value'], 'Manual relationship fields remain available only to articles' );
$other = array( 'key' => 'other', 'location' => array( 'unchanged' ) );
check( $other === $filters['acf/load_field_group']( $other ), 'Other ACF groups are untouched' );
$acf = json_decode( file_get_contents( dirname( __DIR__ ) . '/acf-export.json' ), true );
$page_groups = array_values( array_filter( $acf, function ( $group ) { return 'group_zl_ex_page' === $group['key']; } ) );
check( count( $page_groups ) === 1 && zl_ex_page_fields() === $page_groups[0], 'Export matches runtime fields' );

ob_start(); zl_ex_panels( 'body-map' ); $html = ob_get_clean();
check( 3 === substr_count( $html, '<details ' ), 'Panels appear in one stack' );
check( strpos( $html, 'О практике' ) < strpos( $html, 'История прохождений' ) && strpos( $html, 'История прохождений' ) < strpos( $html, 'Похожие практики' ), 'Panel order' );
check( 1 === substr_count( $html, ' data-history' . '>' ), 'One history root remains inside the widget' );
check( false === strpos( $html, '<details open' ), 'Panels start closed' );
$posts[3]['title'] = '<script>alert(1)</script>';
ob_start(); zl_ex_panels(); $html = ob_get_clean();
check( false === strpos( $html, '<script>' ) && false !== strpos( $html, '&lt;script&gt;' ), 'Related titles are escaped' );
check( false === strpos( $html, 'data-history' ) && false === strpos( $html, 'История прохождений' ), 'Unsupported practices have no history panel' );
check( false !== strpos( $html, 'post_list zl-ex-related' ) && false !== strpos( $html, 'item ex zl-cardx' ), 'Related practices use the shared archive card renderer' );
check( false === strpos( $html, '<p>Инструкция</p>' ), 'Text instruction is not repeated under About' );
ob_start(); zl_ex_head( 1 ); $head = ob_get_clean();
check( false === strpos( $head, 'zl-tags' ) && false === strpos( $head, 'the_category' ) && false === strpos( $head, 'zl-single__edit' ), 'Head omits tags/categories and edit link for users without rights' );
foreach ( array( array(), array( 'js/zl-ex-page.js' ), array( 'css/zl-ex-page.css', 'js/zl-ex-page.js' ) ) as $missing_assets ) {
	$styles = array(); $scripts = array();
	$actions['wp_enqueue_scripts'][0]();
	check( count( $scripts ) === ( in_array( 'js/zl-ex-page.js', $missing_assets, true ) ? 0 : 1 ), 'Missing JavaScript is not enqueued or passed to filemtime' );
	check( count( $styles ) === ( in_array( 'css/zl-ex-page.css', $missing_assets, true ) ? 0 : 1 ), 'Missing CSS is not enqueued or passed to filemtime' );
}
foreach ( array( 'thought-analysis', 'three-scenarios' ) as $widget ) {
 ob_start(); zl_ex_panels( $widget ); $html = ob_get_clean();
 check( false === strpos( $html, 'О практике' ), 'No about panel for ' . $widget );
 check( str_contains( $html, 'История прохождений' ), 'History panel retained for ' . $widget );
}
echo "PASS goal ranking, scope, initial values, explicit empty choice, ACF exports, accordion structure, archive cards, history visibility and missing assets\n";

