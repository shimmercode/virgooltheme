<?php
/**
 * Option store.
 *
 * One option row holds the whole settings array. Reads are memoised for the
 * request; writes go through per-field sanitisation derived from the schema.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Typed access to theme settings.
 */
final class Options {

	public const KEY = 'virgol_settings';

	/**
	 * Memoised settings for the current request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $cache = null;

	/**
	 * All settings merged over defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( null === $this->cache ) {
			$stored      = get_option( self::KEY, array() );
			$stored      = is_array( $stored ) ? $stored : array();
			$this->cache = array_merge( Schema::defaults(), $stored );
		}

		return $this->cache;
	}

	/**
	 * Read one setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback when the key is unknown.
	 *
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		$all = $this->all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Read a boolean setting.
	 *
	 * @param string $key Setting key.
	 */
	public function flag( string $key ): bool {
		return (bool) $this->get( $key, false );
	}

	/**
	 * Read a numeric setting clamped to its schema range.
	 *
	 * @param string $key Setting key.
	 */
	public function number( string $key ): float {
		$schema = Schema::all()[ $key ] ?? array();
		$value  = (float) $this->get( $key, $schema['default'] ?? 0 );

		if ( isset( $schema['min'] ) ) {
			$value = max( (float) $schema['min'], $value );
		}

		if ( isset( $schema['max'] ) ) {
			$value = min( (float) $schema['max'], $value );
		}

		return $value;
	}

	/**
	 * Persist a full settings array after sanitisation.
	 *
	 * @param array<string, mixed> $input Raw settings.
	 *
	 * @return array<string, mixed> Sanitised settings that were stored.
	 */
	public function update( array $input ): array {
		$clean = $this->sanitize( $input );

		update_option( self::KEY, $clean, false );
		$this->cache = array_merge( Schema::defaults(), $clean );

		return $clean;
	}

	/**
	 * Write the schema defaults on activation without clobbering existing values.
	 */
	public function install_defaults(): void {
		if ( false === get_option( self::KEY, false ) ) {
			add_option( self::KEY, array(), '', false );
		}

		$this->cache = null;
	}

	/**
	 * Forget the memoised settings (used after options.php saves).
	 */
	public function flush(): void {
		$this->cache = null;
	}

	/**
	 * Sanitise raw input using the schema.
	 *
	 * Unknown keys are dropped. Checkbox values are normalised to booleans so a
	 * missing field (unchecked) is stored as false rather than being ignored.
	 *
	 * @param array<string, mixed> $input Raw input.
	 *
	 * @return array<string, mixed>
	 */
	public function sanitize( array $input ): array {
		$schema = Schema::all();
		$clean  = array();

		foreach ( $schema as $key => $field ) {
			$type = $field['type'] ?? 'text';

			if ( 'checkbox' === $type ) {
				$clean[ $key ] = ! empty( $input[ $key ] );
				continue;
			}

			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}

			$clean[ $key ] = self::sanitize_field( $field, $input[ $key ] );
		}

		return $clean;
	}

	/**
	 * Sanitise a single value according to its field definition.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $value Raw value.
	 *
	 * @return mixed
	 */
	public static function sanitize_field( array $field, $value ) {
		$default = $field['default'] ?? '';

		switch ( $field['type'] ?? 'text' ) {
			case 'color':
				$color = sanitize_hex_color( is_string( $value ) ? $value : '' );

				return $color ? $color : $default;

			case 'number':
				if ( ! is_numeric( $value ) ) {
					return $default;
				}

				$number = (float) $value;

				if ( isset( $field['min'] ) ) {
					$number = max( (float) $field['min'], $number );
				}

				if ( isset( $field['max'] ) ) {
					$number = min( (float) $field['max'], $number );
				}

				return $number;

			case 'select':
				$choices = array_keys( (array) ( $field['choices'] ?? array() ) );

				return in_array( $value, $choices, true ) ? $value : $default;

			case 'css':
				return is_string( $value ) ? wp_strip_all_tags( $value ) : $default;

			case 'text':
			default:
				return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : $default;
		}
	}
}
