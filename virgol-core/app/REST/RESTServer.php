<?php
/**
 * VIRGOL Core - REST API infrastructure (`virgol/v1`).
 *
 * Every route: official `register_rest_route()` API, capability-based
 * Permission Callback, schema-driven validation, fixed-window Rate Limit
 * and standard WP_Error responses (full spec in docs/api/REST-virgol-v1.md).
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\REST;

use VIRGOL\Core\Compatibility\Compatibility;
use VIRGOL\Core\Compatibility\Hpos;
use VIRGOL\Core\Database\Schema;
use VIRGOL\Core\Logging\Logger;
use VIRGOL\Core\Migrator;
use VIRGOL\Core\ModuleRegistry;
use VIRGOL\Core\Packages\PackageRegistry;
use VIRGOL\Core\Permissions\PermissionManager;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * REST server for the virgol/v1 namespace.
 */
final class RESTServer {

        /**
         * Namespace.
         */
        public const REST_NS = 'virgol/v1';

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
        private Logger $logger;

        /**
         * Module registry.
         *
         * @var ModuleRegistry
         */
        private ModuleRegistry $modules;

        /**
         * Permission manager.
         *
         * @var PermissionManager
         */
        private PermissionManager $permissions;

        /**
         * Rate limiter.
         *
         * @var RateLimiter
         */
        private RateLimiter $limiter;

        /**
         * Package registry.
         *
         * @var PackageRegistry
         */
        private PackageRegistry $packages;

        /**
         * Compatibility checker.
         *
         * @var Compatibility\Compatibility
         */
        private Compatibility $compat;

        /**
         * HPOS status.
         *
         * @var Compatibility\Hpos
         */
        private Hpos $hpos;

        /**
         * Migration manager.
         *
         * @var Migrator
         */
        private Migrator $migrator;

        /**
         * Constructor.
         *
         * @param SettingsStore               $settings    Settings.
         * @param Logger                  $logger      Logger.
         * @param ModuleRegistry              $modules     Module registry.
         * @param PermissionManager           $permissions Permissions.
         * @param RateLimiter                 $limiter     Rate limiter.
         * @param PackageRegistry             $packages    Packages.
         * @param Compatibility           $compat      Compatibility.
         * @param Hpos                   $hpos        HPOS.
         * @param Migrator                    $migrator    Migrator.
         */
        public function __construct(
                SettingsStore $settings,
                Logger $logger,
                ModuleRegistry $modules,
                PermissionManager $permissions,
                RateLimiter $limiter,
                PackageRegistry $packages,
                Compatibility $compat,
                Hpos $hpos,
                Migrator $migrator
        ) {
                $this->settings    = $settings;
                $this->logger      = $logger;
                $this->modules     = $modules;
                $this->permissions = $permissions;
                $this->limiter     = $limiter;
                $this->packages    = $packages;
                $this->compat      = $compat;
                $this->hpos        = $hpos;
                $this->migrator    = $migrator;
        }

        /**
         * Rate-limit guard shared by all routes.
         *
         * @param \WP_REST_Request $request Request.
         * @param string           $scope   Route scope.
         * @return \WP_REST_Response|\WP_Error|null Null when allowed.
         */
        private function limit( \WP_REST_Request $request, string $scope ) {
                $verdict = $this->limiter->hit( $scope );

                if ( $verdict['allowed'] ) {
                        return null;
                }

                $response = new \WP_REST_Response(
                        array(
                                'code'        => 'virgol_rate_limited',
                                'message'     => __( 'Too many requests, slow down.', 'virgol-core' ),
                                'data'        => array(
                                        'status'      => 429,
                                        'limit'       => $verdict['limit'],
                                        'reset_after' => $verdict['reset_after'],
                                ),
                        ),
                        429
                );
                $response->header( 'Retry-After', (string) $verdict['reset_after'] );

                return $response;
        }

        /**
         * Registers all routes (skipped when api.rest_enabled = false).
         */
        public function register_routes(): void {
                if ( ! $this->settings->get( 'api.rest_enabled' ) ) {
                        return;
                }

                register_rest_route(
                        self::REST_NS,
                        '/status',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => array( $this->permissions, 'rest_permission' ),
                                'callback'            => array( $this, 'route_status' ),
                        )
                );

