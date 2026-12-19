<?php
/**
 * VIRGOL Core - Module registry (full implementation).
 *
 * Lifecycle: register() -> (runtime boot when state=active) ->
 * activate()/deactivate() with dependency + dependent isolation checks.
 * State persists in `virgol_active_modules`; metadata snapshots in
 * `virgol_module_meta` power orphan detection when a package is disabled.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

use VIRGOL\Core\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of VIRGOL modules.
 */
final class ModuleRegistry {

	/**
	 * Option holding active module ids.
	 */
	public const ACTIVE_OPTION = 'virgol_active_modules';

	/**
	 * Option holding module metadata snapshots (id => meta).
	 */
	public const META_OPTION = 'virgol_module_meta';

	/**
	 * Registered modules keyed by id.
	 *
	 * @var array<string, ModuleInterface>
	 */
	private array $modules = array();

	/**
	 * Module ids booted in this request.
	 *
	 * @var array<string, bool>
	 */
	private array $booted = array();

	/**
	 * Request-level cache of the active ids option.
	 *
	 * @var array<int, string>|null
	 */
	private ?array $active_cache = null;

	/**
	 * Logger.
	 *
	 * @var Logging\Logger|null
	 */
	private $logger;

	/**
	 * Event dispatcher.
	 *
	 * @var EventDispatcher|null
	 */
	private $events;

	/**
	 * Constructor.
	 *
	 * @param Logging\Logger|null $logger Optional logger.
	 * @param EventDispatcher|null $events Optional event dispatcher.
	 */
	public function __construct( $logger = null, $events = null ) {
		$this->logger = $logger;
		$this->events = $events;
	}

	/**
	 * Active module ids (cached per request).
	 *
	 * @return array<int, string>
	 */
	private function active_ids(): array {
		if ( null === $this->active_cache ) {
			$option = get_option( self::ACTIVE_OPTION, array() );
			$this->active_cache = is_array( $option ) ? array_values( $option ) : array();
		}

		return $this->active_cache;
	}

	/**
	 * Persists the active ids option.
	 *
	 * @param array<int, string> $ids Active ids.
	 */
	private function save_active_ids( array $ids ): void {
		$ids                = array_values( array_unique( $ids ) );
		$this->active_cache = $ids;

		update_option( self::ACTIVE_OPTION, $ids, false );
	}

	/**
	 * Snapshots module metadata for orphan detection + dashboard display.
	 *
	 * @param ModuleInterface $module Module.
	 */
	private function save_meta( ModuleInterface $module ): void {
		$meta = (array) get_option( self::META_OPTION, array() );
		$id   = $module->id();

		$meta[ $id ] = array(
			'title'       => $module->title(),
			'description' => $module->description(),
			'package'     => $module->package(),
			'version'     => $module->version(),
			'updated_at'  => gmdate( 'Y-m-d H:i:s' ),
		);

		update_option( self::META_OPTION, $meta, false );
	}

	/**
	 * Safely runs a module callback; failures are logged, never fatal.
	 *
	 * @param string $id       Module id.
	 * @param string $method   Method name (register|on_activate|on_deactivate).
	 * @param ModuleInterface $module Module instance.
	 * @return true|\WP_Error
	 */
	private function safe_call( string $id, string $method, ModuleInterface $module ) {
		try {
			$module->{$method}();
		} catch ( \Throwable $e ) {
			if ( $this->logger ) {
				$this->logger->error(
					sprintf( 'module "%s": %s failed', $id, $method ),
					array(
						'exception' => get_class( $e ),
						'message'   => $e->getMessage(),
					),
					'modules'
				);
			}

			return new \WP_Error(
				'virgol_module_call_failed',
				sprintf( '%s (%s): %s', $id, $method, $e->getMessage() )
			);
		}

		return true;
	}

