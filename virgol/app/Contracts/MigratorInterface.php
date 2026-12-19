<?php
/**
 * VIRGOL Core - Migration manager contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Versioned migration contract (forward-only, ledger-based).
 * The ledger row per migration lives in `virgol_migrations` exactly as
 * defined by the canonical schema v1.2.
 */
interface MigratorInterface {

	/**
	 * Registers a migration class.
	 *
	 * @param string $package Package slug, e.g. `core`.
	 * @param string $module  Module slug, e.g. `core` for core-wide schema.
	 * @param string $version Migration version, e.g. `1.0.0`.
	 * @param string $class   Class implementing MigrationInterface.
	 */
	public function register( string $package, string $module, string $version, string $class ): void;

	/**
	 * Runs all pending migrations (idempotent; stops on first failure).
	 *
	 * @return array<string, mixed> Summary {ran, failed, skipped, errors}.
	 */
	public function migrate(): array;

	/**
	 * Whether pending migrations exist.
	 */
	public function needs_upgrade(): bool;

	/**
	 * Highest successfully applied version of the `core` package.
	 *
	 * @return string Version string or `0.0.0`.
	 */
	public function current_version(): string;

	/**
	 * Ledger rows + pending queue (dashboard/REST).
	 *
	 * @return array<string, mixed> {rows, pending}.
	 */
	public function status(): array;
}
