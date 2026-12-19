<?php
/**
 * VIRGOL Core - Kernel.
 *
 * Bootstraps every core service into the shared container. Other packages
 * talk to Core exclusively through `virgol()` accessors, the contracts in
 * `src/Contracts` and the `virgol/...` hook namespace - never through core
 * internals (platform-communication law, architecture v1.2 amendment 1).
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

use VIRGOL\Core\Assets\FrontendPipeline;
use VIRGOL\Core\Compatibility\Compatibility;
use VIRGOL\Core\Compatibility\Hpos;
use VIRGOL\Core\Database\CleanupService;
use VIRGOL\Core\DesignSystem\DesignSystem;
use VIRGOL\Core\Localization\Localization;
use VIRGOL\Core\Logging\Logger;
use VIRGOL\Core\ModuleRegistry;
use VIRGOL\Core\Permissions\PermissionManager;
use VIRGOL\Core\Packages\PackageRegistry;
use VIRGOL\Core\REST\RESTServer;
use VIRGOL\Core\REST\RateLimiter;
use VIRGOL\Core\Sms\SmsManager;

defined( 'ABSPATH' ) || exit;

/**
 * Core kernel.
 */
final class Kernel {

        /**
         * Singleton instance.
         *
         * @var Kernel|null
         */
        private static ?Kernel $instance = null;

        /**
         * Service container.
         *
         * @var Container
         */
        private Container $container;

        /**
         * Boots (or returns) the kernel once.
         */
        public static function init(): Kernel {
                if ( null === self::$instance ) {
                        self::$instance = new self();
                }

                return self::$instance;
        }

        /**
         * Constructor - wires services and lifecycle hooks.
         */
        private function __construct() {
                $this->container = new Container();
                $this->wire_services();
                $this->add_hooks();
        }

        /**
         * Registers every core service as a lazy singleton.
         */
        private function wire_services(): void {
                $c = $this->container;

                $c->singleton(
                        'settings',
                        static fn () => new SettingsStore( 'virgol_settings_core', CoreSchema::schema() )
                );

                $c->singleton(
                        'logger',
                        static fn ( Container $c ) => new Logger( $c->get( 'settings' ) )
                );

                $c->singleton(
                        'events',
                        static fn ( Container $c ) => new Events\EventDispatcher( $c->get( 'settings' ), $c->get( 'logger' ) )
                );

                $c->singleton(
                        'migrator',
                        static fn () => new Migrator()
                );

                $c->singleton(
                        'modules',
                        static fn ( Container $c ) => new ModuleRegistry( $c->get( 'logger' ), $c->get( 'events' ) )
                );

                $c->singleton(
                        'permissions',
                        static fn () => new PermissionManager()
                );

                $c->singleton(
                        'packages',
                        static fn ( Container $c ) => new PackageRegistry( $c->get( 'logger' ) )
                );

                $c->singleton(
                        'compat',
                        static fn () => new Compatibility()
                );

                $c->singleton(
                        'hpos',
                        static fn () => new Hpos()
                );

                $c->singleton(
                        'rate_limiter',
                        static fn ( Container $c ) => new RateLimiter( $c->get( 'settings' ) )
                );

                $c->singleton(
                        'cleanup',
                        static fn ( Container $c ) => new CleanupService( $c->get( 'settings' ), $c->get( 'logger' ), $c->get( 'rate_limiter' ) )
                );

                $c->singleton(
                        'localization',
                        static fn () => new Localization()
                );

                $c->singleton(
                        DesignSystem::SERVICE_ID,
                        static fn ( Container $c ) => new DesignSystem( $c->get( 'settings' ) )
                );

                $c->singleton(
                        'pipeline',
                        static fn () => new FrontendPipeline(
                                VIRGOL_CORE_DIR . 'assets',
                                VIRGOL_CORE_URL . 'assets',
                                'virgol-core',
                                VIRGOL_CORE_VERSION
                        )
                );

                $c->singleton(
                        'sms',
                        static fn ( Container $c ) => new SmsManager( $c->get( 'settings' ) )
                );

                $c->singleton(
                        'rest',
                        static fn ( Container $c ) => new RESTServer(
                                $c->get( 'settings' ),
                                $c->get( 'logger' ),
                                $c->get( 'modules' ),
                                $c->get( 'permissions' ),
                                $c->get( 'rate_limiter' ),
                                $c->get( 'packages' ),
                                $c->get( 'compat' ),
                                $c->get( 'hpos' ),
                                $c->get( 'migrator' )
                        )
                );

                $c->singleton(
                        'assets',
                        static fn ( Container $c ) => new Assets\AssetManager( $c->get( 'settings' ) )
                );

                $c->singleton(
                        'admin',
                        static fn ( Container $c ) => new Admin\AdminMenu(
                                $c->get( 'settings' ),
                                $c->get( 'logger' ),
                                $c->get( 'modules' ),
                                $c->get( 'packages' ),
                                $c->get( 'compat' ),
                                $c->get( 'hpos' ),
                                $c->get( 'migrator' ),
                                $c->get( 'permissions' )
                        )
                );
        }

