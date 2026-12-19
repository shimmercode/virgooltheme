<?php
/**
 * VIRGOL Child — Mega menu walker.
 *
 * Turns a standard WordPress nav menu (location `virgol-primary`) into the VIRGOL
 * navigation system:
 *
 *   - depth 0  → horizontal items; a parent item opens a full-width panel;
 *   - depth 1  → panel columns (count from item meta, default auto);
 *   - depth 2+ → nested submenu inside the panel;
 *   - item meta → icon, badge text/tone, featured product, banner image + link.
 *
 * Accessibility contract: each parent renders a separate toggle button with
 * `aria-expanded`, `aria-controls` and an id target; the panel is a region with a
 * label; keyboard behaviour (arrow keys, Escape, focus return) lives in
 * `assets/js/virgol-chrome.js`. Nothing here requires JavaScript to read the menu:
 * the links are always present and the panel is not `display:none`-only.
 *
 * @package VIRGOL_Child\Render
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

defined( 'ABSPATH' ) || exit;

/**
 * Mega menu walker.
 */
class MegaWalker extends \Walker_Nav_Menu {

	/**
	 * Columns for the panel currently being rendered.
	 *
	 * @var int
	 */
	private int $panel_cols = 0;

	/**
	 * Extra panel content (featured product, banner) for the open panel.
	 *
	 * @var string
	 */
	private string $panel_extras = '';

	/**
	 * Panel id for aria-controls.
	 *
	 * @var string
	 */
	private string $panel_id = '';

