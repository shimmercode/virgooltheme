<?php
/**
 * VIRGOL Modules - Loyalty points + tiers + referral (VGL-058/059).
 *
 * Points: earned on paid orders (configurable rate per 10k Toman),
 * redeemable into an official WC_Coupon through REST. Tiers: bronze/
 * silver/gold from lifetime spend. Referral: per-user code, credit on the
 * referred user's first paid order.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Modules\Support\NationalId;

defined( 'ABSPATH' ) || exit;

/**
 * Loyalty + referral module.
 */
final class Loyalty implements ModuleInterface {

        /**
         * Points user meta.
         */
        public const META_POINTS = '_virgol_loyalty_points';

        /**
         * Tier user meta.
         */
        public const META_TIER = '_virgol_loyalty_tier';

        /**
         * Referral code meta.
         */
        public const META_REF_CODE = '_virgol_referral_code';

        /**
         * Referrer user id meta.
         */
        public const META_REFERRER = '_virgol_referrer';

        /**
         * Lifetime spend meta.
         */
        public const META_SPEND = '_virgol_lifetime_spend';

        /**
         * Tier thresholds (Toman).
         *
         * @return array<string, int>
         */
        public static function tiers(): array {
                /**
                 * Filter the tier thresholds (Toman).
                 *
                 * @param array<string, int> $tiers Tier => threshold.
                 */
                return (array) apply_filters(
                        'virgol/modules/loyalty_tiers',
                        array(
                                'bronze'  => 0,
                                'silver'  => 30000000,
                                'gold'    => 100000000,
                                'platinum' => 250000000,
                        )
                );
        }

        /**
         * Points earning rate (points per 10k Toman).
         *
         * @return int
         */
        public static function rate(): int {
                return (int) apply_filters( 'virgol/modules/loyalty_rate', 1 );
        }

