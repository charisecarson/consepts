<?php
/**
 * ZenLib 2: общие функции нового дизайна.
 * Подключение в functions.php: require_once get_theme_file_path( 'inc/zl-core.php' );
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require_once __DIR__ . '/zl-library.php';
require_once __DIR__ . '/zl-ex-page.php';
require_once __DIR__ . '/zl-privacy.php';
require_once __DIR__ . '/zl-notes.php';
require_once __DIR__ . '/zl-design.php';
require_once __DIR__ . '/zl-pwa.php';
require_once __DIR__ . '/zl-search.php';

/* ================= Ассеты ================= */

add_action( 'wp_enqueue_scripts', 'zl_assets', 30 );
function zl_assets() {
	$dir = get_theme_file_path();
	$uri = get_theme_file_uri();
	$ver = function ( $f ) use ( $dir ) { return file_exists( $dir . $f ) ? filemtime( $dir . $f ) : null; };

	wp_enqueue_style( 'zl', $uri . '/css/zl.css', array( 'sp_style', 'responsive' ), $ver( '/css/zl.css' ) );
	wp_enqueue_script( 'zl-ui', $uri . '/js/zl-ui.js', array(), $ver( '/js/zl-ui.js' ), true );

	wp_register_script( 'zl-audio', $uri . '/js/zl-audio.js', array(), $ver( '/js/zl-audio.js' ), true );
	wp_register_script( 'zl-breath', $uri . '/js/zl-breath.js', array( 'zl-audio' ), $ver( '/js/zl-breath.js' ), true );
	wp_localize_script( 'zl-audio', 'ZL_SOUNDS', zl_sounds() );

	if ( is_page_template( 'page-main.php' ) ) {
		wp_enqueue_script( 'zl-home', $uri . '/js/zl-home.js', array(), $ver( '/js/zl-home.js' ), true );
		wp_localize_script( 'zl-home', 'ZL', array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'zl_home' ),
		) );
	}
}

add_action( 'wp_head', 'zl_preload_fonts', 2 );
function zl_preload_fonts() {
	foreach ( array( 'jost/jost-cyrillic-400-normal.woff2', 'jost/jost-cyrillic-600-normal.woff2' ) as $f ) {
		echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'fonts/' . $f ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}

/* ================= Настройки в «Глобальных переменных» ================= */

add_action( 'acf/init', 'zl_acf_options_fields' );
function zl_acf_options_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) return;
	$file = function ( $key, $name, $label, $instr = '' ) {
		return array( 'key' => $key, 'name' => $name, 'label' => $label, 'type' => 'file', 'return_format' => 'url', 'mime_types' => 'mp3,ogg,m4a,wav', 'instructions' => $instr );
	};
	acf_add_local_field_group( array(
		'key'      => 'group_zl_breath_options',
		'title'    => 'Дыхание на главной',
		'fields'   => array(
			array( 'key' => 'field_zl_breath_bg', 'name' => 'zl_breath_bg', 'label' => 'Фон дыхания', 'type' => 'image', 'return_format' => 'url', 'preview_size' => 'medium', 'instructions' => 'Пусто — виджет без картинки.' ),
			array( 'key' => 'field_zl_rest_img', 'name' => 'zl_rest_img', 'label' => 'Картинка для входа и 404', 'type' => 'image', 'return_format' => 'url', 'preview_size' => 'medium' ),
			$file( 'field_zl_snd_birds', 'zl_snd_birds', 'Звук «Птицы»', 'Пусто — прежний файл.' ),
			$file( 'field_zl_snd_forest', 'zl_snd_forest', 'Звук «Лес»', 'Пусто — прежний файл.' ),
			$file( 'field_zl_snd_relax', 'zl_snd_relax', 'Звук «Релакс»', 'Пусто — прежний файл.' ),
			$file( 'field_zl_snd_rain', 'zl_snd_rain', 'Звук «Дождь»', 'Пусто — звук генерируется в браузере.' ),
			$file( 'field_zl_snd_breath', 'zl_snd_breath', 'Звук «Дыхание»', 'Пусто — звук генерируется в браузере и следует за фазами.' ),
		),
		'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'global_options' ) ) ),
		'menu_order' => 10,
	) );
}

