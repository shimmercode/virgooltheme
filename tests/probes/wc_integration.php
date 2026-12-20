<?php
/**
 * Real WooCommerce integration probe (P1).
 *
 * Runs against an actual WooCommerce 11.x installation with a real product
 * catalogue. Nothing here is mocked: every value asserted below is read back from
 * WooCommerce's own objects, queries and cart.
 */
ini_set('display_errors','1');
error_reporting(E_ALL);
register_shutdown_function(function(){
  $e = error_get_last();
  if ($e) { file_put_contents('php://stderr', "LAST: {$e['message']} in {$e['file']}:{$e['line']}\n"); }
});
require '/wp/wp-load.php';
wp_set_current_user( 1 );

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

use VIRGOL\Core\Commerce\WooStatus;
use VIRGOL\Core\Commerce\ProductAdapter;
use VIRGOL\Core\Commerce\QueryAdapter;
use VIRGOL\Core\Commerce\VariationAdapter;
use VIRGOL\Core\Commerce\CartAdapter;
use VIRGOL\Core\Commerce\CustomerAdapter;
use VIRGOL\Core\Commerce\Integration;

echo "== Presence ==\n";
chk( WooStatus::active(), 'real WooCommerce detected (WC ' . WooStatus::version() . ')' );
chk( WooStatus::installed(), 'installed() true for an active store' );
chk( 'active' === WooStatus::status()['state'], 'status state is active' );
chk( 'woocommerce/woocommerce.php' === WooStatus::status()['plugin_file'], 'plugin file resolved' );
chk( '' !== WooStatus::currency(), 'currency resolved (' . WooStatus::currency() . ')' );
chk( WooStatus::cart_available(), 'cart available on this request' );
chk( ! WooStatus::diagnostics()['shim_only'], 'shim_not mistaken for the store' );
chk( Integration::booted(), 'integration booted once' );

$seed = (array) get_option( 'virgol_seed', array() );
chk( isset( $seed['tee'], $seed['hoodie'] ), 'seed fixtures present' );

echo "== ProductAdapter (simple, on sale) ==\n";
$tee = ProductAdapter::get( (int) $seed['tee'] );
chk( ! empty( $tee ), 'product normalised' );
chk( 'simple' === $tee['type'], 'type from WC (simple)' );
chk( 49.99 === (float) $tee['regular_price'], 'regular price from WC (49.99)' );
chk( 34.99 === (float) $tee['sale_price'], 'sale price from WC (34.99)' );
chk( true === $tee['on_sale'], 'on_sale from WC' );
chk( 30 === (int) $tee['discount_percent'], 'discount % computed from real prices (30)' );
chk( 4.5 === (float) $tee['rating'], 'average rating from WC reviews (4.5)' );
chk( 2 === (int) $tee['review_count'], 'review count from WC (2)' );
chk( true === $tee['has_rating'], 'has_rating true' );
chk( 'instock' === $tee['stock_status'] && 12 === $tee['stock_quantity'], 'stock state and quantity from WC' );
chk( in_array( 'Apparel', array_column( $tee['categories'], 'name' ), true ), 'category term from WC' );
chk( '' !== $tee['permalink'], 'permalink resolved' );
chk( false !== strpos( $tee['price_html'], 'del' ) || '' !== wp_strip_all_tags( $tee['price_html'] ), 'price HTML is WooCommerce markup' );

echo "== ProductAdapter (out of stock) ==\n";
$cap = ProductAdapter::get( (int) $seed['cap'] );
chk( false === $cap['is_in_stock'], 'out-of-stock product reports not in stock' );
chk( 'outofstock' === $cap['stock_status'], 'stock_status from WC' );
chk( 0 === (int) $cap['discount_percent'], 'no discount reported when not on sale' );

echo "== ProductAdapter (variable) ==\n";
$hoodie = ProductAdapter::get( (int) $seed['hoodie'] );
chk( 'variable' === $hoodie['type'], 'variable type from WC' );
chk( 4 === (int) $hoodie['variation_count'], 'variation count from WC children (4)' );
chk( 2 === count( $hoodie['attributes'] ), 'both attributes surfaced' );

echo "== ProductAdapter edge cases ==\n";
chk( array() === ProductAdapter::get( 999999 ), 'missing product id yields empty array (no fabrication)' );
chk( array() === ProductAdapter::get( 'not-a-product' ), 'non-product input yields empty array' );

