<?php
/**
 * VIRGOL Modules - Search engine (VGL-061).
 *
 * Extends the child suggest/filter pipeline through official filter
 * contracts:
 *  - synonyms: `virgol/search/normalize_term` expands a term into its
 *    synonyms (matched case-insensitively from the synonyms option);
 *  - typo tolerance: Levenshtein distance <= 2 on short terms matches
 *    known synonyms/dictionary words;
 *  - SKU/brand/category: suggest items enriched by meta/tax lookups.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Search engine module.
 */
final class SearchEngine implements ModuleInterface {

	/**
	 * Synonyms option.
	 */
	public const OPTION_SYNONYMS = 'virgol_search_synonyms';

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'search-engine';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'موتور جستجو', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'مترادف‌ها، تحمل غلط تایپی و جستجو بر اساس SKU/برند/دسته.', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function package(): string {
		return 'modules';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return VIRGOL_MODULES_VERSION;
	}

	/**
	 * {@inheritDoc}
	 */
	public function dependencies(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_active(): bool {
		if ( ! function_exists( 'virgol' ) ) {
			return true;
		}

		try {
			return virgol()->modules()->is_active( $this->id() );
		} catch ( \Throwable $e ) {
			return true;
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'virgol/search/normalize_term', array( $this, 'normalize_term' ) );
		add_filter( 'virgol/search/suggest_items', array( $this, 'enrich_items' ), 10, 2 );
		add_filter( 'virgol/shop/filter_query_args', array( $this, 'expand_search_query' ), 10, 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_activate(): void {
		// Synonyms ship empty; admins add through settings/REST.
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_deactivate(): void {
		// Option data kept.
	}

	/**
	 * Registers routes for synonym management (admin).
	 */
	public function routes(): void {
		register_rest_route(
			'virgol/v1',
			'/search/synonyms',
			array(
				'methods'             => 'GET',
				'permission_callback' => 'is_user_logged_in',
				'callback'            => static fn () => rest_ensure_response( array( 'synonyms' => self::synonyms() ) ),
			)
		);
	}

	/**
	 * Synonyms map (word => synonyms list).
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function synonyms(): array {
		$stored = (array) get_option( self::OPTION_SYNONYMS, array() );

		/**
		 * Filter the synonyms map.
		 *
		 * @param array<string, array<int, string>> $stored Synonyms.
		 */
		return (array) apply_filters( 'virgol/search/synonyms', $stored );
	}

	/**
	 * Finds a synonym group for a term (case/diacritics-insensitive).
	 *
	 * @param string $term Term.
	 * @return array<int, string>|null
	 */
	public static function match_synonym_group( string $term ): ?array {
		$term = self::normalize_word( $term );
		$synonyms = self::synonyms();

		foreach ( $synonyms as $word => $group ) {
			if ( self::normalize_word( (string) $word ) === $term || in_array( $term, array_map( array( self::class, 'normalize_word' ), (array) $group ), true ) ) {
				return array_merge( array( (string) $word ), (array) $group );
			}
		}

		// Typo tolerance: levenshtein <= 2 for words >= 4 chars.
		if ( mb_strlen( $term ) >= 4 ) {
			foreach ( $synonyms as $word => $group ) {
				if ( mb_strlen( (string) $word ) >= 4 && levenshtein( self::normalize_word( (string) $word ), $term ) <= 2 ) {
					return array_merge( array( (string) $word ), (array) $group );
				}
			}
		}

		return null;
	}

	/**
	 * Normalizes a word (lowercase, Persian chars kept).
	 *
	 * @param string $word Word.
	 * @return string
	 */
	public static function normalize_word( string $word ): string {
		return trim( mb_strtolower( $word ), " \t\0\x0B،" );
	}

	/**
	 * Expands a term into the synonym group (filter callback, VGL-060 hook).
	 *
	 * @param string $term Term.
	 * @return string Returns the FIRST synonym (the primary term) for the
	 *                WP query; the full group is available through
	 *                `match_synonym_group()` for engine consumers.
	 */
	public function normalize_term( string $term ): string {
		$group = self::match_synonym_group( $term );

		return null !== $group ? (string) $group[0] : $term;
	}

	/**
	 * Enriches suggestions with SKU matches + related terms (VGL-061).
	 *
	 * @param array<int, array<string, mixed>> $items Items.
	 * @param string                           $term  Term.
	 * @return array<int, array<string, mixed>>
	 */
	public function enrich_items( array $items, string $term ): array {
		$seen = array();

		foreach ( $items as $item ) {
			$seen[ (int) $item['id'] ] = true;
		}

		// SKU lookup (official WC API).
		if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
			$sku_id = (int) wc_get_product_id_by_sku( $term );

			if ( $sku_id > 0 && ! isset( $seen[ $sku_id ] ) ) {
				$product = wc_get_product( $sku_id );

				if ( $product && method_exists( $product, 'get_id' ) ) {
					array_unshift(
						$items,
						array(
							'id'        => (int) $product->get_id(),
							'title'     => (string) $product->get_name(),
							'url'       => (string) $product->get_permalink(),
							'thumbnail' => (string) ( method_exists( $product, 'get_image_id' ) && $product->get_image_id() ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_thumbnail' ) : '' ),
							'price'     => (string) $product->get_price_html(),
						)
					);

					$seen[ $sku_id ] = true;
				}
			}
		}

		// Brand/category term matches (official term APIs).
		$taxonomies = array( 'product_cat', 'virgol_brand' );

		foreach ( $taxonomies as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'name__like' => $term,
					'hide_empty' => true,
					'number'     => 1,
				)
			);

			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$term_obj = $terms[0];
				$items[]  = array(
					'id'        => 0,
					'title'     => sprintf( '%s: %s', 'product_cat' === $taxonomy ? __( 'دسته', 'virgol-modules' ) : __( 'برند', 'virgol-modules' ), (string) $term_obj->name ),
					'url'       => (string) get_term_link( $term_obj ),
					'thumbnail' => '',
					'price'     => '',
				);

				break;
			}
		}

		return $items;
	}