function zl_opt( $name ) {
	return function_exists( 'get_field' ) ? get_field( $name, 'option' ) : '';
}

function zl_sounds() {
	$up = content_url( '/uploads/2025/05/' );
	$def = array(
		'birds'  => $up . 'ivan_grinin_-_penie_ptic_56804553.mp3',
		'forest' => $up . 'ivan_grinin_-_jembientnaya_muzyka_56804554.mp3',
		'relax'  => $up . 'muzyka_dlya_relaksacii_i_meditacii_chtoby_vdokhnut_pokojj_i_schaste_krasivaya_melodiya_dlya_dnya_muzyka_dlya_snyatiya_stressa_-_spokojjnye_vibracii_79011686.mp3',
		'rain'   => '',
		'breath' => '',
	);
	$out = array();
	foreach ( $def as $k => $url ) {
		$o = zl_opt( 'zl_snd_' . $k );
		$out[ $k ] = $o ? $o : $url;
	}
	return $out;
}

/* ================= Иконки ================= */

function zl_glyph( $name, $size = 40 ) {
	$g = array(
		'checkup'    => '<circle cx="20" cy="20" r="15"/><path d="M9 21h6l3-6 4 11 3-5h6"/><circle class="dot" cx="31" cy="9" r="3.5"/>',
		'needs'      => '<path d="M20 5c6.5 8.5 11 14 11 19.5a11 11 0 0 1-22 0C9 19 13.5 13.5 20 5z"/><circle class="dot" cx="20" cy="25" r="4"/>',
		'thoughts' => '<path d="M13 27a7 7 0 0 1-.5-14 8.5 8.5 0 0 1 16-1 6.5 6.5 0 0 1 .5 13H13z"/><circle cx="12" cy="32" r="2"/><circle cx="7.5" cy="36" r="1.2"/><circle class="dot" cx="20" cy="18.5" r="3.5"/>',
		'dialog'     => '<path d="M6 8h17a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H13l-5 4v-4H6a3 3 0 0 1-3-3v-8a3 3 0 0 1 3-3z"/><path d="M30 16h4a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3h-1v4l-5-4h-7a3 3 0 0 1-3-3v-1"/><circle class="dot" cx="14.5" cy="15" r="3"/>',
		'notes'      => '<rect x="8" y="6" width="24" height="28" rx="3"/><path d="M14 15h12M14 21h12M14 27h7"/><circle class="dot" cx="29" cy="30" r="4"/>',
		'planner'    => '<circle cx="20" cy="20" r="15"/><circle cx="20" cy="20" r="9" stroke-dasharray="2 4"/><circle class="dot" cx="20" cy="20" r="3.5"/><path d="M27 13l7-7M29 6h5v5"/>',
		'diary'      => '<path d="M10 6h16l6 6v22H10z"/><path d="M15 18h12M15 23h12M15 28h8"/><circle class="dot" cx="31" cy="31" r="4"/>',
		'practice'   => '<circle cx="20" cy="20" r="14" stroke-dasharray="2 4"/><circle class="dot" cx="20" cy="20" r="6"/>',
		'idea'       => '<path d="M14.5 27c-3.2-2.4-5.5-5.8-5.5-10a11 11 0 0 1 22 0c0 4.2-2.3 7.6-5.5 10v3h-11z"/><path d="M16 34.5h8"/><circle class="dot" cx="20" cy="16.5" r="3.5"/>',
		'checklist'  => '<rect x="8" y="6" width="24" height="28" rx="3"/><path d="M13 14.5l2 2 3.5-3.5M13 23.5l2 2 3.5-3.5M22 15h5M22 24h3"/><circle class="dot" cx="29" cy="30" r="4"/>',
		'unload'     => '<path d="M9 25v6a3 3 0 0 0 3 3h16a3 3 0 0 0 3-3v-6"/><path d="M20 24V8"/><path d="M14 14l6-6 6 6"/><circle class="dot" cx="20" cy="29" r="3"/>',
		'sortdeals'  => '<rect x="6" y="6" width="28" height="28" rx="4"/><path d="M20 6v28M6 20h28"/><circle class="dot" cx="27" cy="13" r="3"/><path d="M11 12l2 2 3.5-3.5"/>',
		'care'       => '<path d="M14.5 17h11v16a3 3 0 0 1-3 3h-5a3 3 0 0 1-3-3z"/><path d="M17.5 17v-5h5v5M20 12V7h6.5"/><circle class="dot" cx="20" cy="26.5" r="3.5"/>',
	);
	if ( ! isset( $g[ $name ] ) ) return '';
	return '<svg class="zl-glyph" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 40 40" aria-hidden="true">' . $g[ $name ] . '</svg>';
}

