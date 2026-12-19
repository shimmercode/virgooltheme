<?php
/**
 * VIRGOL Core - Module contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Every VIRGOL feature module must implement this contract so the module
 * registry can activate/deactivate it without touching code.
 *
 * Isolation law: a module being deactivated must never break other modules;
 * dependencies are checked before activation and dependents before removal.
 */
interface ModuleInterface {

	/**
	 * Unique module slug, e.g. `price-history`.
	 */
	public function id(): string;

	/**
	 * Human readable (Persian) title shown in the VIRGOL dashboard.
	 */
	public function title(): string;

	/**
	 * Persian description shown in the module list.
	 */
	public function description(): string;

	/**
	 * Owning package: core|child|visual-builder|elementor|modules|motion-slider.
	 */
	public function package(): string;

	/**
	 * Module semantic version.
	 */
	public function version(): string;

	/**
	 * Module ids this module depends on (must be registered + active first).
	 *
	 * @return array<int, string>
	 */
	public function dependencies(): array;

	/**
	 * Whether the module is currently enabled (active-modules option).
	 */
	public function is_active(): bool;

	/**
	 * Registers WordPress hooks. Called only when the module is active.
	 */
	public function register(): void;

	/**
	 * Activation routine (schema, defaults). Runs once on enable.
	 */
	public function on_activate(): void;

	/**
	 * Deactivation routine. Must never delete user data.
	 */
	public function on_deactivate(): void;
}
