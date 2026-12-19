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

if ( ! defined( 'VIRGOL_THEME_VERSION' ) ) {
	define( 'VIRGOL_THEME_VERSION', '2.0.0' );
}
if ( ! defined( 'VIRGOL_THEME_FILE' ) ) {
	define( 'VIRGOL_THEME_FILE', __FILE__ );
}
if ( ! defined( 'VIRGOL_THEME_DIR' ) ) {
	define( 'VIRGOL_THEME_DIR', trailingslashit( get_template_directory() ) );
}
if ( ! defined( 'VIRGOL_THEME_URL' ) ) {
	define( 'VIRGOL_THEME_URL', trailingslashit( get_template_directory_uri() ) );
}

/*
 * Internal module identifiers. The historical names and versions are kept so
 * that database migrations, settings stores and REST namespaces installed by
 * the former packages keep working unchanged (data continuity law).
 */
if ( ! defined( 'VIRGOL_CORE_VERSION' ) ) {
	define( 'VIRGOL_CORE_VERSION', '1.2.1' );
}
if ( ! defined( 'VIRGOL_CORE_FILE' ) ) {
	define( 'VIRGOL_CORE_FILE', __FILE__ );
}
if ( ! defined( 'VIRGOL_CORE_DIR' ) ) {
	define( 'VIRGOL_CORE_DIR', VIRGOL_THEME_DIR . 'app/' );
}
if ( ! defined( 'VIRGOL_CORE_URL' ) ) {
	define( 'VIRGOL_CORE_URL', VIRGOL_THEME_URL . 'app/' );
}

if ( ! defined( 'VIRGOL_CHILD_VERSION' ) ) {
	define( 'VIRGOL_CHILD_VERSION', '2.0.0' );
}
if ( ! defined( 'VIRGOL_CHILD_FILE' ) ) {
	define( 'VIRGOL_CHILD_FILE', __FILE__ );
}
if ( ! defined( 'VIRGOL_CHILD_DIR' ) ) {
	define( 'VIRGOL_CHILD_DIR', VIRGOL_THEME_DIR );
}
if ( ! defined( 'VIRGOL_CHILD_URL' ) ) {
	define( 'VIRGOL_CHILD_URL', VIRGOL_THEME_URL );
}

if ( ! defined( 'VIRGOL_MODULES_VERSION' ) ) {
	define( 'VIRGOL_MODULES_VERSION', '1.2.1' );
}
if ( ! defined( 'VIRGOL_MODULES_FILE' ) ) {
	define( 'VIRGOL_MODULES_FILE', __FILE__ );
}
if ( ! defined( 'VIRGOL_MODULES_DIR' ) ) {
	define( 'VIRGOL_MODULES_DIR', VIRGOL_THEME_DIR . 'modules/' );
}
if ( ! defined( 'VIRGOL_MODULES_URL' ) ) {
	define( 'VIRGOL_MODULES_URL', VIRGOL_THEME_URL . 'modules/' );
}

if ( ! defined( 'VIRGOL_VB_VERSION' ) ) {
	define( 'VIRGOL_VB_VERSION', '1.1.0' );
}
if ( ! defined( 'VIRGOL_VB_FILE' ) ) {
	define( 'VIRGOL_VB_FILE', __FILE__ );
}
if ( ! defined( 'VIRGOL_VB_DIR' ) ) {
	define( 'VIRGOL_VB_DIR', VIRGOL_THEME_DIR . 'builder/' );
}
if ( ! defined( 'VIRGOL_VB_URL' ) ) {
	define( 'VIRGOL_VB_URL', VIRGOL_THEME_URL . 'builder/' );
}

if ( ! defined( 'VIRGOL_MS_VERSION' ) ) {
	define( 'VIRGOL_MS_VERSION', '1.1.0' );
}
if ( ! defined( 'VIRGOL_MS_FILE' ) ) {
	define( 'VIRGOL_MS_FILE', __FILE__ );
}
if ( ! defined( 'VIRGOL_MS_DIR' ) ) {
	define( 'VIRGOL_MS_DIR', VIRGOL_THEME_DIR . 'slider/' );
}
if ( ! defined( 'VIRGOL_MS_URL' ) ) {
	define( 'VIRGOL_MS_URL', VIRGOL_THEME_URL . 'slider/' );
}