function zl_logo( $size = 30 ) {
	return '<svg class="zl-logo__mark" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 48 48" aria-hidden="true"><rect x="8" y="8" width="32" height="32" rx="9"/><circle cx="19" cy="8" r="5"/></svg><span class="zl-logo__word">ZEN<span>LIB</span></span>';
}

/* ================= «Дела» и «Под рукой» ================= */

function zl_tools( $set = 'hand' ) {
	if ( 'deals' === $set ) {
		$care = get_post_type_archive_link( 'care' );
		return array(
			array( 'idea', 'Идеи', 'мысли на потом', home_url( '/idea/' ), home_url( '/new-idea/' ), 'Новая идея' ),
			array( 'checklist', 'Чек-листы', 'план дня, списки', home_url( '/lfk/' ), home_url( '/new-lfk/' ), 'Новый чек-лист' ),
			array( 'planner', 'Планировщик', 'цели и стратегия', home_url( '/task/' ) ),
			array( 'care', 'Уход и косметика', 'косметический дневник', $care ? $care : home_url( '/care/' ) ),
		);
	}
	$w = function_exists( 'exw_links' ) ? exw_links() : array();
	return array(
		array( 'checkup', 'Чекап состояния', '2 минуты', isset( $w['checkup'] ) ? $w['checkup'] : home_url( '/' ) ),
		array( 'needs', 'Потребности', 'вода, еда, сон', isset( $w['needs'] ) ? $w['needs'] : home_url( '/' ) ),
		array( 'thoughts', 'Автоматическая мысль', 'разобрать по шагам', exw_thought_analysis_url() ),
		array( 'dialog', 'Диалог с собой', 'Я-Родитель', home_url( '/new-product/' ) ),
		array( 'sortdeals', 'Разобрать дела', 'план из хаоса', isset( $w['task-sort'] ) ? $w['task-sort'] : home_url( '/ex/razobrat-dela/' ) ),
		array( 'unload', 'Выгрузить мысли', 'План из хаоса', isset( $w['thought-sort'] ) ? $w['thought-sort'] : home_url( '/ex/vygruzit-mysli/' ) ),
	);
}

function zl_tools_grid( $set = 'hand' ) {
	echo '<div class="zl-tools">';
	foreach ( zl_tools( $set ) as $t ) {
		echo '<div class="zl-tool">';
		printf(
			'<a class="zl-tool__link" href="%s">%s<span class="zl-tool__t">%s</span><span class="zl-tool__s">%s</span></a>',
			esc_url( $t[3] ), zl_glyph( $t[0] ), esc_html( $t[1] ), esc_html( $t[2] )
		);
		if ( ! empty( $t[4] ) ) {
			printf( '<a class="zl-tool__add" href="%s" aria-label="%s"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></a>', esc_url( $t[4] ), esc_attr( $t[5] ) );
		}
		echo '</div>';
	}
	echo '</div>';
}

/* ================= Дневник: сегодняшняя запись ================= */

function zl_diary_today_id() {
	static $id = null;
	if ( null !== $id ) return $id;
	$id = 0;
	$q = new WP_Query( array(
		'post_type'      => 'diary',
		'post_status'    => array( 'publish', 'private', 'future' ),
		'posts_per_page' => 10,
		'orderby'        => 'date',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'date_query'     => array( array( 'year' => (int) wp_date( 'Y' ), 'month' => (int) wp_date( 'n' ), 'day' => (int) wp_date( 'j' ) ) ),
	) );
	foreach ( $q->posts as $pid ) {
		$type = function_exists( 'get_field' ) ? (string) get_field( 'field_6834b0edb18af', $pid, false ) : '';
		if ( '' === $type || 'zapis' === $type ) { $id = (int) $pid; break; }
	}
	return $id;
}

