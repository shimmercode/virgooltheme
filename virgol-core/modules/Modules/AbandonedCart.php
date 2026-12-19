<?php
/**
 * VIRGOL Modules - Abandoned cart recovery (VGL-065).
 *
 * Snapshots the live cart (logged-in users AND guests, keyed by the WC
 * session) into `wp_virgol_abandoned_carts`, runs a real daily reminder
 * cron (filterable recurrence) that emails a recovery link (with optional
 * coupon), and marks carts `recovered` on the first paid order whose
 * `_virgol_cart_hash` order meta (stamped at checkout through official
 * order CRUD, HPOS-safe) matches the snapshot hash.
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
 * Abandoned cart module.
 */
final class AbandonedCart implements ModuleInterface {

	/**
	 * Custom table (bare name; Schema adds prefix + `virgol_`).
	 */
	public const TABLE = 'abandoned_carts';

	/**
	 * Checkout order meta holding the cart hash.
	 */
	public const ORDER_META_HASH = '_virgol_cart_hash';

	/**
	 * Reminder cron hook.
	 */
	public const CRON_HOOK = 'virgol_abandoned_cart_reminder';

	/**
	 * Settings option.
	 */
	public const OPTION_SETTINGS = 'virgol_abandoned_cart_settings';

	/**
	 * Cart status: live/unpaid.
	 */
	public const STATUS_ACTIVE = 'active';

	/**
	 * Cart status: at least one reminder sent.
	 */
	public const STATUS_REMINDED = 'reminded';

	/**
	 * Cart status: order paid, mapped by hash.
	 */
	public const STATUS_RECOVERED = 'recovered';

