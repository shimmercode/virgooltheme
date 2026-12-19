<?php
/**
 * VIRGOL Child - AJAX shop filters (VGL-031).
 *
 * The filter ENGINE: `virgol/v1/shop/filter` REST route turns filter state
 * into a WP_Query (official args only: tax_query/meta_query/date) and
 * returns products rendered through the Visual Builder unified card
 * renderer (single markup contract). Public read route, rate limited.
 *
 * Dependency contract: consumes virgol-visual-builder `CardRenderer`
 * through `virgol_vb()` - never its internals.
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * AJAX filters.
 */
final class Filters {

        /**
         * Registers hooks.
         */
        public function register(): void {
                add_action( 'rest_api_init', array( $this, 'routes' ) );
        }

        /**
         * REST route registration.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/shop/filter',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => '__return_true', // Public catalog read; rate limited below.
                                'callback'            => array( $this, 'filter' ),
                                'args'                => array(
                                        'page'      => array( 'default' => 1, 'sanitize_callback' => static fn ( $v ) => max( 1, (int) $v ) ),
                                        'per_page'  => array( 'default' => 12, 'sanitize_callback' => static fn ( $v ) => min( 48, max( 1, (int) $v ) ) ),
                                        'orderby'   => array( 'default' => 'date', 'sanitize_callback' => static fn ( $v ) => in_array( $v, array( 'date', 'price', 'price-desc', 'popularity', 'rating', 'rand', 'menu_order' ), true ) ? (string) $v : 'date' ),
                                        'search'    => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                        'price_min' => array( 'default' => 0, 'sanitize_callback' => static fn ( $v ) => max( 0, (float) $v ) ),
                                        'price_max' => array( 'default' => 0, 'sanitize_callback' => static fn ( $v ) => max( 0, (float) $v ) ),
                                        'categories' => array( 'default' => array(), 'sanitize_callback' => array( $this, 'sanitize_slugs' ) ),
                                        'attributes' => array( 'default' => array(), 'sanitize_callback' => array( $this, 'sanitize_attributes' ) ),
                                        'in_stock'  => array( 'default' => false, 'sanitize_callback' => static fn ( $v ) => (bool) $v ),
                                        'on_sale'   => array( 'default' => false, 'sanitize_callback' => static fn ( $v ) => (bool) $v ),
                                        'layout'    => array( 'default' => 'grid', 'sanitize_callback' => static fn ( $v ) => 'list' === $v ? 'list' : 'grid' ),
                                        'columns'   => array( 'default' => '4', 'sanitize_callback' => static fn ( $v ) => in_array( (string) $v, array( '2', '3', '4', '5' ), true ) ? (string) $v : '4' ),
                                        'preset'    => array( 'default' => 'default', 'sanitize_callback' => static fn ( $v ) => in_array( (string) $v, array( 'default', 'minimal', 'bold', 'wide' ), true ) ? (string) $v : 'default' ),
                                ),
                        )
                );
        }

        /**
         * Sanitizes slug arrays.
         *
         * @param mixed $value Raw.
         * @return array<int, string>
         */
        public function sanitize_slugs( $value ): array {
                if ( is_string( $value ) ) {
                        $value = explode( ',', $value );
                }

                if ( ! is_array( $value ) ) {
                        return array();
                }

                $out = array();

                foreach ( $value as $slug ) {
                        $slug = sanitize_title( (string) $slug );

                        if ( '' !== $slug ) {
                                $out[] = $slug;
                        }
                }

                return array_slice( array_unique( $out ), 0, 20 );
        }

        /**
         * Sanitizes attribute filters (attribute -> slugs).
         *
         * @param mixed $value Raw.
         * @return array<string, array<int, string>>
         */
        public function sanitize_attributes( $value ): array {
                if ( ! is_array( $value ) ) {
                        return array();
                }

                $out = array();

                foreach ( $value as $taxonomy => $terms ) {
                        $taxonomy = sanitize_key( (string) $taxonomy );

                        // Real WooCommerce attribute taxonomies only (pa_* registered).
                        if ( '' === $taxonomy || 0 !== strpos( $taxonomy, 'pa_' ) || ! taxonomy_exists( $taxonomy ) ) {
                                continue;
                        }

                        $terms = $this->sanitize_slugs( $terms );

                        if ( ! empty( $terms ) ) {
                                $out[ $taxonomy ] = $terms;
                        }
                }

                return array_slice( $out, 0, 4, true );
        }

