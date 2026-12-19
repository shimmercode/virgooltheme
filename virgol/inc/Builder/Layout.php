<?php
/**
 * Builder module: services, widget areas and body classes.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Builder;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Core\Module;

/**
 * Wires the builder into WordPress.
 */
final class Layout extends Module {

	/**
	 * Register the builder service and hooks.
	 */
	public function register(): void {
		$builder = new Builder( $this->container->get( 'options' ) );

		$this->container->share( 'builder', $builder );

		add_action( 'widgets_init', array( $this, 'widget_areas' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'wp_page_menu_args', array( $this, 'page_menu_args' ) );
	}

	/**
	 * Footer widget areas.
	 */
	public function widget_areas(): void {
		for ( $column = 1; $column <= 4; $column++ ) {
			register_sidebar(
				array(
					'id'            => 'footer-' . $column,
					'name'          => sprintf(
						/* translators: %d: column number. */
						__( 'Footer column %d', 'virgol' ),
						$column
					),
					'description'   => __( 'Widgets shown in this footer column.', 'virgol' ),
					'before_widget' => '<section id="%1$s" class="widget %2$s">',
					'after_widget'  => '</section>',
					'before_title'  => '<h2 class="widget-title">',
					'after_title'   => '</h2>',
				)
			);
		}

		register_sidebar(
			array(
				'id'            => 'sidebar-shop',
				'name'          => __( 'Shop sidebar', 'virgol' ),
				'description'   => __( 'Filters and widgets shown beside the product archive.', 'virgol' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget-title">',
				'after_title'   => '</h2>',
			)
		);

		register_sidebar(
			array(
				'id'            => 'sidebar-blog',
				'name'          => __( 'Blog sidebar', 'virgol' ),
				'description'   => __( 'Widgets shown beside posts and archives.', 'virgol' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget-title">',
				'after_title'   => '</h2>',
			)
		);
	}

	/**
	 * Body classes that reflect real settings.
	 *
	 * @param array<int, string> $classes Existing classes.
	 *
	 * @return array<int, string>
	 */
	public function body_class( array $classes ): array {
		$options = $this->container->get( 'options' );

		$classes[] = 'vg-body';
		$classes[] = 'vg-header-' . sanitize_html_class( (string) $options->get( 'header_layout' ) );
		$classes[] = 'vg-footer-' . sanitize_html_class( (string) $options->get( 'footer_layout' ) );
		$classes[] = 'vg-card-' . sanitize_html_class( (string) $options->get( 'card_layout' ) );
		$classes[] = 'vg-hover-' . sanitize_html_class( (string) $options->get( 'card_hover' ) );

		if ( Compat::is_rtl() ) {
			$classes[] = 'vg-rtl';
		}

		if ( Compat::is_elementor_edit_mode() ) {
			$classes[] = 'vg-elementor-editing';
		}

		if ( $options->flag( 'header_sticky' ) ) {
			$classes[] = 'vg-has-sticky-header';
		}

		return $classes;
	}

	/**
	 * Keep the page-list fallback menu markup consistent.
	 *
	 * @param array<string, mixed> $args Menu args.
	 *
	 * @return array<string, mixed>
	 */
	public function page_menu_args( array $args ): array {
		$args['menu_class'] = $args['menu_class'] ?? 'vg-nav__list';

		return $args;
	}
}
