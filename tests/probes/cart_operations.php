<?php
/**
 * Cart operations on the real cart.
 *
 * Everything the drawer can do is driven here through the same dispatcher the AJAX
 * endpoint uses (`CartAjax::dispatch()`), so the assertions cover the code path the
 * browser takes: add (simple and variable), change quantity, remove, apply a coupon,
 * have a coupon rejected by WooCommerce, remove a coupon, and end up with an empty cart.
 *
 * No total is ever computed by the test: every expected number comes from
 * `WC()->cart` after WooCommerce applied the operation.
 */
ini_set( 'display_errors', '1' );
error_reporting( E_ALL );

require '/wp/wp-load.php';

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
    echo "RESULT: SKIPPED (no WooCommerce)\n";
    exit( 0 );
}

$seed = (array) get_option( 'virgol_seed', array() );

if ( empty( $seed['tee'] ) || empty( $seed['hoodie'] ) || empty( $seed['mug'] ) ) {
    echo "RESULT: SKIPPED (fixtures missing — run wc_seed.php)\n";
    exit( 0 );
}

use VIRGOL_Child\Shop\CartAjax;
use VIRGOL_Child\Shop\CartDrawer;

$tee    = wc_get_product( (int) $seed['tee'] );
$hoodie = wc_get_product( (int) $seed['hoodie'] );
$mug    = wc_get_product( (int) $seed['mug'] );

WC()->cart->empty_cart();
WC()->cart->remove_coupons();

echo "== Endpoint contract ==\n";
chk( class_exists( CartAjax::class ), 'cart endpoint class loaded' );
chk( false !== has_action( 'wc_ajax_' . CartAjax::ACTION ), 'wc-ajax route registered' );
chk( false !== has_action( 'wp_ajax_nopriv_' . CartAjax::ACTION ), 'logged-out route registered (guests can manage their cart)' );
chk( false !== strpos( CartAjax::endpoint(), CartAjax::ACTION ), 'endpoint URL points at the action: ' . CartAjax::endpoint() );
chk( 1 === wp_verify_nonce( CartAjax::nonce(), CartAjax::ACTION ), 'a fresh nonce verifies for the action (writes are nonce-guarded)' );
chk( false === wp_verify_nonce( 'bogus', CartAjax::ACTION ), 'a forged nonce does not verify' );

echo "\n== Add a simple product through the endpoint ==\n";
$add = CartAjax::dispatch( 'add', array( 'product_id' => (int) $tee->get_id(), 'quantity' => 2 ) );
chk( true === $add['success'], 'add accepted by WooCommerce' );
chk( 2 === (int) $add['cart']['count'], 'response count is WooCommerce\'s (' . $add['cart']['count'] . ')' );
chk( abs( (float) $add['cart']['subtotal'] - (float) WC()->cart->get_subtotal() ) < 0.001, 'subtotal comes from WC(), not from the payload' );
chk( isset( $add['fragments']['div.vgl-cart-drawer'] ), 'drawer fragment returned' );
chk( isset( $add['fragments']['span[data-virgol-cart-count]'] ), 'header counter fragment returned (mini-cart sync)' );

$drawer = (string) $add['fragments']['div.vgl-cart-drawer'];
chk( false !== strpos( $drawer, $tee->get_name() ), 'fragment shows the real product name' );
chk( false !== strpos( $drawer, 'data-vgl-cart-qty=' ), 'fragment carries the quantity control' );
chk( false !== strpos( $drawer, 'data-vgl-cart-remove=' ), 'fragment carries the remove control' );
chk( false !== strpos( $drawer, 'data-vgl-cart-coupon-form' ), 'fragment carries the coupon form' );
preg_match_all( '/<input[^>]*data-vgl-cart-qty[^>]*>/', $drawer, $qty_inputs );
chk( $qty_inputs && (bool) preg_match( '/value="2"/', implode( ' ', $qty_inputs[0] ) ), 'quantity input shows the real quantity' );
chk( false !== strpos( $drawer, 'wc_price' ) || (bool) preg_match( '/woocommerce-Price-amount/', $drawer ), 'line and subtotal prices rendered by wc_price()' );

