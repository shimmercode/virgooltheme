<?php
/**
 * VIRGOL — Cart drawer (mini-cart panel) and fragments.
 *
 * The drawer is rendered from `VIRGOL\Core\Commerce\CartAdapter::snapshot()`, i.e.
 * from WooCommerce's own cart object: line items, quantities, line totals and the
 * subtotal are WooCommerce's, never re-computed here. Its markup is also registered
 * as a WooCommerce cart fragment (`div.vgl-cart-drawer`), so an AJAX add-to-cart
 * refreshes it through WooCommerce's standard mechanism.
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

use VIRGOL\Core\Commerce\CartAdapter;
use VIRGOL\Core\Commerce\WooStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Cart drawer.
 */
final class CartDrawer {

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'wp_footer', array( $this, 'render' ), 25 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'fragment' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 32 );
	}

	/**
	 * Whether the drawer belongs on this request.
	 */
	public static function enabled(): bool {
		if ( ! WooStatus::active() || ! WooStatus::cart_available() ) {
			return false;
		}

		// The cart and checkout pages are the full experience; a drawer there is noise.
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return false;
		}

		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return false;
		}

		/**
		 * Whether the cart drawer renders on this request.
		 *
		 * @param bool $enabled Default true on store pages.
		 */
		return (bool) apply_filters( 'virgol/shop/cart_drawer_enabled', true );
	}

	/**
	 * Drawer assets.
	 */
	public function assets(): void {
		if ( ! self::enabled() ) {
			return;
		}

		$js = VIRGOL_CHILD_DIR . 'assets/js/virgol-cart-drawer.js';

		if ( ! is_file( $js ) ) {
			return;
		}

		wp_enqueue_script(
			'virgol-cart-drawer',
			VIRGOL_CHILD_URL . 'assets/js/virgol-cart-drawer.js',
			array( 'jquery' ),
			(string) filemtime( $js ),
			true
		);
	}

	/**
	 * Prints the drawer in the footer.
	 */
	public function render(): void {
		if ( ! self::enabled() ) {
			return;
		}

		echo self::markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with escaped parts.
	}

	/**
	 * WooCommerce fragment so AJAX add-to-cart refreshes the drawer.
	 *
	 * @param array<string, string> $fragments Fragments.
	 * @return array<string, string>
	 */
	public function fragment( array $fragments ): array {
		if ( ! self::enabled() ) {
			return $fragments;
		}

		$fragments['div.vgl-cart-drawer'] = self::markup();

		return $fragments;
	}

	/**
	 * Drawer markup from the real cart snapshot.
	 */
	public static function markup(): string {
		$cart   = CartAdapter::snapshot();
		$count  = (int) $cart['count'];
		$cart_url     = function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : home_url( '/cart/' );
		$checkout_url = function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : home_url( '/checkout/' );

		$out  = '<div class="vgl-cart-drawer" data-vgl-cart-drawer data-count="' . esc_attr( (string) $count ) . '" hidden>';
		$out .= '<div class="vgl-cart-drawer__backdrop" data-vgl-cart-close></div>';
		$out .= '<aside class="vgl-cart-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="vgl-cart-drawer-title" tabindex="-1">';
		$out .= '<header class="vgl-cart-drawer__head">';
		$out .= '<h2 id="vgl-cart-drawer-title" class="vgl-cart-drawer__title">' . esc_html__( 'سبد خرید', 'virgol-child' ) . ' <span class="vgl-cart-drawer__count">' . esc_html( (string) $count ) . '</span></h2>';
		$out .= '<button type="button" class="vgl-cart-drawer__close" data-vgl-cart-close aria-label="' . esc_attr__( 'بستن سبد خرید', 'virgol-child' ) . '">&times;</button>';
		$out .= '</header>';

		if ( ! $cart['available'] || ! $cart['items'] ) {
			$out .= '<div class="vgl-cart-drawer__empty">';
			$out .= '<p>' . esc_html__( 'سبد خرید شما خالی است.', 'virgol-child' ) . '</p>';
			$out .= '<a class="virgol-btn virgol-btn--primary" href="' . esc_url( function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' ) ) . '">' . esc_html__( 'رفتن به فروشگاه', 'virgol-child' ) . '</a>';
			$out .= '</div></aside></div>';

			return $out;
		}

		$out .= '<ul class="vgl-cart-drawer__items">';

		foreach ( (array) $cart['items'] as $item ) {
			$out .= '<li class="vgl-cart-drawer__item" data-cart-key="' . esc_attr( (string) $item['key'] ) . '">';
			$out .= '<a class="vgl-cart-drawer__thumb" href="' . esc_url( (string) $item['permalink'] ) . '">' . wp_kses_post( (string) $item['image'] ) . '</a>';
			$out .= '<div class="vgl-cart-drawer__body">';
			$out .= '<a class="vgl-cart-drawer__name" href="' . esc_url( (string) $item['permalink'] ) . '">' . esc_html( (string) $item['name'] ) . '</a>';

			$variation = array();

			foreach ( (array) $item['variation'] as $attribute => $value ) {
				if ( '' === (string) $value ) {
					continue;
				}

				$label       = function_exists( 'wc_attribute_label' ) ? (string) wc_attribute_label( (string) $attribute ) : (string) $attribute;
				$variation[] = $label . ': ' . (string) $value;
			}

			if ( $variation ) {
				$out .= '<div class="vgl-cart-drawer__variation">' . esc_html( implode( ' · ', $variation ) ) . '</div>';
			}

			$out .= '<div class="vgl-cart-drawer__qty">' . esc_html( sprintf( /* translators: %s: quantity. */ __( 'تعداد: %s', 'virgol-child' ), number_format_i18n( (int) $item['quantity'] ) ) ) . '</div>';
			$out .= '<div class="vgl-cart-drawer__line">' . wp_kses_post( function_exists( 'wc_price' ) ? wc_price( (float) $item['line_subtotal'] ) : '' ) . '</div>';
			$out .= '</div></li>';
		}

		$out .= '</ul>';

		$out .= '<footer class="vgl-cart-drawer__foot">';
		$out .= '<div class="vgl-cart-drawer__subtotal"><span>' . esc_html__( 'جمع جزء', 'virgol-child' ) . '</span><strong>' . wp_kses_post( (string) $cart['total_html'] ) . '</strong></div>';
		$out .= '<div class="vgl-cart-drawer__actions">';
		$out .= '<a class="virgol-btn virgol-btn--outline" href="' . esc_url( $cart_url ) . '">' . esc_html__( 'مشاهده سبد خرید', 'virgol-child' ) . '</a>';
		$out .= '<a class="virgol-btn virgol-btn--primary" href="' . esc_url( $checkout_url ) . '">' . esc_html__( 'تسویه حساب', 'virgol-child' ) . '</a>';
		$out .= '</div></footer>';

		$out .= '</aside></div>';

		return $out;
	}
}
