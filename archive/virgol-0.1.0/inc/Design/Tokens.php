<?php
/**
 * Design tokens.
 *
 * Converts theme settings into CSS custom properties. Every colour, radius,
 * shadow, spacing step and type step in the theme comes from here — no
 * hard-coded design values in component CSS.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Design;

defined( 'ABSPATH' ) || exit;

use Virgol\Options\Options;

/**
 * Builds the token stylesheet.
 */
final class Tokens {

	/**
	 * Settings.
	 *
	 * @var Options
	 */
	private Options $options;

	/**
	 * @param Options $options Settings store.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Font stacks per preset.
	 *
	 * @return array<string, string>
	 */
	public function font_stacks(): array {
		return array(
			'persian' => '"Vazirmatn", "Segoe UI", Tahoma, "Noto Sans Arabic", system-ui, sans-serif',
			'system'  => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
			'serif'   => '"Vazirmatn", Georgia, "Times New Roman", "Noto Serif", serif',
		);
	}

	/**
	 * Resolved shadow value.
	 */
	public function shadow(): string {
		switch ( $this->options->get( 'shadow_style' ) ) {
			case 'flat':
				return 'none';
			case 'deep':
				return '0 18px 45px -20px rgba(15, 23, 42, 0.45)';
			default:
				return '0 4px 18px -8px rgba(15, 23, 42, 0.18)';
		}
	}

	/**
	 * Fluid type scale built from the base size and ratio.
	 *
	 * @return array<string, string>
	 */
	public function type_scale(): array {
		$base  = $this->options->number( 'base_size' );
		$ratio = $this->options->number( 'type_scale' );
		$up    = static function ( float $step ) use ( $base, $ratio ): string {
			return round( $base * ( $ratio ** $step ), 2 ) . 'px';
		};

		return array(
			'font-size-2xs' => $up( -2 ),
			'font-size-xs'  => $up( -1 ),
			'font-size-sm'  => $up( -0.5 ),
			'font-size-md'  => round( $base, 2 ) . 'px',
			'font-size-lg'  => $up( 1 ),
			'font-size-xl'  => $up( 2 ),
			'font-size-2xl' => $up( 3 ),
			'font-size-3xl' => $up( 4 ),
			'font-size-4xl' => $up( 5 ),
		);
	}

	/**
	 * Spacing scale (multiples of the spacing unit).
	 *
	 * @return array<string, string>
	 */
	public function spacing(): array {
		$unit   = $this->options->number( 'spacing_unit' );
		$steps  = array( 1, 2, 3, 4, 5, 6, 8, 10, 12, 16, 20, 24 );
		$scale  = array();

		foreach ( $steps as $index => $multiplier ) {
			$scale[ 'space-' . ( $index + 1 ) ] = round( $unit * $multiplier, 2 ) . 'px';
		}

		return $scale;
	}

	/**
	 * All tokens as name => value.
	 *
	 * @return array<string, string>
	 */
	public function all(): array {
		$stacks  = $this->font_stacks();
		$preset  = (string) $this->options->get( 'font_preset' );
		$radius  = $this->options->number( 'radius_base' );
		$colors  = array(
			'color-primary' => (string) $this->options->get( 'color_primary' ),
			'color-accent'  => (string) $this->options->get( 'color_accent' ),
			'color-text'    => (string) $this->options->get( 'color_text' ),
			'color-muted'   => (string) $this->options->get( 'color_muted' ),
			'color-bg'      => (string) $this->options->get( 'color_bg' ),
			'color-surface' => (string) $this->options->get( 'color_surface' ),
			'color-border'  => (string) $this->options->get( 'color_border' ),
			'color-success' => (string) $this->options->get( 'color_success' ),
			'color-danger'  => (string) $this->options->get( 'color_danger' ),
		);

		$tokens = array(
			'font-sans'          => $stacks[ $preset ] ?? $stacks['persian'],
			'font-weight-body'   => '400',
			'font-weight-medium' => '500',
			'font-weight-bold'   => (string) (int) $this->options->number( 'heading_weight' ),
			'line-height'        => (string) $this->options->number( 'line_height' ),
			'container'          => (int) $this->options->number( 'container_width' ) . 'px',
			'container-narrow'   => '760px',
			'radius-sm'          => round( $radius * 0.45, 2 ) . 'px',
			'radius'             => round( $radius, 2 ) . 'px',
			'radius-lg'          => round( $radius * 1.6, 2 ) . 'px',
			'radius-pill'        => '999px',
			'shadow'             => $this->shadow(),
			'duration'           => '180ms',
			'ease'               => 'cubic-bezier(0.2, 0.8, 0.2, 1)',
		);

		$tokens = array_merge( $tokens, $colors, $this->type_scale(), $this->spacing() );

		/**
		 * Filter the design tokens before they become CSS.
		 *
		 * @param array<string, string> $tokens Token map.
		 */
		return (array) apply_filters( 'virgol/design/tokens', $tokens );
	}

	/**
	 * The generated `:root` block.
	 */
	public function css(): string {
		$lines = array();

		foreach ( $this->all() as $name => $value ) {
			$lines[] = sprintf( '  --virgol-%s: %s;', $name, $value );
		}

		$css  = ":root {\n" . implode( "\n", $lines ) . "\n}\n";
		$css .= "@media (prefers-reduced-motion: reduce) {\n  :root { --virgol-duration: 0ms; }\n}\n";

		$custom = (string) $this->options->get( 'custom_css' );

		if ( '' !== trim( $custom ) ) {
			$css .= "\n/* User CSS */\n" . $custom . "\n";
		}

		return $css;
	}
}
