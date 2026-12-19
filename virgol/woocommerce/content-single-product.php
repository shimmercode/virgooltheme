<?php
/**
 * VIRGOL — Single product payload.
 *
 * Custom layout: gallery | summary on a responsive grid, tabs and related
 * products spanning the full width below. All WooCommerce hooks remain
 * official extension points. Rendered inside the woocommerce.php wrapper
 * (header/footer/page band come from the theme chrome).
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}

if ( ! $product instanceof WC_Product ) {
	$product = wc_get_product( get_the_ID() );
}

if ( ! $product instanceof WC_Product ) {
	return;
}

/**
 * Fires before the single product payload.
 */
do_action( 'woocommerce_before_single_product' );
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'vgl-product-page', $product ); ?>>
	<div class="vgl-product-page__gallery">
		<?php
		/**
		 * Gallery + sale badge.
		 */
		do_action( 'woocommerce_before_single_product_summary' );
		?>
	</div>

	<div class="vgl-product-page__summary">
		<?php
		/**
		 * Title, rating, price, short description, cart form, meta.
		 */
		do_action( 'woocommerce_single_product_summary' );
		?>
	</div>

	<div class="vgl-product-page__extras">
		<?php
		/**
		 * Tabs (description / attributes / reviews) + related products.
		 */
		do_action( 'woocommerce_after_single_product_summary' );
		?>
	</div>
</div>
<?php
/**
 * Fires after the single product payload.
 */
do_action( 'woocommerce_after_single_product' );