        /**
         * Lifecycle hooks.
         */
        private function add_hooks(): void {
                add_action( 'init', array( $this, 'init_localization' ), 5 );
                add_action( 'plugins_loaded', array( $this, 'boot_modules' ), 20 );
                add_action( 'plugins_loaded', array( $this, 'maybe_migrate' ), 25 );
                add_action( 'rest_api_init', array( $this, 'init_rest' ) );
                add_action( 'admin_menu', array( $this, 'init_admin' ) );
                /*
                 * Self-healing capability: activate() grants `virgol_manage_core`
                 * once, but a site that was upgraded (or whose theme was replaced)
                 * never runs the activation hook again, so administrators keep
                 * being denied the settings/logs save handlers while the UI stays
                 * visible. Re-asserting on admin_init is idempotent (the grant
                 * checks has_cap first) and costs one option read per admin request.
                 */
                add_action( 'admin_init', array( \VIRGOL\Core\Permissions\PermissionManager::class, 'register_capability' ), 1 );
                add_action( 'admin_enqueue_scripts', array( $this, 'init_assets' ) );
                add_action( 'wp_enqueue_scripts', array( $this, 'init_design_tokens' ), 1 );
                add_action( CleanupService::HOOK, array( $this, 'run_cleanup' ) );
        }

        /**
         * Container accessor.
         */
        public function container(): Container {
                return $this->container;
        }

        /**
         * Typed service accessors used by the other five packages.
         */
        public function settings(): SettingsStore {
                return $this->container->get( 'settings' );
        }

        public function logger(): Logger {
                return $this->container->get( 'logger' );
        }

        public function events(): Events\EventDispatcher {
                return $this->container->get( 'events' );
        }

        public function migrator(): Migrator {
                return $this->container->get( 'migrator' );
        }

        public function modules(): ModuleRegistry {
                return $this->container->get( 'modules' );
        }

        public function permissions(): PermissionManager {
                return $this->container->get( 'permissions' );
        }

        public function packages(): PackageRegistry {
                return $this->container->get( 'packages' );
        }

        public function compat(): Compatibility {
                return $this->container->get( 'compat' );
        }

        public function hpos(): Hpos {
                return $this->container->get( 'hpos' );
        }

        /**
         * Contract-implementation bag kept for backward compatibility with the
         * Phase-2 skeleton API (`provide()` / `get()`).
         *
         * @param string $id Service id.
         */
        public function get( string $id ): ?object {
                return $this->container->has( $id ) ? $this->container->get( $id ) : null;
        }

        /**
         * Registers a contract implementation under a well-known service id.
         *
         * @param string $id       Service id, e.g. `assets`, `sms`, `design-system`.
         * @param object $instance Contract implementation.
         */
        public function provide( string $id, object $instance ): void {
                $this->container->instance( $id, $instance );

                /**
                 * Fires when a VIRGOL service becomes available.
                 *
                 * @param object $instance Service instance.
                 * @param string $id       Service id.
                 */
                do_action( 'virgol/core/service_provided', $instance, $id );
        }

        /**
         * Boots registered+active modules (plugins_loaded, priority 20).
         */
        public function boot_modules(): void {
                $this->modules()->boot_active();
        }

        /**
         * Runs pending migrations (plugins_loaded, priority 25) and on upgrades.
         */
        public function maybe_migrate(): void {
                $migrator = $this->migrator();

                if ( ! $migrator->needs_upgrade() ) {
                        return;
                }

                $result = $migrator->migrate();

                if ( ! empty( $result['errors'] ) ) {
                        $this->logger()->error( 'migration batch failed', array( 'result' => $result ), 'core' );
                }
        }

        /**
         * Text domain loading (init).
         */
        public function init_localization(): void {
                $this->localization()->init();
        }

        /**
         * REST route registration.
         */
        public function init_rest(): void {
                $this->container->get( 'rest' )->register_routes();
        }

        /**
         * Admin menu registration.
         */
        public function init_admin(): void {
                $this->container->get( 'admin' )->register();
        }

        /**
         * Admin asset loading (conditional, VIRGOL pages only).
         */
        public function init_assets( string $hook ): void {
                $this->container->get( 'assets' )->enqueue_admin( $hook );
        }

        /**
         * Cron entry point.
         */
        public function run_cleanup(): void {
                $this->container->get( 'cleanup' )->run();
        }

        /**
         * Localization accessor.
         */
        public function localization(): Localization {
                return $this->container->get( 'localization' );
        }

        /**
         * Design system accessor.
         */
        public function design_system(): DesignSystem {
                return $this->container->get( DesignSystem::SERVICE_ID );
        }

        /**
         * Frontend asset pipeline accessor.
         */
        public function pipeline(): FrontendPipeline {
                return $this->container->get( 'pipeline' );
        }

        /**
         * SMS adapter manager accessor.
         */
        public function sms(): SmsManager {
                return $this->container->get( 'sms' );
        }

        /**
         * Injects the design tokens on the frontend (priority 1 - first style).
         */
        public function init_design_tokens(): void {
                $this->container->get( DesignSystem::SERVICE_ID )->register_frontend_assets();
        }

        /**
         * Activation: migrations, capability, cron schedule, self-registration.
         */
        public static function activate(): void {
                $kernel = self::init();

                PermissionManager::register_capability();
                CleanupService::schedule();
                $kernel->packages()->self_register();

                $result = $kernel->migrator()->migrate();

                $kernel->logger()->audit(
                        'core_activated',
                        'virgol-core',
                        array(
                                'version'   => VIRGOL_CORE_VERSION,
                                'migrations' => $result,
                        )
                );
        }

        /**
         * Deactivation: stops the cron, keeps every piece of user data.
         */
        public static function deactivate(): void {
                $kernel = self::init();

                CleanupService::unschedule();

                $kernel->logger()->audit(
                        'core_deactivated',
                        'virgol-core',
                        array( 'version' => VIRGOL_CORE_VERSION )
                );
        }
}
