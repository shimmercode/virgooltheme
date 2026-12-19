<?php
/**
 * Footer layouts: multiple, condition-based, persisted configurations.
 *
 * The footer used to be fixed markup. This store makes it configurable the same
 * way the header is: named layouts with column content, styling, conditions and a
 * fallback, stored in one option so they can be exported or migrated together.
 *
 * Column types reference live data (menus, contact settings, social URLs), never
 * invented content: a column that has no data renders nothing instead of a blank
 * heading.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Chrome;

defined( 'ABSPATH' ) || exit;

/**
 * Footer layout store.
 */
final class FooterLayouts {

	/**
	 * Option holding all layouts.
	 */
	public const OPTION = 'virgol_footer_layouts';

	/**
	 * Column types.
	 *
	 * @var array<string, string>
	 */
	public const COLUMN_TYPES = array(
		'about'      => 'درباره + لوگو',
		'menu'       => 'منوی وردپرس',
		'contact'    => 'اطلاعات تماس',
		'social'     => 'شبکه‌های اجتماعی',
		'newsletter' => 'خبرنامه',
		'text'       => 'متن آزاد',
		'links'      => 'پیوندهای سریع',
	);

	/**
	 * Request cache.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static ?array $cache = null;

	/**
	 * All layouts.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$raw     = get_option( self::OPTION, array() );
			$raw     = is_array( $raw ) ? $raw : array();
			$layouts = array();

			foreach ( $raw as $id => $config ) {
				$clean = self::sanitize( (string) $id, (array) $config );

				if ( null !== $clean ) {
					$layouts[ (string) $id ] = $clean;
				}
			}

			self::$cache = $layouts;
		}

		return self::$cache;
	}

	/**
	 * One layout.
	 *
	 * @param string $id Layout id.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get( string $id ): ?array {
		$all = self::all();

		return $all[ $id ] ?? null;
	}

	/**
	 * Saves a layout.
	 *
	 * @param string               $id     Layout id.
	 * @param array<string, mixed> $config Configuration.
	 *
	 * @return string|\WP_Error
	 */
	public static function save( string $id, array $config ) {
		$id = sanitize_key( '' !== $id ? $id : (string) ( $config['name'] ?? '' ) );

		if ( '' === $id ) {
			$id = 'footer-' . substr( md5( (string) wp_rand() ), 0, 6 );
		}

		$clean = self::sanitize( $id, $config );

		if ( null === $clean ) {
			return new \WP_Error( 'virgol_footer_invalid', __( 'The footer configuration is not valid.', 'virgol-core' ) );
		}

		$all         = self::all();
		$all[ $id ]  = $clean;
		self::$cache = $all;
		update_option( self::OPTION, $all, false );

		do_action( 'virgol/core/footer_layout_saved', $id, $clean );

		return $id;
	}

	/**
	 * Deletes a layout.
	 *
	 * @param string $id Layout id.
	 */
	public static function delete( string $id ): bool {
		$all = self::all();

		if ( ! isset( $all[ $id ] ) ) {
			return false;
		}

		unset( $all[ $id ] );
		self::$cache = $all;
		update_option( self::OPTION, $all, false );

		do_action( 'virgol/core/footer_layout_deleted', $id );

		return true;
	}

	/**
	 * Copies a layout.
	 *
	 * @param string $id Source id.
	 */
	public static function duplicate( string $id ): ?string {
		$config = self::get( $id );

		if ( null === $config ) {
			return null;
		}

		$config['name']     = $config['name'] . ' ' . __( '(کپی)', 'virgol-core' );
		$config['fallback'] = false;

		$new = self::save( '', $config );

		return is_string( $new ) ? $new : null;
	}

