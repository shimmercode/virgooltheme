<?php
/**
 * VIRGOL Visual Builder - Core module bridge (VGL-019).
 *
 * Registers the builder in the Core module registry so it can be enabled
 * /disabled independently from the VIRGOL dashboard (isolation law).
 *
 * @package VIRGOL\VisualBuilder\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\VisualBuilder\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Builder module.
 */
final class BuilderModule implements ModuleInterface {

	/**
	 * Builder kernel.
	 *
	 * @var Kernel
	 */
	private Kernel $kernel;

	/**
	 * Constructor.
	 *
	 * @param Kernel $kernel Builder kernel.
	 */
	public function __construct( Kernel $kernel ) {
		$this->kernel = $kernel;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'visual-builder';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Visual Builder', 'virgol-visual-builder' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'Drag & drop store template builder: sections, product card, shop, single product, header and footer.', 'virgol-visual-builder' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function package(): string {
		return 'visual-builder';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return VIRGOL_VB_VERSION;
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
			return true; // Standalone builder keeps working.
		}

		try {
			return virgol()->modules()->is_active( $this->id() );
		} catch ( \Throwable $e ) {
			return true;
		}
	}

	/**
	 * {@inheritDoc} Frontend hooks always register (assets/conditions);
	 * module state only gates dashboard visibility of heavy editors.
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
				virgol()->logger()->audit( 'builder_module_activated', $this->id(), array( 'version' => VIRGOL_VB_VERSION ) );
			} catch ( \Throwable $e ) {
				// Logging optional.
			}
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_deactivate(): void {
		// Templates stay intact - deactivation only hides the editor.
	}
}
