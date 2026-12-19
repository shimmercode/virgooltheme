<?php
/**
 * VIRGOL Core - Admin menu + page registry.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Admin;

use VIRGOL\Core\Compatibility\Compatibility;
use VIRGOL\Core\Compatibility\Hpos;
use VIRGOL\Core\Logging\Logger;
use VIRGOL\Core\ModuleRegistry;
use VIRGOL\Core\Migrator;
use VIRGOL\Core\Permissions\PermissionManager;
use VIRGOL\Core\Packages\PackageRegistry;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the VIRGOL admin menu.
 */
final class AdminMenu {

        /**
         * Settings store.
         *
         * @var SettingsStore
         */
        private SettingsStore $settings;

        /**
         * Logger.
         *
         * @var Logger
         */
        private Logger $logger;

        /**
         * Module registry.
         *
         * @var ModuleRegistry
         */
        private ModuleRegistry $modules;

        /**
         * Package registry.
         *
         * @var PackageRegistry
         */
        private PackageRegistry $packages;

        /**
         * Compatibility checker.
         *
         * @var Compatibility
         */
        private Compatibility $compat;

        /**
         * HPOS status.
         *
         * @var Hpos
         */
        private Hpos $hpos;

        /**
         * Migration manager.
         *
         * @var Migrator
         */
        private Migrator $migrator;

        /**
         * Permission manager.
         *
         * @var PermissionManager
         */
        private PermissionManager $permissions;

        /**
         * Constructor.
         *
         * @param SettingsStore    $settings    Settings.
         * @param Logger           $logger      Logger.
         * @param ModuleRegistry   $modules     Modules.
         * @param PackageRegistry  $packages    Packages.
         * @param Compatibility    $compat      Compatibility.
         * @param Hpos             $hpos        HPOS.
         * @param Migrator         $migrator    Migrator.
         * @param PermissionManager $permissions Permissions.
         */
        public function __construct(
                SettingsStore $settings,
                Logger $logger,
                ModuleRegistry $modules,
                PackageRegistry $packages,
                Compatibility $compat,
                Hpos $hpos,
                Migrator $migrator,
                PermissionManager $permissions
        ) {
                $this->settings    = $settings;
                $this->logger      = $logger;
                $this->modules     = $modules;
                $this->packages    = $packages;
                $this->compat      = $compat;
                $this->hpos        = $hpos;
                $this->migrator    = $migrator;
                $this->permissions = $permissions;
        }

        /**
         * Parent menu slug (public contract for package submenus).
         */
        public const MENU_SLUG = 'virgol';

        /**
         * Builds shared page dependencies.
         *
         * @return array<string, mixed>
         */
        private function deps(): array {
                return array(
                        'settings'    => $this->settings,
                        'logger'      => $this->logger,
                        'modules'     => $this->modules,
                        'packages'    => $this->packages,
                        'compat'      => $this->compat,
                        'hpos'        => $this->hpos,
                        'migrator'    => $this->migrator,
                        'permissions' => $this->permissions,
                );
        }

        /**
         * Registers menu + submenus (admin_menu hook).
         */
        public function register(): void {
                $cap = PermissionManager::CAPABILITY;

                add_menu_page(
                        'VIRGOL',
                        'VIRGOL',
                        $cap,
                        'virgol',
                        array( $this, 'render_dashboard' ),
                        'dashicons-admin-site-alt3',
                        3
                );

                add_submenu_page( 'virgol', __( 'پیشخوان', 'virgol-core' ), __( 'پیشخوان', 'virgol-core' ), $cap, 'virgol', array( $this, 'render_dashboard' ) );
                add_submenu_page( 'virgol', __( 'ماژول‌ها', 'virgol-core' ), __( 'ماژول‌ها', 'virgol-core' ), $cap, 'virgol-modules', array( $this, 'render_modules' ) );
                add_submenu_page( 'virgol', __( 'تنظیمات', 'virgol-core' ), __( 'تنظیمات', 'virgol-core' ), $cap, 'virgol-settings', array( $this, 'render_settings' ) );
                add_submenu_page( 'virgol', __( 'گزارش‌ها', 'virgol-core' ), __( 'گزارش‌ها', 'virgol-core' ), $cap, 'virgol-logs', array( $this, 'render_logs' ) );
                add_submenu_page( 'virgol', __( 'سازنده هدر', 'virgol-core' ), __( 'سازنده هدر', 'virgol-core' ), $cap, 'virgol-header', array( $this, 'render_header' ) );
                add_submenu_page( 'virgol', __( 'سازنده فوتر', 'virgol-core' ), __( 'سازنده فوتر', 'virgol-core' ), $cap, 'virgol-footer', array( $this, 'render_footer' ) );

                // admin-post handlers (nonce + capability inside each handler).
                HeaderPage::register_handlers();
                FooterPage::register_handlers();
                add_action( 'admin_post_virgol_save_settings', array( $this, 'handle_save_settings' ) );
                add_action( 'admin_post_virgol_purge_logs', array( $this, 'handle_purge_logs' ) );
        }

        /**
         * Dashboard renderer.
         */
        public function render_dashboard(): void {
                ( new DashboardPage( $this->deps() ) )->render();
        }

        /**
         * Modules renderer.
         */
        public function render_modules(): void {
                ( new ModulesPage( $this->deps() ) )->render();
        }

        /**
         * Settings renderer.
         */
        public function render_settings(): void {
                ( new SettingsPage( $this->deps() ) )->render();
        }

        /**
         * Header Builder renderer.
         */
        public function render_header(): void {
                ( new HeaderPage( $this->deps() ) )->render();
        }

        /**
         * Footer Builder renderer.
         */
        public function render_footer(): void {
                ( new FooterPage( $this->deps() ) )->render();
        }

        /**
         * Logs renderer.
         */
        public function render_logs(): void {
                ( new LogsPage( $this->deps() ) )->render();
        }

        /**
         * Settings save handler (admin-post, nonce + capability).
         */
        public function handle_save_settings(): void {
                ( new SettingsPage( $this->deps() ) )->handle_save();
        }

        /**
         * Logs purge handler (admin-post, nonce + capability).
         */
        public function handle_purge_logs(): void {
                ( new LogsPage( $this->deps() ) )->handle_purge();
        }
}
