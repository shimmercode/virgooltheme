<?php
/**
 * VIRGOL Elementor - Widget registrar.
 *
 * Phase 2 scope: hook wiring only (proves the Elementor extension points).
 * Widget classes are added from Phase 13 onward via the same official API.
 *
 * @package VIRGOL\Elementor
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the VIRGOL Elementor category and future widgets.
 */
final class WidgetRegistrar {

	/**
	 * Hooks into the official Elementor registration APIs.
	 */
	public static function init(): void {
		add_action( 'elementor/elements/categories_register', [ self::class, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ self::class, 'register_widgets' ] );
	}

	/**
	 * Adds the `virgol` widget category.
	 */
	public static function register_category(): void {
		$manager = \Elementor\Plugin::instance()->elements_manager;

		if ( ! $manager ) {
			return;
		}

		$manager->add_category(
			'virgol',
			[
				'title' => __( 'VIRGOL', 'virgol-elementor' ),
				'icon'  => 'eicon-parallax',
			]
		);
	}

	/**
	 * Registers widgets (empty in Phase 2 - populated from Phase 13).
	 */
	public static function register_widgets(): void {
		/**
		 * Fires so future widget classes can be registered in one place.
		 */
		do_action( 'virgol/elementor/register_widgets' );
	}
}
