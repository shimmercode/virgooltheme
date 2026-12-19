<?php
/**
 * VIRGOL Core - Single migration contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * One versioned migration. `up()` must be idempotent-safe to run exactly
 * once per environment; any thrown exception marks the ledger row `failed`
 * and aborts the batch.
 */
interface MigrationInterface {

	/**
	 * Unique migration name (ledger identity together with package+module).
	 */
	public function name(): string;

	/**
	 * Migration version, e.g. `1.0.0`.
	 */
	public function version(): string;

	/**
	 * Applies the migration.
	 */
	public function up(): void;
}
