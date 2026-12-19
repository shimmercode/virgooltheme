<?php
/**
 * VIRGOL Modules - Persian customer dashboard (VGL-068).
 *
 * `میزکار من`: an account endpoint (`virgol-dashboard`) plus the
 * `[virgol_customer_dashboard]` shortcode that aggregate the customer
 * view in one place: latest orders (WC CRUD, HPOS-safe), wallet balance
 * (Wallet module API only), loyalty points (Loyalty module API only)
 * and in-app notifications (user meta).
 *
 * Isolation law: every cross-module widget is guarded by
 * `CustomerDashboard::module_active()` so the dashboard never fatals
 * when Wallet/Loyalty are inactive or absent.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Customer dashboard module.
 */
final class CustomerDashboard implements ModuleInterface {

        /**
         * Notifications user meta (array of notes).
         */
        public const META_NOTIFICATIONS = 'virgol_notifications';

        /**
         * Maximum stored notifications per user.
         */
        public const MAX_NOTIFICATIONS = 20;

        /**
         * Account endpoint slug.
         */
        public const ENDPOINT = 'virgol-dashboard';

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'customer-dashboard';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'میزکار مشتری', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'میزکار فارسی مشتری: سفارش‌های اخیر، موجودی کیف پول، امتیاز باشگاه، اعلان‌ها و دانلودها — با تاریخ شمسی.', 'virgol-modules' );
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
                add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'render_account_page' ) );
                add_action( 'init', array( $this, 'register_endpoint' ) );
        }

        /**
         * {@inheritDoc}
         */
        public function on_activate(): void {
                // User-meta based - no schema.
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // Notifications are user data - never deleted.
        }

        /**
         * Registers the rewrite endpoint for `my-account/virgol-dashboard`
         * (official WooCommerce account-endpoint pattern: add_rewrite_endpoint
         * + menu filter + `woocommerce_account_<endpoint>_endpoint` action).
         */
        public function register_endpoint(): void {
                if ( function_exists( 'add_rewrite_endpoint' ) ) {
                        add_rewrite_endpoint( self::ENDPOINT, EP_PAGES );
                }
        }

        /**
         * Shortcode registration (init hook - wired by the kernel).
         */
        public function shortcodes(): void {
                add_shortcode( 'virgol_customer_dashboard', array( $this, 'render_shortcode' ) );
        }

        /**
         * Whether a sibling module is registered AND active.
         * Never fatals - absence/inactive both mean "hide the widget".
         *
         * @param string $module_id Module id.
         */
        public static function module_active( string $module_id ): bool {
                if ( ! function_exists( 'virgol' ) ) {
                        return false;
                }

                try {
                        return virgol()->modules()->is_active( $module_id );
                } catch ( \Throwable $e ) {
                        return false;
                }
        }

        // ------------------------------------------------------------------
        // Notifications API (consumed by other modules: Warranty, ...).
        // ------------------------------------------------------------------

        /**
         * Pushes a notification into the user inbox (newest first, capped).
         *
         * @param int   $user_id User.
         * @param array $note    {text: string, url?: string, time?: int}.
         * @return bool
         */
        public static function push_notification( int $user_id, array $note ): bool {
                $user_id = absint( $user_id );

                if ( $user_id < 1 || empty( $note['text'] ) ) {
                        return false;
                }

                $clean = array(
                        'text' => sanitize_text_field( (string) $note['text'] ),
                        'time' => isset( $note['time'] ) ? (int) $note['time'] : time(),
                        'url'  => isset( $note['url'] ) ? esc_url_raw( (string) $note['url'] ) : '',
                );

                $notes = self::notifications( $user_id, self::MAX_NOTIFICATIONS );
                array_unshift( $notes, $clean );

                return (bool) update_user_meta( $user_id, self::META_NOTIFICATIONS, array_slice( array_values( $notes ), 0, self::MAX_NOTIFICATIONS ) );
        }

        /**
         * Notifications of a user (newest first).
         *
         * @param int $user_id User.
         * @param int $limit   Limit.
         * @return array<int, array<string, mixed>>
         */
        public static function notifications( int $user_id, int $limit = 10 ): array {
                $raw = get_user_meta( $user_id, self::META_NOTIFICATIONS, true );
                $raw = is_array( $raw ) ? $raw : array();

                $out = array();

                foreach ( $raw as $note ) {
                        if ( ! is_array( $note ) || empty( $note['text'] ) ) {
                                continue;
                        }

                        $out[] = array(
                                'text' => sanitize_text_field( (string) $note['text'] ),
                                'time' => (int) ( $note['time'] ?? 0 ),
                                'url'  => (string) ( $note['url'] ?? '' ),
                        );
                }

                return array_slice( $out, 0, max( 1, $limit ) );
        }

        // ------------------------------------------------------------------
        // Account menu + pages.
        // ------------------------------------------------------------------

        /**
         * Account menu item (`میزکار من` right after the WP dashboard entry).
         *
         * @param array<string, string> $items Items.
         * @return array<string, string>
         */
        public function account_item( array $items ): array {
                $out = array();

                foreach ( $items as $key => $label ) {
                        $out[ $key ] = $label;

                        if ( 'dashboard' === $key ) {
                                $out[ self::ENDPOINT ] = __( 'میزکار من', 'virgol-modules' );
                        }
                }

                if ( ! isset( $out[ self::ENDPOINT ] ) ) {
                        $out[ self::ENDPOINT ] = __( 'میزکار من', 'virgol-modules' );
                }

                return $out;
        }

        /**
         * Account endpoint page.
         */
        public function render_account_page(): void {
                echo wp_kses_post( $this->render( get_current_user_id() ) );
        }

        /**
         * Shortcode: renders for logged-in users; guests get a login notice.
         *
         * @return string
         */
        public function render_shortcode(): string {
                $user_id = get_current_user_id();

                if ( $user_id < 1 || ! is_user_logged_in() ) {
                        return '<div class="virgol-dashboard virgol-dashboard--guest"><p>' .
                                esc_html__( 'برای مشاهده میزکار خود باید وارد حساب کاربری شوید.', 'virgol-modules' ) .
                                ' <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' .
                                esc_html__( 'ورود / ثبت‌نام', 'virgol-modules' ) .
                                '</a></p></div>';
                }

                return $this->render( $user_id );
        }

        /**
         * Renders the full dashboard (pure HTML string; escaping inside).
         *
         * @param int $user_id User.
         * @return string
         */
        private function render( int $user_id ): string {
                $html = '<div class="virgol-dashboard" data-virgol-dashboard>';

                $html .= $this->render_orders( $user_id );
                $html .= $this->render_wallet( $user_id );
                $html .= $this->render_loyalty( $user_id );
                $html .= $this->render_notifications( $user_id );

                $html .= '</div>';

                /**
                 * Filter the assembled dashboard HTML (extra widgets hook point).
                 *
                 * @param string $html    Dashboard markup.
                 * @param int    $user_id Customer.
                 */
                return (string) apply_filters( 'virgol/modules/customer_dashboard_html', $html, $user_id );
        }

        /**
         * Latest orders of the customer (WC CRUD - HPOS-safe access through
         * wc_get_orders / wc_get_order only, never direct order tables).
         *
         * @param int $user_id User.
         * @return string
         */
        private function render_orders( int $user_id ): string {
                $orders = function_exists( 'wc_get_orders' )
                        ? wc_get_orders(
                                array(
                                        'customer' => $user_id,
                                        'limit'    => 5,
                                )
                        )
                        : array();

                $out = '<div class="virgol-dashboard__section virgol-dashboard__orders">';
                $out .= '<h3>' . esc_html__( 'سفارش‌های اخیر', 'virgol-modules' ) . '</h3>';

                if ( empty( $orders ) ) {
                        $out .= '<p class="virgol-empty">' . esc_html__( 'هنوز سفارشی ثبت نکرده‌اید.', 'virgol-modules' ) . '</p>';
                        $out .= '</div>';

                        return $out;
                }

                $out .= '<table class="virgol-orders-table"><thead><tr>'
                        . '<th>' . esc_html__( 'شماره', 'virgol-modules' ) . '</th>'
                        . '<th>' . esc_html__( 'وضعیت', 'virgol-modules' ) . '</th>'
                        . '<th>' . esc_html__( 'مبلغ', 'virgol-modules' ) . '</th>'
                        . '<th>' . esc_html__( 'تاریخ', 'virgol-modules' ) . '</th>'
                        . '</tr></thead><tbody>';

                foreach ( (array) $orders as $order ) {
                        if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
                                continue;
                        }

                        $status    = method_exists( $order, 'get_status' ) ? (string) $order->get_status() : '';
                        $total     = method_exists( $order, 'get_total' ) ? (float) $order->get_total() : 0.0;
                        $created   = method_exists( $order, 'get_date_created' ) ? $order->get_date_created() : null;
                        $timestamp = ( null !== $created && is_object( $created ) && method_exists( $created, 'getTimestamp' ) ) ? (int) $created->getTimestamp() : 0;

                        $out .= '<tr class="virgol-order-row">';
                        $out .= '<td>' . esc_html( virgol_fa_number( (string) $order->get_id() ) ) . '</td>';
                        $out .= '<td>' . esc_html( class_exists( OrderTracking::class ) ? OrderTracking::status_label( $status ) : $status ) . '</td>';
                        $out .= '<td>' . esc_html( \VIRGOL\Core\Localization\Jalali::money( $total, 'تومان' ) ) . '</td>';
                        $out .= '<td>' . ( $timestamp > 0 ? esc_html( \VIRGOL\Core\Localization\Jalali::format( $timestamp ) ) : '—' ) . '</td>';
                        $out .= '</tr>';
                }

                $out .= '</tbody></table></div>';

                return $out;
        }

        /**
         * Wallet widget - only through the Wallet module PUBLIC API
         * (Wallet::balance), never its ledger table. Hidden entirely when
         * the wallet module is inactive/absent.
         *
         * @param int $user_id User.
         * @return string
         */
        private function render_wallet( int $user_id ): string {
                if ( ! self::module_active( 'wallet' ) || ! class_exists( Wallet::class ) || ! method_exists( Wallet::class, 'balance' ) ) {
                        return '';
                }

                $balance = Wallet::balance( $user_id );

                return '<div class="virgol-dashboard__section virgol-dashboard__wallet">'
                        . '<h3>' . esc_html__( 'کیف پول', 'virgol-modules' ) . '</h3>'
                        . '<div class="virgol-card virgol-wallet-balance"><span>' . esc_html__( 'موجودی فعلی', 'virgol-modules' ) . '</span>'
                        . '<strong>' . esc_html( \VIRGOL\Core\Localization\Jalali::money( $balance, 'تومان' ) ) . '</strong></div>'
                        . '<a class="virgol-btn" href="' . esc_url( wc_get_account_endpoint_url( 'virgol-wallet' ) ) . '">' . esc_html__( 'گردش حساب کیف پول', 'virgol-modules' ) . '</a>'
                        . '</div>';
        }

        /**
         * Loyalty widget - only through the Loyalty module PUBLIC API
         * (Loyalty::points / tier meta). Hidden when inactive/absent.
         *
         * @param int $user_id User.
         * @return string
         */
        private function render_loyalty( int $user_id ): string {
                if ( ! self::module_active( 'loyalty' ) || ! class_exists( Loyalty::class ) || ! method_exists( Loyalty::class, 'points' ) ) {
                        return '';
                }

                $points = Loyalty::points( $user_id );
                $tier   = (string) get_user_meta( $user_id, Loyalty::META_TIER, true );

                return '<div class="virgol-dashboard__section virgol-dashboard__loyalty">'
                        . '<h3>' . esc_html__( 'باشگاه مشتریان', 'virgol-modules' ) . '</h3>'
                        . '<div>' . esc_html__( 'امتیاز شما', 'virgol-modules' ) . ': <b>' . esc_html( virgol_fa_number( (string) $points ) ) . '</b></div>'
                        . '<div>' . esc_html__( 'سطح', 'virgol-modules' ) . ': <b>' . esc_html( '' !== $tier ? $tier : 'bronze' ) . '</b></div>'
                        . '<a class="virgol-btn" href="' . esc_url( wc_get_account_endpoint_url( 'virgol-club' ) ) . '">' . esc_html__( 'مشاهده باشگاه', 'virgol-modules' ) . '</a>'
                        . '</div>';
        }

        /**
         * Notifications widget.
         *
         * @param int $user_id User.
         * @return string
         */
        private function render_notifications( int $user_id ): string {
                $notes = self::notifications( $user_id, 8 );

                $out = '<div class="virgol-dashboard__section virgol-dashboard__notifications">';
                $out .= '<h3>' . esc_html__( 'اعلان‌ها', 'virgol-modules' ) . '</h3>';

                if ( empty( $notes ) ) {
                        $out .= '<p class="virgol-empty">' . esc_html__( 'اعلان تازه‌ای ندارید.', 'virgol-modules' ) . '</p>';
                        $out .= '</div>';

                        return $out;
                }

                $out .= '<ul class="virgol-notifications">';

                foreach ( $notes as $note ) {
                        $out .= '<li class="virgol-notification">';

                        if ( '' !== $note['url'] ) {
                                $out .= '<a href="' . esc_url( $note['url'] ) . '">' . esc_html( $note['text'] ) . '</a>';
                        } else {
                                $out .= esc_html( $note['text'] );
                        }

                        if ( $note['time'] > 0 ) {
                                $out .= ' <span class="virgol-notification__time">' . esc_html( \VIRGOL\Core\Localization\Jalali::format( $note['time'] ) ) . '</span>';
                        }

                        $out .= '</li>';
                }

                $out .= '</ul></div>';

                return $out;
        }
}
