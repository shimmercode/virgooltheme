<?php
/**
 * VIRGOL Child - PSR-4 style autoloader.
 *
 * Maps `VIRGOL_Child\` classes to `inc/` directory files
 * (VIRGOL_Child\Design\FrontendAssets -> inc/Design/FrontendAssets.php).
 *
 * @package VIRGOL_Child
 */

declare( strict_types = 1 );

namespace VIRGOL_Child;

defined( 'ABSPATH' ) || exit;

/**
 * Simple autoloader for the child theme.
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
		if ( 0 !== strpos( $class, 'VIRGOL_Child\\' ) ) {
			return;
		}

		$rel  = str_replace( '\\', '/', substr( $class, strlen( 'VIRGOL_Child\\' ) ) );
		$path = VIRGOL_CHILD_DIR . 'inc/' . $rel . '.php';

		if ( is_file( $path ) ) {
			require_once $path;
		}
	}
}