	/**
	 * Opens a list. Depth 0 opens the mega panel, deeper opens a nested list.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param \stdClass|null $args Args.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ): void {
		$indent = str_repeat( "\t", (int) $depth );

		if ( 0 === $depth ) {
			$cols = $this->panel_cols > 0 ? (string) $this->panel_cols : 'auto';
			$output .= "\n{$indent}<div class=\"vgl-mega\" id=\"" . esc_attr( $this->panel_id ) . "\" data-cols=\"" . esc_attr( $cols ) . "\">"
				. "\n{$indent}\t<div class=\"vgl-container vgl-mega__inner\">"
				. "\n{$indent}\t\t<ul class=\"vgl-mega__cols\">\n";

			return;
		}

		$output .= "\n$indent<ul class=\"vgl-mega__sub\">\n";
	}

	/**
	 * Closes a list, appending panel extras for depth 0.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param \stdClass|null $args Args.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ): void {
		$indent = str_repeat( "\t", (int) $depth );

		if ( 0 === $depth ) {
			$output .= "$indent\t\t</ul>\n";

			if ( '' !== $this->panel_extras ) {
				$output .= "$indent\t\t" . $this->panel_extras . "\n";
			}

			$output .= "$indent\t</div>\n$indent</div>\n";
			$this->panel_extras = '';
			$this->panel_cols   = 0;

			return;
		}

		$output .= "$indent</ul>\n";
	}

	/**
	 * Opens one item.
	 *
	 * @param string   $output Output.
	 * @param \WP_Post $item   Menu item.
	 * @param int      $depth  Depth.
	 * @param \stdClass|null $args Args.
	 * @param int      $id     Item id.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ): void {
		$classes   = empty( $item->classes ) ? array() : (array) $item->classes;
		$classes[] = 'vgl-menu__item--d' . (int) $depth;

		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$fields       = MenuItemFields::get( (int) $item->ID );

		// Legacy CSS-class badges keep working alongside the meta fields.
		$badge_text = (string) $fields['_virgol_badge'];
		$badge_tone = (string) $fields['_virgol_badge_tone'];

		if ( '' === $badge_text ) {
			foreach ( array( 'vgl-hot' => 'hot', 'vgl-new' => 'new', 'vgl-sale' => 'sale' ) as $flag => $tone ) {
				if ( in_array( $flag, $classes, true ) ) {
					$badge_tone = $tone;
					$badge_text = 'hot' === $tone ? __( 'داغ', 'virgol-child' ) : ( 'new' === $tone ? __( 'جدید', 'virgol-child' ) : __( 'تخفیف', 'virgol-child' ) );
					break;
				}
			}
		}

		if ( $has_children ) {
			$classes[] = 0 === $depth ? 'vgl-menu__item--mega' : 'vgl-mega__col';
		}

		if ( 0 === $depth && $has_children ) {
			$this->panel_cols   = (int) $fields['_virgol_cols'];
			$this->panel_id     = 'vgl-mega-' . (int) $item->ID;
			$this->panel_extras = $this->panel_extras( $fields, (int) $item->ID );
		}

		$class_names = implode( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args, $depth ) );

		$output .= '<li class="' . esc_attr( $class_names ) . '"' . ( $has_children ? ' data-has-panel="1"' : '' ) . '>';

		if ( ! empty( $fields['_virgol_icon'] ) ) {
			$output .= '<span class="vgl-menu__icon dashicons ' . esc_attr( (string) $fields['_virgol_icon'] ) . '" aria-hidden="true"></span>';
		}

		$atts = array(
			'href'   => $item->url ?? '#',
			'title'  => $item->attr_title ?? '',
			'target' => ( $item->target ?? '' ) ? (string) $item->target : '',
			'rel'    => ( $item->xfn ?? '' ) ? (string) $item->xfn : '',
		);
		$attrs = '';
		foreach ( $atts as $key => $value ) {
			if ( '' !== (string) $value ) {
				$attrs .= ' ' . $key . '="' . esc_attr( (string) $value ) . '"';
			}
		}

		$output .= '<a' . $attrs . '>';
		$output .= '<span class="vgl-menu__label">' . esc_html( (string) ( $item->title ?? '' ) ) . '</span>';

		if ( '' !== $badge_text ) {
			$output .= '<span class="vgl-menu__badge vgl-menu__badge--' . esc_attr( sanitize_html_class( $badge_tone ) ) . '">'
				. esc_html( $badge_text ) . '</span>';
		}

		$output .= '</a>';

		if ( $has_children ) {
			$controls = 0 === $depth ? ' aria-controls="' . esc_attr( $this->panel_id ) . '"' : '';

			$output .= '<button type="button" class="vgl-menu__toggle" aria-expanded="false" aria-haspopup="true"' . $controls
				. ' aria-label="' . esc_attr( sprintf( __( 'باز کردن زیرمنوی %s', 'virgol-child' ), (string) ( $item->title ?? '' ) ) ) . '">'
				. '<svg class="vgl-menu__caret" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m6 15 6-6 6 6"/></svg>'
				. '</button>';
		}
	}

	/**
	 * Closes one item.
	 *
	 * @param string   $output Output.
	 * @param \WP_Post $item   Item.
	 * @param int      $depth  Depth.
	 * @param \stdClass|null $args Args.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ): void {
		$output .= "</li>\n";
	}

	/**
	 * Featured product and banner slots for a panel: real data only.
	 *
	 * The featured slot renders the product card engine when the product exists.
	 * A banner renders only for an existing attachment. Nothing is invented when
	 * either is missing or WooCommerce is absent.
	 *
	 * @param array<string, mixed> $fields  Item fields.
	 * @param int                  $item_id Item id.
	 */
	private function panel_extras( array $fields, int $item_id ): string {
		$out = '';

		$featured = (int) $fields['_virgol_featured'];

		if ( $featured > 0 && function_exists( 'wc_get_product' ) && class_exists( 'WooCommerce' ) ) {
			$product = wc_get_product( $featured );

			if ( $product && is_object( $product ) && method_exists( $product, 'get_id' ) ) {
				$renderer = new \VIRGOL\VisualBuilder\Product\CardRenderer();
				$card     = $renderer->render( $product, array( 'preset' => 'minimal', 'show_add_to_cart' => false ) );

				if ( '' !== $card ) {
					$out .= '<div class="vgl-mega__featured" data-item="' . (int) $item_id . '">'
						. '<span class="vgl-mega__featured-title">' . esc_html__( 'پیشنهاد ویژه', 'virgol-child' ) . '</span>'
						. $card . '</div>';
				}
			}
		}

		$banner = (int) $fields['_virgol_banner'];

		if ( $banner > 0 ) {
			$image = wp_get_attachment_image( $banner, 'medium', false, array( 'class' => 'vgl-mega__banner-img', 'loading' => 'lazy' ) );

			if ( '' !== $image ) {
				$url = (string) $fields['_virgol_banner_url'];

				$out .= '<div class="vgl-mega__banner">'
					. ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' : '' )
					. $image // escaped by wp_get_attachment_image
					. ( '' !== $url ? '</a>' : '' )
					. '</div>';
			}
		}

		return $out;
	}
}
