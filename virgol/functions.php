<?php
/**
 * VIRGOL — Independent Complete WordPress & WooCommerce Theme.
 *
 * Unified bootstrap. Every internal module (core infrastructure, storefront,
 * visual builder, motion slider, Iranian modules, Elementor integration)
 * loads from this single file. There are no mandatory companion plugins:
 * the packages that once shipped separately are embedded here as internal
 * implementation modules and expose the same services through `virgol()`.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------------------
 * Theme constants.
 * ------------------------------------------------------------------------- */

define( 'VIRGOL_THEME_VERSION', '2.0.0' );
define( 'VIRGOL_THEME_FILE', __FILE__ );
define( 'VIRGOL_THEME_DIR', trailingslashit( get_template_directory() ) );
define( 'VIRGOL_THEME_URL', trailingslashit( get_template_directory_uri() ) );

/*
 * Internal module identifiers. The historical names and versions are kept so
 * that database migrations, settings stores and REST namespaces installed by
 * the former packages keep working unchanged (data continuity law).
 */
define( 'VIRGOL_CORE_VERSION', '1.2.1' );
define( 'VIRGOL_CORE_FILE', __FILE__ );
define( 'VIRGOL_CORE_DIR', VIRGOL_THEME_DIR . 'app/' );
define( 'VIRGOL_CORE_URL', VIRGOL_THEME_URL . 'app/' );

define( 'VIRGOL_CHILD_VERSION', '2.0.0' );
define( 'VIRGOL_CHILD_FILE', __FILE__ );
define( 'VIRGOL_CHILD_DIR', VIRGOL_THEME_DIR );
define( 'VIRGOL_CHILD_URL', VIRGOL_THEME_URL );

define( 'VIRGOL_MODULES_VERSION', '1.2.1' );
define( 'VIRGOL_MODULES_FILE', __FILE__ );
define( 'VIRGOL_MODULES_DIR', VIRGOL_THEME_DIR . 'modules/' );
define( 'VIRGOL_MODULES_URL', VIRGOL_THEME_URL . 'modules/' );

define( 'VIRGOL_VB_VERSION', '1.1.0' );
define( 'VIRGOL_VB_FILE', __FILE__ );
define( 'VIRGOL_VB_DIR', VIRGOL_THEME_DIR . 'builder/' );
define( 'VIRGOL_VB_URL', VIRGOL_THEME_URL . 'builder/' );

define( 'VIRGOL_MS_VERSION', '1.1.0' );
define( 'VIRGOL_MS_FILE', __FILE__ );
define( 'VIRGOL_MS_DIR', VIRGOL_THEME_DIR . 'slider/' );
define( 'VIRGOL_MS_URL', VIRGOL_THEME_URL . 'slider/' );

define( 'VIRGOL_EL_VERSION', '1.0.0' );
define( 'VIRGOL_EL_FILE', __FILE__ );
define( 'VIRGOL_EL_DIR', VIRGOL_THEME_DIR . 'integrations/' );
define( 'VIRGOL_EL_URL', VIRGOL_THEME_URL . 'integrations/' );

define( 'VIRGOL_MIN_PHP', '7.4' );

/* ---------------------------------------------------------------------------
 * Internal autoloaders (PSR-4, no composer runtime dependency).
 * ------------------------------------------------------------------------- */

require_once VIRGOL_CORE_DIR . 'Autoloader.php';
require_once VIRGOL_CHILD_DIR . 'inc/Autoloader.php';
require_once VIRGOL_MODULES_DIR . 'Autoloader.php';
require_once VIRGOL_VB_DIR . 'Autoloader.php';
require_once VIRGOL_MS_DIR . 'Autoloader.php';
require_once VIRGOL_EL_DIR . 'Autoloader.php';

VIRGOL\Core\Autoloader::register();
VIRGOL_Child\Autoloader::register();
VIRGOL\Modules\Autoloader::register();
VIRGOL\VisualBuilder\Autoloader::register();
VGL\MotionSlider\Autoloader::register();
VIRGOL\Elementor\Autoloader::register();

require_once VIRGOL_CHILD_DIR . 'inc/Helpers.php';