        /**
         * Referral reward (Toman credited to the referrer).
         *
         * @return float
         */
        public static function referral_reward(): float {
                return (float) apply_filters( 'virgol/modules/referral_reward', 100000 );
        }

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'loyalty';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'باشگاه مشتریان', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'امتیاز وفاداری روی سفارش‌های پرداخت‌شده، تبدیل امتیاز به کوپن رسمی، سطح‌بندی مشتری و کد معرفی.', 'virgol-modules' );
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

                // Points + tier + referral on paid orders (official status hooks).
                add_action( 'woocommerce_order_status_processing', array( $this, 'award_order' ), 20 );
                add_action( 'woocommerce_order_status_completed', array( $this, 'award_order' ), 20 );

                // Referral capture (URL ?ref=CODE stores the referrer).
                add_action( 'init', array( $this, 'capture_referral' ) );

                // Account endpoint rewrite (EP_PAGES contract - same fix as the
                // other account modules; without it my-account/virgol-club 404s).
                add_action( 'init', array( $this, 'register_endpoint' ), 5 );

                add_filter( 'woocommerce_account_menu_items', array( $this, 'account_item' ) );
                add_action( 'woocommerce_account_virgol-club_endpoint', array( $this, 'render_account_page' ) );

                // Referral code param on registration URLs (my-account lost password flow safe).
                add_action( 'user_register', array( $this, 'assign_referrer' ), 10, 1 );
        }

        /**
         * Registers the `virgol-club` my-account rewrite endpoint.
         */
        public function register_endpoint(): void {
                if ( function_exists( 'add_rewrite_endpoint' ) ) {
                        add_rewrite_endpoint( 'virgol-club', EP_PAGES );
                }
        }

        /**
         * {@inheritDoc}
         */
        public function on_activate(): void {
                // User-meta based.
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // Points remain (no data loss).
        }

        /**
         * REST routes: redeem points into a coupon.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/loyalty/redeem',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => 'is_user_logged_in',
                                'callback'            => array( $this, 'rest_redeem' ),
                                'args'                => array(
                                        'points' => array( 'required' => true, 'sanitize_callback' => static fn ( $v ) => max( 1, (int) $v ) ),
                                ),
                        )
                );
        }

        /**
         * Awards points + spend + tier + referral on paid orders.
         *
         * @param int $order_id Order id.
         */
        public function award_order( int $order_id ): void {
                $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

                if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_customer_id' ) ) {
                        return;
                }

                $user_id = (int) $order->get_customer_id();

                if ( $user_id < 1 ) {
                        return;
                }

                // Idempotency per order.
                $awarded = get_post_meta( $order_id, '_virgol_loyalty_awarded', true );

                if ( $awarded ) {
                        return;
                }

                $total = (float) $order->get_total();
                $points = (int) floor( $total / 10000 ) * self::rate();

                if ( $points > 0 ) {
                        $current = (int) get_user_meta( $user_id, self::META_POINTS, true );
                        update_user_meta( $user_id, self::META_POINTS, $current + $points );
                }

                // Lifetime spend + tier.
                $spend = (float) get_user_meta( $user_id, self::META_SPEND, true ) + $total;
                update_user_meta( $user_id, self::META_SPEND, (string) $spend );
                update_user_meta( $user_id, self::META_TIER, self::tier_for_spend( $spend ) );

                // Referral reward on the first paid order of the referred user.
                $referrer = (int) get_user_meta( $user_id, self::META_REFERRER, true );

                if ( $referrer > 0 && ! get_post_meta( $order_id, '_virgol_referral_paid', true ) ) {
                        // Reward lands in the wallet when the wallet module is active.
                        $wallet_active = class_exists( Wallet::class )
                                && function_exists( 'virgol' )
                                && virgol()->modules()->is_active( 'wallet' );

                        if ( $wallet_active ) {
                                Wallet::credit( $referrer, self::referral_reward(), 'referral', $order_id, __( 'پاداش معرفی دوست', 'virgol-modules' ) );
                                update_post_meta( $order_id, '_virgol_referral_paid', 1 );
                        }
                }

                update_post_meta( $order_id, '_virgol_loyalty_awarded', 1 );

                /**
                 * Fires after loyalty award.
                 *
                 * @param int $user_id  User.
                 * @param int $points   Points earned.
                 * @param int $order_id Order id.
                 */
                do_action( 'virgol/modules/loyalty_awarded', $user_id, $points, $order_id );
        }

        /**
         * Tier for a lifetime spend.
         *
         * @param float $spend Spend.
         * @return string
         */
        public static function tier_for_spend( float $spend ): string {
                $best = 'bronze';

                foreach ( self::tiers() as $tier => $threshold ) {
                        if ( $spend >= $threshold ) {
                                $best = (string) $tier;
                        }
                }

                return $best;
        }

        /**
         * Points balance.
         *
         * @param int $user_id User.
         */
        public static function points( int $user_id ): int {
                return (int) get_user_meta( $user_id, self::META_POINTS, true );
        }

        /**
         * Generates/returns the referral code of a user.
         *
         * @param int $user_id User.
         * @return string
         */
        public static function referral_code( int $user_id ): string {
                $code = (string) get_user_meta( $user_id, self::META_REF_CODE, true );

                if ( '' !== $code ) {
                        return $code;
                }

                $code = 'VGL' . strtoupper( substr( md5( 'ref' . $user_id . wp_salt( 'nonce' ) ), 0, 6 ) );

                update_user_meta( $user_id, self::META_REF_CODE, $code );

                return $code;
        }

        /**
         * Captures ?ref=CODE into a session-free cookie (30 days).
         */
        public function capture_referral(): void {
                if ( empty( $_GET['ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public marketing link.
                        return;
                }

                $code = sanitize_text_field( wp_unslash( (string) $_GET['ref'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

                if ( '' === $code || isset( $_COOKIE['virgol_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        return;
                }

                setcookie( 'virgol_ref', $code, time() + 30 * DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
        }

        /**
         * Assigns the referrer to a newly registered user.
         *
         * @param int $user_id New user id.
         */
        public function assign_referrer( int $user_id ): void {
                $code = isset( $_COOKIE['virgol_ref'] ) ? sanitize_text_field( (string) $_COOKIE['virgol_ref'] ) : '';

                if ( '' === $code ) {
                        return;
                }

                $query = get_users(
                        array(
                                'meta_key'   => self::META_REF_CODE,
                                'meta_value' => $code,
                                'number'     => 1,
                                'fields'     => 'ID',
                        )
                );

                $referrer = (int) ( $query[0] ?? 0 );

                if ( $referrer > 0 && $referrer !== $user_id ) {
                        update_user_meta( $user_id, self::META_REFERRER, $referrer );

                        // Welcome credit for the new user (campaign hook point).
                        do_action( 'virgol/modules/referral_signup', $user_id, $referrer );
                }
        }

        /**
         * REST: redeem points -> official WC coupon.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function rest_redeem( \WP_REST_Request $request ) {
                $user_id = get_current_user_id();
                $points  = (int) $request->get_param( 'points' );

                if ( ! class_exists( '\WC_Coupon' ) ) {
                        return new \WP_Error( 'virgol_loyalty_no_wc', __( 'WooCommerce فعال نیست.', 'virgol-modules' ), array( 'status' => 503 ) );
                }

                $available = self::points( $user_id );

                if ( $points > $available ) {
                        return new \WP_Error( 'virgol_loyalty_insufficient', __( 'امتیاز کافی ندارید.', 'virgol-modules' ), array( 'status' => 409 ) );
                }

                // Points -> Toman (1000 تومان per point, filterable).
                $rate  = (float) apply_filters( 'virgol/modules/loyalty_point_value', 1000 );
                $value = $points * $rate;

                $coupon = new \WC_Coupon();
                $code   = 'VGL-POINTS-' . strtoupper( wp_generate_password( 8, false ) );

                $coupon->set_code( $code );
                $coupon->set_amount( $value );
                $coupon->set_discount_type( 'fixed_cart' );
                $coupon->set_individual_use( true );
                $coupon->set_usage_limit( 1 );
                $coupon->set_email_restrictions( array( (string) get_userdata( $user_id )->user_email ) );
                $coupon->save();

                update_user_meta( $user_id, self::META_POINTS, $available - $points );

                /**
                 * Fires after a points redemption.
                 *
                 * @param int    $user_id User.
                 * @param int    $points  Points redeemed.
                 * @param string $code    Coupon code.
                 */
                do_action( 'virgol/modules/loyalty_redeemed', $user_id, $points, $code );

                return rest_ensure_response(
                        array(
                                'ok'      => true,
                                'code'    => $code,
                                'value'   => \VIRGOL\Core\Localization\Jalali::money( $value, 'تومان' ),
                                'points_left' => self::points( $user_id ),
                        )
                );
        }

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

                        if ( 'virgol-wallet' === $key ) {
                                $out['virgol-club'] = __( 'باشگاه مشتریان', 'virgol-modules' );
                        }
                }

                if ( ! isset( $out['virgol-club'] ) ) {
                        $out['virgol-club'] = __( 'باشگاه مشتریان', 'virgol-modules' );
                }

                return $out;
        }

        /**
         * Customer club page.
         */
        public function render_account_page(): void {
                $user_id = get_current_user_id();
                $points  = self::points( $user_id );
                $tier    = (string) get_user_meta( $user_id, self::META_TIER, true );
                $spend   = (float) get_user_meta( $user_id, self::META_SPEND, true );

                echo '<div class="virgol-club">';
                echo '<div class="virgol-club__tier"><strong>' . esc_html__( 'سطح شما', 'virgol-modules' ) . ':</strong> ' . esc_html( '' !== $tier ? $tier : 'bronze' ) . '</div>';
                echo '<div>' . esc_html__( 'امتیاز فعلی', 'virgol-modules' ) . ': <b>' . esc_html( virgol_fa_number( (string) $points ) ) . '</b></div>';
                echo '<div>' . esc_html__( 'خرید تجمعی', 'virgol-modules' ) . ': <b>' . esc_html( \VIRGOL\Core\Localization\Jalali::money( $spend, 'تومان' ) ) . '</b></div>';
                echo '<div>' . esc_html__( 'کد معرفی شما', 'virgol-modules' ) . ': <b dir="ltr">' . esc_html( self::referral_code( $user_id ) ) . '</b></div>';
                echo '</div>';
        }
}
