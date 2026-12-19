<?php
/**
 * VIRGOL Visual Builder - autoloader.
 *
 * @package VIRGOL\VisualBuilder
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * PSR-4 style autoloader (VIRGOL\VisualBuilder\ -> inc/).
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
		if ( 0 !== strpos( $class, 'VIRGOL\\VisualBuilder\\' ) ) {
			return;
		}

		$rel  = str_replace( '\\', '/', substr( $class, strlen( 'VIRGOL\\VisualBuilder\\' ) ) );
		$path = VIRGOL_VB_DIR . $rel . '.php';

		if ( is_file( $path ) ) {
			require_once $path;
		}
	}
}
