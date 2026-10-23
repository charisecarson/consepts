<?php
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );
define( 'OBJECT', 'OBJECT' );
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
function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['meta'][ $id ][ $key ] ); }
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
function current_user_can( ...$args ) { return $GLOBALS['allowed'] && !( ( $args[0] ?? '' ) === 'delete_post' && ! $GLOBALS['delete_allowed'] ); }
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
function get_the_ID() { return 2004; }
function wp_date( $format, $time = null ) { return gmdate( $format, $time ?? time() ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$delete_allowed = $nonce = true;
$user = 42;
function absint( $value ) { return abs( (int) $value ); }
function is_user_logged_in() { return 0 !== $GLOBALS['user']; }
function get_current_user_id() { return $GLOBALS['user']; }
function check_ajax_referer( ...$args ) { return $GLOBALS['nonce']; }
function nocache_headers() {}
function wp_create_nonce( $key ) { return 'nonce'; }
function get_user_meta( $id, $key, $single = true ) { return $GLOBALS['usermeta'][$id][$key] ?? ''; }
function update_user_meta( $id, $key, $value ) { $GLOBALS['usermeta'][$id][$key] = wp_unslash($value); return true; }
function sanitize_text_field( $value ) { return trim(strip_tags($value)); }
function exw_links() { return array(); }
function zl_ex_illustration( ...$args ) { return '<svg></svg>'; }
function get_page_by_path( $slug, ...$args ) { foreach ($GLOBALS['posts'] as $post) if (($post->post_name ?? '') === $slug && $post->post_type === 'ex') return $post; return null; }
function wp_delete_post( $id, $force = false ) { unset($GLOBALS['posts'][$id], $GLOBALS['meta'][$id]); }
function get_date_from_gmt( $value ) { return $value; }
function get_posts( $args ) {
	$result = array();
	foreach ( $GLOBALS['posts'] as $id => $post ) {
		if ( $post->post_type !== $args['post_type'] || ! in_array( $post->post_status, (array) $args['post_status'], true ) || ( isset( $args['author'] ) && (int) $post->post_author !== $args['author'] ) || ( isset( $args['post_parent'] ) && (int) $post->post_parent !== $args['post_parent'] ) || ( isset( $args['meta_key'] ) && get_post_meta( $id, $args['meta_key'], true ) !== $args['meta_value'] ) ) continue;
		$result[] = 'ids' === ( $args['fields'] ?? '' ) ? $id : $post;
	}
	return $result;
}
class WP_Query {
	public $posts, $found_posts, $max_num_pages;
	function __construct( $args ) { $this->posts = get_posts( $args ); $this->found_posts = count( $this->posts ); $this->max_num_pages = 1; }
}
function wp_insert_post( $args, $error = false ) {
	$id = 3000 + count( $GLOBALS['posts'] );
	$values = wp_unslash( $args );
	$GLOBALS['posts'][ $id ] = (object) array_merge( array( 'ID' => $id ), $values );
	foreach ( $args['meta_input'] ?? array() as $key => $value ) update_post_meta( $id, $key, $value );
	return $id;
}
class Reply extends RuntimeException {
	public $success, $data;
	function __construct( $success, $data ) { parent::__construct( 'reply' ); $this->success = $success; $this->data = $data; }
}
function wp_send_json_success( $data ) { throw new Reply( true, $data ); }
function wp_send_json_error( $data, ...$args ) { throw new Reply( false, $data ); }
function ajax( $name, $values ) {
	$_POST = wp_slash( $values );
	try { $GLOBALS['actions'][ 'wp_ajax_' . $name ](); } catch ( Reply $reply ) { return $reply; }
	throw new RuntimeException( 'Missing reply' );
}
function get_theme_file_path( $path ) { return dirname( __DIR__ ) . '/' . $path; }
function esc_url( $value ) { return esc_html( $value ); }
require dirname(__DIR__) . '/inc/ex-widgets/depression/data.php';
require dirname(__DIR__) . '/inc/ex-widgets/depression/support-plan.php';
require dirname(__DIR__) . '/inc/ex-widgets/depression/update.php';
require dirname(__DIR__) . '/inc/ex-widgets/history.php';
require dirname(__DIR__) . '/inc/zl-ex-page.php';
if (in_array('--data', $argv ?? array(), true)) { echo json_encode(exw_depression_data()); return; }
if (in_array('--render', $argv ?? array(), true)) {
 if (($argv[2] ?? '') === 'home') { require dirname(__DIR__) . '/inc/home/support-plan.php'; return; }
 echo '<div class="exw" data-exw="depression">';
 require dirname(__DIR__) . '/inc/ex-widgets/depression/exw-depression.php';
 zl_ex_history_panel('depression'); echo '</div>'; return;
}
$id = exw_depression_create();
check(is_int($id) && get_post_status($id) === 'publish', 'Create published test');
check(exw_depression_create() === $id && count($posts) === 1, 'Create idempotent');
$posts[$id]->post_name = 'other';
$posts[5] = (object)array('ID'=>5, 'post_name'=>'test-na-depressiyu', 'post_type'=>'ex');
check(is_wp_error(exw_depression_create()), 'Slug collision'); unset($posts[5]); $posts[$id]->post_name='test-na-depressiyu';
$raw = array('schema'=>1,'widget'=>'depression','instrument'=>'phq9-ru-2023','started'=>time()-120,'ended'=>time(),'answers'=>array(0,1,2,3,0,1,2,3,0),'impact'=>2,'sleep'=>0,'movement'=>1,'selected'=>array('water','load'),'score'=>99);
$clean = exw_depression_validate($raw); check($clean['score'] === 12, 'Server computes score');
foreach(array(array('answers',array_fill(0,9,'3')),array('impact',4),array('sleep',3),array('selected',array('water','water')),array('selected',array('injected')),array('ended',time()+301)) as $bad) { $r=$raw; $r[$bad[0]]=$bad[1]; check(false===exw_depression_validate($r),'Reject malformed '.$bad[0]); }
$r=$raw; $r['answers'][2]=0; check(false===exw_depression_validate($r),'Reject irrelevant sleep detail');
$sid=wp_generate_uuid4(); $reply=ajax('exw_history_save',array('practice'=>$id,'sid'=>$sid,'data'=>json_encode($raw))); check($reply->success,'Save test');
$session=$reply->data['id']; check(get_post_status($session)==='private' && $posts[$session]->post_author===42,'Private history');
check(ajax('exw_history_save',array('practice'=>$id,'sid'=>$sid,'data'=>json_encode($raw)))->data['id']===$session,'Deduplicated');
$publish=array('mode'=>'from-test','practice'=>$id,'sid'=>$sid,'revision'=>0,'mutation'=>wp_generate_uuid4(),'items'=>array(array('key'=>'food','done'=>true)));
$save=function($data,$owner=42){return ajax('exw_support_plan_save',array('user'=>$owner,'nonce'=>'nonce','data'=>json_encode($data)));};
$nonce=false; check(!$save($publish)->success,'Nonce required'); $nonce=true;
$user=0; check(!$save($publish)->success,'Guest blocked'); $user=42;
check(!$save($publish,43)->success,'Account bound');
check($save($publish)->success,'Publish selected plan');
$plan=exw_support_plan_current(42); check($plan['items']===array(array('key'=>'water','done'=>false),array('key'=>'load','done'=>false)),'Server derives plan from history');
check($save($publish)->success && exw_support_plan_current(42)['revision']===1,'Retry idempotent');
$edit=array('mode'=>'edit','revision'=>1,'mutation'=>wp_generate_uuid4(),'items'=>array(array('key'=>'water','done'=>true),array('key'=>'custom-'.wp_generate_uuid4(),'done'=>false,'title'=>'Путь \ "мой" <b>чай</b>')));
check($save($edit)->success,'Edit and custom action'); check(exw_support_plan_current(42)['items'][1]['title']==='Путь \ "мой" чай','Sanitize and preserve slashes');
check(json_decode($posts[$session]->post_content,true)['selected']===array('water','load'),'History snapshot unchanged');
$edit['mutation']=wp_generate_uuid4(); check(!$save($edit)->success,'Stale revision rejected');
$user=43; $publish['mutation']=wp_generate_uuid4();check(!$save($publish,43)->success,'Cannot publish other user session'); $user=42;
check(ajax('exw_history_delete',array('practice'=>$id,'id'=>$session))->success,'Delete own history'); check(count(exw_support_plan_current(42)['items'])===2,'Plan survives history deletion');
$remove=array('mode'=>'remove','revision'=>2,'mutation'=>wp_generate_uuid4());check($save($remove)->success && !exw_support_plan_current(42)['items'],'Remove plan');
check(false===exw_support_plan_items(array(array('key'=>'water','done'=>1))),'Strict done boolean');
echo "Depression PHP: scoring, schema, creation, privacy, author binding, immutable snapshots, independent plan, revisions and retries passed.\n";
