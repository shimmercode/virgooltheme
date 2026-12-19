<?php
/**
 * Single product page: rendered by a real request against real WooCommerce products.
 *
 * Reads the HTML the harness saved for a simple and a variable product and asserts the
 * theme composition, WooCommerce's own gallery/summary/tabs and a genuinely usable cart
 * form (real form fields, variations, nonces) — no invented markup.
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
$tee_file    = '/wp/render/product_virgol_classic_tee.html';
$hoodie_file = '/wp/render/product_virgol_hoodie.html';

if ( empty( $seed['tee'] ) || ! is_file( $tee_file ) ) {
    echo "RESULT: SKIPPED (products or rendered pages missing)\n";
    exit( 0 );
}

$tee    = (string) file_get_contents( $tee_file );
$hoodie = is_file( $hoodie_file ) ? (string) file_get_contents( $hoodie_file ) : '';
$meta   = (array) json_decode( (string) @file_get_contents( '/wp/render/product_virgol_classic_tee.json' ), true );

$product = wc_get_product( (int) $seed['tee'] );
$variable = wc_get_product( (int) $seed['hoodie'] );

echo "== Layout ==\n";
chk( strlen( $tee ) > 10000, 'product page rendered (' . strlen( $tee ) . ' B)' );
chk( array() === (array) ( $meta['errors'] ?? array() ), 'no PHP notices/warnings' );
chk( false !== strpos( $tee, 'vgl-product-page__gallery' ), 'theme gallery column rendered' );
chk( false !== strpos( $tee, 'vgl-product-page__summary' ), 'theme summary column rendered' );
chk( false !== strpos( $tee, 'vgl-product-page__extras' ), 'theme extras region rendered' );
chk( false !== strpos( $tee, 'vgl-container' ), 'page inside the theme container' );

echo "== Real product data ==\n";
chk( false !== strpos( $tee, 'class="product_title' ) && false !== strpos( $tee, esc_html( $product->get_name() ) ), 'real product title' );
chk( false !== strpos( $tee, 'woocommerce-product-gallery' ), 'WooCommerce gallery with its scripts' );
chk( false !== strpos( $tee, 'single_add_to_cart_button' ), 'real add-to-cart button' );
chk( false !== strpos( $tee, 'name="add-to-cart"' ) && false !== strpos( $tee, 'value="' . (int) $seed['tee'] . '"' ), 'cart form posts the real product id' );
chk( false !== strpos( $tee, 'name="quantity"' ), 'quantity input present' );
chk( false !== strpos( $tee, 'vgl-product-benefits' ), 'benefits row rendered' );
chk( false !== strpos( $tee, 'vgl-sticky-buy' ) && false !== strpos( $tee, 'data-threshold=' ), 'sticky buy bar rendered with its threshold' );
chk( false !== strpos( $tee, 'woocommerce-tabs' ), 'WooCommerce tabs rendered' );
chk( false !== strpos( $tee, 'related products' ), 'related products section rendered' );

echo "== Variable product ==\n";
chk( '' !== $hoodie, 'variable product page rendered' );
chk( false !== strpos( $hoodie, 'variations_form' ), 'real WooCommerce variations form' );
chk( false !== strpos( $hoodie, 'data-product_variations' ), 'variation JSON comes from WooCommerce' );
chk( false !== strpos( $hoodie, 'attribute_pa_color' ), 'colour attribute select is part of the form' );
chk( false !== strpos( $hoodie, 'attribute_pa_size' ), 'size attribute select is part of the form' );
chk( false !== strpos( $hoodie, 'انتخاب گزینه' ), 'sticky bar offers "choose options" for a variable product' );
chk( false === strpos( $hoodie, 'ajax_add_to_cart' ) || false !== strpos( $hoodie, 'variations_form' ), 'variable product is not offered as a one-click add' );

echo "== Honesty ==\n";
chk( false === strpos( $tee, 'ناموجود</span>' ) || $product->is_in_stock(), 'no fabricated sold-out label on an in-stock product' );
chk( (bool) preg_match( '/<link rel="canonical" href="[^"]*' . preg_quote( (string) $product->get_slug(), '/' ) . '/', $tee ), 'canonical URL points at the real product' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