        /**
         * Filter handler: builds WP_Query, renders cards.
         *
         * @param \WP_REST_Request $request Request.
         */
        public function filter( \WP_REST_Request $request ) {
                // Rate limit (per IP/user fixed window via Core).
                if ( function_exists( 'virgol' ) ) {
                        try {
                                $check = virgol()->get( 'rate_limiter' );

                                if ( $check && method_exists( $check, 'check' ) ) {
                                        $result = $check->check( 'shop_filter', 60 );

                                        if ( is_wp_error( $result ) ) {
                                                return $result;
                                        }
                                }
                        } catch ( \Throwable $e ) { // Rate limiter unavailable - continue.
                        }
                }

                $paged   = (int) $request->get_param( 'page' );
                $perPage = (int) $request->get_param( 'per_page' );
                $orderby = (string) $request->get_param( 'orderby' );

                $query_args = array(
                        'post_type'           => 'product',
                        'post_status'         => 'publish',
                        'posts_per_page'      => $perPage,
                        'paged'               => $paged,
                        'ignore_sticky_posts' => true,
                        'no_found_rows'       => false,
                );

                // Official WooCommerce orderby mapping.
                switch ( $orderby ) {
                        case 'price':
                        case 'price-desc':
                                $query_args['meta_key'] = '_price';
                                $query_args['orderby']  = 'meta_value_num';
                                $query_args['order']    = 'price' === $orderby ? 'ASC' : 'DESC';
                                break;

                        case 'popularity':
                                $query_args['meta_key'] = 'total_sales';
                                $query_args['orderby']  = 'meta_value_num';
                                $query_args['order']    = 'DESC';
                                break;

                        case 'rating':
                                $query_args['meta_key'] = '_wc_average_rating';
                                $query_args['orderby']  = 'meta_value_num';
                                $query_args['order']    = 'DESC';
                                break;

                        case 'rand':
                                $query_args['orderby'] = 'rand';
                                break;

                        default:
                                $query_args['orderby'] = 'date';
                                $query_args['order']   = 'DESC';
                }

                // Tax query: categories + attributes.
                $tax_query = array();

                $categories = (array) $request->get_param( 'categories' );

                if ( ! empty( $categories ) ) {
                        $tax_query[] = array(
                                'taxonomy' => 'product_cat',
                                'field'    => 'slug',
                                'terms'    => $categories,
                        );
                }

                $attributes = (array) $request->get_param( 'attributes' );

                foreach ( $attributes as $taxonomy => $terms ) {
                        $tax_query[] = array(
                                'taxonomy' => $taxonomy,
                                'field'    => 'slug',
                                'terms'    => (array) $terms,
                        );
                }

                // Stock/sale filters.
                $meta_query = array();

                if ( ! empty( $request->get_param( 'in_stock' ) ) ) {
                        $meta_query[] = array(
                                'key'     => '_stock_status',
                                'value'   => 'instock',
                                'compare' => '=',
                        );
                }

                if ( ! empty( $request->get_param( 'on_sale' ) ) ) {
                        $sale_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? (array) wc_get_product_ids_on_sale() : array();

                        if ( empty( $sale_ids ) ) {
                                return rest_ensure_response( $this->payload( array(), 0, 0, $paged ) );
                        }

                        $query_args['post__in'] = $sale_ids;
                }

                // Price range (official wc layered nav logic uses _price meta).
                $price_min = (float) $request->get_param( 'price_min' );
                $price_max = (float) $request->get_param( 'price_max' );

                if ( $price_max > 0 || $price_min > 0 ) {
                        $min = $price_min > 0 ? (float) $price_min : 0;
                        $max = $price_max > 0 ? (float) $price_max : 999999999;

                        $meta_query[] = array(
                                'key'     => '_price',
                                'value'   => array( $min, $max ),
                                'compare' => 'BETWEEN',
                                'type'    => 'NUMERIC',
                        );
                }

                if ( ! empty( $tax_query ) ) {
                        $query_args['tax_query'] = $tax_query;
                }

                if ( ! empty( $meta_query ) ) {
                        $query_args['meta_query'] = $meta_query;
                }

                $search = (string) $request->get_param( 'search' );

                if ( '' !== $search ) {
                        $query_args['s'] = $search;
                }

                /**
                 * Filter the final filter query args (extension point for P11 faceted engine).
                 *
                 * @param array<string, mixed> $query_args Query args.
                 * @param \WP_REST_Request     $request    Request.
                 */
                $query_args = apply_filters( 'virgol/shop/filter_query_args', $query_args, $request );

                $query = new \WP_Query( $query_args );

                $items = array();

                foreach ( (array) $query->posts as $post ) {
                        if ( function_exists( 'wc_get_product' ) ) {
                                $product = wc_get_product( $post->ID );

                                if ( $product ) {
                                        $items[] = $product;
                                }
                        }
                }

                $found = (int) $query->found_posts;
                $pages = (int) $query->max_num_pages;

                return rest_ensure_response( $this->payload( $items, $found, $pages, $paged, $request ) );
        }

        /**
         * Builds the response payload (cards HTML + pagination data).
         *
         * @param array<int, object>    $items  Products.
         * @param int                   $found  Found posts.
         * @param int                   $pages  Max pages.
         * @param int                   $paged  Current page.
         * @param \WP_REST_Request|null $request Request.
         * @return array<string, mixed>
         */
        private function payload( array $items, int $found, int $pages, int $paged, ?\WP_REST_Request $request = null ): array {
                $html  = '';
                $grid  = 'virgol-grid virgol-grid--4';
                $args  = array();

                if ( null !== $request ) {
                        $columns = (string) $request->get_param( 'columns' );
                        $grid    = sprintf( 'virgol-grid virgol-grid--%s', in_array( $columns, array( '2', '3', '4', '5' ), true ) ? $columns : '4' );

                        $args = array(
                                'preset'       => (string) $request->get_param( 'preset' ),
                                'hover_effect' => 'lift',
                                'layout'       => (string) $request->get_param( 'layout' ),
                        );
                }

                if ( ! empty( $items ) && function_exists( 'virgol_vb' ) ) {
                        $builder = virgol_vb();
                        $cards   = $builder ? $builder->get( 'card' ) : null;

                        if ( $cards && method_exists( $cards, 'render_list' ) ) {
                                $html = $cards->render_list( $items, $args, $grid );
                        }
                }

                return array(
                        'html'      => $html,
                        'found'     => $found,
                        'pages'     => $pages,
                        'page'      => $paged,
                        'foundText' => sprintf( '%s محصول', virgol_fa_number( (string) $found ) ),
                );
        }
}
