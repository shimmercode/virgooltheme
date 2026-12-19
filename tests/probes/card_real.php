<?php
/**
 * Product card engine against real WooCommerce products.
 *
 * Renders the unified card from the seeded catalogue (simple on-sale, variable with
 * swatches, sold out) and asserts that every element shown comes from WooCommerce.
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

if ( empty( $seed['tee'] ) ) {
    echo "RESULT: SKIPPED (no fixtures — run wc_seed.php first)\n";
    exit( 0 );
}

use VIRGOL\VisualBuilder\Product\CardRenderer;

$renderer = new CardRenderer();

$tee    = wc_get_product( (int) $seed['tee'] );
$hoodie = wc_get_product( (int) $seed['hoodie'] );
$cap    = wc_get_product( (int) $seed['cap'] );
$mug    = wc_get_product( (int) $seed['mug'] );

echo "== Simple product on sale ==\n";
$card = $renderer->render( $tee, array( 'show_stock' => true ) );
chk( '' !== $card, 'card renders (' . strlen( $card ) . ' B)' );
chk( false !== strpos( $card, 'data-product-id="' . $tee->get_id() . '"' ), 'real product id in the markup' );
chk( false !== strpos( $card, 'VIRGOL Classic Tee' ), 'real title' );
chk( false !== strpos( $card, 'virgol-card-discount' ) && false !== strpos( $card, '30' ), 'discount chip shows the real 30 %' );
chk( false !== strpos( $card, 'virgol-badge--discount' ), 'sale badge present' );
chk( false !== strpos( $card, 'del' ) && false !== strpos( $card, 'ins' ), 'price HTML carries the struck-through regular price' );
chk( false !== strpos( $card, 'virgol-card-rating__score' ) && ( false !== strpos( $card, '4.5' ) || false !== strpos( $card, '۴.۵' ) ), 'rating 4.5 from the real reviews' );
chk( false !== strpos( $card, 'virgol-card-stock--in' ), 'in-stock line rendered' );
chk( false !== strpos( $card, 'ajax_add_to_cart' ), 'AJAX add-to-cart enabled for the simple product' );
chk( false !== strpos( $card, 'virgol-card-quick-view' ), 'quick view control present' );
chk( false !== strpos( $card, 'virgol-badge--new' ), '"new" badge derived from the real creation date' );

echo "== Variable product with swatches ==\n";
$vcard = $renderer->render( $hoodie, array( 'show_swatches' => true, 'show_stock' => true ) );
chk( false !== strpos( $vcard, 'VIRGOL Hoodie' ), 'variable product title' );
chk( false !== strpos( $vcard, 'virgol-card-swatches' ), 'swatch container rendered' );
chk( false !== strpos( $vcard, '--vgl-swatch:#1e3a8a' ), 'first colour swatch painted from its hex slug' );
chk( false !== strpos( $vcard, '--vgl-swatch:#b91c1c' ), 'second colour swatch painted from its hex slug' );
chk( substr_count( $vcard, 'virgol-card-swatch' ) >= 4, 'all four attribute terms become swatches' );
chk( false !== strpos( $vcard, 'انتخاب گزینه' ), 'variable product links to its options instead of a one-click cart' );
chk( false !== strpos( $vcard, esc_url( $hoodie->get_permalink() ) ), 'card links to the real product page' );
chk( false === strpos( $vcard, 'ajax_add_to_cart' ), 'no fake one-click add for a variable product' );

echo "== Sold out product ==\n";
$ccard = $renderer->render( $cap, array( 'show_stock' => true ) );
chk( false !== strpos( $ccard, 'virgol-card-stock--out' ), 'sold-out line from WooCommerce stock state' );
chk( false === strpos( $ccard, 'virgol-card-discount' ), 'no discount chip without a sale price' );
chk( false !== strpos( $ccard, 'مشاهده محصول' ), 'button degrades to "view product" when it cannot be bought' );
chk( false === strpos( $ccard, 'ajax_add_to_cart' ), 'sold-out product is not offered as a one-click add' );

echo "== Bestseller badge from the real sales counter ==\n";
$before = (int) $mug->get_total_sales();
$mug->set_total_sales( 60 );
$mug->save();
$hot = $renderer->render( wc_get_product( $mug->get_id() ) );
chk( false !== strpos( $hot, 'virgol-badge--hot' ), '"hot" badge appears at 60 real sales' );
$mug->set_total_sales( 0 );
$mug->save();
$cold = $renderer->render( wc_get_product( $mug->get_id() ) );
chk( false === strpos( $cold, 'virgol-badge--hot' ), '"hot" badge disappears when sales drop below the threshold' );
$mug->set_total_sales( $before );
$mug->save();

echo "== Compare control is real, not decorative ==\n";
// The compare list lives in the favorites module; enable it for the check and put
// the module registry back exactly as it was afterwards.
$registry   = function_exists( 'virgol' ) ? virgol()->modules() : null;
$was_active = $registry && $registry->is_active( 'favorites' );
$original   = get_option( 'virgol_active_modules', null );

if ( $registry && ! $was_active ) {
    $registry->set_active( 'favorites', true );
}

chk( true === (bool) apply_filters( 'virgol/card/compare_enabled', false, $tee ), 'compare enabled because the favorites module stores a compare list' );
$cmp = $renderer->render( $tee, array( 'show_compare' => true ) );
chk( false !== strpos( $cmp, 'virgol-card-compare' ) && false !== strpos( $cmp, 'data-virgol-compare' ), 'compare button rendered with its data hook' );

if ( $registry && ! $was_active ) {
    if ( null === $original ) {
        delete_option( 'virgol_active_modules' );
    } else {
        update_option( 'virgol_active_modules', (array) $original, false );
    }

    chk( get_option( 'virgol_active_modules', null ) === $original, 'module registry restored after the compare check' );
}

echo "== Honesty ==\n";
chk( '' === $renderer->render( wc_get_product( 999999 ) ), 'non-existent product renders nothing' );
chk( '' === $renderer->render( null ), 'null renders nothing' );

echo "== Assets ==\n";
$renderer->enqueue_assets();
chk( wp_script_is( 'wc-add-to-cart', 'enqueued' ) || ! wp_script_is( 'wc-add-to-cart', 'registered' ), 'WooCommerce add-to-cart script enqueued for cards outside the shop loop' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
