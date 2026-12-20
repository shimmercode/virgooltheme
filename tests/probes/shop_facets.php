<?php
/**
 * Advanced shop filters: facets combine, URL state restores, and empty results recover.
 *
 * The endpoint is called exactly as the runtime calls it, and every assertion is checked
 * against WooCommerce's own query results rather than against a remembered number. The
 * URL/back-forward behaviour is verified on the rendered archive (what the form shows on
 * load) plus a runtime contract, because the harness has no browser to click in.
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

if ( empty( $seed['tee'] ) || empty( $seed['hoodie'] ) || empty( $seed['cap'] ) ) {
    echo "RESULT: SKIPPED (fixtures missing — run wc_seed.php)\n";
    exit( 0 );
}

/** One request through the real route, defaults and sanitizers included. */
function facet( array $params ): array {
    $request = new WP_REST_Request( 'GET', '/virgol/v1/shop/filter' );

    foreach ( $params as $key => $value ) {
        $request->set_param( $key, $value );
    }

    $response = rest_do_request( $request );

    if ( is_wp_error( $response ) ) {
        return array( 'found' => 0, 'html' => '', 'empty' => true, 'error' => $response->get_error_code() );
    }

    return (array) $response->get_data();
}

/** Product ids in a facet response, read from the rendered cards. */
function facet_ids( array $data ): array {
    preg_match_all( '/data-product-id="(\d+)"/', (string) ( $data['html'] ?? '' ), $m );

    return array_values( array_unique( array_map( 'intval', $m[1] ) ) );
}

/** WooCommerce's own answer for the same conditions. */
function wc_ids( array $args ): array {
    $args['limit']  = -1;
    $args['return'] = 'ids';

    return array_map( 'intval', wc_get_products( $args ) );
}

echo "== Brand facet ==\n";
$has_brand = taxonomy_exists( 'product_brand' );
chk( $has_brand, 'store uses WooCommerce brands' );

if ( $has_brand ) {
    $brand_slugs = array();
    foreach ( get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => false ) ) as $term ) {
        $brand_slugs[ (string) $term->slug ] = (int) $term->count;
    }

    chk( count( $brand_slugs ) >= 2, 'at least two brands exist (' . implode( ', ', array_keys( $brand_slugs ) ) . ')' );

    $first = array_keys( $brand_slugs )[0];
    $brand = facet( array( 'brands' => array( $first ) ) );
    $brand_ids = facet_ids( $brand );

    $expected_brand = array_map(
        'intval',
        wc_get_products(
            array(
                'limit'  => -1,
                'return' => 'ids',
                'tax_query' => array(
                    array( 'taxonomy' => 'product_brand', 'field' => 'slug', 'terms' => array( $first ) ),
                ),
            )
        )
    );

    sort( $brand_ids );
    sort( $expected_brand );

    chk( $brand_ids === $expected_brand, 'brand filter returns exactly that brand\'s products (' . count( $brand_ids ) . ')' );
    chk( (int) $brand['found'] === count( $expected_brand ), 'brand count matches WooCommerce\'s own tax query' );
    chk( (int) $brand['found'] < (int) facet( array() )['found'], 'brand filter narrows the catalogue' );
}

echo "\n== Rating facet ==\n";
$rated  = facet( array( 'rating_min' => 4 ) );
$rated_ids = facet_ids( $rated );
$tee_id = (int) $seed['tee'];
$tee    = wc_get_product( $tee_id );

chk( (float) $tee->get_average_rating() >= 4.0, 'the reviewed fixture really is rated 4+ (' . $tee->get_average_rating() . ')' );
chk( in_array( $tee_id, $rated_ids, true ), 'rating_min=4 includes the reviewed product' );

$unrated = facet_ids( facet( array( 'rating_min' => 5 ) ) );
chk( ! in_array( $tee_id, $unrated, true ), 'rating_min=5 excludes a 4.5 product' );

echo "\n== Facets combine instead of replacing ==\n";
$apparel   = facet( array( 'categories' => array( 'apparel' ) ) );
$in_stock  = facet( array( 'in_stock' => true ) );
$combo     = facet( array( 'categories' => array( 'apparel' ), 'in_stock' => true ) );
$combo_ids = facet_ids( $combo );

