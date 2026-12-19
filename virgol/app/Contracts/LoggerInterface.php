<?php
/**
 * VIRGOL Core - Logger contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Structured logging contract backed by the `virgol_logs` table.
 */
interface LoggerInterface {

	/**
	 * Writes one entry.
	 *
	 * @param string               $level   debug|info|warning|error.
	 * @param string               $message Message text.
	 * @param array<string, mixed> $context Structured context (JSON encoded).
	 * @param string               $channel Channel, e.g. `core`, `audit`, `events`.
	 * @return int|null Row id or null when suppressed/failed.
	 */
	public function log( string $level, string $message, array $context = array(), string $channel = 'core' ): ?int;

	/**
	 * Audit helper (channel `audit`) for sensitive operations.
	 *
	 * @param string               $action  Action key, e.g. `settings_updated`.
	 * @param string               $subject Subject id, e.g. a module id.
	 * @param array<string, mixed> $details Extra details.
	 */
	public function audit( string $action, string $subject, array $details = array() ): void;

	/**
	 * Reads entries (admin lists, REST).
	 *
	 * @param array<string, mixed> $args level|channel|search|user_id|per_page|page.
	 * @return array<int, array<string, mixed>>
	 */
	public function query( array $args = array() ): array;

	/**
	 * Counts entries matching the same filters as query().
	 *
	 * @param array<string, mixed> $args Same filters as query().
	 */
	public function count( array $args = array() ): int;

	/**
	 * Deletes rows older than N days (retention policy).
	 *
	 * @param int $days Retention window in days.
	 * @return int Deleted row count.
	 */
	public function purge_older_than( int $days ): int;

	/**
	 * Runs the configured retention policy (cron entry point).
	 *
	 * @return int Deleted row count.
	 */
	public function run_retention(): int;
}
