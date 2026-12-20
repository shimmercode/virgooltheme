<?php
/**
 * VIRGOL Child - AJAX shop filters (VGL-031).
 *
 * The filter ENGINE: the `virgol/v1/shop/filter` REST route turns filter state
 * into a WooCommerce product query (`VIRGOL\Core\Commerce\QueryAdapter` →
 * `wc_get_products()`, with ranges and facets translated inside WooCommerce's own
 * query builder) and returns products rendered through the Visual Builder unified
 * card renderer (single markup contract). Public read route, rate limited.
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
                                        'brands'    => array( 'default' => array(), 'sanitize_callback' => array( $this, 'sanitize_slugs' ) ),
                                        'rating_min' => array( 'default' => 0, 'sanitize_callback' => static fn ( $v ) => min( 5, max( 0, (int) $v ) ) ),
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
         * Filter handler: runs a WooCommerce product query, renders cards.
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

                /*
                 * Route defaults only exist once the REST server has validated the
                 * request; a caller that builds a request object directly (or a bare
                 * `?op=` call) would otherwise reach WooCommerce with limit 0 and render
                 * a single card while reporting the full count. Clamp here as well.
                 */
                $paged    = max( 1, (int) $request->get_param( 'page' ) );
                $per_page = (int) $request->get_param( 'per_page' );
                $per_page = $per_page > 0 ? min( 48, $per_page ) : 12;
                $orderby  = (string) $request->get_param( 'orderby' );

                if ( '' === $orderby ) {
                        $orderby = 'date';
                }

                /*
                 * The listing itself runs through `VIRGOL\Core\Commerce\QueryAdapter`, i.e.
                 * through WooCommerce's own product query. A hand-built WP_Query silently
                 * ignores price/attribute intersections and drifts from the shop archive.
                 */
                // No explicit `order`: each orderby carries its own direction
                // (price ascending, rating descending, …) inside QueryAdapter.
                $args = array(
                        'limit'  => $per_page,
                        'page'   => $paged,
                        'search' => '',
                );

                $orderby_map = array(
                        'date'       => 'date',
                        'price'      => 'price',
                        'price-desc' => 'price-desc',
                        'popularity' => 'popularity',
                        'rating'     => 'rating',
                        'menu_order' => 'menu_order',
                        'rand'       => 'rand',
                );

                $args['orderby'] = $orderby_map[ $orderby ] ?? 'date';

                $categories = (array) $request->get_param( 'categories' );

                if ( $categories ) {
                        $args['category'] = array_values( array_filter( array_map( 'sanitize_title', $categories ) ) );
                }

                $brands = (array) $request->get_param( 'brands' );

                if ( $brands && taxonomy_exists( 'product_brand' ) ) {
                        $args['brand'] = array_values( array_filter( array_map( 'sanitize_title', $brands ) ) );
                }

                $rating_min = (int) $request->get_param( 'rating_min' );

                if ( $rating_min > 0 ) {
                        $args['rating_min'] = $rating_min;
                }

                $attributes = (array) $request->get_param( 'attributes' );

                if ( $attributes ) {
                        $args['attribute'] = $attributes;
                }

                if ( $request->get_param( 'in_stock' ) ) {
                        $args['in_stock'] = true;
                }

                $price_min = (float) $request->get_param( 'price_min' );
                $price_max = (float) $request->get_param( 'price_max' );

                if ( $price_min > 0 ) {
                        $args['min_price'] = $price_min;
                }

                if ( $price_max > 0 ) {
                        $args['max_price'] = $price_max;
                }

                if ( $request->get_param( 'on_sale' ) ) {
                        $args['on_sale'] = true;
                }

                $search = (string) $request->get_param( 'search' );

                if ( '' !== $search ) {
                        $args['search'] = $search;
                }

                /**
                 * Filter the shop filter query arguments before WooCommerce runs them.
                 *
                 * @param array<string, mixed> $args    QueryAdapter arguments.
                 * @param \WP_REST_Request     $request Request.
                 */
                $args = (array) apply_filters( 'virgol/shop/filter_query_args', $args, $request );

                $result = \VIRGOL\Core\Commerce\QueryAdapter::products( $args );

                $items = array();

                foreach ( (array) $result['products'] as $product ) {
                        if ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
                                $items[] = $product;
                        }
                }

                return rest_ensure_response( $this->payload( $items, (int) $result['total'], (int) $result['pages'], $paged, $request ) );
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

                $empty = 0 === $found;

                if ( $empty && '' === $html ) {
                        // A real recovery state, not a blank column: the shopper is told
                        // nothing matched and given the two ways out.
                        $clear = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );
                        $html  = '<div class="virgol-shop-empty" data-vgl-shop-empty>'
                                . '<p class="virgol-shop-empty__title">' . esc_html__( 'کالایی با این فیلترها پیدا نشد.', 'virgol-child' ) . '</p>'
                                . '<p class="virgol-shop-empty__hint">' . esc_html__( 'یکی از فیلترها را بردارید یا همه را پاک کنید.', 'virgol-child' ) . '</p>'
                                . '<p class="virgol-shop-empty__actions">'
                                . '<button type="button" class="virgol-btn virgol-btn--outline" data-virgol-filter-reset>' . esc_html__( 'حذف همه فیلترها', 'virgol-child' ) . '</button>'
                                . ' <a class="virgol-btn virgol-btn--primary" href="' . esc_url( $clear ) . '">' . esc_html__( 'همه کالاها', 'virgol-child' ) . '</a>'
                                . '</p></div>';
                }

                return array(
                        'html'      => $html,
                        'found'     => $found,
                        'pages'     => $pages,
                        'page'      => $paged,
                        'empty'     => $empty,
                        'foundText' => sprintf( '%s محصول', virgol_fa_number( (string) $found ) ),
                );
        }
}
