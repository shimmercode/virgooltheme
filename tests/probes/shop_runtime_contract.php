<?php
/**
 * Shop runtime contract: the shipped JavaScript, the markup it targets, and the REST
 * endpoint it calls must agree — and the endpoint must honour every filter the markup
 * can produce.
 *
 * The harness has no browser, so the script is not executed. Instead its selectors and
 * parameter names are read from the file, matched against the rendered archive, and the
 * exact requests it builds are dispatched through the REST API to prove the endpoint
 * returns the right products for them.
 */
require '/wp/wp-load.php';

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

if ( ! class_exists( 'WooCommerce' ) ) {
    echo "RESULT: SKIPPED (no WooCommerce)\n";
    exit( 0 );
}

$js_file  = get_template_directory() . '/assets/js/virgol-shop.js';
$js       = is_file( $js_file ) ? (string) file_get_contents( $js_file ) : '';
$shop_html = (string) @file_get_contents( '/wp/render/shop.html' );
$seed     = (array) get_option( 'virgol_seed', array() );

chk( '' !== $js, 'shop runtime shipped (' . strlen( $js ) . ' B)' );
chk( '' !== $shop_html, 'shop archive rendered (' . strlen( $shop_html ) . ' B)' );

echo "== Selectors the runtime queries ==";
echo "\n";
$selectors = array(
    'data-virgol-filters',
    'data-virgol-filter',
    'data-virgol-cat',
    'data-virgol-attr-group',
    'data-virgol-attr',
    'data-virgol-toolbar',
    'data-virgol-toolbar-count',
    'data-virgol-sort',
    'data-virgol-filter-reset',
    'data-virgol-shop-results',
);

foreach ( $selectors as $selector ) {
    $in_js   = false !== strpos( $js, $selector );
    $in_html = false !== strpos( $shop_html, $selector );
    chk( $in_js && $in_html, "{$selector}: used by the script and present in the archive" );
}

chk( false !== strpos( $js, 'data-view' ) && false !== strpos( $shop_html, 'data-view="grid"' ), 'view toggle contract (data-view)');

echo "== Localised configuration ==\n";
chk( false !== strpos( $js, 'window.VirgolChild' ), 'script reads the VirgolChild config object' );
chk( (bool) preg_match( '/var VirgolChild = \{[^}]*"restRoot":"[^"]+"/', $shop_html ), 'restRoot localised into the page' );
chk( (bool) preg_match( '/var VirgolChild = \{[^}]*"nonce":"[^"]+"/', $shop_html ), 'REST nonce localised into the page' );
chk( false !== strpos( $shop_html, 'virgol-shop.js' ), 'runtime script enqueued on the archive' );

echo "== Parameter names agree with the endpoint ==\n";
chk( false === strpos( $js, "attr_" . "'" ) && false === strpos( $js, '"attr_' ), 'no stale attr_<taxonomy> parameter remains in the runtime' );
chk( false !== strpos( $js, "attributes[" ), 'attribute filters are sent as attributes[taxonomy][]' );

$route = rest_get_server()->get_routes();
$has_route = false;
foreach ( array_keys( $route ) as $pattern ) {
    if ( false !== strpos( (string) $pattern, '/virgol/v1/shop/filter' ) ) {
        $has_route = true;
    }
}
chk( $has_route, 'virgol/v1/shop/filter route registered' );

/**
 * Product ids present in a fragment rendered by the endpoint.
 *
 * @param array<string, mixed> $data Endpoint response.
 * @return array<int, int>
 */
function vgl_ids( array $data ): array {
    preg_match_all( '/data-product-id="(\d+)"/', (string) ( $data['html'] ?? '' ), $matches );
    return array_values( array_unique( array_map( 'intval', $matches[1] ) ) );
}

/**
 * Dispatches a request against the filter endpoint.
 *
 * @param array<string, mixed> $params Query parameters.
 * @return array<string, mixed>
 */
function vgl_filter( array $params ): array {
    $request = new WP_REST_Request( 'GET', '/virgol/v1/shop/filter' );
    foreach ( $params as $key => $value ) {
        $request->set_param( $key, $value );
    }
    $response = rest_do_request( $request );
    $data     = $response->get_data();
    return is_array( $data ) ? $data : array();
}

$terms = get_terms( array( 'taxonomy' => 'pa_color', 'hide_empty' => true ) );
$color = ( ! is_wp_error( $terms ) && $terms ) ? $terms[0]->slug : '';

