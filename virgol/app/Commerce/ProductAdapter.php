<?php
/**
 * Product data adapter.
 *
 * Turns a WooCommerce product object into the flat, normalised array the theme's
 * cards, layouts and widgets consume. Every value comes from WooCommerce's own
 * getters — no price is calculated here, no stock is guessed, and a product that
 * cannot be read yields an empty array rather than a placeholder.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Product adapter.
 */
final class ProductAdapter {

	/**
	 * Normalises a product (id or WC_Product) into an array.
	 *
	 * @param mixed $product Product id or object.
	 *
	 * @return array<string, mixed> Empty array when the product is unusable.
	 */
	public static function get( $product ): array {
		if ( ! WooStatus::active() ) {
			return array();
		}

		if ( is_numeric( $product ) ) {
			$product = wc_get_product( (int) $product );
		}

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return array();
		}

		$id         = (int) $product->get_id();
		$regular    = (float) $product->get_regular_price();
		$sale       = $product->is_on_sale() ? (float) $product->get_sale_price() : 0.0;
		$rating     = (float) $product->get_average_rating();
		$gallery    = method_exists( $product, 'get_gallery_image_ids' ) ? (array) $product->get_gallery_image_ids() : array();
		$stock_qty  = $product->get_stock_quantity();
		$attributes = array();

		foreach ( (array) $product->get_attributes() as $attribute ) {
			if ( ! is_object( $attribute ) || ! method_exists( $attribute, 'get_name' ) ) {
				continue;
			}

			$name = (string) $attribute->get_name();

			$attributes[] = array(
				'name'      => $name,
				'label'     => wc_attribute_label( $name, $product ),
				'options'   => method_exists( $attribute, 'get_options' ) ? (array) $attribute->get_options() : array(),
				'variation' => method_exists( $attribute, 'get_variation' ) ? (bool) $attribute->get_variation() : false,
				'visible'   => method_exists( $attribute, 'get_visible' ) ? (bool) $attribute->get_visible() : true,
			);
		}

		return array(
			'id'                => $id,
			'name'              => (string) $product->get_name(),
			'slug'              => (string) $product->get_slug(),
			'type'              => (string) $product->get_type(),
			'permalink'         => (string) $product->get_permalink(),
			'sku'               => (string) $product->get_sku(),
			'excerpt'           => wp_kses_post( (string) $product->get_short_description() ),
			'is_variable'       => $product->is_type( 'variable' ),
			'is_purchasable'    => (bool) $product->is_purchasable(),
			'is_in_stock'       => (bool) $product->is_in_stock(),
			'stock_status'      => (string) $product->get_stock_status(),
			'stock_quantity'    => is_numeric( $stock_qty ) ? (int) $stock_qty : null,
			'price_html'        => (string) $product->get_price_html(),
			'price'             => (float) $product->get_price(),
			'regular_price'     => $regular,
			'sale_price'        => $sale,
			'on_sale'           => (bool) $product->is_on_sale(),
			'discount_percent'  => self::discount( $regular, $sale ),
			'rating'            => $rating,
			'review_count'      => (int) $product->get_review_count(),
			'has_rating'        => $rating > 0,
			'image_id'          => (int) $product->get_image_id(),
			'gallery_ids'       => array_map( 'absint', $gallery ),
			'has_image'         => (int) $product->get_image_id() > 0 || $gallery,
			'categories'        => self::terms( $id, 'product_cat' ),
			'tags'              => self::terms( $id, 'product_tag' ),
			'attributes'        => $attributes,
			'variation_count'   => $product->is_type( 'variable' ) ? count( (array) $product->get_children() ) : 0,
			'add_to_cart_url'   => (string) $product->add_to_cart_url(),
			'add_to_cart_text'  => (string) $product->add_to_cart_text(),
			'is_supported'      => (bool) $product->is_type( array( 'simple', 'variable', 'grouped', 'external' ) ),
		);
	}

	/**
	 * Discount percentage from real prices (0 when there is no discount).
	 *
	 * @param float $regular Regular price.
	 * @param float $sale    Sale price.
	 */
	public static function discount( float $regular, float $sale ): int {
		if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
			return 0;
		}

		return (int) round( ( $regular - $sale ) / $regular * 100 );
	}

	/**
	 * Term names for a product taxonomy.
	 *
	 * @param int    $product_id Product id.
	 * @param string $taxonomy   Taxonomy.
	 *
	 * @return array<int, array{id:int, name:string, slug:string}>
	 */
	private static function terms( int $product_id, string $taxonomy ): array {
		$terms = get_the_terms( $product_id, $taxonomy );

		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}

		$out = array();

		foreach ( $terms as $term ) {
			$out[] = array(
				'id'   => (int) $term->term_id,
				'name' => (string) $term->name,
				'slug' => (string) $term->slug,
			);
		}

		return $out;
	}
}
