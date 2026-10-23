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
 $GLOBALS['posts'][ $id ] = (object) array_merge( array( 'post_name' => (string) $id ), wp_unslash( $args ), array( 'ID' => $id ) );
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
function wp_kses( $html, $allowed ) { return preg_replace( '/\s+on[a-z]+="[^"]*"/i', '', strip_tags( $html, '<' . implode( '><', array_keys( $allowed ) ) . '>' ) ); }
function wp_kses_post( $html ) { return $html; }
function get_the_title( $id ) { return $GLOBALS['posts'][$id]->post_title; }
function get_field( $key, $id ) { return get_post_meta( $id, $key, true ); }
function update_field( $key, $value, $id ) { if ( ! empty( $GLOBALS['fail_field'] ) && 'list' === $key ) return false; return update_post_meta( $id, $key, wp_slash( $value ) ); }
function wp_script_is( ...$args ) { return true; }
function wp_enqueue_script( ...$args ) {}
function wp_login_url( $url ) { return '/login'; }
$user = 42; $nonce = true;
require dirname( __DIR__ ) . '/inc/ex-widgets/thought-sort/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
require dirname( __DIR__ ) . '/inc/zl-notes.php';
if ( in_array( '--render', $argv, true ) ) {
 echo '<div class="exw exw--thought-sort" data-exw="thought-sort"><div class="zl-ex-card">';
 include dirname( __DIR__ ) . '/inc/ex-widgets/thought-sort/exw-thought-sort.php';
 echo '</div><details data-history><summary>История прохождений</summary><label data-history-selection hidden><input type="checkbox" data-history-selected>Показывать в сводке</label><p data-history-status></p><ul data-history-list></ul><button data-history-more hidden>Ещё</button><button data-history-refresh>Обновить</button></details></div>';
 echo '<script>window.EXW_THOUGHT_SORT=' . wp_json_encode( exw_thought_sort_data() ) . ';</script>';
 exit;
}
$raw = array( 'schema' => 1, 'widget' => 'thought-sort', 'mode' => 'sort', 'started' => time()-100, 'ended' => time(), 'duration' => 70, 'state' => array( 'text' => 'Мысль', 'items' => array( array( 't' => 'Мысль', 'u' => 'today', 'i' => 'high', 'a' => 'ways', 'h' => '<p>Первый шаг</p><ul><li>Второй шаг</li></ul><p>Третий шаг</p>' ) ) ) );
check( exw_thought_sort_validate( $raw ) === $raw, 'Complete snapshot validated' );
foreach ( exw_thought_sort_data()['u'] as $u => $label ) {
 foreach ( exw_thought_sort_data()['i'] as $i => $label ) {
  foreach ( exw_thought_sort_data()['a'] as $a => $label ) {
   $item = array( 'u' => $u, 'i' => $i, 'a' => $a );
   $expected = 'none' === $a ? 'out' : ( 'low' === $i ? ( in_array( $u, array('today','soon','week'), true ) ? 'quick' : 'drop' ) : ( in_array( $u, array('today','soon','week'), true ) ? 'do' : 'plan' ) );
   check( exw_thought_sort_group($item) === $expected, 'Matrix ' . $u . '/' . $i . '/' . $a );
   $test = $raw; $test['state']['items'][0] = array_merge( $test['state']['items'][0], $item ); check( false !== exw_thought_sort_validate($test), 'Every option validates' );
  }
 }
}
foreach ( array( array('schema','1'), array('duration',102), array('duration',-1), array('started',time()-90000), array('author',99), array('widget','task-sort') ) as $bad ) { $test=$raw; $test[$bad[0]]=$bad[1]; check(false===exw_thought_sort_validate($test), 'Invalid envelope '.$bad[0]); }
foreach ( array( array('u','now'),array('u',''),array('i',array()),array('a','maybe'),array('t','Different'),array('h',str_repeat('я',8001)),array('extra','secret') ) as $bad ) { $test=$raw; $test['state']['items'][0][$bad[0]]=$bad[1]; check(false===exw_thought_sort_validate($test), 'Invalid item '.$bad[0]); }
$test=$raw; $test['state']['text']='Мысль\nНеучтённая'; check(false===exw_thought_sort_validate($test), 'Never omit extra lines');
check(exw_thought_sort_tasks($raw['state']['items'][0]['h']) === array('Первый шаг','Второй шаг','Третий шаг'), 'Mixed paragraphs and list retain all steps');
$posts[2072]=(object)array('post_type'=>'ex','post_status'=>'publish','post_author'=>42,'post_name'=>'vygruzit-mysli'); update_post_meta(2072,'ex_widget','thought-sort');
$sid='11111111-1111-4111-8111-111111111111';
$response=api('wp_ajax_exw_history_save',array('practice'=>2072,'sid'=>$sid,'data'=>wp_slash(wp_json_encode($raw)))); check(200===$response->status,'Save full history'); $session=$response->data['id'];
check($posts[$session]->post_status==='private' && $posts[$session]->post_author===42,'Private author history');
$response=api('wp_ajax_exw_history_save',array('practice'=>2072,'sid'=>$sid,'data'=>wp_slash(wp_json_encode($raw)))); check($response->data['id']===$session,'UUID retry no duplicate');
$values=array('practice'=>2072,'sid'=>$sid);
$response=api('wp_ajax_exw_thought_sort_plan',$values); check(200===$response->status,'Separate checklist'); $plan=$response->data['id'];
check($posts[$plan]->post_type==='lfk' && $posts[$plan]->post_author===42 && $posts[$plan]->post_status==='publish','Checklist belongs to author');
check(count(get_field('list',$plan)[0]['zadacha_list'])===3,'All mixed rich steps transferred');
update_field('list',array(array('changed'=>true)),$plan);
$response=api('wp_ajax_exw_thought_sort_plan',$values); check($response->data['id']===$plan && get_field('list',$plan)[0]['changed'],'Repeat opens existing edited checklist');
check(json_decode($posts[$session]->post_content,true)===$raw,'Checklist changes do not alter history');
$user=43; $response=api('wp_ajax_exw_thought_sort_plan',$values); check(404===$response->status,'Other author cannot create from snapshot'); $user=42;
$nonce=false; check(403===api('wp_ajax_exw_thought_sort_plan',$values)->status,'Bad nonce rejected'); $nonce=true;
$allowed=false; check(403===api('wp_ajax_exw_thought_sort_plan',$values)->status,'Permissions checked'); $allowed=true;
$posts[$session]->post_parent=688; check(404===api('wp_ajax_exw_thought_sort_plan',$values)->status,'Parent practice checked'); $posts[$session]->post_parent=2072;
$posts[$plan]->post_status='trash'; check(409===api('wp_ajax_exw_thought_sort_plan',$values)->status,'Deleted checklist not recreated'); $posts[$plan]->post_status='publish';
$sid2='22222222-2222-4222-8222-222222222222'; api('wp_ajax_exw_history_save',array('practice'=>2072,'sid'=>$sid2,'data'=>wp_slash(wp_json_encode($raw))));
$fail_field=true; $response=api('wp_ajax_exw_thought_sort_plan',array('practice'=>2072,'sid'=>$sid2)); check(500===$response->status,'Failed ACF write does not publish incomplete plan');
$drafts=array_filter($posts,function($post){return $post->post_type==='lfk' && $post->post_status==='draft';}); check(count($drafts)===1,'Incomplete plan retained for retry');
$fail_field=false; $response=api('wp_ajax_exw_thought_sort_plan',array('practice'=>2072,'sid'=>$sid2)); check(200===$response->status && $response->data['id']===array_key_first($drafts),'Retry resumes same draft');
$test=$raw; $test['state']['items'][0]['a']='none'; $payload=exw_thought_sort_plan($test); check(!$payload['list'] && str_contains($payload['zametka'],'Мысль'),'Uncontrollable thoughts in note without tasks');
$test=$raw; $test['state']['items'][0]['h']=''; $payload=exw_thought_sort_plan($test); check(!$payload['list'] && str_contains($payload['zametka'],'Пока без шагов'),'Thoughts without steps preserved');
$test=$raw; $test['state']['items'][0]['h']=str_repeat('я',8000); check(false!==exw_thought_sort_validate($test),'Unicode boundary');
$changed = $raw; $changed['state']['items'][0]['u'] = 'none';
$edit = array( 'practice' => 2072, 'sid' => $sid, 'base' => wp_slash(wp_json_encode($raw)), 'data' => wp_slash(wp_json_encode($changed)) );
$user=43; check(404===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Edit checks owner'); $user=42;
$nonce=false; check(403===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Edit checks nonce'); $nonce=true;
$allowed=false; check(403===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Edit checks permission'); $allowed=true;
$bad=$changed; $bad['duration']=71; $invalid=$edit; $invalid['data']=wp_slash(wp_json_encode($bad)); check(400===api('wp_ajax_exw_thought_sort_update',$invalid)->status,'Correction cannot alter completion duration');
$options['_exw_session_lock_'.$session]=time(); check(409===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Concurrent mutation locked'); delete_option('_exw_session_lock_'.$session);
$posts[$session]->post_parent=688; check(404===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Edit checks parent'); $posts[$session]->post_parent=2072;
$fail_id=$session; check(500===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Failed edit retains snapshot'); check(json_decode($posts[$session]->post_content,true)===$raw,'Failed update unchanged');
$response=api('wp_ajax_exw_thought_sort_update',$edit); check(200===$response->status && $response->data['id']===$session,'Correction updates same record');
check(json_decode($posts[$session]->post_content,true)===$changed,'Corrected answers saved with original time');
check(200===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Lost edit response retry is idempotent');
$conflict=$changed; $conflict['state']['items'][0]['i']='low'; $edit['data']=wp_slash(wp_json_encode($conflict)); check(409===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Stale tab cannot overwrite correction');
check(get_field('list',$plan)[0]['changed'],'Correction leaves existing checklist edits');
$delete=array('practice'=>2072,'id'=>$session);
$user=43; check(404===api('wp_ajax_exw_history_delete',$delete)->status,'Delete checks owner'); $user=42;
$nonce=false; check(403===api('wp_ajax_exw_history_delete',$delete)->status,'Delete checks nonce'); $nonce=true;
$user=0; check(403===api('wp_ajax_exw_history_delete',$delete)->status,'Guest cannot delete'); $user=42;
check(404===api('wp_ajax_exw_history_delete',array('practice'=>2072,'id'=>array($session)))->status,'Malformed ID rejected');
$posts[$session]->post_type='lfk'; check(404===api('wp_ajax_exw_history_delete',$delete)->status,'Delete cannot remove checklist'); $posts[$session]->post_type='ex_session';
$allowed=false; check(403===api('wp_ajax_exw_history_delete',$delete)->status,'Delete checks permissions'); $allowed=true;
$posts[$session]->post_parent=688; check(404===api('wp_ajax_exw_history_delete',$delete)->status,'Delete checks practice'); $posts[$session]->post_parent=2072;
update_post_meta($session,'_exw_widget','body-map'); check(404===api('wp_ajax_exw_history_delete',$delete)->status,'Delete checks widget'); update_post_meta($session,'_exw_widget','thought-sort');
$fail_id=$session; check(500===api('wp_ajax_exw_history_delete',$delete)->status && 'private'===$posts[$session]->post_status,'Failed delete leaves record');
check(200===api('wp_ajax_exw_history_delete',$delete)->status && 'trash'===$posts[$session]->post_status,'Delete only selected record');
check(200===api('wp_ajax_exw_history_delete',$delete)->status,'Repeat deletion is idempotent');
$response=api('wp_ajax_exw_history_save',array('practice'=>2072,'sid'=>$sid,'data'=>wp_slash(wp_json_encode($raw)))); check($response->data['id']===$session && $response->data['deleted'],'Old queue retry does not resurrect deleted record');
check(404===api('wp_ajax_exw_thought_sort_update',$edit)->status,'Cannot edit deleted session');
$response=api('wp_ajax_exw_history_list',array('practice'=>2072)); check(1===$response->data['total'],'History excludes deleted record, keeps other completion');
check('publish'===$posts[$plan]->post_status,'Deleting completion preserves checklist');
foreach(array('body-map','needs','breath','grounding','cocoon','anchors','idea-bank','impulse-pause','purchase','thought-analysis','three-scenarios') as $widget) {
 update_post_meta(2072,'ex_widget',$widget); $id=4000+count($posts); $posts[$id]=(object)array('ID'=>$id,'post_type'=>'ex_session','post_status'=>'private','post_parent'=>2072,'post_author'=>42); update_post_meta($id,'_exw_widget',$widget);
 check(200===api('wp_ajax_exw_history_delete',array('practice'=>2072,'id'=>$id))->status && 'trash'===$posts[$id]->post_status,'Global delete '.$widget);
}
echo "PASS thought-sort PHP: matrix/snapshot/checklist, correction/idempotence/conflict, global deletion/access/failure and queue tombstones\n";

