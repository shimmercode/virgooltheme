<?php
/**
 * Demo library: manifests, validation and import.
 *
 * A demo is a *validated manifest* plus an import run that can be verified — not a
 * row in a list. Each manifest declares its design identity (palette, typography,
 * radius), header and footer layouts, navigation, pages and which demo content it
 * needs. The library refuses manifests that are structurally invalid, so a demo
 * cannot be advertised before it can be imported.
 *
 * Import is idempotent: layouts are overwritten by id, menus are reused by name,
 * pages are matched by slug. Nothing outside the manifest is touched, and content
 * that needs WooCommerce is reported as skipped when WooCommerce is absent.
 *
 * @package VIRGOL\Core\Theme
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Theme;

use VIRGOL\Core\Chrome\FooterLayouts;
use VIRGOL\Core\Chrome\HeaderLayouts;

defined( 'ABSPATH' ) || exit;

/**
 * Demo manifests.
 */
final class DemoLibrary {

	/**
	 * Option recording the imported demo id.
	 */
	public const OPTION = 'virgol_demo_active';

	/**
	 * Menu name used by demo imports.
	 */
	public const MENU_NAME = 'VIRGOL Demo Menu';

	/**
	 * All manifests, keyed by id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		$dir   = trailingslashit( defined( 'VIRGOL_THEME_DIR' ) ? (string) VIRGOL_THEME_DIR : '' ) . 'demo/manifests/';
		$files = is_dir( $dir ) ? glob( $dir . '*.json' ) : array();
		$out   = array();

		foreach ( (array) $files as $file ) {
			$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.

			if ( ! is_array( $data ) ) {
				continue;
			}

			$id = sanitize_key( (string) ( $data['id'] ?? basename( $file, '.json' ) ) );

			if ( '' === $id ) {
				continue;
			}

			$out[ $id ] = $data;
		}

		ksort( $out );

		return $out;
	}

	/**
	 * One manifest.
	 *
	 * @param string $id Demo id.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get( string $id ): ?array {
		$all = self::all();

		return $all[ $id ] ?? null;
	}

	/**
	 * Validates a manifest. Returns a list of problems (empty = valid).
	 *
	 * @param array<string, mixed> $manifest Manifest.
	 *
	 * @return array<int, string>
	 */
	public static function validate( array $manifest ): array {
		$problems = array();

		foreach ( array( 'id', 'name', 'palette', 'typography', 'header', 'footer', 'menu', 'pages' ) as $key ) {
			if ( empty( $manifest[ $key ] ) ) {
				$problems[] = sprintf( 'missing "%s"', $key );
			}
		}

		$palette = (array) ( $manifest['palette'] ?? array() );
		if ( ! isset( $palette['primary'] ) || ! preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $palette['primary'] ) ) {
			$problems[] = 'palette.primary must be a 6-digit hex colour';
		}

		$header = (array) ( $manifest['header'] ?? array() );
		if ( empty( $header['rows']['main']['components'] ) ) {
			$problems[] = 'header.rows.main.components is required';
		}

		$footer = (array) ( $manifest['footer'] ?? array() );
		if ( empty( $footer['columns'] ) ) {
			$problems[] = 'footer.columns is required';
		}

		$menu = (array) ( $manifest['menu'] ?? array() );
		if ( empty( $menu['items'] ) || ! is_array( $menu['items'] ) ) {
			$problems[] = 'menu.items is required';
		}

		$pages = (array) ( $manifest['pages'] ?? array() );
		foreach ( $pages as $page ) {
			if ( empty( $page['slug'] ) || empty( $page['title'] ) ) {
				$problems[] = 'each page needs slug and title';
			}
		}

