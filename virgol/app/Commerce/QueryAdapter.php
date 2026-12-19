<?php
/**
 * Product query adapter.
 *
 * All product listing in the theme (shop archive, category archives, related,
 * upsells, cross-sells, widget grids, AJAX filters) goes through this class, which
 * delegates to WooCommerce's own query APIs (`wc_get_products()` and
 * `WC_Product_Query`) rather than hand-rolled SQL or a competing product table.
 *
 * Filters map onto WooCommerce's supported query vars; unsupported combinations are
 * ignored rather than approximated with meta queries that would return wrong sets.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Product queries.
 */
final class QueryAdapter {

	/**
	 * Supported orderby values mapped to WooCommerce query args.
	 *
	 * @var array<string, array<string, string>>
	 */
	public const ORDERBY = array(
		'date'       => array( 'orderby' => 'date', 'order' => 'DESC' ),
		'price'      => array( 'orderby' => 'meta_value_num', 'order' => 'ASC', 'meta_key' => '_price' ),
		'price-desc' => array( 'orderby' => 'meta_value_num', 'order' => 'DESC', 'meta_key' => '_price' ),
		'rating'     => array( 'orderby' => 'meta_value_num', 'order' => 'DESC', 'meta_key' => '_wc_average_rating' ),
		'popularity' => array( 'orderby' => 'meta_value_num', 'order' => 'DESC', 'meta_key' => 'total_sales' ),
		'title'      => array( 'orderby' => 'title', 'order' => 'ASC' ),
		'menu_order' => array( 'orderby' => 'menu_order', 'order' => 'ASC' ),
		'rand'       => array( 'orderby' => 'rand', 'order' => 'DESC' ),
	);

	/**
	 * Registers the documented WooCommerce query extension point.
	 *
	 * `wc_get_products()` accepts arbitrary query vars but its data store only turns
	 * *known* ones into SQL. Ranges and taxonomy facets are therefore expressed as
	 * theme-specific vars (`vgl_*`) and translated here, inside WooCommerce's own
	 * query builder — the store stays the engine, we only extend its argument map.
	 */
	public static function register(): void {
		if ( has_filter( 'woocommerce_product_data_store_cpt_get_products_query', array( self::class, 'extend_query' ) ) ) {
			return;
		}

		add_filter( 'woocommerce_product_data_store_cpt_get_products_query', array( self::class, 'extend_query' ), 10, 2 );
	}

	/**
	 * Translates the theme's range/facet vars into WooCommerce's query shape.
	 *
	 * @param array<string, mixed> $wp_query_args WP_Query arguments WooCommerce built.
	 * @param array<string, mixed> $query_vars    Original query vars.
	 *
	 * @return array<string, mixed>
	 */
	public static function extend_query( array $wp_query_args, array $query_vars ): array {
		$meta_query = (array) ( $wp_query_args['meta_query'] ?? array() );

		$min = isset( $query_vars['vgl_min_price'] ) && '' !== $query_vars['vgl_min_price'] ? (float) $query_vars['vgl_min_price'] : null;
		$max = isset( $query_vars['vgl_max_price'] ) && '' !== $query_vars['vgl_max_price'] ? (float) $query_vars['vgl_max_price'] : null;

		if ( null !== $min || null !== $max ) {
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => array( null === $min ? 0 : $min, null === $max ? PHP_INT_MAX : $max ),
				'compare' => 'BETWEEN',
				'type'    => 'DECIMAL(20,6)',
			);
		}

		if ( isset( $query_vars['vgl_rating_min'] ) && '' !== $query_vars['vgl_rating_min'] ) {
			$meta_query[] = array(
				'key'     => '_wc_average_rating',
				'value'   => (float) $query_vars['vgl_rating_min'],
				'compare' => '>=',
				'type'    => 'DECIMAL(10,2)',
			);
		}

		foreach ( (array) ( $query_vars['vgl_meta'] ?? array() ) as $clause ) {
			if ( is_array( $clause ) && ! empty( $clause['key'] ) ) {
				$meta_query[] = $clause;
			}
		}

		if ( ! empty( $query_vars['vgl_tax_query'] ) && is_array( $query_vars['vgl_tax_query'] ) ) {
			$existing = (array) ( $wp_query_args['tax_query'] ?? array() );

			$wp_query_args['tax_query'] = array_merge( $existing, (array) $query_vars['vgl_tax_query'] );
		}

		$wp_query_args['meta_query'] = $meta_query;

