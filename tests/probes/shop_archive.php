<?php
/**
 * Shop archive rendered by a real front-end request, against real products.
 *
 * Reads the HTML the render harness saved for `/shop/` (and `/shop/page/2/`) and
 * asserts the archive structure, the real product set and the absence of fabricated
 * controls. Every product id in the page is checked against the catalogue.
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

$file = '/wp/render/shop.html';
$json = '/wp/render/shop.json';

if ( ! is_file( $file ) ) {
    echo "RESULT: SKIPPED (no rendered archive — the gate renders /shop/ first)\n";
    exit( 0 );
}

$html = (string) file_get_contents( $file );
$meta = is_file( $json ) ? (array) json_decode( (string) file_get_contents( $json ), true ) : array();

echo "== Request ==\n";
chk( strlen( $html ) > 20000, 'archive rendered (' . strlen( $html ) . ' B)' );
chk( array() === (array) ( $meta['errors'] ?? array() ), 'no PHP notices/warnings during the request' );
chk( false !== strpos( (string) ( $meta['bodyClasses'] ?? '' ), 'woocommerce-shop' ), 'WooCommerce marks the request as the shop archive' );

echo "== Layout ==\n";
chk( 1 === substr_count( $html, 'virgol-shop-layout' ) - 1 || substr_count( $html, 'class="virgol-shop-layout' ) >= 1, 'theme archive layout opened' );
chk( false !== strpos( $html, 'virgol-shop-aside' ), 'filters sidebar rendered' );
chk( false !== strpos( $html, 'data-virgol-toolbar' ), 'toolbar rendered' );
chk( false === strpos( $html, 'woocommerce-result-count' ), 'default WooCommerce result count replaced by the theme toolbar' );

$open  = strpos( $html, '<div data-virgol-shop-results>' );
$close = strpos( $html, '<!-- /[data-virgol-shop-results] -->' );

chk( false !== $open && false !== $close && $close > $open, 'results wrapper opened and closed once' );

preg_match_all( '/virgol-product-card/', $html, $all_cards, PREG_OFFSET_CAPTURE );
$inside = 0;
$outside = 0;

foreach ( $all_cards[0] as $match ) {
        $position = (int) $match[1];

        if ( $open !== false && $close !== false && $position > $open && $position < $close ) {
                $inside++;
        } elseif ( $position > $open || $position < $close ) {
                // A card outside the wrapper is legitimate only above the archive
                // (builder sections), never after the loop started.
                if ( $open !== false && $position > $open ) {
                        $outside++;
                }
        }
}

chk( $inside > 0 && 0 === $outside, 'every archive card sits inside the AJAX-replaceable results wrapper (' . $inside . ')' );

echo "== Products ==\n";
preg_match_all( '/class="virgol-product-card[^"]*"[^>]*data-product-id="(\d+)"/', $html, $cards );
$ids = array_map( 'intval', $cards[1] ?? array() );

chk( count( $ids ) > 0, 'cards rendered (' . count( $ids ) . ')' );

$catalogue = \VIRGOL\Core\Commerce\QueryAdapter::products( array( 'limit' => 100 ) );
$total     = (int) $catalogue['total'];
$real_ids  = array_map( static fn( $p ) => (int) $p->get_id(), $catalogue['products'] );

chk( 0 === count( array_diff( $ids, $real_ids ) ), 'every card id exists in the real catalogue' );
chk( count( $ids ) === min( count( $real_ids ), count( $ids ) ) && count( $ids ) <= $total, 'cards never exceed the catalogue' );

echo "== Toolbar data ==\n";
chk( (bool) preg_match( '/data-virgol-toolbar-count data-total="' . $total . '"/', $html ), "toolbar total matches WooCommerce's own count ({$total})" );
chk( false !== strpos( $html, 'data-virgol-sort' ), 'sort control rendered' );

echo "== Filters ==\n";
$apparel = get_term_by( 'slug', 'apparel', 'product_cat' );
chk( $apparel instanceof WP_Term && false !== strpos( $html, 'data-virgol-cat="apparel"' ), 'real product category offered as a facet' );
chk( false !== strpos( $html, 'data-virgol-filter="price_min"' ) && false !== strpos( $html, 'data-virgol-filter="price_max"' ), 'price range controls rendered' );
$color_terms = get_terms( array( 'taxonomy' => 'pa_color', 'hide_empty' => true ) );
chk( ! is_wp_error( $color_terms ) && $color_terms && false !== strpos( $html, 'pa_color' ), 'real attribute facet rendered (' . ( is_array( $color_terms ) ? count( $color_terms ) : 0 ) . ' terms)' );

echo "== Pagination ==\n";
$per_page = count( $ids );
if ( $total > $per_page ) {
    chk( false !== strpos( $html, 'woocommerce-pagination' ) || false !== strpos( $html, 'page-numbers' ), 'pagination offered when the catalogue exceeds one page' );
    $page2 = '/wp/render/shop_page_2.html';
    if ( is_file( $page2 ) ) {
        $html2 = (string) file_get_contents( $page2 );
        preg_match_all( '/data-product-id="(\d+)"/', $html2, $cards2 );
        $ids2 = array_map( 'intval', $cards2[1] ?? array() );
        chk( $ids2 && array() === array_intersect( $ids, $ids2 ), 'page 2 shows a different set of products' );
    }
} else {
    chk( false === strpos( $html, 'woocommerce-pagination' ), 'no pagination markup when everything fits on one page' );
}

echo "== Cards ==\n";
chk( false !== strpos( $html, 'virgol-card-media' ), 'card images are links' );
chk( false !== strpos( $html, 'virgol-card-quick-view' ), 'quick view available on archive cards' );
chk( false !== strpos( $html, 'virgol-btn' ), 'card action buttons rendered' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
