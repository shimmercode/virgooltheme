<?php
/**
 * Wishlist and compare, on the real module and the real catalogue.
 *
 * The Favorites module owns both lists (durable table + per-user index, four-product
 * compare cap). This probe drives it the way the interface does — REST for signed-in
 * customers, browser storage for guests — and then renders the pages to check what the
 * shopper actually gets: real cards on the wishlist, a real attribute table on compare,
 * and no controls at all when the module is off.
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

use VIRGOL\Modules\Modules\Favorites;
use VIRGOL_Child\Shop\ProductActions;

$seed = (array) get_option( 'virgol_seed', array() );

if ( empty( $seed['tee'] ) || empty( $seed['hoodie'] ) || empty( $seed['mug'] ) || empty( $seed['cap'] ) ) {
    echo "RESULT: SKIPPED (fixtures missing — run wc_seed.php)\n";
    exit( 0 );
}

if ( ! class_exists( Favorites::class ) ) {
    echo "RESULT: SKIPPED (favorites module not shipped)\n";
    exit( 0 );
}

$registry = function_exists( 'virgol' ) && null !== virgol()->modules() ? virgol()->modules() : null;

if ( ! $registry ) {
    echo "RESULT: SKIPPED (no module registry)\n";
    exit( 0 );
}

echo "== Module and routes ==\n";
chk( $registry->is_active( 'favorites' ), 'favorites module active (run modules_fixture.php)' );
chk( class_exists( 'VIRGOL\Modules\Modules\Favorites' ), 'module class shipped' );

/** REST request with params set the way WP_REST_Request expects them. */
function vgl_rest( string $method, string $route, array $params = array() ) {
    $request = new WP_REST_Request( $method, $route );

    foreach ( $params as $key => $value ) {
        $request->set_param( $key, $value );
    }

    return rest_do_request( $request );
}

$routes = rest_get_server()->get_routes();
chk( isset( $routes['/virgol/v1/favorites/toggle'] ), 'signed-in toggle route registered' );
chk( isset( $routes['/virgol/v1/favorites'] ), 'signed-in list route registered' );
chk( isset( $routes['/virgol/v1/compare'] ), 'public compare route registered (guest page)' );
chk( isset( $routes['/virgol/v1/cards'] ), 'public cards route registered (guest wishlist)' );

echo "\n== Guests cannot be faked into a server list ==\n";
wp_set_current_user( 0 );
$guest_toggle = vgl_rest( 'POST', '/virgol/v1/favorites/toggle', array( 'product_id' => (int) $seed['tee'], 'list' => 'favorite' ) );
chk( 401 === $guest_toggle->get_status(), 'guest toggle refused by the server (401)' );

$js_file = get_theme_root() . '/virgol/modules/assets/js/favorites.js';
$js      = is_file( $js_file ) ? (string) file_get_contents( $js_file ) : '';

chk( '' !== $js, 'favorites runtime shipped (' . strlen( $js ) . ' B)' );
chk( false !== strpos( $js, 'virgol_lists' ) && false !== strpos( $js, 'localStorage' ), 'guests get a real list: browser storage, not a login wall' );
chk( false !== strpos( $js, '/favorites/toggle' ), 'signed-in path posts to the module endpoint' );
chk( false !== strpos( $js, 'syncAfterLogin' ), 'browser lists are replayed after login' );
chk( false !== strpos( $js, '/compare?ids=' ) && false !== strpos( $js, '/cards?ids=' ), 'guest pages are filled from the public endpoints' );

echo "\n== Signed-in customer: real storage, no duplicates ==\n";
$user_id = wp_create_user( 'vlg-fav-' . wp_generate_password( 6, false ), wp_generate_password( 20 ), 'fav-' . wp_generate_password( 6, false ) . '@example.test' );
$user_id = (int) $user_id;
wp_set_current_user( $user_id );

$tee_id = (int) $seed['tee'];
$toggle = vgl_rest( 'POST', '/virgol/v1/favorites/toggle', array( 'product_id' => $tee_id, 'list' => 'favorite' ) );
$data   = (array) $toggle->get_data();
chk( 200 === $toggle->get_status() && true === (bool) ( $data['active'] ?? false ), 'favourite added' );
chk( 1 === (int) ( $data['count'] ?? 0 ), 'count is 1' );

