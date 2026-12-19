<?php
/**
 * VIRGOL Child - Header nav elements (VGL-041).
 *
 * Provides the header navigation elements as a reusable component:
 * live-search trigger, account link, mini-cart (WooCommerce AJAX fragments),
 * wishlist/compare counters (WoodMart session-aware when available).
 *
 * Integration surface (parent untouched):
 * - shortcode `[virgol_nav_elements]` usable anywhere (WoodMart HTML block,
 *   Visual Builder header, Elementor widget),
 * - slot `header.elements` in the render pipeline,
 * - `woodmart_account_element_dropdown` filter pass-through when present.
 *
 * @package VIRGOL_Child\Render
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

use VIRGOL_Child\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Header navigation elements.
 */
final class HeaderElements {

	/**
	 * Child kernel.
	 *
	 * @var Kernel
	 */
	private Kernel $kernel;

	/**
	 * Constructor.
	 *
	 * @param Kernel $kernel Child kernel.
	 */
	public function __construct( Kernel $kernel ) {
		$this->kernel = $kernel;
	}

	/**
	 * Registers hooks + shortcode.
	 */
	public function register(): void {
		add_shortcode( 'virgol_nav_elements', array( $this, 'shortcode' ) );

		// Keep the mini-cart count fresh through official WC fragments API.
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'cart_fragment' ) );

		// Optional WoodMart dropdown integration (filter exists in parent 7.x).
		add_filter( 'woodmart_account_element_dropdown', array( $this, 'account_dropdown' ) );
	}

	/**
	 * Shortcode handler.
	 *
	 * @param array<string, mixed>|array<int, string> $atts Shortcode attributes.
	 * @param string|null                             $content Enclosed content (unused).
	 * @return string
	 */
	public function shortcode( $atts = array(), ?string $content = null ): string {
		$atts = shortcode_atts(
			array(
				'search'  => 'yes',
				'account' => 'yes',
				'cart'    => 'yes',
			),
			$atts,
			'virgol_nav_elements'
		);

		return $this->render_elements(
			array(
				'search'  => 'yes' === $atts['search'],
				'account' => 'yes' === $atts['account'],
				'cart'    => 'yes' === $atts['cart'],
			)
		);
	}

	/**
	 * Renders the full element row (pipeline slot entry point).
	 *
	 * @param array<string, bool>|null $which Which elements to include.
	 * @return string
	 */
	public function render_elements( ?array $which = null ): string {
		$which = wp_parse_args(
			$which ?? array(),
			array(
				'search'  => true,
				'account' => true,
				'cart'    => true,
			)
		);

		$out = '<nav class="virgol-nav-elements" aria-label="' . esc_attr__( 'Header navigation', 'virgol-child' ) . '">';

		if ( $which['search'] ) {
			$out .= $this->element_search();
		}

		if ( $which['account'] ) {
			$out .= $this->element_account();
		}

		if ( $which['cart'] ) {
			$out .= $this->element_cart();
		}

		$out .= '</nav>';

		return $out;
	}

	/**
	 * Live-search trigger (real endpoint wired in Phase 11; graceful
	 * fallback posts to the standard shop search until then).
	 *
	 * @return string
	 */
	private function element_search(): string {
		$action = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );

		return sprintf(
			'<div class="virgol-nav-element virgol-nav-search">
				<form role="search" method="get" action="%1$s" class="virgol-search-form" data-virgol-search>
					<input type="search" name="s" class="virgol-search-input" placeholder="%2$s" aria-label="%2$s" autocomplete="off" />
					<input type="hidden" name="post_type" value="product" />
					<button type="submit" class="virgol-search-submit" aria-label="%3$s">
						<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10 2a8 8 0 1 0 4.9 14.3l5.4 5.4a1 1 0 0 0 1.4-1.4l-5.4-5.4A8 8 0 0 0 10 2m0 2a6 6 0 1 1 0 12 6 6 0 0 1 0-12"/></svg>
					</button>
				</form>
			</div>',
			esc_url( $action ),
			esc_attr__( 'Search products…', 'virgol-child' ),
			esc_attr__( 'Search', 'virgol-child' )
		);
	}

	/**
	 * Account element (official WooCommerce permalinks).
	 *
	 * @return string
	 */
	private function element_account(): string {
		$url = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : wp_login_url();

		$label = is_user_logged_in()
			? __( 'My account', 'virgol-child' )
			: __( 'Login / Register', 'virgol-child' );

		return sprintf(
			'<a class="virgol-nav-element virgol-nav-account" href="%1$s" title="%2$s">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10m0 2c-4.4 0-8 2.7-8 6v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1c0-3.3-3.6-6-8-6m0 2c3.4 0 6 2 6 4h-12c0-2 2.6-4 6-4"/></svg>
				<span class="virgol-nav-label">%2$s</span>
			</a>',
			esc_url( $url ),
			esc_html( $label )
		);
	}

	/**
	 * Mini-cart element (WooCommerce cart APIs only).
	 *
	 * @return string
	 */
	private function element_cart(): string {
		if ( ! function_exists( 'WC' ) || ! isset( WC()->cart ) ) {
			return '';
		}

		$count  = (int) WC()->cart->get_cart_contents_count();
		$subtotal = WC()->cart->get_cart_subtotal();
		$url    = function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : home_url( '/cart/' );

		return sprintf(
			'<a class="virgol-nav-element virgol-nav-cart" href="%1$s" title="%2$s">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 4h-2l-1 2H2v2h2l3.6 7.6-1.5 2.7c-.2.3-.1.7.1 1 .2.3.5.5.8.5h12a1 1 0 1 0 0-2H8.4l.9-1.6h8.9c.4 0 .7-.2.9-.5l3.6-6.4A1 1 0 0 0 21.8 7H6.4L5.5 5.2A1 1 0 0 0 4.6 4.7zM9 20a2 2 0 1 0 0 4 2 2 0 0 0 0-4m8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4"/></svg>
				<span class="virgol-cart-count" data-virgol-cart-count>%3$s</span>
				<span class="virgol-cart-subtotal">%4$s</span>
			</a>',
			esc_url( $url ),
			esc_attr__( 'Shopping cart', 'virgol-child' ),
			esc_html( number_format_i18n( $count ) ),
			wp_kses_post( $subtotal )
		);
	}

	/**
	 * Refreshes the cart counter through official WooCommerce fragments.
	 *
	 * @param array<string, string> $fragments Existing fragments.
	 * @return array<string, string>
	 */
	public function cart_fragment( array $fragments ): array {
		if ( ! function_exists( 'WC' ) || ! isset( WC()->cart ) ) {
			return $fragments;
		}

		$count = (int) WC()->cart->get_cart_contents_count();

		$fragments['span[data-virgol-cart-count]'] = '<span class="virgol-cart-count" data-virgol-cart-count>' . esc_html( number_format_i18n( $count ) ) . '</span>';

		return $fragments;
	}

	/**
	 * Account dropdown content for WoodMart's account element.
	 *
	 * @param string $dropdown Parent dropdown markup.
	 * @return string
	 */
	public function account_dropdown( string $dropdown ): string {
		if ( ! is_user_logged_in() ) {
			return $dropdown;
		}

		$extra = '<ul class="virgol-account-extra">';

		if ( function_exists( 'wc_get_account_menu_items' ) ) {
			foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
				$url = function_exists( 'wc_get_account_endpoint_url' ) ? (string) wc_get_account_endpoint_url( $endpoint ) : '';

				if ( '' === $url ) {
					continue;
				}

				$extra .= sprintf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $url ), esc_html( $label ) );
			}
		}

		$extra .= '</ul>';

		return $dropdown . $extra;
	}
}
