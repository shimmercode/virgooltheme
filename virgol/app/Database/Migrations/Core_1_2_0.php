<?php
/**
 * VIRGOL Core - Core migration 1.2.0 (SMS + localization defaults).
 *
 * Persists the `sms.*` settings defaults (idempotent) and records the
 * Jalali calendar availability. No schema changes.
 *
 * @package VIRGOL\Core\Database\Migrations
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Database\Migrations;

use VIRGOL\Core\Contracts\MigrationInterface;
use VIRGOL\Core\SettingsSchema;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * SMS defaults migration.
 */
final class Core_1_2_0 implements MigrationInterface {

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'core_1_2_0_sms_defaults';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return '1.2.0';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		$schema = new SettingsSchema();
		$schema->add_section( 'sms', 'SMS' );

		$fields = array(
			'sms.default_gateway'  => array(
				'type'    => 'string',
				'default' => 'mock',
				'label'   => 'Default SMS gateway id',
			),
			'sms.expose_mock_code' => array(
				'type'    => 'bool',
				'default' => false,
				'label'   => 'Expose OTP code in Mock responses',
			),
		);

		foreach ( $fields as $id => $args ) {
			$schema->add_field( 'sms', $id, $args );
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
