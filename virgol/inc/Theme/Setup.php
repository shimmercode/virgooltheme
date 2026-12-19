<?php
/**
 * VIRGOL — Theme setup.
 *
 * Registers theme supports, navigation locations, image sizes, content
 * width and declares explicit WooCommerce support. Runs once after the
 * unified kernel boot.
 *
 * @package VIRGOL_Child\Theme
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Theme setup service.
 */
final class Setup {

	/**
	 * Boots once (guarded by a static flag).
	 */
	public static function init(): void {
		static $booted = false;

		if ( $booted ) {
			return;
		}

		$booted = true;

		add_action( 'after_setup_theme', array( self::class, 'supports' ), 12 );
		add_action( 'after_setup_theme', array( self::class, 'content_width' ), 12 );
		add_action( 'widgets_init', array( self::class, 'sidebars' ) );
		add_filter( 'body_class', array( self::class, 'body_classes' ) );
		add_filter( 'excerpt_length', array( self::class, 'excerpt_length' ), 999 );
		add_filter( 'excerpt_more', array( self::class, 'excerpt_more' ), 999 );
	}

	/**
	 * Registers theme supports.
	 */
	public static function supports(): void {
		load_theme_textdomain( 'virgol', VIRGOL_THEME_DIR . 'languages' );

		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support(
			'html5',
			array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
		);
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 96,
				'width'       => 320,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		// WooCommerce support declaration.
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		// Navigation locations for the storefront chrome.
		register_nav_menus(
			array(
				'virgol-primary'   => __( 'منوی اصلی ویروگل (مگا منو)', 'virgol' ),
				'virgol-secondary' => __( 'منوی دوم (هدر بالا)', 'virgol' ),
				'virgol-footer-1'  => __( 'ستون اول فوتر', 'virgol' ),
				'virgol-footer-2'  => __( 'ستون دوم فوتر', 'virgol' ),
				'virgol-footer-3'  => __( 'ستون سوم فوتر', 'virgol' ),
				'virgol-footer-4'  => __( 'ستون چهارم فوتر', 'virgol' ),
			)
		);

		// Storefront image sizes.
		add_image_size( 'virgol-card', 400, 500, true );
		add_image_size( 'virgol-card-hd', 600, 750, true );
		add_image_size( 'virgol-hero', 1600, 900, true );
		add_image_size( 'virgol-mega', 320, 220, true );
	}

	/**
	 * Content width.
	 */
	public static function content_width(): void {
		if ( ! isset( $GLOBALS['content_width'] ) ) {
			$GLOBALS['content_width'] = 1280;
		}
	}

	/**
	 * Sidebar/widget areas used by the footer builder and shop sidebar.
	 */
	public static function sidebars(): void {
		$areas = array(
			'virgol-shop'     => __( 'ستون کناری فروشگاه', 'virgol' ),
			'virgol-footer-a' => __( 'ابزارک فوتر — راست', 'virgol' ),
			'virgol-footer-b' => __( 'ابزارک فوتر — چپ', 'virgol' ),
			'virgol-blog'     => __( 'ستون کناری وبلاگ', 'virgol' ),
		);

		foreach ( $areas as $id => $name ) {
			register_sidebar(
				array(
					'id'            => $id,
					'name'          => $name,
					'before_widget' => '<section id="%1$s" class="virgol-widget %2$s">',
					'after_widget'  => '</section>',
					'before_title'  => '<h3 class="virgol-widget__title">',
					'after_title'   => '</h3>',
				)
			);
		}
	}

	/**
	 * Storefront body classes.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public static function body_classes( array $classes ): array {
		$classes[] = 'virgol-theme';

		if ( is_rtl() ) {
			$classes[] = 'virgol-rtl';
		}

		if ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_taxonomy() ) ) {
			$classes[] = 'virgol-shop-page';
		}

		return $classes;
	}

	/**
	 * Excerpt length.
	 */
	public static function excerpt_length(): int {
		return 28;
	}

	/**
	 * Excerpt suffix.
	 */
	public static function excerpt_more(): string {
		return '…';
	}
}
