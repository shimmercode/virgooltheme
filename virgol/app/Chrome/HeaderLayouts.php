<?php
/**
 * Header layouts: multiple, condition-based, persisted configurations.
 *
 * One header used to exist, driven by four global settings. This store makes the
 * header a first-class object: any number of named layouts, each with its own
 * component order, alignment, styling, device visibility and display conditions.
 *
 * Storage is a single option (`virgol_header_layouts`) holding an id => config
 * map, so an export/import or a database migration can move headers wholesale.
 * Reads are cached per request. Writes are sanitised field by field; unknown
 * component names, conditions and colours are dropped rather than stored.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Chrome;

defined( 'ABSPATH' ) || exit;

/**
 * Header layout store.
 */
final class HeaderLayouts {

	/**
	 * Option holding all layouts.
	 */
	public const OPTION = 'virgol_header_layouts';

	/**
	 * Components a header row may contain, in display-name order.
	 *
	 * @var array<string, string>
	 */
	public const COMPONENTS = array(
		'logo'         => 'لوگو',
		'nav'          => 'منوی اصلی',
		'search'       => 'جستجو',
		'account'      => 'حساب کاربری',
		'wishlist'     => 'علاقه‌مندی',
		'cart'         => 'سبد خرید',
		'burger'       => 'دکمه منوی موبایل',
	);

	/**
	 * Rows a layout may define.
	 *
	 * @var array<string, string>
	 */
	public const ROWS = array(
		'top'    => 'ردیف بالا',
		'main'   => 'ردیف اصلی',
		'bottom' => 'ردیف پایین',
	);

	/**
	 * Display-condition tags.
	 *
	 * @var array<string, string>
	 */
	public const CONDITIONS = array(
		'all'        => 'همه صفحات',
		'front'      => 'صفحه اصلی',
		'shop'       => 'فروشگاه',
		'product'    => 'صفحه محصول',
		'product_cat' => 'دسته محصول',
		'blog'       => 'وبلاگ',
		'page'       => 'برگه',
		'search'     => 'نتایج جستجو',
		'archive'    => 'آرشیو',
		'404'        => 'صفحه ۴۰۴',
	);

	/**
	 * Request cache.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static ?array $cache = null;

	/**
	 * All layouts, keyed by id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$raw = get_option( self::OPTION, array() );
			$raw = is_array( $raw ) ? $raw : array();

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
	 * Creates or updates a layout.
	 *
	 * @param string               $id     Layout id (slug); empty generates one from the name.
	 * @param array<string, mixed> $config Raw configuration.
	 *
	 * @return string|\WP_Error Saved id, or an error when the input is unusable.
	 */
	public static function save( string $id, array $config ) {
		$id = sanitize_key( '' !== $id ? $id : (string) ( $config['name'] ?? '' ) );

		if ( '' === $id ) {
			$id = 'header-' . substr( md5( (string) wp_rand() ), 0, 6 );
		}

		$clean = self::sanitize( $id, $config );

		if ( null === $clean ) {
			return new \WP_Error( 'virgol_header_invalid', __( 'The header configuration is not valid.', 'virgol-core' ) );
		}

		$all           = self::all();
		$all[ $id ]    = $clean;
		self::$cache   = $all;
		update_option( self::OPTION, $all, false );

		/**
		 * Fires after a header layout is saved.
		 *
		 * @param string               $id     Layout id.
		 * @param array<string, mixed> $config Sanitised configuration.
		 */
		do_action( 'virgol/core/header_layout_saved', $id, $clean );

		return $id;
	}

	/**
	 * Deletes a layout. Removal is never implicit: callers must ask.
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

		do_action( 'virgol/core/header_layout_deleted', $id );

		return true;
	}

	/**
	 * Copies a layout under a new id.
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

		$new_id = self::save( '', $config );

		return is_string( $new_id ) ? $new_id : null;
	}

	/**
	 * The layout that applies to the current request, or null for the built-in
	 * default header (the legacy chrome), which remains the guaranteed fallback.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function for_request(): ?array {
		$context = self::context();
		$matches = array();

		foreach ( self::all() as $id => $layout ) {
			$conditions = (array) $layout['conditions'];

			// 'all' is a wildcard: it must match every context, not only a context
			// that happens to contain the literal tag.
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
	 * The explicit fallback layout (used when no condition matches).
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
	 * Condition tags describing the current request.
	 *
	 * @return array<int, string>
	 */
	public static function context(): array {
		$tags = array();

		if ( is_front_page() ) {
			$tags[] = 'front';
		}

		if ( is_search() ) {
			$tags[] = 'search';
		}

		if ( is_404() ) {
			$tags[] = '404';
		}

		if ( is_singular( 'post' ) ) {
			$tags[] = 'blog';
		}

		if ( is_page() ) {
			$tags[] = 'page';
		}

		if ( is_home() && ! is_front_page() ) {
			$tags[] = 'blog';
		}

		if ( is_archive() ) {
			$tags[] = 'archive';
		}

		// WooCommerce-aware tags, without requiring WooCommerce.
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$tags[] = 'shop';
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			$tags[] = 'product';
		}

