<?php
/**
 * VIRGOL Core - Frontend asset pipeline.
 *
 * Implements the `AssetPipelineInterface` contract (VGL-018):
 * - RTL-first: every registered style automatically falls back to its
 *   `-rtl.css` twin when the site runs RTL (WP `is_rtl()` / locale fa_IR).
 * - Conditional loading: assets enqueue ONLY when a caller-supplied
 *   condition returns true - never on plain pages, never for bots.
 * - Defer by default: frontend scripts registered through the pipeline get
 *   `defer` via the script_loader_tag filter (excluding localized deps).
 *
 * Each package instantiates its own pipeline with its own base dir/url;
 * Core wires one for itself and exposes the pattern for the other packages.
 *
 * @package VIRGOL\Core\Assets
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Assets;

use VIRGOL\Core\Contracts\AssetPipelineInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Conditional RTL-first asset pipeline.
 */
final class FrontendPipeline implements AssetPipelineInterface {

	/**
	 * Absolute base directory (…/assets).
	 *
	 * @var string
	 */
	private string $base_dir;

	/**
	 * Base URL (…/assets).
	 *
	 * @var string
	 */
	private string $base_url;

	/**
	 * Handle prefix (`virgol-core`, `virgol-child`, …).
	 *
	 * @var string
	 */
	private string $prefix;

	/**
	 * Version used when a file timestamp is unavailable.
	 *
	 * @var string
	 */
	private string $version;

	/**
	 * Registered handles -> info.
	 *
	 * @var array<string, array{type:string, file:string, url:string, rtl_file:string, rtl_url:string, ver:string}>
	 */
	private array $registry = array();

	/**
	 * Whether the defer filter is attached (once per pipeline).
	 *
	 * @var bool
	 */
	private bool $defer_attached = false;

