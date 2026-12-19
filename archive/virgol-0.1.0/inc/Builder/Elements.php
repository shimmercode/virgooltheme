<?php
/**
 * Builder element renderers.
 *
 * Each element returns escaped markup. Elements that depend on WooCommerce
 * return an empty string when WooCommerce is absent, so a site without the
 * plugin still renders a complete header.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Builder;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Options\Options;

/**
 * Renders the individual header/footer elements.
 */
final class Elements {

	/**
	 * Settings.
	 *
	 * @var Options
	 */
	private Options $options;

	/**
	 * @param Options $options Settings.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Site branding: custom logo when set, otherwise the site name.
	 */
	public function logo(): string {
		if ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
			$logo = get_custom_logo();

			if ( $logo ) {
				return '<div class="vg-brand">' . $logo . '</div>';
			}
		}

		$name = get_bloginfo( 'name', 'display' );
		$home = home_url( '/' );

		$markup  = '<div class="vg-brand">';
		$markup .= '<a class="vg-brand__link" href="' . esc_url( $home ) . '" rel="home">';
		$markup .= '<span class="vg-brand__name">' . esc_html( $name ) . '</span>';

		$description = get_bloginfo( 'description', 'display' );

		if ( $description ) {
			$markup .= '<span class="vg-brand__tagline">' . esc_html( $description ) . '</span>';
		}

		$markup .= '</a></div>';

