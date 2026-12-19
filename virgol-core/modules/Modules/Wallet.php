<?php
/**
 * VIRGOL Modules - Wallet with append-only ledger (VGL-056).
 *
 * Custom table `virgol_wallet_transactions`: every row records the delta
 * AND the balance_after (auditable ledger - rows are never updated or
 * deleted by business logic). Credit on refund/completion actions, debit
 * through the checkout mixed-payment flow (VGL-057).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Core\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Wallet module.
 */
final class Wallet implements ModuleInterface {

        /**
         * Ledger table (bare name).
         */
        public const TABLE = 'wallet_transactions';

        /**
         * Balance user meta (denormalized cache - ledger is the source of truth).
         */
        public const META_BALANCE = '_virgol_wallet_balance';

        /**
         * Checkout apply flag meta.
         */
        public const CHECKOUT_FIELD = 'virgol_use_wallet';

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'wallet';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'کیف پول', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'کیف پول مشتری با دفتر کل ضمیمه‌فقط (Append-Only) و پرداخت ترکیبی در تسویه‌حساب.', 'virgol-modules' );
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
                add_filter( 'woocommerce_billing_fields', array( $this, 'checkout_field' ) );
                add_action( 'woocommerce_checkout_create_order', array( $this, 'capture_checkout_intent' ), 10, 2 );
                add_action( 'woocommerce_order_status_processing', array( $this, 'settle_order' ) );
                add_action( 'woocommerce_order_status_completed', array( $this, 'settle_order' ) );
                add_filter( 'woocommerce_account_menu_items', array( $this, 'account_item' ) );
                add_action( 'woocommerce_account_virgol-wallet_endpoint', array( $this, 'render_account_page' ) );
                add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'admin_balance_field' ) );
                add_action( 'woocommerce_process_shop_order_meta', array( $this, 'admin_adjust' ) );
                // Account endpoint rewrite (fix: endpoint 404 without registration;
                // Woo requires an explicit rewrite for my-account/{endpoint} URLs).
                add_action( 'init', array( $this, 'register_endpoint' ), 5 );
        }

        /**
         * Registers the `virgol-wallet` my-account rewrite endpoint.
         */
        public function register_endpoint(): void {
                if ( function_exists( 'add_rewrite_endpoint' ) ) {
                        add_rewrite_endpoint( 'virgol-wallet', EP_PAGES );
                }
        }

        /**
         * {@inheritDoc} Creates the append-only ledger table.
         */
        public function on_activate(): void {
                Schema::create(
                        array(
                                self::TABLE => array(
                                        'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
                                        'user_id BIGINT UNSIGNED NOT NULL',
                                        'delta BIGINT NOT NULL',
                                        'balance_after BIGINT NOT NULL DEFAULT 0',
                                        'ref_type VARCHAR(30) NOT NULL DEFAULT \'manual\'',
                                        'ref_id BIGINT UNSIGNED NOT NULL DEFAULT 0',
                                        'note TEXT NULL',
                                        'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                                        'PRIMARY KEY  (id)',
                                        'KEY k_wallet_user (user_id, created_at)',
                                ),
                        )
                );
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // Ledger + balances are user data - never dropped.
        }

        /**
         * REST: balance + ledger for the current user.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/wallet/me',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => 'is_user_logged_in',
                                'callback'            => static function () {
                                        $user_id = get_current_user_id();

                                        return rest_ensure_response(
                                                array(
                                                        'balance'    => self::balance( $user_id ),
                                                        'balance_fa' => \VIRGOL\Core\Localization\Jalali::money( self::balance( $user_id ), 'تومان' ),
                                                        'ledger'     => self::ledger( $user_id, 20 ),
                                                )
                                        );
                                },
                        )
                );
        }

        /**
         * Checkout field: apply wallet balance (mixed payment).
         *
         * @param array<string, mixed> $fields Billing fields.
         * @return array<string, mixed>
         */
        public function checkout_field( array $fields ): array {
                $user_id = get_current_user_id();
                $balance = $user_id > 0 ? self::balance( $user_id ) : 0;

                if ( $balance <= 0 || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
                        return $fields;
                }

                $fields['virgol_use_wallet'] = array(
                        'type'     => 'checkbox',
                        'label'    => sprintf( __( 'استفاده از کیف پول (%s)', 'virgol-modules' ), \VIRGOL\Core\Localization\Jalali::money( $balance, 'تومان' ) ),
                        'required' => false,
                        'class'    => array( 'form-row-wide', 'virgol-wallet-apply' ),
                        'priority' => 120,
                );

                return $fields;
        }

        /**
         * Stores the checkout intent on the order.
         *
         * @param object $order   Order.
         * @param array<string, mixed> $data Posted data.
         */
        public function capture_checkout_intent( object $order, array $data ): void {
                $use = ! empty( $data['virgol_use_wallet'] ) || ! empty( $_POST['virgol_use_wallet'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC validated the nonce.

                if ( $use && method_exists( $order, 'update_meta_data' ) ) {
                        $order->update_meta_data( '_virgol_wallet_apply', 1 );
                }
        }

        /**
         * Settles the order wallet portion (mixed payment debit, VGL-057).
         *
         * @param int $order_id Order id.
         */
        public function settle_order( int $order_id ): void {
                $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

                if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
                        return;
                }

                // Idempotency: ledger ref ensures a single settlement per order.
                $already = get_post_meta( $order_id, '_virgol_wallet_settled', true );

                if ( $already ) {
                        return;
                }

                $apply = (int) $order->get_meta( '_virgol_wallet_apply' );

                if ( 1 !== $apply ) {
                        return;
                }

                $user_id = method_exists( $order, 'get_customer_id' ) ? (int) $order->get_customer_id() : 0;

                if ( $user_id < 1 ) {
                        return;
                }

                $total   = (float) $order->get_total();
                $balance = self::balance( $user_id );
                $debit   = (float) min( $balance, $total );

                if ( $debit <= 0 ) {
                        return;
                }

                self::debit( $user_id, $debit, 'order', $order_id, __( 'پرداخت سفارش از کیف پول', 'virgol-modules' ) );

                update_post_meta( $order_id, '_virgol_wallet_settled', 1 );
                update_post_meta( $order_id, '_virgol_wallet_debit', (string) $debit );

                /**
                 * Fires after a mixed-payment settlement.
                 *
                 * @param int   $order_id Order id.
                 * @param float $debit    Debited amount.
                 */
                do_action( 'virgol/modules/wallet_settled', $order_id, $debit );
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

                        if ( 'downloads' === $key ) {
                                $out['virgol-wallet'] = __( 'کیف پول', 'virgol-modules' );
                        }
                }

                if ( ! isset( $out['virgol-wallet'] ) ) {
                        $out['virgol-wallet'] = __( 'کیف پول', 'virgol-modules' );
                }

                return $out;
        }

        /**
         * Customer wallet page (balance + ledger).
         */
        public function render_account_page(): void {
                $user_id = get_current_user_id();
                $balance = self::balance( $user_id );
                $entries = self::ledger( $user_id, 50 );

                echo '<div class="virgol-wallet-page">';
                echo '<div class="virgol-wallet-balance virgol-card">';
                echo '<span>' . esc_html__( 'موجودی کیف پول', 'virgol-modules' ) . '</span>';
                echo '<strong>' . esc_html( \VIRGOL\Core\Localization\Jalali::money( $balance, 'تومان' ) ) . '</strong>';
                echo '</div>';

                if ( empty( $entries ) ) {
                        echo '<div class="virgol-empty"><p>' . esc_html__( 'تراکنشی ثبت نشده است.', 'virgol-modules' ) . '</p></div>';
                } else {
                        echo '<table class="virgol-wallet-ledger"><thead><tr><th>' . esc_html__( 'تاریخ', 'virgol-modules' ) . '</th><th>' . esc_html__( 'مبلغ', 'virgol-modules' ) . '</th><th>' . esc_html__( 'شرح', 'virgol-modules' ) . '</th></tr></thead><tbody>';

                        foreach ( $entries as $entry ) {
                                $delta = (int) $entry->delta;
                                $cls   = $delta >= 0 ? 'virgol-wallet--credit' : 'virgol-wallet--debit';

                                echo '<tr class="' . esc_attr( $cls ) . '">';
                                echo '<td>' . esc_html( \VIRGOL\Core\Localization\Jalali::format( (int) strtotime( (string) $entry->created_at ), true ) ) . '</td>';
                                echo '<td>' . esc_html( ( $delta >= 0 ? '+' : '−' ) . \VIRGOL\Core\Localization\Jalali::money( abs( $delta ), 'تومان' ) ) . '</td>';
                                echo '<td>' . esc_html( (string) $entry->note ) . '</td>';
                                echo '</tr>';
                        }

                        echo '</tbody></table>';
                }

                echo '</div>';
        }

        /**
         * Admin balance adjust field.
         *
         * @param object $order Order.
         */
        public function admin_balance_field( object $order ): void {
                $user_id = method_exists( $order, 'get_customer_id' ) ? (int) $order->get_customer_id() : 0;

                if ( $user_id < 1 ) {
                        return;
                }

                echo '<p class="form-field form-field-wide"><label>' . esc_html__( 'موجودی کیف پول مشتری', 'virgol-modules' ) . '</label> <b>' . esc_html( \VIRGOL\Core\Localization\Jalali::money( self::balance( $user_id ), 'تومان' ) ) . '</b></p>';
                echo '<p class="form-field form-field-wide"><label>' . esc_html__( 'افزودن به کیف پول (تومان، منفی = کسر)', 'virgol-modules' ) . '</label> <input type="number" name="virgol_wallet_adjust" value="0" /></p>';
        }

        /**
         * Applies the admin adjustment (audited ledger entry).
         *
         * @param int    $order_id Order id.
         * @param object $order    Order.
         */
        public function admin_adjust( int $order_id, object $order = null ): void {
                if ( ! isset( $_POST['virgol_wallet_adjust'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC nonce handled.
                        return;
                }

                if ( ! current_user_can( 'manage_woocommerce' ) ) {
                        return;
                }

                $delta   = (float) wp_unslash( (string) $_POST['virgol_wallet_adjust'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $user_id = isset( $_POST['customer_user'] ) ? (int) $_POST['customer_user'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

                if ( 0.0 === $delta || $user_id < 1 ) {
                        return;
                }

                if ( $delta > 0 ) {
                        self::credit( $user_id, $delta, 'manual', $order_id, __( 'شارژ دستی توسط مدیر', 'virgol-modules' ) );
                } else {
                        self::debit( $user_id, abs( $delta ), 'manual', $order_id, __( 'کسر دستی توسط مدیر', 'virgol-modules' ) );
                }
        }

        /**
         * Current balance (meta cache, reconciled from ledger).
         *
         * @param int $user_id User.
         */
        public static function balance( int $user_id ): float {
                global $wpdb;

                if ( $user_id < 1 ) {
                        return 0.0;
                }

                $table = Schema::table( self::TABLE );
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name via Schema, user_id bound.
                $sum = $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(delta),0) FROM {$table} WHERE user_id = %d", $user_id ) );

                return (float) $sum;
        }

        /**
         * Appends a ledger row (credit).
         *
         * @param int    $user_id User.
         * @param float  $amount  Positive amount.
         * @param string $ref_type Reference type (manual|order|refund|referral|points).
         * @param int    $ref_id   Reference id.
         * @param string $note     Note.
         */
        public static function credit( int $user_id, float $amount, string $ref_type = 'manual', int $ref_id = 0, string $note = '' ): int {
                return self::append( $user_id, abs( $amount ), $ref_type, $ref_id, $note );
        }

        /**
         * Appends a ledger row (debit).
         *
         * @param int    $user_id User.
         * @param float  $amount  Positive amount (debited).
         * @param string $ref_type Reference type.
         * @param int    $ref_id   Reference id.
         * @param string $note     Note.
         */
        public static function debit( int $user_id, float $amount, string $ref_type = 'manual', int $ref_id = 0, string $note = '' ): int {
                return self::append( $user_id, -abs( $amount ), $ref_type, $ref_id, $note );
        }

        /**
         * Append-only ledger writer: computes balance_after from the SUM and
         * inserts one immutable row.
         *
         * @param int    $user_id  User.
         * @param float  $delta    Signed delta.
         * @param string $ref_type Type.
         * @param int    $ref_id   Reference id.
         * @param string $note     Note.
         */
        private static function append( int $user_id, float $delta, string $ref_type, int $ref_id, string $note ): int {
                global $wpdb;

                if ( $user_id < 1 || 0.0 === $delta ) {
                        return 0;
                }

                $table = Schema::table( self::TABLE );

                // Idempotency law: one ledger row per (ref_type, ref_id) pair.
                // Administrative rows (ref_id 0) are exempt.
                if ( $ref_id > 0 ) {
                        $dup = (int) $wpdb->get_var(
                                $wpdb->prepare(
                                        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                                        "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND ref_type = %s AND ref_id = %d",
                                        $user_id,
                                        sanitize_key( $ref_type ),
                                        $ref_id
                                )
                        );

                        if ( $dup > 0 ) {
                                return 0;
                        }
                }

                $balance = self::balance( $user_id ) + $delta;

                // Solvency law: the wallet can never go negative. Only an
                // explicit administrative adjustment may overdraw (audited).
                if ( $balance < 0 && 'adjustment' !== $ref_type ) {
                        return 0;
                }

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $wpdb->insert(
                        $table,
                        array(
                                'user_id'       => $user_id,
                                'delta'         => (int) round( $delta ),
                                'balance_after' => (int) round( $balance ),
                                'ref_type'      => sanitize_key( $ref_type ),
                                'ref_id'        => $ref_id,
                                'note'          => sanitize_text_field( $note ),
                        ),
                        array( '%d', '%d', '%d', '%s', '%d', '%s' )
                );

                $new_id = (int) $wpdb->insert_id;

                update_user_meta( $user_id, self::META_BALANCE, (string) round( $balance ) );

                /**
                 * Fires after a wallet ledger entry.
                 *
                 * @param int   $user_id User id.
                 * @param float $delta   Signed delta.
                 * @param int   $entry_id Ledger row id.
                 */
                do_action( 'virgol/modules/wallet_changed', $user_id, $delta, $new_id );

                return $new_id;
        }

        /**
         * Ledger rows (newest first).
         *
         * @param int $user_id User.
         * @param int $limit   Row limit.
         * @return array<int, object>
         */
        public static function ledger( int $user_id, int $limit = 20 ): array {
                global $wpdb;

                if ( $user_id < 1 ) {
                        return array();
                }

                $table = Schema::table( self::TABLE );

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                return (array) $wpdb->get_results(
                        $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, $limit )
                );
        }
}
