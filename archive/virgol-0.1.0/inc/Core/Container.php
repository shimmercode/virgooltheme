<?php
/**
 * Minimal service container.
 *
 * Deliberately small: no reflection magic, no auto-wiring. Services are
 * registered by factories so that tests can swap implementations.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Container of shared services.
 */
final class Container {

	/**
	 * Factories keyed by service id.
	 *
	 * @var array<string, callable>
	 */
	private array $factories = array();

	/**
	 * Resolved instances keyed by service id.
	 *
	 * @var array<string, mixed>
	 */
	private array $instances = array();

	/**
	 * Register a lazy factory.
	 *
	 * @param string   $id      Service id.
	 * @param callable $factory Factory receiving the container.
	 */
	public function set( string $id, callable $factory ): void {
		$this->factories[ $id ] = $factory;
		unset( $this->instances[ $id ] );
	}

	/**
	 * Register an already built instance.
	 *
	 * @param string $id       Service id.
	 * @param mixed  $instance Service instance.
	 */
	public function share( string $id, $instance ): void {
		$this->instances[ $id ] = $instance;
	}

	/**
	 * Whether a service is known.
	 *
	 * @param string $id Service id.
	 */
	public function has( string $id ): bool {
		return isset( $this->instances[ $id ] ) || isset( $this->factories[ $id ] );
	}

	/**
	 * Resolve a service, or return a default when unknown.
	 *
	 * @param string $id      Service id.
	 * @param mixed  $default Fallback value.
	 *
	 * @return mixed
	 */
	public function get( string $id, $default = null ) {
		if ( isset( $this->instances[ $id ] ) ) {
			return $this->instances[ $id ];
		}

		if ( ! isset( $this->factories[ $id ] ) ) {
			return $default;
		}

		$instance              = call_user_func( $this->factories[ $id ], $this );
		$this->instances[ $id ] = $instance;

		return $instance;
	}
}
