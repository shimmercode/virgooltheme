<?php
/**
 * VIRGOL Motion Slider - Kernel.
 *
 * Wires the slider engine services and registers the package as a VIRGOL
 * module (VGL-073), following the Visual Builder kernel contract exactly:
 * announce via `virgol()->packages()` + `virgol()->modules()`, never fatal
 * when Core is absent/broken (guarded).
 *
 * @package VIRGOL\MotionSlider
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider;

use VGL\MotionSlider\Editor\Metabox;
use VGL\MotionSlider\Modules\MotionModule;
use VGL\MotionSlider\PostType\SliderCPT;
use VGL\MotionSlider\Render\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Motion slider kernel.
 */
final class Kernel {

	/**
	 * Singleton instance.
	 *
	 * @var Kernel|null
	 */
	private static $instance = null;

	/**
	 * Services.
	 *
	 * @var array<string, object>
	 */
	private $services = array();

	/**
	 * Boots (or returns) the kernel once.
	 */
	public static function instance(): Kernel {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->wire_services();
		$this->add_hooks();
		$this->register_module();
	}

	/**
	 * Wires services.
	 */
	private function wire_services(): void {
		$this->services['cpt']      = new SliderCPT();
		$this->services['renderer'] = new Renderer( $this->services['cpt'] );
		$this->services['rest']     = new REST( $this->services['cpt'] );
	}

	/**
	 * Lifecycle hooks.
	 */
	private function add_hooks(): void {
		SliderCPT::init_hooks();
		Metabox::init_hooks();

		$this->services['rest']->register();
		$this->services['renderer']->register();
	}

	/**
	 * Registers the motion-slider module in the Core registries (independent
	 * activation/deactivation per the isolation law). Guarded: Core absent
	 * or broken must never fatal the slider package.
	 */
	private function register_module(): void {
		if ( ! function_exists( 'virgol' ) ) {
			return;
		}

		try {
			virgol()->packages()->register( 'motion-slider', VIRGOL_MS_VERSION );
			virgol()->modules()->register( new MotionModule() );
		} catch ( \Throwable $e ) { // Core absent/broken - keep the engine standalone.
			return;
		}
	}

	/**
	 * Service accessor.
	 *
	 * @param string $id Service id.
	 * @return object|null
	 */
	public function get( string $id ): ?object {
		return $this->services[ $id ] ?? null;
	}
}