/* Ссылка для иконки дневника в шапке: первая запись за сегодня, иначе последняя */
function zl_diary_link() {
	if ( ! is_user_logged_in() ) return home_url( '/diary/' );
	$q = new WP_Query( array(
		'post_type' => 'diary', 'posts_per_page' => 1, 'orderby' => 'date', 'order' => 'ASC', 'fields' => 'ids', 'no_found_rows' => true,
		'date_query' => array( array( 'year' => (int) wp_date( 'Y' ), 'month' => (int) wp_date( 'n' ), 'day' => (int) wp_date( 'j' ) ) ),
	) );
	if ( $q->posts ) return get_permalink( $q->posts[0] );
	$q = new WP_Query( array( 'post_type' => 'diary', 'posts_per_page' => 1, 'orderby' => 'date', 'order' => 'DESC', 'post_status' => 'publish', 'fields' => 'ids', 'no_found_rows' => true ) );
	return $q->posts ? get_permalink( $q->posts[0] ) : home_url( '/diary/' );
}

function zl_day_part() {
	$h = (int) wp_date( 'G' );
	return $h < 12 ? 'utro' : ( $h < 18 ? 'den' : 'vecher' );
}

function zl_require_dq() {
	if ( ! function_exists( 'dq_keys' ) ) require_once get_theme_file_path( 'inc/diary-quiz-functions.php' );
}

/* Сохранить «обязательное» так же, как это делает квиз дневника */
function zl_save_daily( $pid, $daily ) {
	zl_require_dq();
	$k = dq_keys();
	$c = dq_choices();
	$total = 0; $sel = 0;
	foreach ( array( 'utro', 'den', 'vecher' ) as $p ) {
		$total += count( $c[ $p ] );
		$sel   += count( $daily[ $p ] );
	}
	update_field( $k['daily'], array(
		$k['utro']       => array_values( $daily['utro'] ),
		$k['den']        => array_values( $daily['den'] ),
		$k['vecher']     => array_values( $daily['vecher'] ),
		$k['dailyTotal'] => ( $total ? floor( $sel * 100 / $total ) : 0 ) . '%',
	), $pid );
	return array( $sel, $total );
}

/* Сохранить план дня и пересчитать «Сделано из запланированного» */
function zl_save_plan( $pid, $list ) {
	zl_require_dq();
	$k = dq_keys();
	$rows = array(); $all = 0; $ok = 0;
	foreach ( $list as $sec ) {
		$tasks = array();
		foreach ( $sec['tasks'] as $t ) {
			if ( '' === $t['text'] ) continue;
			$tasks[] = array( 'status' => $t['done'] ? 1 : 0, 'zadacha' => $t['text'], 'prior' => $t['prior'] ? 1 : 0 );
			$all++;
			if ( $t['done'] ) $ok++;
		}
		if ( ! $tasks && '' === $sec['title'] ) continue;
		$rows[] = array( 'zagolovok' => $sec['title'], 'zadacha_list' => $tasks );
	}
	update_field( $k['todo'], array( $k['todoList'] => $rows, 'list' => $rows ), $pid );
	$pct = $all ? (int) round( $ok * 100 / $all ) : 0;
	update_field( $k['plan'], $pct, $pid );
	return array( $ok, $all, $pct );
}

/* ================= «Как ты сейчас?»: отметки дня ================= */

function zl_mood_log() {
	$log = get_user_meta( get_current_user_id(), 'zl_mood_log', true );
	return is_array( $log ) ? $log : array();
}

function zl_mood_today() {
	$log = zl_mood_log();
	$d = wp_date( 'Y-m-d' );
	return isset( $log[ $d ] ) && is_array( $log[ $d ] ) ? $log[ $d ] : array();
}

function zl_mood_save_today( $taps ) {
	$log = zl_mood_log();
	$d = wp_date( 'Y-m-d' );
	if ( $taps ) $log[ $d ] = array_values( $taps ); else unset( $log[ $d ] );
	update_user_meta( get_current_user_id(), 'zl_mood_log', $log );
}

