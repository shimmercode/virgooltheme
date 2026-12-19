<?php
/**
 * Core ownership guard: one authoritative Core, no silent duplicates.
 *
 * VIRGOL ships Core inside the theme (`app/`). An older deployment may still have
 * the standalone `virgol-core` plugin active. That plugin already returns early
 * when the theme owns Core, but the situation was invisible: no notice, no
 * explanation, no supported way to resolve it, and no protection if a future
 * copy of Core is loaded from somewhere else first.
 *
 * This guard provides:
 *  - a single authoritative owner decision, evaluated once per request;
 *  - detection of a duplicate Core (legacy plugin active next to theme Core);
 *  - an admin notice explaining the conflict in plain language;
 *  - a nonce + capability protected action that deactivates ONLY that plugin;
 *  - preservation of every stored setting, module state and custom table;
 *  - a diagnostics payload for tests and the status screen.
 *
 * It never deletes options, never touches unrelated plugins and never
 * deactivates anything without an explicit, authenticated administrator action.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Detects and resolves duplicate Core ownership.
 */
final class CoreGuard {

	/**
	 * Legacy plugin basename (plugin-dir relative).
	 */
	public const LEGACY_PLUGIN = 'virgol-core/virgol-core.php';

	/**
	 * admin-post action that resolves the conflict.
	 */
	public const ACTION = 'virgol_resolve_core_duplicate';

	/**
	 * Nonce action.
	 */
	public const NONCE = 'virgol_core_duplicate_nonce';

	/**
	 * Query flag set after a successful resolution.
	 */
	public const RESOLVED_FLAG = 'virgol_core_resolved';

