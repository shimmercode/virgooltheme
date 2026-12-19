<?php
/**
 * VIRGOL Core - Rate limiter (canonical schema table 3).
 *
 * Atomic fixed-window limiter on `virgol_rate_limits` using
 * INSERT ... ON DUPLICATE KEY UPDATE - the pattern approved in the
 * canonical schema (no CHECK/ENUM, portable on MySQL 8.0+ / MariaDB 10.6+).
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\REST;

use VIRGOL\Core\Database\Schema;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed-window rate limiter.
 */
final class RateLimiter {

	/**
	 * Window length in seconds.
	 *
	 * @var int
	 */
	private const WINDOW = 60;

	/**
	 * Settings store.
	 *
	 * @var SettingsStore
	 */
	private SettingsStore $settings;

	/**
	 * Constructor.
	 *
	 * @param SettingsStore $settings Settings store.
	 */
	public function __construct( SettingsStore $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Bucket key for a request.
	 *
	 * @param string $scope Route scope, e.g. `status`.
	 */
	private function bucket( string $scope ): string {
		$user_id = get_current_user_id();
		$subject = $user_id > 0 ? 'u' . $user_id : 'ip' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- hashed IP, never rendered.

		return substr( $scope . '|' . $subject, 0, 150 );
	}

	/**
	 * Registers one hit and returns the verdict.
	 *
	 * @param string     $scope Route scope.
	 * @param int|null   $limit Override limit (tests); null = settings value.
	 * @return array{allowed:bool, remaining:int, limit:int, reset_after:int}
	 */
	public function hit( string $scope, ?int $limit = null ): array {
		global $wpdb;

		$limit = null !== $limit ? $limit : (int) $this->settings->get( 'api.rate_limit' );

		$result = array(
			'allowed'     => true,
			'remaining'   => max( 0, $limit - 1 ),
			'limit'       => $limit,
			'reset_after' => self::WINDOW - ( time() % self::WINDOW ),
		);

		if ( ! Schema::exists( 'rate_limits' ) || $limit < 1 ) {
			return $result;
		}

		$table  = Schema::table( 'rate_limits' );
		$bucket = $this->bucket( $scope );
		$window = (int) floor( time() / self::WINDOW ) * self::WINDOW;

		// Atomic fixed-window upsert (canonical schema v1.2 pattern).
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (bucket, window_start, hit_count) VALUES (%s, %d, 1)
				 ON DUPLICATE KEY UPDATE
				   hit_count = IF(window_start = VALUES(window_start), hit_count + 1, 1),
				   window_start = VALUES(window_start)", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared.
				$bucket,
				$window
			)
		);

		$count = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT hit_count FROM {$table} WHERE bucket = %s", $bucket ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared.
		);

		$result['remaining'] = max( 0, $limit - $count );
		$result['allowed']   = $count <= $limit;

		return $result;
	}

	/**
	 * Removes stale windows (daily cleanup).
	 *
	 * @return int Deleted rows.
	 */
	public function purge_stale(): int {
		global $wpdb;

		if ( ! Schema::exists( 'rate_limits' ) ) {
			return 0;
		}

		$table  = Schema::table( 'rate_limits' );
		$cutoff = (int) floor( time() / self::WINDOW ) * self::WINDOW - DAY_IN_SECONDS;

		$deleted = $wpdb->query(
			$wpdb->prepare( "DELETE FROM {$table} WHERE window_start < %d", $cutoff ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prepared, maintenance.
		);

		return $deleted ? (int) $deleted : 0;
	}
}