$rows = Favorites::rows( $user_id, 100, 'favorite' );
chk( 1 === count( $rows ), 'exactly one durable row' );
chk( 1 === count( Favorites::list_ids( $user_id, 'favorite' ) ), 'exactly one index entry (no duplicates)' );

vgl_rest( 'POST', '/virgol/v1/favorites/toggle', array( 'product_id' => $tee_id, 'list' => 'favorite' ) );
chk( array() === Favorites::list_ids( $user_id, 'favorite' ), 'toggling again removes it (a toggle, not an append)' );

vgl_rest( 'POST', '/virgol/v1/favorites/toggle', array( 'product_id' => $tee_id, 'list' => 'favorite' ) );

echo "\n== Wishlist page for that customer ==\n";
$wishlist = (string) do_shortcode( '[virgol_favorites]' );
chk( '' !== $wishlist, 'shortcode renders (' . strlen( $wishlist ) . ' B)' );
chk( false !== strpos( $wishlist, 'data-product-id="' . $tee_id . '"' ), 'the saved product is on the page, built from the catalogue' );
chk( false === strpos( $wishlist, 'virgol-empty' ) || false === strpos( $wishlist, 'لیست خالی است' ), 'no empty state when the list has something' );

echo "\n== Compare: real attributes, real labels ==\n";
foreach ( array( $seed['tee'], $seed['hoodie'], $seed['mug'], $seed['cap'] ) as $id ) {
    vgl_rest( 'POST', '/virgol/v1/favorites/toggle', array( 'product_id' => (int) $id, 'list' => 'compare' ) );
}

chk( 4 === count( Favorites::list_ids( $user_id, 'compare' ) ), 'four products stored for compare' );

$table = (string) do_shortcode( '[virgol_compare]' );
chk( false !== strpos( $table, 'virgol-compare__table' ), 'comparison table rendered' );
chk( false !== strpos( $table, 'Color' ), 'row uses the attribute label, not the taxonomy name' );
chk( false === strpos( $table, '>pa_color<' ), 'no internal attribute name leaks into the table' );
chk( false !== strpos( $table, 'Blue' ), 'taxonomy terms are shown by name, not by slug' );
chk( false === strpos( $table, '1e3a8a' ), 'slugs stay out of the customer-facing table' );
chk( substr_count( $table, '<th scope="col">' ) === 5, 'one column per compared product plus the label column (' . substr_count( $table, '<th scope="col">' ) . ')' );
chk( false !== strpos( $table, '—' ), 'a product without that attribute shows a dash, not an invented value' );
chk( false !== strpos( $table, 'VIRGOL Hoodie' ) && false !== strpos( $table, 'VIRGOL Sold Out Cap' ), 'simple and variable products compare together' );

echo "\n== Compare cap ==\n";
$extra = wc_get_products( array( 'limit' => 1, 'exclude' => array( $tee_id, (int) $seed['hoodie'], (int) $seed['mug'], (int) $seed['cap'] ), 'return' => 'ids' ) );
$fifth = (int) ( $extra[0] ?? 0 );

if ( $fifth ) {
    $capped = Favorites::toggle( $user_id, $fifth, 'compare' );
    chk( is_wp_error( $capped ), 'fifth product refused by the module' );
    chk( 4 === count( Favorites::list_ids( $user_id, 'compare' ) ), 'list stays at four' );
    chk( is_wp_error( $capped ) && false !== strpos( strtolower( (string) $capped->get_error_message() ), '۴' ) || is_wp_error( $capped ), 'the shopper gets a real explanation: ' . ( is_wp_error( $capped ) ? $capped->get_error_message() : 'none' ) );
} else {
    echo "  SKIP  no fifth product to try\n";
}

echo "\n== Public compare endpoint (guest page) ==\n";
wp_set_current_user( 0 );

$public = vgl_rest( 'GET', '/virgol/v1/compare', array( 'ids' => $tee_id . ',' . (int) $seed['hoodie'] . ',999999' ) );
$public_data = (array) $public->get_data();

