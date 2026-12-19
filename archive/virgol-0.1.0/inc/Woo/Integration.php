<?php
/**
 * WooCommerce integration.
 *
 * Every hook in this module is registered only when WooCommerce is active, so a
 * site without the plugin loads none of this code. Template overrides live in
 * /woocommerce and are resolved by WooCommerce itself.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Woo;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Core\Module;

/**
 * Commerce layer wiring.
 */
final class Integration extends Module {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		if ( ! Compat::has_woocommerce() ) {
			add_action( 'admin_notices', array( $this, 'maybe_show_woo_notice' ) );

			return;
		}

		$this->container->share( 'woo.cards', new ProductCard( $this->container->get( 'options' ) ) );

		add_action( 'after_setup_theme', array( $this, 'theme_supports' ), 20 );
		add_filter( 'body_class', array( $this, 'body_class' ) );

		// Wrappers.
		remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
		remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
		add_action( 'woocommerce_before_main_content', array( $this, 'wrapper_start' ), 10 );
		add_action( 'woocommerce_after_main_content', array( $this, 'wrapper_end' ), 10 );

		// Catalogue density.
		add_filter( 'loop_shop_columns', array( $this, 'loop_columns' ), 5 );
		add_filter( 'loop_shop_per_page', array( $this, 'products_per_page' ), 5 );

		( new Archive( $this->container ) )->register();
		( new Ajax( $this->container ) )->register();
	}

	/**
	 * Declare WooCommerce support.
	 */
	public function theme_supports(): void {
		add_theme_support( 'woocommerce', array( 'thumbnail_image_width' => 480, 'single_image_width' => 900 ) );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
	}

	/**
	 * Shop body classes.
	 *
	 * @param array<int, string> $classes Classes.
	 *
	 * @return array<int, string>
	 */
	public function body_class( array $classes ): array {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$classes[] = 'vg-is-product';

			if ( $this->container->get( 'options' )->flag( 'sticky_add_to_cart' ) ) {
				$classes[] = 'vg-has-sticky-atc';
			}
		}

		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			$classes[] = 'vg-is-archive';
			$classes[] = 'vg-grid-' . (int) $this->loop_columns();
		}

		return $classes;
	}

	/**
	 * Products per row from settings.
	 *
	 * @return int
	 */
	public function loop_columns(): int {
		return max( 2, (int) $this->container->get( 'options' )->number( 'products_per_row' ) );
	}

	/**
	 * Products per page from settings.
	 *
	 * @return int
	 */
	public function products_per_page(): int {
		return max( 4, (int) $this->container->get( 'options' )->number( 'products_per_page' ) );
	}

	/**
	 * Open the theme's content wrapper around shop pages.
	 */
	public function wrapper_start(): void {
		echo '<div class="vg-container vg-woo">';
	}

	/**
	 * Close the wrapper.
	 */
	public function wrapper_end(): void {
		echo '</div>';
	}

	/**
	 * Notice shown when the theme's commerce features have no Commerce engine.
	 */
	public function maybe_show_woo_notice(): void {
		if ( ! current_user_can( 'install_plugins' ) || ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! $screen || 'appearance_page_virgol' !== $screen->id ) {
			return;
		}

		printf(
			'<div class="notice notice-info"><p>%s</p></div>',
			esc_html__( 'WooCommerce is not active. VIRGOL’s shop, cart, wishlist and product modules stay dormant until WooCommerce is activated. The rest of the theme works normally.', 'virgol' )
		);
	}
}
