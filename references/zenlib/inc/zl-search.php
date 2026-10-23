<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/zl-ex-illustrations.php';
require_once __DIR__ . '/zl-ex-catalog.php';

function zl_ex_filter_fields() {
	return array(
		'state'    => 'Состояние',
		'tech_act' => 'Результат',
		'teh_type' => 'Метод',
	);
}

function zl_ex_filter_values( $source ) {
	$values = array();
	foreach ( zl_ex_filter_fields() as $name => $label ) {
		$input = isset( $source[ 'zl_' . $name ] ) ? wp_unslash( $source[ 'zl_' . $name ] ) : array();
		$input = is_array( $input ) ? $input : array( $input );
		$input = array_filter( array_slice( $input, 0, 50 ), 'is_string' );
		$values[ $name ] = array_values( array_unique( array_intersect( $input, array_keys( zl_choice_labels( $name ) ) ) ) );
	}
	$shelf = isset( $source['zl_shelf'] ) && is_string( $source['zl_shelf'] ) ? wp_unslash( $source['zl_shelf'] ) : 'all';
	$values['shelf'] = isset( zl_ex_shelves()[ $shelf ] ) ? $shelf : 'all';
	$values['favorite'] = isset( $source['zl_favorite'] ) && is_scalar( $source['zl_favorite'] ) && '1' === (string) $source['zl_favorite'];
	if ( $values['favorite'] && 'all' === $values['shelf'] ) {
		$values['shelf'] = 'favorite';
	}
	$values['search'] = isset( $source['zl_search'] ) && is_string( $source['zl_search'] ) ? sanitize_text_field( wp_unslash( $source['zl_search'] ) ) : '';
	$values['search'] = mb_substr( $values['search'], 0, 160 );
	$values['page'] = isset( $source['zl_page'] ) && is_scalar( $source['zl_page'] ) ? min( 100000, max( 1, absint( $source['zl_page'] ) ) ) : 1;
	return $values;
}

function zl_ex_filter_catalog() {
	static $catalog;
	if ( isset( $catalog ) ) {
		return $catalog;
	}
	$ids = get_posts( array(
		'post_type' => 'ex',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'fields' => 'ids',
		'orderby' => 'ID',
		'order' => 'ASC',
		'no_found_rows' => true,
	) );
	update_meta_cache( 'post', $ids );
	$catalog = array();
	foreach ( $ids as $id ) {
		$row = array(
			'id' => (int) $id,
			'shelves' => zl_ex_post_shelves( $id ),
			'kind' => zl_ex_kind( $id ),
			'stinky' => (int) get_post_meta( $id, 'stinky', true ),
			'favorite' => '' === (string) get_post_meta( $id, 'favorite', true ) ? 4 : (int) get_post_meta( $id, 'favorite', true ),
		);
		foreach ( zl_ex_filter_fields() as $name => $label ) {
			$row[ $name ] = array_filter( (array) get_post_meta( $id, $name, true ), 'is_string' );
		}
		$catalog[] = $row;
	}
	usort( $catalog, function ( $a, $b ) {
		return ( $b['stinky'] <=> $a['stinky'] ) ?: ( $a['favorite'] <=> $b['favorite'] ) ?: ( $a['id'] <=> $b['id'] );
	} );
	return $catalog;
}

function zl_ex_filter_query_args( $values ) {
	$ids = array();
	foreach ( zl_ex_filter_catalog() as $row ) {
		$shelf = $values['shelf'];
		if ( 'tests' === $shelf && 'test' !== $row['kind'] ) {
			continue;
		}
		if ( isset( zl_ex_shelf_choices()[ $shelf ] ) && ! in_array( $shelf, $row['shelves'], true ) ) {
			continue;
		}
		if ( ( $values['favorite'] || 'favorite' === $shelf ) && 1 !== $row['favorite'] ) {
			continue;
		}
		foreach ( zl_ex_filter_fields() as $name => $label ) {
			if ( $values[ $name ] && ! array_intersect( $values[ $name ], $row[ $name ] ) ) {
				continue 2;
			}
		}
		$ids[] = $row['id'];
	}
	return array(
		'post_type' => 'ex',
		'post_status' => 'publish',
		'post__in' => $ids ? $ids : array( 0 ),
		'orderby' => 'post__in',
		'posts_per_page' => 30,
		'paged' => $values['page'],
		's' => $values['search'],
		'ignore_sticky_posts' => true,
	);
}

add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'ex' ) ) {
		return;
	}
	foreach ( zl_ex_filter_query_args( zl_ex_filter_values( $_GET ) ) as $key => $value ) {
		$query->set( $key, $value );
	}
}, 30 );

