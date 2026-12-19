<?php
/**
 * VIRGOL Modules - Account security / self-service sessions (VGL-072).
 *
 * Persian `امنیت حساب` page inside my-account: the current user's active
 * sessions/devices through the official WP core session API
 * (WP_Session_Tokens: wp_get_all_sessions / wp_destroy_all_other_sessions),
 * marked with the CURRENT device and Jalali last-login dates, plus a
 * self-service password change that re-verifies the current password with
 * wp_check_password before wp_set_password.
 *
 * REST: `GET /account/sessions` (own), `POST /account/sessions/destroy-others`
 * (own, nonce + capability), `POST /account/password` (own, nonce,
 * current-password proof). All strings user-facing Persian.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Account security module.
 */
final class AccountSecurity implements ModuleInterface {

        /**
         * Minimum accepted password length.
         */
        public const MIN_PASSWORD_LENGTH = 8;

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'account-security';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'امنیت حساب', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'مدیریت نشست‌ها و دستگاه‌های فعال، خروج از سایر دستگاه‌ها و تغییر رمز عبور از میزکار مشتری.', 'virgol-modules' );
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
                add_action( 'woocommerce_account_security_endpoint', array( $this, 'render_account_page' ) );
                add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
                add_action( 'init', array( $this, 'register_endpoint' ) );
        }

        /**
         * {@inheritDoc}
         */
        public function on_activate(): void {
                // WP core session tokens - no schema.
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // Session data belongs to WP core - untouched.
        }

        /**
         * Rewrite endpoint for `my-account/security`.
         */
        public function register_endpoint(): void {
                if ( function_exists( 'add_rewrite_endpoint' ) ) {
                        add_rewrite_endpoint( 'security', EP_PAGES );
                }
        }

        /**
         * Frontend asset.
         */
        public function assets(): void {
                $js = VIRGOL_MODULES_DIR . 'assets/js/account-security.js';

                if ( ! file_exists( $js ) || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
                        return;
                }

                wp_enqueue_script( 'virgol-account-security', VIRGOL_MODULES_URL . 'assets/js/account-security.js', array(), (string) filemtime( $js ), true );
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
                        '/account/sessions',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => 'is_user_logged_in',
                                'callback'            => array( $this, 'rest_sessions' ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/account/sessions/destroy-others',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => 'is_user_logged_in',
                                'callback'            => array( $this, 'rest_destroy_others' ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/account/password',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => 'is_user_logged_in',
                                'callback'            => array( $this, 'rest_password' ),
                                'args'                => array(
                                        'current_password' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
                                        'new_password'     => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
                                ),
                        )
                );
        }

        /**
         * Verifies the REST nonce for state-changing self-service routes
         * (X-WP-Nonce header in production, `nonce` body/query param fallback).
         *
         * @param \WP_REST_Request $request Request.
         * @return bool
         */
        private function verify_nonce( \WP_REST_Request $request ): bool {
                $nonce = '';

                if ( method_exists( $request, 'get_header' ) ) {
                        $nonce = (string) $request->get_header( 'X-WP-Nonce' );
                }

                if ( '' === $nonce ) {
                        $nonce = (string) $request->get_param( 'nonce' );
                }

                if ( '' === $nonce ) {
                        return false;
                }

                return (bool) wp_verify_nonce( $nonce, 'wp_rest' );
        }

        /**
         * REST: sessions/devices of the CURRENT user.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_sessions( \WP_REST_Request $request ) {
                if ( ! $this->verify_nonce( $request ) ) {
                        return new \WP_Error( 'virgol_account_bad_nonce', __( 'نشست نامعتبر است؛ صفحه را دوباره بارگذاری کنید.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                return rest_ensure_response(
                        array(
                                'sessions'     => $this->sessions_payload(),
                                'current_token' => function_exists( 'wp_get_session_token' ) ? (string) wp_get_session_token() : '',
                        )
                );
        }

        /**
         * REST: destroy every session except the current device.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_destroy_others( \WP_REST_Request $request ) {
                if ( ! current_user_can( 'read' ) ) {
                        return new \WP_Error( 'virgol_account_forbidden', __( 'دسترسی مجاز نیست.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                if ( ! $this->verify_nonce( $request ) ) {
                        return new \WP_Error( 'virgol_account_bad_nonce', __( 'نشست نامعتبر است؛ صفحه را دوباره بارگذاری کنید.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                if ( ! function_exists( 'wp_destroy_all_other_sessions' ) ) {
                        return new \WP_Error( 'virgol_account_sessions_unavailable', __( 'مدیریت نشست در این نصب در دسترس نیست.', 'virgol-modules' ), array( 'status' => 503 ) );
                }

                $before = $this->sessions_payload();

                wp_destroy_all_other_sessions();

                $after = $this->sessions_payload();

                /**
                 * Fires after the user destroys their other sessions.
                 *
                 * @param int $user_id  User.
                 * @param int $destroyed Number of destroyed sessions.
                 */
                do_action( 'virgol/modules/account_sessions_destroyed', get_current_user_id(), max( 0, count( $before ) - count( $after ) ) );

                return rest_ensure_response(
                        array(
                                'ok'        => true,
                                'destroyed' => max( 0, count( $before ) - count( $after ) ),
                                'sessions'  => $after,
                        )
                );
        }

        /**
         * REST: self-service password change (current password proof).
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_password( \WP_REST_Request $request ) {
                if ( ! $this->verify_nonce( $request ) ) {
                        return new \WP_Error( 'virgol_account_bad_nonce', __( 'نشست نامعتبر است؛ صفحه را دوباره بارگذاری کنید.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                $user     = wp_get_current_user();
                $user_id  = is_object( $user ) ? (int) ( $user->ID ?? get_current_user_id() ) : get_current_user_id();
                $current  = (string) $request->get_param( 'current_password' );
                $new      = (string) $request->get_param( 'new_password' );

                if ( $user_id < 1 ) {
                        return new \WP_Error( 'virgol_account_login_required', __( 'برای تغییر رمز باید وارد حساب شوید.', 'virgol-modules' ), array( 'status' => 401 ) );
                }

                if ( '' === $current || '' === $new ) {
                        return new \WP_Error( 'virgol_account_missing_password', __( 'رمز فعلی و رمز جدید را وارد کنید.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                if ( mb_strlen( $new ) < self::MIN_PASSWORD_LENGTH ) {
                        return new \WP_Error(
                                'virgol_account_weak_password',
                                sprintf( __( 'رمز جدید باید حداقل %s نویسه باشد.', 'virgol-modules' ), virgol_fa_number( (string) self::MIN_PASSWORD_LENGTH ) ),
                                array( 'status' => 400 )
                        );
                }

                if ( $new === $current ) {
                        return new \WP_Error( 'virgol_account_same_password', __( 'رمز جدید نباید با رمز فعلی یکسان باشد.', 'virgol-modules' ), array( 'status' => 400 ) );
                }

                // Current-password proof through the official checker.
                $hash = (string) ( isset( $user->user_pass ) ? $user->user_pass : '' );

                if ( ! function_exists( 'wp_check_password' ) || ! wp_check_password( $current, $hash, $user_id ) ) {
                        return new \WP_Error( 'virgol_account_wrong_password', __( 'رمز عبور فعلی نادرست است.', 'virgol-modules' ), array( 'status' => 403 ) );
                }

                if ( ! function_exists( 'wp_set_password' ) ) {
                        return new \WP_Error( 'virgol_account_set_unavailable', __( 'تغییر رمز در این نصب در دسترس نیست.', 'virgol-modules' ), array( 'status' => 503 ) );
                }

                wp_set_password( $new, $user_id );

                /**
                 * Fires after a self-service password change.
                 *
                 * @param int $user_id User.
                 */
                do_action( 'virgol/modules/account_password_changed', $user_id );

                return rest_ensure_response(
                        array(
                                'ok'      => true,
                                'message' => __( 'رمز عبور با موفقیت تغییر کرد؛ برای ادامه دوباره وارد شوید.', 'virgol-modules' ),
                        )
                );
        }

        // ------------------------------------------------------------------
        // Sessions payload.
        // ------------------------------------------------------------------

        /**
         * Sanitized session/device list of the current user (official
         * WP_Session_Tokens API only).
         *
         * @return array<int, array<string, mixed>>
         */
        private function sessions_payload(): array {
                if ( ! function_exists( 'wp_get_all_sessions' ) ) {
                        return array();
                }

                $current_token = function_exists( 'wp_get_session_token' ) ? (string) wp_get_session_token() : '';
                $out           = array();

                foreach ( (array) wp_get_all_sessions() as $session ) {
                        if ( ! is_array( $session ) ) {
                                continue;
                        }

                        $token = (string) ( $session['token'] ?? '' );
                        $login = (int) ( $session['login'] ?? 0 );

                        $out[] = array(
                                'token'      => $token,
                                'manager'    => sanitize_text_field( (string) ( $session['manager'] ?? '' ) ),
                                'ip'         => sanitize_text_field( (string) ( $session['ip'] ?? '' ) ),
                                'ua'         => sanitize_text_field( (string) ( $session['ua'] ?? '' ) ),
                                'login_fa'   => $login > 0 ? \VIRGOL\Core\Localization\Jalali::format( $login, true ) : '',
                                'is_current' => '' !== $current_token && $token === $current_token,
                        );
                }

                return $out;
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

                        if ( 'customer-logout' === $key ) {
                                $out['security'] = __( 'امنیت حساب', 'virgol-modules' );
                        }
                }

                if ( ! isset( $out['security'] ) ) {
                        $out['security'] = __( 'امنیت حساب', 'virgol-modules' );
                }

                return $out;
        }

        /**
         * Account page: device/session list + password form.
         */
        public function render_account_page(): void {
                $sessions = $this->sessions_payload();
                $rest     = function_exists( 'rest_url' ) ? rest_url( 'virgol/v1/account' ) : '/wp-json/virgol/v1/account';
                $nonce    = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'wp_rest' ) : '';

                echo '<div class="virgol-security-page" data-rest="' . esc_url( $rest ) . '" data-nonce="' . esc_attr( $nonce ) . '">';

                echo '<h3>' . esc_html__( 'دستگاه‌ها و نشست‌های فعال', 'virgol-modules' ) . '</h3>';

                if ( empty( $sessions ) ) {
                        echo '<p class="virgol-empty">' . esc_html__( 'نشستی برای نمایش وجود ندارد.', 'virgol-modules' ) . '</p>';
                } else {
                        echo '<ul class="virgol-sessions">';

                        foreach ( $sessions as $session ) {
                                $cls = ! empty( $session['is_current'] ) ? ' virgol-session--current' : '';

                                echo '<li class="virgol-session' . esc_attr( $cls ) . '">';
                                echo '<strong>' . esc_html( ! empty( $session['is_current'] ) ? __( 'این دستگاه', 'virgol-modules' ) : __( 'دستگاه دیگر', 'virgol-modules' ) ) . '</strong> ';
                                echo '<span class="virgol-session__manager">' . esc_html( '' !== $session['manager'] ? $session['manager'] : '—' ) . '</span> ';
                                echo '<span class="virgol-session__ua" dir="ltr">' . esc_html( '' !== $session['ua'] ? $session['ua'] : '—' ) . '</span> ';

                                if ( '' !== $session['ip'] ) {
                                        echo '<span class="virgol-session__ip" dir="ltr">' . esc_html( $session['ip'] ) . '</span> ';
                                }

                                if ( '' !== $session['login_fa'] ) {
                                        echo '<span class="virgol-session__login">' . esc_html__( 'آخرین ورود', 'virgol-modules' ) . ': ' . esc_html( $session['login_fa'] ) . '</span>';
                                }

                                echo '</li>';
                        }

                        echo '</ul>';
                }

                echo '<button type="button" class="vgl-sec-btn vgl-sec-btn--destroy" data-action="destroy-others">';
                echo esc_html__( 'خروج از سایر دستگاه‌ها', 'virgol-modules' );
                echo '</button>';

                echo '<h3>' . esc_html__( 'تغییر رمز عبور', 'virgol-modules' ) . '</h3>';
                echo '<div class="vgl-sec-password">';
                echo '<input type="password" class="vgl-sec-current" name="virgol_current_password" placeholder="' . esc_attr__( 'رمز عبور فعلی', 'virgol-modules' ) . '" autocomplete="current-password" />';
                echo '<input type="password" class="vgl-sec-new" name="virgol_new_password" placeholder="' . esc_attr__( 'رمز عبور جدید', 'virgol-modules' ) . '" autocomplete="new-password" />';
                echo '<button type="button" class="vgl-sec-btn vgl-sec-btn--password" data-action="password">';
                echo esc_html__( 'تغییر رمز', 'virgol-modules' );
                echo '</button>';
                echo '</div>';

                echo '</div>';
        }
}
