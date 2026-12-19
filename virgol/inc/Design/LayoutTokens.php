<?php
/**
 * VIRGOL Child - Layout / spacing / grid / breakpoints tokens (VGL-016).
 *
 * Emits `--vgl-layout-*` CSS custom properties owned by the child theme.
 * These compose with the Core `--vgl-*` design tokens (colors, typography,
 * shape) - the child never re-declares Core-owned tokens.
 *
 * @package VIRGOL_Child\Design
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Design;

use VIRGOL_Child\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Layout token emitter.
 */
final class LayoutTokens {

	/**
	 * Breakpoint map (px). Mobile-first: min-width queries.
	 *
	 * @var array<string, int>
	 */
	private const BREAKPOINTS = array(
		'mobile'  => 480,
		'tablet'  => 768,
		'wide'    => 1024,
		'desktop' => 1200,
		'xl'      => 1440,
	);

	/**
	 * Spacing scale (px) - 4px base grid, RTL-friendly logical properties.
	 *
	 * @var array<string, int>
	 */
	private const SPACING = array(
		'1'  => 4,
		'2'  => 8,
		'3'  => 12,
		'4'  => 16,
		'5'  => 20,
		'6'  => 24,
		'8'  => 32,
		'10' => 40,
		'12' => 48,
		'16' => 64,
		'20' => 80,
		'24' => 96,
	);

	/**
	 * Grid columns map.
	 *
	 * @var array<string, int>
	 */
	private const COLUMNS = array(
		'1' => 1,
		'2' => 2,
		'3' => 3,
		'4' => 4,
		'5' => 5,
		'6' => 6,
	);

	/**
	 * Child kernel.
	 *
	 * @var Kernel
	 */
	private Kernel $kernel;

	/**
	 * Constructor.
	 *
	 * @param Kernel $kernel Child kernel.
	 */
	public function __construct( Kernel $kernel ) {
		$this->kernel = $kernel;
	}

	/**
	 * Token map (name without prefix => value).
	 *
	 * @return array<string, string>
	 */
	public function tokens(): array {
		$container = 1280;

		$settings = $this->kernel->core_settings();

		if ( null !== $settings ) {
			try {
				$container = (int) $settings->get( 'design.container_width' );
			} catch ( \Throwable $e ) { // Fall back to the default below.
				$container = 1280;
			}
		}

		$tokens = array(
			// Container + gutters.
			'container'       => $container . 'px',
			'container-narrow' => '900px',
			'gutter'          => '16px',
			'gutter-lg'       => '24px',

			// Spacing scale.
			'section-space'   => '64px',
			'section-space-sm' => '32px',
			'card-gap'        => '20px',

			// Grid.
			'columns'         => '4',
			'grid-gap'        => '20px',

			// Header geometry.
			'header-height'   => '72px',
			'header-sticky-height' => '60px',
			'mobile-header-height' => '56px',
		);

		foreach ( self::SPACING as $step => $px ) {
			$tokens[ "space-{$step}" ] = $px . 'px';
		}

		foreach ( self::BREAKPOINTS as $name => $px ) {
			$tokens[ "breakpoint-{$name}" ] = $px . 'px';
		}

		foreach ( self::COLUMNS as $name => $n ) {
			$tokens[ "col-{$name}" ] = (string) $n;
		}

		/**
		 * Filter the child layout tokens.
		 *
		 * @param array<string, string> $tokens Token map.
		 */
		return apply_filters( 'virgol/child/layout_tokens', $tokens );
	}

	/**
	 * CSS custom property declarations (`--vgl-layout-*`).
	 *
	 * @return string Declarations only.
	 */
	public function css_variables(): string {
		$out = array();

		foreach ( $this->tokens() as $name => $value ) {
			$out[] = sprintf( '--vgl-layout-%s:%s;', $name, $value );
		}

		return implode( "\n", $out );
	}

	/**
	 * Root block for wp_add_inline_style.
	 *
	 * @return string
	 */
	public function css_root_block(): string {
		return ":root{\n" . $this->css_variables() . "\n}";
	}
}
