<?php
/**
 * Интерактивные виджеты для записей типа ex.
 * Подключение в functions.php:
 * require_once get_theme_file_path( 'inc/ex-widgets/ex-widgets.php' );
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require_once get_theme_file_path( 'inc/ex-widgets/quit-smoking/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/emotion-wheel/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/glitter-jar/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/glitter-jar/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/body-map/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/needs/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/needs/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/breath/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/breath/merge.php' );
require_once get_theme_file_path( 'inc/ex-widgets/sensory/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/sensory/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/anchors/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/anchors/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/idea-bank/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/idea-bank/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/impulse-pause/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/impulse-pause/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/purchase/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/purchase/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/thought-analysis/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/thought-analysis/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/three-scenarios/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/three-scenarios/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/thought-sort/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/action-start/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/action-start/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/leaves/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/leaves/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/pleasant-plan/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/pleasant-plan/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/shake/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/shake/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/evening/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/evening/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/depression/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/support/data.php' );
require_once get_theme_file_path( 'inc/ex-widgets/support/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/history.php' );
require_once get_theme_file_path( 'inc/ex-widgets/depression/support-plan.php' );
require_once get_theme_file_path( 'inc/ex-widgets/depression/update.php' );
require_once get_theme_file_path( 'inc/ex-widgets/body-map/merge.php' );

function exw_list() {
	return array(
		'breath'        => 'Дыхание · восемь техник',
		'body-map'      => 'Карта тела',
		'emotion-wheel' => 'Колесо эмоций',
		'action-start'  => 'Начать дело и фокус-сессия',
		'pleasant-plan' => 'План приятных и важных дел',
		'leaves'        => 'Листья на реке',
		'idea-bank'     => 'Банка идей',
		'purchase'      => 'Перед покупкой',
		'distortions'   => 'Детектор искажений',
		'thought-analysis' => 'Анализ автоматических мыслей',
		'three-scenarios' => 'Три сценария',
		'glitter-jar'   => 'Аквариум',
		'grounding'     => 'Заземление · два режима',
		'cocoon'        => 'Тихий кокон',
		'anchors'       => 'Сенсорные якоря',
		'focus-plant'   => 'Фокус-сессия с растением',
		'checkup'       => 'Быстрый чекап состояния',
		'needs'         => 'Чекап базовых потребностей',
		'depression'    => 'Тест на депрессию · PHQ-9',
		'bedtime-unload'  => 'Разгрузка перед сном',
		'shake'           => 'Встряхнуться',
		'energy-release'  => 'Разряд для тела',
		'dissociation'    => 'Возвращение в тело',
		'guilt-compass'   => 'Компас вины',
		'self-compassion' => 'Голос поддержки',
		'tiny-step'       => 'Один маленький шаг',
		'impulse-pause'   => 'Пауза перед импульсом',
		'three-moments'   => 'Три момента',
		'quit-smoking'    => 'Когда тянет закурить',
		'values-compass'  => 'Компас ценностей',
		'circle-of-influence' => 'Круг влияния',
		'pmr'             => 'Напрячь и отпустить',
		'heavy'           => 'Тяжесть и тепло',
		'shuffle'         => 'Перетасовка перед сном',
		'evening'         => 'Ритуал завершения дня',
		'thought-sort'    => 'Разбор мыслей',
		'task-sort'       => 'Разбор дел',
	);
}

function exw_current() {
	static $w = null;
	if ( null !== $w ) return $w;
	$w = '';
	if ( is_singular( 'ex' ) && function_exists( 'get_field' ) ) {
		$val = get_field( 'ex_widget', get_queried_object_id() );
		if ( $val && array_key_exists( $val, exw_list() ) ) $w = $val;
	}
	return $w;
}

/* Шаблон single-ex-widget.php для ex с выбранным виджетом */
add_filter( 'template_include', function ( $template ) {
	if ( exw_current() ) {
		$t = locate_template( 'single-ex-widget.php' );
		if ( $t ) return $t;
	}
	return $template;
} );

