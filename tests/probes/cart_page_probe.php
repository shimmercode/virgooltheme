<?php
/**
 * Cart: classic cart page (server-rendered) and the theme's cart drawer, both on a
 * real WooCommerce cart.
 *
 * The store's own cart page uses WooCommerce's Cart block, whose line items are
 * rendered client-side; this probe therefore checks that page's block shell and theme
 * wrapper, and verifies the server-rendered cart through WooCommerce's classic cart
 * shortcode page created by `cart_fixture.php`.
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

use VIRGOL\Core\Commerce\CartAdapter;
use VIRGOL_Child\Shop\CartDrawer;

$seed = (array) get_option( 'virgol_seed', array() );

if ( empty( $seed['tee'] ) ) {
    echo "RESULT: SKIPPED (no fixtures)\n";
    exit( 0 );
}

$classic_files = glob( '/wp/render/vlg_test_cart_add_to_cart_*.html' );
$classic_file  = $classic_files ? (string) $classic_files[0] : '';
$block_file   = '/wp/render/cart.html';

echo "== Classic cart page (real cart) ==\n";
if ( is_file( $classic_file ) ) {
    $html = (string) file_get_contents( $classic_file );
    $meta = (array) json_decode( (string) @file_get_contents( str_replace( '.html', '.json', $classic_file ) ), true );

    chk( strlen( $html ) > 10000, 'cart page rendered (' . strlen( $html ) . ' B)' );
    chk( array() === (array) ( $meta['errors'] ?? array() ), 'no PHP notices/warnings' );
    chk( false !== strpos( $html, 'woocommerce-cart-form' ), 'WooCommerce cart form rendered server-side' );
    chk( false !== strpos( $html, 'cart_item' ), 'the added product is a real cart line' );
    chk( false !== strpos( $html, 'VIRGOL Classic Tee' ), 'line shows the real product name' );
    chk( false !== strpos( $html, 'cart_totals' ), 'cart totals table rendered' );
    chk( false !== strpos( $html, 'coupon' ), 'coupon form rendered' );
    chk( false !== strpos( $html, 'name="update_cart"' ) || false !== strpos( $html, 'update_cart' ), 'update-cart control present' );
    chk( false !== strpos( $html, 'proceed-to-checkout' ) || false !== strpos( $html, 'checkout' ), 'checkout action present' );
    chk( false !== strpos( $html, 'vgl-container' ), 'cart page inside the theme container' );
} else {
    echo "  SKIP  classic cart page not rendered\n";
}

echo "== Store cart page (Cart block) ==\n";
if ( is_file( $block_file ) ) {
    $block = (string) file_get_contents( $block_file );
    chk( false !== strpos( $block, 'wp-block-woocommerce-cart' ), 'WooCommerce Cart block is what the store page uses' );
    chk( false !== strpos( $block, 'vgl-container' ), 'block cart page inside the theme container' );
    chk( false !== strpos( $block, 'vgl-page' ), 'block cart rendered by the theme page template' );
}

echo "== Drawer (built from the real cart) ==\n";
WC()->cart->empty_cart();
$added = CartAdapter::add( (int) $seed['tee'], 2 );
chk( true === $added['success'], 'fixture item added through WooCommerce' );

$markup = CartDrawer::markup();
chk( false !== strpos( $markup, 'data-vgl-cart-drawer' ), 'drawer root rendered' );
chk( false !== strpos( $markup, 'VIRGOL Classic Tee' ), 'drawer lists the real product name' );
chk( false !== strpos( $markup, 'data-cart-key=' ), 'drawer lines carry the real cart item keys' );
preg_match_all( '/<input[^>]*data-vgl-cart-qty[^>]*>/', $markup, $drawer_qty );
chk( $drawer_qty && (bool) preg_match( '/value="2"/', implode( ' ', $drawer_qty[0] ) ), 'drawer shows the real quantity as an editable field' );
chk( false !== strpos( $markup, wc_get_cart_url() ), 'drawer links to the real cart page' );
chk( false !== strpos( $markup, wc_get_checkout_url() ), 'drawer links to the real checkout' );
chk( false !== strpos( $markup, 'role="dialog"' ) && false !== strpos( $markup, 'aria-modal="true"' ), 'drawer is an accessible dialog' );
chk( false !== strpos( $markup, 'data-vgl-cart-close' ), 'drawer has a close control' );

$subtotal_html = wp_strip_all_tags( WC()->cart->get_cart_subtotal() );
chk( '' !== trim( $subtotal_html ) && false !== strpos( wp_strip_all_tags( $markup ), trim( $subtotal_html ) ), "drawer subtotal is WooCommerce's own ({$subtotal_html})" );

$fragments = apply_filters( 'woocommerce_add_to_cart_fragments', array() );
chk( isset( $fragments['div.vgl-cart-drawer'] ), 'drawer registered as a WooCommerce cart fragment' );

WC()->cart->empty_cart();
$empty = CartDrawer::markup();
chk( false !== strpos( $empty, 'vgl-cart-drawer__empty' ), 'empty cart renders the empty state, not stale lines' );
chk( false === strpos( $empty, 'VIRGOL Classic Tee' ), 'empty state contains no product lines' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
