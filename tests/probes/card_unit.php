<?php
/**
 * UNIT test of the card renderer contract using a stub product object.
 *
 * The stub only implements the methods the renderer calls, so this verifies the
 * rendering contract, not WooCommerce. The Quick View endpoint is checked in both
 * store states: with a real WooCommerce present it must return real product data,
 * and without one it must answer with an explicit error instead of inventing data.
 */
require '/wp/wp-load.php';
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

class VGL_Stub_Product {
    public $on_sale = true;
    public $type = 'simple';
    public function get_id() { return 4242; }
    public function get_permalink() { return 'https://example.test/product/demo'; }
    public function get_name() { return 'Demo Product'; }
    public function get_image( $size = '' ) { return '<img src="https://example.test/p.jpg" alt="" />'; }
    public function get_gallery_image_ids() { return array( 0 ); }
    public function get_regular_price() { return '100000'; }
    public function get_sale_price() { return '80000'; }
    public function is_on_sale() { return $this->on_sale; }
    public function get_price_html() { return '<span class="price">80,000</span>'; }
    public function get_average_rating() { return 4.5; }
    public function get_review_count() { return 12; }
    public function get_stock_status() { return 'instock'; }
    public function is_in_stock() { return true; }
    public function is_purchasable() { return true; }
    public function is_type( $t ) { return $t === $this->type; }
    public function get_attributes() { return array(); }
    public function add_to_cart_url() { return 'https://example.test/?add-to-cart=4242'; }
    public function add_to_cart_text() { return 'Add to cart'; }
    public function get_type() { return $this->type; }
}

$renderer = new \VIRGOL\VisualBuilder\Product\CardRenderer();
$card = $renderer->render( new VGL_Stub_Product() );

chk( '' !== $card, 'card renders for a product object (' . strlen($card) . ' bytes)' );
chk( false !== strpos($card, 'data-product-id="4242"'), 'product id exposed' );
chk( false !== strpos($card, 'Demo Product'), 'title rendered' );
chk( false !== strpos($card, 'virgol-card-discount') && false !== strpos($card, '-20%'), 'discount chip computed from real prices (-20%)' );
chk( false !== strpos($card, 'virgol-card-quick-view'), 'quick view entry point' );
chk( false !== strpos($card, 'data-virgol-wishlist="4242"'), 'wishlist entry point' );
chk( false === strpos($card, 'virgol-card-compare'), 'compare hidden without an integration' );
chk( false === strpos($card, 'virgol-card-swatches'), 'no swatches for a simple product' );

add_filter( 'virgol/card/compare_enabled', '__return_true' );
$card_compare = $renderer->render( new VGL_Stub_Product() );
chk( false !== strpos($card_compare, 'virgol-card-compare'), 'compare appears when an integration enables it' );
remove_filter( 'virgol/card/compare_enabled', '__return_true' );

$minimal = $renderer->render( new VGL_Stub_Product(), array( 'show_quick_view' => false, 'show_wishlist' => false, 'show_rating' => false, 'show_discount' => false ) );
chk( false === strpos($minimal, 'virgol-card-actions'), 'element flags suppress the action bar' );
chk( false === strpos($minimal, 'virgol-card-discount'), 'show_discount=false removes the chip' );

$overlay = $renderer->render( new VGL_Stub_Product(), array( 'layout' => 'overlay' ) );
chk( false !== strpos($overlay, 'virgol-card--overlay'), 'overlay layout variant applied' );

$list = $renderer->render_list( array( new VGL_Stub_Product(), new VGL_Stub_Product() ), array( 'layout' => 'list' ), 'virgol-grid' );
chk( 2 === substr_count( $list, '<article' ), 'render_list renders two cards' );
chk( false !== strpos( $list, 'virgol-layout--list'), 'list layout class applied' );
chk( '' === $renderer->render( null ), 'null product renders nothing (WC absent is stable)' );
chk( '' === $renderer->render_list( array() ), 'empty product list renders nothing' );

// Quick View endpoint must fail explicitly, not fabricate data, without WooCommerce.
$qv = new \VIRGOL_Child\Shop\QuickView();

$request = new \WP_REST_Request( 'GET', '/virgol/v1/quick-view/4242' );
$request->set_param( 'id', 4242 );
$result = $qv->handle( $request );

if ( class_exists( 'WooCommerce' ) && defined( 'WC_VERSION' ) ) {
    // Real store present: an unknown id must be a 404, never fabricated data.
    chk( is_wp_error( $result ) && 'virgol_product_not_found' === $result->get_error_code(), 'quick view returns 404 for an unknown id (real WooCommerce)' );

    $seed = (array) get_option( 'virgol_seed', array() );
    if ( ! empty( $seed['tee'] ) ) {
        $live = new \WP_REST_Request( 'GET', '/virgol/v1/quick-view/' . (int) $seed['tee'] );
        $live->set_param( 'id', (int) $seed['tee'] );
        $payload = $qv->handle( $live );
        $data    = is_object( $payload ) && method_exists( $payload, 'get_data' ) ? (array) $payload->get_data() : (array) $payload;
        chk( (int) ( $data['id'] ?? 0 ) === (int) $seed['tee'], 'quick view serves the seeded product (real WooCommerce)' );
        chk( false !== strpos( (string) ( $data['price'] ?? '' ), 'span' ), 'quick view price is WooCommerce price HTML' );
        chk( $data['in_stock'] === true, 'quick view stock comes from WooCommerce' );
    }
} else {
    chk( is_wp_error( $result ) && 'virgol_woocommerce_required' === $result->get_error_code(), 'quick view answers "WooCommerce required" instead of empty data (no store)' );
}

// The endpoint must actually be routed for the front-end button to work.
do_action( 'rest_api_init' );
$routes = array_keys( rest_get_server()->get_routes() );
$routed = false;
foreach ( $routes as $route ) { if ( false !== strpos( $route, '/quick-view/' ) ) { $routed = true; break; } }
chk( $routed, 'quick-view REST route registered' );

$settings = virgol()->settings();
chk( null !== $settings->schema()->field( 'card.show_swatches' ), 'card element settings exist in the schema' );
chk( true === (bool) $settings->get( 'card.show_quick_view' ), 'card defaults readable' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
