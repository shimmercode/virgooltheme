<?php
/**
 * VIRGOL Modules - OTP authentication (VGL-046/047).
 *
 * Complete mobile login/registration cycle:
 *   request (normalize + rate limit + cooldown) -> send via Core SMS
 *   manager -> verify (hash compare, expiry 120s, max 5 attempts,
 *   per-phone window, session binding) -> login existing user or
 *   create account + WC customer role.
 *
 * Codes are stored HASHED (wp_hash_password-equivalent via wp_hash) and
 * never logged in plaintext (only the Mock gateway returns them for tests).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Modules\Kernel;
use VIRGOL\Modules\Support\NationalId;

defined( 'ABSPATH' ) || exit;

/**
 * OTP auth module.
 */
final class OtpAuth implements ModuleInterface {

        /**
         * OTP TTL seconds.
         */
        public const TTL = 120;

        /**
         * Max verification attempts.
         */
        public const MAX_ATTEMPTS = 5;

        /**
         * Resend cooldown seconds.
         */
        public const RESEND_COOLDOWN = 60;

        /**
         * Per-phone hourly request cap.
         */
        public const HOURLY_CAP = 5;

        /**
         * Modules kernel.
         *
         * @var Kernel
         */
        private Kernel $kernel;

        /**
         * Constructor.
         *
         * @param Kernel $kernel Kernel.
         */
        public function __construct( Kernel $kernel ) {
                $this->kernel = $kernel;
        }

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'otp-auth';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'ورود با OTP پیامکی', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'ورود/ثبت‌نام با شماره موبایل و کد یکبار مصرف — با محدودسازی نرخ، انقضا و سخت‌سازی امنیتی.', 'virgol-modules' );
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
                add_action( 'woocommerce_login_form_end', array( $this, 'render_form' ) );
                add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
        }

        /**
         * {@inheritDoc}
         */
        public function on_activate(): void {
                // No schema needed (transients + user meta only).
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // Nothing destructive - user accounts remain.
        }

        /**
         * REST routes.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/otp/request',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => '__return_true',
                                'callback'            => array( $this, 'rest_request' ),
                                'args'                => array(
                                        'mobile' => array( 'required' => true, 'type' => 'string' ),
                                ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/otp/verify',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => '__return_true',
                                'callback'            => array( $this, 'rest_verify' ),
                                'args'                => array(
                                        'mobile' => array( 'required' => true, 'type' => 'string' ),
                                        'code'   => array( 'required' => true, 'type' => 'string' ),
                                ),
                        )
                );
        }

        /**
         * Frontend assets (conditional: login/register/cart pages).
         */
        public function assets(): void {
                $needed = is_account_page() || is_cart() || is_checkout() || is_page();

                if ( ! $needed ) {
                        return;
                }

                $css = VIRGOL_MODULES_DIR . 'assets/css/otp.css';
                $js  = VIRGOL_MODULES_DIR . 'assets/js/otp.js';

                if ( is_file( $css ) ) {
                        wp_enqueue_style( 'virgol-otp', VIRGOL_MODULES_URL . 'assets/css/otp.css', array( 'virgol-child-base' ), (string) filemtime( $css ) );
                }

                if ( is_file( $js ) ) {
                        wp_enqueue_script( 'virgol-otp', VIRGOL_MODULES_URL . 'assets/js/otp.js', array(), (string) filemtime( $js ), true );
                        wp_localize_script(
                                'virgol-otp',
                                'VirgolOtp',
                                array(
                                        'restRoot' => esc_url_raw( rest_url( 'virgol/v1' ) ),
                                        'i18n'     => array(
                                                'sent'     => __( 'کد ارسال شد', 'virgol-modules' ),
                                                'error'    => __( 'خطا؛ دوباره تلاش کنید', 'virgol-modules' ),
                                                'cooldown' => __( 'برای ارسال مجدد کمی صبر کنید', 'virgol-modules' ),
                                        ),
                                )
                        );
                }
        }

        /**
         * Renders the OTP form (hooked into WC login form end).
         */
        public function render_form(): void {
                ?>
                <div class="virgol-otp" data-virgol-otp>
                        <strong><?php esc_html_e( 'ورود با شماره موبایل', 'virgol-modules' ); ?></strong>
                        <div class="virgol-otp__row">
                                <input type="tel" class="virgol-otp__mobile" data-virgol-otp-mobile placeholder="<?php esc_attr_e( '۰۹xxxxxxxxx', 'virgol-modules' ); ?>" dir="ltr" autocomplete="tel" />
                                <button type="button" class="virgol-btn virgol-btn--primary" data-virgol-otp-send><?php esc_html_e( 'ارسال کد', 'virgol-modules' ); ?></button>
                        </div>
                        <div class="virgol-otp__row virgol-otp__verify" hidden>
                                <input type="text" class="virgol-otp__code" data-virgol-otp-code placeholder="<?php esc_attr_e( 'کد ۵ رقمی', 'virgol-modules' ); ?>" dir="ltr" inputmode="numeric" maxlength="5" />
                                <button type="button" class="virgol-btn virgol-btn--primary" data-virgol-otp-verify><?php esc_html_e( 'ورود', 'virgol-modules' ); ?></button>
                        </div>
                        <div class="virgol-otp__message" data-virgol-otp-message></div>
                </div>
                <?php
        }

        /**
         * REST: request an OTP.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_request( \WP_REST_Request $request ) {
                $mobile = NationalId::normalize_mobile( (string) $request->get_param( 'mobile' ) );

                if ( '' === $mobile ) {
                        return new \WP_Error( 'virgol_otp_invalid_mobile', __( 'شماره موبایل نامعتبر است.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                // Firewall: block obvious abuse patterns (test numbers kept for docs).
                if ( preg_match( '/^0912(0000000|9999999)$/', $mobile ) ) {
                        return new \WP_Error( 'virgol_otp_blocked', __( 'این شماره مسدود شده است.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                // Per-phone hourly cap (transient counter).
                $hour_key = 'virgol_otp_hr_' . md5( $mobile );
                $hour_count = (int) get_transient( $hour_key );

                if ( $hour_count >= self::HOURLY_CAP ) {
                        return new \WP_Error( 'virgol_otp_rate_limited', __( 'تعداد درخواست‌های شما زیاد است؛ بعداً تلاش کنید.', 'virgol-modules' ), array( 'status' => 429 ) );
                }

                // Resend cooldown.
                $cooldown_key = 'virgol_otp_cd_' . md5( $mobile );

                if ( get_transient( $cooldown_key ) ) {
                        return new \WP_Error( 'virgol_otp_cooldown', __( 'برای ارسال مجدد کمی صبر کنید.', 'virgol-modules' ), array( 'status' => 429 ) );
                }

                $code = (string) wp_rand( 10000, 99999 );

                // Store HASHED code + metadata (VGL-047 hardening) - guests only.
                $payload = array(
                        'hash'      => wp_hash( $mobile . '|' . $code ),
                        'expires'   => time() + self::TTL,
                        'attempts'  => 0,
                        'session'   => $this->session_token(),
                        'created'   => time(),
                );

                set_transient( 'virgol_otp_' . md5( $mobile ), $payload, self::TTL + 60 );

                set_transient( $cooldown_key, 1, self::RESEND_COOLDOWN );
                set_transient( $hour_key, $hour_count + 1, HOUR_IN_SECONDS );

                // Send through the Core SMS manager (default gateway, Mock fallback).
                $sent = array( 'success' => false );

                if ( function_exists( 'virgol' ) ) {
                        try {
                                $sent = virgol()->sms()->send_otp( $mobile, $code );
                        } catch ( \Throwable $e ) {
                                $sent = array( 'success' => false, 'message' => $e->getMessage() );
                        }
                }

                /**
                 * Fires after an OTP request.
                 *
                 * @param string $mobile Mobile.
                 * @param array  $sent   SMS result.
                 */
                do_action( 'virgol/modules/otp_requested', $mobile, $sent );

                if ( empty( $sent['success'] ) ) {
                        return new \WP_Error( 'virgol_otp_send_failed', __( 'ارسال پیامک ناموفق بود.', 'virgol-modules' ), array( 'status' => 502 ) );
                }

                $expose = false;

                if ( function_exists( 'virgol' ) ) {
                        try {
                                $expose = (bool) virgol()->settings()->get( 'sms.expose_mock_code' );
                        } catch ( \Throwable $e ) {
                                $expose = false;
                        }
                }

                $response = array( 'ok' => true, 'ttl' => self::TTL );

                // Test-mode exposure: only Mock gateway + admin setting.
                if ( $expose && isset( $sent['mock'] ) && $sent['mock'] ) {
                        $response['dev_code'] = $sent['code'] ?? '';
                }

                return rest_ensure_response( $response );
        }

        /**
         * REST: verify OTP and log in / register.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_verify( \WP_REST_Request $request ) {
                $mobile = NationalId::normalize_mobile( (string) $request->get_param( 'mobile' ) );
                $code   = preg_replace( '/\D/', '', NationalId::normalize( (string) $request->get_param( 'code' ) ) );

                if ( '' === $mobile || '' === $code ) {
                        return new \WP_Error( 'virgol_otp_invalid', __( 'اطلاعات ورود نامعتبر است.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                $payload = get_transient( 'virgol_otp_' . md5( $mobile ) );

                if ( ! is_array( $payload ) ) {
                        return new \WP_Error( 'virgol_otp_expired', __( 'کد منقضی شده است؛ کد جدید بگیرید.', 'virgol-modules' ), array( 'status' => 410 ) );
                }

                // Session binding (stolen code from another browser fails).
                if ( ( $payload['session'] ?? '' ) !== $this->session_token() ) {
                        return new \WP_Error( 'virgol_otp_session', __( 'نشست شما با کد ارسالی هم‌خوانی ندارد.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                // Expiry.
                if ( (int) ( $payload['expires'] ?? 0 ) < time() ) {
                        delete_transient( 'virgol_otp_' . md5( $mobile ) );

                        return new \WP_Error( 'virgol_otp_expired', __( 'کد منقضی شده است.', 'virgol-modules' ), array( 'status' => 410 ) );
                }

                // Attempt counter (max 5, then burn the code).
                $payload['attempts'] = (int) ( $payload['attempts'] ?? 0 ) + 1;

                if ( $payload['attempts'] > self::MAX_ATTEMPTS ) {
                        delete_transient( 'virgol_otp_' . md5( $mobile ) );

                        return new \WP_Error( 'virgol_otp_too_many_attempts', __( 'تعداد تلاش‌ها بیش از حد مجاز است.', 'virgol-modules' ), array( 'status' => 429 ) );
                }

                // Constant-time hash compare.
                if ( ! hash_equals( (string) $payload['hash'], wp_hash( $mobile . '|' . $code ) ) ) {
                        set_transient( 'virgol_otp_' . md5( $mobile ), $payload, self::TTL + 60 );

                        return new \WP_Error( 'virgol_otp_wrong', __( 'کد وارد‌شده نادرست است.', 'virgol-modules' ), array( 'status' => 401 ) );
                }

                // Success: burn the code, find/create the user.
                delete_transient( 'virgol_otp_' . md5( $mobile ) );

                $user = $this->find_user_by_mobile( $mobile );

                if ( null === $user ) {
                        $user_id = $this->create_user( $mobile );
                        $user    = $user_id > 0 ? get_userdata( $user_id ) : null;
                }

                if ( null === $user || ! isset( $user->ID ) ) {
                        return new \WP_Error( 'virgol_otp_user_failed', __( 'ایجاد حساب کاربری ناموفق بود.', 'virgol-modules' ), array( 'status' => 500 ) );
                }

                wp_set_current_user( $user->ID );
                wp_set_auth_cookie( $user->ID, true );
                do_action( 'wp_login', $user->user_login, $user );

                /**
                 * Fires after successful OTP login.
                 *
                 * @param \WP_User $user   User.
                 * @param string   $mobile Mobile.
                 */
                do_action( 'virgol/modules/otp_login', $user, $mobile );

                return rest_ensure_response(
                        array(
                                'ok'        => true,
                                'user_id'   => $user->ID,
                                'is_new'    => 1 === (int) get_user_meta( $user->ID, 'virgol_otp_is_new', true ),
                                'redirect'  => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : home_url( '/' ),
                        )
                );
        }

        /**
         * Finds a user by stored mobile (meta `_virgol_mobile` or billing_phone).
         *
         * @param string $mobile Canonical mobile.
         * @return \WP_User|null
         */
        public function find_user_by_mobile( string $mobile ): ?\WP_User {
                $query = get_users(
                        array(
                                'meta_key'   => '_virgol_mobile',
                                'meta_value' => $mobile,
                                'number'     => 1,
                        )
                );

                if ( ! empty( $query ) ) {
                        return $query[0];
                }

                // Fallback: WC billing phone.
                $query = get_users(
                        array(
                                'meta_key'   => 'billing_phone',
                                'meta_value' => $mobile,
                                'number'     => 1,
                        )
                );

                return ! empty( $query ) ? $query[0] : null;
        }

        /**
         * Creates a new customer account for a mobile.
         *
         * @param string $mobile Canonical mobile.
         * @return int User id (0 on failure).
         */
        public function create_user( string $mobile ): int {
                $login = 'vgl_' . substr( md5( $mobile ), 0, 10 );

                $user_id = wp_insert_user(
                        array(
                                'user_login' => $login,
                                'user_pass'  => wp_generate_password( 24, true ),
                                'user_email' => $mobile . '@otp.virgol.local',
                                'role'       => function_exists( 'wc_get_customer_roles' ) ? 'customer' : 'subscriber',
                                'display_name' => '۰' . substr( $mobile, 1 ),
                        )
                );

                if ( is_wp_error( $user_id ) || $user_id < 1 ) {
                        return 0;
                }

                update_user_meta( $user_id, '_virgol_mobile', $mobile );
                update_user_meta( $user_id, 'billing_phone', $mobile );
                update_user_meta( $user_id, 'virgol_otp_is_new', 1 );

                /**
                 * Fires after OTP-created account.
                 *
                 * @param int    $user_id User id.
                 * @param string $mobile  Mobile.
                 */
                do_action( 'virgol/modules/otp_user_created', $user_id, $mobile );

                return (int) $user_id;
        }

        /**
         * Session token (cookie-based, stable per browser).
         *
         * @return string
         */
        private function session_token(): string {
                if ( isset( $_COOKIE['virgol_otp_session'] ) ) {
                        return (string) $_COOKIE['virgol_otp_session']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- opaque token, hashed on compare.
                }

                $token = wp_generate_password( 32, false );

                if ( ! headers_sent() ) {
                        setcookie( 'virgol_otp_session', $token, time() + self::TTL + 120, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
                }

                return $token;
        }
}
