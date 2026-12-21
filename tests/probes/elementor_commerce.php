<?php
/**
 * Elementor commerce integration: the VIRGOL widgets and Elementor Pro's WooCommerce
 * Builder, both against the real catalogue.
 *
 * Widget markup is asserted through Elementor's own renderer (`render_content()`), which
 * is the contract the editor uses, and page-level markup is asserted on real front-end
 * renders (the Elementor page with a Text Editor widget, and the Elementor Pro product
 * template).
 */
require '/wp/wp-load.php';

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

if ( ! did_action( 'elementor/loaded' ) || ! class_exists( 'WooCommerce' ) ) {
    echo "RESULT: SKIPPED (needs Elementor and WooCommerce)\n";
    exit( 0 );
}

$seed = (array) get_option( 'virgol_seed', array() );

if ( empty( $seed['tee'] ) || empty( $seed['cap'] ) ) {
    echo "RESULT: SKIPPED (no catalogue fixtures)\n";
    exit( 0 );
}

echo "== Registration ==\n";
$widgets = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
$expected = array( 'virgol_products_grid', 'virgol_category_tiles', 'vgl_motion_slider', 'virgol_builder_template', 'virgol_product_benefits' );
$missing  = array();
foreach ( $expected as $name ) {
    if ( empty( $widgets[ $name ] ) ) {
        $missing[] = $name;
    }
}
chk( array() === $missing, 'all VIRGOL widgets registered (' . implode( ', ', $expected ) . ')' . ( $missing ? ' — missing: ' . implode( ', ', $missing ) : '' ) );

$categories = \Elementor\Plugin::$instance->elements_manager->get_categories();
chk( isset( $categories['virgol'] ), 'VIRGOL panel category registered' );

$grid   = new \VIRGOL\Elementor\Widgets\ProductsGrid(
    array(
        'id'         => 'vgl-commerce-grid',
        'elType'     => 'widget',
        'widgetType' => 'virgol_products_grid',
        'settings'   => array( 'count' => 4, 'orderby' => 'price', 'in_stock_only' => 'yes' ),
    ),
    array()
);
$controls = $grid->get_controls();
$needed   = array( 'count', 'category', 'sale_only', 'in_stock_only', 'orderby', 'preset', 'hover_effect', 'columns' );
$absent   = array();
foreach ( $needed as $control ) {
    if ( ! isset( $controls[ $control ] ) ) {
        $absent[] = $control;
    }
}
chk( array() === $absent, 'grid panel exposes query and card controls' . ( $absent ? ' — absent: ' . implode( ', ', $absent ) : '' ) );

echo "== Products grid on the real catalogue ==\n";
ob_start();
$grid->render_content();
$html = (string) ob_get_clean();

chk( strlen( $html ) > 500, 'widget rendered (' . strlen( $html ) . ' B)' );
chk( false !== strpos( $html, 'class="virgol-products-grid"' ), 'grid wrapper rendered by the theme' );
chk( false !== strpos( $html, 'data-virgol-widget="products-grid"' ), 'wrapper carries the widget marker' );
chk( false !== strpos( $html, '--vgl-cols:4' ) && false !== strpos( $html, 'max-width:1024px' ), 'responsive column CSS emitted from the settings' );

$in_stock = wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'stock_status' => 'instock', 'return' => 'ids' ) );
$sold_out = wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'stock_status' => 'outofstock', 'return' => 'ids' ) );

$cards = preg_match_all( '/class="virgol-product-card/', $html );
chk( $cards === min( 4, count( $in_stock ) ), "card count follows the real in-stock catalogue ({$cards})" );

$sold_out_used = false;
foreach ( $sold_out as $id ) {
    if ( false !== strpos( $html, 'data-product-id="' . (int) $id . '"' ) ) {
        $sold_out_used = true;
    }
}
chk( ! $sold_out_used, '"in stock only" really excludes the sold-out product' );

$prices = array();
if ( preg_match_all( '/&#36;|class="woocommerce-Price-amount/', $html ) ) {
    // Price order is asserted through the rendered ids below; the amount markup is
    // formatted by WooCommerce (Persian digits), so ids are the stable signal.
}
preg_match_all( '/data-product-id="(\d+)"/', $html, $ids );
$rendered_ids = array_values( array_unique( array_map( 'intval', $ids[1] ) ) );
/*
 * Ordering is asserted against the products' own prices rather than against
 * wc_get_products( 'orderby' => 'price' ): that path reads the product meta lookup
 * table, which this fixture install never rebuilt, so WooCommerce's own ordering is
 * the less trustworthy side of the comparison.
 */
