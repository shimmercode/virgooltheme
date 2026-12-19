<?php
/**
 * VIRGOL Modules - Warranty / return / repair RMA cycle (VGL-070).
 *
 * Custom table `virgol_warranty_requests` (one row per product request)
 * with a strict status machine:
 *
 *   submitted → approved | rejected → shipped → received → settled
 *
 * Customer side: account endpoint `warranty-requests`, a per-item button
 * rendered through `woocommerce_order_details_after_order_table` and a
 * REST-backed vanilla JS form (`assets/js/warranty.js`). Admin side:
 * `GET /warranty-requests/all` (manage_woocommerce) and a whitelisted
 * status-transition endpoint `POST /warranty-requests/{id}/status` that
 * can settle a warranty into an official WC coupon (wc_create_coupon,
 * feature-guarded).
 *
 * Settings: `virgol_warranty_days` (0 = module visible nowhere),
 * `virgol_warranty_settle_mode` (none|coupon).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Core\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Warranty (RMA) module.
 */
final class Warranty implements ModuleInterface {

        /**
         * Requests table (bare name; Schema adds prefix + virgol_).
         */
        public const TABLE = 'warranty_requests';

        /**
         * Request window option (days; 0 = disabled).
         */
        public const OPTION_DAYS = 'virgol_warranty_days';

        /**
         * Settlement mode option (none|coupon).
         */
        public const OPTION_SETTLE_MODE = 'virgol_warranty_settle_mode';

        /**
         * Request types.
         *
         * @var array<int, string>
         */
        public const TYPES = array( 'warranty', 'return', 'repair' );

        /**
         * Status machine: status => allowed next statuses.
         *
         * @var array<string, array<int, string>>
         */
        private const TRANSITIONS = array(
                'submitted' => array( 'approved', 'rejected' ),
                'approved'  => array( 'shipped' ),
                'shipped'   => array( 'received' ),
                'received'  => array( 'settled' ),
                'rejected'  => array(),
                'settled'   => array(),
        );

        /**
         * Persian labels for statuses.
         *
         * @return array<string, string>
         */
        public static function status_labels(): array {
                return array(
                        'submitted' => __( 'ثبت‌شده', 'virgol-modules' ),
                        'approved'  => __( 'تأیید شده', 'virgol-modules' ),
                        'rejected'  => __( 'رد شده', 'virgol-modules' ),
                        'shipped'   => __( 'برای گارانتی ارسال شد', 'virgol-modules' ),
                        'received'  => __( 'دریافت شد', 'virgol-modules' ),
                        'settled'   => __( 'تسویه‌شده', 'virgol-modules' ),
                );
        }

        /**
         * Persian labels for request types.
         *
         * @return array<string, string>
         */
        public static function type_labels(): array {
                return array(
                        'warranty' => __( 'گارانتی', 'virgol-modules' ),
                        'return'   => __( 'مرجوعی', 'virgol-modules' ),
                        'repair'   => __( 'تعمیر', 'virgol-modules' ),
                );
        }

        /**
         * Request window in days (0 = disabled, nothing renders).
         *
         * @return int
         */
        public static function window_days(): int {
                $days = (int) get_option( self::OPTION_DAYS, 0 );

                /**
                 * Filter the warranty window (days).
                 *
                 * @param int $days Days.
                 */
                return max( 0, (int) apply_filters( 'virgol/modules/warranty_days', $days ) );
        }