	/**
	 * Expands the shop filter search into synonyms OR-query (VGL-061).
	 *
	 * @param array<string, mixed> $query_args Query args.
	 * @param \WP_REST_Request     $request    Request.
	 * @return array<string, mixed>
	 */
	public function expand_search_query( array $query_args, \WP_REST_Request $request ): array {
		$term = (string) $request->get_param( 'search' );

		if ( '' === $term ) {
			return $query_args;
		}

		$group = self::match_synonym_group( $term );

		if ( null === $group ) {
			return $query_args;
		}

		// The primary WP `s` covers the main term; synonyms run as a
		// secondary OR pass through post__in union (official args only).
		$syn_query = new \WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				's'              => implode( ' ', array_slice( $group, 1 ) ),
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$extra_ids = (array) $syn_query->posts;

		if ( ! empty( $extra_ids ) ) {
			$query_args['virgol_extra_post__in'] = array_map( 'absint', $extra_ids );

			// OR-join the synonym ids via the official posts_where hook.
			add_filter( 'posts_where', array( $this, 'filter_where' ), 10, 2 );
		}

		return $query_args;
	}

	/**
	 * OR-joins the synonym-matched ids into the main query WHERE clause
	 * (official posts_where hook; ids come from an official WP_Query).
	 *
	 * @param string    $where Where clause.
	 * @param \WP_Query $query Query.
	 * @return string
	 */
	public function filter_where( string $where, \WP_Query $query ): string {
		$extra = (array) ( $query->get( 'virgol_extra_post__in' ) ?? array() );

		if ( empty( $extra ) ) {
			return $where;
		}

		global $wpdb;

		$ids = implode( ',', array_map( 'absint', $extra ) );

		return $where . " OR {$wpdb->posts}.ID IN ({$ids})";
	}
}