	/**
	 * Registers a module (deduplicated by id; same-id + different-class is
	 * treated as a programming error and logged).
	 *
	 * @param ModuleInterface $module Module instance.
	 */
	public function register( ModuleInterface $module ): void {
		$id = $module->id();

		if ( isset( $this->modules[ $id ] ) ) {
			if ( get_class( $this->modules[ $id ] ) !== get_class( $module ) && $this->logger ) {
				$this->logger->warning(
					sprintf( 'module "%s" registered twice with different classes', $id ),
					array(
						'first'  => get_class( $this->modules[ $id ] ),
						'second' => get_class( $module ),
					),
					'modules'
				);
			}

			return;
		}

		$this->modules[ $id ] = $module;
		$this->save_meta( $module );

		/**
		 * Fires after a module is registered.
		 *
		 * @param ModuleInterface $module Registered module.
		 */
		do_action( 'virgol/core/module_registered', $module );

		if ( $this->events ) {
			$this->events->dispatch( 'module_registered', $id );
		}

		// Boot now when the module state is already active (package re-boot).
		if ( $this->is_active( $id ) && ! isset( $this->booted[ $id ] ) ) {
			$this->booted[ $id ] = true;
			$this->safe_call( $id, 'register', $module );
		}
	}

	/**
	 * All registered modules.
	 *
	 * @return array<string, ModuleInterface>
	 */
	public function all(): array {
		return $this->modules;
	}

	/**
	 * One registered module.
	 *
	 * @param string $id Module id.
	 */
	public function get( string $id ): ?ModuleInterface {
		return $this->modules[ $id ] ?? null;
	}

	/**
	 * {@inheritDoc} true when the module id is in the active modules option.
	 *
	 * @param string $id Module id.
	 */
	public function is_active( string $id ): bool {
		return in_array( $id, $this->active_ids(), true );
	}

	/**
	 * Enables / disables a module id (persists to the option).
	 *
	 * @param string $id     Module id.
	 * @param bool   $active Desired state.
	 */
	public function set_active( string $id, bool $active ): void {
		$ids    = $this->active_ids();
		$exists = in_array( $id, $ids, true );

		if ( $active && ! $exists ) {
			$ids[] = $id;
		}

		if ( ! $active && $exists ) {
			$ids = array_values( array_diff( $ids, array( $id ) ) );
		}

		$this->save_active_ids( $ids );

		/**
		 * Fires after a module activation state changes.
		 *
		 * @param string $id     Module id.
		 * @param bool   $active New state.
		 */
		do_action( 'virgol/core/module_state_changed', $id, $active );
	}

	/**
	 * Activates a module: dependency checks -> on_activate() -> state ->
	 * runtime boot -> audit + event. Idempotent for already-active modules.
	 *
	 * @param string $id Module id.
	 * @return true|\WP_Error
	 */
	public function activate( string $id ) {
		$module = $this->get( $id );

		if ( null === $module ) {
			return new \WP_Error(
				'virgol_module_not_found',
				sprintf( 'Module "%s" is not registered.', $id ),
				array( 'status' => 404 )
			);
		}

		if ( $this->is_active( $id ) ) {
			return true;
		}

		foreach ( $module->dependencies() as $dep ) {
			if ( null === $this->get( $dep ) ) {
				return new \WP_Error(
					'virgol_module_dependency_missing',
					sprintf( 'Module "%s" requires module "%s" which is not registered.', $id, $dep ),
					array(
						'status'    => 409,
						'dependency' => $dep,
					)
				);
			}

			if ( ! $this->is_active( $dep ) ) {
				return new \WP_Error(
					'virgol_module_dependency_inactive',
					sprintf( 'Module "%s" requires module "%s" which is not active.', $id, $dep ),
					array(
						'status'    => 409,
						'dependency' => $dep,
					)
				);
			}
		}

		$result = $this->safe_call( $id, 'on_activate', $module );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$this->set_active( $id, true );

		$this->booted[ $id ] = true;
		$this->safe_call( $id, 'register', $module );

		if ( $this->logger ) {
			$this->logger->audit( 'module_activated', $id, array( 'package' => $module->package() ) );
		}

		/**
		 * Fires after a module is activated.
		 *
		 * @param string $id Module id.
		 */
		do_action( 'virgol/core/module_activated', $id );

		if ( $this->events ) {
			$this->events->dispatch( 'module_activated', $id );
		}

		return true;
	}

