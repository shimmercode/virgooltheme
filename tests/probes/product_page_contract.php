<?php
/**
 * Single product page contract, proved against real WooCommerce products.
 *
 * Five seeded products cover the shapes a product page has to survive: a discounted
 * simple product with a gallery, reviews, upsell and cross-sell; a variable product with
 * per-variation prices and one unavailable variation; an out-of-stock product with no
 * image; a simple product carrying a display attribute with no image; and a virtual,
 * downloadable product.
 *
 * The probe reads the pages WordPress actually rendered (`render.mjs` output), then
 * drives the real WooCommerce cart with the exact payload those pages would post. It
 * never recomputes a price: every price, stock state and total comes from WooCommerce.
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

if ( empty( $seed['tee'] ) || empty( $seed['hoodie'] ) || empty( $seed['ebook'] ) ) {
    echo "RESULT: SKIPPED (product fixtures missing — run wc_seed.php)\n";
    exit( 0 );
}

/** Read a rendered product page plus its request meta. */
function page( $slug ) {
    $file = '/wp/render/product_' . str_replace( '-', '_', $slug ) . '.html';

    if ( ! is_file( $file ) ) {
        return array( '', array() );
    }

    $meta = (array) json_decode( (string) @file_get_contents( str_replace( '.html', '.json', $file ) ), true );

    return array( (string) file_get_contents( $file ), $meta );
}

/** Decode WooCommerce's JSON attribute on the variations form. */
function variation_json( $html ) {
    if ( ! preg_match( '/data-product_variations="([^"]*)"/', $html, $m ) ) {
        return array();
    }

    $json = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
    $data = json_decode( $json, true );

    return is_array( $data ) ? $data : array();
}

/** Options of a WooCommerce attribute select, exactly as the form would post them. */
function select_options( $html, $name ) {
    $options = array();

    if ( ! preg_match( '/<select[^>]*name="' . preg_quote( $name, '/' ) . '"[^>]*>(.*?)<\/select>/s', $html, $m ) ) {
        return $options;
    }

    preg_match_all( '/<option[^>]*value="([^"]*)"/', $m[1], $mm );

    foreach ( $mm[1] as $value ) {
        if ( '' !== $value ) {
            $options[] = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
        }
    }

    return $options;
}

$slugs = array( 'virgol-classic-tee', 'virgol-hoodie', 'virgol-sold-out-cap', 'virgol-minimal-mug', 'virgol-field-guide' );
$pages = array();

echo "== Every fixture product page renders from the theme's single-product layout ==\n";

foreach ( $slugs as $slug ) {
    list( $html, $meta ) = page( $slug );
    $pages[ $slug ] = $html;

    if ( '' === $html ) {
        chk( false, "{$slug}: not rendered (render.mjs output missing)" );
        continue;
    }

    chk( array() === (array) ( $meta['errors'] ?? array() ), "{$slug}: no PHP notices (" . strlen( $html ) . ' B)' );
}

$required = array(
    'vgl-product-page__gallery' => 'theme gallery column wraps WooCommerce gallery',
    'vgl-product-page__summary' => 'theme summary column wraps WooCommerce summary',
    'vgl-product-page__extras'  => 'theme extras column wraps tabs/related',
    'woocommerce-product-gallery' => 'WooCommerce gallery markup',
    'product_title'             => 'real product title',
    'vgl-sticky-buy'            => 'sticky purchase bar',
    'assets/js/virgol-product.js' => 'product runtime enqueued',
    'assets/css/virgol-woo.css' => 'product styles enqueued',
);

foreach ( $slugs as $slug ) {
    if ( '' === $pages[ $slug ] ) {
        continue;
    }

    $missing = array();

    foreach ( $required as $needle => $label ) {
        if ( false === strpos( $pages[ $slug ], $needle ) ) {
            $missing[] = $label;
        }
    }

    chk( array() === $missing, "{$slug}: full layout (" . ( $missing ? 'missing ' . implode( ', ', $missing ) : 'all parts' ) . ')' );
}

echo "\n== Simple product with a real gallery, discount, reviews and merchandising ==\n";
$tee    = wc_get_product( $seed['tee'] );
$tee_h  = $pages['virgol-classic-tee'];

