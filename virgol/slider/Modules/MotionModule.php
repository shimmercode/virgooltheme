<?php
/**
 * VIRGOL Motion Slider - Core module bridge (VGL-073).
 *
 * Registers the slider engine in the Core module registry so it can be
 * shown/hidden on the VIRGOL dashboard; frontend rendering stays available
 * regardless (shortcodes are content, not dashboard chrome).
 *
 * @package VIRGOL\MotionSlider\Modules
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VGL\MotionSlider\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Motion slider module.
 */
final class MotionModule implements ModuleInterface {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'motion-slider';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'اسلایدر موشن', 'virgol-motion-slider' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'اسلایدر حرکتی با تایم‌لاین و کی‌فریم‌های چندلایه، صحنه‌های چندگانه، پخش خودکار و رندر سبک ۶۰ فریم (فقط transform/opacity، بدون CLS).', 'virgol-motion-slider' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function package(): string {
		return 'motion-slider';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return defined( 'VIRGOL_MS_VERSION' ) ? VIRGOL_MS_VERSION : '1.0.0';
	}

	/**
	 * {@inheritDoc}
	 */
	public function dependencies(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_active(): bool {
		if ( ! function_exists( 'virgol' ) ) {
			return true; // Standalone engine keeps working.
		}

		try {
			return virgol()->modules()->is_active( $this->id() );
		} catch ( \Throwable $e ) {
			return true;
		}
	}

	/**
	 * {@inheritDoc} Frontend hooks are already registered by the kernel;
	 * module state only gates dashboard visibility.
	 */
	public function register(): void {
		// Nothing extra - kernel already hooked everything.
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_activate(): void {
		if ( function_exists( 'virgol' ) ) {
			try {
				virgol()->logger()->audit( 'motion_slider_module_activated', $this->id(), array( 'version' => $this->version() ) );
			} catch ( \Throwable $e ) {
				// Logging optional.
			}
		}
	}

	/**
	 * {@inheritDoc} Sliders stay intact - deactivation only hides the menu.
	 */
	public function on_deactivate(): void {
		// Slider content is never deleted.
	}
}
