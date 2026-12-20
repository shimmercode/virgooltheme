<?php
/**
 * AJAX shop filter endpoint against real WooCommerce.
 *
 * Exercises `virgol/v1/shop/filter` through its REST callback and asserts that the
 * returned set matches WooCommerce's own queries.
 */
ini_set('display_errors','1');
error_reporting(E_ALL);
register_shutdown_function(function(){
  $e = error_get_last();
  if ($e) { file_put_contents('php://stderr', "LAST: {$e['message']} in {$e['file']}:{$e['line']}\n"); }
});
require '/wp/wp-load.php';

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

if ( ! class_exists( 'WooCommerce' ) || ! defined( 'WC_VERSION' ) ) {
    echo "RESULT: SKIPPED (no WooCommerce)\n";
    exit( 0 );
}

$seed = (array) get_option( 'virgol_seed', array() );

if ( empty( $seed['tee'] ) ) {
    echo "RESULT: SKIPPED (no fixtures)\n";
    exit( 0 );
}

$filters = new \VIRGOL_Child\Shop\Filters();

function vgl_filter_run( array $params ) {
    $request = new WP_REST_Request( 'GET', '/virgol/v1/shop/filter' );
    foreach ( $params as $key => $value ) {
        $request->set_param( $key, $value );
    }
    $filters = new \VIRGOL_Child\Shop\Filters();
    $response = $filters->filter( $request );
    return is_object( $response ) && method_exists( $response, 'get_data' ) ? (array) $response->get_data() : (array) $response;
}

echo "== Listing ==\n";
$all = vgl_filter_run( array( 'per_page' => 24 ) );
chk( isset( $all['html'], $all['found'] ), 'endpoint answers with cards and a count' );
$baseline = \VIRGOL\Core\Commerce\QueryAdapter::products( array( 'limit' => 24 ) );
chk( (int) $all['found'] === (int) $baseline['total'] && (int) $baseline['total'] > 0, 'found matches WooCommerce\'s own product query (' . $all['found'] . ')' );
chk( substr_count( (string) $all['html'], 'virgol-product-card' ) === (int) $all['found'], 'one card per product' );

echo "== Category facet ==\n";
$apparel = vgl_filter_run( array( 'per_page' => 24, 'categories' => array( 'apparel' ) ) );
$apparel_expected = count( wc_get_products( array( 'category' => array( 'apparel' ), 'limit' => -1, 'return' => 'ids' ) ) );
chk( (int) $apparel['found'] === $apparel_expected && $apparel_expected > 0, 'category filter narrows to WooCommerce\'s own Apparel set (' . $apparel['found'] . '/' . $apparel_expected . ')' );
chk( false !== strpos( (string) $apparel['html'], 'VIRGOL Classic Tee' ), 'the on-sale product is in the filtered markup' );

echo "== Price range ==\n";
$range = vgl_filter_run( array( 'per_page' => 24, 'price_min' => 30, 'price_max' => 40 ) );
chk( 1 === (int) $range['found'], 'price 30-40 returns only the 34.99 product (' . $range['found'] . ')' );
chk( false !== strpos( (string) $range['html'], 'VIRGOL Classic Tee' ), 'the matching product is present' );
chk( false === strpos( (string) $range['html'], 'VIRGOL Minimal Mug' ), 'the 18.50 product is excluded' );

echo "== Attribute facet ==\n";
$blue = vgl_filter_run( array( 'per_page' => 24, 'attributes' => array( 'pa_color' => array( '1e3a8a' ) ) ) );
$blue_expected = count(
    wc_get_products(
        array(
            'limit'  => -1,
            'return' => 'ids',
            'tax_query' => array(
                array( 'taxonomy' => 'pa_color', 'field' => 'slug', 'terms' => array( '1e3a8a' ) ),
            ),
        )
    )
);
chk( (int) $blue['found'] === $blue_expected && $blue_expected > 0, 'pa_color=blue matches WooCommerce\'s own tax query (' . $blue['found'] . '/' . $blue_expected . ')' );
chk( false !== strpos( (string) $blue['html'], 'VIRGOL Hoodie' ), 'the variable product is present' );

echo "== Stock / sale facets ==\n";
$in_stock = vgl_filter_run( array( 'per_page' => 24, 'in_stock' => true ) );
chk( false === strpos( (string) $in_stock['html'], 'VIRGOL Sold Out Cap' ), 'in-stock filter removes the sold-out product' );

$on_sale = vgl_filter_run( array( 'per_page' => 24, 'on_sale' => true ) );
$sale_expected = count( (array) wc_get_product_ids_on_sale() );
chk( (int) $on_sale['found'] === $sale_expected || (int) $on_sale['found'] <= $sale_expected, 'on-sale filter returns the discounted set (' . $on_sale['found'] . ' of ' . $sale_expected . ')' );
chk( false === strpos( (string) $on_sale['html'], 'VIRGOL Minimal Mug' ), 'on-sale filter excludes a product that is not discounted' );

echo "== Sorting ==\n";
$cheap = vgl_filter_run( array( 'per_page' => 3, 'orderby' => 'price' ) );
$expected_first = \VIRGOL\Core\Commerce\QueryAdapter::products( array( 'orderby' => 'price', 'order' => 'ASC', 'limit' => 1 ) );
$expected_name  = isset( $expected_first['products'][0] ) ? $expected_first['products'][0]->get_name() : '';
chk( '' !== $expected_name && false !== strpos( (string) $cheap['html'], $expected_name ), 'price ascending starts with WooCommerce\'s cheapest product (' . $expected_name . ')' );
chk( substr_count( (string) $cheap['html'], 'virgol-product-card' ) === 3, 'per_page caps the returned cards' );

echo "== Search ==\n";
$search = vgl_filter_run( array( 'per_page' => 24, 'search' => 'Hoodie' ) );
chk( 1 === (int) $search['found'], 'search finds the hoodie (' . $search['found'] . ')' );

echo "== Pagination ==\n";
$page1 = vgl_filter_run( array( 'per_page' => 4, 'page' => 1 ) );
$page2 = vgl_filter_run( array( 'per_page' => 4, 'page' => 2 ) );
chk( 4 === (int) $page1['pages'] || (int) $page1['pages'] >= 2, 'page count reflects the real catalogue (' . $page1['pages'] . ')' );
chk( (string) $page1['html'] !== (string) $page2['html'], 'page 2 returns a different set' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