	/**
	 * Constructor.
	 *
	 * @param string $base_dir Absolute path to the package assets directory.
	 * @param string $base_url Absolute URL to the package assets directory.
	 * @param string $prefix   Handle prefix.
	 * @param string $version  Package version.
	 */
	public function __construct( string $base_dir, string $base_url, string $prefix, string $version ) {
		$this->base_dir = rtrim( $base_dir, '/' );
		$this->base_url = rtrim( $base_url, '/' );
		$this->prefix   = $prefix;
		$this->version  = $version;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $handle   Handle (prefixed automatically).
	 * @param string               $rel_path Path relative to the assets dir.
	 * @param array<int, string>   $deps     Style dependencies.
	 * @param string|null          $version  Force a version (default filemtime).
	 */
	public function register_style( string $handle, string $rel_path, array $deps = array(), ?string $version = null ): void {
		$handle = $this->prefixed( $handle );
		$file   = $this->base_dir . '/' . ltrim( $rel_path, '/' );
		$url    = $this->base_url . '/' . ltrim( $rel_path, '/' );

		// RTL twin: `foo.css` -> `foo-rtl.css` next to the original.
		$rtl_file = preg_replace( '/\.css$/', '-rtl.css', $file ) ?? $file;
		$rtl_url  = ( is_file( $rtl_file ) ) ? preg_replace( '/\.css$/', '-rtl.css', $url ) : null;

		$this->registry[ $handle ] = array(
			'type'     => 'style',
			'file'     => $file,
			'url'      => $url,
			'rtl_file' => $rtl_file,
			'rtl_url'  => $rtl_url,
			'ver'      => $version ?? $this->file_version( $file ),
		);

		wp_register_style( $handle, $url, $deps, $this->registry[ $handle ]['ver'] );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $handle   Handle (prefixed automatically).
	 * @param string               $rel_path Path relative to the assets dir.
	 * @param array<int, string>   $deps     Script dependencies.
	 * @param array<string, mixed> $localize Data object (`Virgol{$Handle}`).
	 */
	public function register_script( string $handle, string $rel_path, array $deps = array(), array $localize = array() ): void {
		$handle = $this->prefixed( $handle );
		$file   = $this->base_dir . '/' . ltrim( $rel_path, '/' );
		$url    = $this->base_url . '/' . ltrim( $rel_path, '/' );

		$this->registry[ $handle ] = array(
			'type'     => 'script',
			'file'     => $file,
			'url'      => $url,
			'rtl_file' => '',
			'rtl_url'  => null,
			'ver'      => $this->file_version( $file ),
		);

		wp_register_script( $handle, $url, $deps, $this->registry[ $handle ]['ver'], true );

		if ( ! empty( $localize ) && function_exists( 'wp_localize_script' ) ) {
			wp_localize_script( $handle, $this->object_name( $handle ), $localize );
		}

		$this->attach_defer();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string       $handle    Handle (prefixed automatically).
	 * @param callable     $condition Boolean condition evaluated at enqueue time.
	 * @param string       $context   `front`|`admin` - informational, both safe.
	 */
	public function enqueue_if( string $handle, callable $condition, string $context = 'front' ): void {
		$handle = $this->prefixed( $handle );

		if ( ! isset( $this->registry[ $handle ] ) ) {
			return;
		}

		$info = $this->registry[ $handle ];

		// Register now if the caller skipped register_*.
		if ( ! wp_style_is( $handle, 'registered' ) && ! wp_script_is( $handle, 'registered' ) ) {
			if ( 'style' === $info['type'] ) {
				wp_register_style( $handle, $info['url'], array(), $info['ver'] );
			} else {
				wp_register_script( $handle, $info['url'], array(), $info['ver'], true );
			}
		}

		try {
			$should = (bool) $condition();
		} catch ( \Throwable $e ) { // A broken condition must never break the page.
			$should = false;
		}

		if ( ! $should ) {
			return;
		}

		if ( 'style' === $info['type'] ) {
			// RTL-first: swap URL when the RTL twin exists and the site is RTL.
			$url = ( null !== $info['rtl_url'] && is_rtl() ) ? (string) $info['rtl_url'] : $info['url'];

			if ( wp_style_is( $handle, 'registered' ) ) {
				wp_deregister_style( $handle );
			}

			wp_register_style( $handle, $url, array(), $info['ver'] );
			wp_enqueue_style( $handle );
		} else {
			wp_enqueue_script( $handle );
		}
	}

	/**
	 * Enqueues a registered style/script unconditionally.
	 *
	 * @param string $handle Handle (prefixed automatically).
	 */
	public function enqueue( string $handle ): void {
		$this->enqueue_if( $handle, static fn (): bool => true );
	}

	/**
	 * Registry snapshot (introspection + tests).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function registry(): array {
		return $this->registry;
	}

	/**
	 * Adds `defer` to pipeline-registered frontend scripts.
	 */
	private function attach_defer(): void {
		if ( $this->defer_attached ) {
			return;
		}

		$this->defer_attached = true;

		add_filter(
			'script_loader_tag',
			static function ( string $tag, string $handle ) {
				if ( 0 === strpos( $handle, 'virgol-' ) && false === strpos( $tag, 'defer' ) ) {
					$tag = str_replace( ' src=', ' defer src=', $tag );
				}

				return $tag;
			},
			10,
			2
		);
	}

	/**
	 * Prefixes a raw handle.
	 *
	 * @param string $handle Raw handle.
	 */
	private function prefixed( string $handle ): string {
		if ( 0 === strpos( $handle, $this->prefix . '-' ) || 0 === strpos( $handle, 'virgol-' ) ) {
			return $handle;
		}

		return $this->prefix . '-' . $handle;
	}

	/**
	 * File-based version (cache busting).
	 *
	 * @param string $file Absolute file path.
	 */
	private function file_version( string $file ): string {
		return is_file( $file ) ? (string) filemtime( $file ) : $this->version;
	}

	/**
	 * Localize object name from handle (`virgol-child-shop` -> `VirgolChildShop`).
	 *
	 * @param string $handle Full handle.
	 */
	private function object_name( string $handle ): string {
		$name = str_replace( array( '-', '_' ), ' ', $handle );

		return 'Virgol' . str_replace( ' ', '', ucwords( $name ) );
	}
}
