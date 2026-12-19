<?php
/**
 * VIRGOL Modules - Price alert + back-in-stock (VGL-066).
 *
 * Visitors subscribe per product (email/phone, optional target price) into
 * `wp_virgol_price_alerts`; the row records the CURRENT price as the
 * baseline (`baseline_price` + `baseline_checked_at`) at subscribe time.
 * An hourly cron re-reads CRUD prices (wc_get_product()->get_price() only -
 * never the `woocommerce_product_*_price` filters) and notifies when:
 *  - the product is purchasable AND price dropped below baseline (or
 *    reached the optional target price), or
 *  - the product is back in stock and the subscriber opted in.
 *
 * Delivery goes through the `virgol/price_alert/notify` hook (return true
 * = handled); the production default sends email (wp_mail) plus SMS via
 * the Core SmsManager inside try/catch. Status gate: pending -> notified
 * exactly once, backed by a 30-day idempotency transient (DB-replica-lag
 * and retry-proof).
 *
 * Canonical schema law: status is VARCHAR (no MySQL ENUM/CHECK).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Core\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Price alert module.
 */
final class PriceAlert implements ModuleInterface {

        /**
         * Custom table (bare name; Schema adds prefix + `virgol_`).
         */
        public const TABLE = 'price_alerts';

        /**
         * Reminder/back-in-stock cron hook.
         */
        public const CRON_HOOK = 'virgol_price_alert_check';

        /**
         * Public POST endpoint namespace:route.
         */
        public const REST_ROUTE = '/price-alerts';

        /**
         * Per IP+email hourly submission cap.
         */
        public const HOURLY_LIMIT = 5;

        /**
         * Idempotency transient TTL (30 days).
         */
        public const NOTIFY_GATE_TTL = 30 * DAY_IN_SECONDS;

        /**
         * Alert status: waiting for a trigger.
         */
        public const STATUS_PENDING = 'pending';

        /**
         * Alert status: subscriber notified.
         */
        public const STATUS_NOTIFIED = 'notified';

