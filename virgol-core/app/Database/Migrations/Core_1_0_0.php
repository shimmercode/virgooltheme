<?php
/**
 * VIRGOL Core - Core schema migration 1.0.0.
 *
 * Creates the three Core-owned tables of the canonical schema v1.2:
 *   virgol_migrations, virgol_logs, virgol_rate_limits.
 * Column/index definitions match tools/db/schema_preview.sql 1:1
 * (minus ROW_FORMAT, which is the InnoDB default on MySQL 5.7+/MariaDB 10.2+).
 *
 * @package VIRGOL\Core\Database\Migrations
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Database\Migrations;

use VIRGOL\Core\Contracts\MigrationInterface;
use VIRGOL\Core\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Initial core schema.
 */
final class Core_1_0_0 implements MigrationInterface {

	/**
	 * Canonical table definitions.
	 *
	 * @return array<string, array<int, string>>
	 */
	private static function definitions(): array {
		return array(
			'migrations'  => array(
				'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
				"package VARCHAR(30) NOT NULL DEFAULT 'core'",
				"module VARCHAR(50) NOT NULL DEFAULT 'core'",
				'version VARCHAR(20) NOT NULL',
				'name VARCHAR(120) NOT NULL',
				'checksum CHAR(32) NOT NULL',
				"status VARCHAR(12) NOT NULL DEFAULT 'pending'",
				'batch BIGINT UNSIGNED NOT NULL DEFAULT 0',
				'duration_ms INT UNSIGNED NOT NULL DEFAULT 0',
				'message TEXT NULL',
				'ran_at DATETIME NULL',
				'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
				'PRIMARY KEY  (id)',
				'UNIQUE KEY uq_mig (package, module, name)',
				'KEY k_mig_lookup (package, module, version)',
				'KEY k_mig_status (status, ran_at)',
			),
			'logs'        => array(
				'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
				"level VARCHAR(10) NOT NULL DEFAULT 'info'",
				"channel VARCHAR(30) NOT NULL DEFAULT 'core'",
				'message TEXT NOT NULL',
				'context LONGTEXT NULL',
				'user_id BIGINT UNSIGNED NULL',
				'ip VARCHAR(45) NULL',
				'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
				'PRIMARY KEY  (id)',
				'KEY k_logs_ch (channel, created_at)',
				'KEY k_logs_lvl (level, created_at)',
				'KEY k_logs_user (user_id)',
			),
			'rate_limits' => array(
				'bucket VARCHAR(150) NOT NULL',
				'window_start BIGINT UNSIGNED NOT NULL DEFAULT 0',
				'hit_count BIGINT UNSIGNED NOT NULL DEFAULT 0',
				'updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP',
				'PRIMARY KEY  (bucket)',
			),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'core_1_0_0_schema';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return '1.0.0';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		Schema::create( self::definitions() );

		foreach ( array( 'migrations', 'logs', 'rate_limits' ) as $table ) {
			if ( ! Schema::exists( $table ) ) {
				throw new \RuntimeException( sprintf( 'VIRGOL migration failed: table "virgol_%s" was not created.', $table ) );
			}
		}
	}
}