	/**
	 * Deactivates a module: dependent checks -> on_deactivate() -> state ->
	 * audit + event. Blocks removal while active dependents exist.
	 *
	 * @param string $id Module id.
	 * @return true|\WP_Error
	 */
	public function deactivate( string $id ) {
		$module = $this->get( $id );

		if ( null === $module ) {
			return new \WP_Error(
				'virgol_module_not_found',
				sprintf( 'Module "%s" is not registered.', $id ),
				array( 'status' => 404 )
			);
		}

		if ( ! $this->is_active( $id ) ) {
			return true;
		}

		$dependents = array();

		foreach ( $this->modules as $other ) {
			if ( $other->id() === $id ) {
				continue;
			}

			if ( in_array( $id, $other->dependencies(), true ) && $this->is_active( $other->id() ) ) {
				$dependents[] = $other->id();
			}
		}

		if ( ! empty( $dependents ) ) {
			return new \WP_Error(
				'virgol_module_dependent_active',
				sprintf( 'Module "%s" is required by: %s', $id, implode( ', ', $dependents ) ),
				array(
					'status'     => 409,
					'dependents' => $dependents,
				)
			);
		}

		$result = $this->safe_call( $id, 'on_deactivate', $module );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$this->set_active( $id, false );
		unset( $this->booted[ $id ] );

		if ( $this->logger ) {
			$this->logger->audit( 'module_deactivated', $id, array( 'package' => $module->package() ) );
		}

		/**
		 * Fires after a module is deactivated.
		 *
		 * @param string $id Module id.
		 */
		do_action( 'virgol/core/module_deactivated', $id );

		if ( $this->events ) {
			$this->events->dispatch( 'module_deactivated', $id );
		}

		return true;
	}

	/**
	 * Modules present in the meta snapshot but no longer registered
	 * (owning package disabled) - shown as orphaned in the dashboard.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function orphaned(): array {
		$meta = (array) get_option( self::META_OPTION, array() );
		$out  = array();

		foreach ( $meta as $id => $info ) {
			if ( ! isset( $this->modules[ $id ] ) ) {
				$out[ $id ] = array_merge(
					is_array( $info ) ? $info : array(),
					array( 'available' => false )
				);
			}
		}

		return $out;
	}

	/**
	 * Flat list for dashboard/REST: registered + orphaned.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list_all(): array {
		$out = array();

		foreach ( $this->modules as $id => $module ) {
			$out[] = array(
				'id'          => $id,
				'title'       => $module->title(),
				'description' => $module->description(),
				'package'     => $module->package(),
				'version'     => $module->version(),
				'active'      => $this->is_active( $id ),
				'available'   => true,
			);
		}

		foreach ( $this->orphaned() as $id => $info ) {
			$out[] = array(
				'id'          => (string) $id,
				'title'       => (string) ( $info['title'] ?? $id ),
				'description' => (string) ( $info['description'] ?? '' ),
				'package'     => (string) ( $info['package'] ?? '' ),
				'version'     => (string) ( $info['version'] ?? '' ),
				'active'      => $this->is_active( (string) $id ),
				'available'   => false,
			);
		}

		return $out;
	}

	/**
	 * Boots every registered module whose state is active.
	 */
	public function boot_active(): void {
		foreach ( $this->modules as $id => $module ) {
			if ( $this->is_active( $id ) && ! isset( $this->booted[ $id ] ) ) {
				$this->booted[ $id ] = true;
				$this->safe_call( $id, 'register', $module );
			}
		}
	}
}