	/**
	 * Cached diagnostics.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $diagnostics = null;

	/**
	 * Registers hooks. Safe to call once from the theme bootstrap.
	 */
	public static function boot(): void {
		add_action( 'admin_notices', array( self::class, 'render_notice' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle_resolve' ) );

		/**
		 * Fires once the ownership decision has been made, for diagnostics.
		 *
		 * @param array<string, mixed> $diagnostics Ownership diagnostics.
		 */
		do_action( 'virgol/core/ownership_resolved', self::diagnostics() );
	}

	/**
	 * Whether a plugin is active, without requiring admin includes on the front end.
	 *
	 * @param string $basename Plugin basename.
	 */
	public static function is_plugin_active( string $basename ): bool {
		if ( function_exists( 'is_plugin_active' ) ) {
			return (bool) is_plugin_active( $basename );
		}

		$active = (array) get_option( 'active_plugins', array() );

		if ( in_array( $basename, $active, true ) ) {
			return true;
		}

		if ( is_multisite() ) {
			$network = (array) get_site_option( 'active_sitewide_plugins', array() );

			return array_key_exists( $basename, $network );
		}

		return false;
	}

	/**
	 * Whether the legacy plugin's main file exists on disk.
	 */
	public static function legacy_plugin_installed(): bool {
		if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
			return false;
		}

		return file_exists( trailingslashit( WP_PLUGIN_DIR ) . self::LEGACY_PLUGIN );
	}

	/**
	 * Which tree actually owns Core on this request.
	 *
	 * @return string 'theme', 'plugin' or 'none'.
	 */
	public static function owner(): string {
		if ( ! defined( 'VIRGOL_CORE_FILE' ) ) {
			return 'none';
		}

		$file = (string) VIRGOL_CORE_FILE;

		if ( defined( 'WP_PLUGIN_DIR' ) && 0 === strpos( wp_normalize_path( $file ), wp_normalize_path( WP_PLUGIN_DIR ) ) ) {
			return 'plugin';
		}

		return 'theme';
	}

	/**
	 * True when two Core trees are present at the same time.
	 */
	public static function has_duplicate(): bool {
		return 'theme' === self::owner() && self::legacy_plugin_installed() && self::is_plugin_active( self::LEGACY_PLUGIN );
	}

	/**
	 * Stable diagnostics payload (also used by the test harness).
	 *
	 * @return array<string, mixed>
	 */
	public static function diagnostics(): array {
		if ( null !== self::$diagnostics ) {
			return self::$diagnostics;
		}

		$kernel_file = '';
		if ( class_exists( Kernel::class ) ) {
			$reflection  = new \ReflectionClass( Kernel::class );
			$kernel_file = (string) $reflection->getFileName();
		}

		$kernel_in_theme = '' !== $kernel_file && defined( 'VIRGOL_THEME_DIR' )
			&& 0 === strpos( wp_normalize_path( $kernel_file ), wp_normalize_path( (string) VIRGOL_THEME_DIR ) );

		self::$diagnostics = array(
			'owner'                => self::owner(),
			'core_file'            => defined( 'VIRGOL_CORE_FILE' ) ? (string) VIRGOL_CORE_FILE : '',
			'kernel_file'          => $kernel_file,
			'kernel_in_theme'      => $kernel_in_theme,
			'legacy_installed'     => self::legacy_plugin_installed(),
			'legacy_active'        => self::is_plugin_active( self::LEGACY_PLUGIN ),
			'duplicate'            => self::has_duplicate(),
			'single_owner'         => 'none' !== self::owner() && $kernel_in_theme && ! self::has_duplicate(),
			'can_deactivate'       => current_user_can( 'activate_plugins' ),
			'resolve_url'          => self::resolve_url(),
			// Data that must survive any resolution step.
			'settings_option'      => get_option( 'virgol_settings_core', null ),
			'modules_option'       => get_option( 'virgol_active_modules', null ),
		);

		return self::$diagnostics;
	}

	/**
	 * Signed URL of the resolution action.
	 */
	public static function resolve_url(): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION ),
			self::NONCE
		);
	}

	/**
	 * Admin notice: explicit, actionable, and only when the conflict is real.
	 */
	public static function render_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( isset( $_GET[ self::RESOLVED_FLAG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag.
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html__( 'VIRGOL Core: the legacy plugin was deactivated. Your settings, module states and module data were not touched.', 'virgol-core' )
			);
		}

		if ( ! self::has_duplicate() ) {
			return;
		}

		$diagnostics = self::diagnostics();
		?>
		<div class="notice notice-warning">
			<h2 style="margin-bottom:.4em;"><?php esc_html_e( 'VIRGOL Core is loaded twice', 'virgol-core' ); ?></h2>
			<p>
				<?php
				esc_html_e(
					'The theme already ships VIRGOL Core (settings, design tokens, module registry and commerce modules). The standalone plugin "VIRGOL Core" is also active. The plugin detects the theme copy and stays inert, so nothing is broken right now — but two Core packages on one site is a support hazard and will break on the next update of either side.',
					'virgol-core'
				);
				?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Recommended:', 'virgol-core' ); ?></strong>
				<?php esc_html_e( 'keep the theme copy and deactivate the plugin. Settings, module activation, customer wallets, OTP records and every other module table live in the database, not in the plugin files, so they are preserved.', 'virgol-core' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $diagnostics['resolve_url'] ); ?>">
					<?php esc_html_e( 'Deactivate the legacy VIRGOL Core plugin', 'virgol-core' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>">
					<?php esc_html_e( 'Review plugins manually', 'virgol-core' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Handles the resolution action: deactivates the legacy plugin only.
	 */
	public static function handle_resolve(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage plugins on this site.', 'virgol-core' ), 403 );
		}

		check_admin_referer( self::NONCE );

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		if ( self::is_plugin_active( self::LEGACY_PLUGIN ) && self::legacy_plugin_installed() ) {
			// Deactivate only VIRGOL's legacy Core plugin; nothing else is touched.
			deactivate_plugins( array( self::LEGACY_PLUGIN ), true );

			/**
			 * Fires after the duplicate Core was resolved.
			 *
			 * @param string $plugin Plugin basename that was deactivated.
			 */
			do_action( 'virgol/core/duplicate_resolved', self::LEGACY_PLUGIN );
		}

		self::$diagnostics = null;

		wp_safe_redirect( add_query_arg( self::RESOLVED_FLAG, '1', admin_url( 'plugins.php' ) ) );
		exit;
	}
}
