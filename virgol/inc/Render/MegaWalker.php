<?php
/**
 * VIRGOL Child - Mega menu walker.
 *
 * Turns a standard WP nav menu (location `virgol-primary`) into the
 * VIRGOL mega menu contract:
 *   - top-level items  -> horizontal pills,
 *   - second level     -> full-width panel below the item (columns grid),
 *   - CSS class "vgl-hot"/"vgl-new" on a top-level item adds a badge,
 *   - depth limit 2 (deeper items fall back to the panel list).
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
	 * Column counter for the mega panel (max 3 columns of links).
	 *
	 * @var int
	 */
	private int $mega_items = 0;

	/**
	 * Starts a top-level list.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ): void {
		$indent  = str_repeat( "\t", (int) $depth );
		$output .= "\n$indent<div class=\"vgl-mega\"><div class=\"vgl-container\"><ul class=\"vgl-mega__cols\">\n";
		$this->mega_items = 0;
	}

	/**
	 * Ends a list.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ): void {
		$indent  = str_repeat( "\t", (int) $depth );
		$output .= "\n$indent</ul></div></div>\n";
	}

	/**
	 * Starts one item.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ): void {
		$classes   = empty( $item->classes ) ? array() : (array) $item->classes;
		$classes[] = 'vgl-menu__item--d' . (int) $depth;

		// Custom badges via the WP menu CSS-classes field.
		$badge = '';
		if ( 0 === $depth ) {
			foreach ( array( 'vgl-hot', 'vgl-new' ) as $flag ) {
				if ( in_array( $flag, $classes, true ) ) {
					$badge  = '<span class="vgl-menu__badge vgl-menu__badge--' . ( 'vgl-hot' === $flag ? 'hot' : 'new' ) . '">'
						. ( 'vgl-hot' === $flag ? esc_html__( 'داغ', 'virgol-child' ) : esc_html__( 'جدید', 'virgol-child' ) )
						. '</span>';
					$classes[] = 'vgl-menu__item--' . sanitize_html_class( substr( $flag, 4 ) );
					break;
				}
			}
		}

		$has_children = in_array( 'menu-item-has-children', $classes, true );
		if ( $has_children ) {
			$classes[] = 0 === $depth ? 'vgl-menu__item--mega' : 'vgl-mega__col';
		}

		$class_names = implode( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args, $depth ) ); // phpcs:ignore WordPress.NamingConventions

		$output .= '<li class="' . esc_attr( $class_names ) . '">';

		$atts = array(
			'href'   => $item->url ?? '#',
			'title'  => $item->attr_title ?? '',
			'target' => ( $item->target ?? '' ) ?: null,
			'rel'    => ( $item->xfn ?? '' ) ?: null,
		);
		$attrs = '';
		foreach ( $atts as $key => $value ) {
			if ( '' !== (string) $value && null !== $value ) {
				$attrs .= ' ' . $key . '="' . esc_attr( (string) $value ) . '"';
			}
		}

		$output .= '<a' . $attrs . '>';
		$output .= '<span class="vgl-menu__label">' . esc_html( (string) ( $item->title ?? '' ) ) . '</span>';
		$output .= $badge;

		if ( $has_children && 0 === $depth ) {
			$output .= '<svg class="vgl-menu__caret" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m6 15 6-6 6 6"/></svg>';
		}
		$output .= '</a>';
	}

	/**
	 * Ends one item.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ): void {
		$output .= "</li>\n";
	}
}
