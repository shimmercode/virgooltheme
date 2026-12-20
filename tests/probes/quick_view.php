<?php
/**
 * Quick view: real payload, real form, real cart.
 *
 * The modal is built server-side from WooCommerce product objects, so it can be
 * verified without a browser: this probe requests the REST route exactly as the runtime
 * does, inspects the markup the browser would inject, and then posts the form's own
 * fields through WooCommerce's form handler to prove the modal adds the right thing to
 * the right cart line.
 *
 * The JavaScript half is checked as a contract: selectors the runtime needs must exist
 * in the markup, and the runtime must implement the lifecycle (open, close, Escape,
 * focus restore, unavailable state).
 */
ini_set( 'display_errors', '1' );
error_reporting( E_ALL );

require '/wp/wp-load.php';

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

if ( ! class_exists( 'WooCommerce' ) ) {
    echo "RESULT: SKIPPED (no WooCommerce)\n";
    exit( 0 );
}

$seed = (array) get_option( 'virgol_seed', array() );

if ( empty( $seed['tee'] ) || empty( $seed['hoodie'] ) || empty( $seed['cap'] ) || empty( $seed['ebook'] ) ) {
    echo "RESULT: SKIPPED (fixtures missing — run wc_seed.php)\n";
    exit( 0 );
}

/** The route the runtime calls. */
function qv( int $id ) {
    $request  = new WP_REST_Request( 'GET', '/virgol/v1/quick-view/' . $id );
    $response = rest_do_request( $request );

    return $response;
}

WC()->cart->empty_cart();

echo "== Route answers from a real product ==\n";
$tee      = wc_get_product( (int) $seed['tee'] );
$response = qv( (int) $tee->get_id() );
$data     = (array) $response->get_data();

chk( 200 === $response->get_status(), 'HTTP 200 for an existing product' );
chk( (int) $data['id'] === (int) $tee->get_id(), 'payload id is the product id' );
chk( $data['title'] === $tee->get_name(), 'title is WooCommerce\'s name' );
chk( $data['permalink'] === $tee->get_permalink(), 'permalink is the real one' );
chk( '' !== $data['price'] && false !== strpos( $data['price'], 'woocommerce-Price-amount' ), 'price is WooCommerce\'s price_html' );
chk( (bool) $data['in_stock'] === $tee->is_in_stock(), 'stock state matches WooCommerce' );
chk( (bool) $data['purchasable'], 'purchasable flag matches a buyable product' );
chk( count( (array) $data['gallery'] ) === 1 + count( $tee->get_gallery_image_ids() ), 'gallery lists the featured image and every gallery image (' . count( (array) $data['gallery'] ) . ')' );

$html = (string) $data['html'];
chk( '' !== $html, 'server-rendered modal body returned (' . strlen( $html ) . ' B)' );
chk( false !== strpos( $html, 'id="virgol-qv-title"' ), 'body carries a labelled title (dialog labelling target)' );
chk( false !== strpos( $html, esc_html( $tee->get_name() ) ), 'title escaped into the markup' );
chk( false !== strpos( $html, 'name="add-to-cart" value="' . (int) $tee->get_id() . '"' ), 'real add-to-cart field' );
chk( false !== strpos( $html, 'name="quantity"' ), 'quantity field present' );
chk( false !== strpos( $html, 'action="' . esc_url( $tee->get_permalink() ) . '"' ), 'form posts to the product permalink (works without JS)' );
chk( false === strpos( $html, 'data-vgl-qv-variations' ), 'simple product needs no variation controls' );
chk( (bool) preg_match( '/data-vgl-qv-add(?![^>]*disabled)/', $html ), 'add button enabled for a purchasable product' );
chk( substr_count( $html, 'data-vgl-qv-thumb=' ) === 1 + count( $tee->get_gallery_image_ids() ), 'thumbnail per image, featured included (' . substr_count( $html, 'data-vgl-qv-thumb=' ) . ')' );

echo "\n== Variable product: real attributes and variations ==\n";
$hoodie  = wc_get_product( (int) $seed['hoodie'] );
$hood_qv = (array) qv( (int) $hoodie->get_id() )->get_data();
$h_html  = (string) $hood_qv['html'];