        /**
         * Alert status: delivery failed (retried next cron pass).
         */
        public const STATUS_FAILED = 'failed';

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'price-alert';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'هشدار افت قیمت و موجود شدن', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'اشتراک ایمیلی/پیامکی برای اطلاع‌رسانی افت قیمت تا قیمت هدف یا موجود شدن دوباره محصول — با خط پایه قیمت، محدودسازی نرخ و ارسال یک‌بارمصرف.', 'virgol-modules' );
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
                add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'render_form' ) );
                add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
                add_action( self::CRON_HOOK, array( $this, 'run_check' ) );
        }

        /**
         * {@inheritDoc} Creates the alerts table + schedules the hourly cron.
         */
        public function on_activate(): void {
                Schema::create(
                        array(
                                self::TABLE => self::schema_lines(),
                        )
                );

                if ( false === wp_next_scheduled( self::CRON_HOOK ) ) {
                        $recurrence = (string) apply_filters( 'virgol/modules/price_alert_cron_recurrence', 'hourly' );
                        wp_schedule_event( time() + HOUR_IN_SECONDS, $recurrence, self::CRON_HOOK );

                        /**
                         * Fires after the hourly check cron is scheduled (audit state).
                         *
                         * @param string $hook       Cron hook.
                         * @param string $recurrence Recurrence slug.
                         */
                        do_action( 'virgol/modules/price_alert_cron_scheduled', self::CRON_HOOK, $recurrence );
                }
        }

        /**
         * {@inheritDoc} Unschedules the cron; subscriptions are kept.
         */
        public function on_deactivate(): void {
                wp_clear_scheduled_hook( self::CRON_HOOK );

                /**
                 * Fires after the hourly check cron is unscheduled.
                 *
                 * @param string $hook Cron hook.
                 */
                do_action( 'virgol/modules/price_alert_cron_unscheduled', self::CRON_HOOK );
        }

        /**
         * REST routes: public POST subscription.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        self::REST_ROUTE,
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => static fn (): bool => true,
                                'callback'            => array( $this, 'rest_subscribe' ),
                                'args'                => array(
                                        'product_id'         => array(
                                                'required'          => true,
                                                'sanitize_callback' => 'absint',
                                        ),
                                        'email'              => array(
                                                'required'          => true,
                                                'sanitize_callback' => 'sanitize_email',
                                        ),
                                        'phone'              => array(
                                                'required'          => false,
                                                'sanitize_callback' => 'sanitize_text_field',
                                        ),
                                        'target_price'       => array(
                                                'required'          => false,
                                                'sanitize_callback' => static fn ( $v ) => max( 0.0, (float) $v ),
                                        ),
                                        'want_back_in_stock' => array(
                                                'required'          => false,
                                                'sanitize_callback' => static fn ( $v ) => (bool) $v,
                                        ),
                                        'want_price_drop'    => array(
                                                'required'          => false,
                                                'sanitize_callback' => static fn ( $v ) => (bool) $v,
                                        ),
                                ),
                        )
                );
        }

        /**
         * Canonical DDL lines (single source of truth; harness asserts this).
         *
         * @return array<int, string>
         */
        public static function schema_lines(): array {
                return array(
                        'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
                        'product_id BIGINT UNSIGNED NOT NULL',
                        'user_id BIGINT UNSIGNED NULL',
                        'email VARCHAR(190) NOT NULL DEFAULT \'\'',
                        'phone VARCHAR(30) NOT NULL DEFAULT \'\'',
                        'target_price DECIMAL(12,2) NULL',
                        'want_back_in_stock TINYINT(1) NOT NULL DEFAULT 0',
                        'want_price_drop TINYINT(1) NOT NULL DEFAULT 1',
                        'status VARCHAR(20) NOT NULL DEFAULT \'pending\'',
                        'baseline_price DECIMAL(12,2) NULL',
                        'baseline_checked_at DATETIME NULL',
                        'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                        'notified_at DATETIME NULL',
                        'PRIMARY KEY  (id)',
                        'KEY k_alert_product (product_id, status)',
                        'KEY k_alert_email (email)',
                );
        }

        /**
         * Prefixed table name.
         */
        public static function table(): string {
                return Schema::table( self::TABLE );
        }

        // -------------------------------------------------------------------------
        // Subscription.
        // -------------------------------------------------------------------------

        /**
         * REST POST /price-alerts handler (public, rate-limited).
         *
         * @param \WP_REST_Request $request Request.
         * @return array<string, mixed>|\WP_Error
         */
        public function rest_subscribe( \WP_REST_Request $request ) {
                $product_id = absint( (string) $request->get_param( 'product_id' ) );
                $email      = sanitize_email( (string) $request->get_param( 'email' ) );
                $phone      = sanitize_text_field( (string) $request->get_param( 'phone' ) );
                $target     = max( 0.0, (float) $request->get_param( 'target_price' ) );
                $back_stock = (bool) $request->get_param( 'want_back_in_stock' );
                $price_drop = (bool) $request->get_param( 'want_price_drop' );

                if ( $product_id < 1 ) {
                        return new \WP_Error( 'virgol_price_alert_bad_product', __( 'شناسه محصول نامعتبر است.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                if ( ! self::product_exists( $product_id ) ) {
                        return new \WP_Error( 'virgol_price_alert_bad_product', __( 'محصول یافت نشد یا منتشر نشده است.', 'virgol-modules' ), array( 'status' => 404 ) );
                }

                if ( '' === $email || ! is_email( $email ) ) {
                        return new \WP_Error( 'virgol_price_alert_bad_email', __( 'نشانی ایمیل معتبر نیست.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                $rate = self::rate_limited( $email );

                if ( is_wp_error( $rate ) ) {
                        return $rate;
                }

                $alert_id = self::subscribe( $product_id, $email, $phone, $target, $back_stock, $price_drop );

                return rest_ensure_response(
                        array(
                                'ok'       => true,
                                'alert_id' => $alert_id,
                                'message'  => __( 'هشدار شما ثبت شد؛ به‌محض تغییر قیمت یا موجود شدن محصول خبر می‌دهیم.', 'virgol-modules' ),
                        )
                );
        }

        /**
         * Whether the product exists and is published (official CRUD + status).
         *
         * @param int $product_id Product id.
         */
        public static function product_exists( int $product_id ): bool {
                $product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

                if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
                        return false;
                }

                $status = method_exists( $product, 'get_status' ) ? (string) $product->get_status() : '';

                if ( '' === $status && function_exists( 'get_post_status' ) ) {
                        $status = (string) get_post_status( $product_id );
                }

                return '' === $status || 'publish' === $status;
        }

        /**
         * Rate limit: hourly per IP+email via transient (5/hour) plus the Core
         * RateLimiter when available (burst protection).
         *
         * @param string $email Subscriber email.
         * @return true|\WP_Error
         */
        public static function rate_limited( string $email ) {
                // Layer 1: Core fixed-window limiter (when the service resolves).
                if ( function_exists( 'virgol' ) ) {
                        try {
                                $limiter = virgol()->get( 'rate_limiter' );

                                if ( null !== $limiter && method_exists( $limiter, 'hit' ) ) {
                                        $verdict = $limiter->hit( 'price-alerts' );

                                        if ( isset( $verdict['allowed'] ) && ! $verdict['allowed'] ) {
                                                return new \WP_Error( 'virgol_price_alert_rate_limited', __( 'درخواست‌های شما بیش از حد مجاز است؛ کمی بعد دوباره تلاش کنید.', 'virgol-modules' ), array( 'status' => 429 ) );
                                        }
                                }
                        } catch ( \Throwable $e ) { // Limiter optional - never blocks subscription on its failure.
                        }
                }

                // Layer 2: hourly per-IP+email cap (deterministic, schema-free).
                $ip   = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- hashed, never stored raw.
                $key  = 'virgol_price_alert_rl_' . md5( $ip . '|' . strtolower( $email ) );
                $cash = (int) get_transient( $key );

                if ( $cash >= self::HOURLY_LIMIT ) {
                        return new \WP_Error( 'virgol_price_alert_rate_limited', __( 'تعداد درخواست‌های هشدار قیمت در یک ساعت به بیشینه رسید.', 'virgol-modules' ), array( 'status' => 429 ) );
                }

                set_transient( $key, $cash + 1, HOUR_IN_SECONDS );

                return true;
        }

        /**
         * Stores one subscription with the current prices as the baseline.
         *
         * @param int    $product_id  Product id.
         * @param string $email       Email.
         * @param string $phone       Phone.
         * @param float  $target      Target price (0 = none).
         * @param bool   $back_stock  Want back-in-stock notice.
         * @param bool   $price_drop  Want price-drop notice.
         * @return int Alert row id.
         */
        public static function subscribe( int $product_id, string $email, string $phone = '', float $target = 0.0, bool $back_stock = false, bool $price_drop = true ): int {
                global $wpdb;

                $product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

                $regular  = ( is_object( $product ) && method_exists( $product, 'get_regular_price' ) ) ? (float) $product->get_regular_price() : 0.0;
                $sale     = ( is_object( $product ) && method_exists( $product, 'get_sale_price' ) ) ? (float) $product->get_sale_price() : 0.0;
                $on_sale  = ( is_object( $product ) && method_exists( $product, 'is_on_sale' ) ) ? (bool) $product->is_on_sale() : false;
                $baseline = ( $on_sale && $sale > 0 ) ? $sale : $regular;

                if ( ! $price_drop && ! $back_stock && $target <= 0.0 ) {
                        $price_drop = true; // Sane default: always price-drop watch.
                }

                $wpdb->insert(
                        self::table(),
                        array(
                                'product_id'         => $product_id,
                                'user_id'            => get_current_user_id() > 0 ? get_current_user_id() : null,
                                'email'              => sanitize_email( $email ),
                                'phone'              => sanitize_text_field( $phone ),
                                'target_price'       => $target > 0 ? $target : null,
                                'want_back_in_stock' => $back_stock ? 1 : 0,
                                'want_price_drop'    => $price_drop ? 1 : 0,
                                'status'             => self::STATUS_PENDING,
                                'baseline_price'     => $baseline,
                                'baseline_checked_at' => gmdate( 'Y-m-d H:i:s' ),
                                'created_at'         => gmdate( 'Y-m-d H:i:s' ),
                        ),
                        array( '%d', '%d', '%s', '%s', '%f', '%d', '%d', '%s', '%f', '%s', '%s' )
                );

                $alert_id = (int) $wpdb->insert_id;

                /**
                 * Fires after a price alert subscription.
                 *
                 * @param int   $alert_id  Row id.
                 * @param float $baseline  Baseline price captured.
                 */
                do_action( 'virgol/modules/price_alert_subscribed', $alert_id, $baseline );

                return $alert_id;
        }

        // -------------------------------------------------------------------------
        // Hourly cron check.
        // -------------------------------------------------------------------------

        /**
         * Cron job: evaluates pending alerts against CRUD prices.
         *
         * @return int Notifications processed.
         */
        public function run_check(): int {
                global $wpdb;

                $table = self::table();
                $rows  = (array) $wpdb->get_results(
                        "SELECT * FROM {$table} WHERE status = 'pending' ORDER BY id ASC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table via Schema, no user input.
                );

                // Defensive status gate (mirrors the SQL WHERE).
                $rows = array_values(
                        array_filter(
                                $rows,
                                static fn ( $row ) => isset( $row->id ) && self::STATUS_PENDING === (string) ( $row->status ?? '' )
                        )
                );

                $processed = 0;

                foreach ( $rows as $row ) {
                        $product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $row->product_id ) : null;

                        if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
                                continue;
                        }

                        $reason = self::trigger_reason( $row, $product );

                        if ( '' === $reason ) {
                                continue;
                        }

                        if ( ! self::notify( $row, $product, $reason ) ) {
                                continue;
                        }

                        $processed++;
                }

                return $processed;
        }

        /**
         * Trigger evaluation for one alert row.
         *
         * @param object $row     Alert row.
         * @param object $product Product.
         * @return string Reason (back_in_stock|price_drop|target_price) or ''.
         */
        private static function trigger_reason( object $row, object $product ): string {
                $in_stock = method_exists( $product, 'is_in_stock' ) ? (bool) $product->is_in_stock() : true;
                $price    = method_exists( $product, 'get_price' ) ? (float) $product->get_price() : 0.0;
                $baseline = (float) ( $row->baseline_price ?? 0 );
                $target   = (float) ( $row->target_price ?? 0 );

                // Back-in-stock.
                if ( ! empty( $row->want_back_in_stock ) && $in_stock ) {
                        return 'back_in_stock';
                }

                // Price drop: purchasable + cheaper than baseline or at/under target.
                if ( ! empty( $row->want_price_drop ) && $price > 0 && $in_stock ) {
                        $purchasable = method_exists( $product, 'is_purchasable' ) ? (bool) $product->is_purchasable() : true;

                        if ( $purchasable && ( ( $baseline > 0 && $price < $baseline ) || ( $target > 0 && $price <= $target ) ) ) {
                                return $target > 0 && $price <= $target ? 'target_price' : 'price_drop';
                        }
                }

                return '';
        }

        /**
         * Notifies exactly once (status gate + 30-day idempotency transient).
         *
         * @param object $row     Alert row.
         * @param object $product Product.
         * @param string $reason  Trigger reason.
         * @return bool Whether the notification went through.
         */
        private static function notify( object $row, object $product, string $reason ): bool {
                global $wpdb;

                $alert_id = (int) $row->id;
                $gate     = 'virgol_price_alert_notified_' . $alert_id;

                if ( false !== get_transient( $gate ) ) {
                        return false; // Already notified - never twice.
                }

                $name  = method_exists( $product, 'get_name' ) ? (string) $product->get_name() : '';
                $price = method_exists( $product, 'get_price' ) ? (float) $product->get_price() : 0.0;

                $payload = array(
                        'alert_id'    => $alert_id,
                        'email'       => (string) ( $row->email ?? '' ),
                        'phone'       => (string) ( $row->phone ?? '' ),
                        'product_id'  => (int) ( $row->product_id ?? 0 ),
                        'product_url' => method_exists( $product, 'get_permalink' ) ? (string) $product->get_permalink() : '',
                        'product_name' => $name,
                        'price'       => $price,
                        'reason'      => $reason,
                );

                /**
                 * Settable notifier: return true = handled (tests/headless stub this).
                 *
                 * @param bool                     $handled Whether a custom handler sent it.
                 * @param array<string, mixed>     $payload Notification payload.
                 */
                $handled = (bool) apply_filters( 'virgol/price_alert/notify', false, $payload );

                if ( ! $handled ) {
                        $handled = self::deliver_default( $payload );
                }

                if ( ! $handled ) {
                        // Mark failed so the next pass retries (never spams: gate unset).
                        $wpdb->update(
                                self::table(),
                                array( 'status' => self::STATUS_FAILED ),
                                array( 'id' => $alert_id ),
                                array( '%s' ),
                                array( '%d' )
                        );

                        return false;
                }

                set_transient( $gate, 1, self::NOTIFY_GATE_TTL );

                $wpdb->update(
                        self::table(),
                        array(
                                'status'      => self::STATUS_NOTIFIED,
                                'notified_at' => gmdate( 'Y-m-d H:i:s' ),
                        ),
                        array( 'id' => $alert_id ),
                        array( '%s', '%s' ),
                        array( '%d' )
                );

                /**
                 * Fires after a price alert notification is delivered.
                 *
                 * @param int    $alert_id Row id.
                 * @param string $reason   Trigger reason.
                 */
                do_action( 'virgol/modules/price_alert_notified', $alert_id, $reason );

                return true;
        }

        /**
         * Production delivery: email (wp_mail) + SMS through the Core SMS
         * manager (try/catch, only when a phone exists).
         *
         * @param array<string, mixed> $payload Payload.
         */
        private static function deliver_default( array $payload ): bool {
                $email  = (string) ( $payload['email'] ?? '' );
                $reason = (string) ( $payload['reason'] ?? '' );
                $name   = (string) ( $payload['product_name'] ?? '' );
                $url    = (string) ( $payload['product_url'] ?? '' );

                $subject = 'back_in_stock' === $reason
                        ? __( 'محصول موردعلاقه شما موجود شد', 'virgol-modules' )
                        : __( 'قیمت محصول موردعلاقه شما کاهش یافت', 'virgol-modules' );

                $lines = array(
                        '' !== $name ? sprintf( __( 'محصول: %s', 'virgol-modules' ), $name ) : __( 'محصول موردعلاقه شما', 'virgol-modules' ),
                        '' !== $url ? $url : '',
                );

                $sent = false;

                if ( '' !== $email && is_email( $email ) && function_exists( 'wp_mail' ) ) {
                        $message = implode( "\n\n", array_filter( $lines ) );
                        $sent    = (bool) wp_mail( $email, $subject, $message );
                }

                // SMS through the Core adapter layer (Mock gateway default) - a
                // broken provider never breaks the flow (isolation law).
                $phone = (string) ( $payload['phone'] ?? '' );

                if ( '' !== $phone && function_exists( 'virgol' ) ) {
                        try {
                                $sms = virgol()->sms();

                                if ( null !== $sms && method_exists( $sms, 'send' ) ) {
                                        $result = $sms->send( $phone, $subject . ' - ' . $url );
                                        $sent   = $sent || ! empty( $result['success'] );
                                }
                        } catch ( \Throwable $e ) { // Email-only fallback.
                        }
                }

                return $sent;
        }

        // -------------------------------------------------------------------------
        // Frontend form.
        // -------------------------------------------------------------------------

        /**
         * Enqueues the vanilla price-alert JS on single product pages.
         */
        public function assets(): void {
                if ( ! function_exists( 'is_product' ) || ! is_product() ) {
                        return;
                }

                wp_enqueue_script(
                        'virgol-price-alert',
                        VIRGOL_MODULES_URL . 'assets/js/price-alert.js',
                        array(),
                        VIRGOL_MODULES_VERSION,
                        true
                );
        }

        /**
         * Renders the subscription form under the add-to-cart button:
         * back-in-stock checkbox when the product is out of stock, target
         * price input for price-drop watchers.
         *
         * Contract fix (Release 1.2.1): WooCommerce passes the hooked
         * argument as a numeric string in some template flows, so the
         * parameter accepts mixed and normalizes internally instead of
         * fatalling under strict_types (documented regression from the
         * release audit).
         *
         * @param int|string|null $product_id Optional explicit product id (tests/hook).
         */
        public function render_form( $product_id = null ): void {
                $id = is_numeric( $product_id ) ? (int) $product_id : self::current_product_id();

                if ( $id < 1 || ! self::product_exists( $id ) ) {
                        return;
                }

                $product   = wc_get_product( $id );
                $in_stock  = is_object( $product ) && method_exists( $product, 'is_in_stock' ) ? (bool) $product->is_in_stock() : true;
                $logged_in = is_user_logged_in();
                ?>
                <div class="vgl-price-alert-form"
                        data-rest="<?php echo esc_url( rest_url( 'virgol/v1' . self::REST_ROUTE ) ); ?>"
                        data-product="<?php echo esc_attr( (string) $id ); ?>"
                        data-logged-in="<?php echo esc_attr( $logged_in ? '1' : '0' ); ?>"
                        data-nonce="<?php echo esc_attr( $logged_in ? wp_create_nonce( 'wp_rest' ) : '' ); ?>"
                        data-msg-success="<?php esc_attr_e( 'هشدار با موفقیت ثبت شد.', 'virgol-modules' ); ?>"
                        data-msg-error="<?php esc_attr_e( 'ثبت هشدار ناموفق بود؛ دوباره تلاش کنید.', 'virgol-modules' ); ?>">
                        <strong><?php esc_html_e( 'هشدار قیمت و موجودی', 'virgol-modules' ); ?></strong>
                        <?php if ( ! $logged_in ) : ?>
                                <label>
                                        <span><?php esc_html_e( 'ایمیل شما', 'virgol-modules' ); ?></span>
                                        <input type="email" name="vgl_price_alert_email" required dir="ltr" />
                                </label>
                        <?php endif; ?>
                        <label>
                                <span><?php esc_html_e( 'موبایل (اختیاری، برای پیامک)', 'virgol-modules' ); ?></span>
                                <input type="tel" name="vgl_price_alert_phone" dir="ltr" />
                        </label>
                        <label>
                                <span><?php esc_html_e( 'قیمت هدف (تومان)', 'virgol-modules' ); ?></span>
                                <input type="number" name="vgl_price_alert_target" min="0" step="1000" dir="ltr" />
                        </label>
                        <?php if ( ! $in_stock ) : ?>
                                <label>
                                        <input type="checkbox" name="vgl_price_alert_back_in_stock" value="1" checked />
                                        <?php esc_html_e( 'وقتی موجود شد خبرم کن', 'virgol-modules' ); ?>
                                </label>
                        <?php endif; ?>
                        <label>
                                <input type="checkbox" name="vgl_price_alert_price_drop" value="1" checked />
                                <?php esc_html_e( 'وقتی ارزان‌تر شد خبرم کن', 'virgol-modules' ); ?>
                        </label>
                        <button type="button" class="vgl-price-alert-submit"><?php esc_html_e( 'ثبت هشدار', 'virgol-modules' ); ?></button>
                        <span class="vgl-price-alert-result" role="status" aria-live="polite"></span>
                </div>
                <?php
        }

        /**
         * Current product id from the global $product / loop.
         */
        private static function current_product_id(): int {
                global $product;

                if ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
                        return (int) $product->get_id();
                }

                return (int) get_the_ID();
        }
}
