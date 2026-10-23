<?php
/**
 * ZenLib 2: библиотека техник — иконки типов, карточки, метки.
 * Подключается из inc/zl-core.php.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function zl_type_glyphs() {
	return array(
		'kpt'       => '<path d="M13 27a7 7 0 0 1-.5-14 8.5 8.5 0 0 1 16-1 6.5 6.5 0 0 1 .5 13H13z"/><circle cx="12" cy="32" r="2"/><circle class="dot" cx="20" cy="18.5" r="3.5"/>',
		'ast'       => '<circle cx="20" cy="20" r="15"/><path d="M20 9l4 11-4 11-4-11z"/><circle class="dot" cx="20" cy="20" r="3"/>',
		'dpt'       => '<path d="M5 22c5-8 10-8 15 0s10 8 15 0"/><path d="M5 31h30"/><circle class="dot" cx="12.5" cy="16" r="3.5"/>',
		'aromo'     => '<path d="M16 6h8M17 6v6l-5 6v14a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V18l-5-6V6"/><circle class="dot" cx="20" cy="26" r="3.5"/>',
		'art'       => '<path d="M20 6a14 14 0 1 0 0 28c2 0 3-1.5 3-3s-1-2-1-3.5 1-2.5 3-2.5h3a6 6 0 0 0 6-6C34 11 28 6 20 6z"/><circle cx="13" cy="18" r="2"/><circle cx="19" cy="12" r="2"/><circle class="dot" cx="27" cy="15" r="3"/>',
		'breath'    => '<path d="M6 15h17a4 4 0 1 0-4-4M6 25h22a4 4 0 1 1-4 4M6 20h10"/><circle class="dot" cx="31" cy="20" r="3.5"/>',
		'yoga'      => '<path d="M20 31c-6 0-12-3-14-8 5 0 9 2 14 8zm0 0c6 0 12-3 14-8-5 0-9 2-14 8zm0 0c-4-5-4-12 0-18 4 6 4 13 0 18z"/><circle class="dot" cx="20" cy="7" r="3"/>',
		'awareness' => '<path d="M4 20s6-10 16-10 16 10 16 10-6 10-16 10S4 20 4 20z"/><circle cx="20" cy="20" r="5.5"/><circle class="dot" cx="20" cy="20" r="2.5"/>',
		'music'     => '<path d="M16 30V10l14-3v19"/><circle cx="12" cy="30" r="4"/><circle class="dot" cx="26" cy="26" r="4"/>',
		'food'      => '<path d="M6 20h28a14 14 0 0 1-28 0zM14 35h12"/><path d="M16 7c-2 2 2 4 0 6M24 7c-2 2 2 4 0 6"/><circle class="dot" cx="20" cy="26" r="3"/>',
		'sensor'    => '<path d="M12 30a10 10 0 0 1 16-16M8 26a14 14 0 0 1 22-18M16 32a6 6 0 0 1 8-10"/><circle class="dot" cx="28" cy="28" r="3.5"/>',
		'body'      => '<circle cx="20" cy="8" r="4"/><path d="M20 13v13M11 18h18M20 26l-6 9M20 26l6 9"/><circle class="dot" cx="20" cy="19" r="2.8"/>',
		'fizra'     => '<path d="M11 13v14M29 13v14M6 17v6M34 17v6M11 20h18"/><circle class="dot" cx="20" cy="20" r="3.5"/>',
		'sos'       => '<circle cx="20" cy="20" r="14"/><circle cx="20" cy="20" r="6"/><path d="M10 10l5.8 5.8M30 10l-5.8 5.8M10 30l5.8-5.8M30 30l-5.8-5.8"/><circle class="dot" cx="20" cy="20" r="2.5"/>',
		'control'   => '<path d="M31 14A12 12 0 0 0 9 18M9 26a12 12 0 0 0 22 4M31 8v6h-6M9 32v-6h6"/><circle class="dot" cx="20" cy="20" r="3.5"/>',
		'post'      => '<rect x="8" y="6" width="24" height="28" rx="3"/><path d="M14 14h12M14 20h12M14 26h7"/><circle class="dot" cx="29" cy="30" r="4"/>',
		'practice'  => '<circle cx="20" cy="20" r="14" stroke-dasharray="2 4"/><circle class="dot" cx="20" cy="20" r="6"/>',
	);
}

function zl_type_glyph( $post_id = 0, $size = 40 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$g = zl_type_glyphs();
	$key = 'practice';
	if ( 'post' === get_post_type( $post_id ) ) {
		$key = 'post';
	} else {
		$types = get_post_meta( $post_id, 'teh_type', true );
		if ( is_array( $types ) ) {
			foreach ( $types as $t ) { if ( isset( $g[ $t ] ) ) { $key = $t; break; } }
		}
	}
	return '<svg class="zl-glyph" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 40 40" aria-hidden="true">' . $g[ $key ] . '</svg>';
}

function zl_choice_labels( $name ) {
	static $cache = array();
	if ( isset( $cache[ $name ] ) ) return $cache[ $name ];
	$cache[ $name ] = array();
	if ( function_exists( 'acf_get_field' ) ) {
		$f = acf_get_field( $name );
		if ( $f && ! empty( $f['choices'] ) ) $cache[ $name ] = array_map( 'wp_strip_all_tags', $f['choices'] );
	}
	return $cache[ $name ];
}

function zl_card_text( $post_id ) {
	$small = function_exists( 'get_field' ) ? get_field( 'small_text', $post_id ) : '';
	if ( ! $small ) $small = sp_string_limit_words( get_the_excerpt( $post_id ), 20 ) . '...';
	return $small;
}

/* Карточка техники или статьи для сетки .post_list */
function zl_card( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$is_post = 'post' === get_post_type( $post_id );
	$big     = function_exists( 'get_field' ) ? get_field( 'big', $post_id ) : '';
	$fav     = '1' === (string) get_post_meta( $post_id, 'favorite', true );
	$widget  = get_post_meta( $post_id, 'ex_widget', true );
	?>
	<a class="item ex zl-cardx <?php echo $is_post ? 'post' : ''; ?> <?php echo esc_attr( $big ? $big : 'small' ); ?>" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
		<span class="zl-cardx__top">
			<?php echo zl_type_glyph( $post_id ); ?>
			<?php if ( $widget ) : ?><span class="zl-cardx__int" title="Интерактивная практика" aria-label="Интерактивная практика">●</span><?php endif; ?>
		</span>
		<div class="content">
			<?php if ( $fav ) : ?><span class="zl-cardx__fav">самое рабочее</span><?php endif; ?>
			<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
			<div class="text"><?php echo wp_kses_post( zl_card_text( $post_id ) ); ?></div>
		</div>
	</a>
	<?php
}