function zl_ex_filter_form( $values ) {
	$active = '' !== $values['search'];
	foreach ( zl_ex_filter_fields() as $name => $label ) {
		$active = $active || ! empty( $values[ $name ] );
	}
	?>
	<form class="zl-ex-filter" id="zl-ex-filter" method="get" action="<?php echo esc_url( zl_ex_archive_url() ); ?>" aria-label="Фильтр упражнений">
		<div class="zl-ex-shelves" role="group" aria-label="Полки библиотеки">
			<?php foreach ( zl_ex_shelves() as $key => $shelf ) : ?>
			<label class="zl-ex-shelf"><input type="radio" name="zl_shelf" value="<?php echo esc_attr( $key ); ?>" <?php checked( $values['shelf'], $key ); ?>><span><?php echo zl_ex_illustration( $shelf[2] ); ?><span><?php echo esc_html( $shelf[0] ); ?></span></span></label>
			<?php endforeach; ?>
		</div>
		<div class="zl-ex-filter__bar"><button class="zl-btn" type="button" data-ex-panel-toggle aria-expanded="<?php echo $active ? 'true' : 'false'; ?>" aria-controls="zl-ex-filter-panel">Фильтры <span data-ex-filter-number></span><span aria-hidden="true">⌄</span></button><a class="zl-ex-reset" data-ex-reset href="<?php echo esc_url( zl_ex_archive_url() ); ?>">Сбросить</a></div>
		<div class="zl-ex-filter__panel" id="zl-ex-filter-panel"><div class="zl-ex-filter__panel-inner">
			<label class="zl-ex-filter__search">Поиск<input type="search" name="zl_search" value="<?php echo esc_attr( $values['search'] ); ?>" placeholder="Найти упражнение" maxlength="160"></label>
			<div class="zl-ex-filter__groups">
				<?php foreach ( zl_ex_filter_fields() as $name => $label ) : ?>
				<section class="zl-ex-filter__group">
					<h2><button type="button" class="zl-ex-filter__toggle" aria-expanded="true" aria-controls="zl-filter-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?><span aria-hidden="true">⌄</span></button></h2>
					<div class="zl-ex-filter__body" id="zl-filter-<?php echo esc_attr( $name ); ?>"><div class="zl-ex-filter__choices">
						<?php foreach ( zl_choice_labels( $name ) as $value => $text ) : ?>
						<label class="zl-ex-filter__choice"><input type="checkbox" name="zl_<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( (string) $value, $values[ $name ], true ) ); ?>><span><?php echo esc_html( $text ); ?></span></label>
						<?php endforeach; ?>
					</div></div>
				</section>
				<?php endforeach; ?>
			</div>
		</div></div>
		<div class="zl-ex-selected" data-ex-selected aria-label="Выбранные фильтры"></div>
		<button type="submit" class="zl-btn zl-ex-filter__submit">Показать</button>
	</form>
	<?php
}

function zl_ex_filter_cards( $query ) {
	if ( ! $query->have_posts() ) {
		echo '<p class="zl-ex-empty">Упражнения не найдены. Попробуй изменить фильтры.</p>';
		return;
	}
	while ( $query->have_posts() ) {
		$query->the_post();
		zl_ex_archive_card( get_the_ID() );
	}
}

function zl_ex_filter_pagination( $query, $values ) {
	$page = $values['page'];
	if ( $page >= (int) $query->max_num_pages ) {
		return;
	}
	$args = array( 'zl_page' => $page + 1, 'zl_shelf' => $values['shelf'] );
	foreach ( zl_ex_filter_fields() as $name => $label ) {
		if ( $values[ $name ] ) {
			$args[ 'zl_' . $name ] = $values[ $name ];
		}
	}
	if ( $values['search'] ) {
		$args['zl_search'] = $values['search'];
	}
	if ( $values['favorite'] ) {
		$args['zl_favorite'] = 1;
	}
	printf( '<a class="zl-btn" data-ex-more="%1$d" href="%2$s">Показать ещё</a>', (int) $args['zl_page'], esc_url( add_query_arg( $args, zl_ex_archive_url() ) ) );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_post_type_archive( 'ex' ) ) {
		return;
	}
	if ( ! is_file( get_theme_file_path( 'css/zl-ex-filter.css' ) ) || ! is_file( get_theme_file_path( 'js/zl-ex-filter.js' ) ) ) {
		return;
	}
	wp_enqueue_style( 'zl-ex-filter', get_theme_file_uri( 'css/zl-ex-filter.css' ), array( 'zl-design' ), filemtime( get_theme_file_path( 'css/zl-ex-filter.css' ) ) );
	wp_enqueue_script( 'zl-ex-filter', get_theme_file_uri( 'js/zl-ex-filter.js' ), array(), filemtime( get_theme_file_path( 'js/zl-ex-filter.js' ) ), true );
	wp_localize_script( 'zl-ex-filter', 'ZL_EX_FILTER', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
}, 40 );

function zl_ex_filter_ajax() {
	$values = zl_ex_filter_values( $_GET );
	$query = new WP_Query( zl_ex_filter_query_args( $values ) );
	ob_start();
	zl_ex_filter_cards( $query );
	$cards = ob_get_clean();
	wp_reset_postdata();
	ob_start();
	zl_ex_filter_pagination( $query, $values );
	$pagination = ob_get_clean();
	wp_send_json_success( array(
		'cards' => $cards,
		'pagination' => $pagination,
		'total' => (int) $query->found_posts,
		'page' => $values['page'],
		'shelf_title' => zl_ex_shelves()[ $values['shelf'] ][0],
		'shelf_description' => zl_ex_shelves()[ $values['shelf'] ][1],
	) );
}

add_action( 'wp_ajax_zl_ex_filter', 'zl_ex_filter_ajax' );
add_action( 'wp_ajax_nopriv_zl_ex_filter', 'zl_ex_filter_ajax' );

