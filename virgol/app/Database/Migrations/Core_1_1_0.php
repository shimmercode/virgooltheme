<?php
/**
 * VIRGOL Core - Core migration 1.1.0 (Design System).
 *
 * Persists the Design System defaults (VGL-013/014/015) into the core
 * settings option so administrators see concrete values in the Design tab
 * and downstream packages can read them through the schema store. The
 * operation is idempotent: existing stored values are never overwritten.
 *
 * No new tables in 1.1.0 - the three Core tables from 1.0.0 remain canonical.
 *
 * @package VIRGOL\Core\Database\Migrations
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Database\Migrations;

use VIRGOL\Core\Contracts\MigrationInterface;
use VIRGOL\Core\DesignSystem\DesignSystem;
use VIRGOL\Core\SettingsSchema;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Design system defaults migration.
 */
final class Core_1_1_0 implements MigrationInterface {

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'core_1_1_0_design_system';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return '1.1.0';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		$schema  = new SettingsSchema();
		$section = false;

		foreach ( DesignSystem::settings_fields() as $id => $args ) {
			if ( ! $section ) {
				$schema->add_section( 'design', 'Design System' );
				$section = true;
			}

			$schema->add_field( 'design', $id, $args );
		}

		$store   = new SettingsStore( 'virgol_settings_core', $schema );
		$stored  = (array) get_option( 'virgol_settings_core', array() );
		$defaults = array();

		foreach ( $schema->fields() as $id => $field ) {
			if ( ! array_key_exists( $id, $stored ) ) {
				$defaults[ $id ] = $field['default'];
			}
		}

		if ( ! empty( $defaults ) ) {
			$store->set_many( $defaults );
		}
	}
}