/* Метки техники: состояние, действие, тип — ссылки на отфильтрованную библиотеку */
function zl_tags( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$out = '';
	foreach ( array( 'state' => 'zl_state', 'tech_act' => 'zl_tech_act', 'teh_type' => 'zl_teh_type' ) as $field => $param ) {
		$vals = get_post_meta( $post_id, $field, true );
		if ( ! is_array( $vals ) ) continue;
		$labels = zl_choice_labels( $field );
		foreach ( $vals as $v ) {
			if ( ! isset( $labels[ $v ] ) ) continue;
			$out .= '<a class="zl-tag zl-tag--' . esc_attr( $field ) . '" href="' . esc_url( add_query_arg( $param, $v, zl_ex_archive_url() ) ) . '">' . esc_html( $labels[ $v ] ) . '</a>';
		}
	}
	return $out ? '<div class="zl-tags">' . $out . '</div>' : '';
}

/* URL картинки записи (миниатюра или поле img) */
function zl_post_image( $post_id = 0, $size = 'large' ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), $size );
	if ( $thumb ) return $thumb[0];
	$img = function_exists( 'get_field' ) ? get_field( 'img', $post_id ) : '';
	if ( is_array( $img ) && isset( $img['ID'] ) ) $img = $img['ID'];
	return $img ? (string) wp_get_attachment_image_url( $img, $size ) : '';
}

/* Шапка страницы техники */
function zl_single_head( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	if ( 'ex' === get_post_type( $post_id ) ) {
		zl_ex_head( $post_id );
		return;
	}
	?>
	<header class="zl-single__head">
		<div class="zl-single__top">
			<?php echo zl_type_glyph( $post_id, 48 ); ?>
			<?php if ( is_user_logged_in() ) : ?>
				<a class="zl-single__edit" href="<?php echo esc_url( get_edit_post_link( $post_id ) ); ?>" aria-label="Редактировать"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M14 6l4 4"/></svg></a>
			<?php endif; ?>
		</div>
		<div class="the_category"><?php the_category( ', ', '', $post_id ); ?></div>
		<div class="page_title"><h1><?php echo esc_html( get_the_title( $post_id ) ); ?></h1></div>
		<?php echo zl_tags( $post_id ); ?>
	</header>
	<?php
}

/* Картинка практики внизу страницы */
function zl_single_image( $post_id = 0 ) {
	$url = zl_post_image( $post_id );
	if ( ! $url ) return;
	echo '<figure class="zl-illus"><img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async"></figure>';
}

/* Похожие техники */
function zl_related( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$is_ex   = 'ex' === get_post_type( $post_id );
	$related = ! $is_ex && function_exists( 'get_field' ) ? get_field( 'another', $post_id ) : array();
	$title   = ! $is_ex && function_exists( 'get_field' ) ? get_field( 'another_title', $post_id ) : '';
	if ( ! $title ) $title = 'Похожие техники';

	if ( $is_ex ) {
		$ids = zl_ex_related_ids( $post_id );
	} elseif ( ! empty( $related ) ) {
		$ids = array_map( function ( $p ) { return is_object( $p ) ? $p->ID : (int) $p; }, $related );
	} else {
		$teh  = get_field( 'teh_type', $post_id );
		$meta = is_array( $teh ) ? reset( $teh ) : $teh;
		$ids  = get_posts( array(
			'post_type' => 'ex', 'posts_per_page' => 9, 'orderby' => 'rand', 'fields' => 'ids', 'post_status' => 'publish',
			'meta_key' => 'teh_type', 'meta_value' => $meta, 'meta_compare' => 'LIKE', 'post__not_in' => array( $post_id ),
		) );
	}
	if ( ! $ids ) return;
	echo '<div class="post_list"><h2>' . esc_html( $title ) . '</h2><div>';
	foreach ( $ids as $id ) zl_card( $id );
	echo '</div></div>';
}
