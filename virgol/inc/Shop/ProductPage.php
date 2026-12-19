<?php
/**
 * VIRGOL — Single product page extras.
 *
 * The page itself is `woocommerce/content-single-product.php` (theme layout with
 * WooCommerce's own gallery/summary/tabs/related hooks, so extensions keep working).
 * This service adds the storefront parts that only exist when real product data is
 * available: a sticky buy bar and a benefits row, both driven by the current product.
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

use VIRGOL\Core\Commerce\WooStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Product page extras.
 */
final class ProductPage {

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_after_single_product', array( $this, 'sticky_bar' ), 20 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'benefits_row' ), 44 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 33 );
	}

	/**
	 * Current product for the request.
	 */
	private static function product() {
		if ( ! WooStatus::active() || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$product = wc_get_product( get_the_ID() );

		return $product && method_exists( $product, 'get_id' ) ? $product : null;
	}

	/**
	 * Product page assets.
	 */
	public function assets(): void {
		if ( ! WooStatus::is_product_page() ) {
			return;
		}

		$js = VIRGOL_CHILD_DIR . 'assets/js/virgol-product.js';

		if ( is_file( $js ) ) {
			wp_enqueue_script(
				'virgol-product',
				VIRGOL_CHILD_URL . 'assets/js/virgol-product.js',
				array( 'jquery' ),
				(string) filemtime( $js ),
				true
			);
		}
	}

	/**
	 * Sticky buy bar: real thumbnail, name, price and the product's own cart action.
	 */
	public function sticky_bar(): void {
		$product = self::product();

		if ( ! $product ) {
			return;
		}

		/**
		 * Whether the sticky buy bar renders on product pages.
		 *
		 * @param bool  $enabled Default true.
		 * @param mixed $product Product.
		 */
		if ( true !== apply_filters( 'virgol/product/sticky_bar', true, $product ) ) {
			return;
		}

		$id        = (int) $product->get_id();
		$type      = method_exists( $product, 'get_type' ) ? (string) $product->get_type() : 'simple';
		$purchasable = method_exists( $product, 'is_purchasable' ) && method_exists( $product, 'is_in_stock' )
			? ( (bool) $product->is_purchasable() && (bool) $product->is_in_stock() )
			: false;

		/**
		 * Scroll distance (px) before the sticky bar appears.
		 *
		 * @param int   $threshold Default 600.
		 * @param mixed $product   Product.
		 */
		$threshold = (int) apply_filters( 'virgol/product/sticky_threshold', 600, $product );

		echo '<div class="vgl-sticky-buy" data-vgl-sticky-buy data-threshold="' . esc_attr( (string) $threshold ) . '" hidden>';
		echo '<div class="vgl-sticky-buy__inner">';
		echo '<a class="vgl-sticky-buy__thumb" href="#product-' . esc_attr( (string) $id ) . '">' . wp_kses_post( (string) $product->get_image( 'woocommerce_thumbnail' ) ) . '</a>';
		echo '<div class="vgl-sticky-buy__text">';
		echo '<span class="vgl-sticky-buy__name">' . esc_html( (string) $product->get_name() ) . '</span>';
		echo '<span class="vgl-sticky-buy__price">' . wp_kses_post( (string) $product->get_price_html() ) . '</span>';
		echo '</div>';

		if ( $purchasable && 'simple' === $type ) {
			printf(
				'<a class="virgol-btn virgol-btn--primary vgl-sticky-buy__action single_add_to_cart_button ajax_add_to_cart add_to_cart_button" href="%1$s" data-product_id="%2$s" rel="nofollow">%3$s</a>',
				esc_url( (string) $product->add_to_cart_url() ),
				esc_attr( (string) $id ),
				esc_html( (string) $product->add_to_cart_text() )
			);
		} elseif ( $purchasable ) {
			printf(
				'<a class="virgol-btn virgol-btn--primary vgl-sticky-buy__action" href="#product-%1$s" data-vgl-sticky-goto-form>%2$s</a>',
				esc_attr( (string) $id ),
				esc_html__( 'انتخاب گزینه‌ها', 'virgol-child' )
			);
		} else {
			echo '<span class="vgl-sticky-buy__unavailable">' . esc_html__( 'ناموجود', 'virgol-child' ) . '</span>';
		}

		echo '</div></div>';
	}

	/**
	 * Benefits row (shipping, returns, support): copy is filterable, never product data.
	 */
	public function benefits_row(): void {
		if ( ! WooStatus::is_product_page() ) {
			return;
		}

		/**
		 * Benefits shown under the add-to-cart form.
		 *
		 * @param array<int, array{icon:string, label:string}> $items Default items.
		 */
		$items = (array) apply_filters(
			'virgol/product/benefits',
			array(
				array( 'icon' => '🚚', 'label' => __( 'ارسال سریع به سراسر کشور', 'virgol-child' ) ),
				array( 'icon' => '🛡️', 'label' => __( 'ضمانت اصالت کالا', 'virgol-child' ) ),
				array( 'icon' => '↩️', 'label' => __( '۷ روز مهلت بازگشت', 'virgol-child' ) ),
			)
		);

		if ( ! $items ) {
			return;
		}

		echo '<ul class="vgl-product-benefits">';

		foreach ( $items as $item ) {
			$icon  = isset( $item['icon'] ) ? (string) $item['icon'] : '';
			$label = isset( $item['label'] ) ? (string) $item['label'] : '';

			if ( '' === $label ) {
				continue;
			}

			echo '<li class="vgl-product-benefits__item"><span class="vgl-product-benefits__icon" aria-hidden="true">' . esc_html( $icon ) . '</span><span>' . esc_html( $label ) . '</span></li>';
		}

		echo '</ul>';
	}
}
