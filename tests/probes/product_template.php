<?php
/**
 * Elementor product templates: a designed single-product page that behaves like the theme's.
 *
 * What this proves, on real products rendered through the real front end:
 *
 *  - a category-conditioned product template takes over the product page;
 *  - a product-specific template overrides the broader one;
 *  - gallery, title, price, add-to-cart, data tabs and related products all come from
 *    Elementor Pro's own WooCommerce widgets and carry the product's real values;
 *  - variable products keep their variations form and real variation data;
 *  - VIRGOL's dynamic tag resolves to the product's real price instead of a placeholder;
 *  - the theme's sticky buy bar survives a designed template (it used to disappear);
 *  - a product outside every condition keeps the native VIRGOL layout.
 */
require '/wp/wp-load.php';

$fails = 0;
function chk( $c, $l ) {
	global $fails;
	echo ( $c ? '  PASS  ' : '  FAIL  ' ) . $l . "\n";
	if ( ! $c ) {
		$fails++;
	}
}

/**
 * Normalises a string for price comparison: Persian/Arabic digits to ASCII, no whitespace,
 * no tags.
 *
 * The theme renders prices in Persian numerals, so a plain substring test against WooCommerce's
 * `get_price_html()` would compare different alphabets, not different money.
 *
 * @param string $value Raw text.
 * @return string
 */
function tmpl_norm( string $value ): string {
	$value = wp_strip_all_tags( $value );
	$value = strtr(
		$value,
		array(
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
			'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
			'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			'٫' => '.', '،' => ',',
		)
	);

	return (string) preg_replace( '/\s+/u', '', $value );
}

/**
 * Puts WooCommerce into a real product context (the tabs filter reads globals).
 *
 * @param WP_Post $post Product post.
 */
function tmpl_enter_product( WP_Post $post ): void {
	$GLOBALS['post']    = $post;
	$GLOBALS['product'] = wc_get_product( (int) $post->ID );

	setup_postdata( $post );
}

function tmpl_page( string $file ): string {
	$path = '/wp/render/' . $file . '.html';

	return is_readable( $path ) ? (string) file_get_contents( $path ) : '';
}

/**
 * PHP notices recorded while rendering that page.
 *
 * @param string $file Render slug.
 * @return array<int, string>
 */
function tmpl_errors( string $file ): array {
	$path = '/wp/render/' . $file . '.json';

	if ( ! is_readable( $path ) ) {
		return array( 'missing render' );
	}

	$data = json_decode( (string) file_get_contents( $path ), true );

	return is_array( $data ) && isset( $data['errors'] ) ? (array) $data['errors'] : array( 'unreadable render json' );
}

if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) || ! class_exists( 'WooCommerce' ) ) {
	echo "RESULT: SKIPPED (needs Elementor Pro and WooCommerce)\n";
	exit( 0 );
}

$apparel = get_page_by_path( 'vgl-product-apparel', OBJECT, 'elementor_library' );
$cap_tpl = get_page_by_path( 'vgl-product-cap', OBJECT, 'elementor_library' );

if ( ! $apparel instanceof WP_Post || ! $cap_tpl instanceof WP_Post ) {
	echo "RESULT: SKIPPED (product template fixtures missing)\n";
	exit( 0 );
}

$tee    = get_page_by_path( 'virgol-classic-tee', OBJECT, 'product' );
$cap    = get_page_by_path( 'virgol-sold-out-cap', OBJECT, 'product' );
$hoodie = get_page_by_path( 'virgol-hoodie', OBJECT, 'product' );
$ebook  = get_page_by_path( 'virgol-field-guide', OBJECT, 'product' );

if ( ! $tee instanceof WP_Post || ! $cap instanceof WP_Post || ! $hoodie instanceof WP_Post || ! $ebook instanceof WP_Post ) {
	echo "RESULT: SKIPPED (catalogue fixtures missing)\n";
	exit( 0 );
}

