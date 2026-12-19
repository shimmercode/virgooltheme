<?php
/**
 * VIRGOL Visual Builder - Template schema validator (VGL-019).
 *
 * Validates a template JSON document before save: node structure, known
 * component types, control constraints and nesting rules. Rejects invalid
 * payloads instead of sanitizing blindly (fail-closed).
 *
 * @package VIRGOL\VisualBuilder\Schema
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Schema validator.
 */
final class SchemaValidator {

	/**
	 * Max nesting depth (recursion guard).
	 */
	public const MAX_DEPTH = 6;

	/**
	 * Max nodes per template.
	 */
	public const MAX_NODES = 200;

	/**
	 * Component registry.
	 *
	 * @var ComponentRegistry
	 */
	private ComponentRegistry $registry;

	/**
	 * Constructor.
	 *
	 * @param ComponentRegistry $registry Registry.
	 */
	public function __construct( ComponentRegistry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Validates a decoded template document.
	 *
	 * @param array<string, mixed>|null $doc Document {version, tree:[]}.
	 * @return array<string, mixed> {valid:bool, errors:string[], tree:array}
	 */
	public function validate( ?array $doc ): array {
		$errors = array();

		if ( ! is_array( $doc ) ) {
			return array(
				'valid'  => false,
				'errors' => array( 'document_must_be_object' ),
				'tree'   => array(),
			);
		}

		$tree = $doc['tree'] ?? null;

		if ( ! is_array( $tree ) ) {
			return array(
				'valid'  => false,
				'errors' => array( 'tree_must_be_array' ),
				'tree'   => array(),
			);
		}

		$counter = array( 'n' => 0 );
		$clean   = array();

		foreach ( $tree as $node ) {
			$result = $this->validate_node( is_array( $node ) ? $node : null, 0, $counter, $errors );

			if ( null !== $result ) {
				$clean[] = $result;
			}
		}

		if ( $counter['n'] > self::MAX_NODES ) {
			$errors[] = 'too_many_nodes';
		}

		return array(
			'valid'  => empty( $errors ),
			'errors' => $errors,
			'tree'   => $clean,
		);
	}

	/**
	 * Validates one node (recursive).
	 *
	 * @param array<string, mixed>|null $node    Node.
	 * @param int                       $depth   Current depth.
	 * @param array<int, int>           $counter Counter reference.
	 * @param array<int, string>        $errors  Error sink.
	 * @return array<string, mixed>|null Clean node or null (drop).
	 */
	private function validate_node( ?array $node, int $depth, array &$counter, array &$errors ): ?array {
		$counter['n']++;

		if ( null === $node ) {
			$errors[] = 'node_must_be_object';
			return null;
		}

		if ( $depth > self::MAX_DEPTH ) {
			$errors[] = 'max_depth_exceeded';
			return null;
		}

		$type = (string) ( $node['type'] ?? '' );

		if ( '' === $type || ! $this->registry->has( $type ) ) {
			$errors[] = 'unknown_component:' . $type;
			return null;
		}

		$def      = $this->registry->get( $type );
		$settings = array();
		$controls = (array) ( $def['controls'] ?? array() );

		// Validate declared settings only (unknown keys dropped).
		foreach ( $controls as $key => $control ) {
			if ( ! array_key_exists( $key, $node['settings'] ?? array() ) ) {
				continue;
			}

			$value  = $node['settings'][ $key ];
			$ctype  = (string) ( $control['type'] ?? 'text' );
			$valid  = false;

			switch ( $ctype ) {
				case 'number':
					$valid = is_numeric( $value );

					if ( $valid && isset( $control['min'] ) ) {
						$valid = (float) $value >= (float) $control['min'];
					}

					if ( $valid && isset( $control['max'] ) ) {
						$valid = (float) $value <= (float) $control['max'];
					}
					break;

				case 'color':
					$valid = is_string( $value ) && ( '' === $value || (bool) preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) );
					break;

				case 'select':
					$valid = in_array( (string) $value, array_map( 'strval', array_keys( (array) ( $control['options'] ?? array() ) ) ), true );
					break;

				case 'toggle':
					$valid = is_bool( $value ) || 1 === (int) $value || 0 === (int) $value || '1' === $value || '0' === $value;
					break;

				case 'textarea':
				case 'text':
					$valid = is_string( $value ) && strlen( $value ) <= 10000;
					break;

				default:
					$valid = false;
			}

			if ( ! $valid ) {
				$errors[] = sprintf( 'invalid_setting:%s.%s', $type, $key );
				continue;
			}

			$settings[ $key ] = is_string( $value ) && 'textarea' !== $ctype && 'text' !== $ctype
				? $value
				: $value;
		}

		$clean = array(
			'id'       => (string) ( $node['id'] ?? 'n' . $counter['n'] ),
			'type'     => $type,
			'settings' => $settings,
		);

		// Children (containers only, allowed types enforced).
		if ( ComponentRegistry::KIND_CONTAINER === $def['kind'] ) {
			$allowed  = (array) ( $def['allowed_children'] ?? array() );
			$children = array();

			foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
				if ( ! is_array( $child ) ) {
					continue;
				}

				$child_type = (string) ( $child['type'] ?? '' );

				if ( ! empty( $allowed ) && ! in_array( $child_type, $allowed, true ) ) {
					$errors[] = sprintf( 'not_allowed_child:%s>%s', $type, $child_type );
					continue;
				}

				$clean_child = $this->validate_node( $child, $depth + 1, $counter, $errors );

				if ( null !== $clean_child ) {
					$children[] = $clean_child;
				}
			}

			$clean['children'] = $children;
		}

		return $clean;
	}
}