chk( 'variable' === $hood_qv['type'], 'type reported as variable' );
chk( count( (array) $hood_qv['variations'] ) === count( $hoodie->get_children() ), 'every variation in the payload (' . count( (array) $hood_qv['variations'] ) . ')' );
chk( 2 === count( (array) $hood_qv['attributes'] ), 'both variation attributes listed' );

$attr_names = array_column( (array) $hood_qv['attributes'], 'name' );
sort( $attr_names );
chk( array( 'pa_color', 'pa_size' ) === $attr_names, 'attribute names are the real taxonomies' );

foreach ( (array) $hood_qv['attributes'] as $attribute ) {
    $name = (string) $attribute['name'];

    chk( false !== strpos( $h_html, 'data-vgl-qv-attr="' . esc_attr( $name ) . '"' ), "{$name}: select rendered for the runtime to drive" );
    chk( false !== strpos( $h_html, 'name="attribute_' . esc_attr( $name ) . '"' ), "{$name}: posts WooCommerce's attribute field name" );

    foreach ( (array) $attribute['terms'] as $term ) {
        chk( false !== strpos( $h_html, 'value="' . esc_attr( (string) $term['slug'] ) . '"' ), "{$name}: term {$term['slug']} selectable" );
    }
}

chk( false !== strpos( $h_html, 'name="variation_id"' ) && false !== strpos( $h_html, 'data-vgl-qv-variation' ), 'variation id field present for the runtime to fill' );

$payload_ok = true;
foreach ( (array) $hood_qv['variations'] as $row ) {
    if ( empty( $row['id'] ) || empty( $row['attributes'] ) || ! isset( $row['is_in_stock'] ) || ! array_key_exists( 'display_price', $row ) ) {
        $payload_ok = false;
    }
}

chk( $payload_ok, 'each variation carries id, attributes, price and stock' );
chk( false !== strpos( $h_html, 'data-vgl-qv-add disabled' ) || (bool) preg_match( '/data-vgl-qv-add[^>]*disabled/', $h_html ), 'add is disabled until a variation is chosen' );

echo "\n== Unavailable product ==\n";
$cap     = wc_get_product( (int) $seed['cap'] );
$cap_qv  = (array) qv( (int) $cap->get_id() )->get_data();
$c_html  = (string) $cap_qv['html'];

chk( false === (bool) $cap_qv['in_stock'], 'out-of-stock reported' );
chk( false === (bool) $cap_qv['purchasable'], 'not purchasable' );
chk( false !== strpos( $c_html, 'ناموجود' ), 'the shopper is told it is unavailable' );
chk( (bool) preg_match( '/data-vgl-qv-add[^>]*disabled/', $c_html ), 'add button is disabled, not silently broken' );
chk( false !== strpos( $c_html, 'virgol-qv__more' ), 'the product page remains reachable' );

echo "\n== Virtual + downloadable ==\n";
$book    = wc_get_product( (int) $seed['ebook'] );
$book_qv = (array) qv( (int) $book->get_id() )->get_data();
chk( true === (bool) $book_qv['purchasable'], 'downloadable product can be added from quick view' );
chk( false !== strpos( (string) $book_qv['html'], 'name="add-to-cart"' ), 'it has a real add-to-cart field' );

echo "\n== Error handling ==\n";
$missing = qv( 999999 );
chk( 404 === $missing->get_status(), 'unknown product returns 404, not empty product data' );

echo "\n== The modal's own fields, posted through WooCommerce ==\n";
WC()->cart->empty_cart();

// Take the variation the runtime would pick: the first complete, in-stock combination.
$chosen = null;
foreach ( (array) $hood_qv['variations'] as $row ) {
    if ( ! empty( $row['is_in_stock'] ) && ! empty( $row['is_purchasable'] ) ) {
        $chosen = $row;
        break;
    }
}