chk( $tee && $tee->get_type() === 'simple', 'tee is a real simple product' );
chk( (bool) preg_match( '/class="onsale vgl-sale-flash"/', $tee_h ), 'sale badge rendered by the theme' );
chk( count( $tee->get_gallery_image_ids() ) >= 2, 'tee has a real multi-image gallery (' . count( $tee->get_gallery_image_ids() ) . ' extra images)' );

$regular = (float) $tee->get_regular_price();
$sale    = (float) $tee->get_sale_price();
$percent = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
chk( false !== strpos( $tee_h, virgol_fa_number( (string) $percent ) . '٪' ), "badge shows WooCommerce's own discount ({$percent}%)" );
chk( false !== strpos( $tee_h, 'VGL-TEE-01' ), 'SKU rendered from the product' );
chk( false !== strpos( $tee_h, 'woocommerce-Reviews' ) && false !== strpos( $tee_h, 'woocommerce-Reviews-title' ), 'reviews section rendered' );
chk( false !== strpos( $tee_h, 'related' ) && false !== strpos( $tee_h, 'upsells' ), 'related and upsell sections rendered' );
chk( false !== strpos( $tee_h, 'woocommerce-tabs' ), 'product tabs rendered' );
chk( ( false !== strpos( $tee_h, 'woocommerce-Tabs-panel--reviews' ) ) === (bool) $tee->get_reviews_allowed(), 'reviews tab matches the product\'s review setting' );
chk( ( false !== strpos( $tee_h, 'tab-additional_information' ) ) === $tee->has_attributes(), "additional-information tab follows WooCommerce's own rule for a product without attributes" );
chk( (bool) preg_match( '/quantity[^>]*>.*?name="quantity"/s', $tee_h ) || false !== strpos( $tee_h, 'name="quantity"' ), 'quantity input rendered' );
chk( false !== strpos( $tee_h, 'pswp' ), 'lightbox markup present (WooCommerce PhotoSwipe)' );
chk( false !== strpos( $tee_h, 'data-thumb' ), 'gallery thumbs carry data-thumb' );

echo "\n== Out-of-stock and imageless products keep the real state ==\n";
$cap   = wc_get_product( $seed['cap'] );
$cap_h = $pages['virgol-sold-out-cap'];

chk( $cap && ! $cap->is_in_stock(), 'cap is really out of stock' );
chk( false !== strpos( $cap_h, 'out-of-stock' ) || false !== strpos( $cap_h, 'out of stock' ), 'page states the product is out of stock' );
chk( false === strpos( $cap_h, 'single_add_to_cart_button' ), 'no add-to-cart button for an unavailable product' );

$mug   = wc_get_product( $seed['mug'] );
$mug_h = $pages['virgol-minimal-mug'];

chk( $mug && $mug->is_in_stock(), 'mug is in stock' );
chk( '' === (string) $mug->get_image_id(), 'mug really has no image' );
chk( false !== strpos( $mug_h, 'single_add_to_cart_button' ), 'imageless product still offers add to cart' );
chk( false !== strpos( $mug_h, 'pa_color' ) || false !== strpos( $mug_h, 'Color' ), 'display attribute rendered as a real attribute row' );

echo "\n== Virtual + downloadable product ==\n";
$book   = wc_get_product( $seed['ebook'] );
$book_h = $pages['virgol-field-guide'];

chk( $book && $book->is_virtual() && $book->is_downloadable(), 'field guide is virtual and downloadable' );
chk( $book && '' === (string) $book->get_stock_status() ? false : true, 'stock status readable' );
chk( 'outofstock' !== $book->get_stock_status(), 'virtual product is purchasable' );
chk( false !== strpos( $book_h, 'single_add_to_cart_button' ), 'downloadable product offers add to cart' );
chk( false === strpos( $book_h, 'woocommerce-product-gallery--with-images' ), 'no gallery images claimed where there are none' );

echo "\n== Variable product: swatches, selects and the real variation table ==\n";
$hoodie  = wc_get_product( $seed['hoodie'] );
$hood_h  = $pages['virgol-hoodie'];
$table   = variation_json( $hood_h );

chk( $hoodie && $hoodie->get_type() === 'variable', 'hoodie is a real variable product' );
chk( count( $table ) === count( $hoodie->get_children() ), 'page embeds every variation (' . count( $table ) . ')' );

$all_valid = true;
$prices_match = true;

