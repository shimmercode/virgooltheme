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

		// The drawer can open on any page, so it brings the store stylesheet with it.
		if ( wp_style_is( 'virgol-woo', 'registered' ) ) {
			wp_enqueue_style( 'virgol-woo' );
		}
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
	 *
	 * Every control here posts to `CartAjax`, which calls WooCommerce's cart API. The
	 * quantities, prices and messages rendered are WooCommerce's; the theme only decides
	 * where they appear.
	 */
	public static function markup(): string {
		$cart         = CartAdapter::snapshot();
		$count        = (int) $cart['count'];
		$cart_url     = function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : home_url( '/cart/' );
		$checkout_url = function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : home_url( '/checkout/' );
		$shop_url     = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );

		$out  = '<div class="vgl-cart-drawer" data-vgl-cart-drawer data-count="' . esc_attr( (string) $count ) . '" hidden>';
		$out .= '<div class="vgl-cart-drawer__backdrop" data-vgl-cart-close></div>';
		$out .= '<aside class="vgl-cart-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="vgl-cart-drawer-title" tabindex="-1">';
		$out .= '<header class="vgl-cart-drawer__head">';
		$out .= '<h2 id="vgl-cart-drawer-title" class="vgl-cart-drawer__title">' . esc_html__( 'سبد خرید', 'virgol-child' ) . ' <span class="vgl-cart-drawer__count">' . esc_html( number_format_i18n( $count ) ) . '</span></h2>';
		$out .= '<button type="button" class="vgl-cart-drawer__close" data-vgl-cart-close aria-label="' . esc_attr__( 'بستن سبد خرید', 'virgol-child' ) . '">&times;</button>';
		$out .= '</header>';
		$out .= '<div class="vgl-cart-drawer__notices" data-vgl-cart-notices role="status" aria-live="polite"></div>';
		$out .= '<div class="vgl-cart-drawer__content" data-vgl-cart-content>';

		if ( ! $cart['available'] || ! $cart['items'] ) {
			$out .= '<div class="vgl-cart-drawer__empty">';
			$out .= '<p>' . esc_html__( 'سبد خرید شما خالی است.', 'virgol-child' ) . '</p>';
			$out .= '<a class="virgol-btn virgol-btn--primary" href="' . esc_url( $shop_url ) . '">' . esc_html__( 'رفتن به فروشگاه', 'virgol-child' ) . '</a>';
			$out .= '</div>';
			$out .= '</div></aside></div>';

			return $out;
		}

		$out .= '<ul class="vgl-cart-drawer__items">';

		foreach ( (array) $cart['items'] as $item ) {
			$key      = (string) $item['key'];
			$product  = isset( $item['product'] ) ? $item['product'] : null;
			$quantity = (int) $item['quantity'];
			$max      = $product && method_exists( $product, 'get_max_purchase_quantity' ) ? (int) $product->get_max_purchase_quantity() : 0;
			$max_attr = $max > 0 ? ' max="' . esc_attr( (string) $max ) . '"' : '';

			$out .= '<li class="vgl-cart-drawer__item" data-cart-key="' . esc_attr( $key ) . '">';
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

			$out .= '<div class="vgl-cart-drawer__controls">';
			$out .= '<div class="vgl-qty vgl-cart-drawer__qty">';
			$out .= '<button type="button" class="vgl-qty__btn" data-vgl-cart-step="-1" data-vgl-cart-key="' . esc_attr( $key ) . '" aria-label="' . esc_attr__( 'کاهش تعداد', 'virgol-child' ) . '">−</button>';
			$out .= '<input type="number" class="qty" inputmode="numeric" min="0" step="1"' . $max_attr . ' value="' . esc_attr( (string) $quantity ) . '" data-vgl-cart-qty="' . esc_attr( $key ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: product name. */ __( 'تعداد %s', 'virgol-child' ), (string) $item['name'] ) ) . '">';
			$out .= '<button type="button" class="vgl-qty__btn" data-vgl-cart-step="1" data-vgl-cart-key="' . esc_attr( $key ) . '" aria-label="' . esc_attr__( 'افزایش تعداد', 'virgol-child' ) . '">+</button>';
			$out .= '</div>';
			$out .= '<button type="button" class="vgl-cart-drawer__remove" data-vgl-cart-remove="' . esc_attr( $key ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: product name. */ __( 'حذف %s از سبد خرید', 'virgol-child' ), (string) $item['name'] ) ) . '">&times;</button>';
			$out .= '</div>';

			$out .= '<div class="vgl-cart-drawer__line">' . wp_kses_post( function_exists( 'wc_price' ) ? wc_price( (float) $item['line_subtotal'] ) : '' ) . '</div>';
			$out .= '</div></li>';
		}

		$out .= '</ul>';

		$out .= '<footer class="vgl-cart-drawer__foot">';

		if ( ! empty( $cart['coupons'] ) ) {
			$out .= '<ul class="vgl-cart-drawer__coupons">';

			foreach ( (array) $cart['coupons'] as $code ) {
				$out .= '<li class="vgl-cart-drawer__coupon" data-coupon="' . esc_attr( (string) $code ) . '">';
				$display = function_exists( 'wc_format_coupon_code' ) ? (string) wc_format_coupon_code( (string) $code ) : (string) $code;
				$out .= '<span class="vgl-cart-drawer__coupon-code">' . esc_html( $display ) . '</span>';
				$out .= '<button type="button" class="vgl-cart-drawer__coupon-remove" data-vgl-cart-uncoupon="' . esc_attr( (string) $code ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: coupon code. */ __( 'حذف کد تخفیف %s', 'virgol-child' ), (string) $code ) ) . '">&times;</button>';
				$out .= '</li>';
			}

			$out .= '</ul>';
		}

		$out .= '<form class="vgl-cart-drawer__coupon-form" data-vgl-cart-coupon-form>';
		$out .= '<label class="screen-reader-text" for="vgl-cart-coupon">' . esc_html__( 'کد تخفیف', 'virgol-child' ) . '</label>';
		$out .= '<input type="text" id="vgl-cart-coupon" name="code" placeholder="' . esc_attr__( 'کد تخفیف', 'virgol-child' ) . '" autocomplete="off">';
		$out .= '<button type="submit" class="virgol-btn virgol-btn--outline">' . esc_html__( 'اعمال کد', 'virgol-child' ) . '</button>';
		$out .= '</form>';

		$out .= '<div class="vgl-cart-drawer__subtotal"><span>' . esc_html__( 'جمع جزء', 'virgol-child' ) . '</span><strong data-vgl-cart-subtotal>' . wp_kses_post( function_exists( 'wc_price' ) ? wc_price( (float) $cart['subtotal'] ) : '' ) . '</strong></div>';

		if ( ! empty( $cart['shipping_required'] ) ) {
			$out .= '<p class="vgl-cart-drawer__note">' . esc_html__( 'هزینه ارسال در مرحله تسویه حساب محاسبه می‌شود.', 'virgol-child' ) . '</p>';
		}

		$out .= '<div class="vgl-cart-drawer__actions">';
		$out .= '<a class="virgol-btn virgol-btn--outline" href="' . esc_url( $cart_url ) . '">' . esc_html__( 'مشاهده سبد خرید', 'virgol-child' ) . '</a>';
		$out .= '<a class="virgol-btn virgol-btn--primary" href="' . esc_url( $checkout_url ) . '">' . esc_html__( 'تسویه حساب', 'virgol-child' ) . '</a>';
		$out .= '</div></footer>';

		$out .= '</div></aside></div>';

		return $out;
	}
}
