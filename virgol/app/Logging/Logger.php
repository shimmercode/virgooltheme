<?php
/**
 * VIRGOL Core - Structured logger.
 *
 * Writes to the `virgol_logs` table (canonical schema v1.2). Every write
 * passes through the settings gate (enabled + minimum level) and every
 * read uses prepared statements.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Logging;

use VIRGOL\Core\Contracts\LoggerInterface;
use VIRGOL\Core\Database\Schema;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Structured logger.
 */
final class Logger implements LoggerInterface {

        /**
         * Severity weights.
         *
         * @var array<string, int>
         */
        public const LEVELS = array(
                'debug'   => 0,
                'info'    => 1,
                'warning' => 2,
                'error'   => 3,
        );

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
         * Logs table name.
         */
        private function table(): string {
                return Schema::table( 'logs' );
        }

        /**
         * {@inheritDoc}
         */
        public function log( string $level, string $message, array $context = array(), string $channel = 'core' ): ?int {
                if ( ! isset( self::LEVELS[ $level ] ) ) {
                        $level = 'info';
                }

                if ( ! $this->settings->get( 'logging.enabled' ) ) {
                        return null;
                }

                $minimum = self::LEVELS[ (string) $this->settings->get( 'logging.level' ) ] ?? self::LEVELS['info'];

                if ( self::LEVELS[ $level ] < $minimum ) {
                        return null;
                }

                if ( ! Schema::exists( 'logs' ) ) {
                        return null; // Pre-migration: silently drop, never fatal the site.
                }

                global $wpdb;

                $user_id = get_current_user_id();

                $ok = $wpdb->insert(
                        $this->table(),
                        array(
                                'level'      => $level,
                                'channel'    => substr( sanitize_text_field( $channel ), 0, 30 ),
                                'message'    => (string) $message,
                                'context'    => ! empty( $context ) ? (string) wp_json_encode( $context ) : null,
                                'user_id'    => $user_id > 0 ? $user_id : null,
                                'ip'         => isset( $_SERVER['REMOTE_ADDR'] ) ? substr( (string) $_SERVER['REMOTE_ADDR'], 0, 45 ) : null, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- IP stored as captured by the web server.
                                'created_at' => gmdate( 'Y-m-d H:i:s' ),
                        ),
                        array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
                );

                if ( ! $ok ) {
                        return null;
                }

                return (int) $wpdb->insert_id;
        }

        /**
         * {@inheritDoc}
         */
        public function debug( string $message, array $context = array(), string $channel = 'core' ): ?int {
                return $this->log( 'debug', $message, $context, $channel );
        }

        /**
         * Info shortcut.
         *
         * @param string               $message Message.
         * @param array<string, mixed> $context Context.
         * @param string               $channel Channel.
         */
        public function info( string $message, array $context = array(), string $channel = 'core' ): ?int {
                return $this->log( 'info', $message, $context, $channel );
        }

        /**
         * Warning shortcut.
         *
         * @param string               $message Message.
         * @param array<string, mixed> $context Context.
         * @param string               $channel Channel.
         */
        public function warning( string $message, array $context = array(), string $channel = 'core' ): ?int {
                return $this->log( 'warning', $message, $context, $channel );
        }

        /**
         * Error shortcut.
         *
         * @param string               $message Message.
         * @param array<string, mixed> $context Context.
         * @param string               $channel Channel.
         */
        public function error( string $message, array $context = array(), string $channel = 'core' ): ?int {
                return $this->log( 'error', $message, $context, $channel );
        }

        /**
         * {@inheritDoc}
         */
        public function audit( string $action, string $subject, array $details = array() ): void {
                $this->log( 'info', 'audit: ' . $action, array_merge( array( 'subject' => $subject ), $details ), 'audit' );
        }

        /**
         * Builds the WHERE clause shared by query()/count().
         *
         * @param array<string, mixed> $args Filters.
         * @return array{sql:string, params:array<int, mixed>}
         */
        private function where( array $args ): array {
                global $wpdb;

                $clauses = array();
                $params  = array();

                if ( ! empty( $args['level'] ) && isset( self::LEVELS[ $args['level'] ] ) ) {
                        $clauses[] = 'level = %s';
                        $params[]  = $args['level'];
                }

                if ( ! empty( $args['channel'] ) ) {
                        $clauses[] = 'channel = %s';
                        $params[]  = (string) $args['channel'];
                }

                if ( ! empty( $args['user_id'] ) ) {
                        $clauses[] = 'user_id = %d';
                        $params[]  = (int) $args['user_id'];
                }

                if ( ! empty( $args['search'] ) ) {
                        $clauses[] = 'message LIKE %s';
                        $params[]  = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
                }

                $sql = $clauses ? 'WHERE ' . implode( ' AND ', $clauses ) : '';

                return array(
                        'sql'    => $sql,
                        'params' => $params,
                );
        }

        /**
         * {@inheritDoc}
         */
        public function query( array $args = array() ): array {
                global $wpdb;

                if ( ! Schema::exists( 'logs' ) ) {
                        return array();
                }

                $table = $this->table();

                $where = $this->where( $args );

                $per_page = isset( $args['per_page'] ) ? max( 1, min( 100, (int) $args['per_page'] ) ) : 20;
                $page     = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;
                $offset   = ( $page - 1 ) * $per_page;

                $sql = "SELECT * FROM {$table} {$where['sql']} ORDER BY id DESC LIMIT %d OFFSET %d";

                $params   = array_merge( $where['params'], array( $per_page, $offset ) );
                $prepared = $params ? $wpdb->prepare( $sql, $params ) : $sql; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepare() applied above when needed.

                $rows = (array) $wpdb->get_results( $prepared, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prepared above, admin/REST read path.

                foreach ( $rows as &$row ) {
                        if ( ! empty( $row['context'] ) ) {
                                $decoded        = json_decode( (string) $row['context'], true );
                                $row['context'] = is_array( $decoded ) ? $decoded : $row['context'];
                        } else {
                                $row['context'] = null;
                        }
                }

                return $rows;
        }

        /**
         * {@inheritDoc}
         */
        public function count( array $args = array() ): int {
                global $wpdb;

                if ( ! Schema::exists( 'logs' ) ) {
                        return 0;
                }

                $table = $this->table();
                $where = $this->where( $args );

                $sql      = "SELECT COUNT(*) FROM {$table} {$where['sql']}";
                $prepared = $where['params'] ? $wpdb->prepare( $sql, $where['params'] ) : $sql; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepare() applied above when needed.

                return (int) $wpdb->get_var( $prepared ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prepared above.
        }

        /**
         * {@inheritDoc}
         */
        public function purge_older_than( int $days ): int {
                global $wpdb;

                if ( ! Schema::exists( 'logs' ) || $days < 1 ) {
                        return 0;
                }

                $table  = $this->table();
                $cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );

                $deleted = $wpdb->query(
                        $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prepared, retention policy.
                );

                return $deleted ? (int) $deleted : 0;
        }

        /**
         * {@inheritDoc}
         */
        public function run_retention(): int {
                $days = (int) $this->settings->get( 'logging.retention_days' );
                $days = max( 1, $days );

                $deleted = $this->purge_older_than( $days );

                if ( $deleted > 0 ) {
                        $this->info(
                                'retention: purged old log rows',
                                array(
                                        'deleted' => $deleted,
                                        'days'    => $days,
                                ),
                                'core'
                        );
                }

                return $deleted;
        }
}
