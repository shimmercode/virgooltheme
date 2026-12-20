<?php
/**
 * VIRGOL — cart operations transport.
 *
 * The drawer is a view of WooCommerce's cart, so every operation it offers is a call to
 * the cart API (`add_to_cart`, `set_quantity`, `remove_cart_item`, `apply_coupon`,
 * `remove_coupon`). Nothing is recomputed here: totals, discounts and error messages are
 * WooCommerce's own.
 *
 * The endpoint answers with WooCommerce-style fragments (`woocommerce_add_to_cart_fragments`),
 * so the drawer and the header mini-cart always show the same cart in the same request.
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

use VIRGOL\Core\Commerce\CartAdapter;
use VIRGOL\Core\Commerce\WooStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Cart operations endpoint.
 */
final class CartAjax {

	/**
	 * Action name used for the `wc-ajax` and `admin-ajax` endpoints.
	 */
	public const ACTION = 'virgol_cart';

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'wc_ajax_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'localize' ), 33 );
	}

	/**
	 * Shared nonce for cart writes.
	 */
	public static function nonce(): string {
		return wp_create_nonce( self::ACTION );
	}

	/**
	 * Endpoint URL. WooCommerce's `wc-ajax` route is used when it is available.
	 */
	public static function endpoint(): string {
		if ( class_exists( '\WC_AJAX' ) ) {
			return (string) \WC_AJAX::get_endpoint( self::ACTION );
		}

		return add_query_arg( 'action', self::ACTION, admin_url( 'admin-ajax.php' ) );
	}

	/**
	 * Hands the endpoint and its nonce to the drawer runtime.
	 */
	public function localize(): void {
		if ( ! WooStatus::active() || ! wp_script_is( 'virgol-cart-drawer', 'enqueued' ) ) {
			return;
		}

		wp_localize_script(
			'virgol-cart-drawer',
			'VirgolCart',
			array(
				'endpoint' => self::endpoint(),
				'nonce'    => self::nonce(),
				'cartUrl'  => function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : home_url( '/cart/' ),
			)
		);
	}

	/**
	 * HTTP entry point: nonce, then dispatch, then JSON.
	 */
	public function handle(): void {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			wp_send_json_error( array( 'notices' => array( array( 'type' => 'error', 'message' => __( 'این درخواست منقضی شده است. صفحه را تازه کنید.', 'virgol-child' ) ) ) ), 403 );
		}

		if ( ! WooStatus::active() || ! WooStatus::cart_available() ) {
			wp_send_json_error( array( 'notices' => array( array( 'type' => 'error', 'message' => __( 'فروشگاه در دسترس نیست.', 'virgol-child' ) ) ) ), 503 );
		}

		$op   = isset( $_REQUEST['op'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['op'] ) ) : 'refresh';
		$args = array(
			'product_id'   => isset( $_REQUEST['product_id'] ) ? absint( wp_unslash( (string) $_REQUEST['product_id'] ) ) : 0,
			'quantity'     => isset( $_REQUEST['quantity'] ) ? (int) wp_unslash( (string) $_REQUEST['quantity'] ) : 1,
			'variation_id' => isset( $_REQUEST['variation_id'] ) ? absint( wp_unslash( (string) $_REQUEST['variation_id'] ) ) : 0,
			'attributes'   => array(),
			'key'          => isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['key'] ) ) : '',
			'code'         => isset( $_REQUEST['code'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['code'] ) ) : '',
		);

		if ( isset( $_REQUEST['attributes'] ) && is_array( $_REQUEST['attributes'] ) ) {
			foreach ( wp_unslash( $_REQUEST['attributes'] ) as $attribute => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per key/value below.
				$args['attributes'][ sanitize_text_field( (string) $attribute ) ] = sanitize_text_field( (string) $value );
			}
		}

		$result = self::dispatch( $op, $args );

		wp_send_json_success( $result );
	}

	/**
	 * Runs a cart operation and returns what the interface needs to redraw.
	 *
	 * Kept public and free of HTTP concerns so the same code path can be driven by tests.
	 *
	 * @param string               $op   Operation: add, qty, remove, coupon, uncoupon, refresh.
	 * @param array<string, mixed> $args Arguments.
	 *
	 * @return array<string, mixed>
	 */
	public static function dispatch( string $op, array $args = array() ): array {
		$result = array(
			'success'   => false,
			'op'        => $op,
			'notices'   => array(),
			'fragments' => array(),
		);

		if ( ! WooStatus::active() || ! WooStatus::cart_available() ) {
			$result['notices'][] = array( 'type' => 'error', 'message' => __( 'فروشگاه در دسترس نیست.', 'virgol-child' ) );

			return $result;
		}

		switch ( $op ) {
			case 'add':
				$outcome = CartAdapter::add(
					(int) ( $args['product_id'] ?? 0 ),
					(int) ( $args['quantity'] ?? 1 ),
					(int) ( $args['variation_id'] ?? 0 ),
					(array) ( $args['attributes'] ?? array() )
				);
				break;

			case 'qty':
				$outcome = CartAdapter::update( (string) ( $args['key'] ?? '' ), (int) ( $args['quantity'] ?? 0 ) );
				break;

			case 'remove':
				$outcome = CartAdapter::remove( (string) ( $args['key'] ?? '' ) );
				break;

			case 'coupon':
				$outcome = CartAdapter::apply_coupon( (string) ( $args['code'] ?? '' ) );
				break;

			case 'uncoupon':
				$outcome = CartAdapter::remove_coupon( (string) ( $args['code'] ?? '' ) );
				break;

			case 'refresh':
				$outcome = array( 'success' => true, 'notices' => array() );
				break;

			default:
				$outcome = array(
					'success' => false,
					'notices' => array( array( 'type' => 'error', 'message' => __( 'عملیات ناشناخته.', 'virgol-child' ) ) ),
				);
		}

		$snapshot = CartAdapter::snapshot();

		$result['success']   = (bool) ( $outcome['success'] ?? false );
		$result['notices']   = array_merge( (array) ( $outcome['notices'] ?? array() ), (array) ( $snapshot['notices'] ?? array() ) );
		$result['cart']      = array(
			'available'  => (bool) $snapshot['available'],
			'count'      => (int) $snapshot['count'],
			'subtotal'   => (float) ( $snapshot['subtotal'] ?? 0 ),
			'total'      => (float) ( $snapshot['total'] ?? 0 ),
			'total_html' => (string) ( $snapshot['total_html'] ?? '' ),
			'coupons'    => (array) ( $snapshot['coupons'] ?? array() ),
			'lines'      => count( (array) ( $snapshot['items'] ?? array() ) ),
		);
		$result['fragments'] = self::fragments();

		return $result;
	}

	/**
	 * Fragments for the drawer and the header cart, built by WooCommerce's own filter.
	 *
	 * @return array<string, string>
	 */
	public static function fragments(): array {
		if ( ! WooStatus::active() ) {
			return array();
		}

		return (array) apply_filters( 'woocommerce_add_to_cart_fragments', array() );
	}
}
