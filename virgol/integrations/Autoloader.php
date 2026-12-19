<?php
/**
 * VIRGOL Elementor - autoloader.
 *
 * @package VIRGOL\Elementor
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor;

defined( 'ABSPATH' ) || exit;

/**
 * PSR-4 style autoloader (VIRGOL\Elementor\ -> inc/).
 */
final class Autoloader {

	/**
	 * Registered flag.
	 *
	 * @var bool
	 */
	private static bool $registered = false;

	/**
	 * Registers the autoloader.
	 */
	public static function register(): void {
		if ( self::$registered ) {
			return;
		}

		self::$registered = true;

		spl_autoload_register( array( self::class, 'load' ) );
	}

	/**
	 * Loads a class file.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function load( string $class ): void {
		if ( 0 !== strpos( $class, 'VIRGOL\\Elementor\\' ) ) {
			return;
		}

		$rel  = str_replace( '\\', '/', substr( $class, strlen( 'VIRGOL\\Elementor\\' ) ) );
		$path = VIRGOL_EL_DIR . $rel . '.php';

		if ( is_file( $path ) ) {
			require_once $path;
		}
	}
}