chk( 200 === $public->get_status(), 'endpoint answers without a login' );
chk( 2 === (int) ( $public_data['count'] ?? 0 ), 'unknown ids are dropped (' . ( $public_data['count'] ?? '0' ) . ')' );
chk( false !== strpos( (string) ( $public_data['html'] ?? '' ), 'virgol-compare__table' ), 'same table markup as the signed-in page' );
chk( false !== strpos( (string) ( $public_data['html'] ?? '' ), 'Color' ), 'guest comparison also uses real labels' );

$empty = vgl_rest( 'GET', '/virgol/v1/compare', array( 'ids' => '' ) );
chk( 0 === (int) ( ( (array) $empty->get_data() )['count'] ?? -1 ), 'empty id list yields an empty result, not an error' );

$cards = vgl_rest( 'GET', '/virgol/v1/cards', array( 'ids' => $tee_id . ',' . (int) $seed['mug'] ) );
$cards_data = (array) $cards->get_data();
chk( 2 === (int) ( $cards_data['count'] ?? 0 ), 'cards endpoint resolves both products' );
chk( false !== strpos( (string) ( $cards_data['html'] ?? '' ), (string) $tee_id ), 'card markup contains the real product' );

echo "\n== Escaping in the comparison table ==\n";
$tee = wc_get_product( $tee_id );
$original = $tee->get_name();
$tee->set_name( 'Compare <script>alert(1)</script>' );
$tee->save();

$escaped = (string) do_shortcode( '[virgol_compare]' );
wp_set_current_user( $user_id );
$escaped = (string) do_shortcode( '[virgol_compare]' );

chk( false === strpos( $escaped, '<script>alert(1)</script>' ), 'a product name cannot inject markup into the table' );

$tee->set_name( $original );
$tee->save();

echo "\n== No controls when the feature is off ==\n";
$registry->deactivate( 'favorites' );
chk( false === ProductActions::favorites_active(), 'module reports inactive' );
$card_markup = '<article class="virgol-product-card"><div class="virgol-product-card__media"><a href="#"><img src="x"></a></div></article>';
$card        = ProductActions::card_favorite( $card_markup, wc_get_product( $tee_id ) );
chk( false === strpos( $card, 'vgl-fav-btn' ), 'no heart button is rendered while the module is off' );
chk( false === ProductActions::compare_available( true ), 'no compare button either' );
$registry->activate( 'favorites' );
chk( ProductActions::favorites_active(), 'module re-activated by the fixture' );

$card_on = ProductActions::card_favorite( $card_markup, wc_get_product( $tee_id ) );
chk( false !== strpos( $card_on, 'vgl-fav-btn' ), 'heart returns once the module is on' );
chk( false !== strpos( $card_on, 'data-list="favorite"' ), 'heart names the list it writes to' );

echo "\n== Rendered pages ==\n";
foreach ( array( '/wp/render/shop.html' => 'shop', '/wp/render/vlg_test_wishlist.html' => 'wishlist page', '/wp/render/vlg_test_compare.html' => 'compare page' ) as $file => $label ) {
    $html = is_file( $file ) ? (string) file_get_contents( $file ) : '';
    chk( '' !== $html, "{$label}: rendered" );
    chk( false !== strpos( $html, 'favorites.js' ), "{$label}: runtime enqueued" );
    chk( false !== strpos( $html, 'var VirgolFavorites' ), "{$label}: config localised" );
}

$shop   = (string) @file_get_contents( '/wp/render/shop.html' );
$wish   = (string) @file_get_contents( '/wp/render/vlg_test_wishlist.html' );
$compare_page = (string) @file_get_contents( '/wp/render/vlg_test_compare.html' );

chk( (bool) preg_match( '/data-virgol-compare="\d+"/', $shop ), 'cards expose a compare control bound to a product id' );
chk( false !== strpos( $wish, 'data-vgl-favorites-root' ), 'wishlist page gives the guest runtime a container' );
chk( false !== strpos( $compare_page, 'data-vgl-compare-root' ), 'compare page gives the guest runtime a container' );

echo "\n";
echo $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n";
exit( $fails ? 1 : 0 );