if ( ! $chosen ) {
    chk( false, 'no purchasable variation in the fixture' );
} else {
    $fields = array(
        'add-to-cart'  => (string) $hoodie->get_id(),
        'quantity'     => '2',
        'variation_id' => (string) $chosen['id'],
    );

    foreach ( (array) $chosen['attributes'] as $key => $value ) {
        $fields[ (string) $key ] = (string) $value;
    }

    // WooCommerce's real handler reads $_REQUEST; suppress its redirect so the probe can
    // inspect the cart afterwards.
    $no_redirect = static fn() => false;
    add_filter( 'woocommerce_add_to_cart_redirect', $no_redirect, 999 );

    $_REQUEST = $fields;
    $_POST    = $fields;

    WC_Form_Handler::add_to_cart_action( (string) $hoodie->get_permalink() );

    remove_filter( 'woocommerce_add_to_cart_redirect', $no_redirect, 999 );
    $_REQUEST = array();
    $_POST    = array();

    $cart  = WC()->cart->get_cart();
    $first = $cart ? (array) reset( $cart ) : array();

    chk( 1 === count( $cart ), 'WooCommerce added the posted product' );
    chk( isset( $first['variation_id'] ) && (int) $first['variation_id'] === (int) $chosen['id'], 'the posted variation landed in the cart' );
    chk( isset( $first['quantity'] ) && 2 === (int) $first['quantity'], 'the posted quantity landed in the cart' );
    chk( abs( (float) WC()->cart->get_subtotal() - ( (float) wc_get_product( (int) $chosen['id'] )->get_price() * 2 ) ) < 0.01, 'subtotal is WooCommerce\'s, from the variation price' );
}

WC()->cart->empty_cart();

echo "\n== Escaping ==\n";
$original = $tee->get_name();
$tee->set_name( 'XSS <script>alert(1)</script> & Co' );
$tee->save();

$xss  = (array) qv( (int) $tee->get_id() )->get_data();
$body = (string) $xss['html'];
chk( false === strpos( $body, '<script>alert(1)</script>' ), 'a product name cannot inject markup into the modal' );
chk( false !== strpos( $body, '&lt;script&gt;' ), 'the name is escaped instead' );

$tee->set_name( $original );
$tee->save();

echo "\n== Runtime contract ==\n";
$js = (string) @file_get_contents( get_template_directory() . '/assets/js/virgol-card-actions.js' )
    . (string) @file_get_contents( get_template_directory() . '/assets/js/virgol-shop.js' );

chk( '' !== (string) @file_get_contents( get_template_directory() . '/assets/js/virgol-card-actions.js' ), 'card-actions runtime shipped' );

$home_html = (string) @file_get_contents( '/wp/render/home.html' );
$shop_html = (string) @file_get_contents( '/wp/render/shop.html' );

chk( false !== strpos( $home_html, 'virgol-card-actions.js' ) && false !== strpos( $home_html, 'data-virgol-quick-view' ), 'the runtime loads on a page whose cards have quick-view buttons' );
chk( false !== strpos( $shop_html, 'virgol-card-actions.js' ), 'the runtime loads on the archive too' );
chk( false !== strpos( $home_html, 'var VirgolChild' ), 'REST root localised where the runtime reads it' );
chk( false === strpos( $js, 'restUrl' ), 'runtime reads the configured restRoot, not an invented key' );

foreach ( array( 'data-vgl-qv-attr', 'data-vgl-qv-variation', 'data-vgl-qv-add', 'data-vgl-qv-price', 'data-vgl-qv-stock', 'data-vgl-qv-thumb', 'data-vgl-qv-error' ) as $selector ) {
    chk( false !== strpos( $js, $selector ) && false !== strpos( $html . $h_html . $c_html, $selector ), "{$selector}: in the markup and used by the runtime" );
}

chk( false !== strpos( $js, "'Escape'" ), 'Escape closes the modal' );
chk( false !== strpos( $js, 'lastTrigger' ) || false !== strpos( $js, 'restoreFocus' ) || false !== strpos( $js, 'invoker' ), 'runtime remembers the invoker to restore focus' );
chk( false !== strpos( $js, "addEventListener('keydown'" ), 'runtimes handles the keyboard lifecycle' );
chk( false !== strpos( $js, 'virgol-qv-open' ), 'body state class for scroll lock / styling' );
chk( false !== strpos( $js, 'textContent' ) || false !== strpos( $js, 'innerHTML = data.html' ), 'payload markup is injected as markup built by the server' );

echo "\n";
echo $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n";
exit( $fails ? 1 : 0 );
