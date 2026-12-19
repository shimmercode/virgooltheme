<?php
/**
 * VIRGOL Elementor - Design tokens bridge (VGL-045).
 *
 * Maps the VIRGOL `--vgl-*` token system onto Elementor's global styling:
 * 1. Injects the token JSON as a global JS var for Elementor editors.
 * 2. Syncs Elementor system colors with VIRGOL palette through
 *    `elementor/element/...` system settings when available.
 * 3. Ensures the token stylesheet is present inside Elementor's preview
 *    iframe (the_content render context reuses the Core tokens layer).
 *
 * @package VIRGOL\Elementor\Integration
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor\Integration;

defined( 'ABSPATH' ) || exit;

/**
 * Token bridge.
 */
final class Tokens {

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'editor_tokens' ) );
		add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'frontend_tokens' ) );

		// Sync Elementor global colors with VIRGOL tokens (official filter).
		add_filter( 'elementor/settings/general/additional_system_colors', array( $this, 'system_colors' ) );
	}

	/**
	 * Passes the token JSON to the editor JS.
	 */
	public function editor_tokens(): void {
		if ( ! function_exists( 'virgol' ) ) {
			return;
		}

		wp_register_script( 'virgol-el-tokens', false, array(), VIRGOL_EL_VERSION, false );
		wp_enqueue_script( 'virgol-el-tokens' );
		wp_add_inline_script(
			'virgol-el-tokens',
			'window.VirgolTokens = ' . virgol()->design_system()->tokens_json() . ';',
			'before'
		);
	}

	/**
	 * Frontend: guarantee the tokens layer exists (Elementor pages may skip
	 * the theme enqueue chain).
	 */
	public function frontend_tokens(): void {
		if ( wp_style_is( 'virgol-tokens', 'enqueued' ) ) {
			return; // Core already injected the token layer.
		}

		if ( ! function_exists( 'virgol' ) ) {
			return;
		}

		wp_register_style( 'virgol-tokens', false, array(), VIRGOL_CORE_VERSION );
		wp_enqueue_style( 'virgol-tokens' );
		wp_add_inline_style( 'virgol-tokens', virgol()->design_system()->css_root_block() );
	}

	/**
	 * Adds VIRGOL palette entries to Elementor system colors.
	 *
	 * @param array<int, array<string, string>> $colors Existing colors.
	 * @return array<int, array<string, string>>
	 */
	public function system_colors( array $colors ): array {
		if ( ! function_exists( 'virgol' ) ) {
			return $colors;
		}

		$tokens = virgol()->design_system()->tokens();

		$colors[] = array(
			'_id'  => 'virgol-primary',
			'title' => __( 'VIRGOL Primary', 'virgol-elementor' ),
			'color' => (string) ( $tokens['color-primary'] ?? '#0f5ef7' ),
		);

		$colors[] = array(
			'_id'  => 'virgol-secondary',
			'title' => __( 'VIRGOL Secondary', 'virgol-elementor' ),
			'color' => (string) ( $tokens['color-secondary'] ?? '#111827' ),
		);

		$colors[] = array(
			'_id'  => 'virgol-accent',
			'title' => __( 'VIRGOL Accent', 'virgol-elementor' ),
			'color' => (string) ( $tokens['color-accent'] ?? '#f59e0b' ),
		);

		return $colors;
	}
}