echo "== QueryAdapter ==\n";
$page = QueryAdapter::products( array( 'limit' => 20, 'category' => array( 'apparel' ) ) );
$apparel_ids = wc_get_products( array( 'category' => array( 'apparel' ), 'limit' => -1, 'return' => 'ids' ) );
$page_ids    = array_map( static fn( $p ) => (int) $p->get_id(), $page['products'] );
chk( count( $apparel_ids ) > 0 && (int) $page['total'] === count( $apparel_ids ), 'category query total matches WooCommerce (' . $page['total'] . '/' . count( $apparel_ids ) . ')' );
chk( count( $page['products'] ) === count( $apparel_ids ), 'products returned' );
chk( array() === array_diff( $page_ids, array_map( 'intval', $apparel_ids ) ), 'every returned product is in the requested category' );
chk( $page['products'][0] instanceof WC_Product, 'query returns real WC_Product objects' );

$asc = QueryAdapter::products( array( 'orderby' => 'price', 'order' => 'ASC', 'limit' => 20 ) );
$first = $asc['products'][0] ?? null;
$catalogue_prices = array_values( array_filter( array_map(
    static fn( $id ) => (float) wc_get_product( $id )->get_price(),
    wc_get_products( array( 'limit' => -1, 'return' => 'ids' ) )
), static fn( $price ) => $price > 0 ) );
chk( $first instanceof WC_Product && abs( (float) $first->get_price() - min( $catalogue_prices ) ) < 0.001, 'orderby price ASC starts with the real cheapest product' );
chk( (float) $asc['products'][0]->get_price() <= (float) $asc['products'][1]->get_price(), 'prices ascend' );

$on_sale = QueryAdapter::products( array( 'on_sale' => true, 'limit' => 20 ) );
$on_sale_ids = array_map( static fn( $p ) => $p->get_id(), $on_sale['products'] );
chk( in_array( (int) $seed['tee'], $on_sale_ids, true ), 'on_sale filter includes the discounted simple product' );
chk( in_array( (int) $seed['hoodie'], $on_sale_ids, true ), 'on_sale filter includes the variable product with sale variations' );
chk( ! in_array( (int) $seed['mug'], $on_sale_ids, true ), 'on_sale filter excludes products not on sale' );

$priced = QueryAdapter::products( array( 'min_price' => 30, 'max_price' => 40, 'limit' => 20 ) );
$priced_ids = array_map( static fn( $p ) => $p->get_id(), $priced['products'] );
chk( in_array( (int) $seed['tee'], $priced_ids, true ), 'price range includes 34.99' );
chk( ! in_array( (int) $seed['mug'], $priced_ids, true ), 'price range excludes 18.50' );

$by_attr = QueryAdapter::products( array( 'attribute' => array( 'pa_color' => array( '1e3a8a' ) ), 'limit' => 20 ) );
$attr_ids = array_map( static fn( $p ) => $p->get_id(), $by_attr['products'] );
chk( in_array( (int) $seed['hoodie'], $attr_ids, true ), 'attribute filter matches the blue variation parent' );
$attr_expected = wc_get_products(
    array(
        'limit'  => -1,
        'return' => 'ids',
        'tax_query' => array(
            array(
                'taxonomy' => 'pa_color',
                'field'    => 'slug',
                'terms'    => array( '1e3a8a' ),
            ),
        ),
    )
);
sort( $attr_ids );
$attr_expected = array_map( 'intval', $attr_expected );
sort( $attr_expected );
chk( $attr_expected === $attr_ids && $attr_ids !== array(), 'attribute filter returns exactly WooCommerce\'s matching set (' . count( $attr_ids ) . ')' );

$search = QueryAdapter::products( array( 'search' => 'Classic Tee', 'limit' => 20 ) );
chk( 1 === (int) $search['total'] && (int) $search['products'][0]->get_id() === (int) $seed['tee'], 'search finds the product by name' );

$instock = QueryAdapter::products( array( 'in_stock' => true, 'limit' => 20 ) );
$instock_ids = array_map( static fn( $p ) => $p->get_id(), $instock['products'] );
chk( ! in_array( (int) $seed['cap'], $instock_ids, true ), 'in_stock filter excludes the sold-out product' );

$ids = QueryAdapter::products( array( 'return' => 'ids', 'limit' => 20, 'category' => array( 'apparel' ) ) );
chk( count( $ids['products'] ) === (int) $page['total'] && is_int( $ids['products'][0] ), 'return=ids yields ids (same set as the product query)' );

$related = QueryAdapter::related( (int) $seed['tee'], 4 );
chk( is_array( $related ), 'related query runs without error' );
chk( 0 === count( array_filter( $related, static fn( $p ) => ! $p instanceof WC_Product ) ), 'related products are all real WC_Product objects' );

chk( 2 <= QueryAdapter::on_sale_count(), 'on-sale catalogue count is real (' . QueryAdapter::on_sale_count() . ')' );

