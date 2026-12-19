<?php
/**
 * WooCommerce status and capability probe.
 *
 * Detection is deliberately independent of the theme's compatibility shims: the
 * shims define `wc_get_product()` and friends so a storefront never fatals, and a
 * naive `function_exists( 'wc_get_product' )` would therefore report WooCommerce
 * present on a site that has never installed it. `WooCommerce` (the main class) and
 * `WC_VERSION` only exist when the plugin itself is loaded.
 *
 * Everything the rest of the theme needs to know about the store engine funnels
 * through here: presence, version, currency, HPOS state, and whether a given feature
 * can be used at all.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Store engine status.
 */
final class WooStatus {

	/**
	 * Whether the real WooCommerce plugin is loaded.
	 */
	public static function active(): bool {
		return class_exists( 'WooCommerce' ) && defined( 'WC_VERSION' );
	}

	/**
	 * WooCommerce version, or an empty string.
	 */
	public static function version(): string {
		return defined( 'WC_VERSION' ) ? (string) WC_VERSION : '';
	}

	/**
	 * Whether the plugin is present but inactive (installed on disk).
	 */
	public static function installed(): bool {
		if ( self::active() ) {
			return true;
		}

		if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
			return false;
		}

		return is_dir( trailingslashit( WP_PLUGIN_DIR ) . 'woocommerce' );
	}

	/**
	 * Store currency code (empty without WooCommerce).
	 */
	public static function currency(): string {
		return function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : '';
	}

	/**
	 * Whether High-Performance Order Storage is enabled for orders.
	 */
	public static function hpos_enabled(): bool {
		if ( ! self::active() || ! class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return false;
		}

		try {
			return (bool) \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Whether the cart is usable on this request.
	 *
	 * A cart exists on front-end requests once WooCommerce has initialised; in AJAX,
	 * REST and cron contexts it may be null, and callers must not assume otherwise.
	 */
	public static function cart_available(): bool {
		if ( ! self::active() || ! function_exists( 'WC' ) ) {
			return false;
		}

		try {
			return null !== WC()->cart;
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Whether the current request renders a WooCommerce product page.
	 */
	public static function is_product_page(): bool {
		return self::active() && function_exists( 'is_product' ) && is_product();
	}

	/**
	 * Whether the current request is a shop/archive request.
	 */
	public static function is_shop_request(): bool {
		if ( ! self::active() ) {
			return false;
		}

		return ( function_exists( 'is_shop' ) && is_shop() )
			|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );
	}

	/**
	 * Plugin file for an installed-but-inactive WooCommerce, or an empty string.
	 */
	public static function plugin_file(): string {
		if ( self::active() ) {
			return 'woocommerce/woocommerce.php';
		}

		if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
			return '';
		}

		foreach ( array( 'woocommerce/woocommerce.php', 'woocommerce/woocommerce/woocommerce.php' ) as $candidate ) {
			if ( file_exists( trailingslashit( WP_PLUGIN_DIR ) . $candidate ) ) {
				return $candidate;
			}
		}

		return '';
	}

	/**
	 * Coarse state used by notices and tests: active, installed, absent.
	 *
	 * @return array{state:string, version:string, plugin_file:string}
	 */
	public static function status(): array {
		$state = self::active() ? 'active' : ( self::installed() ? 'installed' : 'absent' );

		return array(
			'state'       => $state,
			'version'     => self::version(),
			'plugin_file' => self::plugin_file(),
		);
	}

	/**
	 * Diagnostics payload for the status screen and tests.
	 *
	 * @return array<string, mixed>
	 */
	public static function diagnostics(): array {
		return array(
			'active'       => self::active(),
			'installed'    => self::installed(),
			'version'      => self::version(),
			'currency'     => self::currency(),
			'hpos'         => self::hpos_enabled(),
			'cart'         => self::cart_available(),
			'product_base' => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '',
			'shim_only'    => ! self::active() && function_exists( 'wc_get_product' ),
		);
	}
}