echo "\n== Add a variable product with its chosen attributes ==\n";
$variations = $hoodie->get_available_variations( 'objects' );
$variation  = null;

foreach ( $variations as $candidate ) {
    if ( $candidate->is_in_stock() && $candidate->is_purchasable() ) {
        $variation = $candidate;
        break;
    }
}

if ( ! $variation ) {
    chk( false, 'no purchasable variation in the fixture' );
} else {
    $attributes = array();
    foreach ( (array) $variation->get_variation_attributes() as $key => $value ) {
        $attributes[ str_replace( 'attribute_', '', (string) $key ) ] = (string) $value;
    }

    $post_attributes = array();
    foreach ( $attributes as $key => $value ) {
        $post_attributes[ 'attribute_' . $key ] = $value;
    }

    $add_var = CartAjax::dispatch(
        'add',
        array(
            'product_id'   => (int) $hoodie->get_id(),
            'quantity'     => 1,
            'variation_id' => (int) $variation->get_id(),
            'attributes'   => $post_attributes,
        )
    );

    chk( true === $add_var['success'], 'variation added through the endpoint' );

    $keys = array_keys( WC()->cart->get_cart() );
    $last = (array) WC()->cart->get_cart_item( end( $keys ) );
    chk( (int) $last['variation_id'] === (int) $variation->get_id(), 'cart line is the chosen variation' );
    chk( $last['variation'] === array_filter( $post_attributes ), 'cart line stores the posted attributes' );
    chk( false !== strpos( (string) $add_var['fragments']['div.vgl-cart-drawer'], 'data-cart-key="' . esc_attr( (string) end( $keys ) ) . '"' ), 'drawer fragment contains the variation line' );
}

echo "\n== Two products: subtotal is the sum WooCommerce reports ==\n";
$lines = WC()->cart->get_cart();
chk( 2 === count( $lines ), 'cart holds both products (' . count( $lines ) . ')' );

$expected_subtotal = 0.0;
foreach ( $lines as $line ) {
    $expected_subtotal += (float) $line['line_subtotal'];
}

$refresh = CartAjax::dispatch( 'refresh' );
chk( abs( (float) $refresh['cart']['subtotal'] - $expected_subtotal ) < 0.001, 'reported subtotal equals WC line subtotals (' . $refresh['cart']['subtotal'] . ')' );
chk( abs( (float) WC()->cart->get_subtotal() - $expected_subtotal ) < 0.001, 'WC()->cart agrees with itself (no theme arithmetic)' );
chk( 3 === (int) $refresh['cart']['count'], 'count counts quantities, not lines (' . $refresh['cart']['count'] . ')' );

echo "\n== Quantity update and removal ==\n";
$tee_key = '';

foreach ( $lines as $key => $line ) {
    if ( (int) $line['product_id'] === (int) $tee->get_id() ) {
        $tee_key = (string) $key;
    }
}

chk( '' !== $tee_key, 'found the simple product line key' );

$qty = CartAjax::dispatch( 'qty', array( 'key' => $tee_key, 'quantity' => 3 ) );
chk( true === $qty['success'], 'quantity update accepted' );
$line = (array) WC()->cart->get_cart_item( $tee_key );
chk( 3 === (int) $line['quantity'], 'line now holds 3' );
chk( abs( (float) $qty['cart']['subtotal'] - (float) WC()->cart->get_subtotal() ) < 0.001, 'subtotal follows the new quantity' );
chk( false !== strpos( (string) $qty['fragments']['div.vgl-cart-drawer'], 'value="3"' ), 'fragment reflects the new quantity' );

$zero = CartAjax::dispatch( 'qty', array( 'key' => $tee_key, 'quantity' => 0 ) );
chk( true === $zero['success'], 'quantity 0 accepted' );
chk( ! isset( WC()->cart->get_cart()[ $tee_key ] ), 'quantity 0 removed the line, as WooCommerce does' );
chk( false === strpos( (string) $zero['fragments']['div.vgl-cart-drawer'], 'data-cart-key="' . esc_attr( $tee_key ) . '"' ), 'removed line is gone from the fragment' );

