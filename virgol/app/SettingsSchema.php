<?php
/**
 * VIRGOL Core - Settings schema.
 *
 * Declares sections/fields with real bounds; sanitization is schema-driven
 * so every stored value is safe and every panel option maps to a real effect.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Schema registry for one settings namespace.
 */
final class SettingsSchema {

        /**
         * Sections: id => {label, fields: [fieldId, ...]}.
         *
         * @var array<string, array<string, mixed>>
         */
        private array $sections = array();

        /**
         * Fields: id => definition.
         *
         * @var array<string, array<string, mixed>>
         */
        private array $fields = array();

        /**
         * Adds a section.
         *
         * @param string $id    Section id, e.g. `logging`.
         * @param string $label Label (translatable at render time).
         */
        public function add_section( string $id, string $label ): void {
                $this->sections[ $id ] = array(
                        'id'     => $id,
                        'label'  => $label,
                        'fields' => array(),
                );
        }

        /**
         * Adds a field to a section.
         *
         * $args keys: type(bool|int|enum|string), default, label, description,
         * min, max, options (enum), rest_type (JSON schema type).
         *
         * @param string               $section Section id.
         * @param string               $id      Field id with section prefix, e.g. `logging.level`.
         * @param array<string, mixed> $args    Field definition.
         */
        public function add_field( string $section, string $id, array $args ): void {
                $args['id']      = $id;
                $args['section'] = $section;
                $args['type']    = $args['type'] ?? 'string';

                $this->fields[ $id ] = $args;

                if ( isset( $this->sections[ $section ] ) ) {
                        $this->sections[ $section ]['fields'][] = $id;
                }
        }

        /**
         * All sections.
         *
         * @return array<string, array<string, mixed>>
         */
        public function sections(): array {
                return $this->sections;
        }

        /**
         * All fields.
         *
         * @return array<string, array<string, mixed>>
         */
        public function fields(): array {
                return $this->fields;
        }

        /**
         * One field definition.
         *
         * @param string $id Field id.
         * @return array<string, mixed>|null
         */
        public function field( string $id ): ?array {
                return $this->fields[ $id ] ?? null;
        }

        /**
         * Validates a raw value; returns null when valid, else an error key.
         *
         * @param array<string, mixed> $field Field definition.
         * @param mixed                $value Raw value.
         * @return string|null Error code or null.
         */
        public function validate( array $field, $value ): ?string {
                switch ( $field['type'] ) {
                        case 'bool':
                                if ( ! is_bool( $value ) && 0 !== $value && 1 !== $value && '0' !== $value && '1' !== $value && '' !== $value ) {
                                        return 'invalid_bool';
                                }
                                return null;

                        case 'int':
                                if ( ! is_numeric( $value ) ) {
                                        return 'invalid_int';
                                }
                                $int = (int) $value;
                                if ( isset( $field['min'] ) && $int < (int) $field['min'] ) {
                                        return 'below_min';
                                }
                                if ( isset( $field['max'] ) && $int > (int) $field['max'] ) {
                                        return 'above_max';
                                }
                                return null;

                        case 'enum':
                                if ( ! in_array( (string) $value, (array) ( $field['options'] ?? array() ), true ) ) {
                                        return 'invalid_option';
                                }
                                return null;

                        case 'string':
                                if ( ! is_string( $value ) ) {
                                        return 'invalid_string';
                                }
                                return null;

                        case 'color':
                                if ( ! is_string( $value ) ) {
                                        return 'invalid_color';
                                }
                                if ( '' === $value ) {
                                        return null; // Empty = inherit preset.
                                }
                                if ( ! preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ) {
                                        return 'invalid_color';
                                }
                                return null;

                        case 'float':
                                if ( ! is_numeric( $value ) ) {
                                        return 'invalid_float';
                                }
                                $float = (float) $value;
                                if ( isset( $field['min'] ) && $float < (float) $field['min'] ) {
                                        return 'below_min';
                                }
                                if ( isset( $field['max'] ) && $float > (float) $field['max'] ) {
                                        return 'above_max';
                                }
                                return null;
                }

                return 'unknown_type';
        }

        /**
         * Sanitizes (and clamps) a raw value to a safe stored value.
         * Invalid values fall back to the field default - never to raw input.
         *
         * @param array<string, mixed> $field Field definition.
         * @param mixed                $value Raw value.
         * @return mixed Sanitized value.
         */
        public function sanitize( array $field, $value ) {
                if ( null !== $this->validate( $field, $value ) ) {
                        return $field['default'];
                }

                switch ( $field['type'] ) {
                        case 'bool':
                                return (bool) $value;

                        case 'int':
                                $int = (int) $value;
                                if ( isset( $field['min'] ) ) {
                                        $int = max( (int) $field['min'], $int );
                                }
                                if ( isset( $field['max'] ) ) {
                                        $int = min( (int) $field['max'], $int );
                                }
                                return $int;

                        case 'enum':
                                return (string) $value;

                        case 'string':
                                return sanitize_text_field( (string) $value );

                        case 'color':
                                $color = strtolower( trim( (string) $value ) );

                                return '' === $color ? '' : $color;

                        case 'float':
                                $float = (float) $value;
                                if ( isset( $field['min'] ) ) {
                                        $float = max( (float) $field['min'], $float );
                                }
                                if ( isset( $field['max'] ) ) {
                                        $float = min( (float) $field['max'], $float );
                                }
                                return $float;
                }

                return $field['default'];
        }

        /**
         * JSON schema properties for the REST `settings` object.
         *
         * @return array<string, array<string, mixed>>
         */
        public function rest_properties(): array {
                $props = array();

                foreach ( $this->fields as $id => $field ) {
                        $prop = array();

                        switch ( $field['type'] ) {
                                case 'bool':
                                        $prop['type'] = 'boolean';
                                        break;

                                case 'int':
                                        $prop['type'] = 'integer';
                                        if ( isset( $field['min'] ) ) {
                                                $prop['minimum'] = (int) $field['min'];
                                        }
                                        if ( isset( $field['max'] ) ) {
                                                $prop['maximum'] = (int) $field['max'];
                                        }
                                        break;

                                case 'enum':
                                        $prop['type'] = 'string';
                                        $prop['enum'] = array_values( (array) ( $field['options'] ?? array() ) );
                                        break;

                                case 'float':
                                        $prop['type'] = 'number';
                                        if ( isset( $field['min'] ) ) {
                                                $prop['minimum'] = (float) $field['min'];
                                        }
                                        if ( isset( $field['max'] ) ) {
                                                $prop['maximum'] = (float) $field['max'];
                                        }
                                        break;

                                default:
                                        $prop['type'] = 'string';
                        }

                        $props[ $id ] = $prop;
                }

                return $props;
        }
}
