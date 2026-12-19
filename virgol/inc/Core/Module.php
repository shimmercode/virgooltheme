<?php
/**
 * Module contract.
 *
 * A module is a self-contained feature that registers its own hooks. Modules
 * must not assume optional plugins are present.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Base class for all VIRGOL modules.
 */
abstract class Module {

	/**
	 * Shared services.
	 *
	 * @var Container
	 */
	protected Container $container;

	/**
	 * @param Container $container Shared services.
	 */
	public function __construct( Container $container ) {
		$this->container = $container;
	}

	/**
	 * Register hooks. Called once, on `after_setup_theme` priority 5.
	 */
	abstract public function register(): void;

	/**
	 * Module identifier used by filters and debug output.
	 */
	public function id(): string {
		$class = static::class;
		$pos   = strrpos( $class, '\\' );

		return strtolower( str_replace( '\\', '-', false === $pos ? $class : substr( $class, $pos + 1 ) ) );
	}
}
