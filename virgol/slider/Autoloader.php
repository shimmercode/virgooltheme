<?php
/**
 * VIRGOL Motion Slider - autoloader.
 *
 * PSR-4 style: VGL\MotionSlider\ -> inc/.
 *
 * @package VIRGOL\MotionSlider
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Package autoloader.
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
		if ( 0 !== strpos( $class, 'VGL\\MotionSlider\\' ) ) {
			return;
		}

		$rel  = str_replace( '\\', '/', substr( $class, strlen( 'VGL\\MotionSlider\\' ) ) );
		$path = VIRGOL_MS_DIR . $rel . '.php';

		if ( is_file( $path ) ) {
			require_once $path;
		}
	}
}