/* ------------------------------------------------------- category template */
echo "== Category-conditioned product template ==\n";

$tee_html = tmpl_page( 'product_virgol_classic_tee' );
chk( '' !== $tee_html, 'the product page rendered' );
chk( array() === tmpl_errors( 'product_virgol_classic_tee' ), 'no PHP notices while rendering a designed product page' . ( tmpl_errors( 'product_virgol_classic_tee' ) ? ' — ' . implode( ' | ', tmpl_errors( 'product_virgol_classic_tee' ) ) : '' ) );
chk( false !== strpos( $tee_html, 'elementor-page-' . (int) $apparel->ID ), 'the category template is applied to a product in that category' );
chk( false === strpos( $tee_html, 'vgl-product-page' ), 'the native VIRGOL layout is replaced, not doubled' );

$tee_product = wc_get_product( (int) $tee->ID );
$tee_name    = $tee_product ? (string) $tee_product->get_name() : '';
$tee_price   = $tee_product ? wp_strip_all_tags( (string) $tee_product->get_price_html() ) : '';

chk( false !== strpos( $tee_html, 'woocommerce-product-gallery' ), 'gallery widget renders the product gallery' );
chk( '' !== $tee_name && false !== strpos( $tee_html, esc_html( $tee_name ) ), 'the real product title is on the page' );
$tee_norm = tmpl_norm( $tee_html );
$tee_want = (string) $tee_product->get_price();

chk( '' !== $tee_want && false !== strpos( $tee_norm, tmpl_norm( $tee_want ) ), 'the real price (' . $tee_want . ') is on the page' );
chk( $tee_product->is_on_sale() && false !== strpos( $tee_html, '<del' ) && false !== strpos( $tee_html, '<ins' ), 'the sale price and the struck-through regular price both render' );
chk( false !== strpos( $tee_html, 'single_add_to_cart_button' ), 'add-to-cart widget renders a working cart form' );
tmpl_enter_product( $tee );
$tee_tabs = array_keys( (array) apply_filters( 'woocommerce_product_tabs', array() ) );

chk( array() !== $tee_tabs, 'WooCommerce defines tabs for this product: ' . implode( ', ', $tee_tabs ) );
chk( false !== strpos( $tee_html, 'woocommerce-tabs' ), 'data tabs widget renders the WooCommerce tabs' );

foreach ( $tee_tabs as $tab ) {
	chk( false !== strpos( $tee_html, 'id="tab-' . $tab . '"' ), 'real tab rendered: ' . $tab );
}

chk( false !== strpos( $tee_html, 'related products' ), 'related-products widget renders the real related section' );

$dynamic_heading = (bool) preg_match( '/elementor-widget-heading[^>]*>.*?woocommerce-Price-amount/s', $tee_html );
chk( $dynamic_heading, 'the VIRGOL dynamic tag resolved to the product price inside a heading' );
chk( false === strpos( $tee_html, '[elementor-tag' ), 'no unresolved dynamic-tag placeholder leaked into the page' );

/* ------------------------------------------------------- theme features */
echo "== Theme features inside a designed template ==\n";

chk( 1 === substr_count( $tee_html, 'data-vgl-sticky-buy' ), 'the sticky buy bar renders exactly once' );
chk( false !== strpos( $tee_html, 'vgl-product-benefits' ), 'the VIRGOL benefits widget renders the theme list' );
chk( 3 === preg_match_all( '/vgl-product-benefits__item/', $tee_html ), 'the benefits list has its three real items' );

/* ------------------------------------------------ product-specific template */
echo "== Product-specific template overrides the broader one ==\n";