$rendered_prices = array();
foreach ( $rendered_ids as $rendered_id ) {
    $rendered_product = wc_get_product( $rendered_id );
    if ( $rendered_product ) {
        $rendered_prices[] = (float) $rendered_product->get_price();
    }
}
$sorted_prices = $rendered_prices;
sort( $sorted_prices );
chk( $rendered_prices === $sorted_prices, 'grid order is price ascending (' . implode( ', ', $rendered_prices ) . ')' );

$tee = wc_get_product( (int) $seed['tee'] );
chk( false !== strpos( $html, esc_url( $tee->get_permalink() ) ), 'cards link to real product permalinks' );
chk( false !== strpos( $html, esc_html( $tee->get_name() ) ), 'cards show the real product name' );
chk( false !== strpos( $html, 'add-to-cart=' . (int) $seed['tee'] ), 'simple products offer their real add-to-cart link' );

echo "== Grid filters are real WooCommerce filters ==\n";
$sale_grid = new \VIRGOL\Elementor\Widgets\ProductsGrid(
    array(
        'id'         => 'vgl-commerce-sale',
        'elType'     => 'widget',
        'widgetType' => 'virgol_products_grid',
        'settings'   => array( 'count' => 8, 'sale_only' => 'yes' ),
    ),
    array()
);
ob_start();
$sale_grid->render_content();
$sale_html = (string) ob_get_clean();

preg_match_all( '/data-product-id="(\d+)"/', $sale_html, $sale_ids );
$rendered_sale = array_values( array_unique( array_map( 'intval', $sale_ids[1] ) ) );
$on_sale       = array_map( 'intval', wc_get_product_ids_on_sale() );

chk( array() !== $rendered_sale, '"on sale only" renders the discounted products' );
chk( array() === array_diff( $rendered_sale, $on_sale ), 'every rendered card is genuinely on sale in WooCommerce' );

echo "== Category tiles on real terms ==\n";
$tiles = new \VIRGOL\Elementor\Widgets\CategoryTiles(
    array(
        'id'         => 'vgl-commerce-cats',
        'elType'     => 'widget',
        'widgetType' => 'virgol_category_tiles',
        'settings'   => array( 'count' => 4, 'show_count' => 'yes' ),
    ),
    array()
);
ob_start();
$tiles->render_content();
$tiles_html = (string) ob_get_clean();

$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 4, 'parent' => 0 ) );
chk( ! is_wp_error( $terms ) && array() !== $terms, 'WooCommerce product categories exist' );
if ( ! is_wp_error( $terms ) && $terms ) {
    $first = $terms[0];
    chk( false !== strpos( $tiles_html, esc_html( $first->name ) ), 'tile shows a real category name (' . esc_html( $first->name ) . ')' );
    chk( false !== strpos( $tiles_html, esc_url( (string) get_term_link( $first ) ) ), 'tile links to that category archive' );
    chk( false !== strpos( $tiles_html, 'virgol-badge' ), 'tile shows the real product count badge' );
}

echo "== Elementor Pro WooCommerce Builder ==\n";
$product_html = (string) @file_get_contents( '/wp/render/product_virgol_classic_tee.html' );
$template     = get_page_by_path( 'vgl-pro-product', OBJECT, 'elementor_library' );

if ( '' !== $product_html && $template instanceof WP_Post ) {
    chk( false !== strpos( $product_html, 'elementor-page-' . (int) $template->ID ), 'Pro product template is applied to the real product' );
    chk( false !== strpos( $product_html, 'VGL PRO PRODUCT TEMPLATE' ), 'template content replaces the default single product layout' );
    chk( false === strpos( $product_html, 'vgl-product-page__summary' ), 'the theme\'s own product layout steps aside for the template' );
    chk( false !== strpos( $product_html, $tee->get_name() ), 'the template still renders the real product title' );
    chk( false !== strpos( $product_html, 'elementor-heading-title' ) && false !== strpos( $product_html, 'elementor-widget-heading' ), 'Elementor widget markup survives on the template path' );
    chk( false !== strpos( $product_html, 'vgl-sticky-buy' ), 'theme commerce extras attach to Woo hooks inside the template' );
} else {
    echo "  SKIP  Pro template fixture missing\n";
}

/* ------------------------- Elementor's `the_content` render path ------------------------ */
echo "== Elementor content path ==\n";

$text_file = '/wp/render/vlg_el_text.html';
$text_html = is_readable( $text_file ) ? (string) file_get_contents( $text_file ) : '';

chk( '' !== $text_html, 'the Text Editor page rendered' );

if ( '' !== $text_html ) {
    chk( false !== strpos( $text_html, 'elementor-widget-text-editor' ), 'the page really went through Elementor' );
    chk( false !== strpos( $text_html, '<div class="vgl-wrap">' ), 'a widget`s own div wrapper and class survive the_content (B-005 regression)' );
    chk( false !== strpos( $text_html, '<span class="vgl-in">hello editor</span>' ), 'nested span wrapper, class and text survive too' );
}

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
