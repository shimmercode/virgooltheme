<?php
/**
 * Quick View endpoint.
 *
 * Serves the data the card's Quick View button needs, from real WooCommerce
 * product objects. When WooCommerce is unavailable the endpoint answers with an
 * explicit error instead of empty or invented product data, so the front end can
 * fall back to the product page.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Quick View REST endpoint.
 */
final class QuickView {

	/**
	 * REST namespace.
	 */
	public const NAMESPACE = 'virgol/v1';

	/**
	 * Registers the route.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Route registration.
	 */
	public function routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/quick-view/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'handle' ),
				'args'                => array(
					'id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Returns the quick-view payload.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle( \WP_REST_Request $request ) {
		/*
		 * Detect WooCommerce itself, not the theme's compatibility shims: the shims
		 * define wc_get_product() so a storefront never fatals, and they return null.
		 */
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			return new \WP_Error(
				'virgol_woocommerce_required',
				__( 'Quick View needs WooCommerce.', 'virgol-child' ),
				array( 'status' => 501 )
			);
		}

		$product = wc_get_product( (int) $request['id'] );

		if ( ! $product || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return new \WP_Error(
				'virgol_product_not_found',
				__( 'Product not found.', 'virgol-child' ),
				array( 'status' => 404 )
			);
		}

		$payload = array(
			'id'        => (int) $product->get_id(),
			'title'     => (string) $product->get_name(),
			'permalink' => (string) $product->get_permalink(),
			'image'     => (string) $product->get_image( 'woocommerce_single' ),
			'price'     => (string) $product->get_price_html(),
			'summary'   => wp_kses_post( (string) $product->get_short_description() ),
			'in_stock'  => (bool) $product->is_in_stock(),
			'add_to_cart' => (string) $product->add_to_cart_url(),
		);

		/**
		 * Filters the quick-view payload.
		 *
		 * @param array<string, mixed> $payload Payload.
		 * @param \WC_Product          $product Product.
		 */
		return rest_ensure_response( (array) apply_filters( 'virgol/shop/quick_view_payload', $payload, $product ) );
	}
}
