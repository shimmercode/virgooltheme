<?php
/**
 * VIRGOL Elementor - Kernel (VGL-042..045).
 *
 * Wires the Elementor integration: widget registrar + category, dynamic
 * tags, token bridge. Everything hangs on OFFICIAL Elementor hooks; the
 * Elementor core is never modified.
 *
 * @package VIRGOL\Elementor
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor;

use VIRGOL\Elementor\Integration\Registrar;
use VIRGOL\Elementor\Integration\Tokens;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor integration kernel.
 */
final class Kernel {

	/**
	 * Singleton.
	 *
	 * @var Kernel|null
	 */
	private static ?Kernel $instance = null;

	/**
	 * Services.
	 *
	 * @var array<string, object>
	 */
	private array $services = array();

	/**
	 * Boots once.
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
		$this->services['registrar'] = new Registrar();
		$this->services['tokens']    = new Tokens();

		$this->services['registrar']->register();
		$this->services['tokens']->register();

		$this->announce_package();
	}

	/**
	 * Announces to the Core package registry + module registry.
	 */
	private function announce_package(): void {
		if ( ! function_exists( 'virgol' ) ) {
			return;
		}

		try {
			virgol()->packages()->register( 'elementor', VIRGOL_EL_VERSION );
		} catch ( \Throwable $e ) {
			return;
		}
	}

	/**
	 * Service accessor.
	 *
	 * @param string $id Service id.
	 */
	public function get( string $id ): ?object {
		return $this->services[ $id ] ?? null;
	}
}
