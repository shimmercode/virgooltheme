<?php
/**
 * VIRGOL Child - Live search REST + recent/related endpoints (VGL-060/063).
 *
 * `virgol/v1/search/suggest` (VGL-060): term -> product suggestions through
 * the official WP search + WC product APIs; markup-free payload (title/url/
 * thumbnail/price) consumed by the child live-search JS (P02 runtime).
 *
 * `virgol/v1/products/recent` (VGL-063): localStorage ids -> card HTML via
 * the Visual Builder unified renderer (single markup contract).
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Search suggest endpoints.
 */
final class SearchSuggest {

        /**
         * Registers REST routes.
         */
        public function register(): void {
                add_action( 'rest_api_init', array( $this, 'routes' ) );
        }

        /**
         * Routes.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/search/suggest',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => '__return_true',
                                'callback'            => array( $this, 'suggest' ),
                                'args'                => array(
                                        'term'  => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
                                        'limit' => array( 'default' => 6, 'sanitize_callback' => static fn ( $v ) => min( 12, max( 1, (int) $v ) ) ),
                                ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/products/recent',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => '__return_true',
                                'callback'            => array( $this, 'recent' ),
                                'args'                => array(
                                        'ids'   => array( 'required' => true, 'sanitize_callback' => array( $this, 'sanitize_ids' ) ),
                                        'limit' => array( 'default' => 8, 'sanitize_callback' => static fn ( $v ) => min( 12, max( 1, (int) $v ) ) ),
                                ),
                        )
                );
        }

        /**
         * Sanitizes id lists.
         *
         * @param mixed $value Raw.
         * @return array<int, int>
         */
        public function sanitize_ids( $value ): array {
                if ( is_string( $value ) ) {
                        $value = explode( ',', $value );
                }

                if ( ! is_array( $value ) ) {
                        return array();
                }

                $out = array();

                foreach ( $value as $id ) {
                        $id = absint( $id );

                        if ( $id > 0 ) {
                                $out[] = $id;
                        }
                }

                return array_slice( array_unique( $out ), 0, 12 );
        }

        /**
         * Clamps a limit argument to the endpoint contract (1..12) with a
         * fallback default. The endpoint never trusts route defaults alone.
         *
         * @param mixed $raw     Raw limit value.
         * @param int   $default Fallback when missing/invalid.
         * @return int Valid limit.
         */
        private function clamp_limit( $raw, int $default ): int {
                $limit = (int) $raw;

                if ( $limit < 1 ) {
                        $limit = $default;
                }

                return min( 12, $limit );
        }

        /**
         * Suggest endpoint (VGL-060).
         *
         * @param \WP_REST_Request $request Request.
         */
        public function suggest( \WP_REST_Request $request ) {
                $term = (string) $request->get_param( 'term' );
                $limit = $this->clamp_limit( $request->get_param( 'limit' ), 6 );

                /**
                 * Filter the raw term before query (search engine hook point, VGL-061).
                 *
                 * @param string $term Term.
                 */
                $term = (string) apply_filters( 'virgol/search/normalize_term', $term );

                if ( mb_strlen( $term ) < 2 ) {
                        return rest_ensure_response( array( 'items' => array() ) );
                }

                $query = new \WP_Query(
                        array(
                                'post_type'           => 'product',
                                'post_status'         => 'publish',
                                'posts_per_page'      => $limit,
                                's'                   => $term,
                                'ignore_sticky_posts' => true,
                                'no_found_rows'       => true,
                        )
                );

                $items = array();

                foreach ( (array) $query->posts as $post ) {
                        $product = function_exists( 'wc_get_product' ) ? wc_get_product( $post->ID ) : null;

                        if ( ! $product || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
                                continue;
                        }

                        $thumb = method_exists( $product, 'get_image_id' ) && (int) $product->get_image_id() > 0
                                ? (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_thumbnail' )
                                : '';

                        $items[] = array(
                                'id'        => (int) $product->get_id(),
                                'title'     => (string) $product->get_name(),
                                'url'       => (string) $product->get_permalink(),
                                'thumbnail' => $thumb,
                                'price'     => (string) $product->get_price_html(),
                        );
                }

                /**
                 * Filter the suggestion items (engine extensions: synonyms, fuzzy, SKU).
                 *
                 * @param array<int, array<string, mixed>> $items Items.
                 * @param string $term Term.
                 */
                $items = (array) apply_filters( 'virgol/search/suggest_items', $items, $term );

                return rest_ensure_response( array( 'items' => array_slice( $items, 0, $limit ) ) );
        }

        /**
         * Recently-viewed products endpoint (VGL-063) - card HTML through the
         * unified renderer.
         *
         * @param \WP_REST_Request $request Request.
         */
        public function recent( \WP_REST_Request $request ) {
                $ids = (array) $request->get_param( 'ids' );
                $limit = $this->clamp_limit( $request->get_param( 'limit' ), 8 );

                if ( empty( $ids ) ) {
                        return rest_ensure_response( array( 'html' => '', 'found' => 0 ) );
                }

                $items = array();

                foreach ( $ids as $id ) {
                        $product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $id ) : null;

                        if ( $product && is_object( $product ) && method_exists( $product, 'get_id' ) && 'publish' === (string) $product->get_status() ) {
                                $items[] = $product;
                        }

                        if ( count( $items ) >= $limit ) {
                                break;
                        }
                }

                if ( empty( $items ) ) {
                        return rest_ensure_response( array( 'html' => '', 'found' => 0 ) );
                }

                $html = '';

                if ( function_exists( 'virgol_vb' ) ) {
                        $builder = virgol_vb();
                        $cards   = $builder ? $builder->get( 'card' ) : null;

                        if ( $cards && method_exists( $cards, 'render_list' ) ) {
                                $html = $cards->render_list( $items, array( 'preset' => 'minimal' ), 'virgol-grid virgol-grid--4' );
                        }
                }

                return rest_ensure_response( array( 'html' => $html, 'found' => count( $items ) ) );
        }
}
