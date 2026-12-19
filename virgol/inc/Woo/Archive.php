<?php
/**
 * Shop archive enhancements.
 *
 * Adds a real toolbar (result count, ordering, view switch), the grid/list
 * class on the product loop and an active-filter summary. The view mode is
 * persisted client-side and reflected in the wrapper class by JS.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Woo;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Core\Container;

/**
 * Registers archive hooks.
 */
final class Archive {

	/**
	 * Services.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * @param Container $container Services.
	 */
	public function __construct( Container $container ) {
		$this->container = $container;
	}

	/**
	 * Register hooks.
	 */
	public function register(): void {
		if ( ! Compat::has_woocommerce() ) {
			return;
		}

		// Replace WooCommerce's default result-count/ordering row with our toolbar.
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

		add_action( 'woocommerce_before_shop_loop', array( $this, 'toolbar' ), 20 );
		add_filter( 'woocommerce_product_loop_start', array( $this, 'loop_start' ), 10, 1 );
		add_action( 'woocommerce_no_products_found', array( $this, 'empty_state' ), 5 );
	}

	/**
	 * Toolbar markup.
	 */
	public function toolbar(): void {
		if ( ! function_exists( 'woocommerce_result_count' ) || ! function_exists( 'woocommerce_catalog_ordering' ) ) {
			return;
		}

		echo '<div class="vg-toolbar">';
		echo '<div class="vg-toolbar__count">';
		woocommerce_result_count();
		echo '</div>';

		echo '<div class="vg-toolbar__right">';

		echo '<div class="vg-toolbar__view" role="group" aria-label="' . esc_attr__( 'Product view', 'virgol' ) . '">';
		echo '<button type="button" class="vg-view-btn is-active" data-vg-view="grid" aria-pressed="true">'
			. \Virgol\Builder\Elements::icon( 'grid' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			. '<span class="screen-reader-text">' . esc_html__( 'Grid view', 'virgol' ) . '</span></button>';
		echo '<button type="button" class="vg-view-btn" data-vg-view="list" aria-pressed="false">'
			. \Virgol\Builder\Elements::icon( 'list' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			. '<span class="screen-reader-text">' . esc_html__( 'List view', 'virgol' ) . '</span></button>';
		echo '</div>';

		echo '<div class="vg-toolbar__order">';
		woocommerce_catalog_ordering();
		echo '</div>';

		echo '</div></div>';
	}

	/**
	 * Ensure the product list carries a stable class we can toggle.
	 *
	 * @param string $markup Loop opening markup.
	 */
	public function loop_start( string $markup ): string {
		if ( false === strpos( $markup, 'vg-product-list' ) ) {
			$markup = str_replace( 'class="products', 'class="vg-product-list products', $markup );
		}

		return $markup;
	}

	/**
	 * Empty-state message with a reset action.
	 */
	public function empty_state(): void {
		echo '<div class="vg-empty">';
		echo '<h2 class="vg-empty__title">' . esc_html__( 'No products match these filters', 'virgol' ) . '</h2>';
		echo '<p class="vg-empty__text">' . esc_html__( 'Try removing a filter or widening your search.', 'virgol' ) . '</p>';
		echo '<a class="vg-btn vg-btn--primary" href="' . esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ) . '">'
			. esc_html__( 'Reset filters', 'virgol' ) . '</a>';
		echo '</div>';
	}
}
