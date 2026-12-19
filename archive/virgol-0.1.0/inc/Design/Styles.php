<?php
/**
 * Injects design tokens into the front end and the block editor.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Design;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Module;

/**
 * Attaches the token stylesheet to the enqueued base stylesheet.
 */
final class Styles extends Module {

	/**
	 * Register the token service and the inline stylesheet hooks.
	 */
	public function register(): void {
		$tokens = new Tokens( $this->container->get( 'options' ) );

		$this->container->share( 'tokens', $tokens );

		add_action( 'wp_enqueue_scripts', array( $this, 'front' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor' ), 20 );
	}

	/**
	 * Front-end inline CSS.
	 */
	public function front(): void {
		$tokens = $this->container->get( 'tokens' );

		if ( $tokens instanceof Tokens ) {
			wp_add_inline_style( 'virgol-base', $tokens->css() );
		}
	}

	/**
	 * Block editor inline CSS (palette + font stack parity).
	 */
	public function editor(): void {
		$tokens = $this->container->get( 'tokens' );

		if ( ! $tokens instanceof Tokens ) {
			return;
		}

		$css = $tokens->css() . '.editor-styles-wrapper { font-family: var(--virgol-font-sans); }';

		wp_register_style( 'virgol-editor-tokens', false, array(), VIRGOL_VERSION );
		wp_enqueue_style( 'virgol-editor-tokens' );
		wp_add_inline_style( 'virgol-editor-tokens', $css );
	}
}