        /**
         * Settlement mode (none|coupon).
         *
         * @return string
         */
        public static function settle_mode(): string {
                $mode = (string) get_option( self::OPTION_SETTLE_MODE, 'none' );

                if ( ! in_array( $mode, array( 'none', 'coupon' ), true ) ) {
                        $mode = 'none';
                }

                /**
                 * Filter the settlement mode.
                 *
                 * @param string $mode none|coupon.
                 */
                return (string) apply_filters( 'virgol/modules/warranty_settle_mode', $mode );
        }

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'warranty';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'گارانتی و مرجوعی', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'چرخه کامل گارانتی/مرجوعی/تعمیر با فرم مشتری، پنل تأیید مدیر و تسویه با کوپن رسمی ووکامرس.', 'virgol-modules' );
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
                add_action( 'rest_api_init', array( $this, 'routes' ) );
                add_filter( 'woocommerce_account_menu_items', array( $this, 'account_item' ) );
                add_action( 'woocommerce_account_warranty-requests_endpoint', array( $this, 'render_account_page' ) );
                add_action( 'woocommerce_order_details_after_order_table', array( $this, 'order_item_buttons' ) );
                add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
                add_action( 'init', array( $this, 'register_endpoint' ) );
        }

        /**
         * {@inheritDoc} Creates the RMA table.
         */
        public function on_activate(): void {
                Schema::create(
                        array(
                                self::TABLE => array(
                                        'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
                                        'order_id BIGINT UNSIGNED NOT NULL',
                                        'product_id BIGINT UNSIGNED NOT NULL',
                                        'user_id BIGINT UNSIGNED NOT NULL',
                                        'type ENUM(\'warranty\',\'return\',\'repair\') NOT NULL DEFAULT \'warranty\'',
                                        'reason TEXT NULL',
                                        'status ENUM(\'submitted\',\'approved\',\'rejected\',\'shipped\',\'received\',\'settled\') NOT NULL DEFAULT \'submitted\'',
                                        'coupon_id BIGINT UNSIGNED NULL DEFAULT NULL',
                                        'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                                        'updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                                        'PRIMARY KEY  (id)',
                                        'KEY k_warranty_user (user_id, status)',
                                        'KEY k_warranty_order (order_id, product_id)',
                                ),
                        )
                );
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // RMA history is business data - never dropped.
        }

        /**
         * Rewrite endpoint for `my-account/warranty-requests`.
         */
        public function register_endpoint(): void {
                if ( function_exists( 'add_rewrite_endpoint' ) ) {
                        add_rewrite_endpoint( 'warranty-requests', EP_PAGES );
                }
        }

        /**
         * Frontend asset (warranty form JS) on the account pages.
         */
        public function assets(): void {
                $js = VIRGOL_MODULES_DIR . 'assets/js/warranty.js';

                if ( ! file_exists( $js ) || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
                        return;
                }

                wp_enqueue_script( 'virgol-warranty', VIRGOL_MODULES_URL . 'assets/js/warranty.js', array(), (string) filemtime( $js ), true );
        }

        /**
         * REST routes (VGL-070).
         */
        public function routes(): void {
                // Customer submit (logged-in, own order only).
                register_rest_route(
                        'virgol/v1',
                        '/warranty-requests',
                        array(
                                array(
                                        'methods'             => 'POST',
                                        'permission_callback' => 'is_user_logged_in',
                                        'callback'            => array( $this, 'rest_submit' ),
                                        'args'                => array(
                                                'order_id'   => array( 'required' => true, 'sanitize_callback' => 'absint' ),
                                                'product_id' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
                                                'type'       => array( 'default' => 'warranty', 'sanitize_callback' => 'sanitize_key' ),
                                                'reason'     => array( 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field' ),
                                        ),
                                ),
                                array(
                                        'methods'             => 'GET',
                                        'permission_callback' => 'is_user_logged_in',
                                        'callback'            => array( $this, 'rest_own' ),
                                ),
                        )
                );

                // Admin list.
                register_rest_route(
                        'virgol/v1',
                        '/warranty-requests/all',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => static function () {
                                        return is_user_logged_in() && current_user_can( 'manage_woocommerce' );
                                },
                                'callback'            => array( $this, 'rest_all' ),
                        )
                );

                // Admin status transition (PATCH-like POST, whitelisted).
                register_rest_route(
                        'virgol/v1',
                        '/warranty-requests/(?P<id>[\d]+)/status',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => static function () {
                                        return is_user_logged_in() && current_user_can( 'manage_woocommerce' );
                                },
                                'callback'            => array( $this, 'rest_status' ),
                                'args'                => array(
                                        'status' => array( 'required' => true, 'sanitize_callback' => 'sanitize_key' ),
                                ),
                        )
                );
        }

        // ------------------------------------------------------------------
        // Row access (wpdb only, always prepare()d).
        // ------------------------------------------------------------------

        /**
         * Rows of one user (newest first).
         *
         * @param int $user_id User.
         * @param int $limit   Limit.
         * @return array<int, object>
         */
        public static function rows_for_user( int $user_id, int $limit = 50 ): array {
                global $wpdb;

                if ( $user_id < 1 ) {
                        return array();
                }

                $table = Schema::table( self::TABLE );

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name via Schema, values bound.
                return (array) $wpdb->get_results(
                        $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, max( 1, $limit ) )
                );
        }

        /**
         * All rows (admin, newest first).
         *
         * @param int $limit Limit.
         * @return array<int, object>
         */
        public static function rows_all( int $limit = 200 ): array {
                global $wpdb;

                $table = Schema::table( self::TABLE );

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name via Schema, limit bound.
                return (array) $wpdb->get_results(
                        $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", max( 1, $limit ) )
                );
        }

        /**
         * One row by id (id re-checked in PHP so the query stays portable).
         *
         * @param int $id Row id.
         * @return object|null
         */
        public function fetch_row( int $id ): ?object {
                global $wpdb;

                $id = absint( $id );

                if ( $id < 1 ) {
                        return null;
                }

                $table = Schema::table( self::TABLE );

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name via Schema, id bound.
                $rows = (array) $wpdb->get_results(
                        $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id )
                );

                foreach ( $rows as $row ) {
                        if ( is_object( $row ) && (int) ( $row->id ?? 0 ) === $id ) {
                                return $row;
                        }
                }

                return null;
        }

        /**
         * Sanitizes a row for public output.
         *
         * @param object $row Raw row.
         * @return array<string, mixed>
         */
        public static function sanitize_row( object $row ): array {
                $status = sanitize_key( (string) ( $row->status ?? 'submitted' ) );
                $type   = sanitize_key( (string) ( $row->type ?? 'warranty' ) );
                $labels = self::status_labels();
                $types  = self::type_labels();

                $created = strtotime( (string) ( $row->created_at ?? '' ) );
                $updated = strtotime( (string) ( $row->updated_at ?? '' ) );

                return array(
                        'id'         => (int) ( $row->id ?? 0 ),
                        'order_id'   => (int) ( $row->order_id ?? 0 ),
                        'product_id' => (int) ( $row->product_id ?? 0 ),
                        'user_id'    => (int) ( $row->user_id ?? 0 ),
                        'type'       => $type,
                        'type_fa'    => $types[ $type ] ?? $type,
                        'reason'     => sanitize_text_field( (string) ( $row->reason ?? '' ) ),
                        'status'     => $status,
                        'status_fa'  => $labels[ $status ] ?? $status,
                        'coupon_id'  => (int) ( $row->coupon_id ?? 0 ),
                        'created_fa' => $created > 0 ? \VIRGOL\Core\Localization\Jalali::format( $created, true ) : '',
                        'updated_fa' => $updated > 0 ? \VIRGOL\Core\Localization\Jalali::format( $updated, true ) : '',
                );
        }

        // ------------------------------------------------------------------
        // REST handlers.
        // ------------------------------------------------------------------

        /**
         * REST submit: validates own order (+ product in order when the
         * order exposes line-item product ids) and the request window.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_submit( \WP_REST_Request $request ) {
                $user_id    = get_current_user_id();
                $order_id   = absint( (string) $request->get_param( 'order_id' ) );
                $product_id = absint( (string) $request->get_param( 'product_id' ) );
                $type       = sanitize_key( (string) $request->get_param( 'type' ) );
                $reason     = sanitize_textarea_field( (string) $request->get_param( 'reason' ) );

                if ( $order_id < 1 || $product_id < 1 ) {
                        return new \WP_Error( 'virgol_warranty_missing_data', __( 'سفارش و کالا را مشخص کنید.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                if ( ! in_array( $type, self::TYPES, true ) ) {
                        return new \WP_Error( 'virgol_warranty_bad_type', __( 'نوع درخواست معتبر نیست.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

                if ( ! $order || ! is_object( $order ) ) {
                        return new \WP_Error( 'virgol_warranty_order_missing', __( 'سفارش یافت نشد.', 'virgol-modules' ), array( 'status' => 404 ) );
                }

                // Ownership: order must belong to the requester (official getter first).
                $owner = 0;

                if ( method_exists( $order, 'get_user_id' ) ) {
                        $owner = (int) $order->get_user_id();
                } elseif ( method_exists( $order, 'get_customer_id' ) ) {
                        $owner = (int) $order->get_customer_id();
                }

                if ( $owner !== $user_id ) {
                        return new \WP_Error( 'virgol_warranty_forbidden', __( 'این سفارش متعلق به حساب شما نیست.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                // Product-in-order check (only possible when line items expose ids).
                $items       = method_exists( $order, 'get_items' ) ? (array) $order->get_items() : array();
                $product_ids = array();

                foreach ( $items as $item ) {
                        if ( is_object( $item ) && method_exists( $item, 'get_product_id' ) ) {
                                $product_ids[] = (int) $item->get_product_id();
                        }
                }

                if ( ! empty( $product_ids ) && ! in_array( $product_id, $product_ids, true ) ) {
                        return new \WP_Error( 'virgol_warranty_product_mismatch', __( 'این کالا در سفارش وجود ندارد.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                // Request window (0 = disabled -> nothing may be submitted).
                $days = self::window_days();

                if ( $days <= 0 ) {
                        return new \WP_Error( 'virgol_warranty_disabled', __( 'درخواست گارانتی/مرجوعی فعال نیست.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                $created = method_exists( $order, 'get_date_created' ) ? $order->get_date_created() : null;
                $created = ( null !== $created && is_object( $created ) && method_exists( $created, 'getTimestamp' ) ) ? (int) $created->getTimestamp() : 0;

                if ( $created > 0 && $created < ( time() - $days * DAY_IN_SECONDS ) ) {
                        return new \WP_Error(
                                'virgol_warranty_expired',
                                sprintf( __( 'مهلت ارسال درخواست (%s روز) به پایان رسیده است.', 'virgol-modules' ), virgol_fa_number( (string) $days ) ),
                                array( 'status' => 403 )
                        );
                }

                $id = $this->insert_request( $order_id, $product_id, $user_id, $type, $reason );

                if ( $id < 1 ) {
                        return new \WP_Error( 'virgol_warranty_save_failed', __( 'ثبت درخواست ناموفق بود.', 'virgol-modules' ), array( 'status' => 500 ) );
                }

                self::notify(
                        $user_id,
                        sprintf( __( 'درخواست %s برای کالا #%s ثبت شد.', 'virgol-modules' ), ( self::type_labels()[ $type ] ?? $type ), virgol_fa_number( (string) $product_id ) ),
                        wc_get_account_endpoint_url( 'warranty-requests' )
                );

                /**
                 * Fires after a warranty request is submitted.
                 *
                 * @param int    $id         Row id.
                 * @param int    $order_id   Order id.
                 * @param int    $product_id Product id.
                 * @param string $type       warranty|return|repair.
                 */
                do_action( 'virgol/modules/warranty_submitted', $id, $order_id, $product_id, $type );

                return rest_ensure_response(
                        array(
                                'ok'        => true,
                                'id'        => $id,
                                'status'    => 'submitted',
                                'status_fa' => self::status_labels()['submitted'],
                                'message'   => __( 'درخواست شما ثبت شد و در صف بررسی قرار گرفت.', 'virgol-modules' ),
                        )
                );
        }

        /**
         * REST list: own requests.
         *
         * @return \WP_REST_Response
         */
        public function rest_own(): \WP_REST_Response {
                $items = array();

                foreach ( self::rows_for_user( get_current_user_id() ) as $row ) {
                        if ( is_object( $row ) ) {
                                $items[] = self::sanitize_row( $row );
                        }
                }

                return rest_ensure_response( array( 'items' => $items ) );
        }

        /**
         * REST list: all requests (admin).
         *
         * @return \WP_REST_Response
         */
        public function rest_all(): \WP_REST_Response {
                $items = array();

                foreach ( self::rows_all() as $row ) {
                        if ( is_object( $row ) ) {
                                $items[] = self::sanitize_row( $row );
                        }
                }

                return rest_ensure_response( array( 'items' => $items ) );
        }

        /**
         * REST status transition (admin): whitelist enforced through
         * Warranty::transition().
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_status( \WP_REST_Request $request ) {
                if ( ! current_user_can( 'manage_woocommerce' ) ) {
                        return new \WP_Error( 'virgol_warranty_forbidden', __( 'دسترسی مجاز نیست.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                $id     = absint( (string) $request->get_param( 'id' ) );
                $status = sanitize_key( (string) $request->get_param( 'status' ) );

                return $this->transition( $id, $status );
        }

        // ------------------------------------------------------------------
        // State machine.
        // ------------------------------------------------------------------

        /**
         * Allowed next statuses for a current status.
         *
         * @param string $status Current status.
         * @return array<int, string>
         */
        public static function allowed_transitions( string $status ): array {
                return self::TRANSITIONS[ sanitize_key( $status ) ] ?? array();
        }

        /**
         * Applies a whitelisted status transition on a row.
         *
         * @param int    $id       Row id.
         * @param string $to       Target status.
         * @return \WP_REST_Response|\WP_Error
         */
        public function transition( int $id, string $to ) {
                $row = $this->fetch_row( $id );

                if ( null === $row ) {
                        return new \WP_Error( 'virgol_warranty_not_found', __( 'درخواست یافت نشد.', 'virgol-modules' ), array( 'status' => 404 ) );
                }

                $from    = sanitize_key( (string) ( $row->status ?? 'submitted' ) );
                $to      = sanitize_key( $to );
                $allowed = self::allowed_transitions( $from );

                if ( ! in_array( $to, $allowed, true ) ) {
                        return new \WP_Error(
                                'virgol_warranty_invalid_transition',
                                sprintf( __( 'گذار وضعیت از «%s» به «%s» مجاز نیست.', 'virgol-modules' ), ( self::status_labels()[ $from ] ?? $from ), ( self::status_labels()[ $to ] ?? $to ) ),
                                array( 'status' => 400 )
                        );
                }

                $coupon_id = 0;

                if ( 'settled' === $to ) {
                        $coupon_id = $this->maybe_create_settlement_coupon( $row );
                }

                global $wpdb;
                $table = Schema::table( self::TABLE );

                $wpdb->update(
                        $table,
                        array(
                                'status'     => $to,
                                'coupon_id'  => $coupon_id > 0 ? $coupon_id : null,
                                'updated_at' => current_time( 'mysql' ),
                        ),
                        array( 'id' => absint( $id ) ),
                        array( '%s', '%d', '%s' ),
                        array( '%d' )
                );

                self::notify(
                        (int) ( $row->user_id ?? 0 ),
                        sprintf( __( 'وضعیت درخواست شما به «%s» تغییر کرد.', 'virgol-modules' ), ( self::status_labels()[ $to ] ?? $to ) ),
                        wc_get_account_endpoint_url( 'warranty-requests' )
                );

                /**
                 * Fires after a warranty status transition.
                 *
                 * @param int    $id        Row id.
                 * @param string $from      Old status.
                 * @param string $to        New status.
                 * @param int    $coupon_id Settlement coupon id (0 = none).
                 */
                do_action( 'virgol/modules/warranty_status_changed', $id, $from, $to, $coupon_id );

                return rest_ensure_response(
                        array(
                                'ok'        => true,
                                'id'        => absint( $id ),
                                'from'      => $from,
                                'status'    => $to,
                                'status_fa' => self::status_labels()[ $to ] ?? $to,
                                'coupon_id' => $coupon_id,
                        )
                );
        }

        /**
         * Creates the settlement coupon when settle_mode=coupon AND
         * wc_create_coupon exists (guarded - never fatals).
         *
         * @param object $row Request row.
         * @return int Coupon id (0 when not applicable).
         */
        private function maybe_create_settlement_coupon( object $row ): int {
                if ( 'coupon' !== self::settle_mode() ) {
                        return 0;
                }

                if ( ! function_exists( 'wc_create_coupon' ) ) {
                        return 0;
                }

                $amount  = 0.0;
                $product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) ( $row->product_id ?? 0 ) ) : null;

                if ( $product && is_object( $product ) ) {
                        if ( method_exists( $product, 'get_price' ) ) {
                                $amount = (float) $product->get_price();
                        } elseif ( method_exists( $product, 'get_sale_price' ) && (float) $product->get_sale_price() > 0 ) {
                                $amount = (float) $product->get_sale_price();
                        } elseif ( method_exists( $product, 'get_regular_price' ) ) {
                                $amount = (float) $product->get_regular_price();
                        }
                }

                if ( $amount <= 0 ) {
                        return 0;
                }

                $code   = 'VGL-WAR-' . absint( ( $row->id ?? 0 ) ) . '-' . strtoupper( wp_generate_password( 4, false ) );
                $coupon = wc_create_coupon(
                        $code,
                        array(
                                'discount_type' => 'fixed_cart',
                                'amount'        => $amount,
                                'individual_use' => true,
                                'usage_limit'   => 1,
                        )
                );

                if ( is_object( $coupon ) && method_exists( $coupon, 'get_id' ) ) {
                        return (int) $coupon->get_id();
                }

                return is_numeric( $coupon ) ? (int) $coupon : 0;
        }

        /**
         * Inserts a request row (id returned; 0 on failure).
         *
         * @param int    $order_id   Order.
         * @param int    $product_id Product.
         * @param int    $user_id    User.
         * @param string $type       warranty|return|repair.
         * @param string $reason     Reason.
         * @return int
         */
        private function insert_request( int $order_id, int $product_id, int $user_id, string $type, string $reason ): int {
                global $wpdb;

                $table = Schema::table( self::TABLE );
                $now   = current_time( 'mysql' );

                $ok = $wpdb->insert(
                        $table,
                        array(
                                'order_id'   => $order_id,
                                'product_id' => $product_id,
                                'user_id'    => $user_id,
                                'type'       => in_array( $type, self::TYPES, true ) ? $type : 'warranty',
                                'reason'     => sanitize_textarea_field( $reason ),
                                'status'     => 'submitted',
                                'coupon_id'  => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                        ),
                        array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
                );

                return $ok ? (int) $wpdb->insert_id : 0;
        }

        /**
         * Pushes a dashboard notification (no-op when the dashboard module
         * is absent - isolation law).
         *
         * @param int    $user_id User.
         * @param string $text    Note text.
         * @param string $url     Link.
         */
        private static function notify( int $user_id, string $text, string $url ): void {
                if ( $user_id < 1 || ! class_exists( CustomerDashboard::class ) || ! method_exists( CustomerDashboard::class, 'push_notification' ) ) {
                        return;
                }

                CustomerDashboard::push_notification( $user_id, array( 'text' => $text, 'url' => $url ) );
        }

        // ------------------------------------------------------------------
        // Customer surface.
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

                        if ( 'orders' === $key ) {
                                $out['warranty-requests'] = __( 'گارانتی و مرجوعی', 'virgol-modules' );
                        }
                }

                if ( ! isset( $out['warranty-requests'] ) ) {
                        $out['warranty-requests'] = __( 'گارانتی و مرجوعی', 'virgol-modules' );
                }

                return $out;
        }

        /**
         * Account page: the customer's own requests.
         */
        public function render_account_page(): void {
                $rows = self::rows_for_user( get_current_user_id() );

                echo '<div class="virgol-warranty-page">';
                echo '<h3>' . esc_html__( 'درخواست‌های گارانتی و مرجوعی', 'virgol-modules' ) . '</h3>';

                if ( empty( $rows ) ) {
                        echo '<p class="virgol-empty">' . esc_html__( 'درخواستی ثبت نشده است. از صفحه سفارش‌ها می‌توانید برای هر کالا درخواست بزنید.', 'virgol-modules' ) . '</p>';
                        echo '</div>';

                        return;
                }

                echo '<table class="virgol-warranty-table"><thead><tr>'
                        . '<th>' . esc_html__( 'کالا', 'virgol-modules' ) . '</th>'
                        . '<th>' . esc_html__( 'نوع', 'virgol-modules' ) . '</th>'
                        . '<th>' . esc_html__( 'وضعیت', 'virgol-modules' ) . '</th>'
                        . '<th>' . esc_html__( 'تاریخ ثبت', 'virgol-modules' ) . '</th>'
                        . '</tr></thead><tbody>';

                foreach ( $rows as $row ) {
                        $clean = self::sanitize_row( $row );

                        echo '<tr class="virgol-warranty-row">';
                        echo '<td>' . esc_html( virgol_fa_number( (string) $clean['product_id'] ) ) . '</td>';
                        echo '<td>' . esc_html( (string) $clean['type_fa'] ) . '</td>';
                        echo '<td>' . esc_html( (string) $clean['status_fa'] ) . '</td>';
                        echo '<td>' . esc_html( (string) $clean['created_fa'] ) . '</td>';
                        echo '</tr>';
                }

                echo '</tbody></table></div>';
        }

        /**
         * Per-item request buttons on the order details page. Renders
         * nothing when the window is 0 (disabled) or the order is older
         * than the window.
         *
         * @param object $order Order.
         */
        public function order_item_buttons( object $order ): void {
                $days = self::window_days();

                if ( $days <= 0 ) {
                        return;
                }

                $order_id = method_exists( $order, 'get_id' ) ? (int) $order->get_id() : 0;

                if ( $order_id < 1 ) {
                        return;
                }

                $created = method_exists( $order, 'get_date_created' ) ? $order->get_date_created() : null;
                $created = ( null !== $created && is_object( $created ) && method_exists( $created, 'getTimestamp' ) ) ? (int) $created->getTimestamp() : 0;

                if ( $created > 0 && $created < ( time() - $days * DAY_IN_SECONDS ) ) {
                        return;
                }

                $items = method_exists( $order, 'get_items' ) ? (array) $order->get_items() : array();

                if ( empty( $items ) ) {
                        return;
                }

                $rest  = function_exists( 'rest_url' ) ? rest_url( 'virgol/v1/warranty-requests' ) : '/wp-json/virgol/v1/warranty-requests';
                $nonce = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'wp_rest' ) : '';

                echo '<div class="vgl-warranty-box" data-order-id="' . esc_attr( (string) $order_id ) . '">';
                echo '<h4>' . esc_html__( 'درخواست گارانتی / مرجوعی / تعمیر', 'virgol-modules' ) . '</h4>';

                foreach ( $items as $item ) {
                        if ( ! is_object( $item ) ) {
                                continue;
                        }

                        $product_id = method_exists( $item, 'get_product_id' ) ? (int) $item->get_product_id() : 0;
                        $name       = method_exists( $item, 'get_name' ) ? (string) $item->get_name() : '';

                        if ( $product_id < 1 ) {
                                continue;
                        }

                        echo '<div class="vgl-war-item">';
                        echo '<button type="button" class="vgl-war-btn" data-order-id="' . esc_attr( (string) $order_id ) . '" data-product-id="' . esc_attr( (string) $product_id ) . '" data-product-name="' . esc_attr( $name ) . '" data-rest="' . esc_url( $rest ) . '" data-nonce="' . esc_attr( $nonce ) . '">';
                        echo esc_html( sprintf( __( 'ثبت درخواست برای: %s', 'virgol-modules' ), $name ) );
                        echo '</button></div>';
                }

                echo '<div class="vgl-war-form-slot"></div>';
                echo '</div>';
        }
}