// Put one line back and remove it explicitly.
CartAjax::dispatch( 'add', array( 'product_id' => (int) $mug->get_id(), 'quantity' => 1 ) );
$mug_key = '';

foreach ( WC()->cart->get_cart() as $key => $line ) {
    if ( (int) $line['product_id'] === (int) $mug->get_id() ) {
        $mug_key = (string) $key;
    }
}

$removed = CartAjax::dispatch( 'remove', array( 'key' => $mug_key ) );
chk( true === $removed['success'], 'remove accepted' );
chk( ! isset( WC()->cart->get_cart()[ $mug_key ] ), 'line removed from WooCommerce\'s cart' );

echo "\n== Coupon apply ==\n";
$coupons = (array) ( $seed['coupons'] ?? array() );
chk( isset( $coupons['VIRGOL10'] ), 'fixture coupon exists' );

WC()->cart->empty_cart();
CartAjax::dispatch( 'add', array( 'product_id' => (int) $tee->get_id(), 'quantity' => 2 ) );
unset( $before_discount );

$applied = CartAjax::dispatch( 'coupon', array( 'code' => 'virgol10' ) );
chk( true === $applied['success'], 'coupon accepted (code normalised by WooCommerce)' );
$stored_codes = array_values( (array) WC()->cart->get_applied_coupons() );
chk( 1 === count( $stored_codes ), 'coupon registered on the cart' );
chk( WC()->cart->get_discount_total() > 0, 'WooCommerce applied a discount (' . WC()->cart->get_discount_total() . ')' );
chk( abs( (float) $applied['cart']['total'] - (float) WC()->cart->get_total( 'edit' ) ) < 0.001, 'reported total is WooCommerce\'s total' );
chk( abs( ( (float) WC()->cart->get_subtotal() - (float) WC()->cart->get_discount_total() ) - (float) WC()->cart->get_total( 'edit' ) ) < 0.02, 'total = subtotal - discount, as WooCommerce computes it' );
chk( false !== strpos( (string) $applied['fragments']['div.vgl-cart-drawer'], 'data-vgl-cart-uncoupon="' . esc_attr( (string) $stored_codes[0] ) . '"' ), 'drawer shows the applied coupon with a remove control' );
chk( false !== strpos( (string) $applied['fragments']['div.vgl-cart-drawer'], (string) wc_format_coupon_code( (string) $stored_codes[0] ) ), 'drawer displays the coupon code the way WooCommerce formats it' );

echo "\n== Coupon rejection (WooCommerce's own message) ==\n";
$rejected = CartAjax::dispatch( 'coupon', array( 'code' => 'NOT-A-REAL-COUPON' ) );
chk( false === $rejected['success'], 'unknown coupon rejected' );
chk( array() === array_filter( (array) WC()->cart->get_applied_coupons(), static fn( $c ) => 'NOT-A-REAL-COUPON' === $c ), 'rejected coupon was not added' );

$messages = array_map( static fn( $n ) => strtolower( (string) $n['message'] ), (array) $rejected['notices'] );
chk( (bool) array_filter( $messages, static fn( $m ) => false !== strpos( $m, 'coupon' ) || false !== strpos( $m, 'کد' ) ), 'a real WooCommerce message comes back for the shopper: ' . ( $messages ? substr( implode( ' | ', $messages ), 0, 90 ) : 'none' ) );

$minimum = CartAjax::dispatch( 'coupon', array( 'code' => 'VIRGOLBIG' ) );
chk( false === $minimum['success'], 'minimum-spend coupon rejected on a small cart' );
chk( ! in_array( 'VIRGOLBIG', (array) WC()->cart->get_applied_coupons(), true ), 'minimum-spend coupon not applied' );
chk( array() !== (array) $minimum['notices'], 'shopper is told why: ' . substr( implode( ' | ', array_map( static fn( $n ) => (string) $n['message'], (array) $minimum['notices'] ) ), 0, 90 ) );

