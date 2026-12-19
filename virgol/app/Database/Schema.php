<?php
/**
 * VIRGOL Core - Database schema helpers.
 *
 * All custom tables follow the canonical schema v1.2:
 * InnoDB | utf8mb4 | no ENUM, no CHECK constraints. Prefix and charset are
 * injected at runtime ($wpdb), so the same DDL runs on MySQL 8.0+ and
 * MariaDB 10.6+.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Table creation and introspection helpers.
 */
final class Schema {

	/**
	 * Fully qualified (prefixed) table name.
	 *
	 * @param string $name Bare name, e.g. `logs` -> wp_virgol_logs.
	 */
	public static function table( string $name ): string {
		global $wpdb;

		return $wpdb->prefix . 'virgol_' . $name;
	}

	/**
	 * Creates/updates tables via dbDelta.
	 *
	 * @param array<string, array<int, string>> $definitions Bare table name => column/key lines.
	 */
	public static function create( array $definitions ): void {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$collate = $wpdb->get_charset_collate();

		foreach ( $definitions as $name => $lines ) {
			$sql = 'CREATE TABLE ' . self::table( $name ) . " (\n"
				. implode( ",\n", $lines )
				. "\n) {$collate};";

			dbDelta( $sql );
		}
	}

	/**
	 * Whether a custom table exists.
	 *
	 * @param string $name Bare table name.
	 */
	public static function exists( string $name ): bool {
		global $wpdb;

		$table = self::table( $name );

		$result = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

		return ! empty( $result );
	}

	/**
	 * Columns of a table: name => {Type, Null, Key, Default, ...}.
	 *
	 * @param string $name Bare table name.
	 * @return array<string, object>
	 */
	public static function columns( string $name ): array {
		global $wpdb;

		if ( ! self::exists( $name ) ) {
			return array();
		}

		$table = self::table( $name );
		$rows  = $wpdb->get_results( "DESCRIBE `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- static identifier, introspection only.

		$out = array();

		foreach ( (array) $rows as $row ) {
			$out[ $row->Field ] = $row;
		}

		return $out;
	}

	/**
	 * Storage engine of a table (InnoDB expected).
	 *
	 * @param string $name Bare table name.
	 */
	public static function engine( string $name ): ?string {
		global $wpdb;

		if ( ! self::exists( $name ) ) {
			return null;
		}

		$table = self::table( $name );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s',
				$table
			)
		);

		return $row ? (string) $row->ENGINE : null;
	}

	/**
	 * Collation of a table (utf8mb4_* expected).
	 *
	 * @param string $name Bare table name.
	 */
	public static function collation( string $name ): ?string {
		global $wpdb;

		if ( ! self::exists( $name ) ) {
			return null;
		}

		$table = self::table( $name );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT TABLE_COLLATION AS tbl_collation FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s',
				$table
			)
		);

		return $row ? (string) $row->tbl_collation : null;
	}

	/**
	 * Core-owned tables (canonical schema v1.2, tables 1-3).
	 *
	 * @return array<int, string>
	 */
	public static function core_tables(): array {
		return array( 'migrations', 'logs', 'rate_limits' );
	}

	/**
	 * Verifies all core tables exist.
	 *
	 * @return array{ok: array<int, string>, missing: array<int, string>}
	 */
	public static function verify_core_tables(): array {
		$ok      = array();
		$missing = array();

		foreach ( self::core_tables() as $name ) {
			if ( self::exists( $name ) ) {
				$ok[] = 'virgol_' . $name;
			} else {
				$missing[] = 'virgol_' . $name;
			}
		}

		return array(
			'ok'      => $ok,
			'missing' => $missing,
		);
	}
}
