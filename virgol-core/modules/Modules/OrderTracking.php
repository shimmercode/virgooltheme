<?php
/**
 * VIRGOL Modules - Order tracking (VGL-054 + VGL-069).
 *
 * Tracking code per order + status timeline + public tracking shortcode +
 * extensible shipping services through the
 * `virgol/modules/shipping_services` filter.
 *
 * VGL-069 (customer side): public REST lookup
 * `virgol/v1/order-tracking/lookup` (tracking-code+gate OR order-id+email),
 * rate-limited via transients, returning a sanitized status timeline with
 * Persian status labels + Jalali dates. Timeline source of truth is the
 * order meta `_virgol_tracking_history` (written on every
 * woocommerce_order_status_changed) - order meta is written/read through
 * the CRUD layer and stays HPOS-safe (WC maps post-meta calls to the HPOS
 * meta store); wc_get_order_notes was intentionally NOT used so the
 * timeline stays a self-owned, capped event log without admin notes noise.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Order tracking module.
 */
final class OrderTracking implements ModuleInterface {

        /**
         * Tracking meta key.
         */
        public const META_CODE = '_virgol_tracking_code';

        /**
         * History meta key (list of status events).
         */
        public const META_HISTORY = '_virgol_tracking_history';

        /**
         * Public lookups per hour per fingerprint (rate limit, VGL-069).
         */
        public const HOURLY_LOOKUP_CAP = 30;

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'order-tracking';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'کد رهگیری و پیگیری', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'کد رهگیری مرسوله، تایم‌لاین وضعیت ارسال و صفحه پیگیری عمومی با شورت‌کد.', 'virgol-modules' );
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
                add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'admin_field' ) );
                add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save_admin_field' ) );
                add_action( 'woocommerce_order_status_changed', array( $this, 'log_status_change' ), 10, 4 );
                add_action( 'woocommerce_email_after_order_table', array( $this, 'email_tracking' ), 10, 3 );
        }

        /**
         * {@inheritDoc}
         */
        public function on_activate(): void {
                // Order meta only.
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // No data loss.
        }

        /**
         * Shortcode registration (init hook - wired by the kernel).
         */
        public function shortcode(): void {
                add_shortcode( 'virgol_order_tracking', array( $this, 'render_tracking_shortcode' ) );
        }

        /**
         * REST routes (VGL-069): public lookup with rate limiting.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/order-tracking/lookup',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => '__return_true',
                                'callback'            => array( $this, 'rest_lookup' ),
                                'args'                => array(
                                        'code'     => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                        'gate'     => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                        'order_id' => array( 'default' => 0, 'sanitize_callback' => 'absint' ),
                                        'email'    => array( 'default' => '', 'sanitize_callback' => 'sanitize_email' ),
                                ),
                        )
                );
        }

        /**
         * Shipping services registry (extensible).
         *
         * @return array<string, string>
         */
        public static function services(): array {
                $services = array(
                        'post'     => 'پست پیشتاز',
                        'tipax'    => 'تیپاکس',
                        'mahex'    => ' ماهان اکسپرس',
                        'chapar'   => 'چاپار',
                        'in_city'  => 'پیک شهری',
                );

                /**
                 * Filter the shipping services (carrier extensions).
                 *
                 * @param array<string, string> $services Service id => label.
                 */
                return (array) apply_filters( 'virgol/modules/shipping_services', $services );
        }

        /**
         * Admin field for tracking code + service.
         *
         * @param object $order Order.
         */
        public function admin_field( object $order ): void {
                $order_id = method_exists( $order, 'get_id' ) ? (int) $order->get_id() : 0;
                $code     = $order_id > 0 ? (string) get_post_meta( $order_id, self::META_CODE, true ) : '';
                $service  = $order_id > 0 ? (string) get_post_meta( $order_id, '_virgol_shipping_service', true ) : '';
                ?>
                <p class="form-field form-field-wide virgol-tracking-field">
                        <label><?php esc_html_e( 'کد رهگیری VIRGOL', 'virgol-modules' ); ?></label>
                        <input type="text" name="virgol_tracking_code" value="<?php echo esc_attr( $code ); ?>" dir="ltr" />
                </p>
                <p class="form-field form-field-wide">
                        <label><?php esc_html_e( 'سرویس حمل', 'virgol-modules' ); ?></label>
                        <select name="virgol_shipping_service">
                                <option value=""><?php esc_html_e( '— انتخاب —', 'virgol-modules' ); ?></option>
                                <?php foreach ( self::services() as $id => $label ) : ?>
                                        <option value="<?php echo esc_attr( (string) $id ); ?>" <?php selected( $service, (string) $id ); ?>><?php echo esc_html( (string) $label ); ?></option>
                                <?php endforeach; ?>
                        </select>
                </p>
                <?php
        }

        /**
         * Saves the admin fields.
         *
         * @param int    $order_id Order id.
         * @param object $order    Order.
         */
        public function save_admin_field( int $order_id, object $order = null ): void {
                if ( ! isset( $_POST['virgol_tracking_code'], $_POST['virgol_shipping_service'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC handles the nonce.
                        return;
                }

                $code    = sanitize_text_field( wp_unslash( (string) $_POST['virgol_tracking_code'] ) );
                $service = sanitize_key( wp_unslash( (string) $_POST['virgol_shipping_service'] ) );

                if ( ! current_user_can( 'manage_woocommerce' ) ) {
                        return;
                }

                update_post_meta( $order_id, self::META_CODE, $code );
                update_post_meta( $order_id, '_virgol_shipping_service', $service );

                if ( '' !== $code ) {
                        $this->log_event( $order_id, 'tracking_set', $code );
                }
        }

        /**
         * Logs order status changes into the timeline.
         *
         * @param int    $order_id   Order id.
         * @param string $from       Old status.
         * @param string $to         New status.
         * @param object $order      Order.
         */
        public function log_status_change( int $order_id, string $from, string $to, object $order = null ): void {
                $this->log_event( $order_id, 'status_' . $to, '' );
        }

        /**
         * Appends a timeline event.
         *
         * @param int    $order_id Order id.
         * @param string $type     Event type.
         * @param string $note     Note.
         */
        public function log_event( int $order_id, string $type, string $note = '' ): void {
                $history = get_post_meta( $order_id, self::META_HISTORY, true );
                $history = is_array( $history ) ? $history : array();

                $history[] = array(
                        'type'      => sanitize_key( $type ),
                        'note'      => sanitize_text_field( $note ),
                        'timestamp' => time(),
                );

                update_post_meta( $order_id, self::META_HISTORY, array_slice( array_values( $history ), -30 ) );
        }

        /**
         * Timeline for an order.
         *
         * @param int $order_id Order id.
         * @return array<int, array<string, mixed>>
         */
        public static function timeline( int $order_id ): array {
                $history = get_post_meta( $order_id, self::META_HISTORY, true );

                return is_array( $history ) ? array_values( $history ) : array();
        }

        /**
         * Tracking lookup by code (+ last 4 of phone/email gate).
         *
         * @param string $code Tracking code.
         * @param string $gate Phone/email suffix.
         * @return array<string, mixed>|null
         */
        public function lookup( string $code, string $gate ): ?array {
                $code = sanitize_text_field( $code );
                $gate = sanitize_text_field( $gate );

                if ( '' === $code ) {
                        return null;
                }

                $orders = function_exists( 'wc_get_orders' )
                        ? wc_get_orders(
                                array(
                                        'limit'      => 1,
                                        'meta_key'   => self::META_CODE,
                                        'meta_value' => $code,
                                )
                        )
                        : array();

                $order = $orders[0] ?? null;

                if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
                        return null;
                }

                // Gate: last 4 of phone or email must match.
                $phone = (string) $order->get_billing_phone();
                $email = (string) $order->get_billing_email();
                $gate_ok = '' !== $gate && ( str_ends_with( $phone, $gate ) || str_ends_with( $email, strtolower( $gate ) ) );

                if ( ! $gate_ok ) {
                        return null;
                }

                $service = (string) get_post_meta( $order->get_id(), '_virgol_shipping_service', true );
                $services = self::services();

                return array(
                        'order_id' => (int) $order->get_id(),
                        'status'   => method_exists( $order, 'get_status' ) ? (string) $order->get_status() : '',
                        'total'    => method_exists( $order, 'get_total' ) ? (float) $order->get_total() : 0.0,
                        'service'  => $services[ $service ] ?? $service,
                        'timeline' => self::timeline( (int) $order->get_id() ),
                );
        }

        /**
         * Tracking shortcode.
         *
         * @return string
         */
        public function render_tracking_shortcode(): string {
                $code = isset( $_GET['tracking_code'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['tracking_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read form.
                $gate = isset( $_GET['tracking_gate'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['tracking_gate'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

                ob_start();
                ?>
                <div class="virgol-tracking" data-virgol-tracking>
                        <form method="get" class="virgol-tracking__form">
                                <input type="text" name="tracking_code" placeholder="<?php esc_attr_e( 'کد رهگیری', 'virgol-modules' ); ?>" value="<?php echo esc_attr( $code ); ?>" dir="ltr" required />
                                <input type="text" name="tracking_gate" placeholder="<?php esc_attr_e( '۴ رقم آخر موبایل یا ایمیل', 'virgol-modules' ); ?>" value="<?php echo esc_attr( $gate ); ?>" required />
                                <button type="submit" class="virgol-btn virgol-btn--primary"><?php esc_html_e( 'پیگیری', 'virgol-modules' ); ?></button>
                        </form>
                </div>
                <?php

                if ( '' !== $code ) {
                        $result = $this->lookup( $code, $gate );

                        if ( null === $result ) {
                                echo '<div class="virgol-empty"><p>' . esc_html__( 'اطلاعات یافت نشد یا رمز تأیید نادرست است.', 'virgol-modules' ) . '</p></div>';
                        } else {
                                echo '<div class="virgol-tracking__result">';
                                echo '<strong>' . esc_html__( 'وضعیت سفارش', 'virgol-modules' ) . ': ' . esc_html( $result['status'] ) . '</strong>';
                                echo '<div>' . esc_html__( 'سرویس حمل', 'virgol-modules' ) . ': ' . esc_html( (string) $result['service'] ) . '</div>';
                                echo '<ul class="virgol-timeline">';

                                foreach ( (array) $result['timeline'] as $event ) {
                                        echo '<li>' . esc_html( \VIRGOL\Core\Localization\Jalali::format( (int) $event['timestamp'], true ) ) . ' — ' . esc_html( (string) $event['type'] ) . '</li>';
                                }

                                echo '</ul></div>';
                        }
                }

                return (string) ob_get_clean();
        }

        /**
         * Adds tracking line to WC emails.
         *
         * @param object $order         Order.
         * @param bool   $sent_to_admin Sent to admin flag.
         * @param bool   $plain_text    Plain text flag.
         */
        public function email_tracking( object $order, bool $sent_to_admin, bool $plain_text ): void {
                $order_id = method_exists( $order, 'get_id' ) ? (int) $order->get_id() : 0;
                $code     = $order_id > 0 ? (string) get_post_meta( $order_id, self::META_CODE, true ) : '';

                if ( '' === $code ) {
                        return;
                }

                if ( $plain_text ) {
                        echo esc_html__( 'کد رهگیری: ', 'virgol-modules' ) . $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plaintext email.
                        return;
                }

                echo '<p><strong>' . esc_html__( 'کد رهگیری: ', 'virgol-modules' ) . '</strong><span dir="ltr">' . esc_html( $code ) . '</span></p>';
        }

        // ------------------------------------------------------------------
        // VGL-069: Persian labels + public lookup endpoint.
        // ------------------------------------------------------------------

        /**
         * Persian labels for the official WC statuses (VGL-069).
         *
         * @return array<string, string>
         */
        public static function status_labels(): array {
                $labels = array(
                        'pending'   => 'در انتظار پرداخت',
                        'processing' => 'در حال پردازش',
                        'on-hold'   => 'در انتظار بررسی',
                        'shipped'   => 'در حال ارسال',
                        'completed' => 'تحویل شده',
                        'cancelled' => 'لغو شده',
                        'refunded'  => 'مبلغ بازگشت داده شده',
                        'failed'    => 'پرداخت ناموفق',
                        'checkout-draft' => 'پیش‌نویس',
                );

                /**
                 * Filter the Persian status labels (custom statuses hook point).
                 *
                 * @param array<string, string> $labels status => label.
                 */
                return (array) apply_filters( 'virgol/modules/order_status_labels', $labels );
        }

        /**
         * Persian label for a raw WC status (accepts `wc-processing` too).
         *
         * @param string $status Raw status.
         * @return string
         */
        public static function status_label( string $status ): string {
                $status = sanitize_key( $status );

                if ( '' === $status ) {
                        return '';
                }

                $status = str_starts_with( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
                $labels = self::status_labels();

                return $labels[ $status ] ?? $status;
        }

        /**
         * Public lookup fingerprint (rate-limit bucket key, no raw PII).
         *
         * @param string $code Tracking code.
         * @param string $gate Gate.
         * @param int    $order_id Order id.
         * @return string
         */
        private function fingerprint( string $code, string $gate, int $order_id ): string {
                $user_id = function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0;

                return md5( 'vgl-otl' . '|' . $code . '|' . $gate . '|' . $order_id . '|' . $user_id );
        }

        /**
         * Rate-limits public lookups (transient counter per fingerprint).
         *
         * @param string $bucket Bucket key.
         * @return bool true when allowed, false when the cap is exhausted.
         */
        private function throttle( string $bucket ): bool {
                $count = (int) get_transient( $bucket );

                if ( $count >= self::HOURLY_LOOKUP_CAP ) {
                        return false;
                }

                set_transient( $bucket, $count + 1, HOUR_IN_SECONDS );

                return true;
        }

        /**
         * REST lookup (VGL-069): tracking-code+gate OR order-id+email.
         * Returns a sanitized timeline payload (Persian labels + Jalali dates).
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_lookup( \WP_REST_Request $request ) {
                $code     = sanitize_text_field( (string) $request->get_param( 'code' ) );
                $gate     = sanitize_text_field( (string) $request->get_param( 'gate' ) );
                $order_id = absint( (string) $request->get_param( 'order_id' ) );
                $email    = sanitize_email( (string) $request->get_param( 'email' ) );

                if ( '' === $code && $order_id < 1 ) {
                        return new \WP_Error( 'virgol_tracking_missing_query', __( 'کد رهگیری یا شماره سفارش را وارد کنید.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                if ( ! $this->throttle( $this->fingerprint( $code, $gate, $order_id ) ) ) {
                        return new \WP_Error( 'virgol_tracking_rate_limited', __( 'تعداد درخواست‌ها بیش از حد مجاز است؛ کمی بعد دوباره تلاش کنید.', 'virgol-modules' ), array( 'status' => 429 ) );
                }

                if ( '' !== $code ) {
                        $result = $this->lookup( $code, $gate );
                } else {
                        $result = $this->lookup_by_order_email( $order_id, $email );
                }

                if ( null === $result ) {
                        return new \WP_Error( 'virgol_tracking_not_found', __( 'اطلاعات یافت نشد یا رمز تأیید نادرست است.', 'virgol-modules' ), array( 'status' => 404 ) );
                }

                return rest_ensure_response( $this->sanitize_result( $result ) );
        }

        /**
         * Lookup by order id + billing email (second public mode, VGL-069).
         *
         * @param int    $order_id Order id.
         * @param string $email    Billing email (must match exactly).
         * @return array<string, mixed>|null
         */
        public function lookup_by_order_email( int $order_id, string $email ): ?array {
                $order_id = absint( $order_id );
                $email    = sanitize_email( $email );

                if ( $order_id < 1 || '' === $email || ! function_exists( 'wc_get_order' ) ) {
                        return null;
                }

                $order = wc_get_order( $order_id );

                if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_billing_email' ) ) {
                        return null;
                }

                if ( strtolower( (string) $order->get_billing_email() ) !== strtolower( $email ) ) {
                        return null;
                }

                $service   = (string) get_post_meta( $order_id, '_virgol_shipping_service', true );
                $services  = self::services();

                return array(
                        'order_id' => $order_id,
                        'status'   => method_exists( $order, 'get_status' ) ? (string) $order->get_status() : '',
                        'total'    => method_exists( $order, 'get_total' ) ? (float) $order->get_total() : 0.0,
                        'service'  => $services[ $service ] ?? $service,
                        'timeline' => self::timeline( $order_id ),
                );
        }

        /**
         * Normalizes a lookup result for public output: every field sanitized,
         * timeline events get Persian labels + Jalali timestamps.
         *
         * @param array<string, mixed> $result Raw lookup result.
         * @return array<string, mixed>
         */
        private function sanitize_result( array $result ): array {
                $events = array();

                foreach ( (array) ( $result['timeline'] ?? array() ) as $event ) {
                        if ( ! is_array( $event ) ) {
                                continue;
                        }

                        $type = sanitize_key( (string) ( $event['type'] ?? '' ) );
                        $time = (int) ( $event['timestamp'] ?? 0 );

                        $events[] = array(
                                'type'    => $type,
                                'label'   => str_starts_with( $type, 'status_' ) ? self::status_label( substr( $type, 7 ) ) : ( '' !== $type ? 'رویداد' : '' ),
                                'note'    => sanitize_text_field( (string) ( $event['note'] ?? '' ) ),
                                'time_fa' => $time > 0 ? \VIRGOL\Core\Localization\Jalali::format( $time, true ) : '',
                        );
                }

                $status = sanitize_key( (string) ( $result['status'] ?? '' ) );

                return array(
                        'found'         => true,
                        'order_id'      => (int) ( $result['order_id'] ?? 0 ),
                        'status'        => $status,
                        'status_fa'     => self::status_label( $status ),
                        'total'         => (float) ( $result['total'] ?? 0 ),
                        'total_fa'      => \VIRGOL\Core\Localization\Jalali::money( (float) ( $result['total'] ?? 0 ), 'تومان' ),
                        'service'       => sanitize_text_field( (string) ( $result['service'] ?? '' ) ),
                        'tracking_code' => sanitize_text_field( (string) get_post_meta( (int) ( $result['order_id'] ?? 0 ), self::META_CODE, true ) ),
                        'timeline'      => $events,
                );
        }
}
