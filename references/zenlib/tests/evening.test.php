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
function get_user_meta( ...$args ) { return ''; }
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
require dirname( __DIR__ ) . '/inc/ex-widgets/breath/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/evening/data.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/evening/update.php';
require dirname( __DIR__ ) . '/inc/ex-widgets/history.php';
require dirname( __DIR__ ) . '/inc/zl-ex-catalog.php';
require dirname( __DIR__ ) . '/inc/zl-ex-page.php';
$ids = array( 'pmr' => 34, 'heavy' => 1820, 'shuffle' => 1822, 'evening' => 2001 );
if ( in_array( '--render', $argv ?? array(), true ) ) {
	$widget = $argv[2] ?? 'pmr';
	echo '<div class="exw exw--' . esc_attr( $widget ) . '" data-exw="' . esc_attr( $widget ) . '"><div class="zl-ex-card">';
	require dirname( __DIR__ ) . '/inc/ex-widgets/' . $widget . '/exw-' . $widget . '.php';
	echo '</div>';
	zl_ex_history_panel( $widget );
	echo '</div>';
	return;
}
$slugs = array( 34 => 'progressivnaya-myshechnaya-relaksacziya', 1820 => 'tyazhest-i-teplo', 1822 => 'kognitivnoe-peretasovyvanie-metod-shekspira', 2001 => 'razgruzka-pered-snom', 1038 => 'koshka-korova-mardzhariasana', 1043 => 'poza-rebenka-balasana', 1040 => 'shavasana-poza-trupa', 1360 => 'upravlyaemaya-meditacziya', 693 => 'kvadratnoe-dyhanie-4-4-4-4', 2072 => 'vygruzit-mysli', 2032 => 'old-pmr', 688 => 'three-scenarios' );
$widgets = array( 34 => 'pmr', 2001 => 'bedtime-unload', 693 => 'breath', 2072 => 'thought-sort' );
foreach ( $slugs as $id => $slug ) {
	$posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => 'ex', 'post_status' => 2032 === $id ? 'trash' : 'publish', 'post_title' => 'Original', 'post_content' => '<p>Original "text" \ path</p>', 'post_excerpt' => 'Original', 'post_name' => $slug, 'post_author' => 42 );
	update_post_meta( $id, 'ex_widget', $widgets[ $id ] ?? '' );
	update_post_meta( $id, 'ex_about', 'Original description' );
	update_post_meta( $id, 'favorite', array( 42, 43 ) );
	update_post_meta( $id, 'ex_shelves', array( 'body' ) );
}
$before = unserialize( serialize( $posts ) ); $before_meta = $meta;
$allowed = false; check( is_wp_error( exw_evening_update_run() ), 'Admin required' ); $allowed = true;
$delete_allowed = false; check( is_wp_error( exw_evening_update_run() ), 'Delete permission required' ); $delete_allowed = true;
$posts[1820]->post_name = 'other'; check( is_wp_error( exw_evening_update_run() ), 'Slug guard' ); $posts[1820]->post_name = $slugs[1820];
$posts[1820]->post_type = 'post'; check( is_wp_error( exw_evening_update_run() ), 'Type guard' ); $posts[1820]->post_type = 'ex';
$nonce = false; try { $actions['admin_post_exw_evening_update'](); } catch ( RuntimeException $error ) { check( 'nonce' === $error->getMessage(), 'Admin nonce' ); } $nonce = true;
add_option( 'exw_evening_update_lock', time() ); check( is_wp_error( exw_evening_update_run() ), 'Concurrent update' ); delete_option( 'exw_evening_update_lock' );
foreach ( array( 34, 1820, 1822, 2001, 1038, 1043, 1040, 1360 ) as $fail ) {
	$fail_id = $fail; $reply = exw_evening_update_run();
	check( is_wp_error( $reply ) && str_contains( $reply->get_error_message(), 'восстановлены' ), 'Rollback ' . $fail );
	check( $posts == $before && ! get_option( 'exw_evening_updated' ) && ! get_option( 'exw_evening_update_lock' ), 'Posts and lock restored' );
	foreach ( $before_meta as $id => $fields ) foreach ( $fields as $key => $value ) check( $meta[$id][$key] === $value, 'Metadata restored' );
}
check( true === exw_evening_update_run(), 'Update succeeds' );
foreach ( $ids as $widget => $id ) {
	check( get_post_meta( $id, 'ex_widget', true ) === $widget, 'Widget assigned' );
	check( $posts[$id]->post_name === $before[$id]->post_name && 'publish' === get_post_status($id), 'ID/URL/status retained' );
}
foreach ( array( 1038, 1043, 1040, 1360 ) as $id ) check( 'trash' === get_post_status($id) && get_post_meta($id, '_wp_trash_meta_status', true) === 'publish' && $posts[$id]->post_content === $before[$id]->post_content, 'Trash preserves original text' );
foreach ( array( 34, 1820, 1822, 2001, 693, 2072 ) as $id ) check( get_post_meta($id, 'ex_shelves', true) === array('body', 'sleep'), 'Manual shelf selection preserved and sleep appended' );
foreach ( array( 693, 2072, 2032, 688 ) as $id ) check( $posts[$id] == $before[$id], 'Other practices not rewritten' );
foreach ( exw_evening_sources() as $id ) { check( get_post_meta($id, 'favorite', true) === array(42,43), 'Favorite retained' ); $backup = get_post_meta($id, '_exw_evening_backup', true); check( $backup['meta'] === $before_meta[$id] && $backup['post']['post_content'] === $before[$id]->post_content, 'Original backup retained' ); }
$after = serialize($posts); check( true === exw_evening_update_run() && serialize($posts) === $after, 'Repeat idempotent' );
foreach ( array( 'pmr' => 126, 'heavy' => 295, 'shuffle' => 600, 'evening' => 30 ) as $widget => $seconds ) {
	$config = exw_evening_data($widget); check( array_sum(array_column($config['steps'], 's')) === $seconds, 'Reference duration ' . $widget );
	$record = array('schema'=>1, 'widget'=>$widget, 'started'=>time()-600, 'ended'=>time(), 'duration'=>$seconds, 'step'=>count($config['steps'])-1, 'completed'=>true, 'note'=>'', 'done'=> 'evening' === $widget ? array('Поела') : array(), 'release'=>'', 'tomorrow'=>'');
	check( exw_history_validate($record, $widget) === $record, 'Schema accepts ' . $widget );
	foreach ( array( array('schema','1'), array('widget','shake'), array('duration',601), array('step',-1), array('completed',1), array('note',str_repeat('я',501)), array('done','text') ) as $bad ) { $raw=$record; $raw[$bad[0]]=$bad[1]; check( false === exw_evening_validate($raw,$widget), 'Reject malformed ' . $bad[0] ); }
	$bad=$record; $bad['author']=43; check(false === exw_evening_validate($bad,$widget), 'Reject injected owner');
	$practice=$ids[$widget]; $sid=wp_generate_uuid4();
	$nonce=false; check(!ajax('exw_history_save',array('practice'=>$practice,'sid'=>$sid,'data'=>json_encode($record)))->success,'Nonce required'); $nonce=true;
	$user=0; check(!ajax('exw_history_save',array('practice'=>$practice,'sid'=>$sid,'data'=>json_encode($record)))->success,'Guest cannot save'); $user=42;
	$reply=ajax('exw_history_save',array('practice'=>$practice,'sid'=>$sid,'data'=>json_encode($record)));
	check($reply->success,'Save authorized record'); $saved=$reply->data['id']; check('private' === get_post_status($saved) && $posts[$saved]->post_author === 42,'Private and author-bound');
	check(ajax('exw_history_save',array('practice'=>$practice,'sid'=>$sid,'data'=>json_encode($record)))->data['id'] === $saved,'UUID dedupe');
	$user=43; check(!ajax('exw_history_delete',array('practice'=>$practice,'id'=>$saved))->success,'Cannot delete other user record'); $user=42;
	check(ajax('exw_history_delete',array('practice'=>$practice,'id'=>$saved))->success,'Delete own record');
}
$record = array('schema'=>1,'widget'=>'evening','started'=>time()-100,'ended'=>time(),'duration'=>30,'step'=>3,'completed'=>true,'note'=>str_repeat('😀',500),'done'=>array(str_repeat('я',500),str_repeat('я',500),str_repeat('я',500)),'release'=>str_repeat('я',2000),'tomorrow'=>str_repeat('я',500));
check(exw_evening_validate($record,'evening') === $record,'Unicode boundaries');
check(ajax('exw_history_save',array('practice'=>2001,'sid'=>wp_generate_uuid4(),'data'=>json_encode($record)))->success,'Long ritual fits JSON limit');
$record['done']=array();check(false === exw_evening_validate($record,'evening'),'Completed ritual requires one success');
echo "Evening PHP: schema, permissions, private history, UUID, deletion, backups, rollback and repeat passed.\n";
