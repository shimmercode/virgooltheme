<?php
/**
 * VIRGOL Core - Settings store (option-backed).
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

use VIRGOL\Core\Contracts\SettingsStoreInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Option-backed settings store with schema sanitization on every write.
 */
final class SettingsStore implements SettingsStoreInterface {

	/**
	 * Option holding this namespace.
	 *
	 * @var string
	 */
	private string $option_name;

	/**
	 * Field schema.
	 *
	 * @var SettingsSchema
	 */
	private SettingsSchema $schema;

	/**
	 * Request-level cache of stored values.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $cache = null;

	/**
	 * Constructor.
	 *
	 * @param string         $option_name Option name (prefix `virgol_`).
	 * @param SettingsSchema $schema      Field schema.
	 */
	public function __construct( string $option_name, SettingsSchema $schema ) {
		$this->option_name = $option_name;
		$this->schema      = $schema;
	}

	/**
	 * Stored values (autoload off).
	 *
	 * @return array<string, mixed>
	 */
	private function stored(): array {
		if ( null === $this->cache ) {
			$option = get_option( $this->option_name, array() );
			$this->cache = is_array( $option ) ? $option : array();
		}

		return $this->cache;
	}

	/**
	 * Persists the schema defaults for every field that has no stored value yet.
	 *
	 * A fresh install previously kept defaults in memory only: the settings option
	 * did not exist until someone saved the form, which made "is this field set or
	 * is it the default?" unanswerable and left no row to migrate later. Seeding is
	 * additive — existing values are never overwritten — and idempotent.
	 *
	 * @return int Number of fields written.
	 */
	public function seed_defaults(): int {
		$stored  = $this->stored();
		$written = 0;

		foreach ( $this->schema->fields() as $id => $field ) {
			if ( array_key_exists( $id, $stored ) ) {
				continue;
			}

			$stored[ $id ] = $field['default'] ?? null;
			++$written;
		}

		if ( $written > 0 ) {
			$this->cache = $stored;
			update_option( $this->option_name, $stored, false );
		}

		return $written;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get( string $id ) {
		$field = $this->schema->field( $id );

		if ( null === $field ) {
			return null;
		}

		$stored = $this->stored();

		return array_key_exists( $id, $stored ) ? $stored[ $id ] : $field['default'];
	}

	/**
	 * {@inheritDoc}
	 */
	public function set( string $id, $value ) {
		$field = $this->schema->field( $id );

		if ( null === $field ) {
			throw new \InvalidArgumentException( sprintf( 'VIRGOL settings: unknown field "%s".', $id ) );
		}

		/*
		 * Reject invalid input instead of resetting the field to its default.
		 * sanitize() returns the default for an invalid value, which would let a
		 * stale or tampered form silently discard a valid stored setting (e.g. an
		 * enum whose option list changed). Keeping the current value is the safe
		 * behaviour: a rejected write is a no-op.
		 */
		if ( null !== $this->schema->validate( $field, $value ) ) {
			return $this->get( $id );
		}

		$clean = $this->schema->sanitize( $field, $value );

		$stored         = $this->stored();
		$stored[ $id ]  = $clean;
		$this->cache    = $stored;

		update_option( $this->option_name, $stored, false );

		return $clean;
	}

	/**
	 * {@inheritDoc}
	 */
	public function set_many( array $values ): array {
		$diff   = array();
		$stored = $this->stored();

		foreach ( $values as $id => $value ) {
			if ( null === $this->schema->field( $id ) ) {
				continue;
			}

			$old  = $this->get( $id );
			$new  = $this->set( $id, $value );

			if ( $new !== $old ) {
				$diff[] = array(
					'id'  => $id,
					'old' => $old,
					'new' => $new,
				);
			}
		}

		return $diff;
	}

	/**
	 * {@inheritDoc}
	 */
	public function all(): array {
		$out = array();

		foreach ( $this->schema->fields() as $id => $field ) {
			$out[ $id ] = $this->get( $id );
		}

		return $out;
	}

	/**
	 * Schema accessor.
	 *
	 * @return SettingsSchema
	 */
	public function schema(): SettingsSchema {
		return $this->schema;
	}
}
