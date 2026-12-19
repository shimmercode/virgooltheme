<?php
/**
 * PSR-4 style autoloader for the Virgol namespace.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Maps Virgol\Foo\Bar to <inc>/Foo/Bar.php.
 */
final class Autoloader {

	private const PREFIX = 'Virgol\\';

	/**
	 * Absolute path to the class root.
	 *
	 * @var string
	 */
	private string $base;

	/**
	 * @param string $base Directory that contains the namespace folders.
	 */
	public function __construct( string $base ) {
		$this->base = rtrim( $base, '/\\' ) . '/';
	}

	/**
	 * Register the autoloader.
	 */
	public function register(): void {
		spl_autoload_register( array( $this, 'load' ) );
	}

	/**
	 * Resolve and require a class file when it belongs to our namespace.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public function load( string $class ): void {
		if ( 0 !== strncmp( $class, self::PREFIX, strlen( self::PREFIX ) ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::PREFIX ) );
		$path     = $this->base . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