/* Варианты select-поля берутся из exw_list() */
add_filter( 'acf/load_field/name=ex_widget', function ( $field ) {
	$field['choices'] = exw_list();
	return $field;
} );

/* Ссылки на записи с виджетами: slug => url */
function exw_links() {
	$links = array();
	$q = new WP_Query( array(
		'post_type'      => 'ex',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => 'ex_widget', 'value' => '', 'compare' => '!=' ) ),
	) );
	foreach ( $q->posts as $id ) {
		$slug = get_post_meta( $id, 'ex_widget', true );
		if ( $slug && ! isset( $links[ $slug ] ) ) $links[ $slug ] = get_permalink( $id );
	}
	return $links;
}

add_action( 'wp_enqueue_scripts', function () {
	$w = exw_current();
	if ( ! $w ) return;
	$dir = get_theme_file_path( 'inc/ex-widgets/' );
	$uri = get_theme_file_uri( 'inc/ex-widgets/' );

	wp_enqueue_style( 'exw-common', $uri . 'common.css', array(), filemtime( $dir . 'common.css' ) );
	wp_enqueue_script( 'exw-common', $uri . 'common.js', array(), filemtime( $dir . 'common.js' ), true );
	wp_add_inline_script( 'exw-common', 'window.EXW_LINKS=' . wp_json_encode( 'emotion-wheel' === $w ? exw_emotion_wheel_links() : exw_links() ) . ';', 'before' );
	$reward = ! in_array( $w, array( 'depression', 'thought-analysis', 'three-scenarios' ), true ) && function_exists( 'zl_post_image' ) ? zl_post_image( get_queried_object_id(), 'large' ) : '';
	if ( $reward ) wp_add_inline_script( 'exw-common', 'window.EXW_REWARD=' . wp_json_encode( $reward ) . ';', 'before' );

	if ( 'task-sort' === $w ) {
		$base = 'thought-sort/exw-thought-sort.css';
		wp_enqueue_style( 'exw-thought-sort', $uri . $base, array( 'exw-common' ), filemtime( $dir . $base ) );
	}

	$css = $w . '/exw-' . $w . '.css';
	$js  = $w . '/exw-' . $w . '.js';
	if ( file_exists( $dir . $css ) ) {
		$style_deps = 'task-sort' === $w ? array( 'exw-common', 'exw-thought-sort' ) : array( 'exw-common' );
		wp_enqueue_style( 'exw-' . $w, $uri . $css, $style_deps, filemtime( $dir . $css ) );
	}
	$deps = array( 'exw-common' );
	if ( in_array( $w, array( 'quit-smoking', 'glitter-jar', 'emotion-wheel', 'self-compassion', 'guilt-compass', 'depression', 'body-map', 'needs', 'breath', 'grounding', 'cocoon', 'anchors', 'idea-bank', 'impulse-pause', 'purchase', 'thought-analysis', 'three-scenarios', 'thought-sort', 'leaves', 'action-start', 'pleasant-plan', 'shake', 'pmr', 'heavy', 'shuffle', 'evening' ), true ) ) {
		wp_enqueue_style( 'exw-history', $uri . 'history.css', array( 'exw-common' ), filemtime( $dir . 'history.css' ) );
		wp_enqueue_script( 'exw-history', $uri . 'history.js', array( 'exw-common' ), filemtime( $dir . 'history.js' ), true );
		wp_add_inline_script( 'exw-history', 'window.EXW_HISTORY=' . wp_json_encode( array(
			'ajax'     => admin_url( 'admin-ajax.php' ),
			'practice' => exw_history_practice( get_queried_object_id() ),
			'login'    => wp_login_url( get_permalink( get_queried_object_id() ) ),
		) ) . ';', 'before' );
		if ( 'body-map' === $w ) {
			wp_add_inline_script( 'exw-history', 'window.EXW_BODY_MAP=' . wp_json_encode( exw_body_map_data() ) . ';', 'before' );
		} elseif ( 'needs' === $w ) {
			wp_add_inline_script( 'exw-history', 'window.EXW_NEEDS=' . wp_json_encode( exw_needs_data() ) . ';', 'before' );
		}
		$deps[] = 'exw-history';
	}
	if ( in_array( $w, array( 'quit-smoking', 'emotion-wheel', 'glitter-jar' ), true ) ) {
		wp_enqueue_script( 'exw-support-session', $uri . 'support/session.js', array( 'exw-history' ), filemtime( $dir . 'support/session.js' ), true );
		$deps[] = 'exw-support-session';
	}
	if ( in_array( $w, array( 'self-compassion', 'guilt-compass' ), true ) ) {
		wp_enqueue_style( 'exw-support-session', $uri . 'support/session.css', array( 'exw-common' ), filemtime( $dir . 'support/session.css' ) );
		wp_enqueue_script( 'exw-support-session', $uri . 'support/session.js', array( 'exw-history' ), filemtime( $dir . 'support/session.js' ), true );
		wp_add_inline_script( 'exw-support-session', 'window.EXW_SUPPORT=' . wp_json_encode( exw_support_data() ) . ';', 'before' );
		$deps[] = 'exw-support-session';
	}
	if ( 'depression' === $w ) {
		wp_add_inline_script( 'exw-history', 'window.EXW_DEPRESSION=' . wp_json_encode( exw_depression_data() ) . ';', 'before' );
		$deps[] = 'exw-support-plan';
	}
	if ( 'thought-sort' === $w ) {
		wp_add_inline_script( 'exw-history', 'window.EXW_THOUGHT_SORT=' . wp_json_encode( exw_thought_sort_data() ) . ';', 'before' );
	}
	if ( 'thought-analysis' === $w ) {
		wp_add_inline_script( 'exw-history', 'window.EXW_THOUGHT_ANALYSIS=' . wp_json_encode( exw_thought_analysis_data() ) . ';', 'before' );
	}
	if ( in_array( $w, array( 'grounding', 'cocoon', 'anchors' ), true ) ) {
		$session = 'sensory/session.js';
		wp_enqueue_script( 'exw-sensory-session', $uri . $session, array( 'exw-history' ), filemtime( $dir . $session ), true );
		$deps[] = 'exw-sensory-session';
	}
	if ( in_array( $w, array( 'pmr', 'heavy', 'shuffle', 'evening' ), true ) ) {
		wp_enqueue_style( 'exw-evening-session', $uri . 'evening/session.css', array( 'exw-common' ), filemtime( $dir . 'evening/session.css' ) );
		wp_enqueue_script( 'exw-evening-session', $uri . 'evening/session.js', array( 'exw-history' ), filemtime( $dir . 'evening/session.js' ), true );
		$deps[] = 'exw-evening-session';
	}
	if ( 'breath' === $w ) {
		$audio = 'breath/audio.js';
		if ( file_exists( $dir . $audio ) ) {
			wp_enqueue_script( 'exw-breath-audio', $uri . $audio, array(), filemtime( $dir . $audio ), true );
			$deps[] = 'exw-breath-audio';
		}
	}
	if ( 'thought-sort' === $w || 'task-sort' === $w ) {
		if ( function_exists( 'zl_rich_script' ) ) {
			zl_rich_script();
			$deps[] = 'zl-rich';
		}
		if ( 'task-sort' === $w ) wp_add_inline_script( 'exw-common', 'window.EXW_PLAN=' . wp_json_encode( array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'exw_thought_plan' ),
			'auth'  => is_user_logged_in(),
			'login' => wp_login_url( get_permalink( get_queried_object_id() ) ),
		) ) . ';', 'before' );
	}
	if ( file_exists( $dir . $js ) ) {
		wp_enqueue_script( 'exw-' . $w, $uri . $js, $deps, filemtime( $dir . $js ), true );
	}
}, 20 );

