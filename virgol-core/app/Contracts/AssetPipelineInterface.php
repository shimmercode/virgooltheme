<?php
/**
 * VIRGOL Core - Conditional asset pipeline contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Contract for the shared CSS/JS pipeline. Rule: every handle must declare a
 * load condition so nothing ships to pages that never use it
 * (WP Rocket / LiteSpeed Cache friendly).
 */
interface AssetPipelineInterface {

	/**
	 * Registers a stylesheet for later conditional enqueues.
	 *
	 * @param string      $handle   Asset handle (prefixed `vgl-`).
	 * @param string      $rel_path Path relative to the owning package root.
	 * @param string[]    $deps     Dependencies.
	 * @param string|null $version  Version string (defaults to package version).
	 */
	public function register_style( string $handle, string $rel_path, array $deps = [], ?string $version = null ): void;

	/**
	 * Registers a script for later conditional enqueues.
	 *
	 * @param string                $handle   Asset handle (prefixed `vgl-`).
	 * @param string                $rel_path Path relative to the owning package root.
	 * @param string[]              $deps     Dependencies.
	 * @param array<string,mixed>   $localize Data passed to the script (`data` object).
	 */
	public function register_script( string $handle, string $rel_path, array $deps = [], array $localize = [] ): void;

	/**
	 * Enqueues a registered handle only when the condition matches.
	 *
	 * @param string   $handle    Asset handle.
	 * @param callable $condition Callable evaluated once per request.
	 * @param string   $context   front|admin|editor.
	 */
	public function enqueue_if( string $handle, callable $condition, string $context = 'front' ): void;
}