/* Среднее за день: array( настроение, энергия ) от −5 до 5 или null. Для статистики дневника. */
function zl_mood_day_mean( $date, $user_id = 0 ) {
	$log = get_user_meta( $user_id ? $user_id : get_current_user_id(), 'zl_mood_log', true );
	if ( ! is_array( $log ) || empty( $log[ $date ] ) ) return null;
	$v = 0; $e = 0; $n = 0;
	foreach ( $log[ $date ] as $t ) { $v += (float) $t['v']; $e += (float) $t['e']; $n++; }
	return $n ? array( round( $v / $n, 1 ), round( $e / $n, 1 ) ) : null;
}

function zl_mood_quadrants() {
	return array(
		'tense' => array(
			'word' => 'напряжение',
			'say'  => array( 'Много энергии и мало покоя. Сначала разрядить тело, потом замедлиться.', 'Лёгкое беспокойство. Поможет вернуться в тело и в комнату.' ),
			'state' => array( 'trevozhnost', 'azhitacija', 'impulse' ), 'act' => array( 'calmness', 'stop', 'relax' ),
			'link' => array( 'zl_state', 'trevozhnost' ),
		),
		'up' => array(
			'word' => 'подъём',
			'say'  => array( 'Сил много, всё хочется сразу. Самое время притормозить перед решениями.', 'Хороший рабочий подъём. Можно направить его в одно дело.' ),
			'state' => array( 'mania', 'impulse' ), 'act' => array( 'stop', 'calmness', 'kpd', 'attention' ),
			'link' => array( 'zl_tech_act', 'stop' ),
		),
		'down' => array(
			'word' => 'спад',
			'say'  => array( 'Мало сил и тяжело. Начни с самого простого и позаботься о базовом.', 'Немного вяло. Маленький шаг поможет сдвинуться.' ),
			'state' => array( 'depression', 'apatija', 'procrastination' ), 'act' => array( 'fresh', 'kpd' ),
			'link' => array( 'zl_state', 'apatija' ),
		),
		'calm' => array(
			'word' => 'спокойствие',
			'say'  => array( 'Ровное, спокойное состояние. Можно его закрепить и заметить хорошее.', 'Ровное, спокойное состояние. Можно его закрепить и заметить хорошее.' ),
			'state' => array(), 'act' => array( 'mindfulness', 'balance', 'attention' ),
			'link' => array( 'zl_tech_act', 'mindfulness' ),
		),
	);
}

function zl_mood_key( $v, $e ) {
	return $e >= 0 ? ( $v >= 0 ? 'up' : 'tense' ) : ( $v >= 0 ? 'calm' : 'down' );
}

/* Время суток: night 23–5, morning 5–12, day 12–18, evening 18–23 */
function zl_time_part() {
	$h = (int) wp_date( 'G' );
	if ( $h >= 23 || $h < 5 ) return 'night';
	if ( $h < 12 ) return 'morning';
	return $h < 18 ? 'day' : 'evening';
}