	/**
	 * The layout for the current request, or null for the built-in footer.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function for_request(): ?array {
		$context = HeaderLayouts::context();
		$matches = array();

		foreach ( self::all() as $layout ) {
			$conditions = (array) $layout['conditions'];

			if ( in_array( 'all', $conditions, true ) || array_intersect( $context, $conditions ) ) {
				$matches[] = $layout;
			}
		}

		if ( ! $matches ) {
			return self::fallback();
		}

		usort(
			$matches,
			static function ( array $a, array $b ): int {
				return ( (int) $a['priority'] ) <=> ( (int) $b['priority'] );
			}
		);

		return $matches[0];
	}

	/**
	 * Explicit fallback layout.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function fallback(): ?array {
		foreach ( self::all() as $layout ) {
			if ( ! empty( $layout['fallback'] ) ) {
				return $layout;
			}
		}

		return null;
	}

	/**
	 * The built-in default, used to seed the first layout.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_config(): array {
		return array(
			'id'          => 'default',
			'name'        => __( 'فوتر پیش‌فرض', 'virgol-core' ),
			'columns'     => array(
				array( 'type' => 'about', 'title' => '', 'text' => '', 'menu' => '' ),
				array( 'type' => 'links', 'title' => __( 'دسترسی سریع', 'virgol-core' ), 'text' => '', 'menu' => '' ),
				array( 'type' => 'links', 'title' => __( 'خدمات مشتریان', 'virgol-core' ), 'text' => '', 'menu' => '' ),
				array( 'type' => 'contact', 'title' => __( 'تماس با ما', 'virgol-core' ), 'text' => '', 'menu' => '' ),
				array( 'type' => 'newsletter', 'title' => __( 'خبرنامه', 'virgol-core' ), 'text' => '', 'menu' => '' ),
			),
			'payments'    => true,
			'copyright'   => true,
			'services'    => true,
			'style'       => array( 'bg' => '', 'text' => '', 'padding' => 48, 'border_color' => '' ),
			'conditions'  => array( 'all' ),
			'priority'    => 50,
			'fallback'    => true,
		);
	}

	/**
	 * Seeds the default layout once.
	 */
	public static function ensure_default(): bool {
		if ( self::all() ) {
			return false;
		}

		self::save( 'default', self::default_config() );

		return true;
	}

	/**
	 * Sanitises a layout.
	 *
	 * @param string               $id     Layout id.
	 * @param array<string, mixed> $config Raw config.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function sanitize( string $id, array $config ): ?array {
		$name = isset( $config['name'] ) ? sanitize_text_field( (string) $config['name'] ) : '';

		if ( '' === $name ) {
			$name = ucfirst( str_replace( '-', ' ', $id ) );
		}

		$columns = array();
		foreach ( (array) ( $config['columns'] ?? array() ) as $column ) {
			if ( ! is_array( $column ) ) {
				continue;
			}

			$type = sanitize_key( (string) ( $column['type'] ?? '' ) );

			if ( ! isset( self::COLUMN_TYPES[ $type ] ) ) {
				continue;
			}

			$columns[] = array(
				'type'  => $type,
				'title' => sanitize_text_field( (string) ( $column['title'] ?? '' ) ),
				'text'  => wp_kses_post( (string) ( $column['text'] ?? '' ) ),
				'menu'  => sanitize_key( (string) ( $column['menu'] ?? '' ) ),
			);

			if ( count( $columns ) >= 6 ) {
				break;
			}
		}

		if ( ! $columns ) {
			return null;
		}

		$conditions = array();
		foreach ( (array) ( $config['conditions'] ?? array() ) as $condition ) {
			$condition = sanitize_key( (string) $condition );

			if ( isset( HeaderLayouts::CONDITIONS[ $condition ] ) ) {
				$conditions[] = $condition;
			}
		}

		$style = (array) ( $config['style'] ?? array() );

		return array(
			'id'         => $id,
			'name'       => $name,
			'columns'    => $columns,
			'payments'   => ! empty( $config['payments'] ),
			'copyright'  => ! empty( $config['copyright'] ),
			'services'   => ! empty( $config['services'] ),
			'style'      => array(
				'bg'           => self::color( (string) ( $style['bg'] ?? '' ) ),
				'text'         => self::color( (string) ( $style['text'] ?? '' ) ),
				'padding'      => min( 120, max( 0, (int) ( $style['padding'] ?? 48 ) ) ),
				'border_color' => self::color( (string) ( $style['border_color'] ?? '' ) ),
			),
			'conditions' => $conditions ? array_values( array_unique( $conditions ) ) : array( 'all' ),
			'priority'   => min( 100, max( 0, (int) ( $config['priority'] ?? 50 ) ) ),
			'fallback'   => ! empty( $config['fallback'] ),
		);
	}

	/**
	 * Validates a hex colour.
	 *
	 * @param string $value Colour.
	 */
	private static function color( string $value ): string {
		$value = trim( $value );

		return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ? strtolower( $value ) : '';
	}

	/**
	 * Clears the request cache.
	 */
	public static function flush(): void {
		self::$cache = null;
	}
}