                register_rest_route(
                        self::REST_NS,
                        '/modules',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => array( $this->permissions, 'rest_permission' ),
                                'callback'            => array( $this, 'route_modules' ),
                                'args'                => array(
                                        'state' => array(
                                                'type'    => 'string',
                                                'enum'    => array( 'active', 'inactive', 'all' ),
                                                'default' => 'all',
                                        ),
                                ),
                        )
                );

                foreach ( array( 'activate', 'deactivate' ) as $action ) {
                        register_rest_route(
                                self::REST_NS,
                                '/modules/(?P<id>[a-z0-9_-]+)/' . $action,
                                array(
                                        'methods'             => 'POST',
                                        'permission_callback' => array( $this->permissions, 'rest_permission' ),
                                        'callback'            => 'activate' === $action ? array( $this, 'route_module_activate' ) : array( $this, 'route_module_deactivate' ),
                                        'args'                => array(
                                                'id' => array(
                                                        'type'     => 'string',
                                                        'required' => true,
                                                        'pattern'  => '^[a-z0-9_-]{1,80}$',
                                                ),
                                        ),
                                )
                        );
                }

                register_rest_route(
                        self::REST_NS,
                        '/logs',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => array( $this->permissions, 'rest_permission' ),
                                'callback'            => array( $this, 'route_logs' ),
                                'args'                => array(
                                        'page' => array(
                                                'type'    => 'integer',
                                                'default' => 1,
                                                'minimum' => 1,
                                        ),
                                        'per_page' => array(
                                                'type'    => 'integer',
                                                'default' => 20,
                                                'minimum' => 1,
                                                'maximum' => 100,
                                        ),
                                        'level' => array(
                                                'type' => 'string',
                                                'enum' => array( 'debug', 'info', 'warning', 'error' ),
                                        ),
                                        'channel' => array(
                                                'type' => 'string',
                                        ),
                                        'search' => array(
                                                'type' => 'string',
                                        ),
                                ),
                        )
                );

                register_rest_route(
                        self::REST_NS,
                        '/settings',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => array( $this->permissions, 'rest_permission' ),
                                'callback'            => array( $this, 'route_settings_get' ),
                        )
                );

                register_rest_route(
                        self::REST_NS,
                        '/settings',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => array( $this->permissions, 'rest_permission' ),
                                'callback'            => array( $this, 'route_settings_update' ),
                                'args'                => array(
                                        'settings' => array(
                                                'type'       => 'object',
                                                'required'   => true,
                                                'properties' => $this->settings->schema()->rest_properties(),
                                        ),
                                ),
                        )
                );
        }

        /**
         * GET /status - full core status payload.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function route_status( \WP_REST_Request $request ) {
                $limited = $this->limit( $request, 'status' );

                if ( null !== $limited ) {
                        return $limited;
                }

                $tables = Schema::verify_core_tables();

                return rest_ensure_response(
                        array(
                                'core'        => array(
                                        'version'            => VIRGOL_CORE_VERSION,
                                        'db_version'         => (string) get_option( Migrator::DB_VERSION_OPTION, '0.0.0' ),
                                        'migrations_pending' => $this->migrator->needs_upgrade() ? 1 : 0,
                                ),
                                'environment' => $this->compat->environment(),
                                'hpos'        => $this->hpos->status(),
                                'database'    => array(
                                        'tables_ok'      => $tables['ok'],
                                        'tables_missing' => $tables['missing'],
                                        'engine'         => Schema::engine( 'logs' ),
                                        'collation'      => Schema::collation( 'logs' ),
                                ),
                                'modules'     => $this->modules->list_all(),
                                'packages'    => $this->packages->all(),
                                'settings'    => $this->settings->all(),
                                'generated_at' => gmdate( 'Y-m-d H:i:s' ),
                        )
                );
        }

        /**
         * GET /modules - module list (optionally filtered by state).
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function route_modules( \WP_REST_Request $request ) {
                $limited = $this->limit( $request, 'modules' );

                if ( null !== $limited ) {
                        return $limited;
                }

                $state = (string) $request->get_param( 'state' );
                $all   = $this->modules->list_all();

                if ( 'all' !== $state ) {
                        $wanted = 'active' === $state;
                        $all    = array_values(
                                array_filter(
                                        $all,
                                        static function ( $row ) use ( $wanted ) {
                                                return $row['active'] === $wanted;
                                        }
                                )
                        );
                }

                return rest_ensure_response( $all );
        }

        /**
         * POST /modules/{id}/activate.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function route_module_activate( \WP_REST_Request $request ) {
                $limited = $this->limit( $request, 'modules-toggle' );

                if ( null !== $limited ) {
                        return $limited;
                }

                $result = $this->modules->activate( (string) $request->get_param( 'id' ) );

                if ( is_wp_error( $result ) ) {
                        return $result;
                }

                return rest_ensure_response(
                        array(
                                'activated' => true,
                                'modules'   => $this->modules->list_all(),
                        )
                );
        }

        /**
         * POST /modules/{id}/deactivate.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function route_module_deactivate( \WP_REST_Request $request ) {
                $limited = $this->limit( $request, 'modules-toggle' );

                if ( null !== $limited ) {
                        return $limited;
                }

                $result = $this->modules->deactivate( (string) $request->get_param( 'id' ) );

                if ( is_wp_error( $result ) ) {
                        return $result;
                }

                return rest_ensure_response(
                        array(
                                'activated' => false,
                                'modules'   => $this->modules->list_all(),
                        )
                );
        }

        /**
         * GET /logs - paginated log entries with headers.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function route_logs( \WP_REST_Request $request ) {
                $limited = $this->limit( $request, 'logs' );

                if ( null !== $limited ) {
                        return $limited;
                }

                $args = array(
                        'page'     => (int) $request->get_param( 'page' ),
                        'per_page' => (int) $request->get_param( 'per_page' ),
                        'level'    => (string) $request->get_param( 'level' ),
                        'channel'  => (string) $request->get_param( 'channel' ),
                        'search'   => (string) $request->get_param( 'search' ),
                );

                $total       = $this->logger->count( $args );
                $per_page    = max( 1, min( 100, $args['per_page'] ) );
                $total_pages = (int) ceil( $total / $per_page );

                $response = rest_ensure_response( $this->logger->query( $args ) );
                $response->header( 'X-WP-Total', (string) $total );
                $response->header( 'X-WP-TotalPages', (string) max( 1, $total_pages ) );

                return $response;
        }

        /**
         * GET /settings - current values.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function route_settings_get( \WP_REST_Request $request ) {
                $limited = $this->limit( $request, 'settings' );

                if ( null !== $limited ) {
                        return $limited;
                }

                return rest_ensure_response( $this->settings->all() );
        }

        /**
         * POST /settings - schema-validated update with audit diff.
         *
         * @param \WP_REST_Request $request Request.
         * @return \WP_REST_Response|\WP_Error
         */
        public function route_settings_update( \WP_REST_Request $request ) {
                $limited = $this->limit( $request, 'settings' );

                if ( null !== $limited ) {
                        return $limited;
                }

                $values = (array) $request->get_param( 'settings' );

                // Reject unknown ids explicitly (schema properties cover known ones).
                foreach ( array_keys( $values ) as $id ) {
                        if ( null === $this->settings->schema()->field( (string) $id ) ) {
                                return new \WP_Error(
                                        'virgol_setting_unknown',
                                        sprintf( 'Unknown setting: "%s".', (string) $id ),
                                        array( 'status' => 400 )
                                );
                        }
                }

                $diff = $this->settings->set_many( $values );

                if ( ! empty( $diff ) ) {
                        $this->logger->audit(
                                'settings_updated',
                                'core',
                                array( 'changed' => wp_list_pluck( $diff, 'id' ) )
                        );
                }

                return rest_ensure_response(
                        array(
                                'updated'  => $diff,
                                'settings' => $this->settings->all(),
                        )
                );
        }
}