		if ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$tags[] = 'product_cat';
		}

		if ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
			$tags[] = 'product_cat';
		}

		return $tags ? $tags : array( 'all' );
	}

	/**
	 * The built-in default configuration, used to seed the first layout.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_config(): array {
		return array(
			'id'         => 'default',
			'name'       => __( 'هدر پیش‌فرض', 'virgol-core' ),
			'rows'       => array(
				'main'   => array(
					'components' => array( 'logo', 'search', 'account', 'wishlist', 'cart' ),
					'align'      => 'between',
				),
				'bottom' => array(
					'components' => array( 'nav' ),
					'align'      => 'between',
				),
				'top'    => array(
					'components' => array(),
					'align'      => 'center',
				),
			),
			'sticky'     => true,
			'transparent' => false,
			'mobile'     => 'drawer',
			'visibility' => array(
				'desktop' => true,
				'tablet'  => true,
				'mobile'  => true,
			),
			'style'      => array(
				'bg'           => '',
				'text'         => '',
				'height'       => 72,
				'border_width' => 1,
				'border_color' => '',
				'radius'       => 0,
				'shadow'       => 'none',
			),
			'conditions' => array( 'all' ),
			'priority'   => 50,
			'fallback'   => true,
		);
	}

	/**
	 * Seeds the default layout once, so the admin opens on a working header.
	 *
	 * @return bool True when a layout was created.
	 */
	public static function ensure_default(): bool {
		if ( self::all() ) {
			return false;
		}

		self::save( 'default', self::default_config() );

		return true;
	}

	/**
	 * Sanitises a configuration. Unknown rows/components/conditions are dropped.
	 *
	 * @param string               $id     Layout id.
	 * @param array<string, mixed> $config Raw configuration.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function sanitize( string $id, array $config ): ?array {
		$name = isset( $config['name'] ) ? sanitize_text_field( (string) $config['name'] ) : '';

		if ( '' === $name ) {
			$name = ucfirst( str_replace( '-', ' ', $id ) );
		}

		$rows = array();
		foreach ( self::ROWS as $row => $label ) {
			$source     = isset( $config['rows'][ $row ] ) && is_array( $config['rows'][ $row ] ) ? $config['rows'][ $row ] : array();
			$components = array();

			foreach ( (array) ( $source['components'] ?? array() ) as $component ) {
				$component = sanitize_key( (string) $component );

				if ( isset( self::COMPONENTS[ $component ] ) && ! in_array( $component, $components, true ) ) {
					$components[] = $component;
				}
			}

			$align   = (string) ( $source['align'] ?? 'between' );
			$align   = in_array( $align, array( 'start', 'center', 'end', 'between' ), true ) ? $align : 'between';
			$rows[ $row ] = array(
				'components' => $components,
				'align'      => $align,
			);
		}

		// A layout with no components anywhere would render an empty header.
		$total = 0;
		foreach ( $rows as $row ) {
			$total += count( $row['components'] );
		}

		if ( 0 === $total ) {
			return null;
		}

		$conditions = array();
		foreach ( (array) ( $config['conditions'] ?? array() ) as $condition ) {
			$condition = sanitize_key( (string) $condition );

			if ( isset( self::CONDITIONS[ $condition ] ) ) {
				$conditions[] = $condition;
			}
		}

		if ( ! $conditions ) {
			$conditions = array( 'all' );
		}

		$style = isset( $config['style'] ) && is_array( $config['style'] ) ? $config['style'] : array();

		$clean_style = array(
			'bg'           => self::color( (string) ( $style['bg'] ?? '' ) ),
			'text'         => self::color( (string) ( $style['text'] ?? '' ) ),
			'height'       => min( 200, max( 40, (int) ( $style['height'] ?? 72 ) ) ),
			'border_width' => min( 10, max( 0, (int) ( $style['border_width'] ?? 1 ) ) ),
			'border_color' => self::color( (string) ( $style['border_color'] ?? '' ) ),
			'radius'       => min( 40, max( 0, (int) ( $style['radius'] ?? 0 ) ) ),
			'shadow'       => in_array( (string) ( $style['shadow'] ?? 'none' ), array( 'none', 'sm', 'md' ), true )
				? (string) $style['shadow']
				: 'none',
		);

		$visibility = array();
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
			$visibility[ $device ] = ! empty( $config['visibility'][ $device ] );
		}

		if ( ! in_array( true, $visibility, true ) ) {
			$visibility['desktop'] = true; // Never persist an invisible header.
		}

		return array(
			'id'          => $id,
			'name'        => $name,
			'rows'        => $rows,
			'sticky'      => ! empty( $config['sticky'] ),
			'transparent' => ! empty( $config['transparent'] ),
			'mobile'      => in_array( (string) ( $config['mobile'] ?? 'drawer' ), array( 'drawer', 'inline' ), true )
				? (string) $config['mobile']
				: 'drawer',
			'visibility'  => $visibility,
			'style'       => $clean_style,
			'conditions'  => array_values( array_unique( $conditions ) ),
			'priority'    => min( 100, max( 0, (int) ( $config['priority'] ?? 50 ) ) ),
			'fallback'    => ! empty( $config['fallback'] ),
		);
	}

	/**
	 * Validates a hex colour or returns an empty string (never a broken value).
	 *
	 * @param string $value Raw colour.
	 */
	private static function color( string $value ): string {
		$value = trim( $value );

		if ( '' === $value ) {
			return '';
		}

		return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ? strtolower( $value ) : '';
	}

	/**
	 * Clears the request cache (tests, after external writes).
	 */
	public static function flush(): void {
		self::$cache = null;
	}
}
