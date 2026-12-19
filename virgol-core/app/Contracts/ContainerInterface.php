<?php
/**
 * VIRGOL Core - Service container contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal container contract shared across the six packages.
 */
interface ContainerInterface {

	/**
	 * Registers a lazily-created, shared service factory.
	 *
	 * @param string   $id      Service id, e.g. `logger`.
	 * @param callable $factory Factory receiving the container.
	 */
	public function singleton( string $id, callable $factory ): void;

	/**
	 * Resolves a service (creates once, returns the same instance after).
	 *
	 * @param string $id Service id.
	 * @return object The resolved service.
	 * @throws \RuntimeException When the id is unknown.
	 */
	public function get( string $id ): object;

	/**
	 * Whether an id is registered.
	 *
	 * @param string $id Service id.
	 */
	public function has( string $id ): bool;
}