echo "\n== Coupon removal ==\n";
$removed_coupon = CartAjax::dispatch( 'uncoupon', array( 'code' => 'VIRGOL10' ) );
chk( true === $removed_coupon['success'], 'coupon removed' );
chk( array() === (array) WC()->cart->get_applied_coupons(), 'no coupons remain on the cart' );
chk( 0.0 === (float) WC()->cart->get_discount_total(), 'discount is back to zero' );
chk( abs( (float) $removed_coupon['cart']['total'] - (float) WC()->cart->get_total( 'edit' ) ) < 0.001, 'total refreshed from WooCommerce' );

echo "\n== Empty cart ==\n";
WC()->cart->empty_cart();
$empty = CartAjax::dispatch( 'refresh' );
chk( 0 === (int) $empty['cart']['count'], 'count is zero' );
chk( 0 === (int) $empty['cart']['lines'], 'no lines' );
chk( false !== strpos( (string) $empty['fragments']['div.vgl-cart-drawer'], 'vgl-cart-drawer__empty' ), 'drawer fragment switches to the empty state' );

echo "\n== The renderer puts the same drawer on a real page ==\n";
$rendered_files = glob( '/wp/render/shop_add_to_cart_*.html' );
$rendered       = $rendered_files ? (string) file_get_contents( (string) end( $rendered_files ) ) : '';

if ( '' === $rendered ) {
    echo "  SKIP  no page rendered with an item in the cart\n";
} else {
    chk( false !== strpos( $rendered, 'data-vgl-cart-drawer' ), 'drawer rendered on a real page (' . strlen( $rendered ) . ' B)' );
    chk( false !== strpos( $rendered, 'data-vgl-cart-content' ), 'drawer body is the container the runtime repaints' );
    chk( (bool) preg_match( '/data-cart-key="[a-f0-9]{32}"/', $rendered ), 'drawer carries the real cart item key' );
    chk( false !== strpos( $rendered, 'data-vgl-cart-qty' ) && false !== strpos( $rendered, 'data-vgl-cart-step' ), 'quantity controls rendered server-side' );
    chk( false !== strpos( $rendered, 'data-vgl-cart-remove' ), 'remove control rendered server-side' );
    chk( false !== strpos( $rendered, 'data-vgl-cart-coupon-form' ), 'coupon form rendered server-side' );
    chk( false !== strpos( $rendered, 'data-vgl-cart-notices' ) && false !== strpos( $rendered, 'aria-live="polite"' ), 'live region for WooCommerce notices' );
    chk( false !== strpos( $rendered, 'var VirgolCart' ) && (bool) preg_match( '/"nonce":"[^"]+"/', $rendered ), 'endpoint and nonce localised into the page' );
    chk( false !== strpos( $rendered, 'virgol-cart-drawer.js' ), 'drawer runtime enqueued on that page' );
}

echo "\n== Runtime contract ==\n";
$js = (string) @file_get_contents( get_template_directory() . '/assets/js/virgol-cart-drawer.js' );

chk( '' !== $js, 'drawer runtime shipped (' . strlen( $js ) . ' B)' );
foreach ( array( 'data-vgl-cart-qty', 'data-vgl-cart-step', 'data-vgl-cart-remove', 'data-vgl-cart-uncoupon', 'data-vgl-cart-coupon-form', 'data-vgl-cart-notices', 'div.vgl-cart-drawer', 'wc_fragment_refresh' ) as $needle ) {
    chk( false !== strpos( $js, $needle ), "{$needle}: used by the runtime" );
}
chk( false !== strpos( $js, "fetch( config.endpoint" ), 'runtime posts to the cart endpoint, not to a hand-rolled cart' );
chk( false !== strpos( $js, 'window.VirgolCart' ), 'endpoint and nonce come from the localised config' );
chk( false !== strpos( (string) CartDrawer::markup(), 'data-vgl-cart-content' ), 'drawer exposes the repaint container the runtime replaces' );

echo "\n";
echo $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n";
exit( $fails ? 1 : 0 );