function exw_render( $slug ) {
	$file = get_theme_file_path( 'inc/ex-widgets/' . $slug . '/exw-' . $slug . '.php' );
	if ( ! file_exists( $file ) ) return;
	echo '<div class="exw exw--' . esc_attr( $slug ) . '" data-exw="' . esc_attr( $slug ) . '">';
	echo '<div class="zl-ex-card">';
	include $file;
	echo '</div>';
	zl_ex_panels( $slug );
	echo '</div>';
}

/* Похожие техники: общая функция библиотеки (inc/zl-library.php) */
function exw_related_posts() {
	if ( function_exists( 'zl_related' ) ) zl_related( get_queried_object_id() );
}

/* Разбор мыслей: сохранение плана чек-листом */
add_action( 'wp_ajax_exw_thought_plan', function () {
	if ( ! check_ajax_referer( 'exw_thought_plan', 'nonce', false ) ) wp_send_json_error( 'nonce', 403 );
	if ( ! is_user_logged_in() || ! current_user_can( 'publish_posts' ) || ! function_exists( 'zl_lfk_save' ) ) wp_send_json_error( 'auth', 403 );
	$raw = json_decode( wp_unslash( isset( $_POST['data'] ) ? $_POST['data'] : '' ), true );
	if ( ! is_array( $raw ) ) wp_send_json_error( 'data' );
	$list = array_slice( (array) ( isset( $raw['list'] ) ? $raw['list'] : array() ), 0, 30 );
	foreach ( $list as $k => $sec ) {
		if ( is_array( $sec ) && isset( $sec['tasks'] ) ) $list[ $k ]['tasks'] = array_slice( (array) $sec['tasks'], 0, 60 );
	}
	$id = zl_lfk_save( 0, array(
		'title'   => ( isset( $_POST['kind'] ) && 'task' === $_POST['kind'] ? 'Разбор дел, ' : 'Разбор мыслей, ' ) . wp_date( 'j F' ),
		'zametka' => isset( $raw['zametka'] ) && is_scalar( $raw['zametka'] ) ? (string) $raw['zametka'] : '',
		'list'    => $list,
		'color'   => 'white',
	) );
	if ( ! $id ) wp_send_json_error( 'save' );
	wp_send_json_success( array( 'url' => get_permalink( $id ) ) );
} );

