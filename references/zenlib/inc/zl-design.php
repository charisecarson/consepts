<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/zl-weather.php';

add_action( 'wp_enqueue_scripts', function () {
	$files = array( 'zl-palette' => 'js/zl-palette.js', 'zl-shell' => 'js/zl-shell.js' );
	foreach ( $files as $handle => $file ) {
		wp_enqueue_script( $handle, get_theme_file_uri( $file ), array(), filemtime( get_theme_file_path( $file ) ), 'zl-palette' !== $handle );
	}
	wp_enqueue_style( 'zl-design', get_theme_file_uri( 'css/zl-design.css' ), array( 'zl' ), filemtime( get_theme_file_path( 'css/zl-design.css' ) ) );
	if ( is_page_template( 'page-main.php' ) ) {
		wp_add_inline_script(
			'zl-palette',
			<<<'JS'
(function () {
  'use strict';
  var hash = window.location.hash;
  var selected = 'work';
  try { selected = localStorage.getItem('zl-home-mode') === 'me' ? 'me' : 'work'; } catch (e) {}
  if (hash === '#zl-me' || hash === '#zl-work') selected = hash === '#zl-me' ? 'me' : 'work';
  document.documentElement.dataset.homeMode = selected;
  if (hash === '#zl-work' || hash === '#zl-me') {
    window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
  }
})();
JS,
			'before'
		);
		wp_enqueue_script( 'zl-weather', get_theme_file_uri( 'js/zl-weather.js' ), array( 'zl-shell' ), filemtime( get_theme_file_path( 'js/zl-weather.js' ) ), true );
		wp_localize_script( 'zl-weather', 'ZL_WEATHER', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
	}
}, 40 );

add_action( 'template_redirect', function () {
	if ( is_page_template( 'page-main.php' ) && is_user_logged_in() ) {
		nocache_headers();
	}
} );

function zl_design_fields() {
	return array(
		array(
			'key' => 'group_zl_home_checklist',
			'title' => 'Чек-лист на главной',
			'fields' => array( array(
				'key' => 'field_zl_lfk_home',
				'name' => 'lfk_home',
				'label' => 'Показывать на главной',
				'type' => 'true_false',
				'ui' => 1,
				'default_value' => 0,
			), array(
				'key' => 'field_zl_lfk_home_main',
				'name' => 'lfk_home_main',
				'label' => 'Основной чек-лист на главной',
				'type' => 'true_false',
				'ui' => 1,
				'default_value' => 0,
			) ),
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'lfk' ) ) ),
			'active' => true,
		),
		array(
			'key' => 'group_zl_ex_kind',
			'title' => 'Тип упражнения',
			'fields' => array( array(
				'key' => 'field_zl_ex_kind',
				'name' => 'ex_kind',
				'label' => 'Тест / Техника',
				'type' => 'radio',
				'choices' => array( 'test' => 'Тест', 'technique' => 'Техника' ),
				'default_value' => 'technique',
				'layout' => 'horizontal',
				'return_format' => 'value',
			) ),
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'ex' ) ) ),
			'active' => true,
		),
	);
}

add_action( 'acf/init', function () {
	if ( function_exists( 'acf_add_local_field_group' ) ) {
		foreach ( zl_design_fields() as $group ) {
			acf_add_local_field_group( $group );
		}
	}
} );

function zl_default_test_widgets() {
	return array( 'checkup', 'needs', 'emotion-wheel', 'depression' );
}

function zl_ex_kind( $id ) {
	$kind = get_post_meta( $id, 'ex_kind', true );
	if ( in_array( $kind, array( 'test', 'technique' ), true ) ) {
		return $kind;
	}
	return in_array( get_post_meta( $id, 'ex_widget', true ), zl_default_test_widgets(), true ) ? 'test' : 'technique';
}

add_filter( 'acf/load_value/name=ex_kind', function ( $value, $post_id ) {
	return in_array( $value, array( 'test', 'technique' ), true ) ? $value : zl_ex_kind( absint( $post_id ) );
}, 10, 2 );

