<?php
/**
 * Module registry.
 *
 * The registry is the only place that knows which modules exist. Modules are
 * filterable so child themes and sites can disable a feature without editing
 * core files.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Lists the module classes to boot.
 */
final class Modules {

	/**
	 * Module class names in boot order.
	 *
	 * @return array<int, class-string<Module>>
	 */
	public static function classes(): array {
		$classes = array(
			\Virgol\Support\Assets::class,
			\Virgol\Design\Styles::class,
			\Virgol\Builder\Layout::class,
			\Virgol\Admin\Panel::class,
			\Virgol\Woo\Integration::class,
			\Virgol\Elementor\Integration::class,
			\Virgol\Setup\Optimizations::class,
		);

		/**
		 * Filter the module list.
		 *
		 * @param array<int, class-string<Module>> $classes Module classes.
		 */
		$classes = (array) apply_filters( 'virgol/modules', $classes );

		return array_values(
			array_filter(
				$classes,
				static function ( $class ) {
					return class_exists( $class ) && is_subclass_of( $class, Module::class );
				}
			)
		);
	}
}
