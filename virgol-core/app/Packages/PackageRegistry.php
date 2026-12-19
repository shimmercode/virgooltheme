<?php
/**
 * VIRGOL Core - Package registry.
 *
 * The six packages announce themselves here through the public API
 * (`virgol()->packages()->register( $slug, $version )`); Core only reads
 * and displays. No package-internal access anywhere.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Packages;

use VIRGOL\Core\Logging\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of the six VIRGOL packages.
 */
final class PackageRegistry {

	/**
	 * Canonical package slugs and labels.
	 *
	 * @var array<string, string>
	 */
	public const PACKAGES = array(
		'core'           => 'VIRGOL Core',
		'child'          => 'VIRGOL Child Theme',
		'visual-builder' => 'VIRGOL Visual Builder',
		'elementor'      => 'VIRGOL Elementor',
		'modules'        => 'VIRGOL Modules',
		'motion-slider'  => 'VIRGOL Motion Slider',
	);

	/**
	 * Registered packages option.
	 */
	public const OPTION = 'virgol_packages';

	/**
	 * Logger.
	 *
	 * @var Logging\Logger|null
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param Logging\Logger|null $logger Optional logger.
	 */
	public function __construct( $logger = null ) {
		$this->logger = $logger;
	}

	/**
	 * Registered map.
	 *
	 * @return array<string, array{version:string, registered_at:string}>
	 */
	private function stored(): array {
		$option = get_option( self::OPTION, array() );

		return is_array( $option ) ? $option : array();
	}

	/**
	 * Registers/updates a package presence.
	 *
	 * @param string $slug    Package slug (one of PACKAGES).
	 * @param string $version Package version.
	 */
	public function register( string $slug, string $version ): void {
		if ( ! isset( self::PACKAGES[ $slug ] ) ) {
			throw new \InvalidArgumentException( sprintf( 'VIRGOL packages: unknown slug "%s".', $slug ) );
		}

		$map     = $this->stored();
		$changed = ! isset( $map[ $slug ] ) || ( $map[ $slug ]['version'] ?? '' ) !== $version;

		$map[ $slug ] = array(
			'version'       => $version,
			'registered_at' => gmdate( 'Y-m-d H:i:s' ),
		);

		update_option( self::OPTION, $map, false );

		if ( $changed && $this->logger ) {
			$this->logger->audit( 'package_registered', $slug, array( 'version' => $version ) );
		}

		/**
		 * Fires when a VIRGOL package announces itself.
		 *
		 * @param string $slug    Package slug.
		 * @param string $version Package version.
		 */
		do_action( 'virgol/core/package_registered', $slug, $version );
	}

	/**
	 * Full expected list with presence info.
	 *
	 * @return array<string, array{label:string, version:?string, registered_at:?string, active:bool}>
	 */
	public function all(): array {
		$map = $this->stored();
		$out = array();

		foreach ( self::PACKAGES as $slug => $label ) {
			$entry = $map[ $slug ] ?? null;

			$out[ $slug ] = array(
				'label'         => $label,
				'version'       => $entry ? (string) ( $entry['version'] ?? '' ) : null,
				'registered_at' => $entry ? (string) ( $entry['registered_at'] ?? '' ) : null,
				'active'        => null !== $entry,
			);
		}

		return $out;
	}

	/**
	 * Whether a package is present.
	 *
	 * @param string $slug Package slug.
	 */
	public function is_active( string $slug ): bool {
		return isset( $this->stored()[ $slug ] );
	}

	/**
	 * Core self-registration (activation/boot).
	 */
	public function self_register(): void {
		$this->register( 'core', VIRGOL_CORE_VERSION );
	}
}