function zl_ex_archive_url() {
	$url = get_post_type_archive_link( 'ex' );
	return $url ? $url : home_url( '/ex/' );
}

function zl_home_tests() {
	$ids = get_posts( array(
		'post_type' => 'ex',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'fields' => 'ids',
		'orderby' => 'menu_order title',
		'order' => 'ASC',
	) );
	update_meta_cache( 'post', $ids );
	return array_values( array_filter( $ids, static function ( $id ) {
		$kind = get_post_meta( $id, 'ex_kind', true );
		return 'test' === $kind || ( '' === $kind && in_array( get_post_meta( $id, 'ex_widget', true ), zl_default_test_widgets(), true ) );
	} ) );
}

function zl_home_favourites() {
	return get_posts( array(
		'post_type' => 'ex',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'fields' => 'ids',
		'orderby' => 'menu_order title',
		'order' => 'ASC',
		'meta_key' => 'favorite',
		'meta_value' => '1',
	) );
}

function zl_home_card( $id ) {
	?>
	<a class="zl-library-card" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
		<?php echo zl_ex_illustration( zl_ex_post_illustration( $id ), 52 ); ?>
		<b><?php echo esc_html( get_the_title( $id ) ); ?></b>
		<small><?php echo esc_html( wp_strip_all_tags( zl_card_text( $id ) ) ); ?></small>
	</a>
	<?php
}

function zl_home_breath_link() {
	if ( function_exists( 'exw_breath_url' ) ) {
		$url = exw_breath_url( 'box' );
		if ( $url ) {
			return $url;
		}
	}
	$ids = get_posts( array(
		'post_type' => 'ex',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'fields' => 'ids',
		'orderby' => 'menu_order title',
		'order' => 'ASC',
		'meta_query' => array( array( 'key' => 'teh_type', 'value' => '"breath"', 'compare' => 'LIKE' ) ),
	) );
	foreach ( $ids as $id ) {
		if ( false !== mb_stripos( get_the_title( $id ), 'квадрат' ) ) {
			return get_permalink( $id );
		}
	}
	return $ids ? get_permalink( $ids[0] ) : add_query_arg( 'zl_teh_type', 'breath', zl_ex_archive_url() );
}

function zl_home_checklists() {
	if ( ! zl_can_see_private() ) {
		return array();
	}
	return get_posts( array(
		'post_type' => 'lfk',
		'post_status' => array( 'publish', 'private' ),
		'author' => get_current_user_id(),
		'posts_per_page' => -1,
		'fields' => 'ids',
		'orderby' => 'menu_order title',
		'order' => 'ASC',
		'meta_key' => 'lfk_home',
		'meta_value' => '1',
	) );
}



function zl_home_main_checklist() {
	if ( ! zl_can_see_private() ) {
		return 0;
	}
	$ids = get_posts( array(
		'post_type' => 'lfk',
		'post_status' => array( 'publish', 'private' ),
		'author' => get_current_user_id(),
		'posts_per_page' => 1,
		'fields' => 'ids',
		'orderby' => 'modified ID',
		'order' => 'DESC',
		'meta_key' => 'lfk_home_main',
		'meta_value' => '1',
	) );
	return $ids ? (int) $ids[0] : 0;
}

add_filter( 'acf/update_value/name=lfk_home_main', function ( $value, $post_id ) {
	$id = absint( $post_id );
	if ( ! $value || ! $id || 'lfk' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return $value;
	}
	$ids = get_posts( array(
		'post_type' => 'lfk',
		'post_status' => array( 'publish', 'private' ),
		'author' => (int) get_post_field( 'post_author', $id ),
		'posts_per_page' => -1,
		'fields' => 'ids',
		'post__not_in' => array( $id ),
		'meta_key' => 'lfk_home_main',
		'meta_value' => '1',
	) );
	foreach ( $ids as $other_id ) {
		update_field( 'field_zl_lfk_home_main', 0, $other_id );
	}
	return $value;
}, 10, 2 );


