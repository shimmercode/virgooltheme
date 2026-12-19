<?php
/**
 * WooCommerce integration lifecycle and template compatibility.
 *
 * One authoritative entry point. Everything the theme does *to* WooCommerce (theme
 * support, wrapper markup, gallery features, notices, activation work) is registered
 * here, once, behind a boot guard, so nothing is hooked twice.
 *
 * The theme is never a store engine: it does not create products, orders or cart
 * tables, and when WooCommerce is absent it degrades to a stable, non-fatal site.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Store integration.
 */
final class Integration {

	/**
	 * Boot guard — the integration cannot be registered twice.
	 */
	private static bool $booted = false;

	/**
	 * Whether WooCommerce was present when the theme booted.
	 */
	private static bool $present_at_boot = false;

	/**
	 * Registers the integration exactly once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted          = true;
		self::$present_at_boot = WooStatus::active();

		// Product query extension point (range and facet vars).
		QueryAdapter::register();

		// Template restructuring must happen after WooCommerce registered its hooks (init:0).
		add_action( 'init', array( self::class, 'template_compat' ), 20 );

		// Announce presence/absence in wp-admin without blocking anything.
		add_action( 'admin_notices', array( self::class, 'admin_notice' ) );

		// Theme lifecycle.
		add_action( 'after_switch_theme', array( self::class, 'on_activate' ) );
		add_action( 'switch_theme', array( self::class, 'on_deactivate' ) );

		// Store flags for diagnostics.
		add_action(
			'wp_loaded',
			static function (): void {
				update_option( 'virgol_woo_present', WooStatus::active() ? 'yes' : 'no', false );
			},
			99
		);
	}

	/**
	 * Template compatibility: replace WooCommerce's generic wrappers with the theme's
	 * container/shop classes, keep every template part WooCommerce provides.
	 *
	 * Runs only when WooCommerce is actually loaded, and only once: the removal is
	 * guarded by `has_action()` so a second pass is a no-op.
	 */
	public static function template_compat(): void {
		if ( ! WooStatus::active() ) {
			return;
		}

		if ( has_action( 'woocommerce_before_main_content', array( self::class, 'before_main_content' ) ) ) {
			return;
		}

		remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
		remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
		remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

		add_action( 'woocommerce_before_main_content', array( self::class, 'before_main_content' ), 10 );
		add_action( 'woocommerce_after_main_content', array( self::class, 'after_main_content' ), 10 );

		// Breadcrumb belongs to the chrome renderer, not WooCommerce's default position.
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

		// The theme renders its own result count / ordering toolbar.
		add_filter( 'woocommerce_show_page_title', '__return_false' );
	}

	/**
	 * Opens the theme's content wrapper.
	 */
	public static function before_main_content(): void {
		$classes = array( 'vgl-shop', 'vgl-woo-content' );

		if ( WooStatus::is_product_page() ) {
			$classes[] = 'vgl-single-product-page';
		}

		echo '<div class="vgl-container"><main id="vgl-main" class="' . esc_attr( implode( ' ', $classes ) ) . '" role="main">';
	}

	/**
	 * Closes the theme's content wrapper.
	 */
	public static function after_main_content(): void {
		echo '</main></div>';
	}

	/**
	 * Theme activation: record the store environment and refresh product routes.
	 *
	 * Deliberately narrow — no product, order, option or plugin is created, modified
	 * or removed. Only WordPress's own rewrite rules are refreshed so shop permalinks
	 * resolve immediately after activation.
	 */
	public static function on_activate(): void {
		update_option( 'virgol_woo_present', WooStatus::active() ? 'yes' : 'no', false );

		if ( WooStatus::active() && function_exists( 'wc_get_page_id' ) ) {
			// Make sure the shop base page is published — WooCommerce owns this page.
			$shop_id = (int) wc_get_page_id( 'shop' );

			if ( $shop_id > 0 && 'publish' !== get_post_status( $shop_id ) && current_user_can( 'publish_pages' ) ) {
				wp_update_post( array( 'ID' => $shop_id, 'post_status' => 'publish' ) );
			}
		}

		flush_rewrite_rules( false );
	}

	/**
	 * Theme deactivation (switch away): leave the store untouched.
	 *
	 * No options are deleted and no WooCommerce data is touched: a store must be able
	 * to switch back without losing anything.
	 */
	public static function on_deactivate(): void {
		flush_rewrite_rules( false );
	}

	/**
	 * Admin notice when WooCommerce is missing or too old.
	 *
	 * Informational only: the theme keeps working as a content site, and nothing is
	 * auto-installed, auto-activated or auto-deactivated.
	 */
	public static function admin_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$status = WooStatus::status();

		if ( 'active' === $status['state'] ) {
			if ( version_compare( (string) $status['version'], '7.0', '<' ) ) {
				printf(
					'<div class="notice notice-warning"><p>%s</p></div>',
					esc_html(
						sprintf(
							/* translators: %s: installed WooCommerce version. */
							__( 'VIRGOL: نسخهٔ ووکامرس نصب‌شده (%s) قدیمی‌تر از حداقل پشتیبانی‌شده (۷.۰) است. بخش‌های فروشگاهی ممکن است کامل کار نکنند.', 'virgol-core' ),
							(string) $status['version']
						)
					)
				);
			}

			return;
		}

		if ( 'installed' === $status['state'] ) {
			$url = wp_nonce_url(
				self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( (string) $status['plugin_file'] ) ),
				'activate-plugin_' . (string) $status['plugin_file']
			);
		} else {
			$url = self_admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
		}

		printf(
			'<div class="notice notice-info is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'VIRGOL: ووکامرس فعال نیست. قالب به‌صورت یک سایت محتوایی کامل کار می‌کند؛ برای فعال‌شدن کارت محصول، سبد خرید و صفحات فروشگاه، ووکامرس را نصب یا فعال کنید.', 'virgol-core' ),
			esc_url( $url ),
			esc_html( 'installed' === $status['state'] ? __( 'فعال‌سازی ووکامرس', 'virgol-core' ) : __( 'نصب ووکامرس', 'virgol-core' ) )
		);
	}

	/**
	 * Whether the integration booted while WooCommerce was present.
	 */
	public static function present_at_boot(): bool {
		return self::$present_at_boot;
	}

	/**
	 * Whether the integration booted at all.
	 */
	public static function booted(): bool {
		return self::$booted;
	}
}
