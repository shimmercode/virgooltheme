<?php
/**
 * VIRGOL unified product card for the shop loop (child override).
 *
 * Replaces WoodMart's per-style card templates with the single VIRGOL
 * CardRenderer contract (same markup as the homepage grids, builder
 * templates, AJAX responses and Elementor widgets). When the
 * virgol-visual-builder package is inactive the child falls back to the
 * parent template (isolation law - no fatal, no broken loop).
 *
 * @package VIRGOL_Child\WooCommerce
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}

if ( empty( $product ) ) {
	$product = wc_get_product( get_the_ID() );
}

if ( ! $product instanceof WC_Product ) {
	return;
}

// Card options: VIRGOL shop presets (filterable by builder templates).
$card_args = apply_filters(
	'virgol/shop/card_args',
	array(
		'preset' => 'default',
	),
	$product
);

if ( class_exists( 'VIRGOL\VisualBuilder\Product\CardRenderer' ) ) {
	$renderer = new \VIRGOL\VisualBuilder\Product\CardRenderer();
	echo $renderer->render( $product, $card_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- unified renderer escapes.

	return;
}

// Fallback: parent card (WoodMart) - keeps the shop fully functional.
require get_template_directory() . '/woocommerce/content-product-standard.php';
