<?php
/**
 * Variation adapter.
 *
 * Provides the data the product card and page need to render real swatches and
 * variation choices: attributes, per-variation availability, price and image. It
 * reads WooCommerce's own variation objects and never synthesises a variant.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Variation data.
 */
final class VariationAdapter {

	/**
	 * Attributes available for selection, with their terms.
	 *
	 * @param mixed $product Product or id.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function attributes( $product ): array {
		if ( ! WooStatus::active() ) {
			return array();
		}

		if ( is_numeric( $product ) ) {
			$product = wc_get_product( (int) $product );
		}

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_attributes' ) ) {
			return array();
		}

		$out = array();

		foreach ( (array) $product->get_attributes() as $attribute ) {
			if ( ! is_object( $attribute ) || ! method_exists( $attribute, 'get_variation' ) || ! $attribute->get_variation() ) {
				continue;
			}

			$name  = (string) $attribute->get_name();
			$terms = array();

			if ( 0 === strpos( $name, 'pa_' ) && function_exists( 'wc_get_product_terms' ) ) {
				$product_terms = wc_get_product_terms( (int) $product->get_id(), $name, array( 'fields' => 'all' ) );

				foreach ( (array) $product_terms as $term ) {
					if ( ! is_object( $term ) ) {
						continue;
					}

					$slug = (string) $term->slug;

					$terms[] = array(
						'slug'  => $slug,
						'name'  => (string) $term->name,
						'color' => preg_match( '/^[0-9a-f]{6}$/i', $slug ) ? '#' . strtolower( $slug ) : '',
					);
				}
			}

			$out[] = array(
				'name'  => $name,
				'label' => function_exists( 'wc_attribute_label' ) ? (string) wc_attribute_label( $name, $product ) : $name,
				'terms' => $terms,
			);
		}

		return $out;
	}

	/**
	 * Normalised variation rows for JS and server rendering.
	 *
	 * @param mixed $product Product or id.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function variations( $product ): array {
		if ( ! WooStatus::active() ) {
			return array();
		}

		if ( is_numeric( $product ) ) {
			$product = wc_get_product( (int) $product );
		}

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_available_variations' ) ) {
			return array();
		}

		$out = array();

		foreach ( (array) $product->get_available_variations() as $variation ) {
			if ( ! is_array( $variation ) ) {
				continue;
			}

			$out[] = array(
				'id'           => (int) ( $variation['variation_id'] ?? 0 ),
				'attributes'   => (array) ( $variation['attributes'] ?? array() ),
				'price_html'   => (string) ( $variation['price_html'] ?? '' ),
				'display_price' => (float) ( $variation['display_price'] ?? 0 ),
				'is_in_stock'  => (bool) ( $variation['is_in_stock'] ?? false ),
				'is_purchasable' => (bool) ( $variation['is_purchasable'] ?? true ),
				'image'        => (array) ( $variation['image'] ?? array() ),
				'max_qty'      => (int) ( $variation['max_qty'] ?? 0 ),
			);
		}

		return $out;
	}

	/**
	 * A single variation's normalised data.
	 *
	 * @param int $variation_id Variation id.
	 *
	 * @return array<string, mixed> Empty when the variation does not exist.
	 */
	public static function get( int $variation_id ): array {
		if ( ! WooStatus::active() ) {
			return array();
		}

		$variation = wc_get_product( $variation_id );

		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			return array();
		}

		return array(
			'id'           => (int) $variation->get_id(),
			'parent_id'    => (int) $variation->get_parent_id(),
			'attributes'   => (array) $variation->get_variation_attributes(),
			'price_html'   => (string) $variation->get_price_html(),
			'price'        => (float) $variation->get_price(),
			'is_in_stock'  => (bool) $variation->is_in_stock(),
			'image_id'     => (int) $variation->get_image_id(),
			'sku'          => (string) $variation->get_sku(),
		);
	}
}
