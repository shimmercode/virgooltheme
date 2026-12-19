<?php
/**
 * VIRGOL Core - Migration manager (versioned, forward-only).
 *
 * Every migration run is recorded in the `virgol_migrations` ledger with
 * checksum, batch, duration and status - exactly as the canonical schema
 * v1.2 defines. Re-running is a no-op; a failed migration aborts the batch
 * and keeps the ledger row `failed` with the error message.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

use VIRGOL\Core\Contracts\MigrationInterface;
use VIRGOL\Core\Contracts\MigratorInterface;
use VIRGOL\Core\Database\Migrations\Core_1_0_0;
use VIRGOL\Core\Database\Migrations\Core_1_1_0;
use VIRGOL\Core\Database\Migrations\Core_1_2_0;
use VIRGOL\Core\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Versioned migration runner.
 */
final class Migrator implements MigratorInterface {

        /**
         * DB version option.
         */
        public const DB_VERSION_OPTION = 'virgol_db_version';

        /**
         * Registered migrations in execution order.
         *
         * @var array<int, array{package:string, module:string, version:string, class:string}>
         */
        private array $registry = array();

        /**
         * Constructor - registers the core migrations.
         */
        public function __construct() {
                $this->register( 'core', 'core', '1.0.0', Core_1_0_0::class );
                $this->register( 'core', 'core', '1.1.0', Core_1_1_0::class );
                $this->register( 'core', 'core', '1.2.0', Core_1_2_0::class );
        }

        /**
         * {@inheritDoc}
         */
        public function register( string $package, string $module, string $version, string $class ): void {
                if ( ! in_array( MigrationInterface::class, class_implements( $class ) ?: array(), true ) ) {
                        throw new \InvalidArgumentException( sprintf( 'VIRGOL migrator: "%s" does not implement MigrationInterface.', $class ) );
                }

                $this->registry[] = array(
                        'package' => $package,
                        'module'  => $module,
                        'version' => $version,
                        'class'   => $class,
                );
        }

        /**
         * Ledger table name.
         */
        private function ledger(): string {
                return Schema::table( 'migrations' );
        }

        /**
         * Creates the ledger table itself if missing (bootstrap for migrations).
         */
        private function ensure_ledger(): void {
                if ( Schema::exists( 'migrations' ) ) {
                        return;
                }

                Schema::create(
                        array(
                                'migrations' => array(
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
                        )
                );
        }

        /**
         * Migration identity (package, module, name) for a registration entry.
         *
         * @param array{package:string, module:string, version:string, class:string} $entry Registry entry.
         * @return array{package:string, module:string, name:string, version:string, checksum:string, class:string}
         */
        private function identity( array $entry ): array {
                /** @var MigrationInterface $migration */
                $migration = new $entry['class']();
                $file      = ( new \ReflectionClass( $migration ) )->getFileName();

                return array(
                        'package'  => $entry['package'],
                        'module'   => $entry['module'],
                        'name'     => $migration->name(),
                        'version'  => $migration->version(),
                        'checksum' => $file && is_readable( $file ) ? md5( (string) file_get_contents( $file ) ) : md5( $entry['class'] ),
                        'class'    => $entry['class'],
                );
        }

        /**
         * Already-successful ledger names for a scope.
         *
         * @return array<int, string>
         */
        private function completed_names(): array {
                global $wpdb;

                if ( ! Schema::exists( 'migrations' ) ) {
                        return array();
                }

                $table = $this->ledger();
                $rows  = $wpdb->get_col(
                        "SELECT CONCAT(package, ':', module, ':', name) FROM {$table} WHERE status = 'success'" // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- static table name, zero bound parameters.
                );

                return (array) $rows;
        }

        /**
         * {@inheritDoc}
         */
        public function migrate(): array {
                global $wpdb;

                $this->ensure_ledger();

                $done   = $this->completed_names();
                $batch  = 1 + (int) $wpdb->get_var( "SELECT COALESCE(MAX(batch), 0) FROM {$this->ledger()}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- static table name.
                $ran    = 0;
                $errors = array();

                foreach ( $this->registry as $entry ) {
                        $id = $this->identity( $entry );
                        $key = $id['package'] . ':' . $id['module'] . ':' . $id['name'];

                        if ( in_array( $key, $done, true ) ) {
                                continue;
                        }

                        $started = microtime( true );
                        $status  = 'success';
                        $message = null;

                        try {
                                /** @var MigrationInterface $migration */
                                $migration = new $id['class']();
                                $migration->up();
                        } catch ( \Throwable $e ) {
                                $status  = 'failed';
                                $message = $e->getMessage();
                                $errors[] = array(
                                        'key'     => $key,
                                        'message' => $message,
                                );
                        }

                        $duration = (int) round( ( microtime( true ) - $started ) * 1000 );
                        $ran_at   = gmdate( 'Y-m-d H:i:s' );

                        $wpdb->replace(
                                $this->ledger(),
                                array(
                                        'package'     => $id['package'],
                                        'module'      => $id['module'],
                                        'version'     => $id['version'],
                                        'name'        => $id['name'],
                                        'checksum'    => $id['checksum'],
                                        'status'      => $status,
                                        'batch'       => $batch,
                                        'duration_ms' => $duration,
                                        'message'     => $message,
                                        'ran_at'      => $ran_at,
                                ),
                                array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
                        );

                        if ( 'failed' === $status ) {
                                break; // Stop on first failure - never leave a half-migrated batch.
                        }

                        ++$ran;

                        update_option( self::DB_VERSION_OPTION, $id['version'], false );
                }

                return array(
                        'ran'     => $ran,
                        'failed'  => count( $errors ),
                        'errors'  => $errors,
                        'batch'   => $batch,
                );
        }

        /**
         * {@inheritDoc}
         */
        public function needs_upgrade(): bool {
                global $wpdb;

                if ( ! Schema::exists( 'migrations' ) ) {
                        return true;
                }

                $done   = $this->completed_names();
                $needed = 0;

                foreach ( $this->registry as $entry ) {
                        $id = $this->identity( $entry );
                        $key = $id['package'] . ':' . $id['module'] . ':' . $id['name'];

                        if ( ! in_array( $key, $done, true ) ) {
                                ++$needed;
                        }
                }

                return $needed > 0;
        }

        /**
         * {@inheritDoc}
         */
        public function current_version(): string {
                $highest = '0.0.0';

                foreach ( $this->registry as $entry ) {
                        if ( 'core' !== $entry['package'] ) {
                                continue;
                        }

                        if ( version_compare( $entry['version'], $highest, '>' ) ) {
                                $highest = $entry['version'];
                        }
                }

                return $highest;
        }

        /**
         * {@inheritDoc}
         */
        public function status(): array {
                global $wpdb;

                if ( ! Schema::exists( 'migrations' ) ) {
                        return array(
                                'rows'    => array(),
                                'pending' => count( $this->registry ),
                        );
                }

                $table    = $this->ledger();
                $rows     = (array) $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- static table name.
                $done     = $this->completed_names();
                $pending  = 0;

                foreach ( $this->registry as $entry ) {
                        $id = $this->identity( $entry );
                        $key = $id['package'] . ':' . $id['module'] . ':' . $id['name'];

                        if ( ! in_array( $key, $done, true ) ) {
                                ++$pending;
                        }
                }

                return array(
                        'rows'    => $rows,
                        'pending' => $pending,
                );
        }
}
