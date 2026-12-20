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

		$type        = (string) $product->get_type();
		$purchasable = (bool) $product->is_purchasable() && (bool) $product->is_in_stock();
		$variations  = \VIRGOL\Core\Commerce\VariationAdapter::variations( $product );
		$attributes  = \VIRGOL\Core\Commerce\VariationAdapter::attributes( $product );
		$gallery     = array();

		foreach ( array_merge( $product->get_image_id() ? array( $product->get_image_id() ) : array(), (array) $product->get_gallery_image_ids() ) as $attachment_id ) {
			$url = wp_get_attachment_image_url( (int) $attachment_id, 'woocommerce_single' );

			if ( $url ) {
				$gallery[] = (string) $url;
			}
		}

		$payload = array(
			'id'          => (int) $product->get_id(),
			'type'        => $type,
			'title'       => (string) $product->get_name(),
			'permalink'   => (string) $product->get_permalink(),
			'image'       => (string) $product->get_image( 'woocommerce_single' ),
			'gallery'     => $gallery,
			'price'       => (string) $product->get_price_html(),
			'sku'         => (string) $product->get_sku(),
			'summary'     => wp_kses_post( (string) $product->get_short_description() ),
			'in_stock'    => (bool) $product->is_in_stock(),
			'stock_text'  => self::stock_text( $product ),
			'purchasable' => $purchasable,
			'add_to_cart' => (string) $product->add_to_cart_url(),
			'attributes'  => $attributes,
			'variations'  => $variations,
			// Server-rendered modal body: the browser only injects it, so no product data
			// is ever concatenated into markup on the client.
			'html'        => self::render_body( $product, $attributes, $variations, $purchasable, $gallery ),
		);

		/**
		 * Filters the quick-view payload.
		 *
		 * @param array<string, mixed> $payload Payload.
		 * @param \WC_Product          $product Product.
		 */
		return rest_ensure_response( (array) apply_filters( 'virgol/shop/quick_view_payload', $payload, $product ) );
	}
	/**
	 * WooCommerce's own stock message for the product.
	 *
	 * @param \WC_Product $product Product.
	 */
	private static function stock_text( \WC_Product $product ): string {
		if ( ! $product->is_in_stock() ) {
			return __( 'ناموجود', 'virgol-child' );
		}

		$quantity = $product->get_stock_quantity();

		if ( $product->managing_stock() && null !== $quantity ) {
			return sprintf(
				/* translators: %s: stock quantity. */
				__( 'موجود در انبار: %s عدد', 'virgol-child' ),
				number_format_i18n( (int) $quantity )
			);
		}

		return __( 'موجود در انبار', 'virgol-child' );
	}

	/**
	 * Modal body built from the real product.
	 *
	 * The form posts WooCommerce's own fields (`add-to-cart`, `variation_id`,
	 * `attribute_*`, `quantity`) to the product permalink, so it works with JavaScript
	 * disabled; the runtime upgrades it to an AJAX add through the theme's cart endpoint.
	 *
	 * @param \WC_Product           $product     Product.
	 * @param array<int, mixed>     $attributes  Variation attributes.
	 * @param array<int, mixed>     $variations  Variations.
	 * @param bool                  $purchasable Whether it can be bought right now.
	 * @param array<int, string>    $gallery     Gallery image URLs.
	 */
	private static function render_body( \WC_Product $product, array $attributes, array $variations, bool $purchasable, array $gallery ): string {
		$id    = (int) $product->get_id();
		$title = (string) $product->get_name();

		$out  = '<div class="virgol-qv__media" data-vgl-qv-media>';
		$out .= (string) $product->get_image( 'woocommerce_single', array( 'data-vgl-qv-image' => 'main' ) );

		if ( count( $gallery ) > 1 ) {
			$out .= '<div class="virgol-qv__thumbs">';

			foreach ( $gallery as $index => $url ) {
				$out .= '<button type="button" class="virgol-qv__thumb" data-vgl-qv-thumb="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( /* translators: %d: image number. */ __( 'تصویر %d', 'virgol-child' ), $index + 1 ) ) . '">';
				$out .= '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" width="60" height="60">';
				$out .= '</button>';
			}

			$out .= '</div>';
		}

		$out .= '</div>';
		$out .= '<div class="virgol-qv__info">';
		$out .= '<h3 class="virgol-qv__title" id="virgol-qv-title">' . esc_html( $title ) . '</h3>';
		$out .= '<div class="virgol-qv__price" data-vgl-qv-price>' . wp_kses_post( (string) $product->get_price_html() ) . '</div>';
		$out .= '<p class="virgol-qv__stock' . ( $product->is_in_stock() ? '' : ' is-out' ) . '" data-vgl-qv-stock>' . esc_html( self::stock_text( $product ) ) . '</p>';

		if ( '' !== (string) $product->get_short_description() ) {
			$out .= '<div class="virgol-qv__summary">' . wp_kses_post( (string) $product->get_short_description() ) . '</div>';
		}

		$out .= '<form class="cart virgol-qv__form" method="post" action="' . esc_url( (string) $product->get_permalink() ) . '" data-vgl-qv-form>';
		$out .= '<input type="hidden" name="add-to-cart" value="' . esc_attr( (string) $id ) . '">';

		if ( 'variable' === $product->get_type() && $attributes ) {
			$out .= '<div class="virgol-qv__variations" data-vgl-qv-variations>';

			foreach ( $attributes as $attribute ) {
				$name  = (string) ( $attribute['name'] ?? '' );
				$label = (string) ( $attribute['label'] ?? $name );
				$field = 'attribute_' . $name;

				$out .= '<label class="virgol-qv__label" for="vgl-qv-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
				$out .= '<select id="vgl-qv-' . esc_attr( $name ) . '" name="' . esc_attr( $field ) . '" data-vgl-qv-attr="' . esc_attr( $name ) . '">';
				$out .= '<option value="">' . esc_html__( 'انتخاب کنید', 'virgol-child' ) . '</option>';

				foreach ( (array) ( $attribute['terms'] ?? array() ) as $term ) {
					$slug = (string) ( $term['slug'] ?? '' );
					$out .= '<option value="' . esc_attr( $slug ) . '">' . esc_html( (string) ( $term['name'] ?? $slug ) ) . '</option>';
				}

				$out .= '</select>';
			}

			$out .= '</div>';
			$out .= '<input type="hidden" name="variation_id" value="" data-vgl-qv-variation>';
		}

		$out .= '<div class="virgol-qv__buy">';
		$out .= '<div class="vgl-qty virgol-qv__qty">';
		$out .= '<button type="button" class="vgl-qty__btn" data-vgl-qv-step="-1" aria-label="' . esc_attr__( 'کاهش تعداد', 'virgol-child' ) . '">−</button>';
		$out .= '<input type="number" class="qty" name="quantity" value="1" min="1" step="1" aria-label="' . esc_attr__( 'تعداد', 'virgol-child' ) . '">';
		$out .= '<button type="button" class="vgl-qty__btn" data-vgl-qv-step="1" aria-label="' . esc_attr__( 'افزایش تعداد', 'virgol-child' ) . '">+</button>';
		$out .= '</div>';
		$needs_choice = 'variable' === $product->get_type() && (bool) $attributes;
		$disabled     = ( $purchasable && ! $needs_choice ) ? '' : ' disabled aria-disabled="true"';
		$out .= '<button type="submit" class="virgol-btn virgol-btn--primary virgol-qv__add" data-vgl-qv-add' . $disabled . '>' . esc_html__( 'افزودن به سبد خرید', 'virgol-child' ) . '</button>';
		$out .= '</div>';
		$out .= '</form>';

		$out .= '<p class="virgol-qv__error" data-vgl-qv-error role="alert" hidden></p>';
		$out .= '<a class="virgol-qv__more" href="' . esc_url( (string) $product->get_permalink() ) . '">' . esc_html__( 'مشاهده جزئیات محصول', 'virgol-child' ) . '</a>';
		$out .= '</div>';

		return $out;
	}
}
