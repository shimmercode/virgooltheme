<?php
/**
 * VIRGOL — Global helper functions.
 *
 * Persian digit formatting helpers and public kernel accessors used by
 * the storefront, builder, modules and Elementor widgets. Every helper is
 * guarded with function_exists so external code can safely pre-define it.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'virgol_fa_number' ) ) {
	/**
	 * Converts Latin digits to Persian digits.
	 *
	 * @param string $text Input text.
	 * @return string
	 */
	function virgol_fa_number( string $text ): string {
		$map = array(
			'0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
			'5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
		);

		return strtr( $text, $map );
	}
}

if ( ! function_exists( 'virgol_fa_percent' ) ) {
	/**
	 * Formats a Persian discount label.
	 *
	 * @param int $percent Discount percent.
	 * @return string
	 */
	function virgol_fa_percent( int $percent ): string {
		return virgol_fa_number( (string) $percent ) . '٪ تخفیف';
	}
}

if ( ! function_exists( 'virgol_vb' ) ) {
	/**
	 * Global accessor for the visual builder kernel (public package API).
	 *
	 * @return VIRGOL\VisualBuilder\Kernel|null
	 */
	function virgol_vb(): ?VIRGOL\VisualBuilder\Kernel {
		return VIRGOL\VisualBuilder\Kernel::instance();
	}
}

if ( ! function_exists( 'virgol_ms' ) ) {
	/**
	 * Global accessor for the motion slider kernel (public package API).
	 *
	 * @return VGL\MotionSlider\Kernel|null
	 */
	function virgol_ms(): ?VGL\MotionSlider\Kernel {
		return VGL\MotionSlider\Kernel::instance();
	}
}

if ( ! function_exists( 'virgol_child' ) ) {
	/**
	 * Global accessor for the storefront (legacy child) kernel.
	 *
	 * @return VIRGOL_Child\Kernel|null
	 */
	function virgol_child(): ?VIRGOL_Child\Kernel {
		return VIRGOL_Child\Kernel::instance();
	}
}
