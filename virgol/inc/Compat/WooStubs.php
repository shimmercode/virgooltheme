<?php
/**
 * VIRGOL — WooCommerce compatibility shims.
 *
 * VIRGOL is a WooCommerce-first theme, but a theme must never fatal on a site
 * where WooCommerce is not active (first install, plugin conflict, maintenance,
 * or a WP-CLI/CI environment). The theme's namespaced classes call the global
 * WooCommerce API directly (`is_shop()`, `wc_get_product()`, …); inside a
 * namespace an undefined global function is a fatal error, not a warning.
 *
 * Every shim below is guarded with `function_exists()`, so when WooCommerce is
 * active its own implementations win untouched — these definitions exist only
 * on a WooCommerce-less site, and they return neutral values.
 *
 * The file itself is loaded from `after_setup_theme:0` (see functions.php) and
 * never earlier: WooCommerce declares its global API at plugin load, and a shim
 * defined before that would make WooCommerce fatal on redeclaration.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'is_shop' ) ) {
	/**
	 * Shim: no shop page without WooCommerce.
	 *
	 * @return bool
	 */
	function is_shop(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_product' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_product(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_product_taxonomy' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_product_taxonomy(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_product_category' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_product_category(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_product_tag' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_product_tag(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_cart' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_cart(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_checkout' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_checkout(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_account_page' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_account_page(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_woocommerce' ) ) {
	/**
	 * Shim.
	 *
	 * @return bool
	 */
	function is_woocommerce(): bool {
		return false;
	}
}

if ( ! function_exists( 'is_wc_endpoint_url' ) ) {
	/**
	 * Shim.
	 *
	 * @param string|bool $endpoint Endpoint slug.
	 * @return bool
	 */
	function is_wc_endpoint_url( $endpoint = false ): bool {
		return false;
	}
}

if ( ! function_exists( 'wc_get_product' ) ) {
	/**
	 * Shim: no product objects exist.
	 *
	 * @param mixed $the_product Product id or object.
	 * @return bool
	 */
	function wc_get_product( $the_product = false ) {
		return false;
	}
}

if ( ! function_exists( 'wc_get_products' ) ) {
	/**
	 * Shim: empty result set.
	 *
	 * @param array $args Query args.
	 * @return array
	 */
	function wc_get_products( $args = array() ): array {
		return array();
	}
}

if ( ! function_exists( 'wc_get_cart_url' ) ) {
	/**
	 * Shim.
	 *
	 * @return string
	 */
	function wc_get_cart_url(): string {
		return home_url( '/' );
	}
}

if ( ! function_exists( 'wc_get_checkout_url' ) ) {
	/**
	 * Shim.
	 *
	 * @return string
	 */
	function wc_get_checkout_url(): string {
		return home_url( '/' );
	}
}

if ( ! function_exists( 'wc_get_account_endpoint_url' ) ) {
	/**
	 * Shim.
	 *
	 * @param string $endpoint Endpoint slug.
	 * @return string
	 */
	function wc_get_account_endpoint_url( $endpoint ): string {
		return home_url( '/' );
	}
}

if ( ! function_exists( 'wc_get_page_id' ) ) {
	/**
	 * Shim.
	 *
	 * @param string $page Page key.
	 * @return int
	 */
	function wc_get_page_id( $page ): int {
		return 0;
	}
}

if ( ! function_exists( 'wc_price' ) ) {
	/**
	 * Shim: format a number without WooCommerce's currency API.
	 *
	 * @param float $price Amount.
	 * @return string
	 */
	function wc_price( $price ): string {
		return number_format_i18n( (float) $price, 0 );
	}
}

if ( ! function_exists( 'wc_get_template_part' ) ) {
	/**
	 * Shim: nothing to render.
	 *
	 * @param string $slug Template slug.
	 * @param string $name Template name.
	 * @return void
	 */
	function wc_get_template_part( $slug, $name = '' ): void {
		unset( $slug, $name );
	}
}

if ( ! function_exists( 'wc_get_template' ) ) {
	/**
	 * Shim: nothing to render.
	 *
	 * @param string $template_name Template name.
	 * @param array  $args          Args.
	 * @param string $template_path Template path.
	 * @param string $default_path  Default path.
	 * @return void
	 */
	function wc_get_template( $template_name, $args = array(), $template_path = '', $default_path = '' ): void {
		unset( $template_name, $args, $template_path, $default_path );
	}
}

if ( ! function_exists( 'wc_print_notices' ) ) {
	/**
	 * Shim.
	 *
	 * @return void
	 */
	function wc_print_notices(): void {
	}
}

if ( ! function_exists( 'wc_add_notice' ) ) {
	/**
	 * Shim.
	 *
	 * @param string $message Message.
	 * @param string $notice_type Type.
	 * @return void
	 */
	function wc_add_notice( $message, $notice_type = 'success' ): void {
		unset( $message, $notice_type );
	}
}