$cap_html = tmpl_page( 'product_virgol_sold_out_cap' );
chk( '' !== $cap_html, 'the second product page rendered' );
chk( false !== strpos( $cap_html, 'elementor-page-' . (int) $cap_tpl->ID ), 'the product-specific template wins for its product' );
chk( false === strpos( $cap_html, 'elementor-page-' . (int) $apparel->ID ), 'the category template does not also apply' );
chk( false !== strpos( $cap_html, 'VGL CAP TEMPLATE' ), 'the specific template body rendered' );
chk( 1 === substr_count( $cap_html, 'data-vgl-sticky-buy' ), 'the sticky bar still renders once on the specific template' );
chk( false === strpos( $cap_html, 'vgl-product-benefits' ), 'widgets stay template-driven: no benefits row was injected' );

$cap_product = wc_get_product( (int) $cap->ID );
chk( $cap_product && false !== strpos( tmpl_norm( $cap_html ), tmpl_norm( (string) $cap_product->get_price() ) ), 'the specific template shows the real price' );
chk( false !== strpos( $cap_html, 'out-of-stock' ) || false !== strpos( $cap_html, 'ناموجود' ), 'the sold-out product keeps its real stock state' );

/* --------------------------------------------------------- variable product */
echo "== Variable product ==\n";

$hoodie_html = tmpl_page( 'product_virgol_hoodie' );
chk( '' !== $hoodie_html, 'the variable product page rendered' );
chk( false !== strpos( $hoodie_html, 'variations_form' ), 'the variations form survives the designed template' );

$hoodie_product = wc_get_product( (int) $hoodie->ID );
$variations     = $hoodie_product && method_exists( $hoodie_product, 'get_children' ) ? (array) $hoodie_product->get_children() : array();

chk( count( $variations ) >= 4, 'the variable product really has ' . count( $variations ) . ' variations' );
chk( false !== strpos( $hoodie_html, 'data-product_variations' ), 'variation data is localised for the runtime' );

$variation_prices = 0;

foreach ( $variations as $variation_id ) {
	$variation = wc_get_product( (int) $variation_id );

	if ( $variation && false !== strpos( $hoodie_html, (string) $variation->get_price() ) ) {
		$variation_prices++;
	}
}

chk( $variation_prices > 0, 'at least one real variation price appears in the page data (' . $variation_prices . ')' );

/* --------------------------------------------------------------- fallback */
echo "== Fallback to the native VIRGOL layout ==\n";

$ebook_html = tmpl_page( 'product_virgol_field_guide' );
chk( '' !== $ebook_html, 'the product outside every condition rendered' );
chk( false !== strpos( $ebook_html, 'vgl-product-page' ), 'it keeps the native VIRGOL single-product layout' );
chk( false === strpos( $ebook_html, 'elementor-page-' ), 'no Elementor product template was forced onto it' );
chk( false !== strpos( $ebook_html, 'vgl-product-benefits' ), 'the WooCommerce-hook benefits row still renders there' );
chk( 1 === substr_count( $ebook_html, 'data-vgl-sticky-buy' ), 'the sticky bar renders once on the native layout too' );

/* ------------------------------------------------- the shared hook contract */
echo "== One sticky bar per request, whichever path renders it ==\n";

$query = new WP_Query();
$query->init();
$query->is_singular    = true;
$query->is_single      = true;
$query->queried_object = $tee;
$query->queried_object_id = (int) $tee->ID;
$query->post           = $tee;
$query->posts          = array( $tee );

$GLOBALS['wp_query'] = $query;
$GLOBALS['post']     = $tee;
setup_postdata( $tee );

$page = function_exists( 'is_product' ) ? is_product() : false;
chk( $page, 'the product context is real (is_product())' );

ob_start();
do_action( 'elementor/theme/after_do_location', 'product' );
do_action( 'woocommerce_after_single_product' );
$bars = (string) ob_get_clean();

chk( 1 === substr_count( $bars, 'data-vgl-sticky-buy' ), 'both render paths together emit one bar' );
chk( false !== strpos( $bars, (string) $tee_name ), 'the bar carries the real product name' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
exit( 0 === $fails ? 0 : 1 );
