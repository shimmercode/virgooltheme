<?php
/**
 * Asset pipeline.
 *
 * Files only. Design tokens are injected by Virgol\Design\Styles.
 * Everything is conditional: shop CSS only loads on WooCommerce pages, and
 * the JS bundle is deferred.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Support;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Core\Module;

/**
 * Registers and enqueues front-end assets.
 */
final class Assets extends Module {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 10 );
		add_action( 'wp_head', array( $this, 'preload_font' ), 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin' ) );
	}

	/**
	 * Front-end assets.
	 */
	public function enqueue(): void {
		$base = $this->asset( 'assets/css/base.css' );

		/*
		 * The Persian font system ships self-hosted woff2 files. Other presets
		 * use system stacks, so the font stylesheet is not loaded for them.
		 */
		$deps = array();

		if ( 'persian' === $this->container->get( 'options' )->get( 'font_preset' ) && is_readable( VIRGOL_DIR . '/assets/fonts/Vazirmatn-Regular.woff2' ) ) {
			$fonts = $this->asset( 'assets/css/fonts.css' );

			wp_enqueue_style( 'virgol-fonts', $fonts['uri'], array(), $fonts['version'] );
			$deps[] = 'virgol-fonts';
		}

		wp_enqueue_style( 'virgol-base', $base['uri'], $deps, $base['version'] );

		if ( Compat::is_rtl() ) {
			$rtl = $this->asset( 'assets/css/rtl.css' );

			wp_enqueue_style( 'virgol-rtl', $rtl['uri'], array( 'virgol-base' ), $rtl['version'] );
		}

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}

		$js = $this->asset( 'assets/js/virgol.js' );

		wp_enqueue_script( 'virgol', $js['uri'], array(), $js['version'], true );
		wp_script_add_data( 'virgol', 'strategy', 'defer' );

		wp_localize_script(
			'virgol',
			'virgolData',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'restUrl'    => esc_url_raw( rest_url( 'virgol/v1/' ) ),
				'nonce'      => wp_create_nonce( 'virgol_nonce' ),
				'isRtl'      => Compat::is_rtl(),
				'cartDrawer' => (bool) $this->container->get( 'options' )->flag( 'cart_drawer' ),
				'i18n'       => array(
					'openCart'    => __( 'Open cart', 'virgol' ),
					'closeCart'   => __( 'Close cart', 'virgol' ),
					'close'       => __( 'Close', 'virgol' ),
					'openMenu'    => __( 'Open menu', 'virgol' ),
					'closeMenu'   => __( 'Close menu', 'virgol' ),
					'addedToCart' => __( 'Added to cart', 'virgol' ),
					'error'       => __( 'Something went wrong. Please try again.', 'virgol' ),
					'grid'        => __( 'Grid view', 'virgol' ),
					'list'        => __( 'List view', 'virgol' ),
				),
			)
		);

		/*
		 * Shop stylesheet is only needed where shop UI renders. `is_woocommerce()`
		 * and the cart/checkout/account checks are WooCommerce functions, so the
		 * guard is explicit.
		 */
		if ( Compat::has_woocommerce() && $this->is_shop_context() ) {
			$woo = $this->asset( 'assets/css/woo.css' );

			wp_enqueue_style( 'virgol-woo', $woo['uri'], array( 'virgol-base' ), $woo['version'] );
		}
	}

	/**
	 * Whether the current request renders commerce UI.
	 */
	private function is_shop_context(): bool {
		if ( ! Compat::has_woocommerce() ) {
			return false;
		}

		return is_woocommerce() || is_cart() || is_checkout() || is_account_page();
	}

	/**
	 * Preload the primary font file when the Persian font system is active.
	 */
	public function preload_font(): void {
		$options = $this->container->get( 'options' );

		if ( ! $options->flag( 'preload_fonts' ) || 'persian' !== $options->get( 'font_preset' ) ) {
			return;
		}

		$file = VIRGOL_DIR . '/assets/fonts/Vazirmatn-Regular.woff2';

		if ( ! is_readable( $file ) ) {
			return;
		}

		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( VIRGOL_URI . '/assets/fonts/Vazirmatn-Regular.woff2' )
		);
	}

	/**
	 * Admin assets for the VIRGOL screens.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function admin( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, 'virgol' ) ) {
			return;
		}

		$css = $this->asset( 'assets/css/admin.css' );

		wp_enqueue_style( 'virgol-admin', $css['uri'], array(), $css['version'] );
	}

	/**
	 * Resolve an asset URI plus a cache-busting version.
	 *
	 * @param string $relative Path relative to the theme root.
	 *
	 * @return array{uri: string, version: string}
	 */
	private function asset( string $relative ): array {
		$path = VIRGOL_DIR . '/' . ltrim( $relative, '/' );

		return array(
			'uri'     => VIRGOL_URI . '/' . ltrim( $relative, '/' ),
			'version' => is_readable( $path ) ? (string) filemtime( $path ) : VIRGOL_VERSION,
		);
	}
}