		return $markup;
	}

	/**
	 * Primary navigation.
	 */
	public function primary_nav(): string {
		if ( ! has_nav_menu( 'primary' ) ) {
			return '<nav class="vg-nav vg-nav--empty" aria-label="' . esc_attr__( 'Primary menu', 'virgol' ) . '">'
				. '<span class="vg-nav__hint">' . esc_html__( 'Assign a menu to “Primary menu”.', 'virgol' ) . '</span></nav>';
		}

		$menu = wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => 'nav',
				'container_class' => 'vg-nav',
				'container_aria_label' => __( 'Primary menu', 'virgol' ),
				'menu_class'     => 'vg-nav__list',
				'depth'          => 3,
				'echo'           => false,
				'fallback_cb'    => false,
			)
		);

		return is_string( $menu ) ? $menu : '';
	}

	/**
	 * Search toggle plus the search panel.
	 */
	public function search(): string {
		if ( ! $this->options->flag( 'header_search' ) ) {
			return '';
		}

		$markup  = '<div class="vg-search">';
		$markup .= '<button type="button" class="vg-icon-btn vg-search__toggle" data-vg-toggle="search" aria-expanded="false" aria-controls="vg-search-panel">';
		$markup .= '<span class="vg-icon-btn__icon" aria-hidden="true">' . self::icon( 'search' ) . '</span>';
		$markup .= '<span class="screen-reader-text">' . esc_html__( 'Search', 'virgol' ) . '</span>';
		$markup .= '</button>';
		$markup .= '</div>';

		return $markup;
	}

	/**
	 * The search panel (rendered once, below the header row).
	 */
	public function search_panel(): string {
		if ( ! $this->options->flag( 'header_search' ) ) {
			return '';
		}

		$form = Compat::has_woocommerce() ? get_product_search_form( false ) : get_search_form( array( 'echo' => false ) );

		return '<div class="vg-search-panel" id="vg-search-panel" hidden>'
			. '<div class="vg-container">' . $form . '</div></div>';
	}

	/**
	 * Account link.
	 */
	public function account(): string {
		if ( ! Compat::has_woocommerce() || ! function_exists( 'wc_get_page_permalink' ) ) {
			return '';
		}

		$url   = wc_get_page_permalink( 'myaccount' );
		$label = is_user_logged_in() ? __( 'My account', 'virgol' ) : __( 'Log in', 'virgol' );

		return '<a class="vg-icon-btn vg-account" href="' . esc_url( $url ) . '">'
			. '<span class="vg-icon-btn__icon" aria-hidden="true">' . self::icon( 'user' ) . '</span>'
			. '<span class="screen-reader-text">' . esc_html( $label ) . '</span>'
			. '</a>';
	}

	/**
	 * Wishlist link, only when the wishlist module is on and WooCommerce exists.
	 */
	public function wishlist(): string {
		if ( ! Compat::has_woocommerce() || ! $this->options->flag( 'wishlist' ) ) {
			return '';
		}

		/**
		 * URL of the wishlist page. A shop owner points this at a page that
		 * contains the wishlist shortcode.
		 *
		 * @param string $url Wishlist page URL.
		 */
		$url = (string) apply_filters( 'virgol/wishlist/url', home_url( '/wishlist/' ) );

		return '<a class="vg-icon-btn vg-wishlist" href="' . esc_url( $url ) . '" data-vg-wishlist-link>'
			. '<span class="vg-icon-btn__icon" aria-hidden="true">' . self::icon( 'heart' ) . '</span>'
			. '<span class="screen-reader-text">' . esc_html__( 'Wishlist', 'virgol' ) . '</span>'
			. '<span class="vg-icon-btn__count" data-vg-wishlist-count hidden>0</span>'
			. '</a>';
	}

	/**
	 * Cart button with the live item count.
	 */
	public function cart(): string {
		if ( ! Compat::has_woocommerce() || ! function_exists( 'WC' ) ) {
			return '';
		}

		$cart  = WC()->cart;
		$count = ( $cart && ! is_null( $cart ) ) ? (int) $cart->get_cart_contents_count() : 0;
		$url   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );

		$markup  = '<a class="vg-icon-btn vg-cart" href="' . esc_url( $url ) . '" data-vg-toggle="cart-drawer" aria-expanded="false">';
		$markup .= '<span class="vg-icon-btn__icon" aria-hidden="true">' . self::icon( 'cart' ) . '</span>';
		$markup .= '<span class="screen-reader-text">' . esc_html__( 'Cart', 'virgol' ) . '</span>';
		$markup .= '<span class="vg-icon-btn__count" data-vg-cart-count>' . esc_html( (string) $count ) . '</span>';
		$markup .= '</a>';

		return $markup;
	}

	/**
	 * Mobile menu toggle.
	 */
	public function menu_toggle(): string {
		return '<button type="button" class="vg-icon-btn vg-menu-toggle" data-vg-toggle="mobile-nav" aria-expanded="false" aria-controls="vg-mobile-nav">'
			. '<span class="vg-icon-btn__icon" aria-hidden="true">' . self::icon( 'menu' ) . '</span>'
			. '<span class="screen-reader-text">' . esc_html__( 'Menu', 'virgol' ) . '</span>'
			. '</button>';
	}

	/**
	 * Free HTML block (footer trust text, payment icons, etc.).
	 *
	 * @param string $html Already-sanitised HTML.
	 */
	public function html( string $html ): string {
		return '<div class="vg-html">' . wp_kses_post( $html ) . '</div>';
	}

	/**
	 * Footer widgets for a numbered column.
	 *
	 * @param int $column Column number.
	 */
	public function footer_widgets( int $column ): string {
		if ( ! is_active_sidebar( 'footer-' . $column ) ) {
			return '';
		}

		ob_start();
		dynamic_sidebar( 'footer-' . $column );
		$content = (string) ob_get_clean();

		return '<div class="vg-footer__col">' . $content . '</div>';
	}

	/**
	 * Inline SVG icon set (no icon-font request, no external dependency).
	 *
	 * @param string $name Icon name.
	 */
	public static function icon( string $name ): string {
		$icons = array(
			'search' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
			'user'   => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>',
			'heart'  => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 20s-7-4.5-7-9a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 4.5-7 9-7 9Z"/></svg>',
			'cart'   => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 4h2l2.3 11h11L21 7H6"/><circle cx="9" cy="19" r="1.6"/><circle cx="17" cy="19" r="1.6"/></svg>',
			'menu'   => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
			'close'  => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>',
			'grid'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
			'list'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/></svg>',
		);

		/**
		 * Filter the icon set.
		 *
		 * @param array<string, string> $icons Icon markup keyed by name.
		 */
		$icons = (array) apply_filters( 'virgol/icons', $icons );

		return $icons[ $name ] ?? '';
	}
}
