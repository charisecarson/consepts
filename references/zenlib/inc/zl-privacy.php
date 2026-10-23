<?php
/**
 * ZenLib 2: приватность личных разделов.
 * Подключается из inc/zl-core.php.
 *
 * Личные типы: дневник, автоматизмы, диалоги, заметки, косметика, задачи; таксономия целей.
 * Для гостей закрыты: REST API, карта сайта, поиск, oEmbed, заголовки страниц, архивы авторов.
 * Адреса новых личных записей не содержат текст заголовка.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function zl_private_types() {
	return apply_filters( 'zl_private_types', array( 'diary', 'automatism', 'product', 'lfk', 'care', 'task', 'idea' ) );
}

function zl_private_taxes() {
	return apply_filters( 'zl_private_taxes', array( 'goal' ) );
}

function zl_can_see_private() {
	return is_user_logged_in() && current_user_can( 'edit_posts' );
}

/* ---------- REST API ---------- */

add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	if ( zl_can_see_private() ) return $result;
	$route = untrailingslashit( $request->get_route() );

	$bases = array();
	foreach ( zl_private_types() as $pt ) {
		$o = get_post_type_object( $pt );
		if ( $o ) $bases[] = $o->rest_base ? $o->rest_base : $pt;
	}
	foreach ( zl_private_taxes() as $tx ) {
		$o = get_taxonomy( $tx );
		if ( $o ) $bases[] = $o->rest_base ? $o->rest_base : $tx;
	}
	$bases[] = 'users';

	foreach ( $bases as $b ) {
		if ( preg_match( '#^/wp/v2/' . preg_quote( $b, '#' ) . '(/|$)#', $route ) ) {
			return new WP_Error( 'zl_private', 'Недоступно.', array( 'status' => 401 ) );
		}
	}
	return $result;
}, 10, 3 );

/* Поиск через REST: только публичные типы */
add_filter( 'rest_post_search_query', function ( $args ) {
	if ( zl_can_see_private() ) return $args;
	$types = isset( $args['post_type'] ) ? (array) $args['post_type'] : array( 'any' );
	if ( in_array( 'any', $types, true ) ) $types = array_keys( get_post_types( array( 'public' => true ) ) );
	$args['post_type'] = array_values( array_diff( $types, zl_private_types() ) );
	if ( ! $args['post_type'] ) $args['post_type'] = array( 'post' );
	return $args;
} );

/* ---------- Карта сайта ---------- */

add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	foreach ( zl_private_types() as $pt ) unset( $types[ $pt ] );
	return $types;
} );

add_filter( 'wp_sitemaps_taxonomies', function ( $taxes ) {
	foreach ( zl_private_taxes() as $tx ) unset( $taxes[ $tx ] );
	return $taxes;
} );

add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

/* ---------- Поиск на сайте ---------- */

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || zl_can_see_private() || ! $q->is_main_query() ) return;
	if ( $q->is_search() ) {
		$types = array_keys( get_post_types( array( 'public' => true, 'exclude_from_search' => false ) ) );
		$q->set( 'post_type', array_values( array_diff( $types, zl_private_types() ) ) );
	}
} );

/* ---------- Страницы личных записей для гостей ---------- */

function zl_is_private_view() {
	if ( zl_can_see_private() ) return false;
	$types = zl_private_types();
	return is_singular( $types ) || is_post_type_archive( $types ) || is_tax( zl_private_taxes() );
}

/* Заголовок вкладки не раскрывает запись */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( zl_is_private_view() ) $parts['title'] = 'Вход';
	return $parts;
}, 99 );