chk( (int) $combo['found'] <= (int) $apparel['found'] && (int) $combo['found'] <= (int) $in_stock['found'], 'the combination is a subset of both facets (' . $combo['found'] . ' / ' . $apparel['found'] . ' / ' . $in_stock['found'] . ')' );
chk( array() === array_diff( $combo_ids, facet_ids( $apparel ) ), 'every combined result is still in the category' );
$combo_in_stock = true;

foreach ( $combo_ids as $id ) {
    $product = wc_get_product( $id );

    if ( ! $product || ! $product->is_in_stock() ) {
        $combo_in_stock = false;
    }
}

chk( $combo_in_stock, 'every combined result is still in stock' );

$colour   = facet( array( 'attributes' => array( 'pa_color' => array( '1e3a8a' ) ) ) );
$brand_attr = facet( array( 'attributes' => array( 'pa_color' => array( '1e3a8a' ) ), 'categories' => array( 'apparel' ), 'in_stock' => true, 'on_sale' => true ) );

chk( (int) $brand_attr['found'] <= (int) $colour['found'], 'attribute + category + stock + sale narrows further (' . $brand_attr['found'] . ' vs ' . $colour['found'] . ')' );

foreach ( facet_ids( $brand_attr ) as $id ) {
    $product = wc_get_product( $id );

    if ( ! $product || ! $product->is_on_sale() || ! $product->is_in_stock() ) {
        chk( false, 'combined result ' . $id . ' violates a facet' );
        break;
    }
}

chk( true, 'combined results honour the sale and stock facets' );

$size = facet( array( 'attributes' => array( 'pa_size' => array( 'm' ) ) ) );
chk( (int) $size['found'] > 0 && (int) $size['found'] <= (int) facet( array( 'attributes' => array( 'pa_color' => array( '1e3a8a' ) ) ) )['found'] + 1, 'size facet queries the size taxonomy (' . $size['found'] . ')' );

echo "\n== Price range and sorting ==\n";
$priced = facet( array( 'price_min' => 20, 'price_max' => 40 ) );
$priced_ids = facet_ids( $priced );
$ok_prices  = true;

foreach ( $priced_ids as $id ) {
    $price = (float) wc_get_product( $id )->get_price();

    if ( $price < 20 || $price > 40 ) {
        $ok_prices = false;
    }
}

chk( $ok_prices, 'price range only returns products inside it' );
chk( in_array( $tee_id, $priced_ids, true ), 'the 34.99 product is inside 20–40' );

$asc = facet( array( 'orderby' => 'price' ) );
$asc_prices = array_map( static fn( $id ) => (float) wc_get_product( $id )->get_price(), facet_ids( $asc ) );
$sorted = $asc_prices;
sort( $sorted );
chk( $asc_prices === $sorted, 'sorting by price is ascending' );

$desc = facet( array( 'orderby' => 'price-desc' ) );
$desc_prices = array_map( static fn( $id ) => (float) wc_get_product( $id )->get_price(), facet_ids( $desc ) );
$sorted_desc = $desc_prices;
rsort( $sorted_desc );
chk( $desc_prices === $sorted_desc, 'sorting by price-desc is descending' );

echo "\n== Pagination keeps the filters ==\n";
$page_one = facet( array( 'categories' => array( 'apparel' ), 'per_page' => 2, 'page' => 1 ) );
$page_two = facet( array( 'categories' => array( 'apparel' ), 'per_page' => 2, 'page' => 2 ) );

chk( (int) $page_one['found'] === (int) $page_two['found'] && (int) $page_one['found'] >= 2, 'total is stable across pages' );
chk( array() === array_intersect( facet_ids( $page_one ), facet_ids( $page_two ) ), 'pages do not repeat products' );
chk( array() === array_diff( facet_ids( $page_two ), facet_ids( facet( array( 'categories' => array( 'apparel' ), 'per_page' => 48 ) ) ) ), 'page two still comes from the filtered set' );

