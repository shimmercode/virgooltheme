<?php
/**
 * AJAX endpoints used by the shop UI.
 *
 * Every handler verifies a nonce, sanitises input and returns JSON. The mini
 * cart reuses WooCommerce's own fragments so totals, coupons and shipping stay
 * authoritative — the theme never recomputes money.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Woo;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Core\Container;

/**
 * Registers AJAX actions.
 */
final class Ajax {

	/**
	 * Services.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * @param Container $container Services.
	 */
	public function __construct( Container $container ) {
		$this->container = $container;
	}

	/**
	 * Register endpoints.
	 */
	public function register(): void {
		if ( ! Compat::has_woocommerce() ) {
			return;
		}

		// Mini cart fragments (cart count + drawer body).
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'cart_fragments' ) );

		add_action( 'wp_ajax_virgol_quick_view', array( $this, 'quick_view' ) );
		add_action( 'wp_ajax_nopriv_virgol_quick_view', array( $this, 'quick_view' ) );

		add_action( 'wp_ajax_virgol_wishlist_toggle', array( $this, 'wishlist_toggle' ) );
		add_action( 'wp_ajax_nopriv_virgol_wishlist_toggle', array( $this, 'wishlist_toggle' ) );
	}

	/**
	 * Replace the cart count and drawer body fragments.
	 *
	 * @param array<string, string> $fragments Existing fragments.
	 *
	 * @return array<string, string>
	 */
	public function cart_fragments( array $fragments ): array {
		$count = function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;

		$fragments['[data-vg-cart-count]'] = '<span class="vg-icon-btn__count" data-vg-cart-count>' . esc_html( (string) $count ) . '</span>';

		ob_start();
		woocommerce_mini_cart();
		$fragments['[data-vg-cart-body]'] = '<div class="vg-drawer__body widget_shopping_cart_content" data-vg-cart-body>' . ob_get_clean() . '</div>';

		return $fragments;
	}

	/**
	 * Render a product in the quick-view modal.
	 */
	public function quick_view(): void {
		check_ajax_referer( 'virgol_nonce', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$product    = $product_id ? wc_get_product( $product_id ) : false;

		if ( ! $product || 'publish' !== get_post_status( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'virgol' ) ), 404 );
		}

		ob_start();
		?>
		<div class="vg-quick-view__grid">
			<div class="vg-quick-view__media">
				<?php echo $product->get_image( 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup. ?>
			</div>
			<div class="vg-quick-view__content">
				<h2 class="vg-quick-view__title"><?php echo esc_html( $product->get_name() ); ?></h2>
				<div class="vg-quick-view__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
				<div class="vg-quick-view__excerpt"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
				<a class="vg-btn vg-btn--primary" href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
					<?php esc_html_e( 'View full details', 'virgol' ); ?>
				</a>
			</div>
		</div>
		<?php

		wp_send_json_success( array( 'html' => (string) ob_get_clean() ) );
	}

	/**
	 * Toggle a product in the wishlist.
	 *
	 * Guests are tracked in a cookie; logged-in users in user meta. Both are
	 * sanitised to integers and capped to keep storage bounded.
	 */
	public function wishlist_toggle(): void {
		check_ajax_referer( 'virgol_nonce', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

		if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'virgol' ) ), 400 );
		}

		$items   = $this->wishlist_items();
		$exists  = in_array( $product_id, $items, true );

		if ( $exists ) {
			$items = array_values( array_diff( $items, array( $product_id ) ) );
		} else {
			$items[] = $product_id;
			$items   = array_slice( array_unique( $items ), -50 );
		}

		$this->store_wishlist( $items );

		wp_send_json_success(
			array(
				'in_wishlist' => ! $exists,
				'count'       => count( $items ),
			)
		);
	}

	/**
	 * Current wishlist product ids.
	 *
	 * @return array<int, int>
	 */
	private function wishlist_items(): array {
		if ( is_user_logged_in() ) {
			$items = get_user_meta( get_current_user_id(), 'virgol_wishlist', true );

			return is_array( $items ) ? array_map( 'absint', $items ) : array();
		}

		$raw = isset( $_COOKIE['virgol_wishlist'] ) ? wp_unslash( (string) $_COOKIE['virgol_wishlist'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below.

		return array_values( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
	}

	/**
	 * Persist the wishlist.
	 *
	 * @param array<int, int> $items Product ids.
	 */
	private function store_wishlist( array $items ): void {
		$items = array_values( array_map( 'absint', $items ) );

		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), 'virgol_wishlist', $items );

			return;
		}

		setcookie(
			'virgol_wishlist',
			implode( ',', $items ),
			array(
				'expires'  => time() + MONTH_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
}
