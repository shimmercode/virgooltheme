<?php
/**
 * Environment and dependency compatibility gates.
 *
 * Every optional integration in VIRGOL asks these helpers instead of calling
 * class_exists() inline, so behaviour can be tested and changed in one place.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Compatibility helpers.
 */
final class Compat {

	/**
	 * Whether the running PHP satisfies the theme requirement.
	 */
	public static function php_ok(): bool {
		return version_compare( PHP_VERSION, VIRGOL_MIN_PHP, '>=' );
	}

	/**
	 * Whether WooCommerce is active (guards every commerce code path).
	 */
	public static function has_woocommerce(): bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/**
	 * Whether a WooCommerce version or newer is present.
	 *
	 * @param string $version Minimum version.
	 */
	public static function woo_at_least( string $version ): bool {
		if ( ! self::has_woocommerce() || ! defined( 'WC_VERSION' ) ) {
			return false;
		}

		return version_compare( WC_VERSION, $version, '>=' );
	}

	/**
	 * Whether Elementor (free) is active.
	 */
	public static function has_elementor(): bool {
		return did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
	}

	/**
	 * Whether Elementor Pro is active. Never required by the theme.
	 */
	public static function has_elementor_pro(): bool {
		return class_exists( '\ElementorPro\Plugin' ) || defined( 'ELEMENTOR_PRO_VERSION' );
	}

	/**
	 * Whether the current request is an Elementor editor/preview request.
	 */
	public static function is_elementor_edit_mode(): bool {
		if ( ! self::has_elementor() ) {
			return false;
		}

		$plugin = \Elementor\Plugin::instance();

		return isset( $plugin->editor ) && $plugin->editor->is_edit_mode();
	}

	/**
	 * Whether WooCommerce HPOS (custom order tables) is enabled.
	 */
	public static function woo_hpos_enabled(): bool {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return false;
		}

		return \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * Whether the site is configured right-to-left.
	 */
	public static function is_rtl(): bool {
		return function_exists( 'is_rtl' ) && is_rtl();
	}
}
