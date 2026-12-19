<?php
/**
 * Header and footer composition.
 *
 * Layouts are declarative arrays of rows and elements. The three shipped
 * header layouts are data, not separate templates, so a custom layout can be
 * added with a filter alone.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Builder;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Options\Options;

/**
 * Renders the theme header and footer.
 */
final class Builder {

	/**
	 * Settings.
	 *
	 * @var Options
	 */
	private Options $options;

	/**
	 * Element renderer.
	 *
	 * @var Elements
	 */
	private Elements $elements;

	/**
	 * @param Options $options Settings.
	 */
	public function __construct( Options $options ) {
		$this->options  = $options;
		$this->elements = new Elements( $options );
	}

	/**
	 * Header layout definitions.
	 *
	 * @return array<string, array<int, array{class: string, elements: array<int, string>}>>
	 */
	public function header_layouts(): array {
		$layouts = array(
			'default'  => array(
				array(
					'class'    => 'vg-header__row vg-header__row--main',
					'elements' => array( 'logo', 'primary_nav', 'actions' ),
				),
			),
			'centered' => array(
				array(
					'class'    => 'vg-header__row vg-header__row--top',
					'elements' => array( 'logo', 'actions' ),
				),
				array(
					'class'    => 'vg-header__row vg-header__row--nav',
					'elements' => array( 'primary_nav' ),
				),
			),
			'minimal'  => array(
				array(
					'class'    => 'vg-header__row vg-header__row--main',
					'elements' => array( 'logo', 'actions' ),
				),
			),
		);

		/**
		 * Filter the header layouts.
		 *
		 * @param array<string, array<int, array<string, mixed>>> $layouts Layouts.
		 */
		return (array) apply_filters( 'virgol/builder/header_layouts', $layouts );
	}

	/**
	 * Classes for the header element.
	 */
	public function header_classes(): string {
		$classes = array( 'vg-header', 'vg-header--' . (string) $this->options->get( 'header_layout' ) );

		if ( $this->options->flag( 'header_sticky' ) ) {
			$classes[] = 'vg-header--sticky';
		}

		if ( $this->options->flag( 'header_transparent' ) && ( is_front_page() || is_home() ) ) {
			$classes[] = 'vg-header--transparent';
		}

		/**
		 * Filter header classes.
		 *
		 * @param array<int, string> $classes Classes.
		 */
		$classes = (array) apply_filters( 'virgol/builder/header_classes', $classes );

		return implode( ' ', array_map( 'sanitize_html_class', $classes ) );
	}