add_action( 'admin_menu', function () {
	$pages = array( 'exw-support-update' => 'exw_support_updated', 'exw-evening-update' => 'exw_evening_updated', 'exw-shake-update' => 'exw_shake_updated', 'exw-pleasant-plan-update' => 'exw_pleasant_plan_updated', 'exw-action-start-update' => 'exw_action_start_updated', 'exw-leaves-update' => 'exw_leaves_updated', 'exw-three-scenarios-update' => 'exw_three_scenarios_steps_v2', 'exw-body-map-merge' => 'exw_body_map_merged', 'exw-breath-merge' => 'exw_breath_merged', 'exw-sensory-update' => 'exw_sensory_updated', 'exw-anchors-update' => 'exw_anchors_updated', 'exw-idea-bank-update' => 'exw_idea_bank_updated', 'exw-impulse-pause-update' => 'exw_impulse_pause_updated', 'exw-purchase-update' => 'exw_purchase_updated', 'exw-thought-analysis-update' => 'exw_thought_analysis_retired' );
	foreach ( $pages as $page => $option ) {
		if ( get_option( $option ) ) {
			remove_submenu_page( 'tools.php', $page );
		}
	}
	if ( get_post_meta( 1976, '_exw_needs_updated', true ) ) {
		remove_submenu_page( 'tools.php', 'exw-needs-update' );
	}
}, 999 );










