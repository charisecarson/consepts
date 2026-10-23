<?php
ob_start();
require __DIR__ . '/ex-filter.test.php';
ob_end_clean();

function get_header() {
	echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
	foreach ( array( 'style.css', 'css/responsive.css', 'css/zl.css', 'css/zl-design.css', 'css/zl-ex-filter.css' ) as $file ) {
		echo '<link rel="stylesheet" href="/' . $file . '">';
	}
	echo '</head><body>';
}

function get_footer() {
	echo '<script>window.ZL_EX_FILTER={ajax:"/wp-admin/admin-ajax.php"};</script><script src="/js/zl-ex-filter.js"></script></body></html>';
}

parse_str( $argv[1] ?? '', $_GET );
$wp_query = new WP_Query( zl_ex_filter_query_args( zl_ex_filter_values( $_GET ) ) );
require dirname( __DIR__ ) . '/archive-ex.php';
