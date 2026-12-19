<?php
/**
 * VIRGOL Core - Asset manager.
 *
 * Conditional loading law: VIRGOL admin CSS/JS enqueue ONLY on VIRGOL
 * pages; the plugin ships zero frontend assets (Phase 1 scope) so WP
 * Rocket / LiteSpeed page loads stay untouched.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Assets;

use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Admin asset pipeline.
 */
final class AssetManager {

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
	 * Enqueues assets on VIRGOL admin pages only.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function enqueue_admin( string $hook ): void {
		if ( false === strpos( $hook, 'virgol' ) ) {
			return;
		}

		$css_file = VIRGOL_CORE_DIR . 'assets/css/virgol-admin.css';
		$js_file  = VIRGOL_CORE_DIR . 'assets/js/virgol-admin.js';

		wp_enqueue_style(
			'virgol-admin',
			VIRGOL_CORE_URL . 'assets/css/virgol-admin.css',
			array( 'virgol-admin-fonts' ),
			is_file( $css_file ) ? (string) filemtime( $css_file ) : VIRGOL_CORE_VERSION
		);

		wp_enqueue_style(
			'virgol-admin-fonts',
			VIRGOL_CORE_URL . 'assets/css/virgol-fonts.css',
			array(),
			VIRGOL_CORE_VERSION
		);

		wp_enqueue_script(
			'virgol-admin',
			VIRGOL_CORE_URL . 'assets/js/virgol-admin.js',
			array( 'wp-api-fetch' ),
			is_file( $js_file ) ? (string) filemtime( $js_file ) : VIRGOL_CORE_VERSION,
			true
		);

		wp_localize_script(
			'virgol-admin',
			'VirgolAdmin',
			array(
				'restRoot'      => 'virgol/v1',
				'nonce'         => wp_create_nonce( 'wp_rest' ),
				'rtl'           => is_rtl(),
				'persianDigits' => (bool) $this->settings->get( 'dashboard.persian_digits' ),
				'i18n'          => array(
					'confirmToggle' => __( 'Are you sure you want to change this module state?', 'virgol-core' ),
					'activating'    => __( 'Activating…', 'virgol-core' ),
					'deactivating'  => __( 'Deactivating…', 'virgol-core' ),
					'error'         => __( 'Operation failed.', 'virgol-core' ),
					'done'          => __( 'Done.', 'virgol-core' ),
				),
			)
		);
	}

	/**
	 * Phase 1 ships no frontend assets - documented contract.
	 */
	public function has_frontend_assets(): bool {
		return false;
	}
}
