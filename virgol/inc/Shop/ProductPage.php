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
	 * Whether the sticky bar already rendered in this request.
	 *
	 * The WooCommerce hook and the Elementor location hook can both fire for one request;
	 * the bar must appear once.
	 *
	 * @var bool
	 */
	private static $sticky_rendered = false;

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_after_single_product', array( $this, 'sticky_bar' ), 20 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'benefits_row' ), 44 );
		/*
		 * Elementor Pro's product template replaces WooCommerce's single-product content, so
		 * `woocommerce_after_single_product` never fires on a designed product page and the
		 * sticky buy bar silently disappeared there. Pro announces every theme-builder
		 * location it renders, which is the one hook both paths share.
		 */
		add_action( 'elementor/theme/after_do_location', array( $this, 'after_elementor_location' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 33 );
		add_filter( 'woocommerce_sale_flash', array( $this, 'sale_flash' ), 20, 3 );
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'variation_swatches' ), 20, 2 );
	}

	/**
	 * Renders the product features an Elementor Pro product template would otherwise drop.
	 *
	 * @param string $location Elementor theme-builder location (`product`, `single`, ...).
	 */
	public function after_elementor_location( $location = '' ): void {
		$location = (string) $location;

		if ( ! in_array( $location, array( 'product', 'single', 'single-product' ), true ) ) {
			return;
		}

		if ( ! function_exists( 'is_singular' ) || ! is_singular( 'product' ) ) {
			return;
		}

		$this->sticky_bar();
	}

	/**
	 * Current product for the request.
	 */
	private static function product() {
		if ( ! WooStatus::active() || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$id = (int) get_the_ID();

		// Inside an Elementor template the loop may not be set up yet: fall back to the
		// queried object so product features never key off a blank post.
		if ( $id < 1 || 'product' !== get_post_type( $id ) ) {
			$id = (int) get_queried_object_id();
		}

		$product = $id > 0 ? wc_get_product( $id ) : null;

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
		if ( self::$sticky_rendered ) {
			return;
		}

		$product = self::product();

		if ( ! $product ) {
			return;
		}

		self::$sticky_rendered = true;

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
	 * Sale flash with the real discount percentage.
	 *
	 * WooCommerce renders the "Sale!" badge; the percentage comes from the product's own
	 * regular and sale prices, so no discount is ever invented.
	 *
	 * @param string      $html    Badge markup.
	 * @param \WP_Post     $post    Post object.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function sale_flash( $html, $post = null, $product = null ) {
		if ( ! $product instanceof \WC_Product || ! $product->is_on_sale() ) {
			return $html;
		}

		$percent = self::discount_percent( $product );

		if ( $percent < 1 ) {
			return $html;
		}

		return '<span class="onsale vgl-sale-flash"><span class="vgl-sale-flash__text">' . esc_html__( 'حراج', 'virgol-child' ) . '</span>'
			. '<span class="vgl-sale-flash__percent">-' . esc_html( virgol_fa_number( (string) $percent ) ) . '٪</span></span>';
	}

	/**
	 * Largest real discount on a product, in whole percent.
	 *
	 * Simple products use their own regular/sale price; variable products report the
	 * biggest saving among their variations, because the parent itself carries no price.
	 *
	 * @param \WC_Product $product Product.
	 * @return int
	 */
	private static function discount_percent( \WC_Product $product ) {
		$best = 0;

		if ( method_exists( $product, 'get_children' ) && $product->is_type( 'variable' ) ) {
			foreach ( (array) $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );

				if ( ! $variation || ! $variation->is_on_sale() ) {
					continue;
				}

				$best = max( $best, self::saving( (float) $variation->get_regular_price(), (float) $variation->get_sale_price() ) );
			}

			return $best;
		}

		return self::saving( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
	}

	/**
	 * Whole-percent saving between two prices.
	 *
	 * @param float $regular Regular price.
	 * @param float $sale    Sale price.
	 * @return int
	 */
	private static function saving( $regular, $sale ) {
		if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
			return 0;
		}

		return max( 0, (int) round( ( ( $regular - $sale ) / $regular ) * 100 ) );
	}

	/**
	 * Variation swatches layered on WooCommerce's own attribute dropdown.
	 *
	 * WooCommerce's select stays in the DOM and remains the source of truth: the swatch
	 * buttons only set it and fire `change`, and they mirror its value. With JavaScript
	 * off, the selects work exactly as WooCommerce ships them.
	 *
	 * @param string               $html Dropdown HTML.
	 * @param array<string, mixed> $dropdown_args Dropdown arguments.
	 * @return string
	 */
	public function variation_swatches( $html, $dropdown_args = array() ) {
		if ( ! is_array( $dropdown_args ) || empty( $dropdown_args['attribute'] ) || empty( $dropdown_args['product'] ) ) {
			return $html;
		}

		$product = $dropdown_args['product'];

		if ( ! $product instanceof \WC_Product || ! method_exists( $product, 'get_variation_attributes' ) ) {
			return $html;
		}

		$taxonomy = (string) $dropdown_args['attribute'];
		$name     = 'attribute_' . sanitize_title( $taxonomy );
		$selected = isset( $dropdown_args['selected'] ) ? (string) $dropdown_args['selected'] : '';
		$options  = isset( $dropdown_args['options'] ) ? (array) $dropdown_args['options'] : array();

		if ( ! $options && taxonomy_exists( $taxonomy ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);

			if ( ! is_wp_error( $terms ) ) {
				$options = wp_list_pluck( $terms, 'slug' );
			}
		}

		if ( ! $options ) {
			return $html;
		}

		$label = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $taxonomy ) : $taxonomy;

		$markup = '<div class="vgl-swatches" data-vgl-swatches="' . esc_attr( $name ) . '" role="group" aria-label="' . esc_attr( $label ) . '">';

		foreach ( (array) $options as $term_slug ) {
			$term_slug = (string) $term_slug;
			$term      = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $term_slug, $taxonomy ) : null;
			$term_name = $term && isset( $term->name ) ? (string) $term->name : $term_slug;
			$is_hex    = (bool) preg_match( '/^[0-9a-f]{6}$/i', $term_slug );
			$classes   = 'vgl-swatch';

			if ( $is_hex ) {
				$classes .= ' vgl-swatch--color';
			} elseif ( 'pa_size' === $taxonomy ) {
				$classes .= ' vgl-swatch--size';
			}

			$style = $is_hex ? ' style="--vgl-swatch-color:#' . esc_attr( $term_slug ) . '"' : '';

			$markup .= sprintf(
				'<button type="button" class="%1$s%2$s" data-vgl-swatch-value="%3$s" data-vgl-swatch-for="%4$s" aria-pressed="%5$s"%6$s>'
				. '<span class="vgl-swatch__label">%7$s</span></button>',
				esc_attr( $classes ),
				$selected === $term_slug ? ' is-selected' : '',
				esc_attr( $term_slug ),
				esc_attr( $name ),
				$selected === $term_slug ? 'true' : 'false',
				$style, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped hex value only.
				esc_html( $term_name )
			);
		}

		$markup .= '</div>';

		return $markup . $html;
	}

	/**
	 * Benefits row (shipping, returns, support): copy is filterable, never product data.
	 */
	public function benefits_row(): void {
		if ( ! WooStatus::is_product_page() ) {
			return;
		}

		echo self::benefits_markup(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the builder.
	}

	/**
	 * Benefits row markup.
	 *
	 * Shared by the WooCommerce hook and the Elementor widget, so a designed product
	 * template shows exactly the same benefits as the native layout.
	 *
	 * @return string
	 */
	public static function benefits_markup(): string {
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
			return '';
		}

		$html = '<ul class="vgl-product-benefits">';

		foreach ( $items as $item ) {
			$icon  = isset( $item['icon'] ) ? (string) $item['icon'] : '';
			$label = isset( $item['label'] ) ? (string) $item['label'] : '';

			if ( '' === $label ) {
				continue;
			}

			$html .= '<li class="vgl-product-benefits__item"><span class="vgl-product-benefits__icon" aria-hidden="true">' . esc_html( $icon ) . '</span><span>' . esc_html( $label ) . '</span></li>';
		}

		$html .= '</ul>';

		return $html;
	}
}