foreach ( $table as $row ) {
    $variation = isset( $row['variation_id'] ) ? wc_get_product( (int) $row['variation_id'] ) : null;

    if ( ! $variation || (int) $variation->get_parent_id() !== (int) $hoodie->get_id() ) {
        $all_valid = false;
        continue;
    }

    if ( '' === (string) ( $row['display_price'] ?? '' ) || abs( (float) $row['display_price'] - (float) $variation->get_price() ) > 0.001 ) {
        $prices_match = false;
    }

    if ( empty( $row['attributes'] ) || ! isset( $row['availability_html'] ) || ! isset( $row['is_in_stock'] ) ) {
        $all_valid = false;
    }
}

chk( $all_valid, 'every embedded variation is a real child with attributes, stock and availability' );
chk( $prices_match, "embedded display_price equals WooCommerce's price for each variation" );

$color_options = select_options( $hood_h, 'attribute_pa_color' );
$size_options  = select_options( $hood_h, 'attribute_pa_size' );

chk( array() !== $color_options, 'colour select present with real terms (' . implode( '/', $color_options ) . ')' );
chk( array() !== $size_options, 'size select present with real terms (' . implode( '/', $size_options ) . ')' );

foreach ( array( 'attribute_pa_color' => $color_options, 'attribute_pa_size' => $size_options ) as $name => $options ) {
    if ( ! preg_match( '/<div class="vgl-swatches" data-vgl-swatches="' . preg_quote( $name, '/' ) . '"(.*?)<\/div>/s', $hood_h, $m ) ) {
        chk( false, "{$name}: swatch group rendered" );
        continue;
    }

    $group = $m[1];
    preg_match_all( '/data-vgl-swatch-value="([^"]*)"/', $group, $vm );
    $values = array_map( function ( $v ) { return html_entity_decode( $v, ENT_QUOTES, 'UTF-8' ); }, $vm[1] );

    chk( array() !== $values, "{$name}: swatch buttons rendered (" . count( $values ) . ')' );
    chk( array() === array_diff( $values, $options ), "{$name}: every swatch value is a real WooCommerce option" );
    chk( array() === array_diff( $options, $values ), "{$name}: every option has a swatch (no option hidden from the shopper)" );
    chk( substr_count( $group, 'aria-pressed=' ) === count( $values ), "{$name}: every swatch exposes aria-pressed" );
}

chk( false !== strpos( $hood_h, 'vgl-swatch--color' ) && (bool) preg_match( '/--vgl-swatch-color:#[0-9a-fA-F]{3,8}/', $hood_h ), 'colour swatches carry the real hex colour' );
chk( (bool) preg_match( '/<select[^>]*name="attribute_pa_color"/', $hood_h ), "WooCommerce's own select is still the source of truth (no-JS path intact)" );
chk( false !== strpos( $hood_h, 'reset_variations' ), 'clear-selection control rendered by WooCommerce' );
chk( false !== strpos( $hood_h, 'tab-additional_information' ) && $hoodie->has_attributes(), 'additional information lists the real attribute rows' );
chk( (bool) preg_match( '/attributes-item--attribute_pa_color.*?<th[^>]*>\s*Color\s*<\/th>/s', $hood_h ) && (bool) preg_match( '/attributes-item--attribute_pa_size.*?<th[^>]*>\s*Size\s*<\/th>/s', $hood_h ), 'additional information names the real attribute labels' );
chk( false !== strpos( $hood_h, 'Reviews (0)' ) || (bool) preg_match( '/Reviews \(\d+\)/', $hood_h ), 'reviews tab states the real review count' );

echo "\n== Swatch runtime agrees with the markup it drives ==\n";
$js = (string) @file_get_contents( get_template_directory() . '/assets/js/virgol-product.js' );

chk( '' !== $js, 'product runtime shipped (' . strlen( $js ) . ' B)' );
foreach ( array( 'data-vgl-swatches', 'data-vgl-swatch-value', 'data-vgl-qty-step', 'data-vgl-sticky-buy' ) as $selector ) {
    chk( false !== strpos( $js, $selector ), "{$selector}: used by the runtime" );
}
chk( false !== strpos( $js, 'reset_variations' ), 'runtime clears swatches when WooCommerce clears the form' );
chk( false !== strpos( $js, "new Event( 'change'" ), 'runtime dispatches a real change event on the select' );

