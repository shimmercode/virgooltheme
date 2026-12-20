<?php
/**
 * VIRGOL Modules - Favorites + compare upgrade (VGL-071).
 *
 * Custom table `virgol_favorites` (UNIQUE user_id+product_id+list, dbDelta
 * safe) holds the durable per-user rows for the `favorite` and `compare`
 * lists. The toggle path keeps a denormalized per-user index in user meta
 * (`virgol_favorites_lists` - same cache pattern the Wallet uses for the
 * balance) so toggling and badge counts are single-read; the table is the
 * queryable durable record. Every write applies to BOTH stores.
 *
 * Compare is server-capped at 4 products. Guest heart clicks are captured
 * client-side (localStorage) by `assets/js/favorites.js` and redirected to
 * my-account; the REST toggle itself always requires a logged-in user.
 *
 * Rendering uses the Visual Builder unified card renderer when available
 * (`virgol_vb()`), with a plain link-list fallback otherwise.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Core\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Favorites + compare module.
 */
final class Favorites implements ModuleInterface {

        /**
         * Favorites table (bare name).
         */
        public const TABLE = 'favorites';

        /**
         * Per-user lists index (user meta; denormalized cache of the table).
         */
        public const META_LISTS = 'virgol_favorites_lists';

        /**
         * Server-enforced compare cap.
         */
        public const COMPARE_CAP = 4;

