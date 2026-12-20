<?php
/**
 * Cart adapter.
 *
 * A thin, read-mostly facade over `WC()->cart`. Every total, tax line and coupon is
 * WooCommerce's own calculation; this class never recomputes money and never writes
 * to cart tables directly. Mutation methods call the official cart API and return
 * the resulting notices so the UI can show exactly what WooCommerce decided.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Cart operations.
 */
final class CartAdapter {

	/**
	 * The cart object, or null.
	 */
	public static function cart() {
		if ( ! WooStatus::cart_available() ) {
			return null;
		}

		return WC()->cart;
	}

	/**
	 * Normalised cart snapshot for fragments and the drawer.
	 *
	 * @return array<string, mixed>
	 */
	public static function snapshot(): array {
		$cart = self::cart();

		if ( null === $cart ) {
			return array(
				'available' => false,
				'count'     => 0,
				'items'     => array(),
				'totals'    => array(),
				'coupons'   => array(),
				'notices'   => array(),
			);
		}

		$items = array();

		foreach ( $cart->get_cart() as $key => $item ) {
			$product = $item['data'] ?? null;

			if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
				continue;
			}

			$items[] = array(
				'key'          => (string) $key,
				'product_id'   => (int) $item['product_id'],
				'variation_id' => (int) ( $item['variation_id'] ?? 0 ),
				'name'         => (string) $product->get_name(),
				'quantity'     => (int) $item['quantity'],
				'line_total'   => (float) $item['line_total'],
				'line_subtotal' => (float) $item['line_subtotal'],
				'unit_price'   => (float) $product->get_price(),
				'permalink'    => (string) $product->get_permalink(),
				'image'        => (string) $product->get_image( 'woocommerce_thumbnail' ),
				'variation'    => (array) ( $item['variation'] ?? array() ),
				'product'      => $product,
			);
		}

		return array(
			'available'    => true,
			'count'        => (int) $cart->get_cart_contents_count(),
			'items'        => $items,
			'subtotal'     => (float) $cart->get_subtotal(),
			'total'        => (float) $cart->get_total( 'edit' ),
			'total_html'   => (string) $cart->get_total(),
			'currency'     => WooStatus::currency(),
			'coupons'      => array_values( (array) $cart->get_applied_coupons() ),
			'shipping_required' => (bool) $cart->needs_shipping(),
			'notices'      => self::notices(),
		);
	}

	/**
	 * Adds a product.
	 *
	 * @param int                  $product_id   Product id.
	 * @param int                  $quantity     Quantity.
	 * @param int                  $variation_id Variation id.
	 * @param array<string, mixed> $variation    Variation attributes.
	 *
	 * @return array<string, mixed> Result with success flag and notices.
	 */
	public static function add( int $product_id, int $quantity = 1, int $variation_id = 0, array $variation = array() ): array {
		$cart = self::cart();

		if ( null === $cart ) {
			return array( 'success' => false, 'reason' => 'woocommerce_unavailable', 'notices' => array() );
		}

		$key = $cart->add_to_cart( $product_id, max( 1, $quantity ), $variation_id, $variation );

		return array(
			'success' => false !== $key && null !== $key,
			'key'     => is_string( $key ) ? $key : '',
			'notices' => self::notices(),
			'count'   => (int) $cart->get_cart_contents_count(),
		);
	}

	/**
	 * Updates a line quantity (0 removes the line, as WooCommerce does).
	 *
	 * @param string $key      Cart item key.
	 * @param int    $quantity New quantity.
	 *
	 * @return array<string, mixed>
	 */
	public static function update( string $key, int $quantity ): array {
		$cart = self::cart();

		if ( null === $cart ) {
			return array( 'success' => false, 'reason' => 'woocommerce_unavailable', 'notices' => array() );
		}

		$ok = $cart->set_quantity( $key, max( 0, $quantity ), true );

		return array(
			'success' => (bool) $ok,
			'notices' => self::notices(),
			'count'   => (int) $cart->get_cart_contents_count(),
			'total'   => (float) $cart->get_total( 'edit' ),
		);
	}

	/**
	 * Removes a line.
	 *
	 * @param string $key Cart item key.
	 *
	 * @return array<string, mixed>
	 */
	public static function remove( string $key ): array {
		$cart = self::cart();

		if ( null === $cart ) {
			return array( 'success' => false, 'reason' => 'woocommerce_unavailable', 'notices' => array() );
		}

		$ok = $cart->remove_cart_item( $key );

		return array(
			'success' => (bool) $ok,
			'notices' => self::notices(),
			'count'   => (int) $cart->get_cart_contents_count(),
			'total'   => (float) $cart->get_total( 'edit' ),
		);
	}

	/**
	 * Applies a coupon through WooCommerce's validation.
	 *
	 * @param string $code Coupon code.
	 *
	 * @return array<string, mixed>
	 */
	public static function apply_coupon( string $code ): array {
		$cart = self::cart();

		if ( null === $cart ) {
			return array( 'success' => false, 'reason' => 'woocommerce_unavailable', 'notices' => array() );
		}

		$code = wc_format_coupon_code( $code );
		$ok   = $cart->apply_coupon( $code );

		return array(
			'success'  => (bool) $ok,
			'code'     => $code,
			'coupons'  => array_values( (array) $cart->get_applied_coupons() ),
			'discount' => (float) $cart->get_discount_total(),
			'notices'  => self::notices(),
		);
	}

	/**
	 * Removes a coupon.
	 *
	 * @param string $code Coupon code.
	 *
	 * @return array<string, mixed>
	 */
	public static function remove_coupon( string $code ): array {
		$cart = self::cart();

		if ( null === $cart ) {
			return array( 'success' => false, 'reason' => 'woocommerce_unavailable', 'notices' => array() );
		}

		$ok = $cart->remove_coupon( wc_format_coupon_code( $code ) );

		return array(
			'success' => (bool) $ok,
			'coupons' => array_values( (array) $cart->get_applied_coupons() ),
			'notices' => self::notices(),
		);
	}

	/**
	 * Current WooCommerce notices as plain strings (already localised/sanitised by WC).
	 *
	 * @return array<int, array{type:string, message:string}>
	 */
	public static function notices(): array {
		if ( ! WooStatus::active() || ! function_exists( 'wc_get_notices' ) ) {
			return array();
		}

		$out = array();

		foreach ( (array) wc_get_notices() as $type => $notices ) {
			foreach ( (array) $notices as $notice ) {
				$message = is_array( $notice ) ? (string) ( $notice['notice'] ?? '' ) : (string) $notice;

				if ( '' !== $message ) {
					$out[] = array( 'type' => (string) $type, 'message' => wp_strip_all_tags( $message ) );
				}
			}
		}

		wc_clear_notices();

		return $out;
	}
}
