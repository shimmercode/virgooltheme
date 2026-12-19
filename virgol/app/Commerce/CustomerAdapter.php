<?php
/**
 * Customer and order adapter.
 *
 * Reads orders through WooCommerce's CRUD API, which is HPOS-aware: `wc_get_orders()`
 * returns the same objects whether orders live in the legacy post tables or in the
 * custom orders tables. No direct SQL, no `wp_posts` assumptions.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Customer data.
 */
final class CustomerAdapter {

	/**
	 * Order summaries for a user.
	 *
	 * @param int $user_id User id (0 = current).
	 * @param int $limit   Limit.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function orders( int $user_id = 0, int $limit = 10 ): array {
		if ( ! WooStatus::active() || ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();

		if ( $user_id <= 0 ) {
			return array();
		}

		$orders = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'limit'       => max( 1, min( 50, $limit ) ),
				'orderby'     => 'date',
				'order'       => 'DESC',
				'type'        => 'shop_order',
			)
		);

		$out = array();

		foreach ( (array) $orders as $order ) {
			if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
				continue;
			}

			$out[] = array(
				'id'           => (int) $order->get_id(),
				'number'       => (string) $order->get_order_number(),
				'status'       => (string) $order->get_status(),
				'status_label' => function_exists( 'wc_get_order_status_name' ) ? (string) wc_get_order_status_name( $order->get_status() ) : (string) $order->get_status(),
				'total'        => (float) $order->get_total(),
				'currency'     => (string) $order->get_currency(),
				'date'         => (string) $order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y-m-d' ) : '',
				'item_count'   => (int) $order->get_item_count(),
				'view_url'     => (string) $order->get_view_order_url(),
			);
		}

		return $out;
	}

	/**
	 * Customer addresses (shipping/billing) as arrays.
	 *
	 * @param int $user_id User id (0 = current).
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function addresses( int $user_id = 0 ): array {
		if ( ! WooStatus::active() || ! function_exists( 'wc_get_account_formatted_address' ) ) {
			return array();
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();

		if ( $user_id <= 0 ) {
			return array();
		}

		return array(
			'billing'  => array( 'formatted' => (string) wc_get_account_formatted_address( 'billing', $user_id ) ),
			'shipping' => array( 'formatted' => (string) wc_get_account_formatted_address( 'shipping', $user_id ) ),
		);
	}

	/**
	 * Whether the current visitor is a logged-in customer.
	 */
	public static function is_customer(): bool {
		return is_user_logged_in() && ( WooStatus::active() ? current_user_can( 'read' ) : false );
	}
}