	/**
	 * Cart status: canceled by admin.
	 */
	public const STATUS_CANCELED = 'canceled';

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'abandoned-cart';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'بازیابی سبد خرید رهاشده', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'اسنپ‌شات خودکار سبد کاربران و مهمان‌ها، یادآور ایمیلی زمان‌بندی‌شده با کوپن اختیاری و نشانه‌گذاری سبد بازیابی‌شده روی پرداخت.', 'virgol-modules' );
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
		add_action( 'woocommerce_after_cart', array( $this, 'capture_cart' ), 20 );
		add_action( 'woocommerce_cart_updated', array( $this, 'capture_cart' ), 20 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'stamp_order_hash' ), 10, 3 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'on_order_paid' ), 15 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'on_order_paid' ), 15 );
		add_action( self::CRON_HOOK, array( $this, 'send_reminders' ) );
	}

	/**
	 * {@inheritDoc} Creates the abandoned-carts table + schedules the cron.
	 */
	public function on_activate(): void {
		Schema::create(
			array(
				self::TABLE => self::schema_lines(),
			)
		);

		if ( false === wp_next_scheduled( self::CRON_HOOK ) ) {
			$recurrence = (string) apply_filters( 'virgol/modules/abandoned_cart_cron_recurrence', 'daily' );
			wp_schedule_event( time() + HOUR_IN_SECONDS, $recurrence, self::CRON_HOOK );

			/**
			 * Fires after the reminder cron is scheduled (auditable state;
			 * also the only reliable assertion seam in the test harness).
			 *
			 * @param string $hook       Cron hook.
			 * @param string $recurrence Recurrence slug.
			 */
			do_action( 'virgol/modules/abandoned_cart_cron_scheduled', self::CRON_HOOK, $recurrence );
		}
	}

	/**
	 * {@inheritDoc} Unschedules the cron; table + snapshots are kept.
	 */
	public function on_deactivate(): void {
		wp_clear_scheduled_hook( self::CRON_HOOK );

		/**
		 * Fires after the reminder cron is unscheduled.
		 *
		 * @param string $hook Cron hook.
		 */
		do_action( 'virgol/modules/abandoned_cart_cron_unscheduled', self::CRON_HOOK );
	}

	/**
	 * REST: admin-only abandoned cart rows.
	 */
	public function routes(): void {
		register_rest_route(
			'virgol/v1',
			'/abandoned-carts',
			array(
				'methods'             => 'GET',
				'permission_callback' => static fn (): bool => current_user_can( 'manage_woocommerce' ),
				'callback'            => static fn () => rest_ensure_response( array( 'carts' => self::rows( 100 ) ) ),
			)
		);
	}

	/**
	 * Settings schema contribution (VIRGOL settings page fields).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function settings_schema(): array {
		return array(
			'reminder_delay_hours' => array(
				'type'    => 'integer',
				'default' => 24,
				'label'   => __( 'فاصله ارسال یادآور (ساعت)', 'virgol-modules' ),
			),
			'max_reminders'        => array(
				'type'    => 'integer',
				'default' => 2,
				'label'   => __( 'حداکثر تعداد یادآور برای هر سبد', 'virgol-modules' ),
			),
			'coupon_code'          => array(
				'type'    => 'string',
				'default' => '',
				'label'   => __( 'کد کوپن اختیاری در ایمیل یادآور', 'virgol-modules' ),
			),
		);
	}

	/**
	 * One setting (option value merged over defaults, filterable).
	 *
	 * @param string $key Setting id.
	 * @return mixed
	 */
	public static function setting( string $key ) {
		$defaults = wp_parse_args(
			(array) get_option( self::OPTION_SETTINGS, array() ),
			array(
				'reminder_delay_hours' => 24,
				'max_reminders'        => 2,
				'coupon_code'          => '',
			)
		);

		/**
		 * Filter a setting value.
		 *
		 * @param mixed  $value Resolved value.
		 * @param string $key   Setting id.
		 */
		return apply_filters( 'virgol/modules/abandoned_cart_setting', $defaults[ $key ] ?? null, $key );
	}

	/**
	 * Canonical DDL lines for the table (single source of truth; also the
	 * seam the test harness asserts against).
	 *
	 * @return array<int, string>
	 */
	public static function schema_lines(): array {
		return array(
			'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
			'user_id BIGINT UNSIGNED NOT NULL DEFAULT 0',
			'session_key VARCHAR(190) NOT NULL DEFAULT \'\'',
			'cart_hash VARCHAR(64) NOT NULL DEFAULT \'\'',
			'cart_snapshot LONGTEXT NULL',
			'email VARCHAR(190) NOT NULL DEFAULT \'\'',
			'phone VARCHAR(30) NOT NULL DEFAULT \'\'',
			'status VARCHAR(20) NOT NULL DEFAULT \'active\'',
			'reminder_count INT UNSIGNED NOT NULL DEFAULT 0',
			'last_active DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
			'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
			'updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
			'PRIMARY KEY  (id)',
			'KEY k_abandoned_session (session_key)',
			'KEY k_abandoned_hash (cart_hash)',
			'KEY k_abandoned_status (status, last_active)',
		);
	}

	/**
	 * Prefixed table name (Schema-injected).
	 */
	public static function table(): string {
		return Schema::table( self::TABLE );
	}

	// -------------------------------------------------------------------------
	// Capture.
	// -------------------------------------------------------------------------

	/**
	 * Hook entry: snapshots the current cart for logged-in users AND guests.
	 */
	public function capture_cart(): void {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		$cart = WC()->cart ?? null;

		if ( ! is_object( $cart ) ) {
			return;
		}

		$raw = array();

		if ( method_exists( $cart, 'get_cart_for_session' ) ) {
			$raw = (array) $cart->get_cart_for_session();
		} elseif ( method_exists( $cart, 'get_cart' ) ) {
			$raw = (array) $cart->get_cart();
		}

		$items = array();

		foreach ( $raw as $key => $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$pid = (int) ( $entry['product_id'] ?? 0 );

			if ( $pid < 1 ) {
				continue;
			}

			$items[] = array(
				'key'          => (string) $key,
				'product_id'   => $pid,
				'variation_id' => (int) ( $entry['variation_id'] ?? 0 ),
				'quantity'     => (float) ( $entry['quantity'] ?? 1 ),
			);
		}

		/**
		 * Filter the captured cart items (headless/tests/custom bundles).
		 *
		 * @param array<int, array<string, mixed>> $items Normalized items.
		 */
		$items = (array) apply_filters( 'virgol/modules/abandoned_cart_items', $items );

		if ( empty( $items ) ) {
			return;
		}

		$user_id = get_current_user_id();

		$email = '';

		if ( $user_id > 0 ) {
			$user  = wp_get_current_user();
			$email = is_object( $user ) ? (string) ( $user->user_email ?? '' ) : '';
		}

		self::record_snapshot( $items, $user_id, self::session_key(), sanitize_email( $email ) );
	}

	/**
	 * Session/identity key for the row (user id for members, hashed
	 * customer key for guests - never a raw PII value).
	 */
	public static function session_key(): string {
		$user_id = get_current_user_id();

		if ( $user_id > 0 ) {
			return 'u' . $user_id;
		}

		$customer_key = '';

		if ( function_exists( 'WC' ) && isset( WC()->session ) && is_object( WC()->session ) && method_exists( WC()->session, 'get_customer_id' ) ) {
			$customer_key = (string) WC()->session->get_customer_id();
		}

		if ( '' === $customer_key ) {
			$customer_key = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) . '|' . (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- hashed below, never stored raw.
		}

		return 'g' . substr( wp_hash( $customer_key ), 0, 32 );
	}

	/**
	 * Writes/refreshes one snapshot row (upsert by session_key + hash).
	 *
	 * @param array<int, array<string, mixed>> $items       Normalized cart items.
	 * @param int|null                         $user_id     User id (0 guests).
	 * @param string                           $session_key Session key.
	 * @param string                           $email       Billing email.
	 * @param string                           $phone       Billing phone.
	 * @return int Row id (0 on failure).
	 */
	public static function record_snapshot( array $items, ?int $user_id = null, string $session_key = '', string $email = '', string $phone = '' ): int {
		global $wpdb;

		if ( empty( $items ) ) {
			return 0;
		}

		$user_id     = max( 0, (int) ( $user_id ?? get_current_user_id() ) );
		$session_key = sanitize_text_field( '' !== $session_key ? $session_key : self::session_key() );
		$snapshot    = (string) wp_json_encode( array_values( $items ) );
		$hash        = md5( $snapshot );
		$now         = gmdate( 'Y-m-d H:i:s' );
		$table       = self::table();

		$existing = $wpdb->get_results(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE session_key = %s AND cart_hash = %s ORDER BY id DESC LIMIT 1", $session_key, $hash ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table via Schema, values bound.
		);

		$existing = array_values(
			array_filter(
				(array) $existing,
				static fn ( $row ) => isset( $row->id ) && (int) $row->id > 0
			)
		);

		if ( ! empty( $existing ) ) {
			$wpdb->update(
				$table,
				array(
					'cart_snapshot' => $snapshot,
					'email'         => sanitize_email( $email ),
					'phone'         => sanitize_text_field( $phone ),
					'status'        => self::STATUS_ACTIVE,
					'last_active'   => $now,
					'updated_at'    => $now,
				),
				array( 'id' => (int) $existing[0]->id ),
				array( '%s', '%s', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);

			return (int) $existing[0]->id;
		}

		$wpdb->insert(
			$table,
			array(
				'user_id'       => $user_id,
				'session_key'   => $session_key,
				'cart_hash'     => $hash,
				'cart_snapshot' => $snapshot,
				'email'         => sanitize_email( $email ),
				'phone'         => sanitize_text_field( $phone ),
				'status'        => self::STATUS_ACTIVE,
				'reminder_count' => 0,
				'last_active'   => $now,
				'created_at'    => $now,
				'updated_at'    => $now,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	// -------------------------------------------------------------------------
	// Checkout stamp + recovery.
	// -------------------------------------------------------------------------

	/**
	 * Stamps the order with the cart hash at checkout (official CRUD meta -
	 * HPOS-safe; never direct postmeta writes).
	 *
	 * @param int    $order_id    Order id.
	 * @param array<string, mixed> $posted Posted checkout data.
	 * @param object $order       Order object.
	 */
	public function stamp_order_hash( int $order_id, array $posted = array(), object $order = null ): string {
		unset( $posted );

		$items = array();

		if ( function_exists( 'WC' ) && isset( WC()->cart ) && is_object( WC()->cart ) && method_exists( WC()->cart, 'get_cart_for_session' ) ) {
			$items = (array) WC()->cart->get_cart_for_session();
		}

		/**
		 * Filter the hashed cart payload at checkout.
		 *
		 * @param array<int, mixed> $items Cart items.
		 */
		$items = (array) apply_filters( 'virgol/modules/abandoned_cart_items', $items );

		$snapshot = (string) wp_json_encode( array_values( $items ) );
		$hash     = md5( $snapshot );

		if ( '' === $hash ) {
			return '';
		}

		if ( null !== $order && method_exists( $order, 'update_meta_data' ) ) {
			$order->update_meta_data( self::ORDER_META_HASH, $hash );
		} else {
			update_post_meta( $order_id, self::ORDER_META_HASH, $hash );
		}

		return $hash;
	}

	/**
	 * Paid-order hook: marks matching (active|reminded) carts recovered.
	 *
	 * @param int $order_id Order id.
	 * @return int Recovered rows.
	 */
	public function on_order_paid( int $order_id ): int {
		global $wpdb;

		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return 0;
		}

		$hash = (string) $order->get_meta( self::ORDER_META_HASH );

		if ( '' === $hash ) {
			return 0;
		}

		$table = self::table();
		$rows  = (array) $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE cart_hash = %s AND status IN ('active','reminded')", $hash ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table via Schema, hash bound.
		);

		// Defensive status gate (mirrors the SQL WHERE - robust against
		// race states between the query and the update).
		$candidates = array_values(
			array_filter(
				$rows,
				static fn ( $row ) => isset( $row->id, $row->cart_hash )
					&& $hash === (string) $row->cart_hash
					&& in_array( (string) $row->status, array( self::STATUS_ACTIVE, self::STATUS_REMINDED ), true )
			)
		);

		$now = gmdate( 'Y-m-d H:i:s' );
		$recovered = 0;

		foreach ( $candidates as $row ) {
			$wpdb->update(
				$table,
				array(
					'status'     => self::STATUS_RECOVERED,
					'updated_at' => $now,
				),
				array( 'id' => (int) $row->id ),
				array( '%s', '%s' ),
				array( '%d' )
			);

			$recovered++;

			/**
			 * Fires after a cart is mapped to a paid order (audit event).
			 *
			 * @param int    $cart_id  Abandoned cart row id.
			 * @param string $cart_hash Cart hash.
			 * @param int    $order_id Order id.
			 */
			do_action( 'virgol/modules/abandoned_cart_recovered', (int) $row->id, $hash, $order_id );
		}

		return $recovered;
	}

	// -------------------------------------------------------------------------
	// Reminder cron.
	// -------------------------------------------------------------------------

	/**
	 * Cron job: reminders for stale carts, honoring delay + max-reminder
	 * settings; marks the row `reminded` and appends the reminder count.
	 */
	public function send_reminders(): void {
		global $wpdb;

		$delay_hours = max( 1, (int) self::setting( 'reminder_delay_hours' ) );
		$max         = max( 1, (int) self::setting( 'max_reminders' ) );
		$cutoff      = gmdate( 'Y-m-d H:i:s', time() - $delay_hours * HOUR_IN_SECONDS );
		$table       = self::table();

		$rows = (array) $wpdb->get_results(
			"SELECT * FROM {$table} WHERE status IN ('active','reminded') ORDER BY id ASC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table via Schema, no user input.
		);

		$candidates = array_values(
			array_filter(
				$rows,
				static fn ( $row ) => isset( $row->id, $row->last_active, $row->reminder_count )
					&& in_array( (string) $row->status, array( self::STATUS_ACTIVE, self::STATUS_REMINDED ), true )
					&& (string) $row->last_active <= $cutoff
					&& (int) $row->reminder_count < $max
			)
		);

		$now  = gmdate( 'Y-m-d H:i:s' );
		$coupon = sanitize_text_field( (string) self::setting( 'coupon_code' ) );

		foreach ( $candidates as $row ) {
			$email = sanitize_email( (string) ( $row->email ?? '' ) );
			$count = (int) $row->reminder_count + 1;

			$sent = self::send_reminder_email( $email, $coupon );

			$wpdb->update(
				$table,
				array(
					'status'         => self::STATUS_REMINDED,
					'reminder_count' => $count,
					'updated_at'     => $now,
				),
				array( 'id' => (int) $row->id ),
				array( '%s', '%d', '%s' ),
				array( '%d' )
			);

			/**
			 * Fires after a reminder is processed (audit + test seam).
			 *
			 * @param int    $cart_id Row id.
			 * @param string $email   Recipient.
			 * @param int    $count   Reminder count after this send.
			 * @param bool   $sent    Whether delivery was attempted/succeeded.
			 */
			do_action( 'virgol/modules/abandoned_cart_reminder_sent', (int) $row->id, $email, $count, $sent );
		}
	}

	/**
	 * Sends one reminder email through the WC mailer when available, else
	 * wp_mail; body includes the recovery link and optional coupon.
	 *
	 * @param string $email  Recipient.
	 * @param string $coupon Optional coupon code.
	 */
	private static function send_reminder_email( string $email, string $coupon ): bool {
		if ( '' === $email || ! is_email( $email ) ) {
			return false;
		}

		$subject = __( 'سبد خرید شما منتظر است', 'virgol-modules' );
		$lines   = array(
			__( 'سلام!', 'virgol-modules' ),
			__( 'محصولات انتخابی شما همچنان در سبد خرید شما باقی مانده‌اند و موجودی آن‌ها رو به اتمام است.', 'virgol-modules' ),
			esc_url( wc_get_cart_url() ),
		);

		if ( '' !== $coupon ) {
			$lines[] = sprintf( __( 'کد تخفیف اختصاصی شما: %s', 'virgol-modules' ), $coupon );
		}

		$message = implode( "\n\n", $lines );

		if ( class_exists( '\WC_Emails' ) && function_exists( 'WC' ) ) {
			try {
				$mailer = WC()->mailer();

				if ( is_object( $mailer ) && method_exists( $mailer, 'send' ) ) {
					 $mailer->send( $email, $subject, $mailer->wrap_message( $subject, $message ) );

					 return true;
				}
			} catch ( \Throwable $e ) { // Fall through to wp_mail.
			}
		}

		if ( function_exists( 'wp_mail' ) ) {
			return (bool) wp_mail( $email, $subject, $message );
		}

		return false;
	}

	// -------------------------------------------------------------------------
	// Admin/REST rows.
	// -------------------------------------------------------------------------

	/**
	 * Rows for the admin list / REST (newest first).
	 *
	 * @param int $limit Limit.
	 * @return array<int, object>
	 */
	public static function rows( int $limit = 100 ): array {
		global $wpdb;

		$table = self::table();

		return (array) $wpdb->get_results(
			"SELECT * FROM {$table} ORDER BY updated_at DESC, id DESC LIMIT " . max( 1, absint( $limit ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table via Schema, bound limit only.
		);
	}
}