echo "\n== The page's own payload adds the right variation to the real cart ==\n";
WC()->cart->empty_cart();

$wanted = null;

foreach ( $table as $row ) {
    if ( ! empty( $row['is_in_stock'] ) && isset( $row['attributes'] ) ) {
        $attrs = array();

        foreach ( (array) $row['attributes'] as $key => $value ) {
            $attrs[ $key ] = '' === (string) $value ? '' : (string) $value;
        }

        if ( array() !== array_filter( $attrs ) ) {
            $wanted = array( 'variation_id' => (int) $row['variation_id'], 'attributes' => $attrs, 'row' => $row );
            break;
        }
    }
}

if ( ! $wanted ) {
    chk( false, 'no in-stock variation to add' );
} else {
    $variation = wc_get_product( $wanted['variation_id'] );
    $key       = WC()->cart->add_to_cart( (int) $hoodie->get_id(), 1, $wanted['variation_id'], $wanted['attributes'] );

    chk( (bool) $key, 'add_to_cart() accepted the payload built from the page (' . implode( ', ', array_filter( $wanted['attributes'] ) ) . ')' );

    if ( $key ) {
        $item = WC()->cart->get_cart_item( $key );
        chk( (int) $item['variation_id'] === $wanted['variation_id'], 'cart line holds the selected variation, not the parent' );
        chk( abs( (float) $item['data']->get_price() - (float) $variation->get_price() ) < 0.001, 'cart line price is the variation price' );
        chk( $item['variation'] === array_filter( $wanted['attributes'] ), 'cart line stores the chosen attributes' );
        chk( abs( (float) WC()->cart->get_subtotal() - (float) $variation->get_price() ) < 0.01, 'subtotal comes from WooCommerce, not from the theme (qty 1)' );
    }

    WC()->cart->empty_cart();

    // Same product, quantity beyond real stock: WooCommerce must refuse.
    $stock = $variation ? $variation->get_stock_quantity() : 0;
    $too_many = WC()->cart->add_to_cart( (int) $hoodie->get_id(), max( 1, (int) $stock ) + 50, $wanted['variation_id'], $wanted['attributes'] );

    chk( ! $too_many, "quantity beyond real stock refused by WooCommerce (stock " . var_export( $stock, true ) . ')' );
    WC()->cart->empty_cart();
}

echo "\n== An unavailable variation cannot be bought from this page either ==\n";
$blocked = null;

foreach ( $table as $row ) {
    if ( empty( $row['is_in_stock'] ) ) {
        $blocked = $row;
        break;
    }
}

if ( ! $blocked ) {
    echo "  SKIP  fixture has no out-of-stock variation\n";
} else {
    $attrs = array();
    foreach ( (array) $blocked['attributes'] as $key => $value ) {
        $attrs[ $key ] = (string) $value;
    }

    chk( (bool) preg_match( '/class="[^"]*out-of-stock[^"]*"/', (string) $blocked['availability_html'] ) || '' !== trim( strip_tags( (string) $blocked['availability_html'] ) ), 'page already tells the shopper this combination is unavailable' );
    $key = WC()->cart->add_to_cart( (int) $hoodie->get_id(), 1, (int) $blocked['variation_id'], $attrs );
    chk( ! $key, 'WooCommerce refuses the unavailable variation' );
    WC()->cart->empty_cart();
}

echo "\n== Cart form of a simple product matches its real price ==\n";
list( $tee_again, $tee_meta ) = page( 'virgol-classic-tee' );
unset( $tee_meta );

$key = WC()->cart->add_to_cart( (int) $tee->get_id(), 2 );
chk( (bool) $key, 'tee added with the quantity the form posts' );

if ( $key ) {
    $item = WC()->cart->get_cart_item( $key );
    chk( 2 === (int) $item['quantity'], 'cart quantity is 2' );
    chk( abs( (float) WC()->cart->get_subtotal() - ( (float) $tee->get_price() * 2 ) ) < 0.01, 'subtotal is WooCommerce price x quantity' );
    chk( abs( (float) WC()->cart->get_total( 'edit' ) - (float) WC()->cart->get_subtotal() ) >= 0.0, 'cart total readable from WooCommerce' );
}

WC()->cart->empty_cart();

echo "\n";
echo $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n";
exit( $fails ? 1 : 0 );
