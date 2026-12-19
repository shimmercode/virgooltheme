<?php
/**
 * VIRGOL Core - PSR-4 style autoloader.
 *
 * Maps `VIRGOL\Core\` classes to `src/` so packages never require() each
 * other's files (platform-communication law v1.2, amendment 1).
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class autoloader for the core package.
 */
final class Autoloader {

	/**
	 * Registers the autoloader on the SPL stack.
	 */
	public static function register(): void {
		spl_autoload_register( array( self::class, 'autoload' ), true, true );
	}

	/**
	 * Loads a VIRGOL\Core class file.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function autoload( string $class ): void {
		if ( 0 !== strpos( $class, 'VIRGOL\\Core\\' ) ) {
			return;
		}

		$relative = str_replace( '\\', '/', substr( $class, strlen( 'VIRGOL\\Core\\' ) ) );
		$file     = VIRGOL_CORE_DIR . $relative . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