/* Подсказка и подборка под одну отметку с учётом времени суток */
function zl_mood_advice( $key, $strong, $part ) {
	$q   = zl_mood_quadrants()[ $key ];
	$say = $q['say'][ $strong ? 0 : 1 ];
	$st  = $q['state'];
	$act = $q['act'];
	$lnk = $q['link'];
	$sleep = array( array( 'insomnia' ), array( 'relax', 'calmness' ), array( 'zl_state', 'insomnia' ) );

	if ( 'night' === $part ) {
		$night = array(
			'tense' => 'Уже ночь, а внутри напряжение. Сейчас главное — подготовить тело ко сну: приглуши свет, отложи телефон, делай выдох длиннее вдоха.',
			'up'    => 'Уже ночь, а энергии много. Не начинай новых дел: сбавь обороты, приглуши свет и ложись спать.',
			'down'  => 'Уже ночь, и сил мало — это нормально в такое время. Лучшее, что можно сделать сейчас, — лечь спать.',
			'calm'  => 'Спокойно и ровно — самое время лечь спать, пока состояние не сбилось.',
		);
		$say = $night[ $key ];
		list( $st, $act, $lnk ) = $sleep;
		if ( 'down' === $key ) $st[] = 'fatigue';
	} elseif ( 'evening' === $part ) {
		if ( 'calm' === $key ) {
			$say = 'Ровное, спокойное состояние. Хорошо, чтобы плавно подготовиться ко сну.';
			$act = array( 'relax', 'mindfulness' );
		} elseif ( 'down' === $key ) {
			$say = 'Вечер, и сил немного. Не требуй от себя лишнего: тёплый душ, еда, отдых — и пораньше спать.';
			$st  = array( 'fatigue', 'apatija' );
			$act = array( 'relax', 'calmness' );
		} else {
			$say .= ' Ближе к ночи стоит сбавлять обороты, чтобы потом легко уснуть.';
			$act  = array( 'calmness', 'relax', 'stop' );
		}
	} elseif ( 'morning' === $part && 'down' === $key ) {
		$say = 'Утро, а сил мало. Начни с базового: вода, свет, немного движения и завтрак.';
		$act = array( 'fresh' );
	}

	return array(
		'word' => $q['word'],
		'say'  => $say,
		'recs' => zl_mood_recs( array( 'state' => $st, 'act' => $act ) ),
		'link' => add_query_arg( $lnk[0], $lnk[1], zl_ex_archive_url() ),
	);
}

function zl_mood_recs( $q ) {
	$meta = array( 'relation' => 'OR' );
	foreach ( $q['state'] as $v ) $meta[] = array( 'key' => 'state', 'value' => '"' . $v . '"', 'compare' => 'LIKE' );
	foreach ( $q['act'] as $v ) $meta[] = array( 'key' => 'tech_act', 'value' => '"' . $v . '"', 'compare' => 'LIKE' );
	$posts = get_posts( array(
		'post_type' => 'ex', 'post_status' => 'publish', 'posts_per_page' => 40, 'orderby' => 'rand', 'meta_query' => $meta, 'no_found_rows' => true,
	) );
	usort( $posts, function ( $a, $b ) {
		$fa = (int) get_post_meta( $a->ID, 'favorite', true ); $fb = (int) get_post_meta( $b->ID, 'favorite', true );
		$fa = $fa ? $fa : 9; $fb = $fb ? $fb : 9;
		return $fa - $fb;
	} );
	$labels = array();
	if ( function_exists( 'acf_get_field' ) ) {
		$f = acf_get_field( 'teh_type' );
		if ( $f && ! empty( $f['choices'] ) ) $labels = $f['choices'];
	}
	$out = array();
	foreach ( array_slice( $posts, 0, 3 ) as $p ) {
		$tt = get_post_meta( $p->ID, 'teh_type', true );
		$meta_line = array();
		if ( is_array( $tt ) ) foreach ( array_slice( $tt, 0, 2 ) as $t ) if ( isset( $labels[ $t ] ) ) $meta_line[] = wp_strip_all_tags( $labels[ $t ] );
		if ( '1' === (string) get_post_meta( $p->ID, 'favorite', true ) ) array_unshift( $meta_line, 'самое рабочее' );
		$out[] = array( 't' => get_the_title( $p ), 'u' => get_permalink( $p ), 'm' => implode( ' · ', $meta_line ) );
	}
	return $out;
}

function zl_mood_payload() {
	$taps = zl_mood_today();
	$res = array( 'taps' => $taps );
	if ( ! $taps ) return $res;
	$v = 0; $e = 0;
	foreach ( $taps as $t ) { $v += (float) $t['v']; $e += (float) $t['e']; }
	$v /= count( $taps ); $e /= count( $taps );
	$res['mean'] = array( round( $v, 1 ), round( $e, 1 ) );
	$res['word'] = zl_mood_quadrants()[ zl_mood_key( $v, $e ) ]['word'];

	$l = end( $taps );
	$lv = (float) $l['v']; $le = (float) $l['e'];
	$part = zl_time_part();
	$res['part'] = $part;
	$res['last'] = array_merge(
		array( 'h' => $l['h'] ),
		zl_mood_advice( zl_mood_key( $lv, $le ), sqrt( $lv * $lv + $le * $le ) >= 3, $part )
	);
	return $res;
}

