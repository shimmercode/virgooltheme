<?php
/**
 * VIRGOL Core - Daily cleanup service.
 *
 * Real retention effect for `logging.retention_days` plus rate-limit table
 * hygiene. Scheduled by activation, unscheduled by deactivation.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Database;

use VIRGOL\Core\Logging\Logger;
use VIRGOL\Core\REST\RateLimiter;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Cron-driven cleanup.
 */
final class CleanupService {

	/**
	 * Cron hook name.
	 */
	public const HOOK = 'virgol_daily_cleanup';

	/**
	 * Settings store.
	 *
	 * @var SettingsStore
	 */
	private SettingsStore $settings;

	/**
	 * Logger.
	 *
	 * @var Logging\Logger
	 */
	private Logging\Logger $logger;

	/**
	 * Rate limiter.
	 *
	 * @var REST\RateLimiter
	 */
	private REST\RateLimiter $limiter;

	/**
	 * Constructor.
	 *
	 * @param SettingsStore    $settings Settings store.
	 * @param Logging\Logger   $logger   Logger.
	 * @param REST\RateLimiter $limiter  Rate limiter.
	 */
	public function __construct( SettingsStore $settings, Logging\Logger $logger, REST\RateLimiter $limiter ) {
		$this->settings = $settings;
		$this->logger   = $logger;
		$this->limiter  = $limiter;
	}

	/**
	 * Schedules the daily job (idempotent).
	 */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * Unschedules the daily job.
	 */
	public static function unschedule(): void {
		$timestamp = wp_next_scheduled( self::HOOK );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK );
		}

		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Cron entry point.
	 */
	public function run(): void {
		$purged = $this->logger->run_retention();
		$stale  = $this->limiter->purge_stale();

		$this->logger->info(
			'daily cleanup finished',
			array(
				'log_rows_deleted'   => $purged,
				'rate_limit_deleted' => $stale,
			),
			'core'
		);
	}
}
