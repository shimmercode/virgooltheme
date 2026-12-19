<?php
/**
 * VIRGOL Core - HPOS compatibility surface.
 *
 * Declares High-Performance Order Storage compatibility through the
 * official WooCommerce API and reports real runtime status.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Compatibility;

defined( 'ABSPATH' ) || exit;

/**
 * HPOS declaration + status.
 */
final class Hpos {

	/**
	 * Declares `custom_order_tables` compatibility (before_woocommerce_init).
	 */
	public static function declare_compatibility(): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				VIRGOL_CORE_FILE,
				true
			);
		}
	}

	/**
	 * Real runtime status (dashboard/REST/tests).
	 *
	 * @return array{available:bool, enabled:bool, sync_enabled:?bool, woocommerce_active:bool}
	 */
	public function status(): array {
		$wc_active = class_exists( 'WooCommerce' );

		if ( ! $wc_active || ! class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) ) {
			return array(
				'available'        => false,
				'enabled'          => false,
				'sync_enabled'     => null,
				'woocommerce_active' => $wc_active,
			);
		}

		$enabled = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		$sync = null;

		try {
			$sync = (bool) wc_get_container()
				->get( \Automattic\WooCommerce\Internal\DataStores\Orders\DataSynchronizer::class )
				->data_sync_is_enabled();
		} catch ( \Throwable $e ) {
			$option = get_option( 'woocommerce_custom_orders_table_data_sync_enabled' );
			$sync   = is_string( $option ) ? ( 'yes' === $option ) : null;
		}

		return array(
			'available'        => true,
			'enabled'          => (bool) $enabled,
			'sync_enabled'     => $sync,
			'woocommerce_active' => true,
		);
	}
}
