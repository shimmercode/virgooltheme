<?php
/**
 * Elementor integration.
 *
 * Registers a widget category and the theme's widgets. Elementor is optional:
 * without it this module registers nothing and the theme renders its own
 * templates. No Elementor Pro feature is required anywhere.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Elementor;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Core\Module;

/**
 * Elementor wiring.
 */
final class Integration extends Module {

	/**
	 * Register hooks only when Elementor is present.
	 */
	public function register(): void {
		if ( ! Compat::has_elementor() ) {
			return;
		}

		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'editor_preview_styles' ) );
	}

	/**
	 * Add the VIRGOL category to the widget panel.
	 *
	 * @param object $manager Elementor categories manager.
	 */
	public function register_category( $manager ): void {
		if ( ! is_object( $manager ) || ! method_exists( $manager, 'add_category' ) ) {
			return;
		}

		$manager->add_category(
			'virgol',
			array(
				'title' => __( 'VIRGOL', 'virgol' ),
				'icon'  => 'eicon-woocommerce',
			)
		);
	}

	/**
	 * Register widgets.
	 *
	 * @param object $manager Elementor widgets manager.
	 */
	public function register_widgets( $manager ): void {
		if ( ! is_object( $manager ) || ! method_exists( $manager, 'register' ) ) {
			return;
		}

		$widgets = array(
			new Widgets\Products( array(), $this->container ),
			new Widgets\SectionTitle( array(), $this->container ),
		);

		/**
		 * Filter the Elementor widgets registered by VIRGOL.
		 *
		 * @param array<int, object> $widgets Widget instances.
		 */
		$widgets = (array) apply_filters( 'virgol/elementor/widgets', $widgets );

		foreach ( $widgets as $widget ) {
			if ( is_object( $widget ) ) {
				$manager->register( $widget );
			}
		}
	}

	/**
	 * Keep the editor preview visually consistent with the front end.
	 */
	public function editor_preview_styles(): void {
		$css = VIRGOL_DIR . '/assets/css/base.css';

		wp_enqueue_style(
			'virgol-elementor-preview',
			VIRGOL_URI . '/assets/css/base.css',
			array(),
			is_readable( $css ) ? (string) filemtime( $css ) : VIRGOL_VERSION
		);
	}
}