/* ================= AJAX ================= */

function zl_ajax_guard( $pid = 0 ) {
	if ( ! check_ajax_referer( 'zl_home', 'nonce', false ) ) wp_send_json_error( 'nonce', 403 );
	if ( ! is_user_logged_in() ) wp_send_json_error( 'auth', 403 );
	if ( $pid && ( 'diary' !== get_post_type( $pid ) || ! current_user_can( 'edit_post', $pid ) ) ) wp_send_json_error( 'cap', 403 );
}

add_action( 'wp_ajax_zl_daily', function () {
	$pid = isset( $_POST['pid'] ) ? absint( $_POST['pid'] ) : 0;
	zl_ajax_guard( $pid );
	if ( ! $pid ) wp_send_json_error( 'pid' );
	zl_require_dq();
	$part = isset( $_POST['part'] ) ? sanitize_key( $_POST['part'] ) : '';
	$val  = isset( $_POST['val'] ) ? sanitize_text_field( wp_unslash( $_POST['val'] ) ) : '';
	$on   = ! empty( $_POST['on'] ) && '0' !== $_POST['on'];
	$c = dq_choices();
	if ( ! isset( $c[ $part ] ) || ! in_array( $val, wp_list_pluck( $c[ $part ], 'v' ), true ) ) wp_send_json_error( 'val' );
	$daily = dq_load_state( $pid )['daily'];
	$daily[ $part ] = array_values( array_diff( $daily[ $part ], array( $val ) ) );
	if ( $on ) $daily[ $part ][] = $val;
	list( $sel, $total ) = zl_save_daily( $pid, $daily );
	wp_send_json_success( array( 'done' => $sel, 'total' => $total ) );
} );

add_action( 'wp_ajax_zl_plan', function () {
	$pid = isset( $_POST['pid'] ) ? absint( $_POST['pid'] ) : 0;
	zl_ajax_guard( $pid );
	if ( ! $pid ) wp_send_json_error( 'pid' );
	zl_require_dq();
	$si = isset( $_POST['s'] ) ? absint( $_POST['s'] ) : -1;
	$ti = isset( $_POST['t'] ) ? absint( $_POST['t'] ) : -1;
	$on = ! empty( $_POST['on'] ) && '0' !== $_POST['on'];
	$list = dq_load_state( $pid )['list'];
	if ( ! isset( $list[ $si ]['tasks'][ $ti ] ) ) wp_send_json_error( 'idx' );
	$list[ $si ]['tasks'][ $ti ]['done'] = $on;
	list( $ok, $all, $pct ) = zl_save_plan( $pid, $list );
	wp_send_json_success( array( 'done' => $ok, 'total' => $all, 'pct' => $pct ) );
} );

add_action( 'wp_ajax_zl_mood_add', function () {
	zl_ajax_guard();
	$v = isset( $_POST['v'] ) ? max( -5, min( 5, round( (float) $_POST['v'], 1 ) ) ) : 0;
	$e = isset( $_POST['e'] ) ? max( -5, min( 5, round( (float) $_POST['e'], 1 ) ) ) : 0;
	$taps = zl_mood_today();
	$taps[] = array( 'h' => wp_date( 'H:i' ), 'v' => $v, 'e' => $e );
	zl_mood_save_today( $taps );
	wp_send_json_success( zl_mood_payload() );
} );

add_action( 'wp_ajax_zl_mood_undo', function () {
	zl_ajax_guard();
	$taps = zl_mood_today();
	array_pop( $taps );
	zl_mood_save_today( $taps );
	wp_send_json_success( zl_mood_payload() );
} );

/* ================= Картинка для входа и 404 ================= */

function zl_rest_image() {
	$u = zl_opt( 'zl_rest_img' );
	return $u ? (string) $u : '';
}

add_action( 'login_head', function () {
	$u = zl_rest_image();
	if ( ! $u ) return;
	echo '<style>body.login::before{content:"";display:block;height:32vh;min-height:180px;background:url(' . esc_url( $u ) . ') center/cover no-repeat;}</style>';
} );