		return $wp_query_args;
	}

	/**
	 * Runs a product query.
	 *
	 * Supported keys: search, category (slug|list), tag, attribute (slug => slug|list),
	 * brand (slug|list), min_price, max_price, on_sale, in_stock, rating_min, featured,
	 * ids, exclude, limit, page, orderby, order, return ('objects'|'ids').
	 *
	 * @param array<string, mixed> $args Query arguments.
	 *
	 * @return array{products: array<int, \WC_Product>, total: int, pages: int, page: int}
	 */
	public static function products( array $args = array() ): array {
		$empty = array( 'products' => array(), 'total' => 0, 'pages' => 0, 'page' => 1 );

		if ( ! WooStatus::active() ) {
			return $empty;
		}

		$limit = isset( $args['limit'] ) ? max( 1, min( 100, (int) $args['limit'] ) ) : 12;
		$page  = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;

		$query = array(
			'status'  => 'publish',
			'limit'   => $limit,
			'page'    => $page,
			'paginate' => true,
		);

		if ( ! empty( $args['search'] ) ) {
			$query['s'] = sanitize_text_field( (string) $args['search'] );
		}

		if ( ! empty( $args['category'] ) ) {
			$query['category'] = array_map( 'sanitize_title', (array) $args['category'] );
		}

		if ( ! empty( $args['tag'] ) ) {
			$query['tag'] = array_map( 'sanitize_title', (array) $args['tag'] );
		}

		if ( ! empty( $args['ids'] ) ) {
			$query['include'] = array_map( 'absint', (array) $args['ids'] );
		}

		if ( ! empty( $args['exclude'] ) ) {
			$query['exclude'] = array_map( 'absint', (array) $args['exclude'] );
		}

		if ( ! empty( $args['featured'] ) ) {
			$query['featured'] = true;
		}

		if ( ! empty( $args['on_sale'] ) ) {
			$query['include'] = array_merge(
				(array) ( $query['include'] ?? array() ),
				array_map( 'absint', (array) wc_get_product_ids_on_sale() )
			);

			if ( empty( $query['include'] ) ) {
				return $empty; // WooCommerce reports no on-sale products.
			}
		}

		if ( ! empty( $args['in_stock'] ) ) {
			$query['stock_status'] = 'instock';
		}

		if ( isset( $args['min_price'] ) && '' !== $args['min_price'] ) {
			$query['vgl_min_price'] = (float) $args['min_price'];
		}

		if ( isset( $args['max_price'] ) && '' !== $args['max_price'] ) {
			$query['vgl_max_price'] = (float) $args['max_price'];
		}

		if ( ! empty( $args['rating_min'] ) ) {
			$query['vgl_rating_min'] = (float) $args['rating_min'];
		}

		if ( ! empty( $args['meta'] ) && is_array( $args['meta'] ) ) {
			$query['vgl_meta'] = $args['meta'];
		}

		$tax_query = array();

		if ( ! empty( $args['attribute'] ) ) {
			foreach ( (array) $args['attribute'] as $attribute => $values ) {
				$taxonomy = 0 === strpos( (string) $attribute, 'pa_' ) ? (string) $attribute : 'pa_' . sanitize_title( (string) $attribute );
				$values   = array_map( 'sanitize_title', (array) $values );

				if ( ! taxonomy_exists( $taxonomy ) || ! $values ) {
					continue;
				}

				$tax_query[] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'slug',
					'terms'    => $values,
					'operator' => 'IN',
				);
			}
		}

		if ( ! empty( $args['brand'] ) && taxonomy_exists( 'product_brand' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_brand',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', (array) $args['brand'] ),
			);
		}

		if ( $tax_query ) {
			$query['vgl_tax_query'] = $tax_query;
		}

		$orderby = (string) ( $args['orderby'] ?? 'date' );

		if ( isset( self::ORDERBY[ $orderby ] ) ) {
			$query = array_merge( $query, self::ORDERBY[ $orderby ] );
		}

		if ( ! empty( $args['order'] ) && in_array( strtoupper( (string) $args['order'] ), array( 'ASC', 'DESC' ), true ) ) {
			$query['order'] = strtoupper( (string) $args['order'] );
		}

		if ( 'ids' === ( $args['return'] ?? 'objects' ) ) {
			$query['return'] = 'ids';
			$query['paginate'] = false;
			$ids = wc_get_products( $query );

			return array(
				'products' => (array) $ids,
				'total'    => count( (array) $ids ),
				'pages'    => 1,
				'page'     => $page,
			);
		}

		$result = wc_get_products( $query );

		if ( ! is_object( $result ) || ! isset( $result->products ) ) {
			return $empty;
		}

		return array(
			'products' => (array) $result->products,
			'total'    => (int) $result->total,
			'pages'    => (int) $result->max_num_pages,
			'page'     => $page,
		);
	}

	/**
	 * Related products for a product (WooCommerce's own relation logic).
	 *
	 * @param int $product_id Product id.
	 * @param int $limit      Limit.
	 *
	 * @return array<int, \WC_Product>
	 */
	public static function related( int $product_id, int $limit = 4 ): array {
		if ( ! WooStatus::active() || ! function_exists( 'wc_get_related_products' ) ) {
			return array();
		}

		$ids = wc_get_related_products( $product_id, max( 1, min( 20, $limit ) ) );

		return array_values( array_filter( array_map( 'wc_get_product', (array) $ids ) ) );
	}

	/**
	 * Upsells or cross-sells for a product.
	 *
	 * @param int    $product_id Product id.
	 * @param string $kind       'upsells' or 'cross_sells'.
	 *
	 * @return array<int, \WC_Product>
	 */
	public static function linked( int $product_id, string $kind = 'upsells' ): array {
		if ( ! WooStatus::active() ) {
			return array();
		}

		$product = wc_get_product( $product_id );

		if ( ! $product || ! method_exists( $product, 'get_' . $kind ) ) {
			return array();
		}

		$ids = (array) $product->{'get_' . $kind}( 'view' );

		return array_values( array_filter( array_map( 'wc_get_product', $ids ) ) );
	}

	/**
	 * The on-sale catalogue size (used by filter chips and counts).
	 */
	public static function on_sale_count(): int {
		if ( ! WooStatus::active() ) {
			return 0;
		}

		return count( (array) wc_get_product_ids_on_sale() );
	}
}
