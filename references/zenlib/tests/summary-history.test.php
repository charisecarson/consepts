<?php
error_reporting( E_ALL );
define( 'ABSPATH', '/theme/' );
define( 'DAY_IN_SECONDS', 86400 );
$actions = array(); $user = 42; $logged = true; $nonce_ok = true; $can = true; $selection = array( '_exw_summary_214' => array( '1' ), '_exw_summary_693' => array( '1' ) );
function add_action( $name, $fn, ...$rest ) { global $actions; $actions[ $name ] = $fn; }
function add_filter( ...$args ) {}
function get_theme_file_path( $path ) { return '/theme/' . $path; }
function is_user_logged_in() { global $logged; return $logged; }
function current_user_can( ...$args ) { global $can; return $can; }
function get_current_user_id() { global $user; return $user; }
function check_ajax_referer( ...$args ) { global $nonce_ok; return $nonce_ok; }
function nocache_headers() {}
function wp_create_nonce( $key ) { return 'fresh'; }
function absint( $value ) { return abs( (int) $value ); }
function wp_timezone() { return new DateTimeZone( 'Asia/Singapore' ); }
function wp_date( $format, $stamp = null ) { return ( new DateTimeImmutable( '@' . ( $stamp ?? time() ) ) )->setTimezone( wp_timezone() )->format( $format ); }
class Reply extends Exception { public $data; public $status; public function __construct( $data, $status ) { $this->data = $data; $this->status = $status; } }
function wp_send_json_success( $data ) { throw new Reply( $data, 200 ); }
function wp_send_json_error( $data, $status = 400 ) { throw new Reply( $data, $status ); }
function get_post( $id ) { global $wpdb; return $wpdb->db->query( 'SELECT * FROM posts WHERE ID=' . (int) $id )->fetch( PDO::FETCH_OBJ ); }
function get_post_type( $id ) { $p = get_post( $id ); return $p ? $p->post_type : false; }
function get_post_status( $id ) { $p = get_post( $id ); return $p ? $p->post_status : false; }
function get_post_meta( $id, $key, $single = true ) { global $wpdb; $s = $wpdb->db->prepare( 'SELECT meta_value FROM postmeta WHERE post_id=? AND meta_key=? ORDER BY meta_id DESC LIMIT 1' ); $s->execute( array( $id, $key ) ); return $s->fetchColumn() ?: ''; }
function get_user_meta( $id, $key = '', $single = false ) { global $selection; return $key ? ( $selection[ $key ][0] ?? '' ) : $selection; }
function get_posts( $args ) { global $wpdb; return $wpdb->get_results( "SELECT * FROM posts WHERE post_type='ex' AND post_status='publish' ORDER BY post_title ASC, ID ASC" ); }
function get_the_title( $post ) { return $post->post_title; }
function get_permalink( $post ) { return '/ex/' . $post->ID . '/'; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
class Db {
 public $db, $posts = 'posts', $postmeta = 'postmeta', $last = '';
 public function __construct() { $this->db = new PDO( 'sqlite::memory:' ); $this->db->exec( 'CREATE TABLE posts (ID INTEGER PRIMARY KEY, post_type TEXT, post_status TEXT, post_author INTEGER, post_parent INTEGER, post_title TEXT, post_content TEXT, post_date_gmt TEXT); CREATE TABLE postmeta (meta_id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER, meta_key TEXT, meta_value TEXT)' ); }
 public function prepare( $sql, ...$args ) { $i = 0; return preg_replace_callback( '/%[ds]/', function ( $m ) use ( $args, &$i ) { $v = $args[ $i++ ]; return '%d' === $m[0] ? (string) (int) $v : $this->db->quote( $v ); }, $sql ); }
 public function get_results( $sql ) { $this->last = $sql; return $this->db->query( $sql )->fetchAll( PDO::FETCH_OBJ ); }
}
$wpdb = new Db();
class WP_Query {
 public $posts = array(), $max_num_pages = 0, $found_posts = 0;
 public function __construct( $args ) {
  global $wpdb;
  $sql = "SELECT * FROM posts WHERE post_type='ex_session' AND post_status='private' AND post_author=" . $args['author'] . ' AND post_parent IN (' . implode( ',', $args['post_parent__in'] ) . ')';
  if ( isset( $args['date_query'] ) ) { $range = $args['date_query'][0]; $sql .= $wpdb->prepare( ' AND post_date_gmt >= %s AND post_date_gmt <= %s', $range['after'], $range['before'] ); }
  $rows = $wpdb->get_results( $sql . ' ORDER BY post_date_gmt DESC, ID DESC' ); $this->found_posts = count( $rows ); $this->max_num_pages = (int) ceil( count( $rows ) / $args['posts_per_page'] ); $this->posts = array_slice( $rows, ( $args['paged'] - 1 ) * $args['posts_per_page'], $args['posts_per_page'] );
 }
}
function insert_post( $id, $type, $status, $author, $parent, $title, $data, $date ) { global $wpdb; $s = $wpdb->db->prepare( 'INSERT INTO posts VALUES (?,?,?,?,?,?,?,?)' ); $s->execute( array( $id, $type, $status, $author, $parent, $title, json_encode( $data ), $date ) ); }
function meta( $id, $key, $value ) { global $wpdb; $s = $wpdb->db->prepare( 'INSERT INTO postmeta(post_id,meta_key,meta_value) VALUES(?,?,?)' ); $s->execute( array( $id, $key, $value ) ); }
function ok( $value, $message ) { if ( ! $value ) { throw new Exception( $message ); } echo 'PASS ' . $message . "\n"; }
function call_action( $name, $input ) { global $actions; $_POST = $input; try { $actions[ 'wp_ajax_' . $name ](); } catch ( Reply $r ) { return $r; } throw new Exception( 'Missing reply' ); }
require '/theme/inc/ex-widgets/body-map/data.php';
require '/theme/inc/ex-widgets/needs/data.php';
require '/theme/inc/ex-widgets/breath/data.php';
require '/theme/inc/ex-widgets/history.php';
insert_post( 214, 'ex', 'publish', 1, 0, 'Карта тела', array(), '' ); meta( 214, 'ex_widget', 'body-map' );
insert_post( 693, 'ex', 'publish', 1, 0, 'Дыхание', array(), '' ); meta( 693, 'ex_widget', 'breath' );
insert_post( 500, 'ex', 'draft', 1, 0, 'Черновик', array(), '' ); meta( 500, 'ex_widget', 'body-map' );
$base = ( new DateTimeImmutable( 'today', wp_timezone() ) )->modify( '-2 days' );
$stamp = $base->getTimestamp();
$body = array( 'schema' => 1, 'widget' => 'body-map', 'mode' => 'free', 'started' => $stamp - 60, 'ended' => $stamp, 'state' => array( 'head' => 'heavy' ) );
foreach ( array( 1, 2, 3, 4, 5, 6 ) as $id ) {
 $data = $body; $data['started'] += $id * 60; $data['ended'] += $id * 60;
 insert_post( $id, 'ex_session', 4 === $id ? 'trash' : 'private', 3 === $id ? 43 : 42, 6 === $id ? 500 : 214, 'Прохождение', $data, gmdate( 'Y-m-d H:i:s', $data['ended'] ) );
 meta( $id, '_exw_widget', 5 === $id ? 'breath' : 'body-map' ); meta( $id, '_exw_duration', 60 ); meta( $id, '_exw_sid', 'id-' . $id );
}
$late = $stamp + 86400 - 1;
insert_post( 7, 'ex_session', 'private', 42, 693, 'Раннее дыхание', array(), gmdate( 'Y-m-d H:i:s', $late ) ); meta( 7, '_exw_widget', 'breath' ); meta( 7, '_exw_duration', 30 ); meta( 7, '_exw_completed', '0' );
insert_post( 8, 'ex_session', 'private', 42, 693, 'Дыхание', array(), gmdate( 'Y-m-d H:i:s', $late + 1 ) ); meta( 8, '_exw_widget', 'breath' ); meta( 8, '_exw_duration', 90 ); meta( 8, '_exw_completed', '1' );
$catalog = zl_history_catalog(); ok( 2 === count( $catalog ) && $catalog[0]['selected'], 'catalog excludes unpublished cards and reads separate selection' );
$range = zl_history_range( array( 'period' => 'custom', 'from' => $base->format( 'Y-m-d' ), 'to' => $base->format( 'Y-m-d' ) ) );
ok( $range[0] === gmdate( 'Y-m-d H:i:s', $stamp ) && $range[1] === gmdate( 'Y-m-d H:i:s', $stamp + 86400 ), 'inclusive local calendar dates use exclusive UTC end' );
ok( false === zl_history_range( array( 'period' => 'custom', 'from' => '2026-02-30', 'to' => '2026-03-01' ) ), 'invalid date rejected' );
ok( false === zl_history_range( array( 'period' => 'custom', 'from' => array(), 'to' => '2026-03-01' ) ), 'non-scalar date rejected' );
ok( false === zl_history_range( array( 'period' => 'custom', 'from' => "2020-01-01\0", 'to' => '2020-01-02' ) ), 'null byte date rejected without exception' );
ok( false === zl_history_range( array( 'period' => 'unknown' ) ), 'unknown period rejected' );
ok( false === zl_history_range( array( 'period' => 'custom', 'from' => '2020-01-02', 'to' => '2020-01-01' ) ), 'reversed dates rejected' );
$stats = zl_history_stats( array( 214, 693 ), array() ); ok( array( 'completed' => 3, 'duration' => 240, 'days' => 2 ) === $stats, 'statistics filter author, trash and widget and separate early breathing completion' );
$stats = zl_history_stats( array( 214, 693 ), $range ); ok( array( 'completed' => 2, 'duration' => 150, 'days' => 1 ) === $stats, 'statistics respect local day boundary' );
ok( false === exw_history_item( get_post( 3 ), 214 ) && false === exw_history_item( get_post( 4 ), 214 ) && false === exw_history_item( get_post( 5 ), 214 ) && false === exw_history_item( get_post( 1 ), 693 ), 'specific result rejects another author, trash, mismatched widget and parent' );
$r = call_action( 'exw_history_read', array( 'practice' => 214, 'id' => 1, 'nonce' => 'fresh' ) ); ok( 200 === $r->status && 1 === $r->data['id'], 'specific result opens validated own record' );
$r = call_action( 'exw_history_read', array( 'practice' => 214, 'id' => 3, 'nonce' => 'fresh' ) ); ok( 404 === $r->status, 'specific result blocks foreign ID' );
$nonce_ok = false; $r = call_action( 'zl_history_list', array( 'period' => 'all' ) ); ok( 403 === $r->status, 'summary requires nonce' ); $nonce_ok = true;
$logged = false; $r = call_action( 'zl_history_bootstrap', array() ); ok( ! $r->data['auth'] && array() === $r->data['practices'] && '' === $r->data['nonce'], 'guest bootstrap contains no private state' ); $r = call_action( 'zl_history_list', array() ); ok( 403 === $r->status, 'guest cannot read summary' ); $logged = true;
$r = call_action( 'zl_history_list', array( 'period' => 'all', 'practice' => 500 ) ); ok( 400 === $r->status, 'unselected card is not accepted as filter' );
$r = call_action( 'zl_history_list', array( 'period' => 'all', 'practice' => 214 ) ); ok( 200 === $r->status && 2 === count( $r->data['items'] ) && 2 === $r->data['stats']['completed'], 'filtered summary returns only own valid records and matching statistics' ); ok( isset( $r->data['items'][0]['brief'] ) && ! isset( $r->data['items'][0]['data'] ), 'summary returns short results without full answer payload' );
$selection = array(); $r = call_action( 'zl_history_list', array( 'period' => 'all' ) ); ok( array() === $r->data['items'] && 0 === $r->data['stats']['duration'], 'empty selection preserves records and returns zero summary' );