if ( ! defined( 'VIRGOL_EL_VERSION' ) ) {
	define( 'VIRGOL_EL_VERSION', '1.0.0' );
}
if ( ! defined( 'VIRGOL_EL_FILE' ) ) {
	define( 'VIRGOL_EL_FILE', __FILE__ );
}
if ( ! defined( 'VIRGOL_EL_DIR' ) ) {
	define( 'VIRGOL_EL_DIR', VIRGOL_THEME_DIR . 'integrations/' );
}
if ( ! defined( 'VIRGOL_EL_URL' ) ) {
	define( 'VIRGOL_EL_URL', VIRGOL_THEME_URL . 'integrations/' );
}

if ( ! defined( 'VIRGOL_MIN_PHP' ) ) {
	define( 'VIRGOL_MIN_PHP', '7.4' );
}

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

/*
 * Core ownership guard. Runs before anything else consumes Core so that a
 * duplicate (legacy `virgol-core` plugin still active next to the theme's own
 * `app/`) is detected, explained in the admin, and resolvable in one click
 * without touching the database.
 */
VIRGOL\Core\CoreGuard::boot();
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

/*
 * Footer newsletter: an integration point, not a mail service. The handler
 * verifies the request and fires `virgol/footer/newsletter_signup` so a mailing
 * plugin can subscribe the address. The theme itself stores nothing.
 */
add_action(
        'admin_post_virgol_footer_newsletter',
        static function (): void {
                check_admin_referer( 'virgol_footer_newsletter' );

                $email = isset( $_POST['email'] ) ? sanitize_email( (string) wp_unslash( $_POST['email'] ) ) : '';

                if ( $email && is_email( $email ) ) {
                        /**
                         * Newsletter signup integration point.
                         *
                         * @param string $email Validated address.
                         */
                        do_action( 'virgol/footer/newsletter_signup', $email );
                }

                wp_safe_redirect( add_query_arg( 'virgol_newsletter', '1', wp_get_referer() ?: home_url( '/' ) ) );
                exit;
        }
);

add_action(
        'admin_post_nopriv_virgol_footer_newsletter',
        static function (): void {
                check_admin_referer( 'virgol_footer_newsletter' );

                $email = isset( $_POST['email'] ) ? sanitize_email( (string) wp_unslash( $_POST['email'] ) ) : '';

                if ( $email && is_email( $email ) ) {
                        /** This action is documented above. */
                        do_action( 'virgol/footer/newsletter_signup', $email );
                }

                wp_safe_redirect( add_query_arg( 'virgol_newsletter', '1', wp_get_referer() ?: home_url( '/' ) ) );
                exit;
        }
);

/*
 * Demo library import: validated manifest + verified import report. Product
 * content is reported as skipped when WooCommerce is not active, never faked.
 */
add_action(
        'admin_post_virgol_demo_library_import',
        static function (): void {
                if ( ! \VIRGOL\Core\Permissions\PermissionManager::can_manage() ) {
                        wp_die( esc_html__( 'You are not allowed to import demos.', 'virgol-core' ), 403 );
                }

                check_admin_referer( 'virgol_demo_library_import' );

                $id     = isset( $_POST['demo'] ) ? sanitize_key( (string) wp_unslash( $_POST['demo'] ) ) : '';
                $result = \VIRGOL\Core\Theme\DemoLibrary::import( $id );

                $flag = is_wp_error( $result ) ? 'error' : 'imported';

                wp_safe_redirect( add_query_arg( array( 'page' => 'virgol', 'virgol-demo' => $flag ), admin_url( 'admin.php' ) ) );
                exit;
        }
);

add_action( 'admin_post_virgol_demo_import', array( 'VIRGOL\Core\Theme\DemoImporter', 'handle_import' ) );
add_action( 'admin_post_virgol_demo_purge', array( 'VIRGOL\Core\Theme\DemoImporter', 'handle_purge' ) );