	/**
	 * Render the header.
	 */
	public function header(): void {
		$layout  = (string) $this->options->get( 'header_layout' );
		$layouts = $this->header_layouts();
		$rows    = $layouts[ $layout ] ?? $layouts['default'];

		echo '<header id="vg-header" class="' . esc_attr( $this->header_classes() ) . '" role="banner">';
		echo '<div class="vg-container vg-header__inner">';

		foreach ( $rows as $row ) {
			printf( '<div class="%s">', esc_attr( $row['class'] ) );

			foreach ( $row['elements'] as $element ) {
				$this->render_element( $element );
			}

			echo '</div>';
		}

		echo '</div>';
		echo $this->elements->search_panel(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		echo '</header>';

		$this->mobile_nav();
		$this->cart_drawer();
	}

	/**
	 * Render a named element.
	 *
	 * @param string $element Element id.
	 */
	private function render_element( string $element ): void {
		switch ( $element ) {
			case 'logo':
				echo $this->elements->logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in renderer.
				break;

			case 'primary_nav':
				echo $this->elements->primary_nav(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu output.
				break;

			case 'actions':
				echo '<div class="vg-header__actions">';
				echo $this->elements->search(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in renderer.
				echo $this->elements->account(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $this->elements->wishlist(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $this->elements->cart(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $this->elements->menu_toggle(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '</div>';
				break;

			default:
				/**
				 * Render a custom element registered through the layouts filter.
				 *
				 * @param string $element Element id.
				 */
				do_action( 'virgol/builder/element/' . $element );
				break;
		}
	}

	/**
	 * Off-canvas mobile navigation.
	 */
	private function mobile_nav(): void {
		$menu = has_nav_menu( 'mobile' )
			? wp_nav_menu(
				array(
					'theme_location' => 'mobile',
					'container'      => false,
					'menu_class'     => 'vg-mobile-nav__list',
					'depth'          => 3,
					'echo'           => false,
					'fallback_cb'    => false,
				)
			)
			: wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'vg-mobile-nav__list',
					'depth'          => 3,
					'echo'           => false,
					'fallback_cb'    => false,
				)
			);

		echo '<div class="vg-drawer vg-mobile-nav" id="vg-mobile-nav" hidden aria-hidden="true">';
		echo '<div class="vg-drawer__head">';
		echo '<span class="vg-drawer__title">' . esc_html__( 'Menu', 'virgol' ) . '</span>';
		echo '<button type="button" class="vg-icon-btn" data-vg-close aria-label="' . esc_attr__( 'Close menu', 'virgol' ) . '">'
			. Elements::icon( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		echo '</div>';
		echo '<div class="vg-drawer__body">';

		if ( is_string( $menu ) && '' !== $menu ) {
			echo $menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu output.
		} else {
			echo '<p class="vg-drawer__hint">' . esc_html__( 'No menu assigned yet.', 'virgol' ) . '</p>';
		}

		echo '</div></div>';
	}

	/**
	 * Cart drawer shell. Content is filled by WooCommerce fragments.
	 */
	private function cart_drawer(): void {
		if ( ! Compat::has_woocommerce() || ! $this->options->flag( 'cart_drawer' ) ) {
			return;
		}

		echo '<div class="vg-drawer vg-cart-drawer" id="vg-cart-drawer" hidden aria-hidden="true">';
		echo '<div class="vg-drawer__head">';
		echo '<span class="vg-drawer__title">' . esc_html__( 'Your cart', 'virgol' ) . '</span>';
		echo '<button type="button" class="vg-icon-btn" data-vg-close aria-label="' . esc_attr__( 'Close cart', 'virgol' ) . '">'
			. Elements::icon( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		echo '</div>';
		echo '<div class="vg-drawer__body widget_shopping_cart_content" data-vg-cart-body>';
		echo '<div class="vg-cart-drawer__loading">' . esc_html__( 'Loading cart…', 'virgol' ) . '</div>';
		echo '</div></div>';
		echo '<div class="vg-overlay" data-vg-overlay hidden></div>';
	}

	/**
	 * Footer layout definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function footer_layouts(): array {
		$layouts = array(
			'columns-4' => array(
				'columns' => 4,
				'class'   => 'vg-footer--columns-4',
			),
			'columns-3' => array(
				'columns' => 3,
				'class'   => 'vg-footer--columns-3',
			),
			'minimal'   => array(
				'columns' => 1,
				'class'   => 'vg-footer--minimal',
			),
		);

		/**
		 * Filter the footer layouts.
		 *
		 * @param array<string, array<string, mixed>> $layouts Layouts.
		 */
		return (array) apply_filters( 'virgol/builder/footer_layouts', $layouts );
	}

	/**
	 * Render the footer.
	 */
	public function footer(): void {
		$key     = (string) $this->options->get( 'footer_layout' );
		$layouts = $this->footer_layouts();
		$layout  = $layouts[ $key ] ?? $layouts['columns-3'];
		$columns = (int) $layout['columns'];

		echo '<footer id="vg-footer" class="vg-footer ' . esc_attr( (string) $layout['class'] ) . '" role="contentinfo">';
		echo '<div class="vg-container">';

		if ( 'minimal' === $key ) {
			echo '<div class="vg-footer__minimal">';
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => 'nav',
					'container_class' => 'vg-footer__nav',
					'container_aria_label' => __( 'Footer menu', 'virgol' ),
					'menu_class'     => 'vg-footer__menu',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			echo '<p class="vg-footer__copyright">' . esc_html( $this->copyright_text() ) . '</p>';
			echo '</div>';
		} else {
			echo '<div class="vg-footer__grid">';

			for ( $column = 1; $column <= $columns; $column++ ) {
				echo $this->elements->footer_widgets( $column ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by widgets.
			}

			echo '</div>';
			echo '<div class="vg-footer__bar">';
			echo '<p class="vg-footer__copyright">' . esc_html( $this->copyright_text() ) . '</p>';

			if ( Compat::has_woocommerce() && function_exists( 'wc_get_page_permalink' ) ) {
				echo '<nav class="vg-footer__legal" aria-label="' . esc_attr__( 'Store links', 'virgol' ) . '">';
				printf(
					'<a href="%s">%s</a>',
					esc_url( wc_get_page_permalink( 'shop' ) ),
					esc_html__( 'Shop', 'virgol' )
				);
				printf(
					'<a href="%s">%s</a>',
					esc_url( get_privacy_policy_url() ? get_privacy_policy_url() : home_url( '/privacy/' ) ),
					esc_html__( 'Privacy', 'virgol' )
				);
				echo '</nav>';
			}

			echo '</div>';
		}

		echo '</div></footer>';
	}

	/**
	 * Copyright line: setting first, sensible fallback last.
	 */
	private function copyright_text(): string {
		$text = (string) $this->options->get( 'footer_text' );

		if ( '' !== trim( $text ) ) {
			return $text;
		}

		return sprintf(
			/* translators: 1: current year, 2: site name. */
			__( '© %1$s %2$s. All rights reserved.', 'virgol' ),
			gmdate( 'Y' ),
			get_bloginfo( 'name', 'display' )
		);
	}
}
