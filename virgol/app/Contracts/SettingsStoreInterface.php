<?php
/**
 * VIRGOL Core - Settings store contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Settings persistence contract. Every registered field carries a schema
 * (type, default, bounds, options) and its value is sanitized on write.
 */
interface SettingsStoreInterface {

	/**
	 * Reads one setting (falls back to the schema default).
	 *
	 * @param string $id Setting id, e.g. `logging.level`.
	 * @return mixed Value or null when unknown.
	 */
	public function get( string $id );

	/**
	 * Writes one setting after schema sanitization.
	 *
	 * @param string $id    Setting id.
	 * @param mixed  $value Raw value.
	 * @return mixed The sanitized value actually stored.
	 */
	public function set( string $id, $value );

	/**
	 * Writes many settings at once; returns the change diff.
	 *
	 * @param array<string, mixed> $values id => raw value.
	 * @return array<int, array<string, mixed>> Changed entries {id, old, new}.
	 */
	public function set_many( array $values ): array;

	/**
	 * All settings: schema defaults merged with stored values.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array;
}