/**
 * WooCommerce shims: a theme must not fatal when WooCommerce is inactive.
 * Guarded with function_exists, so WooCommerce's own API wins when present.
 */
require_once VIRGOL_CHILD_DIR . 'inc/Compat/WooStubs.php';

/* ---------------------------------------------------------------------------
 * Global kernel accessor (public API of the unified theme).
 * ------------------------------------------------------------------------- */

if ( ! function_exists( 'virgol' ) ) {
        /**
         * Global accessor for the VIRGOL core kernel.
         *
         * @return VIRGOL\Core\Kernel
         */
        function virgol(): VIRGOL\Core\Kernel {
                return VIRGOL\Core\Kernel::init();
        }
}

/* ---------------------------------------------------------------------------
 * WooCommerce HPOS compatibility declaration.
 * ------------------------------------------------------------------------- */

add_action(
        'before_woocommerce_init',
        static function (): void {
                if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
                        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
                }
        }
);

/* ---------------------------------------------------------------------------
 * Environment guard: block activation on unsupported PHP, report loudly.
 * ------------------------------------------------------------------------- */

if ( version_compare( PHP_VERSION, VIRGOL_MIN_PHP, '<' ) && is_admin() ) {
        add_action(
                'admin_notices',
                static function (): void {
                        printf(
                                '<div class="notice notice-error"><p>%s</p></div>',
                                esc_html( sprintf(
                                        /* translators: %s: required PHP version. */
                                        __( 'قالب VIRGOL به PHP نسخه %s یا بالاتر نیاز دارد.', 'virgol' ),
                                        VIRGOL_MIN_PHP
                                ) )
                        );
                }
        );

        return;
}

/* ---------------------------------------------------------------------------
 * Unified boot sequence.
 *
 * Mirrors the historical plugin load order (core → modules → builder →
 * slider → storefront → elementor) inside the theme lifecycle, then boots
 * the registered capability modules and runs pending migrations.
 * ------------------------------------------------------------------------- */

add_action(
        'after_setup_theme',
        static function (): void {
                // 1) Core infrastructure (container, settings, REST, permissions…).
                $core = VIRGOL\Core\Kernel::init();

                // 2) Iranian capability modules (wallet, loyalty, OTP, invoice…).
                VIRGOL\Modules\Kernel::instance();

                // 3) Visual builder (canvas editor, template CPT, card renderer…).
                VIRGOL\VisualBuilder\Kernel::instance();

                // 4) Motion slider engine.
                VGL\MotionSlider\Kernel::instance();

                // 5) Storefront services (chrome, shop engine, search, digits…).
                VIRGOL_Child\Kernel::boot();

                // 6) Elementor integration — only when Elementor actually runs.
                if ( did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' ) ) {
                        VIRGOL\Elementor\Kernel::instance();
                }

                // 7) Boot every registered capability module (old plugins_loaded@20).
                $core->boot_modules();

                // 8) Run pending database migrations (old plugins_loaded@25).
                $core->maybe_migrate();

                // 9) Theme setup (supports, menus, sizes, Woo declaration).
                VIRGOL_Child\Theme\Setup::init();

                /**
                 * Fires after the unified VIRGOL theme kernel has booted.
                 *
                 * @param \VIRGOL\Core\Kernel $kernel Core kernel.
                 */
                do_action( 'virgol/theme/booted', $core );
        },
        2
);

/* ---------------------------------------------------------------------------
 * Installation / uninstall lifecycle.
 * ------------------------------------------------------------------------- */

add_action(
        'after_switch_theme',
        static function (): void {
                VIRGOL\Core\Theme\Installer::install();
        }
);

/* ---------------------------------------------------------------------------
 * Demo content importer endpoints (nonce + capability inside handlers).
 * ------------------------------------------------------------------------- */

add_action( 'admin_post_virgol_demo_import', array( 'VIRGOL\Core\Theme\DemoImporter', 'handle_import' ) );
add_action( 'admin_post_virgol_demo_purge', array( 'VIRGOL\Core\Theme\DemoImporter', 'handle_purge' ) );