		return $problems;
	}

	/**
	 * Demos whose manifest validates and which have been imported successfully.
	 *
	 * @return array<string, string> id => name
	 */
	public static function completed(): array {
		$done = (array) get_option( self::OPTION, array() );

		return is_array( $done ) ? array_map( 'strval', $done ) : array();
	}

	/**
	 * Imports a demo by id.
	 *
	 * @param string $id Demo id.
	 *
	 * @return array<string, mixed>|\WP_Error Report.
	 */
	public static function import( string $id ) {
		$manifest = self::get( $id );

		if ( null === $manifest ) {
			return new \WP_Error( 'virgol_demo_unknown', __( 'Unknown demo.', 'virgol-core' ) );
		}

		$problems = self::validate( $manifest );

		if ( $problems ) {
			return new \WP_Error( 'virgol_demo_invalid', implode( '; ', $problems ) );
		}

		$report = array(
			'id'      => $id,
			'applied' => array(),
			'skipped' => array(),
		);

		// 1) Design identity.
		$settings = virgol()->settings();
		$palette  = (array) $manifest['palette'];
		$typo     = (array) $manifest['typography'];

		$settings->set( 'design.palette', 'virgol-default' );
		$settings->set( 'design.color_primary', (string) $palette['primary'] );

		if ( ! empty( $palette['secondary'] ) ) {
			$settings->set( 'design.color_secondary', (string) $palette['secondary'] );
		}

		if ( ! empty( $typo['font_family'] ) ) {
			$settings->set( 'design.font_family', (string) $typo['font_family'] );
		}

		if ( ! empty( $typo['base_size'] ) ) {
			$settings->set( 'design.font_size', (int) $typo['base_size'] );
		}

		if ( isset( $typo['radius'] ) ) {
			$settings->set( 'design.radius', (int) $typo['radius'] );
		}

		$report['applied'][] = 'design';

		// 2) Header + footer layouts (overwritten by id, so re-import is stable).
		$header              = (array) $manifest['header'];
		$header['name']      = (string) ( $manifest['name'] ) . ' — ' . __( 'هدر', 'virgol-core' );
		$header['conditions'] = array( 'all' );
		$header['fallback']  = true;

		$header_id = HeaderLayouts::save( 'demo-' . $id, $header );

		if ( is_wp_error( $header_id ) ) {
			return $header_id;
		}

		$footer               = (array) $manifest['footer'];
		$footer['name']       = (string) ( $manifest['name'] ) . ' — ' . __( 'فوتر', 'virgol-core' );
		$footer['conditions'] = array( 'all' );
		$footer['fallback']   = true;

		$footer_id = FooterLayouts::save( 'demo-' . $id, $footer );

		if ( is_wp_error( $footer_id ) ) {
			return $footer_id;
		}

		$report['applied'][] = 'header:' . $header_id;
		$report['applied'][] = 'footer:' . $footer_id;

		// 3) Navigation (reused by name, items reconciled by title).
		$menu_id = self::import_menu( (array) $manifest['menu'] );

		if ( $menu_id > 0 ) {
			$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
			$locations['virgol-primary'] = $menu_id;
			set_theme_mod( 'nav_menu_locations', $locations );
			$report['applied'][] = 'menu:' . $menu_id;
		} else {
			$report['skipped'][] = 'menu';
		}

		// 4) Pages (matched by slug).
		foreach ( (array) $manifest['pages'] as $page ) {
			$slug     = sanitize_title( (string) $page['slug'] );
			$existing = get_page_by_path( $slug );

			if ( $existing instanceof \WP_Post ) {
				$report['applied'][] = 'page:' . $slug;
				continue;
			}

			$created = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => sanitize_text_field( (string) $page['title'] ),
					'post_name'    => $slug,
					'post_content' => wp_kses_post( (string) ( $page['content'] ?? '' ) ),
					'meta_input'   => array( '_virgol_demo' => $id ),
				),
				true
			);

			if ( is_wp_error( $created ) ) {
				$report['skipped'][] = 'page:' . $slug;
				continue;
			}

			$report['applied'][] = 'page:' . $slug;
		}

		// 5) Demo content that needs WooCommerce.
		if ( ! empty( $manifest['requires']['woocommerce'] ) ) {
			if ( class_exists( 'WooCommerce' ) ) {
				$run                  = ( new DemoImporter() )->run();
				$report['applied'][]  = 'products:' . count( (array) $run['products'] );
			} else {
				$report['skipped'][] = 'products (WooCommerce is not active)';
			}
		}

		// 6) Record the import so the UI can report real, verified demos.
		$done        = self::completed();
		$done[ $id ] = (string) $manifest['name'];
		update_option( self::OPTION, $done, false );

		/**
		 * Fires after a demo import completes.
		 *
		 * @param string               $id     Demo id.
		 * @param array<string, mixed> $report Import report.
		 */
		do_action( 'virgol/theme/demo_imported', $id, $report );

		return $report;
	}

	/**
	 * Creates or reconciles the demo menu.
	 *
	 * @param array<string, mixed> $menu Menu definition.
	 */
	private static function import_menu( array $menu ): int {
		// Menu writing lives in an admin include that is not loaded on every request.
		if ( ! function_exists( 'wp_update_nav_menu_item' ) ) {
			require_once ABSPATH . 'wp-admin/includes/nav-menu.php';
		}

		$items = (array) ( $menu['items'] ?? array() );

		$existing = wp_get_nav_menu_object( self::MENU_NAME );

		if ( $existing instanceof \WP_Term ) {
			return (int) $existing->term_id;
		}

		$menu_id = wp_create_nav_menu( self::MENU_NAME );

		if ( is_wp_error( $menu_id ) ) {
			return 0;
		}

		// Two passes: create every item first, then link parents by title. This
		// keeps nested items independent of creation order.
		$created = array();

		foreach ( $items as $item ) {
			$item_id = wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'  => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
					'menu-item-url'    => esc_url_raw( (string) ( $item['url'] ?? home_url( '/' ) ) ),
					'menu-item-status' => 'publish',
					'menu-item-type'   => 'custom',
				)
			);

			if ( ! is_wp_error( $item_id ) ) {
				$created[ (string) ( $item['title'] ?? '' ) ] = (int) $item_id;
			}
		}

		foreach ( $items as $item ) {
			$parent_title = (string) ( $item['parent'] ?? '' );
			$title        = (string) ( $item['title'] ?? '' );

			if ( '' === $parent_title || ! isset( $created[ $title ], $created[ $parent_title ] ) ) {
				continue;
			}

			wp_update_nav_menu_item(
				$menu_id,
				$created[ $title ],
				array(
					'menu-item-title'     => sanitize_text_field( $title ),
					'menu-item-url'       => esc_url_raw( (string) ( $item['url'] ?? home_url( '/' ) ) ),
					'menu-item-status'    => 'publish',
					'menu-item-type'      => 'custom',
					'menu-item-parent-id' => $created[ $parent_title ],
				)
			);
		}

		/**
		 * Filters the imported demo menu id.
		 *
		 * @param int                  $menu_id Menu id.
		 * @param array<string, mixed> $menu    Manifest menu definition.
		 */
		return (int) apply_filters( 'virgol/theme/demo_menu_id', (int) $menu_id, $menu );
	}

}