/* Не индексировать личные разделы */
add_filter( 'wp_robots', function ( $robots ) {
	$types = zl_private_types();
	if ( is_singular( $types ) || is_post_type_archive( $types ) || is_tax( zl_private_taxes() ) || is_page_template( array( 'page-new-diary.php', 'page-edit-diary.php', 'page-new-product.php', 'page-new-lfk.php', 'page-edit-lfk.php', 'page-new-care.php', 'page-new-idea.php', 'page-new-task.php', 'page-edit-task.php', 'page-tasktracker.php', 'page-timer.php' ) ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );

add_action( 'template_redirect', function () {
	if ( ! zl_is_private_view() ) return;
	nocache_headers();
	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
	remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
	remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
	add_filter( 'wp_sitemaps_enabled', '__return_false' );
}, 1 );

/* Архивы авторов раскрывают логин */
add_action( 'template_redirect', function () {
	if ( is_author() && ! zl_can_see_private() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );

/* oEmbed не отдаёт заголовки личных записей */
add_filter( 'oembed_request_post_id', function ( $post_id ) {
	if ( $post_id && ! zl_can_see_private() && in_array( get_post_type( $post_id ), zl_private_types(), true ) ) return 0;
	return $post_id;
} );

/* robots.txt */
add_filter( 'robots_txt', function ( $out, $public ) {
	if ( ! $public ) return $out;
	$lines = array();
	foreach ( zl_private_types() as $pt ) {
		$o = get_post_type_object( $pt );
		if ( ! $o ) continue;
		$slug = ( is_array( $o->rewrite ) && ! empty( $o->rewrite['slug'] ) ) ? $o->rewrite['slug'] : $pt;
		$lines[] = 'Disallow: /' . trim( $slug, '/' ) . '/';
	}
	return rtrim( $out ) . "\n" . implode( "\n", $lines ) . "\n";
}, 10, 2 );

/* ---------- Адреса личных записей без текста заголовка ---------- */

function zl_neutral_slug_types() {
	return array_values( array_diff( zl_private_types(), array( 'diary' ) ) );
}

add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( ! in_array( $data['post_type'], zl_neutral_slug_types(), true ) ) return $data;
	if ( in_array( $data['post_status'], array( 'auto-draft', 'inherit' ), true ) ) return $data;
	$id = ! empty( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
	if ( $id ) {
		$data['post_name'] = 'n' . $id;
	} elseif ( empty( $data['post_name'] ) || 0 !== strpos( $data['post_name'], 'n' ) || ! ctype_alnum( $data['post_name'] ) ) {
		$data['post_name'] = 'z' . strtolower( wp_generate_password( 10, false, false ) );
	}
	return $data;
}, 20, 2 );

/* Новые записи: после создания адрес по ID */
add_action( 'wp_insert_post', function ( $post_id, $post, $update ) {
	if ( $update || ! in_array( $post->post_type, zl_neutral_slug_types(), true ) ) return;
	if ( in_array( $post->post_status, array( 'auto-draft', 'inherit' ), true ) ) return;
	global $wpdb;
	$wpdb->update( $wpdb->posts, array( 'post_name' => 'n' . $post_id ), array( 'ID' => $post_id ) );
	clean_post_cache( $post_id );
}, 20, 3 );

/* Старые записи: один раз переименовать адреса. Прежние ссылки продолжат работать через редирект. */
add_action( 'admin_init', function () {
	if ( ! current_user_can( 'manage_options' ) || get_option( 'zl_neutral_slugs_done' ) ) return;
	global $wpdb;
	$types = zl_neutral_slug_types();
	if ( ! $types ) return;
	$in   = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT ID, post_name FROM {$wpdb->posts} WHERE post_type IN ($in) AND post_status NOT IN ('auto-draft','inherit','trash')",
		$types
	) );
	foreach ( $rows as $r ) {
		$new = 'n' . $r->ID;
		if ( $r->post_name === $new ) continue;
		if ( $r->post_name ) add_post_meta( $r->ID, '_wp_old_slug', $r->post_name );
		$wpdb->update( $wpdb->posts, array( 'post_name' => $new ), array( 'ID' => $r->ID ) );
		clean_post_cache( $r->ID );
	}
	update_option( 'zl_neutral_slugs_done', time(), false );
} );