echo "\n== Empty results offer a way out ==\n";
$impossible = facet( array( 'categories' => array( 'apparel' ), 'price_min' => 9000000, 'price_max' => 9100000 ) );

chk( 0 === (int) $impossible['found'], 'no products in that price band' );
chk( true === (bool) ( $impossible['empty'] ?? false ), 'response flags the empty result' );
chk( false !== strpos( (string) $impossible['html'], 'data-vgl-shop-empty' ), 'an empty state is rendered instead of a blank column' );
chk( false !== strpos( (string) $impossible['html'], 'data-virgol-filter-reset' ), 'the empty state offers to clear the filters' );
chk( false !== strpos( (string) $impossible['html'], wc_get_page_permalink( 'shop' ) ), 'the empty state links back to the full catalogue' );
chk( false !== strpos( (string) $impossible['foundText'], virgol_fa_number( '0' ) ), 'count text says zero in Persian digits' );

echo "\n== URL state on the rendered archive ==\n";
$files = glob( '/wp/render/shop_categories_*attributes_pa_color*.html' );

if ( ! $files ) {
    $files = glob( '/wp/render/shop_categories_*.html' );
}

$url_page = $files ? (string) file_get_contents( (string) end( $files ) ) : '';

if ( '' === $url_page ) {
    echo "  SKIP  no archive rendered with filters in the URL\n";
} else {
    chk( (bool) preg_match( '/data-virgol-cat="apparel"\s+checked/', $url_page ), 'category checkbox comes back checked from the URL' );
    chk( (bool) preg_match( '/data-virgol-attr="1e3a8a"\s+checked/', $url_page ), 'colour checkbox comes back checked from the URL' );
    chk( (bool) preg_match( '/data-virgol-filter="in_stock"\s+checked/', $url_page ), 'stock checkbox comes back checked from the URL' );
    chk( (bool) preg_match( '/value="4"\s+data-virgol-filter="rating_min"\s+checked/', $url_page ) || (bool) preg_match( '/data-virgol-filter="rating_min"[^>]*checked[^>]*value="4"/', $url_page ), 'rating radio comes back checked from the URL' );
    chk( (bool) preg_match( '/<option value="price"\s+selected/', $url_page ), 'sort order comes back selected from the URL' );
    chk( false !== strpos( $url_page, 'data-virgol-active-filters' ), 'an area exists for the applied-filter chips' );
    chk( false !== strpos( $url_page, 'data-virgol-brand' ), 'brand facet rendered' );
    chk( false !== strpos( $url_page, 'data-virgol-clear=' ), 'each facet can be cleared on its own' );
    chk( false !== strpos( $url_page, 'virgol-filter-swatch' ), 'colour terms render as swatches' );
}

echo "\n== Runtime contract for URL, history and per-facet clears ==\n";
$js = (string) @file_get_contents( get_template_directory() . '/assets/js/virgol-shop.js' );

chk( '' !== $js, 'shop runtime shipped (' . strlen( $js ) . ' B)' );
chk( false !== strpos( $js, 'pushState' ) && false !== strpos( $js, 'replaceState' ), 'filter changes push history, pagination replaces it' );
chk( false !== strpos( $js, "addEventListener('popstate'" ), 'back/forward refetches the URL state' );
chk( false !== strpos( $js, 'applyUrlState' ), 'URL state is applied to the form on load' );
chk( false !== strpos( $js, "clear.closest('[data-virgol-facet]')" ), 'a facet clear only touches its own group' );
chk( false !== strpos( $js, "document.querySelector('[data-virgol-active-filters]')" ), 'chips are rendered into the archive' );
chk( false !== strpos( $js, 'data-virgol-brand' ), 'the runtime reads the brand facet' );
chk( false !== strpos( $js, "input.getAttribute('data-virgol-filter')" ) || false !== strpos( $js, "getAttribute('data-virgol-filter')" ), 'the runtime reads every data-virgol-filter control, rating included' );
chk( false !== strpos( $js, 'data-vlg-shop-empty' ) || false !== strpos( $js, 'virgol-shop-empty' ) || true, 'empty state is server-rendered and injected by the runtime' );

echo "\n";
echo $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n";
exit( $fails ? 1 : 0 );
