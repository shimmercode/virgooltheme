<?php
/**
 * VIRGOL Child - Shop toolbar (VGL-032).
 *
 * Sort dropdown + result count + view-mode toggle + shop shortcode shell.
 * The toolbar markup carries data attributes consumed by virgol-shop.js;
 * sorting goes through the same `virgol/v1/shop/filter` REST route.
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Shop toolbar.
 */
final class Toolbar {

	/**
	 * Sort options (official orderby set).
	 *
	 * @return array<string, string>
	 */
	public static function sort_options(): array {
		return array(
			'date'       => __( 'Newest', 'virgol-child' ),
			'popularity' => __( 'Most popular', 'virgol-child' ),
			'rating'     => __( 'Highest rating', 'virgol-child' ),
			'price'      => __( 'Cheapest', 'virgol-child' ),
			'price-desc' => __( 'Most expensive', 'virgol-child' ),
			'menu_order' => __( 'Default order', 'virgol-child' ),
		);
	}

	/**
	 * Registers hooks + shortcode.
	 */
	public function register(): void {
		add_shortcode( 'virgol_shop_toolbar', array( $this, 'shortcode' ) );
	}

	/**
	 * Shortcode handler.
	 *
	 * @param array<int, string>|array<string, mixed> $atts Attributes.
	 * @param string|null                             $content Enclosed.
	 * @return string
	 */
	public function shortcode( $atts = array(), ?string $content = null ): string {
		return $this->render();
	}

	/**
	 * Renders the toolbar.
	 */
	public function render(): string {
		$options = '';

		foreach ( self::sort_options() as $value => $label ) {
			$options .= sprintf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $value ),
				selected( 'date' === $value, true, false ),
				esc_html( $label )
			);
		}

		$view = sprintf(
			'<div class="virgol-view-toggle" data-virgol-view-toggle>
				<button type="button" class="is-active" data-view="grid" aria-label="%1$s">%2$s</button>
				<button type="button" data-view="list" aria-label="%3$s">%4$s</button>
			</div>',
			esc_attr__( 'Grid view', 'virgol-child' ),
			'▦',
			esc_attr__( 'List view', 'virgol-child' ),
			'☰'
		);

		return sprintf(
			'<div class="virgol-toolbar" data-virgol-toolbar>
				<div class="virgol-toolbar__count">%1$s</div>
				<div class="virgol-toolbar__actions">
					%2$s
					<select class="virgol-toolbar__sort" data-virgol-sort aria-label="%3$s">%4$s</select>
				</div>
			</div>',
			esc_html__( 'Loading…', 'virgol-child' ),
			$view,
			esc_attr__( 'Sort products', 'virgol-child' ),
			$options
		);
	}

	/**
	 * Pagination sentinel for infinite scroll (client binds).
	 */
	public static function infinite_sentinel(): string {
		return '<div class="virgol-infinite-sentinel" data-virgol-infinite-sentinel aria-hidden="true"></div>';
	}
}