echo "== VariationAdapter ==\n";
$variations = VariationAdapter::variations( (int) $seed['hoodie'] );
chk( 4 === count( $variations ), 'four variations normalised' );
$oos = array_filter( $variations, static fn( $v ) => false === $v['is_in_stock'] );
chk( 1 === count( $oos ), 'the out-of-stock variation is reported as such' );
chk( isset( $variations[0]['attributes']['attribute_pa_color'] ), 'variation attributes carry the pa_ keys' );

$attrs = VariationAdapter::attributes( (int) $seed['hoodie'] );
chk( 2 === count( $attrs ), 'two variation attributes' );
$color = $attrs[0]['name'] === 'pa_color' ? $attrs[0] : $attrs[1];
$real_colour_terms = get_terms( array( 'taxonomy' => 'pa_color', 'hide_empty' => false ) );
chk( count( $color['terms'] ) === count( $real_colour_terms ) && count( $real_colour_terms ) > 0, 'colour terms resolved from WC (' . count( $color['terms'] ) . ')' );
$swatch_colors = array_filter( array_column( $color['terms'], 'color' ) );
chk( 2 === count( $swatch_colors ), 'hex slugs produce swatch colours (' . implode( ', ', $swatch_colors ) . ')' );

$oos_ids = array_values( $oos );
$single  = VariationAdapter::get( (int) ( $oos_ids ? $oos_ids[0]['id'] : 0 ) );
chk( isset( $single['parent_id'] ) && (int) $single['parent_id'] === (int) $seed['hoodie'], 'single variation resolves to its parent' );

echo "== CartAdapter ==\n";
if ( WooStatus::cart_available() ) {
    WC()->cart->empty_cart();
    $add = CartAdapter::add( (int) $seed['tee'], 2 );
    chk( true === $add['success'], 'add_to_cart accepted by WooCommerce' );
    chk( 2 === (int) $add['count'], 'cart count reflects the added quantity' );

    $snap = CartAdapter::snapshot();
    chk( 1 === count( $snap['items'] ), 'snapshot has one line' );
    chk( 2 === (int) $snap['items'][0]['quantity'], 'line quantity is 2' );
    chk( 69.98 === round( (float) $snap['items'][0]['line_subtotal'], 2 ), 'line subtotal is WooCommerce\'s own (69.98)' );
    chk( 69.98 === round( (float) $snap['subtotal'], 2 ), 'cart subtotal from WooCommerce' );
    chk( '' === trim( wp_strip_all_tags( $snap['total_html'] ) ) ? false : true, 'total HTML present' );
    chk( WooStatus::currency() === $snap['currency'], 'cart currency matches store currency' );

    $upd = CartAdapter::update( $snap['items'][0]['key'], 3 );
    chk( true === $upd['success'] && 3 === (int) $upd['count'], 'quantity update applied' );

    $snap2 = CartAdapter::snapshot();
    chk( 104.97 === round( (float) $snap2['subtotal'], 2 ), 'subtotal recalculated by WooCommerce (104.97)' );

    $rem = CartAdapter::remove( $snap['items'][0]['key'] );
    chk( true === $rem['success'] && 0 === (int) $rem['count'], 'line removed' );
    chk( 0 === count( CartAdapter::snapshot()['items'] ), 'cart empty afterwards' );

    // A variable product requires a variation: WooCommerce must reject the bare add,
    // and the adapter must pass that verdict through instead of faking success.
    $bad = CartAdapter::add( (int) $seed['hoodie'], 1 );
    chk( false === $bad['success'], 'adding a variable product without a variation is rejected by WC' );
    $good = CartAdapter::add( (int) $seed['hoodie'], 1, (int) $seed['hoodie'] > 0 ? (int) ( $variations[0]['id'] ?? 0 ) : 0 );
    chk( true === $good['success'], 'adding a real variation succeeds' );
    WC()->cart->empty_cart();
} else {
    echo "  SKIP  cart unavailable in this context\n";
}

echo "== CustomerAdapter ==\n";
chk( array() === CustomerAdapter::orders( 0, 5 ), 'no orders for a guest yields empty array' );
chk( array() === CustomerAdapter::orders( 424242, 5 ), 'unknown customer yields empty array' );

echo "== Templates ==\n";
ob_start();
Integration::before_main_content();
Integration::after_main_content();
$wrap = ob_get_clean();
chk( false !== strpos( $wrap, 'vgl-container' ) && false !== strpos( $wrap, 'vgl-shop' ), 'theme wrappers replace the WooCommerce defaults' );
chk( false === has_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper' ), 'default WC content wrapper removed' );
chk( false !== has_action( 'woocommerce_before_main_content', array( Integration::class, 'before_main_content' ) ), 'theme wrapper hooked once' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