        /**
         * Allowed list names.
         *
         * @var array<int, string>
         */
        public const LISTS = array( 'favorite', 'compare' );

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'favorites';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'علاقه‌مندی و مقایسه', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'لیست علاقه‌مندی و مقایسه (سقف ۴ کالا) با دکمه قلب روی کارت‌ها، صفحه حساب مشتری و شورت‌کدها.', 'virgol-modules' );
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
                add_action( 'init', array( $this, 'shortcodes' ) );
                add_filter( 'woocommerce_account_menu_items', array( $this, 'account_item' ) );
                add_action( 'woocommerce_account_favorites_endpoint', array( $this, 'render_account_page' ) );
                add_action( 'woocommerce_after_shop_loop_item', array( $this, 'heart_button' ), 25 );
                add_action( 'woocommerce_single_product_summary', array( $this, 'heart_button' ), 35 );
                add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
                add_action( 'init', array( $this, 'register_endpoint' ) );
        }

        /**
         * {@inheritDoc} Creates the favorites table (dbDelta-safe unique key).
         */
        public function on_activate(): void {
                Schema::create(
                        array(
                                self::TABLE => array(
                                        'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
                                        'user_id BIGINT UNSIGNED NOT NULL',
                                        'product_id BIGINT UNSIGNED NOT NULL',
                                        'list ENUM(\'favorite\',\'compare\') NOT NULL DEFAULT \'favorite\'',
                                        'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                                        'PRIMARY KEY  (id)',
                                        'UNIQUE KEY k_virgol_favorites_u (user_id, product_id, list)',
                                ),
                        )
                );
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // Favorites are user data - never dropped.
        }

        /**
         * Rewrite endpoint for `my-account/favorites`.
         */
        public function register_endpoint(): void {
                if ( function_exists( 'add_rewrite_endpoint' ) ) {
                        add_rewrite_endpoint( 'favorites', EP_PAGES );
                }
        }

        /**
         * Shortcodes (init hook - wired by the kernel).
         */
        public function shortcodes(): void {
                add_shortcode( 'virgol_favorites', array( $this, 'render_favorites_shortcode' ) );
                add_shortcode( 'virgol_compare', array( $this, 'render_compare_shortcode' ) );
        }

        /**
         * Frontend asset.
         */
        public function assets(): void {
                $js = VIRGOL_MODULES_DIR . 'assets/js/favorites.js';

                if ( ! file_exists( $js ) ) {
                        return;
                }

                wp_register_script( 'virgol-favorites', VIRGOL_MODULES_URL . 'assets/js/favorites.js', array(), (string) filemtime( $js ), true );

                // Fix (Release 1.2.1): localize the runtime config - without the
                // REST nonce the toggle POST is rejected 403 (rest_cookie_invalid_nonce).
                wp_localize_script(
                        'virgol-favorites',
                        'VirgolFavorites',
                        array(
                                'restRoot' => esc_url_raw( rest_url( 'virgol/v1' ) ),
                                'nonce'    => wp_create_nonce( 'wp_rest' ),
                                'loggedIn'   => is_user_logged_in() ? '1' : '0',
                                'compareCap' => self::COMPARE_CAP,
                                'i18n'       => array(
                                        'added'       => __( 'به علاقه‌مندی‌ها اضافه شد', 'virgol-modules' ),
                                        'removed'     => __( 'از علاقه‌مندی‌ها حذف شد', 'virgol-modules' ),
                                        'login'       => __( 'برای ذخیره میان دستگاه‌ها وارد حساب کاربری شوید', 'virgol-modules' ),
                                        'compareFull' => sprintf(
                                                /* translators: %d: compare cap. */
                                                __( 'حداکثر %s کالا را می‌توانید مقایسه کنید.', 'virgol-modules' ),
                                                number_format_i18n( self::COMPARE_CAP )
                                        ),
                                        'failed'      => __( 'ذخیره نشد؛ دوباره تلاش کنید.', 'virgol-modules' ),
                                ),
                        )
                );

                /*
                 * Hearts and compare buttons appear wherever a card renders — the front
                 * page, any page built with VIRGOL or Elementor, and the wishlist/compare
                 * pages themselves. Loading the runtime only on shop screens left those
                 * buttons dead.
                 */
                $needs_runtime = is_user_logged_in()
                        || ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) )
                        || is_front_page()
                        || is_page();

                /**
                 * Filter whether the favorites runtime loads on this request.
                 *
                 * @param bool $needs_runtime Default: WooCommerce screens, pages and the front page.
                 */
                if ( (bool) apply_filters( 'virgol/modules/favorites_enqueue', $needs_runtime ) ) {
                        wp_enqueue_script( 'virgol-favorites' );
                }
        }

        // ------------------------------------------------------------------
        // Store layer (durable table + denormalized index).
        // ------------------------------------------------------------------

        /**
         * Per-user list index. Falls back to a rebuild from the durable
         * table when the meta is empty (self-healing).
         *
         * @param int $user_id User.
         * @return array<string, array<int, int>>
         */
        public static function lists( int $user_id ): array {
                if ( $user_id < 1 ) {
                        return array(
                                'favorite' => array(),
                                'compare'  => array(),
                        );
                }

                $raw = get_user_meta( $user_id, self::META_LISTS, true );

                if ( is_array( $raw ) && isset( $raw['favorite'], $raw['compare'] ) ) {
                        return array(
                                'favorite' => array_values( array_map( 'intval', (array) $raw['favorite'] ) ),
                                'compare'  => array_values( array_map( 'intval', (array) $raw['compare'] ) ),
                        );
                }

                // Rebuild from the durable table once, then cache.
                $rebuild = array(
                        'favorite' => array(),
                        'compare'  => array(),
                );

                foreach ( self::rows( $user_id, 500 ) as $row ) {
                        $list = (string) ( $row->list ?? '' );

                        if ( isset( $rebuild[ $list ] ) ) {
                                $rebuild[ $list ][] = (int) ( $row->product_id ?? 0 );
                        }
                }

                update_user_meta( $user_id, self::META_LISTS, $rebuild );

                return $rebuild;
        }

        /**
         * Durable rows of one user (newest first; list filter applied in
         * PHP so the query stays portable across storage engines).
         *
         * @param int    $user_id User.
         * @param int    $limit   Limit.
         * @param string $list    Optional list filter (favorite|compare).
         * @return array<int, object>
         */
        public static function rows( int $user_id, int $limit = 100, string $list = '' ): array {
                global $wpdb;

                if ( $user_id < 1 ) {
                        return array();
                }

                $table = Schema::table( self::TABLE );

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name via Schema, values bound.
                $found = (array) $wpdb->get_results(
                        $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, max( 1, $limit ) )
                );

                if ( '' === $list ) {
                        return $found;
                }

                $out = array();

                foreach ( $found as $row ) {
                        if ( is_object( $row ) && $list === (string) ( $row->list ?? '' ) ) {
                                $out[] = $row;
                        }
                }

                return $out;
        }

        /**
         * Durable product ids of one list.
         *
         * @param int    $user_id User.
         * @param string $list    favorite|compare.
         * @return array<int, int>
         */
        public static function list_ids( int $user_id, string $list ): array {
                $ids = self::lists( $user_id );

                return $ids[ $list ] ?? array();
        }

        /**
         * Toggles a product in a list. Writes BOTH the durable table and the
         * index. Compare enforces the 4-product cap server-side.
         *
         * @param int    $user_id    User.
         * @param int    $product_id Product.
         * @param string $list       favorite|compare.
         * @return array{active: bool, count: int}|\WP_Error
         */
        public static function toggle( int $user_id, int $product_id, string $list = 'favorite' ) {
                global $wpdb;

                $user_id    = absint( $user_id );
                $product_id = absint( $product_id );
                $list       = sanitize_key( $list );

                if ( $user_id < 1 ) {
                        return new \WP_Error( 'virgol_favorites_login', __( 'برای ذخیره علاقه‌مندی‌ها باید وارد حساب شوید.', 'virgol-modules' ), array( 'status' => 401 ) );
                }

                if ( ! in_array( $list, self::LISTS, true ) ) {
                        return new \WP_Error( 'virgol_favorites_bad_list', __( 'لیست نامعتبر است.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                if ( $product_id < 1 || ( function_exists( 'wc_get_product' ) && ! wc_get_product( $product_id ) ) ) {
                        return new \WP_Error( 'virgol_favorites_bad_product', __( 'کالا یافت نشد.', 'virgol-modules' ), array( 'status' => 404 ) );
                }

                $ids = self::lists( $user_id );

                // Toggle OFF: durable row + index entry.
                if ( in_array( $product_id, $ids[ $list ], true ) ) {
                        $table = Schema::table( self::TABLE );

                        $wpdb->delete(
                                $table,
                                array(
                                        'user_id'    => $user_id,
                                        'product_id' => $product_id,
                                        'list'       => $list,
                                ),
                                array( '%d', '%d', '%s' )
                        );

                        unset( $ids[ $list ][ array_search( $product_id, $ids[ $list ], true ) ] );
                        $ids[ $list ] = array_values( $ids[ $list ] );

                        update_user_meta( $user_id, self::META_LISTS, $ids );

                        /**
                         * Fires after a product leaves a favorites/compare list.
                         *
                         * @param int $user_id    User.
                         * @param int $product_id Product.
                         * @param string $list    List.
                         */
                        do_action( 'virgol/modules/favorites_removed', $user_id, $product_id, $list );

                        return array(
                                'active' => false,
                                'count'  => count( $ids[ $list ] ),
                        );
                }

                // Toggle ON: compare cap enforced server-side.
                if ( 'compare' === $list && count( $ids['compare'] ) >= self::COMPARE_CAP ) {
                        return new \WP_Error(
                                'virgol_favorites_compare_cap',
                                sprintf( __( 'حداکثر %s کالا را می‌توان همزمان مقایسه کرد.', 'virgol-modules' ), virgol_fa_number( (string) self::COMPARE_CAP ) ),
                                array( 'status' => 409 )
                        );
                }

                $table = Schema::table( self::TABLE );

                $wpdb->insert(
                        $table,
                        array(
                                'user_id'    => $user_id,
                                'product_id' => $product_id,
                                'list'       => $list,
                                'created_at' => current_time( 'mysql' ),
                        ),
                        array( '%d', '%d', '%s', '%s' )
                );

                $ids[ $list ][] = $product_id;

                update_user_meta( $user_id, self::META_LISTS, $ids );

                /**
                 * Fires after a product enters a favorites/compare list.
                 *
                 * @param int $user_id    User.
                 * @param int $product_id Product.
                 * @param string $list    List.
                 */
                do_action( 'virgol/modules/favorites_added', $user_id, $product_id, $list );

                return array(
                        'active' => true,
                        'count'  => count( $ids[ $list ] ),
                );
        }

        // ------------------------------------------------------------------
        // REST.
        // ------------------------------------------------------------------

        /**
         * REST routes.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/favorites/toggle',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => 'is_user_logged_in',
                                'callback'            => array( $this, 'rest_toggle' ),
                                'args'                => array(
                                        'product_id' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
                                        'list'       => array( 'default' => 'favorite', 'sanitize_callback' => 'sanitize_key' ),
                                ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/favorites',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => 'is_user_logged_in',
                                'callback'            => array( $this, 'rest_own' ),
                                'args'                => array(
                                        'list' => array( 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
                                ),
                        )
                );

                /*
                 * Public read endpoints. Guests keep their lists in the browser, so the
                 * wishlist and compare pages need a way to turn product ids into real
                 * cards and a real comparison table. Products are public data; nothing
                 * user-specific is exposed.
                 */
                register_rest_route(
                        'virgol/v1',
                        '/compare',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => '__return_true',
                                'callback'            => array( $this, 'rest_compare' ),
                                'args'                => array(
                                        'ids' => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/cards',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => '__return_true',
                                'callback'            => array( $this, 'rest_cards' ),
                                'args'                => array(
                                        'ids' => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                ),
                        )
                );
        }

        /**
         * REST toggle handler.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_toggle( \WP_REST_Request $request ) {
                $result = self::toggle(
                        get_current_user_id(),
                        absint( (string) $request->get_param( 'product_id' ) ),
                        sanitize_key( (string) $request->get_param( 'list' ) )
                );

                if ( is_wp_error( $result ) ) {
                        return $result;
                }

                return rest_ensure_response( $result );
        }

        /**
         * REST own list.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response
         */
        public function rest_own( \WP_REST_Request $request ): \WP_REST_Response {
                $list  = sanitize_key( (string) $request->get_param( 'list' ) );
                $list  = in_array( $list, self::LISTS, true ) ? $list : '';
                $rows  = self::rows( get_current_user_id(), 200, $list );
                $items = array();

                foreach ( $rows as $row ) {
                        $items[] = array(
                                'product_id' => (int) ( $row->product_id ?? 0 ),
                                'list'       => sanitize_key( (string) ( $row->list ?? '' ) ),
                                'created_fa' => \VIRGOL\Core\Localization\Jalali::format( (int) strtotime( (string) ( $row->created_at ?? '' ) ) ),
                        );
                }

                return rest_ensure_response( array( 'items' => $items ) );
        }

        /**
         * Product ids from a comma separated request value, capped and filtered.
         *
         * @param mixed $raw Raw value.
         * @param int   $cap Maximum number of ids.
         * @return array<int, int>
         */
        private static function request_ids( $raw, int $cap ): array {
                $ids = array();

                foreach ( explode( ',', (string) $raw ) as $piece ) {
                        $id = absint( trim( $piece ) );

                        if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
                                $ids[] = $id;
                        }

                        if ( count( $ids ) >= $cap ) {
                                break;
                        }
                }

                return $ids;
        }

        /**
         * Public comparison table for arbitrary product ids.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response
         */
        public function rest_compare( \WP_REST_Request $request ): \WP_REST_Response {
                $ids      = self::request_ids( $request->get_param( 'ids' ), self::COMPARE_CAP );
                $products = array_values( array_filter( $this->resolve_products( $ids ), static function ( $product ) {
                        return 'publish' === get_post_status( (int) $product->get_id() );
                } ) );

                return rest_ensure_response(
                        array(
                                'ids'   => array_map( static fn ( $product ) => (int) $product->get_id(), $products ),
                                'count' => count( $products ),
                                'html'  => $this->compare_table( $products ),
                        )
                );
        }

        /**
         * Public card markup for arbitrary product ids (wishlist page for guests).
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response
         */
        public function rest_cards( \WP_REST_Request $request ): \WP_REST_Response {
                $ids      = self::request_ids( $request->get_param( 'ids' ), 50 );
                $products = array_values( array_filter( $this->resolve_products( $ids ), static function ( $product ) {
                        return 'publish' === get_post_status( (int) $product->get_id() );
                } ) );

                return rest_ensure_response(
                        array(
                                'ids'   => array_map( static fn ( $product ) => (int) $product->get_id(), $products ),
                                'count' => count( $products ),
                                'html'  => $products ? $this->render_list_html( 'favorite', $products ) : '',
                        )
                );
        }

        // ------------------------------------------------------------------
        // Customer surface (account page + shortcodes + heart button).
        // ------------------------------------------------------------------

        /**
         * Account menu item.
         *
         * @param array<string, string> $items Items.
         * @return array<string, string>
         */
        public function account_item( array $items ): array {
                $out = array();

                foreach ( $items as $key => $label ) {
                        $out[ $key ] = $label;

                        if ( 'downloads' === $key ) {
                                $out['favorites'] = __( 'علاقه‌مندی‌ها', 'virgol-modules' );
                        }
                }

                if ( ! isset( $out['favorites'] ) ) {
                        $out['favorites'] = __( 'علاقه‌مندی‌ها', 'virgol-modules' );
                }

                return $out;
        }

        /**
         * Account page.
         */
        public function render_account_page(): void {
                echo '<div class="virgol-favorites-page">';
                echo '<h3>' . esc_html__( 'علاقه‌مندی‌های من', 'virgol-modules' ) . '</h3>';
                echo $this->render_list_html( 'favorite' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- internal, fully escaped renderer.
                echo '</div>';
        }

        /**
         * `[virgol_favorites]` shortcode.
         *
         * @return string
         */
        public function render_favorites_shortcode(): string {
                return '<div class="virgol-favorites-shortcode">' . $this->render_list_html( 'favorite' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- internal, fully escaped renderer.
        }

    /**
     * `[virgol_compare]` shortcode: spec table from real product attributes.
     *
     * Logged-in customers get their stored list rendered server-side (works without
     * JavaScript). Guests keep their list in this browser, so the container is filled
     * from the public compare endpoint instead of pretending the list is empty.
     *
     * @return string
     */
    public function render_compare_shortcode(): string {
        $products = $this->resolve_products( self::list_ids( get_current_user_id(), 'compare' ) );

        if ( empty( $products ) ) {
            return '<div class="virgol-compare" data-vgl-compare-root>'
                . '<p class="virgol-empty">' . esc_html__( 'برای مقایسه، کالاها را به لیست مقایسه اضافه کنید.', 'virgol-modules' ) . '</p>'
                . '<noscript><p class="virgol-empty">' . esc_html__( 'مقایسهٔ کالاها به جاوااسکریپت نیاز دارد.', 'virgol-modules' ) . '</p></noscript>'
                . '</div>';
        }

        return $this->compare_table( $products );
    }

    /**
     * Comparison table for real products.
     *
     * Rows are the union of the products' own attributes; a product that does not define
     * an attribute shows a dash rather than an invented value.
     *
     * @param array<int, object> $products Products.
     */
    public function compare_table( array $products ): string {
        if ( empty( $products ) ) {
            return '<div class="virgol-compare"><p class="virgol-empty">' . esc_html__( 'برای مقایسه، کالاها را به لیست مقایسه اضافه کنید.', 'virgol-modules' ) . '</p></div>';
        }

        $rows = array();

        foreach ( $products as $product ) {
            foreach ( $this->attribute_rows( $product ) as $label => $value ) {
                $rows[ $label ][ (int) $product->get_id() ] = $value;
            }
        }

        if ( empty( $rows ) ) {
            return '<div class="virgol-compare"><p class="virgol-empty">' . esc_html__( 'برای این کالاها ویژگی قابل مقایسه‌ای تعریف نشده است.', 'virgol-modules' ) . '</p></div>';
        }

        $html = '<div class="virgol-compare"><table class="virgol-compare__table">';
        $html .= '<caption class="screen-reader-text">' . esc_html__( 'مقایسهٔ ویژگی‌های کالاها', 'virgol-modules' ) . '</caption>';
        $html .= '<thead><tr><th scope="col">' . esc_html__( 'ویژگی', 'virgol-modules' ) . '</th>';

        foreach ( $products as $product ) {
            $html .= '<th scope="col"><a href="' . esc_url( (string) $product->get_permalink() ) . '">' . esc_html( (string) $product->get_name() ) . '</a></th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach ( $rows as $label => $values ) {
            $html .= '<tr><th scope="row">' . esc_html( (string) $label ) . '</th>';

            foreach ( $products as $product ) {
                $value = (string) ( $values[ (int) $product->get_id() ] ?? '' );
                $html .= '<td>' . esc_html( '' !== $value ? $value : '—' ) . '</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';

        return $html;
    }

        /**
         * Heart button markup (hook only; state managed by favorites.js).
         */
        public function heart_button(): void {
                $product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;

                if ( ! $product || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
                        return;
                }

                $guest = is_user_logged_in() ? '0' : '1';
                $login = wc_get_page_permalink( 'myaccount' );

                echo '<button type="button" class="vgl-fav-btn" data-product-id="' . esc_attr( (string) $product->get_id() ) . '" data-list="favorite" data-guest="' . esc_attr( $guest ) . '" data-login-url="' . esc_url( $login ) . '" aria-label="' . esc_attr__( 'افزودن به علاقه‌مندی‌ها', 'virgol-modules' ) . '">';
                echo '<span class="vgl-fav-btn__icon" aria-hidden="true">♥</span>';
                echo '</button>';
        }

        /**
         * Heart count badge (for header/widget placements).
         *
         * @param string $list favorite|compare.
         */
        public static function count_badge( string $list = 'favorite' ): void {
                $list  = in_array( $list, self::LISTS, true ) ? $list : 'favorite';
                $user  = get_current_user_id();
                $count = $user > 0 ? count( self::list_ids( $user, $list ) ) : 0;

                echo '<span class="vgl-fav-count" data-list="' . esc_attr( $list ) . '">' . esc_html( virgol_fa_number( (string) $count ) ) . '</span>';
        }

        // ------------------------------------------------------------------
        // Rendering helpers.
        // ------------------------------------------------------------------

        /**
         * Renders a list page. Uses the Visual Builder unified card renderer
         * when available (single markup contract), otherwise a plain
         * accessible link list.
         *
         * @param string $list favorite|compare.
         * @return string
         */
        private function render_list_html( string $list, array $explicit = array() ): string {
                $user_id  = get_current_user_id();
                $products = $explicit ? $explicit : ( $user_id > 0 ? $this->resolve_products( self::list_ids( $user_id, $list ) ) : array() );

                if ( empty( $products ) && empty( $explicit ) ) {
                        /*
                         * Guests keep the list in this browser: render a container the runtime
                         * can fill from /cards, rather than a permanent "empty" claim.
                         */
                        $root = 'compare' === $list
                                ? '<div data-vgl-compare-root></div>'
                                : '<div data-vgl-favorites-root data-list="' . esc_attr( $list ) . '"></div>';

                        return '<div class="virgol-empty" data-vgl-empty-state>'
                                . '<p>' . esc_html__( 'لیست خالی است.', 'virgol-modules' ) . '</p>'
                                . '<noscript><p>' . esc_html__( 'این لیست به جاوااسکریپت نیاز دارد.', 'virgol-modules' ) . '</p></noscript>'
                                . '</div>' . $root;
                }

                if ( empty( $products ) ) {
                        return '<p class="virgol-empty">' . esc_html__( 'لیست خالی است.', 'virgol-modules' ) . '</p>';
                }

                $use_builder = function_exists( 'virgol_vb' );

                /**
                 * Filter whether the unified builder renderer should be used.
                 *
                 * @param bool $use_builder Default: builder present.
                 */
                $use_builder = (bool) apply_filters( 'virgol/modules/favorites_use_builder', $use_builder );

                if ( $use_builder ) {
                        $builder = virgol_vb();
                        $cards   = $builder ? $builder->get( 'card' ) : null;

                        if ( $cards && method_exists( $cards, 'render_list' ) ) {
                                return $cards->render_list( $products, array( 'preset' => 'minimal' ), 'virgol-grid virgol-grid--4' );
                        }
                }

                return $this->render_fallback( $products );
        }

        /**
         * Plain fallback list of product links (no builder dependency).
         *
         * @param array<int, object> $products Products.
         * @return string
         */
        public function render_fallback( array $products ): string {
                $html = '<ul class="virgol-fav-list">';

                foreach ( $products as $product ) {
                        if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
                                continue;
                        }

                        $html .= '<li class="virgol-fav-list__item" data-product-id="' . esc_attr( (string) $product->get_id() ) . '">';
                        $html .= '<a href="' . esc_url( (string) $product->get_permalink() ) . '">' . esc_html( (string) $product->get_name() ) . '</a>';
                        $html .= '</li>';
                }

                $html .= '</ul>';

                return $html;
        }

        /**
         * Resolves product ids to published product objects.
         *
         * @param array<int, int> $ids Product ids.
         * @return array<int, object>
         */
        private function resolve_products( array $ids ): array {
                $out = array();

                foreach ( $ids as $id ) {
                        $product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $id ) : null;

                        if ( $product && is_object( $product ) && method_exists( $product, 'get_id' ) ) {
                                $out[] = $product;
                        }
                }

                return $out;
        }

        /**
         * Real attribute rows of a product (labels sanitized; empty array
         * when the product has no attributes - never fabricated).
         *
         * @param object $product Product.
         * @return array<string, string>
         */
        private function attribute_rows( object $product ): array {
        if ( ! method_exists( $product, 'get_attributes' ) ) {
            return array();
        }

        $attributes = (array) $product->get_attributes();
        $product_id = method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
        $rows       = array();

        foreach ( $attributes as $attribute ) {
            if ( ! is_object( $attribute ) || ! method_exists( $attribute, 'get_name' ) ) {
                continue;
            }

            $name  = (string) $attribute->get_name();
            $label = function_exists( 'wc_attribute_label' )
                ? (string) wc_attribute_label( $name, $product )
                : sanitize_text_field( $name );

            if ( '' === $label ) {
                continue;
            }

            $value = '';

            if ( 0 === strpos( $name, 'pa_' ) && $product_id && function_exists( 'wc_get_product_terms' ) ) {
                // Taxonomy attributes store slugs; shoppers compare names.
                $names = wc_get_product_terms( $product_id, $name, array( 'fields' => 'names' ) );
                $value = is_array( $names ) ? implode( '، ', array_filter( array_map( 'sanitize_text_field', $names ) ) ) : '';
            } elseif ( method_exists( $attribute, 'get_options' ) ) {
                $options = (array) $attribute->get_options();
                $options = array_map( static fn ( $option ) => sanitize_text_field( (string) $option ), $options );
                $value   = implode( '، ', array_filter( $options ) );
            }

            $rows[ $label ] = $value;
        }

        return $rows;
        }
}