echo "== Requests the runtime actually builds ==\n";
$base = vgl_filter( array( 'per_page' => 48 ) );
chk( ! empty( $base['html'] ), 'endpoint returns the grid fragment the runtime swaps in' );
chk( false !== strpos( (string) ( $base['html'] ?? '' ), 'virgol-grid' ), 'fragment contains the grid the runtime appends to' );
chk( ! empty( $base['foundText'] ), 'endpoint returns foundText for the toolbar count' );
chk( (int) ( $base['found'] ?? 0 ) > 0 && (int) ( $base['pages'] ?? 0 ) >= 1, 'endpoint reports found/pages for pagination (found=' . ( $base['found'] ?? '?' ) . ', pages=' . ( $base['pages'] ?? '?' ) . ')' );

if ( '' !== $color ) {
    $attr = vgl_filter( array( 'per_page' => 48, 'attributes' => array( 'pa_color' => array( $color ) ) ) );
    $attr_ids = vgl_ids( $attr );

    $expected = array();
    foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'return' => 'ids' ) ) as $pid ) {
        $product = wc_get_product( $pid );
        if ( ! $product ) {
            continue;
        }
        $values = wc_get_product_terms( $pid, 'pa_color', array( 'fields' => 'slugs' ) );
        if ( in_array( $color, (array) $values, true ) ) {
            $expected[] = (int) $pid;
        }
    }

    sort( $expected );
    sort( $attr_ids );
    chk( array() !== $attr_ids, "attributes[pa_color]=>{$color} returns products" );
    chk( $expected === $attr_ids, 'attribute filter returns exactly the products carrying that term (' . count( $attr_ids ) . ')' );
} else {
    echo "  SKIP  no pa_color terms\n";
}

$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 1 ) );
if ( ! is_wp_error( $cats ) && $cats ) {
    $slug = $cats[0]->slug;
    $cat  = vgl_filter( array( 'per_page' => 48, 'categories' => $slug ) );
    $cat_ids = vgl_ids( $cat );
    $all_in  = true;
    foreach ( $cat_ids as $cid ) {
        // WooCommerce's category queries include child categories.
        if ( ! has_term( $slug, 'product_cat', $cid ) ) {
            $all_in = false;
        }
    }
    /*
     * A parent category legitimately returns products filed under its children, so the
     * assertion is "every product is in the category tree", verified through the term's
     * descendants rather than the direct assignment only.
     */
    if ( ! $all_in ) {
        $children = get_term_children( (int) $cats[0]->term_id, 'product_cat' );
        $all_in   = true;
        foreach ( $cat_ids as $cid ) {
            $slugs = array( $slug );
            foreach ( (array) $children as $child_id ) {
                $child = get_term( (int) $child_id, 'product_cat' );
                if ( $child instanceof WP_Term ) {
                    $slugs[] = $child->slug;
                }
            }
            if ( ! array_intersect( $slugs, (array) wp_get_post_terms( $cid, 'product_cat', array( 'fields' => 'slugs' ) ) ) ) {
                $all_in = false;
            }
        }
    }
    chk( array() !== $cat_ids && $all_in, "categories={$slug} returns only that category tree" );
}

$sale = vgl_filter( array( 'per_page' => 48, 'on_sale' => 1 ) );
$sale_ids = vgl_ids( $sale );
chk( array() === array_diff( $sale_ids, array_map( 'intval', wc_get_product_ids_on_sale() ) ), 'on_sale=1 returns only genuinely discounted products' );

$stock = vgl_filter( array( 'per_page' => 48, 'in_stock' => 1 ) );
$stock_ids = vgl_ids( $stock );
$all_in_stock = true;
foreach ( $stock_ids as $sid ) {
    $sp = wc_get_product( $sid );
    if ( $sp && ! $sp->is_in_stock() ) {
        $all_in_stock = false;
    }
}
chk( array() !== $stock_ids && $all_in_stock, 'in_stock=1 returns only purchasable products' );

$priced = vgl_filter( array( 'per_page' => 48, 'price_min' => 30, 'price_max' => 100 ) );
$within = true;
foreach ( vgl_ids( $priced ) as $pid ) {
    $pp = wc_get_product( $pid );
    $value = $pp ? (float) $pp->get_price() : 0.0;
    if ( $value < 30 || $value > 100 ) {
        $within = false;
    }
}
chk( $within, 'price_min/price_max bound the result set' );

$sorted = vgl_filter( array( 'per_page' => 48, 'orderby' => 'price' ) );
$seq = array();
foreach ( vgl_ids( $sorted ) as $pid ) {
    $pp = wc_get_product( $pid );
    $seq[] = $pp ? (float) $pp->get_price() : 0.0;
}
$sorted_copy = $seq;
sort( $sorted_copy );
chk( $seq === $sorted_copy, 'orderby=price returns price ascending' );

$paged = vgl_filter( array( 'per_page' => 1, 'page' => 2 ) );
chk( (int) ( $paged['page'] ?? 0 ) === 2, 'page parameter is honoured' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
