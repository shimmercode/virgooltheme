<?php
/**
 * Test-only fixture: makes the shop archive paginate.
 *
 * WooCommerce derives the loop page size from rows × columns (16 by default), so the
 * only way to exercise pagination with a small catalogue is its documented
 * `loop_shop_per_page` filter. A temporary mu-plugin provides it for the render
 * requests; `shop_pages_restore.php` removes it again.
 */
require '/wp/wp-load.php';

$mu = WP_CONTENT_DIR . '/mu-plugins/zz-virgol-test-pagination.php';

if ( ! is_dir( dirname( $mu ) ) ) {
	wp_mkdir_p( dirname( $mu ) );
}

file_put_contents(
	$mu,
	"<?php\n// VIRGOL test fixture: forces a small page size so pagination is exercised.\nadd_filter( 'loop_shop_per_page', static fn () => 5, 20 );\n"
);

echo "SHOP_PAGES=5 (temporary loop_shop_per_page filter installed)\n";
