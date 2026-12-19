<?php
/**
 * Plugin Name:  VIRGOL Core
 * Plugin URI:   https://virgol.local
 * Description:  The unified VIRGOL layer: settings, design tokens, module registry and the Iranian commerce modules (wallet, OTP, loyalty, invoicing, campaigns, tracking, warranty, …). Lifted from VIRGOL 2.0.0's `app/` and `modules/` trees so the same code serves the theme and survives theme changes.
 * Version:      2.0.0
 * Requires PHP: 7.4
 * Requires at least: 6.5
 * Author:       VIRGOL Team
 * License:      GNU General Public License v2 or later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:  virgol-core
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/*
 * Ownership rule (single source, no duplicate systems).
 *
 * VIRGOL 2.0.0's theme carries the same `app/` + `modules/` trees. Plugins load
 * *before* the theme, so testing a constant here would be too late: the plugin
 * would declare the constants first and the theme's bare `define()` calls would
 * then warn on every request. We therefore look at the active theme's files
 * instead. If the theme owns Core, the plugin defines nothing and stays inert;
 * otherwise the plugin becomes the single owner of Core.
 */
$virgol_theme_core = trailingslashit( get_template_directory() ) . 'app/Kernel.php';

if ( defined( 'VIRGOL_CORE_DIR' ) || file_exists( $virgol_theme_core ) ) {
	return;
}

define( 'VIRGOL_CORE_VERSION', '1.2.1' );
define( 'VIRGOL_CORE_FILE', __FILE__ );
define( 'VIRGOL_CORE_DIR', trailingslashit( __DIR__ ) . 'app/' );
define( 'VIRGOL_CORE_URL', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'app/' );

define( 'VIRGOL_MODULES_VERSION', '1.2.1' );
define( 'VIRGOL_MODULES_FILE', __FILE__ );
define( 'VIRGOL_MODULES_DIR', trailingslashit( __DIR__ ) . 'modules/' );
define( 'VIRGOL_MODULES_URL', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'modules/' );

/* Admin screens display a "theme version"; in plugin mode the platform version stands in. */
defined( 'VIRGOL_THEME_VERSION' ) || define( 'VIRGOL_THEME_VERSION', '2.0.0' );
defined( 'VIRGOL_MIN_PHP' ) || define( 'VIRGOL_MIN_PHP', '7.4' );

require_once VIRGOL_CORE_DIR . 'Autoloader.php';
\VIRGOL\Core\Autoloader::register();

require_once VIRGOL_MODULES_DIR . 'Autoloader.php';
\VIRGOL\Modules\Autoloader::register();

if ( ! function_exists( 'virgol' ) ) {
	/**
	 * Public accessor to the Core kernel (same contract the theme exposes).
	 *
	 * @return \VIRGOL\Core\Kernel
	 */
	function virgol(): \VIRGOL\Core\Kernel {
		return \VIRGOL\Core\Kernel::init();
	}
}

if ( ! function_exists( 'virgol_fa_number' ) ) {
	/**
	 * Latin → Persian digits. Mirrors the theme helper so modules do not
	 * depend on theme scope for formatting.
	 *
	 * @param string $text Input text.
	 * @return string
	 */
	function virgol_fa_number( string $text ): string {
		return strtr(
			$text,
			array(
				'0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
				'5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
			)
		);
	}
}

/**
 * Boot order (WordPress 6.7+ safe):
 *
 * `plugins_loaded` is too early for anything that touches translations —
 * WordPress flags "translation loading was triggered too early" and the notice
 * is real, not cosmetic. Everything is therefore wired on `init`, where
 * `did_action('init')` is already 1: priority 0 loads the carried .mo files and
 * boots Core, priority 1 boots the module kernel. Module hooks themselves are
 * registered at the default priorities (10+), which WordPress still runs inside
 * the same `init` pass, and REST/admin hooks fire later regardless.
 */
add_action(
	'init',
	static function (): void {
		load_plugin_textdomain( 'virgol-core', false, dirname( plugin_basename( VIRGOL_CORE_FILE ) ) . '/languages' );
		load_plugin_textdomain( 'virgol-modules', false, dirname( plugin_basename( VIRGOL_CORE_FILE ) ) . '/languages' );
		\VIRGOL\Core\Kernel::init();
	},
	0
);

add_action(
	'init',
	static function (): void {
		// Modules register into Core's registry; they degrade gracefully
		// (announce_error) when Core or WooCommerce is absent.
		\VIRGOL\Modules\Kernel::instance();
	},
	1
);

register_activation_hook(
	__FILE__,
	static function (): void {
		update_option( 'virgol_core_activated_at', time(), false );
	}
);
